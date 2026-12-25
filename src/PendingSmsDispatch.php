<?php

declare(strict_types=1);

namespace FarazSms\Laravel;

use DateInterval;
use DateTimeInterface;
use FarazSms\Laravel\Data\SmsResponse;
use FarazSms\Laravel\Enums\NumberFormat;
use Illuminate\Database\Eloquent\Model;

class PendingSmsDispatch
{
    private ?string $queueName = null;
    private ?string $connectionName = null;
    private DateTimeInterface|DateInterval|int|null $delayTime = null;
    private ?int $userId = null;
    private ?int $userTargetId = null;

    public function __construct(
        private readonly FarazSmsManager $manager,
        private readonly ?bool $shouldQueue = null,
        ?string $queue = null,
        ?string $connection = null,
        DateTimeInterface|DateInterval|int|null $delay = null,
        int|Model|null $user = null,
        int|Model|null $targetUser = null,
    ) {
        $this->queueName = $queue;
        $this->connectionName = $connection;
        $this->delayTime = $delay;
        $this->userId = $this->resolveId($user);
        $this->userTargetId = $this->resolveId($targetUser);
    }

    public function onQueue(string $queue): self
    {
        $this->queueName = $queue;

        return $this;
    }

    public function onConnection(string $connection): self
    {
        $this->connectionName = $connection;

        return $this;
    }

    public function delay(DateTimeInterface|DateInterval|int $delay): self
    {
        $this->delayTime = $delay;

        return $this;
    }

    public function byUser(int|Model|null $user): self
    {
        $this->userId = $this->resolveId($user);

        return $this;
    }

    public function targetUser(int|Model|null $user): self
    {
        $this->userTargetId = $this->resolveId($user);

        return $this;
    }

    /**
     * @param  array<string, scalar>  $extraAttributes
     */
    public function otp(
        string $phone,
        string|int $code,
        string $pattern_id = 'default',
        array $extraAttributes = [],
        ?string $lineNumber = null,
        int|Model|null $userTargetId = null,
        int|Model|null $userId = null,
    ): SmsResponse {
        return $this->manager->sendOtpInternal(
            phone: $phone,
            code: $code,
            pattern_id: $pattern_id,
            extraAttributes: $extraAttributes,
            lineNumber: $lineNumber,
            forceQueue: $this->shouldQueue,
            queueName: $this->queueName,
            connectionName: $this->connectionName,
            delay: $this->delayTime,
            userId: $this->resolveId($userId) ?? $this->userId,
            userTargetId: $this->resolveId($userTargetId) ?? $this->userTargetId,
        );
    }

    /**
     * @param  array<string, scalar>  $attributes
     */
    public function pattern(
        string $phone,
        array $attributes,
        string $pattern_id = 'default',
        ?string $lineNumber = null,
        ?string $schedule = null,
        int|Model|null $userTargetId = null,
        int|Model|null $userId = null,
    ): SmsResponse {
        return $this->manager->sendPatternInternal(
            phone: $phone,
            attributes: $attributes,
            pattern_id: $pattern_id,
            lineNumber: $lineNumber,
            schedule: $schedule,
            forceQueue: $this->shouldQueue,
            queueName: $this->queueName,
            connectionName: $this->connectionName,
            delay: $this->delayTime,
            userId: $this->resolveId($userId) ?? $this->userId,
            userTargetId: $this->resolveId($userTargetId) ?? $this->userTargetId,
        );
    }

    /**
     * @param  string|array<int, string>  $recipients
     */
    public function simple(
        string|array $recipients,
        string $text,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
        int|Model|null $userTargetId = null,
        int|Model|null $userId = null,
    ): SmsResponse {
        return $this->manager->sendSimpleInternal(
            recipients: $recipients,
            text: $text,
            lineNumber: $lineNumber,
            schedule: $schedule,
            numberFormat: $numberFormat,
            forceQueue: $this->shouldQueue,
            queueName: $this->queueName,
            connectionName: $this->connectionName,
            delay: $this->delayTime,
            userId: $this->resolveId($userId) ?? $this->userId,
            userTargetId: $this->resolveId($userTargetId) ?? $this->userTargetId,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $recipients
     */
    public function keywords(
        string $text,
        array $recipients,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
        int|Model|null $userTargetId = null,
        int|Model|null $userId = null,
    ): SmsResponse {
        return $this->manager->sendKeywordsInternal(
            text: $text,
            recipients: $recipients,
            lineNumber: $lineNumber,
            schedule: $schedule,
            numberFormat: $numberFormat,
            forceQueue: $this->shouldQueue,
            queueName: $this->queueName,
            connectionName: $this->connectionName,
            delay: $this->delayTime,
            userId: $this->resolveId($userId) ?? $this->userId,
            userTargetId: $this->resolveId($userTargetId) ?? $this->userTargetId,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $peers
     */
    public function peerToPeer(
        array $peers,
        ?string $lineNumber = null,
        ?string $schedule = null,
        ?NumberFormat $numberFormat = null,
        int|Model|null $userTargetId = null,
        int|Model|null $userId = null,
    ): SmsResponse {
        return $this->manager->sendPeerToPeerInternal(
            peers: $peers,
            lineNumber: $lineNumber,
            schedule: $schedule,
            numberFormat: $numberFormat,
            forceQueue: $this->shouldQueue,
            queueName: $this->queueName,
            connectionName: $this->connectionName,
            delay: $this->delayTime,
            userId: $this->resolveId($userId) ?? $this->userId,
            userTargetId: $this->resolveId($userTargetId) ?? $this->userTargetId,
        );
    }

    public function voiceOtp(
        string $recipient,
        ?string $code = null,
        int $length = 5,
        int|Model|null $userTargetId = null,
        int|Model|null $userId = null,
    ): SmsResponse {
        return $this->manager->sendVoiceOtpInternal(
            recipient: $recipient,
            code: $code,
            length: $length,
            forceQueue: $this->shouldQueue,
            queueName: $this->queueName,
            connectionName: $this->connectionName,
            delay: $this->delayTime,
            userId: $this->resolveId($userId) ?? $this->userId,
            userTargetId: $this->resolveId($userTargetId) ?? $this->userTargetId,
        );
    }

    private function resolveId(int|Model|null $value): ?int
    {
        if ($value instanceof Model) {
            $key = $value->getKey();

            return is_numeric($key) ? (int) $key : null;
        }

        return $value;
    }
}
