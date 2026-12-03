<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Messages\MessagesServiceProvider;

it('registers the service provider', function (): void {
    expect($this->app->getProviders(MessagesServiceProvider::class))->not->toBeEmpty();
});

it('merges the default configuration', function (): void {
    expect(config('pharaonic.messages'))->toBe([
        'connection' => null, 'model' => \Pharaonic\Laravel\Messages\Models\Message::class, 'table' => 'messages', 'events' => true,
        'attachment' => ['disk' => null, 'path' => 'messages/attachments'],
    ]);
});

it('publishes the configuration under its four tags', function (string $tag): void {
    expect(ServiceProvider::pathsToPublish(MessagesServiceProvider::class, $tag))
        ->toContain($this->app->configPath('pharaonic/messages.php'));
})->with(['pharaonic', 'laravel-messages', 'pharaonic-config', 'messages-config']);

it('publishes the migrations under their four tags', function (string $tag): void {
    expect(ServiceProvider::pathsToPublish(MessagesServiceProvider::class, $tag))
        ->toContain($this->app->databasePath('migrations'));
})->with(['pharaonic', 'laravel-messages', 'pharaonic-migrations', 'messages-migrations']);

it('keeps the configuration and migration tags apart', function (): void {
    expect(ServiceProvider::pathsToPublish(MessagesServiceProvider::class, 'messages-migrations'))
        ->not->toContain($this->app->configPath('pharaonic/messages.php'))
        ->and(ServiceProvider::pathsToPublish(MessagesServiceProvider::class, 'messages-config'))
        ->not->toContain($this->app->databasePath('migrations'));
});

it('registers the deprecated messageable blade condition', function (): void {
    expect(Blade::check('messageable', 10))->toBeTrue()
        ->and(Blade::check('messageable'))->toBeTrue();
});
