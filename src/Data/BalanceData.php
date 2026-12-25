<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Data;

readonly class BalanceData
{
    /**
     * @param  array<int, array{count: int, rate: int, amount: int}>  $details
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public int $balanceAmount,
        public int $balanceCount,
        public array $details = [],
        public array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromApiResponse(array $payload): self
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        return new self(
            balanceAmount: (int) ($data['balanceAmount'] ?? 0),
            balanceCount: (int) ($data['balanceCount'] ?? 0),
            details: is_array($data['details'] ?? null) ? $data['details'] : [],
            raw: $payload,
        );
    }
}
