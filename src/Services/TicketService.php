<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Services;

use FarazSms\Laravel\Client\FarazHttpClient;

class TicketService
{
    public function __construct(private readonly FarazHttpClient $client) {}

    /** @return array<string, mixed> */
    public function list(?string $search = null, ?string $status = null, ?string $departmentId = null): array
    {
        return $this->client->get('/ws/v1/ticket', array_filter([
            'search' => $search,
            'status' => $status,
            'support_department_id' => $departmentId,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /** @return array<string, mixed> */
    public function show(int|string $id): array
    {
        return $this->client->get("/ws/v1/ticket/{$id}");
    }

    /** @return array<string, mixed> */
    public function create(
        string $departmentId,
        string $title,
        string $importance,
        string $question,
        ?string $filePath = null,
    ): array {
        return $this->client->postMultipart(
            '/ws/v1/ticket',
            fields: [
                'support_department_id' => $departmentId,
                'title' => $title,
                'importance' => $importance,
                'question' => $question,
            ],
            files: $filePath ? ['files' => $filePath] : [],
        );
    }

    /** @return array<string, mixed> */
    public function reply(int|string $ticketId, string $text, ?string $filePath = null): array
    {
        return $this->client->postMultipart(
            '/ws/v1/ticket/reply',
            fields: [
                'ticket_id' => (string) $ticketId,
                'text' => $text,
            ],
            files: $filePath ? ['files' => $filePath] : [],
        );
    }

    /** @return array<string, mixed> */
    public function close(int $ticketId): array
    {
        return $this->client->post('/ws/v1/ticket/closed', ['ticket_id' => $ticketId]);
    }

    public function downloadFile(string $ticketMessageId, string $fileIndex): string
    {
        return $this->client->download('/ws/v1/ticket/file/download', [
            'ticket_message_id' => $ticketMessageId,
            'file_index' => $fileIndex,
        ]);
    }
}
