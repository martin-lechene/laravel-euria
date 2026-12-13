<?php

use GuzzleHttp\Psr7\Response;
use MartinLechene\Euria\Client\InfomaniakHttpClient;
use MartinLechene\Euria\EuriaManager;
use MartinLechene\Euria\Facades\Euria;
use MartinLechene\Euria\Tools\Tool;
use MartinLechene\Euria\Tools\ToolRegistry;

function euriaManager($test, array $responses, ?array &$history = null): EuriaManager
{
    $client = euriaClient($responses, $history);

    return new class($test->app, $client) extends EuriaManager
    {
        public function __construct($app, protected $fakeClient)
        {
            parent::__construct($app);
        }

        protected function makeClient(): InfomaniakHttpClient
        {
            return $this->fakeClient;
        }
    };
}

it('routes manager calls to the right drivers', function () {
    $manager = euriaManager($this, [
        euriaJson(['model' => 'm', 'choices' => [['message' => ['content' => 'Bonjour']]], 'usage' => ['total_tokens' => 1]]),
        new Response(200, [], "data: {\"choices\":[{\"delta\":{\"content\":\"A\"}}]}\n\ndata: [DONE]\n\n"),
        euriaJson(['data' => [['embedding' => [0.1]]], 'usage' => []]),
        euriaJson(['data' => [['b64_json' => 'AAA']]]),
        euriaJson(['results' => [['index' => 0, 'relevance_score' => 1.0]]]),
        euriaJson(['data' => [['id' => 'qwen3']]]),
        euriaJson(['data' => [['id' => 42]]]),
    ], $history);

    $manager->withToken('t')->model('qwen3')->timeout(5);

    expect((string) $manager->text('Salut', ['messages' => [['role' => 'user', 'content' => 'Salut']], 'schema' => ['type' => 'object']]))->toBe('Bonjour')
        ->and(implode('', iterator_to_array($manager->stream('Salut'), false)))->toBe('A')
        ->and($manager->embed('x'))->not->toBeNull()
        ->and($manager->image('chat')->first())->toBe('AAA')
        ->and($manager->rerank('q', ['a'])[0]['index'])->toBe(0)
        ->and($manager->models()[0]['id'])->toBe('qwen3')
        ->and($manager->products()[0]['id'])->toBe(42)
        ->and($manager->getDefaultDriver())->toBe('text');

    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body)->not->toHaveKey('schema')->and($body['response_format']['type'])->toBe('json_schema');
});

it('transcribes through the manager', function () {
    $path = tempnam(sys_get_temp_dir(), 'euria');
    file_put_contents($path, 'a');
    $manager = euriaManager($this, [
        euriaJson(['batch_id' => 'b']),
        euriaJson(['data' => ['status' => 'success', 'data' => 'ok']]),
    ]);

    expect((string) $manager->transcribe($path, ['poll_interval' => 0]))->toBe('ok');
    unlink($path);
});

it('builds a real client from config', function () {
    $manager = new EuriaManager($this->app);
    $method = new ReflectionMethod($manager, 'makeClient');

    expect($method->invoke($manager->withToken('abc')->timeout(3)))
        ->toBeInstanceOf(InfomaniakHttpClient::class);
});

it('serialises tools and keeps a registry', function () {
    $tool = new class extends Tool
    {
        public function name(): string
        {
            return 'weather';
        }

        public function description(): string
        {
            return 'Get the weather';
        }

        public function parameters(): array
        {
            return ['type' => 'object', 'properties' => []];
        }
    };

    ToolRegistry::register($tool);

    expect($tool->toArray()['function']['name'])->toBe('weather')
        ->and($tool->handle([]))->toBeNull()
        ->and(ToolRegistry::get('weather'))->toBe($tool)
        ->and(ToolRegistry::get('nope'))->toBeNull()
        ->and(ToolRegistry::all())->toHaveCount(1);

    ToolRegistry::clear();
    expect(ToolRegistry::all())->toBeEmpty();
});

it('records every faked call', function () {
    $fake = Euria::fake();
    $fake->fakeEmbedding([0.5])->fakeAudio('hello');

    expect($fake->embed('x')->first())->not->toBeNull()
        ->and((string) $fake->transcribe('/tmp/a.mp3'))->toBe('hello')
        ->and((string) $fake->transcribe('/tmp/b.mp3'))->toBe('Fake transcription')
        ->and($fake->image('chat')->first())->toBe('https://fake.url/image.png')
        ->and($fake->recordedCalls())->toHaveCount(4);

    $fake->assertImageCalled(1);
});
