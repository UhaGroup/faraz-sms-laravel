<?php

declare(strict_types=1);

namespace FarazSms\Laravel;

use DateInterval;
use DateTimeInterface;
use FarazSms\Laravel\Client\FarazHttpClient;
use FarazSms\Laravel\Data\BalanceData;
use FarazSms\Laravel\Data\PatternDefinition;
use FarazSms\Laravel\Data\SmsResponse;
use FarazSms\Laravel\Data\TestConnectionResult;
use FarazSms\Laravel\Enums\NumberFormat;
use FarazSms\Laravel\Enums\SmsStatus;
use FarazSms\Laravel\Enums\SmsType;
use FarazSms\Laravel\Exceptions\InvalidPatternException;
use FarazSms\Laravel\Jobs\SendSmsJob;
use FarazSms\Laravel\Models\Sms;
use FarazSms\Laravel\Services\AccountService;
use FarazSms\Laravel\Services\BulkService;
use FarazSms\Laravel\Services\NumberBankService;
use FarazSms\Laravel\Services\PatternService;
use FarazSms\Laravel\Services\PhonebookService;
use FarazSms\Laravel\Services\ReportService;
use FarazSms\Laravel\Services\TicketService;
use FarazSms\Laravel\Services\VoiceService;
use Illuminate\Support\Str;
use Throwable;

class FarazSmsManager
{
    public function __construct(
        private readonly FarazHttpClient $client,
        private readonly AccountService $accountService,
        private readonly PatternService $patternService,
        private readonly PhonebookService $phonebookService,
        private readonly ReportService $reportService,
        private readonly BulkService $bulkService,
        private readonly NumberBankService $numberBankService,
        private readonly VoiceService $voiceService,
        private readonly TicketService $ticketService,
    ) {}

    public function queue(
        ?string $queue = null,
        ?string $connection = null,
        DateTimeInterface|DateInterval|int|null $delay = null,
    ): PendingSmsDispatch {
        return new PendingSmsDispatch(
            manager: $this,
            shouldQueue: true,
            queue: $queue ?? config('faraz_sms.queue.name'),
            connection: $connection ?? config('faraz_sms.queue.connection'),
            delay: $delay,
        );
    }

    public function sync(): PendingSmsDispatch
    {
        return new PendingSmsDispatch(manager: $this, shouldQueue: false);
    }

    /**
     * Quick OTP sender using pattern_id defined in config/faraz_sms.php.
     *
     * @param  array<string, scalar>  $extraAttributes
     */
    public function otp(
        string $phone,
        string|int $code,
        string $pattern_id = 'default',
        array $extraAttributes = [],
        ?string $lineNumber = null,
    ): SmsResponse {
        return $this->sendOtpInternal($phone, $code, $pattern_id, $extraAttributes, $lineNumber);
    }

    /**
     * Send pattern SMS by pattern_id from config/faraz_sms.php.
     *
     * @param  array<string, scalar>  $attributes
     */
    public function pattern(
        string $phone,
        array $attributes,
        string $pattern_id = 'default',
        ?string $lineNumber = null,
        ?string $schedule = null,
    ): SmsResponse {
        return $this->sendPatternInternal($phone, $attributes, $pattern_id, $lineNumber, $schedule);
    }

    /**
     * Send simple SMS to one or multiple recipients.
     *
     * @param  string|array<int, string>  $recipients
     */
    public function simple(
        string|array $recipients,
        string $text,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
    ): SmsResponse {
        return $this->sendSimpleInternal($recipients, $text, $lineNumber, $schedule, $numberFormat);
    }

    /**
     * Send simple SMS to phonebook(s).
     *
     * @param  array<int, array{id: int, offset?: int, limit?: int}>  $selectedPhoneBooks
     */
    public function simpleToPhonebooks(
        array $selectedPhoneBooks,
        string $text,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
    ): SmsResponse {
        $payload = array_filter([
            'text' => $text,
            'selectedPhoneBooks' => $selectedPhoneBooks,
            'line_number' => $lineNumber ?? $this->defaultLineNumber(),
            'number_format' => ($numberFormat ?? $this->defaultNumberFormat())->value,
            'schedule' => $schedule,
        ], static fn (mixed $v): bool => $v !== null);

        return $this->dispatchRequest(
            endpoint: '/ws/v1/sms/simple',
            type: SmsType::Simple,
            payload: $payload,
            mobile: null,
            recipients: $selectedPhoneBooks,
            message: $text,
            lineNumber: $payload['line_number'],
            schedule: $schedule,
        );
    }

    /**
     * Send simple SMS from Excel/CSV file.
     */
    public function simpleFromFile(
        string $filePath,
        string $text,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
    ): SmsResponse {
        $line = $lineNumber ?? $this->defaultLineNumber();
        $fields = array_filter([
            'text' => $text,
            'line_number' => $line,
            'number_format' => ($numberFormat ?? $this->defaultNumberFormat())->value,
            'schedule' => $schedule,
        ], static fn (mixed $v): bool => $v !== null);

        return $this->dispatchRequest(
            endpoint: '/ws/v1/sms/simple-file',
            type: SmsType::SimpleFile,
            payload: $fields,
            mobile: null,
            message: $text,
            lineNumber: $line,
            schedule: $schedule,
            files: ['recipients_file' => $filePath],
        );
    }

    /**
     * Send SMS with %variable% placeholders.
     *
     * @param  array<int, array<string, mixed>>  $recipients
     */
    public function keywords(
        string $text,
        array $recipients,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
    ): SmsResponse {
        return $this->sendKeywordsInternal($text, $recipients, $lineNumber, $schedule, $numberFormat);
    }

    /**
     * Send peer-to-peer SMS.
     *
     * @param  array<int, array<string, mixed>>  $peers
     */
    public function peerToPeer(
        array $peers,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
    ): SmsResponse {
        return $this->sendPeerToPeerInternal($peers, $lineNumber, $schedule, $numberFormat);
    }

    /**
     * Send peer-to-peer SMS from Excel/CSV file.
     */
    public function peerToPeerFromFile(
        string $filePath,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
    ): SmsResponse {
        $line = $lineNumber ?? $this->defaultLineNumber();
        $fields = array_filter([
            'line_number' => $line,
            'number_format' => ($numberFormat ?? $this->defaultNumberFormat())->value,
            'schedule' => $schedule,
        ], static fn (mixed $v): bool => $v !== null);

        return $this->dispatchRequest(
            endpoint: '/ws/v1/sms/peer-to-peer-file',
            type: SmsType::PeerToPeerFile,
            payload: $fields,
            mobile: null,
            lineNumber: $line,
            schedule: $schedule,
            files: ['peers_file' => $filePath],
        );
    }

    /**
     * Send sample SMS to account owner's mobile number.
     */
    public function sample(
        string $text,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
    ): SmsResponse {
        $line = $lineNumber ?? $this->defaultLineNumber();
        $payload = array_filter([
            'text' => $text,
            'line_number' => $line,
            'number_format' => ($numberFormat ?? $this->defaultNumberFormat())->value,
            'schedule' => $schedule,
        ], static fn (mixed $v): bool => $v !== null);

        return $this->dispatchRequest(
            endpoint: '/ws/v1/sms/sample',
            type: SmsType::Sample,
            payload: $payload,
            mobile: null,
            message: $text,
            lineNumber: $line,
            schedule: $schedule,
        );
    }

    /**
     * Send voice OTP call.
     */
    public function voiceOtp(string $recipient, ?string $code = null, int $length = 5): SmsResponse
    {
        return $this->sendVoiceOtpInternal($recipient, $code, $length);
    }

    /**
     * Calculate SMS cost.
     *
     * @return array<string, mixed>
     */
    public function calculateCost(
        string $text,
        int $receiverCount,
        ?string $lineNumber = null,
        ?NumberFormat $numberFormat = null,
    ): array {
        return $this->client->post('/ws/v1/sms/calculate-cost', [
            'text' => $text,
            'receiver_count' => $receiverCount,
            'line_number' => $lineNumber ?? $this->defaultLineNumber(),
            'number_format' => ($numberFormat ?? $this->defaultNumberFormat())->value,
        ]);
    }

    /**
     * Calculate peer-to-peer SMS cost.
     *
     * @param  array<int, array{text: string, receiver_count: int}>  $peers
     * @return array<string, mixed>
     */
    public function calculatePeerToPeerCost(
        array $peers,
        ?string $lineNumber = null,
        ?NumberFormat $numberFormat = null,
    ): array {
        return $this->client->post('/ws/v1/sms/calculate-cost/peer-to-peer', [
            'peers' => $peers,
            'line_number' => $lineNumber ?? $this->defaultLineNumber(),
            'number_format' => ($numberFormat ?? $this->defaultNumberFormat())->value,
        ]);
    }

    /**
     * Test API connection and credentials via /ws/v1/account/profile.
     */
    public function test(): TestConnectionResult
    {
        try {
            $response = $this->accountService->profile();
            $data = is_array($response['data'] ?? null) ? $response['data'] : [];

            return new TestConnectionResult(
                ok: ($response['status'] ?? null) === 'success',
                displayName: isset($data['displayName']) ? (string) $data['displayName'] : null,
                mobile: isset($data['mobile']) ? (string) $data['mobile'] : null,
                verified: isset($data['verified']) ? (bool) $data['verified'] : null,
                blocked: isset($data['blocked']) ? (bool) $data['blocked'] : null,
                plan: is_array($data['plan'] ?? null) ? $data['plan'] : null,
                raw: $response,
            );
        } catch (Throwable $e) {
            return new TestConnectionResult(
                ok: false,
                error: $e->getMessage(),
            );
        }
    }

    /**
     * Get remaining wallet balance (Toman & SMS count).
     */
    public function charge(): BalanceData
    {
        return $this->accountService->balance();
    }

    /**
     * Alias for charge().
     */
    public function balance(): BalanceData
    {
        return $this->charge();
    }

    public function resolvePattern(string $patternId): PatternDefinition
    {
        $patterns = (array) config('faraz_sms.patterns', []);

        if (! array_key_exists($patternId, $patterns)) {
            throw InvalidPatternException::notFound($patternId);
        }

        $entry = $patterns[$patternId];

        if (is_string($entry)) {
            if ($entry === '') {
                throw InvalidPatternException::missingCode($patternId);
            }

            return new PatternDefinition(id: $patternId, code: $entry);
        }

        $code = (string) ($entry['code'] ?? '');
        if ($code === '') {
            throw InvalidPatternException::missingCode($patternId);
        }

        $format = isset($entry['number_format']) && is_string($entry['number_format'])
            ? NumberFormat::tryFrom($entry['number_format'])
            : null;

        return new PatternDefinition(
            id: $patternId,
            code: $code,
            otpVariable: (string) ($entry['otp_variable'] ?? 'code'),
            lineNumber: isset($entry['line_number']) ? (string) $entry['line_number'] : null,
            numberFormat: $format,
        );
    }

    public function account(): AccountService
    {
        return $this->accountService;
    }

    public function patterns(): PatternService
    {
        return $this->patternService;
    }

    public function phonebooks(): PhonebookService
    {
        return $this->phonebookService;
    }

    public function reports(): ReportService
    {
        return $this->reportService;
    }

    public function bulk(): BulkService
    {
        return $this->bulkService;
    }

    public function numberBank(): NumberBankService
    {
        return $this->numberBankService;
    }

    public function voice(): VoiceService
    {
        return $this->voiceService;
    }

    public function tickets(): TicketService
    {
        return $this->ticketService;
    }

    /**
     * @internal
     * @param  array<string, scalar>  $extraAttributes
     */
    public function sendOtpInternal(
        string $phone,
        string|int $code,
        string $pattern_id = 'default',
        array $extraAttributes = [],
        ?string $lineNumber = null,
        ?bool $forceQueue = null,
        ?string $queueName = null,
        ?string $connectionName = null,
        DateTimeInterface|DateInterval|int|null $delay = null,
    ): SmsResponse {
        $definition = $this->resolvePattern($pattern_id);
        $attributes = array_merge($extraAttributes, [
            $definition->otpVariable => (string) $code,
        ]);

        return $this->sendPatternDefinition(
            definition: $definition,
            phone: $phone,
            attributes: $attributes,
            type: SmsType::Otp,
            lineNumber: $lineNumber,
            schedule: null,
            forceQueue: $forceQueue,
            queueName: $queueName,
            connectionName: $connectionName,
            delay: $delay,
        );
    }

    /**
     * @internal
     * @param  array<string, scalar>  $attributes
     */
    public function sendPatternInternal(
        string $phone,
        array $attributes,
        string $pattern_id = 'default',
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?bool $forceQueue = null,
        ?string $queueName = null,
        ?string $connectionName = null,
        DateTimeInterface|DateInterval|int|null $delay = null,
    ): SmsResponse {
        $definition = $this->resolvePattern($pattern_id);

        return $this->sendPatternDefinition(
            definition: $definition,
            phone: $phone,
            attributes: $attributes,
            type: SmsType::Pattern,
            lineNumber: $lineNumber,
            schedule: $schedule,
            forceQueue: $forceQueue,
            queueName: $queueName,
            connectionName: $connectionName,
            delay: $delay,
        );
    }

    /**
     * @internal
     * @param  string|array<int, string>  $recipients
     */
    public function sendSimpleInternal(
        string|array $recipients,
        string $text,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
        ?bool $forceQueue = null,
        ?string $queueName = null,
        ?string $connectionName = null,
        DateTimeInterface|DateInterval|int|null $delay = null,
    ): SmsResponse {
        $recipientList = array_values(array_map($this->normalizeMobile(...), (array) $recipients));
        $line = $lineNumber ?? $this->defaultLineNumber();
        $payload = array_filter([
            'text' => $text,
            'recipients' => $recipientList,
            'line_number' => $line,
            'number_format' => ($numberFormat ?? $this->defaultNumberFormat())->value,
            'schedule' => $schedule,
        ], static fn (mixed $v): bool => $v !== null);

        return $this->dispatchRequest(
            endpoint: '/ws/v1/sms/simple',
            type: SmsType::Simple,
            payload: $payload,
            mobile: count($recipientList) === 1 ? $recipientList[0] : null,
            recipients: $recipientList,
            message: $text,
            lineNumber: $line,
            schedule: $schedule,
            forceQueue: $forceQueue,
            queueName: $queueName,
            connectionName: $connectionName,
            delay: $delay,
        );
    }

    /**
     * @internal
     * @param  array<int, array<string, mixed>>  $recipients
     */
    public function sendKeywordsInternal(
        string $text,
        array $recipients,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
        ?bool $forceQueue = null,
        ?string $queueName = null,
        ?string $connectionName = null,
        DateTimeInterface|DateInterval|int|null $delay = null,
    ): SmsResponse {
        $line = $lineNumber ?? $this->defaultLineNumber();
        $payload = array_filter([
            'text' => $text,
            'recipients' => $recipients,
            'line_number' => $line,
            'number_format' => ($numberFormat ?? $this->defaultNumberFormat())->value,
            'schedule' => $schedule,
        ], static fn (mixed $v): bool => $v !== null);

        return $this->dispatchRequest(
            endpoint: '/ws/v1/sms/keywords',
            type: SmsType::Keywords,
            payload: $payload,
            mobile: count($recipients) === 1 && isset($recipients[0]['mobile']) ? (string) $recipients[0]['mobile'] : null,
            recipients: $recipients,
            message: $text,
            lineNumber: $line,
            schedule: $schedule,
            forceQueue: $forceQueue,
            queueName: $queueName,
            connectionName: $connectionName,
            delay: $delay,
        );
    }

    /**
     * @internal
     * @param  array<int, array<string, mixed>>  $peers
     */
    public function sendPeerToPeerInternal(
        array $peers,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
        ?bool $forceQueue = null,
        ?string $queueName = null,
        ?string $connectionName = null,
        DateTimeInterface|DateInterval|int|null $delay = null,
    ): SmsResponse {
        $line = $lineNumber ?? $this->defaultLineNumber();
        $payload = array_filter([
            'peers' => $peers,
            'line_number' => $line,
            'number_format' => ($numberFormat ?? $this->defaultNumberFormat())->value,
            'schedule' => $schedule,
        ], static fn (mixed $v): bool => $v !== null);

        return $this->dispatchRequest(
            endpoint: '/ws/v1/sms/peer-to-peer',
            type: SmsType::PeerToPeer,
            payload: $payload,
            mobile: null,
            recipients: $peers,
            lineNumber: $line,
            schedule: $schedule,
            forceQueue: $forceQueue,
            queueName: $queueName,
            connectionName: $connectionName,
            delay: $delay,
        );
    }

    /**
     * @internal
     */
    public function sendVoiceOtpInternal(
        string $recipient,
        ?string $code = null,
        int $length = 5,
        ?bool $forceQueue = null,
        ?string $queueName = null,
        ?string $connectionName = null,
        DateTimeInterface|DateInterval|int|null $delay = null,
    ): SmsResponse {
        $mobile = $this->normalizeMobile($recipient);
        $payload = ['recipient' => $mobile];
        if ($code !== null) {
            $payload['code'] = $code;
        } else {
            $payload['length'] = $length;
        }

        return $this->dispatchRequest(
            endpoint: '/ws/v1/voice-otp/send',
            type: SmsType::VoiceOtp,
            payload: $payload,
            mobile: $mobile,
            recipients: [$mobile],
            attributes: $code !== null ? ['code' => $code] : ['length' => $length],
            forceQueue: $forceQueue,
            queueName: $queueName,
            connectionName: $connectionName,
            delay: $delay,
        );
    }

    /**
     * @param  array<string, scalar>  $attributes
     */
    private function sendPatternDefinition(
        PatternDefinition $definition,
        string $phone,
        array $attributes,
        SmsType $type,
        ?string $lineNumber,
        ?string $schedule,
        ?bool $forceQueue,
        ?string $queueName,
        ?string $connectionName,
        DateTimeInterface|DateInterval|int|null $delay,
    ): SmsResponse {
        $mobile = $this->normalizeMobile($phone);
        $line = $lineNumber ?? $definition->lineNumber ?? $this->defaultLineNumber();
        $format = ($definition->numberFormat ?? $this->defaultNumberFormat())->value;
        $stringAttributes = array_map(static fn (mixed $v): string => (string) $v, $attributes);

        $payload = array_filter([
            'code' => $definition->code,
            'attributes' => $stringAttributes,
            'recipient' => $mobile,
            'line_number' => $line,
            'number_format' => $format,
            'schedule' => $schedule,
        ], static fn (mixed $v): bool => $v !== null);

        return $this->dispatchRequest(
            endpoint: '/ws/v1/sms/pattern',
            type: $type,
            payload: $payload,
            mobile: $mobile,
            recipients: [$mobile],
            lineNumber: $line,
            patternId: $definition->id,
            patternCode: $definition->code,
            attributes: $stringAttributes,
            schedule: $schedule,
            forceQueue: $forceQueue,
            queueName: $queueName,
            connectionName: $connectionName,
            delay: $delay,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int|string, mixed>|null  $recipients
     * @param  array<string, mixed>|null  $attributes
     * @param  array<string, string>  $files
     */
    private function dispatchRequest(
        string $endpoint,
        SmsType $type,
        array $payload,
        ?string $mobile = null,
        ?array $recipients = null,
        ?string $message = null,
        ?string $lineNumber = null,
        ?string $patternId = null,
        ?string $patternCode = null,
        ?array $attributes = null,
        ?string $schedule = null,
        ?bool $forceQueue = null,
        ?string $queueName = null,
        ?string $connectionName = null,
        DateTimeInterface|DateInterval|int|null $delay = null,
        array $files = [],
    ): SmsResponse {
        $shouldQueue = $forceQueue ?? (bool) config('faraz_sms.queue.enabled', false);
        $idempotencyKey = (string) Str::uuid();
        $record = null;

        if (config('faraz_sms.database.enabled', true)) {
            $record = Sms::query()->create([
                'mobile' => $mobile,
                'recipients' => $recipients,
                'type' => $type,
                'status' => $shouldQueue ? SmsStatus::Queued : SmsStatus::Pending,
                'line_number' => $lineNumber,
                'pattern_id' => $patternId,
                'pattern_code' => $patternCode,
                'message' => $message,
                'attributes' => $attributes,
                'idempotency_key' => $idempotencyKey,
                'scheduled_at' => $schedule,
            ]);
        }

        if ($shouldQueue) {
            $pendingDispatch = SendSmsJob::dispatch(
                endpoint: $endpoint,
                payload: $payload,
                idempotencyKey: $idempotencyKey,
                smsRecordId: $record?->id,
                files: $files,
            );

            $resolvedConnection = $connectionName ?? config('faraz_sms.queue.connection');
            $resolvedQueue = $queueName ?? config('faraz_sms.queue.name');

            if ($resolvedConnection) {
                $pendingDispatch->onConnection($resolvedConnection);
            }
            if ($resolvedQueue) {
                $pendingDispatch->onQueue($resolvedQueue);
            }
            if ($delay !== null) {
                $pendingDispatch->delay($delay);
            }

            return new SmsResponse(
                success: true,
                status: SmsStatus::Queued->value,
                record: $record,
                queued: true,
            );
        }

        try {
            $response = $files !== []
                ? $this->client->postMultipart($endpoint, $payload, $files, $idempotencyKey)
                : $this->client->post($endpoint, $payload, $idempotencyKey);

            $sendRequestId = isset($response['data']['id']) && is_numeric($response['data']['id'])
                ? (int) $response['data']['id']
                : null;
            $warnings = is_array($response['warnings'] ?? null) ? $response['warnings'] : [];

            $record?->update([
                'status' => SmsStatus::Sent,
                'send_request_id' => $sendRequestId,
                'warnings' => $warnings !== [] ? $warnings : null,
                'response' => $response,
                'sent_at' => now(),
            ]);

            return new SmsResponse(
                success: true,
                sendRequestId: $sendRequestId,
                status: is_string($response['data']['status'] ?? null) ? $response['data']['status'] : SmsStatus::Sent->value,
                message: is_string($response['message'] ?? null) ? $response['message'] : null,
                warnings: $warnings,
                raw: $response,
                record: $record?->fresh(),
                queued: false,
            );
        } catch (Throwable $e) {
            $record?->update([
                'status' => SmsStatus::Failed,
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function normalizeMobile(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? $phone;

        if (str_starts_with($digits, '98') && strlen($digits) === 12) {
            return '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '9') && strlen($digits) === 10) {
            return '0'.$digits;
        }

        return $digits;
    }

    private function defaultLineNumber(): string
    {
        return (string) config('faraz_sms.line_number', '');
    }

    private function defaultNumberFormat(): NumberFormat
    {
        return NumberFormat::tryFrom((string) config('faraz_sms.number_format', 'english'))
            ?? NumberFormat::English;
    }
}
