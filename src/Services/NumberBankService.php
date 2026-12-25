<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Services;

use FarazSms\Laravel\Client\FarazHttpClient;

class NumberBankService
{
    public function __construct(private readonly FarazHttpClient $client) {}

    /** @return array<string, mixed> */
    public function list(int $provinceId, int $cityId, ?string $search = null, ?bool $includePublicBanks = null): array
    {
        return $this->client->get('/ws/v1/number_bank', array_filter([
            'province_id' => $provinceId,
            'city_id' => $cityId,
            'search' => $search,
            'include_public_banks' => $includePublicBanks,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        return $this->client->get("/ws/v1/number_bank/{$id}");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function send(array $payload, ?string $idempotencyKey = null): array
    {
        return $this->client->post('/ws/v1/sms/bank', $payload, $idempotencyKey);
    }
}
