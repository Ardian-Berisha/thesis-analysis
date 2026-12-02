<?php

declare(strict_types=1);

namespace Thesis\Contract;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

final class ApiClient
{
    private Client $http;

    public function __construct(string $baseUrl)
    {
        $this->http = new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/',
            'http_errors' => false,
            'timeout' => 5,
            'headers' => ['Accept' => 'application/json'],
        ]);
    }

    /**
     * @param array<string, mixed>|null $json
     * @param array<string, string> $headers
     * @return array{status: int, body: mixed}
     */
    public function request(string $method, string $path, ?array $json = null, array $headers = []): array
    {
        $options = ['headers' => $headers];
        if ($json !== null) {
            $options['json'] = $json;
        }

        try {
            $response = $this->http->request($method, ltrim($path, '/'), $options);
        } catch (GuzzleException $e) {
            throw new \RuntimeException('Contract request failed: ' . $e->getMessage(), 0, $e);
        }

        $raw = (string) $response->getBody();
        $decoded = $raw === '' ? null : json_decode($raw, true);

        return [
            'status' => $response->getStatusCode(),
            'body' => $decoded,
        ];
    }

    /**
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    public static function bearer(string $token, array $headers = []): array
    {
        $headers['Authorization'] = 'Bearer ' . $token;

        return $headers;
    }
}
