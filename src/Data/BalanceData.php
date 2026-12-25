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
        public float $balanceCount,
        public array $details = [],
        public array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromApiResponse(array $payload): self
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $details = is_array($data['details'] ?? null) ? $data['details'] : [];

        $amount = $data['balance_amount']
            ?? $data['balanceAmount']
            ?? array_sum(array_column($details, 'amount'));

        $count = $data['balance_count']
            ?? $data['balanceCount']
            ?? array_sum(array_column($details, 'count'));

        return new self(
            balanceAmount: (int) $amount,
            balanceCount: (float) $count,
            details: $details,
            raw: $payload,
        );
    }
}
