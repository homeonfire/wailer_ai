<?php

namespace AI_seller;

use GuzzleHttp\Client;

class Radist
{
    private string $api_key;
    private $client;
    private int $company_id;

    public function __construct($api_key, $company_id)
    {
        $this->api_key = $api_key;
        $this->client = new Client();
        $this->company_id = $company_id;
    }

    public function get_webhooks(): void
    {
        $result = $this->client->request('GET', "https://api.radist.online/v2/companies/$this->company_id/webhooks/",
            [
                'headers' => [
                    'X-Api-Key' => $this->api_key,
                    'Content-Type' => 'application/json',
                ]
            ]
        );

    }

    public function set_webhook($url, $connection_id): void
    {
        $result = $this->client->request('POST', "https://api.radist.online/v2/companies/$this->company_id/webhooks/",
            [
                'headers' => [
                    'X-Api-Key' => $this->api_key,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'url' => $url,
                    'events' => ['messages.create'],
                    'connection_id' => $connection_id
                ]
            ]
        );

    }

    public function send_message($connection_id, $chat_id, $text): void
    {
        $result = $this->client->request('POST', "https://api.radist.online/v2/companies/$this->company_id/messaging/messages/",
            [
                'headers' => [
                    'X-Api-Key' => $this->api_key,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'connection_id' => $connection_id,
                    'chat_id' => $chat_id,
                    'mode' => 'async',
                    'message_type' => 'text',
                    'text' => [
                        'text' => $text
                    ]
                ]
            ]
        );
    }
}