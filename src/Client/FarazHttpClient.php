<?php

declare(strict_types=1);

namespace FarazSms\Laravel\Client;

use FarazSms\Laravel\Exceptions\ApiRequestException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class FarazHttpClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly ?string $bearerToken = null,
        private readonly int $timeout = 15,
        private readonly int $retryTimes = 2,
        private readonly int $retrySleepMs = 300,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $uri, array $query = [], bool $useBearer = false): array
    {
        $response = $this->request(useBearer: $useBearer)->get($uri, $query);

        return $this->handleResponse($response);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function post(
        string $uri,
        array $payload = [],
        ?string $idempotencyKey = null,
        bool $useBearer = false,
    ): array {
        $request = $this->request(idempotencyKey: $idempotencyKey, useBearer: $useBearer);
        $response = $request->post($uri, $payload);

        return $this->handleResponse($response);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function put(string $uri, array $payload = [], bool $useBearer = false): array
    {
        $response = $this->request(useBearer: $useBearer)->put($uri, $payload);

        return $this->handleResponse($response);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $uri, bool $useBearer = false): array
    {
        $response = $this->request(useBearer: $useBearer)->delete($uri);

        return $this->handleResponse($response);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $files  [fieldName => filePath]
     * @return array<string, mixed>
     */
    public function postMultipart(
        string $uri,
        array $fields = [],
        array $files = [],
        ?string $idempotencyKey = null,
        bool $useBearer = false,
    ): array {
        $request = $this->request(idempotencyKey: $idempotencyKey, useBearer: $useBearer);

        foreach ($files as $fieldName => $filePath) {
            $contents = file_get_contents($filePath);
            if ($contents === false) {
                throw new ApiRequestException("Unable to read file at [{$filePath}].");
            }
            $request->attach($fieldName, $contents, basename($filePath));
        }

        $response = $request->post($uri, $fields);

        return $this->handleResponse($response);
    }

    public function download(string $uri, array $query = [], bool $useBearer = false): string
    {
        $response = $this->request(useBearer: $useBearer)->get($uri, $query);

        if ($response->failed()) {
            $this->throwApiException($response);
        }

        return $response->body();
    }

    private function request(?string $idempotencyKey = null, bool $useBearer = false): PendingRequest
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        if ($useBearer && $this->bearerToken) {
            $headers['Authorization'] = 'Bearer '.$this->bearerToken;
        } elseif ($this->apiKey !== '') {
            $headers['Api-Key'] = $this->apiKey;
        }

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $client = Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->withHeaders($headers)
            ->timeout($this->timeout);

        if ($this->retryTimes > 0) {
            $client->retry($this->retryTimes, $this->retrySleepMs, throw: false);
        }

        return $client;
    }

    /**
     * @return array<string, mixed>
     */
    private function handleResponse(Response $response): array
    {
        $json = $response->json();

        if (! is_array($json)) {
            $json = ['raw' => $response->body()];
        }

        if ($response->failed() || (($json['status'] ?? null) === 'error')) {
            $this->throwApiException($response, $json);
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>|null  $json
     */
    private function throwApiException(Response $response, ?array $json = null): never
    {
        $body = $json ?? (is_array($response->json()) ? $response->json() : ['raw' => $response->body()]);
        $message = is_string($body['message'] ?? null) && $body['message'] !== ''
            ? $body['message']
            : "FarazSMS API request failed with HTTP status {$response->status()}.";

        throw new ApiRequestException(
            message: $message,
            statusCode: $response->status(),
            responseBody: $body,
        );
    }
}
