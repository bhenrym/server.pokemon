<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;
use Psr\Log\LoggerInterface;

abstract class BaseApiService
{
    protected string $baseUri;
    protected array $headers = [
        'Accept' => 'application/json',
    ];
    protected float|int $timeout = 6;

    public function __construct(string $baseUri, array $options = [])
    {
        $this->baseUri = rtrim($baseUri, '/');

        if (isset($options['headers']) && is_array($options['headers'])) {
            $this->headers = array_merge($this->headers, $options['headers']);
        }
        if (isset($options['timeout'])) {
            $this->timeout = $options['timeout'];
        }
    }

    /**
     * GET request returning decoded array.
     *
     * @throws \RuntimeException
     */
    protected function get(string $endpoint, array $query = []): array
    {
        $url = $this->baseUri . '/' . ltrim($endpoint, '/');

        try {
            $request = Http::withHeaders($this->headers)
                ->withOptions(['timeout' => $this->timeout]);

            $response = $request->get($url, $query);

            // If you want to throw automatically on 4xx/5xx:
            // $response->throw();

            if (! $response->successful()) {
                // return readable error payload or throw
                $body = (string) $response->body();
                throw new \RuntimeException(sprintf(
                    'External API error: status %d, body: %s',
                    $response->status(),
                    $this->tryDecode($body)
                ));
            }

            // Try to decode as array
            $json = $response->json();

            // If response->json() returns null but body is non-empty, try manual decode
            if ($json === null && strlen((string)$response->body()) > 0) {
                $decoded = json_decode((string)$response->body(), true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new \RuntimeException('Invalid JSON from external API: ' . json_last_error_msg());
                }
                return $decoded;
            }

            return is_array($json) ? $json : [];
        } catch (RequestException $e) {
            // Re-throw as RuntimeException to be handled by controller
            throw new \RuntimeException('HTTP request failed: ' . $e->getMessage(), $e->getCode(), $e);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Unexpected error calling external API: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    protected function tryDecode(string $body)
    {
        $decoded = json_decode($body, true);
        return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $body;
    }
}
