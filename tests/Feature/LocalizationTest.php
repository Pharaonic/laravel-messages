<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Messages\MessagesServiceProvider;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;

beforeEach(function (): void {
    $this->unsavedSenderMessage = function (): string {
        try {
            Message::send(['message' => 'Hi'], new User(['name' => 'Unsaved']));
        } catch (InvalidArgumentException $exception) {
            return $exception->getMessage();
        }

        throw new LogicException('The unsaved sender was accepted.');
    };
});

it('follows the locale in the unsaved sender message', function (): void {
    expect(($this->unsavedSenderMessage)())->toBe('The sender of a message must be a saved model.');

    $this->app->setLocale('ar');
    expect(($this->unsavedSenderMessage)())->toBe('يجب أن يكون مُرسِل الرسالة نموذجًا محفوظًا.');

    $this->app->setLocale('en');
    expect(($this->unsavedSenderMessage)())->toBe('The sender of a message must be a saved model.');
});

it('lets the application override the lines', function (): void {
    $this->app['translator']->addLines(['messages.unsaved_sender' => 'Save the user first.'], 'en', 'messages');

    expect(($this->unsavedSenderMessage)())->toBe('Save the user first.');
});

it('publishes the translations under their four tags', function (string $tag): void {
    expect(ServiceProvider::pathsToPublish(MessagesServiceProvider::class, $tag))
        ->toContain($this->app->resourcePath('lang/vendor/messages'));
})->with(['pharaonic', 'laravel-messages', 'pharaonic-translations', 'messages-translations']);

it('has the same keys in English and Arabic', function (): void {
    $english = require __DIR__.'/../../resources/lang/en/messages.php';
    $arabic = require __DIR__.'/../../resources/lang/ar/messages.php';

    expect(array_keys($arabic))->toBe(array_keys($english));
});
