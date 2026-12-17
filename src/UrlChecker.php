<?php

namespace App;

use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Exception\GuzzleException;

class UrlChecker
{
    private Client $client;

    public function __construct(string $uri)
    {
        $this->client = new Client([
            'base_uri' => $uri,
            'timeout'  => 5.0,
        ]);
    }

    public function check(): ?ResponseInterface
    {
        try {
            return $this->client->get('/');
        } catch (GuzzleException $e) {
            return null;
        }
    }
}
