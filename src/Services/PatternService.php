<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Services;

use FarazSms\Laravel\Client\FarazHttpClient;

class PatternService
{
    public function __construct(private readonly FarazHttpClient $client) {}

    /** @return array<string, mixed> */
    public function list(): array
    {
        return $this->client->get('/ws/v1/patterns');
    }

    /** @return array<string, mixed> */
    public function find(string $code): array
    {
        return $this->client->get("/ws/v1/patterns/{$code}");
    }

    /**
     * @param  array<int, array{var: string, length: int, type: string}>  $vars
     * @return array<string, mixed>
     */
    public function create(
        string $text,
        string $website,
        array $vars,
        int $category = 1,
        int $share = 1,
        ?string $description = null,
    ): array {
        return $this->client->post('/ws/v1/patterns', [
            'text' => $text,
            'description' => $description ?? '',
            'share' => $share,
            'website' => $website,
            'category' => $category,
            'vars' => $vars,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(string $code, array $data): array
    {
        return $this->client->put("/ws/v1/patterns/{$code}", $data);
    }

    /** @return array<string, mixed> */
    public function delete(string $code): array
    {
        return $this->client->delete("/ws/v1/patterns/{$code}");
    }
}
