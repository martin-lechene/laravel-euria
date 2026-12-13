<?php

use MartinLechene\Euria\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use MartinLechene\Euria\Client\InfomaniakHttpClient;

/**
 * Client Infomaniak dont Guzzle est simulé ; $history reçoit chaque requête envoyée.
 *
 * @param  array<int, Response|Throwable>  $responses
 */
function euriaClient(array $responses, ?array &$history = null, ?string $productId = '42'): InfomaniakHttpClient
{
    $history = [];
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));

    $client = new InfomaniakHttpClient('token', 'https://api.test', 60, $productId);
    $property = (new ReflectionClass($client))->getProperty('guzzle');
    $property->setValue($client, new Client(['handler' => $stack, 'base_uri' => 'https://api.test']));

    return $client;
}

function euriaJson(array $data, int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], (string) json_encode($data));
}
