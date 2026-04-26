<?php

declare(strict_types=1);

namespace Tuseme;

class HttpClient
{
    private string $apiKey;
    private string $apiSecret;
    private string $baseUrl;
    private int $timeout;
    private int $maxRetries;
    private ?string $accessToken = null;
    private int $tokenExpiresAt = 0;

    public function __construct(
        string $apiKey,
        string $apiSecret,
        string $baseUrl,
        int $timeout,
        int $maxRetries,
    ) {
        $this->apiKey     = $apiKey;
        $this->apiSecret  = $apiSecret;
        $this->baseUrl    = rtrim($baseUrl, '/');
        $this->timeout    = $timeout;
        $this->maxRetries = $maxRetries;
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    private function authenticate(): void
    {
        $response = $this->curlRequest('POST', '/auth/login', [
            'api_key'    => $this->apiKey,
            'api_secret' => $this->apiSecret,
        ], false);

        if (!isset($response['access_token'])) {
            throw new TusemeException('Authentication failed: invalid credentials', 401);
        }

        $this->accessToken    = $response['access_token'];
        $this->tokenExpiresAt = time() + ($response['expires_in'] ?? 3600) - 60;
    }

    private function ensureAuth(): void
    {
        if (!$this->accessToken || time() >= $this->tokenExpiresAt) {
            $this->authenticate();
        }
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, mixed>|null $params
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, ?array $body = null, ?array $params = null): array
    {
        $this->ensureAuth();

        $lastException = null;
        for ($attempt = 1; $attempt <= $this->maxRetries; $attempt++) {
            try {
                $url = $path;
                if ($params) {
                    $url .= '?' . http_build_query($params);
                }
                return $this->curlRequest($method, $url, $body, true);
            } catch (TusemeException $e) {
                $lastException = $e;
                if ($e->getCode() >= 500 || $e->getCode() === 429) {
                    if ($attempt < $this->maxRetries) {
                        $wait = (int)(0.5 * pow(2, $attempt - 1) * 1000000);
                        usleep($wait);
                        continue;
                    }
                }
                throw $e;
            }
        }
        throw $lastException;
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    private function curlRequest(string $method, string $path, ?array $body, bool $withAuth): array
    {
        $url = $this->baseUrl . $path;
        $ch  = curl_init();

        $headers = [
            'Content-Type: application/json',
            'User-Agent: tuseme-php/1.0.0',
        ];

        if ($withAuth && $this->accessToken) {
            $headers[] = 'Authorization: Bearer ' . $this->accessToken;
        }

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $response   = curl_exec($ch);
        $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error      = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new TusemeException("Network error: $error", 0);
        }

        $data = json_decode($response, true) ?: [];

        if ($statusCode === 401) {
            throw new TusemeException($data['detail'] ?? 'Authentication failed', 401);
        }
        if ($statusCode === 400) {
            throw new TusemeException('Validation error: ' . json_encode($data['detail'] ?? $data), 400);
        }
        if ($statusCode === 429) {
            throw new TusemeException('Rate limit exceeded', 429);
        }
        if ($statusCode >= 500) {
            throw new TusemeException("Server error: $statusCode", $statusCode);
        }
        if ($statusCode >= 400) {
            throw new TusemeException("API error: $statusCode", $statusCode);
        }

        return $data;
    }
}
