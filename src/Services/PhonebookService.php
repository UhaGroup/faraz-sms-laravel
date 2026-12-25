<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Services;

use FarazSms\Laravel\Client\FarazHttpClient;

class PhonebookService
{
    public function __construct(private readonly FarazHttpClient $client) {}

    /** @return array<string, mixed> */
    public function list(int $page = 1, int $limit = 10): array
    {
        return $this->client->get('/ws/v1/phone_book', compact('page', 'limit'));
    }

    /**
     * @param  array<int, int>  $attributes
     * @return array<string, mixed>
     */
    public function create(string $title, array $attributes = []): array
    {
        return $this->client->post('/ws/v1/phone_book', [
            'title' => $title,
            'attributes' => $attributes,
        ]);
    }

    /**
     * @param  array<int, int>  $attributes
     * @return array<string, mixed>
     */
    public function update(int|string $id, string $title, array $attributes = []): array
    {
        return $this->client->put("/ws/v1/phone_book/{$id}", [
            'title' => $title,
            'attributes' => $attributes,
        ]);
    }

    /** @return array<string, mixed> */
    public function contacts(?int $phoneBookId = null, ?string $search = null, int $page = 1, int $limit = 10): array
    {
        return $this->client->get('/ws/v1/phone_book_data', array_filter([
            'phone_book_id' => $phoneBookId,
            'search' => $search,
            'page' => $page,
            'limit' => $limit,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function addContact(array $data): array
    {
        return $this->client->post('/ws/v1/phone_book_data', $data);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function bulkUpsertContacts(int $phoneBookId, array $items): array
    {
        return $this->client->post('/ws/v1/phone_book_data/bulk-upsert', [
            'phone_book_id' => $phoneBookId,
            'items' => $items,
        ]);
    }

    /** @return array<string, mixed> */
    public function excelUpsertContacts(int $phoneBookId, string $filePath): array
    {
        return $this->client->postMultipart(
            '/ws/v1/phone_book_data/excel-upsert',
            fields: ['phone_book_id' => $phoneBookId],
            files: ['file' => $filePath],
        );
    }

    /** @return array<string, mixed> */
    public function deleteContact(int|string $id): array
    {
        return $this->client->delete("/ws/v1/phone_book_data/{$id}");
    }

    /** @return array<string, mixed> */
    public function attributes(?string $type = null, ?string $search = null, int $page = 1, int $limit = 10): array
    {
        return $this->client->get('/ws/v1/phone_book_attribute', array_filter([
            'type' => $type,
            'search' => $search,
            'page' => $page,
            'limit' => $limit,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /** @return array<string, mixed> */
    public function createAttribute(string $title, string $type = 'string'): array
    {
        return $this->client->post('/ws/v1/phone_book_attribute', [
            'title' => $title,
            'type' => $type,
        ]);
    }
}
