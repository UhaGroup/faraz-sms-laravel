<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Services;

use FarazSms\Laravel\Client\FarazHttpClient;

class BulkService
{
    public function __construct(private readonly FarazHttpClient $client) {}

    /** @return array<string, mixed> */
    public function provinces(): array
    {
        return $this->client->get('/ws/v1/sms/bulk/get-provinces');
    }

    /** @return array<string, mixed> */
    public function counties(?int $provinceId = null): array
    {
        return $this->client->get('/ws/v1/sms/bulk/get-counties', array_filter([
            'province_id' => $provinceId,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /** @return array<string, mixed> */
    public function cities(?int $countyId = null): array
    {
        return $this->client->get('/ws/v1/sms/bulk/get-cities', array_filter([
            'county_id' => $countyId,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function receiverCount(array $filters = []): array
    {
        return $this->client->get('/ws/v1/sms/bulk/get-receiver-count', $filters);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function send(array $payload, ?string $idempotencyKey = null): array
    {
        return $this->client->post('/ws/v1/sms/bulk/send', $payload, $idempotencyKey);
    }
}
