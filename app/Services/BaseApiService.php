<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;

abstract class BaseApiService
{
    protected string $baseUri;
    protected array $headers = [
        'Accept' => 'application/json',
        'User-Agent' => 'Laravel-Http-Client/1.0',
    ];
    protected int|float $timeout = 6;

    public function __construct(string $baseUri, array $options = [])
    {
        $this->baseUri = rtrim($baseUri, '/');

        if (!empty($options['headers']) && is_array($options['headers'])) {
            $this->headers = array_merge($this->headers, $options['headers']);
        }
        if (!empty($options['timeout'])) {
            $this->timeout = $options['timeout'];
        }
    }

    protected function get(string $endpoint, array $query = []): array
    {
        $url = $this->baseUri . '/' . ltrim($endpoint, '/');

        try {
            $response = Http::withHeaders($this->headers)
                ->withOptions(['timeout' => $this->timeout])
                ->get($url, $query);

            if (! $response->successful()) {
                throw new \RuntimeException(sprintf(
                    'External API error (%d) %s',
                    $response->status(),
                    (string) $response->body()
                ));
            }

            return $response->json() ?? [];
        } catch (RequestException $e) {
            throw new \RuntimeException('HTTP request failed: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    protected function getByUrl(string $url): array
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->withOptions(['timeout' => $this->timeout])
                ->get($url);

            if (! $response->successful()) {
                throw new \RuntimeException(sprintf(
                    'External API error (%d) %s',
                    $response->status(),
                    (string) $response->body()
                ));
            }

            return $response->json() ?? [];
        } catch (RequestException $e) {
            throw new \RuntimeException('HTTP request failed: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }
}
