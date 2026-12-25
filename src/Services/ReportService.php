<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Services;

use FarazSms\Laravel\Client\FarazHttpClient;

class ReportService
{
    public function __construct(private readonly FarazHttpClient $client) {}

    /** @return array<string, mixed> */
    public function sendRequests(
        ?string $search = null,
        ?string $status = null,
        ?int $lineId = null,
        int $page = 1,
        int $limit = 10,
    ): array {
        return $this->client->get('/ws/v1/send_request', array_filter([
            'search' => $search,
            'status' => $status,
            'line_id' => $lineId,
            'page' => $page,
            'limit' => $limit,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /** @return array<string, mixed> */
    public function sendRequestDetails(int|string $sendRequestId): array
    {
        return $this->client->get("/ws/v1/send_request/{$sendRequestId}");
    }

    /** @return array<string, mixed> */
    public function sendRequestItems(
        int|string $sendRequestId,
        ?string $search = null,
        ?string $status = null,
        ?string $vote = null,
        int $page = 1,
        int $limit = 10,
    ): array {
        return $this->client->get("/ws/v1/send_request/{$sendRequestId}/items", array_filter([
            'search' => $search,
            'status' => $status,
            'vote' => $vote,
            'page' => $page,
            'limit' => $limit,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /** @return array<string, mixed> */
    public function inbox(int $page = 1, int $limit = 10): array
    {
        return $this->client->get('/ws/v1/inbox', compact('page', 'limit'));
    }
}
