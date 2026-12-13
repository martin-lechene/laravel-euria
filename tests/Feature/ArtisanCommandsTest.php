<?php

use MartinLechene\Euria\EuriaManager;
use MartinLechene\Euria\Facades\Euria;

it('euria:models displays the models', function () {
    $manager = Mockery::mock(EuriaManager::class);
    $manager->shouldReceive('models')->with('openai')->andReturn([['id' => 'qwen3', 'owned_by' => 'infomaniak']]);
    $this->app->instance(EuriaManager::class, $manager);

    $this->artisan('euria:models')
        ->expectsOutputToContain('qwen3')
        ->assertExitCode(0);
});

it('euria:models reports api errors', function () {
    $manager = Mockery::mock(EuriaManager::class);
    $manager->shouldReceive('models')->andThrow(new RuntimeException('boom'));
    $this->app->instance(EuriaManager::class, $manager);

    $this->artisan('euria:models')->expectsOutputToContain('boom')->assertExitCode(1);
});

it('euria:products displays the products', function () {
    $manager = Mockery::mock(EuriaManager::class);
    $manager->shouldReceive('products')->andReturn([['id' => 42, 'name' => 'My AI']]);
    $this->app->instance(EuriaManager::class, $manager);

    $this->artisan('euria:products')->expectsOutputToContain('My AI')->assertExitCode(0);
});

it('euria:products reports api errors', function () {
    $manager = Mockery::mock(EuriaManager::class);
    $manager->shouldReceive('products')->andThrow(new RuntimeException('nope'));
    $this->app->instance(EuriaManager::class, $manager);

    $this->artisan('euria:products')->expectsOutputToContain('nope')->assertExitCode(1);
});

it('euria:test succeeds with a fake', function () {
    Euria::fake()->fakeText('OK');

    $this->artisan('euria:test')->expectsOutputToContain('Connection successful')->assertExitCode(0);
});
