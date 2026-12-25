<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Services;

use FarazSms\Laravel\Client\FarazHttpClient;

class VoiceService
{
    public function __construct(private readonly FarazHttpClient $client) {}

    /** @return array<string, mixed> */
    public function sendOtp(string $recipient, ?string $code = null, int $length = 5, ?string $idempotencyKey = null): array
    {
        $payload = ['recipient' => $recipient];

        if ($code !== null) {
            $payload['code'] = $code;
        } else {
            $payload['length'] = $length;
        }

        return $this->client->post('/ws/v1/voice-otp/send', $payload, $idempotencyKey);
    }

    /** @return array<string, mixed> */
    public function otpStatus(int $id): array
    {
        return $this->client->get("/ws/v1/voice-otp/{$id}");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function sendMessage(array $payload, ?string $idempotencyKey = null): array
    {
        return $this->client->post('/ws/v1/sms/voice/send', $payload, $idempotencyKey);
    }

    /** @return array<string, mixed> */
    public function calculateCost(int $fileId, int $receiverCount, ?array $afterCallSms = null): array
    {
        return $this->client->post('/ws/v1/sms/voice/calculate-cost', array_filter([
            'file_id' => $fileId,
            'receiver_count' => $receiverCount,
            'after_call_sms' => $afterCallSms,
        ], static fn (mixed $v): bool => $v !== null));
    }

    public function downloadFile(int $fileId): string
    {
        return $this->client->download('/ws/v1/sms/voice/download-file', ['file_id' => $fileId]);
    }
}
