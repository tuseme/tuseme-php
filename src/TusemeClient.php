<?php

declare(strict_types=1);

namespace Tuseme;

/**
 * Official Tuseme SMS API client for PHP.
 *
 * Usage:
 *   $client = new TusemeClient([
 *       'api_key'    => 'tk_test_...',
 *       'api_secret' => 'sk_test_...',
 *   ]);
 *
 *   $response = $client->messages->send([
 *       'content'    => 'Hello from Tuseme!',
 *       'sender_id'  => 'TUSEME-LTD',
 *       'recipients' => [['msisdn' => '+254712345678']],
 *   ]);
 */
class TusemeClient
{
    private HttpClient $http;
    public Messages $messages;

    public function __construct(array $config)
    {
        $apiKey    = $config['api_key'] ?? '';
        $apiSecret = $config['api_secret'] ?? '';
        $baseUrl   = $config['base_url'] ?? 'https://api.tuseme.co.ke/api/v1';
        $timeout   = $config['timeout'] ?? 30;
        $retries   = $config['max_retries'] ?? 3;

        if (empty($apiKey)) {
            throw new \InvalidArgumentException('api_key is required');
        }
        if (empty($apiSecret)) {
            throw new \InvalidArgumentException('api_secret is required');
        }

        $this->http = new HttpClient($apiKey, $apiSecret, $baseUrl, $timeout, $retries);
        $this->messages = new Messages($this->http);
    }

    public function isSandbox(): bool
    {
        return str_starts_with($this->http->getApiKey(), 'tk_test_');
    }

    public function isProduction(): bool
    {
        return str_starts_with($this->http->getApiKey(), 'tk_live_');
    }
}
