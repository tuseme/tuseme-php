<?php

declare(strict_types=1);

namespace Tuseme;

class Messages
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Send an SMS to one or more recipients.
     *
     * @param array{
     *   content: string,
     *   recipients?: array<array{msisdn: string, name?: string}>,
     *   sender_id?: string,
     *   type?: string,
     *   priority?: string,
     *   scheduled_for?: string,
     *   timezone?: string,
     *   metadata?: array<string, mixed>,
     *   group_ids?: string[],
     *   contact_ids?: string[],
     * } $params
     * @return array<string, mixed>
     */
    public function send(array $params): array
    {
        $payload = [
            'content'   => $params['content'],
            'sender_id' => $params['sender_id'] ?? 'TUSEME-LTD',
            'type'      => $params['type'] ?? 'promotional',
            'priority'  => $params['priority'] ?? 'MEDIUM',
        ];

        if (isset($params['recipients']))   $payload['recipients']   = $params['recipients'];
        if (isset($params['group_ids']))     $payload['group_ids']    = $params['group_ids'];
        if (isset($params['contact_ids']))   $payload['contact_ids']  = $params['contact_ids'];
        if (isset($params['scheduled_for'])) {
            $payload['scheduled_for'] = $params['scheduled_for'];
            $payload['timezone']      = $params['timezone'] ?? 'Africa/Nairobi';
        }
        if (isset($params['metadata'])) $payload['metadata'] = $params['metadata'];

        return $this->http->request('POST', '/messages/send', $payload);
    }

    /** Get delivery status for a message. */
    public function get(string $messageId): array
    {
        return $this->http->request('GET', "/messages/$messageId");
    }

    /** List sent messages with pagination. */
    public function list(array $params = []): array
    {
        $query = [
            'page'      => $params['page'] ?? 1,
            'page_size' => $params['page_size'] ?? 20,
        ];
        if (isset($params['status']))    $query['status']    = $params['status'];
        if (isset($params['date_from'])) $query['date_from'] = $params['date_from'];
        if (isset($params['date_to']))   $query['date_to']   = $params['date_to'];

        return $this->http->request('GET', '/messages', null, $query);
    }
}
