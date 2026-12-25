<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Jobs;

use FarazSms\Laravel\Client\FarazHttpClient;
use FarazSms\Laravel\Enums\SmsStatus;
use FarazSms\Laravel\Models\Sms;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendSmsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries;

    /** @var array<int, int> */
    public array $backoff;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $files
     */
    public function __construct(
        public readonly string $endpoint,
        public readonly array $payload,
        public readonly string $idempotencyKey,
        public readonly ?int $smsRecordId = null,
        public readonly array $files = [],
    ) {
        $this->tries = (int) config('faraz_sms.queue.tries', 3);
        $this->backoff = (array) config('faraz_sms.queue.backoff', [10, 30, 60]);
    }

    public function handle(FarazHttpClient $client): void
    {
        $response = $this->files !== []
            ? $client->postMultipart($this->endpoint, $this->payload, $this->files, $this->idempotencyKey)
            : $client->post($this->endpoint, $this->payload, $this->idempotencyKey);

        if ($this->smsRecordId !== null && config('faraz_sms.database.enabled', true)) {
            $sendRequestId = isset($response['data']['id']) && is_numeric($response['data']['id'])
                ? (int) $response['data']['id']
                : null;

            Sms::query()->whereKey($this->smsRecordId)->update([
                'status' => SmsStatus::Sent->value,
                'send_request_id' => $sendRequestId,
                'warnings' => $response['warnings'] ?? null,
                'response' => $response,
                'error_message' => null,
                'sent_at' => now(),
            ]);
        }
    }

    public function failed(?Throwable $exception): void
    {
        if ($this->smsRecordId !== null && config('faraz_sms.database.enabled', true)) {
            Sms::query()->whereKey($this->smsRecordId)->update([
                'status' => SmsStatus::Failed->value,
                'error_message' => $exception?->getMessage(),
            ]);
        }
    }
}
