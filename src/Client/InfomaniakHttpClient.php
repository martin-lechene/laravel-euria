<?php

namespace MartinLechene\Euria\Client;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\RequestOptions;
use MartinLechene\Euria\Events\RequestSent;
use MartinLechene\Euria\Events\ResponseReceived;
use MartinLechene\Euria\Events\StreamChunkReceived;
use MartinLechene\Euria\Exceptions\AuthenticationException;
use MartinLechene\Euria\Exceptions\EuriaException;
use MartinLechene\Euria\Exceptions\RateLimitException;

class InfomaniakHttpClient
{
    protected string $token;

    protected string $baseUrl;

    protected int $timeout;

    protected ?string $productId;

    protected Client $guzzle;

    public function __construct(
        string $token,
        string $baseUrl,
        int $timeout = 60,
        ?string $productId = null,
    ) {
        $this->token = $token;
        // Ancienne valeur par défaut (« …/1/ai ») : les chemins complets incluent désormais la version et le produit.
        $this->baseUrl = preg_replace('#/1/ai$#', '', rtrim($baseUrl, '/')) ?? rtrim($baseUrl, '/');
        $this->productId = $productId;
        $this->timeout = $timeout;

        $this->guzzle = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => $this->timeout,
        ]);
    }

    public function withToken(string $token): static
    {
        $clone = clone $this;
        $clone->token = $token;

        return $clone;
    }

    public function withProductId(string $productId): static
    {
        $clone = clone $this;
        $clone->productId = $productId;

        return $clone;
    }

    /**
     * Remplace {product_id} par l'identifiant du produit « AI Services » et retire le « / » initial.
     */
    public function resolve(string $endpoint): string
    {
        if (str_contains($endpoint, '{product_id}')) {
            $productId = $this->productId ?? config('euria.product_id');

            if ($productId === null || $productId === '') {
                throw new EuriaException('Infomaniak AI product id missing: set INFOMANIAK_AI_PRODUCT_ID (see GET /1/ai).');
            }

            $endpoint = str_replace('{product_id}', is_scalar($productId) ? (string) $productId : '', $endpoint);
        }

        return ltrim($endpoint, '/');
    }

    public function get(string $endpoint, array $query = []): array
    {
        try {
            $response = $this->guzzle->get($this->resolve($endpoint), [
                RequestOptions::QUERY => $query,
                RequestOptions::HEADERS => $this->headers(),
            ]);
        } catch (ClientException $e) {
            $this->handleClientException($e);
        }

        /** @var array $data */
        $data = json_decode((string) $response->getBody(), true) ?? [];

        return $data;
    }

    public function post(string $endpoint, array $payload): array
    {
        $start = microtime(true);
        event(new RequestSent($endpoint, $payload));

        try {
            $response = $this->guzzle->post($this->resolve($endpoint), [
                RequestOptions::JSON => $payload,
                RequestOptions::HEADERS => $this->headers(),
            ]);
        } catch (ClientException $e) {
            $this->handleClientException($e);
        }

        $duration = microtime(true) - $start;
        /** @var array $data */
        $data = json_decode((string) $response->getBody(), true);

        event(new ResponseReceived($endpoint, $data, $duration));

        return $data;
    }

    public function postStream(string $endpoint, array $payload): \Generator
    {
        event(new RequestSent($endpoint, $payload));

        try {
            $response = $this->guzzle->post($this->resolve($endpoint), [
                RequestOptions::JSON => array_merge($payload, ['stream' => true]),
                RequestOptions::HEADERS => $this->headers(),
                RequestOptions::STREAM => true,
            ]);
        } catch (ClientException $e) {
            $this->handleClientException($e);
        }

        $body = $response->getBody();
        $buffer = '';

        while (! $body->eof()) {
            $buffer .= $body->read(1024);

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $pos));
                $buffer = substr($buffer, $pos + 1);

                if (! str_starts_with($line, 'data:')) {
                    continue;
                }

                $json = trim(substr($line, 5));
                if ($json === '[DONE]') {
                    return;
                }

                /** @var array|null $chunk */
                $chunk = json_decode($json, true);
                if (is_array($chunk)) {
                    event(new StreamChunkReceived($chunk));
                    yield $chunk;
                }
            }
        }
    }

    public function postMultipart(string $endpoint, array $multipart): array
    {
        event(new RequestSent($endpoint, ['multipart' => true]));

        try {
            $response = $this->guzzle->post($this->resolve($endpoint), [
                RequestOptions::MULTIPART => $multipart,
                RequestOptions::HEADERS => ['Authorization' => 'Bearer ' . $this->token, 'Accept' => 'application/json'],
            ]);
        } catch (ClientException $e) {
            $this->handleClientException($e);
        }

        /** @var array $data */
        $data = json_decode((string) $response->getBody(), true);

        event(new ResponseReceived($endpoint, $data, 0.0));

        return $data;
    }

    protected function headers(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    protected function handleClientException(ClientException $e): never
    {
        $code = $e->getResponse()->getStatusCode();
        match (true) {
            $code === 401 => throw new AuthenticationException('Invalid or expired Infomaniak token.', $code, $e),
            $code === 429 => throw new RateLimitException('Rate limit exceeded.', $code, $e),
            default => throw new EuriaException($e->getMessage(), $code, $e),
        };
    }
}
