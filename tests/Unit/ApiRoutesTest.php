<?php

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use MartinLechene\Euria\Client\InfomaniakHttpClient;
use MartinLechene\Euria\Drivers\AudioDriver;
use MartinLechene\Euria\Drivers\EmbeddingDriver;
use MartinLechene\Euria\Drivers\ImageDriver;
use MartinLechene\Euria\Drivers\ModelsDriver;
use MartinLechene\Euria\Drivers\RerankDriver;
use MartinLechene\Euria\Drivers\StreamDriver;
use MartinLechene\Euria\Drivers\TextDriver;
use MartinLechene\Euria\Exceptions\AuthenticationException;
use MartinLechene\Euria\Exceptions\EuriaException;
use MartinLechene\Euria\Exceptions\RateLimitException;

it('sends chat completions to the versioned product route without streaming', function () {
    $client = euriaClient([euriaJson(['choices' => [['message' => ['content' => 'Hi']]], 'usage' => ['total_tokens' => 3]])], $history);

    (new TextDriver($client))->complete('Hello', 'qwen');

    expect((string) $history[0]['request']->getUri())->toContain('2/ai/42/openai/v1/chat/completions');
    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body['stream'])->toBeFalse()
        ->and($body['model'])->toBe('qwen')
        ->and($body['messages'][0]['content'])->toBe('Hello');
});

it('sends tools and a named json schema', function () {
    $client = euriaClient([euriaJson(['choices' => [['message' => ['content' => '{}']]]])], $history);

    (new TextDriver($client))->complete('Hi', 'm', [], [], [['type' => 'function']], ['type' => 'object']);

    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body['tools'])->toHaveCount(1)
        ->and($body['response_format']['json_schema']['name'])->toBe('response')
        ->and($body['response_format']['json_schema']['schema'])->toBe(['type' => 'object']);
});

it('resolves the product id from config when not given', function () {
    config(['euria.product_id' => '777']);
    $client = euriaClient([euriaJson(['data' => []])], $history, null);

    $client->get('/2/ai/{product_id}/openai/v1/models');

    expect($client->resolve('/2/ai/{product_id}/x'))->toBe('2/ai/777/x')
        ->and($client->withProductId('9')->resolve('/1/ai/{product_id}'))->toBe('1/ai/9');
});

it('fails clearly when no product id is configured', function () {
    config(['euria.product_id' => null]);
    $client = euriaClient([], $history, null);

    expect(fn () => $client->resolve('/2/ai/{product_id}/x'))->toThrow(EuriaException::class, 'product id');
});

it('keeps accepting the legacy /1/ai base url', function () {
    $client = new InfomaniakHttpClient('t', 'https://api.infomaniak.com/1/ai', 10, '1');
    $baseUrl = (new ReflectionClass($client))->getProperty('baseUrl')->getValue($client);

    expect($baseUrl)->toBe('https://api.infomaniak.com');
});

it('maps api errors on get and multipart calls', function () {
    $unauthorized = new ClientException('x', new Request('GET', '/'), new Response(401));
    $limited = new ClientException('x', new Request('POST', '/'), new Response(429));
    $teapot = new ClientException('x', new Request('GET', '/'), new Response(418));

    expect(fn () => euriaClient([$unauthorized])->get('/1/ai'))->toThrow(AuthenticationException::class)
        ->and(fn () => euriaClient([$limited])->postMultipart('/1/ai/{product_id}/x', []))->toThrow(RateLimitException::class)
        ->and(fn () => euriaClient([$teapot])->get('/1/ai'))->toThrow(EuriaException::class);
});

it('maps api errors on streams', function () {
    $unauthorized = new ClientException('x', new Request('POST', '/'), new Response(401));

    expect(fn () => iterator_to_array(euriaClient([$unauthorized])->postStream('/2/ai/{product_id}/x', [])))
        ->toThrow(AuthenticationException::class);
});

it('streams server-sent events line by line', function () {
    $sse = "data: {\"choices\":[{\"delta\":{\"content\":\"Hel\"}}]}\n\n"
        . "data: {\"choices\":[{\"delta\":{\"content\":\"lo\"}}]}\n\n"
        . "data: {\"choices\":[{\"delta\":{}}]}\n\n"
        . "data: [DONE]\n\n";
    $client = euriaClient([new Response(200, [], $sse)], $history);

    $parts = iterator_to_array((new StreamDriver($client))->stream('Hi', 'm'), false);

    expect(implode('', $parts))->toBe('Hello');
    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body['stream'])->toBeTrue();
});

it('calls the v1 embeddings route', function () {
    $client = euriaClient([euriaJson(['data' => [['embedding' => [0.1, 0.2]]], 'usage' => []])], $history);

    (new EmbeddingDriver($client))->embed('text', 'bge_multilingual_gemma2');

    expect((string) $history[0]['request']->getUri())->toContain('2/ai/42/openai/v1/embeddings');
});

it('generates images with api sizes and legacy aliases', function () {
    $client = euriaClient([euriaJson(['data' => [['b64_json' => 'AAA']]])], $history);

    (new ImageDriver($client))->generate('cat', null, ['count' => 2, 'format' => '1024x1792']);

    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body['n'])->toBe(2)
        ->and($body['size'])->toBe('1024x1792')
        ->and($body)->not->toHaveKey('count')
        ->and($body['model'])->toBe('sdxl_lightning')
        ->and((string) $history[0]['request']->getUri())->toContain('1/ai/42/openai/images/generations');
});

it('transcribes audio asynchronously and polls the batch result', function () {
    $path = tempnam(sys_get_temp_dir(), 'euria');
    file_put_contents($path, 'audio');
    $client = euriaClient([
        euriaJson(['batch_id' => 'b-1']),
        euriaJson(['data' => ['status' => 'processing']]),
        euriaJson(['data' => ['status' => 'success', 'data' => json_encode(['text' => 'Salut', 'language' => 'fr'])]]),
    ], $history);

    $response = (new AudioDriver($client))->transcribe($path, null, [
        'poll_interval' => 0,
        'language' => 'fr',
        'timestamp_granularities' => ['word'],
        'highlight_words' => true,
    ]);
    unlink($path);

    expect((string) $response)->toBe('Salut')
        ->and($response->language)->toBe('fr')
        ->and($response->batchId)->toBe('b-1')
        ->and((string) $history[0]['request']->getUri())->toContain('1/ai/42/openai/audio/transcriptions')
        ->and((string) $history[1]['request']->getUri())->toContain('1/ai/42/results/b-1');
    expect((string) $history[0]['request']->getBody())->toContain('timestamp_granularities[]')->toContain('true');
});

it('can return the batch id without waiting', function () {
    $path = tempnam(sys_get_temp_dir(), 'euria');
    file_put_contents($path, 'audio');
    $client = euriaClient([euriaJson(['batch_id' => 'b-2'])]);

    $response = (new AudioDriver($client))->transcribe($path, 'whisper', ['wait' => false]);
    unlink($path);

    expect($response->batchId)->toBe('b-2')->and($response->text)->toBe('');
});

it('reads plain text results and fails on failed, missing or timed out batches', function () {
    $plain = euriaClient([euriaJson(['data' => ['status' => 'success', 'data' => 'plain text']])]);
    expect((string) (new AudioDriver($plain))->waitFor('b', 0))->toBe('plain text');

    $failed = euriaClient([euriaJson(['data' => ['status' => 'failed']])]);
    expect(fn () => (new AudioDriver($failed))->waitFor('b', 0))->toThrow(EuriaException::class, 'failed');

    $slow = euriaClient([euriaJson(['data' => ['status' => 'pending']])]);
    expect(fn () => (new AudioDriver($slow))->waitFor('b', 0, 0))->toThrow(EuriaException::class, 'still');

    $path = tempnam(sys_get_temp_dir(), 'euria');
    $noBatch = euriaClient([euriaJson(['unexpected' => true])]);
    expect(fn () => (new AudioDriver($noBatch))->dispatch($path))->toThrow(EuriaException::class, 'batch_id');
    unlink($path);

    expect(fn () => @(new AudioDriver(euriaClient([])))->dispatch('/nonexistent/file.mp3'))->toThrow(EuriaException::class);
});

it('reranks documents with the cohere compatible route', function () {
    $client = euriaClient([euriaJson(['results' => [['index' => 1, 'relevance_score' => 0.9]]])], $history);

    $results = (new RerankDriver($client))->rerank('q', ['a', 'b'], null, ['top_n' => 1]);

    expect($results[0]['index'])->toBe(1);
    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body['top_n'])->toBe(1)->and($body['documents'])->toBe(['a', 'b'])
        ->and((string) $history[0]['request']->getUri())->toContain('2/ai/42/cohere/v2/rerank');
});

it('lists models and products', function () {
    $client = euriaClient([
        euriaJson(['data' => [['id' => 'qwen3', 'owned_by' => 'x']]]),
        euriaJson(['data' => [['id' => 42, 'name' => 'AI']]]),
    ], $history);

    $driver = new ModelsDriver($client);

    expect($driver->list('anthropic')[0]['id'])->toBe('qwen3')
        ->and($driver->products()[0]['id'])->toBe(42)
        ->and((string) $history[0]['request']->getUri())->toContain('2/ai/42/anthropic/v1/models')
        ->and((string) $history[1]['request']->getUri())->toEndWith('1/ai');
});
