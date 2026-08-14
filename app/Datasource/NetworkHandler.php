<?php

namespace App\Datasource;

use App\Exceptions\GraphQLException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin REST client used by Service classes to talk to a downstream
 * microservice. Every GraphQL resolver goes through a Service, and
 * every Service goes through a NetworkHandler — resolvers never call
 * Http::* directly.
 */
class NetworkHandler
{
    protected string $baseUrl;

    protected $httpClient;

    public function __construct(string $baseUrl, array $headers = [])
    {
        $this->baseUrl = rtrim($baseUrl, '/');

        $authToken = request()->bearerToken();

        $defaultHeaders = [
            'Authorization' => $authToken ? 'Bearer ' . $authToken : null,
        ];

        $this->httpClient = Http::withHeaders(array_filter(array_merge($defaultHeaders, $headers)))
            ->timeout(30);
    }

    protected function url(string $path): string
    {
        return $this->baseUrl . '/' . ltrim($path, '/');
    }

    protected function handleResponse(Response $response)
    {
        if ($response->failed()) {
            $body = $response->json();
            $message = $body['message'] ?? $response->body();

            throw new GraphQLException($message);
        }

        return $response->json();
    }

    public function get(string $path, array $query = [])
    {
        return $this->handleResponse(
            $this->httpClient->get($this->url($path), $query)
        );
    }

    public function post(string $path, array $data = [])
    {
        return $this->handleResponse(
            $this->httpClient->post($this->url($path), $data)
        );
    }

    public function put(string $path, array $data = [])
    {
        return $this->handleResponse(
            $this->httpClient->put($this->url($path), $data)
        );
    }

    public function patch(string $path, array $data = [])
    {
        return $this->handleResponse(
            $this->httpClient->patch($this->url($path), $data)
        );
    }

    public function delete(string $path)
    {
        return $this->handleResponse(
            $this->httpClient->delete($this->url($path))
        );
    }
}
