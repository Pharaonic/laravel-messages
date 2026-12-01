<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Pharaonic\Laravel\Messages\MessagesServiceProvider;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;
use Pharaonic\Laravel\Messages\Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_the_unsaved_sender_message_follows_the_locale(): void
    {
        $this->assertSame('The sender of a message must be a saved model.', $this->unsavedSenderMessage());

        $this->app->setLocale('ar');
        $this->assertSame('يجب أن يكون مُرسِل الرسالة نموذجًا محفوظًا.', $this->unsavedSenderMessage());

        $this->app->setLocale('en');
        $this->assertSame('The sender of a message must be a saved model.', $this->unsavedSenderMessage());
    }

    public function test_the_application_can_override_the_lines(): void
    {
        $this->app['translator']->addLines(['messages.unsaved_sender' => 'Save the user first.'], 'en', 'messages');

        $this->assertSame('Save the user first.', $this->unsavedSenderMessage());
    }

    public function test_it_publishes_the_translations_under_their_four_tags(): void
    {
        foreach (['pharaonic', 'laravel-messages', 'pharaonic-translations', 'messages-translations'] as $tag) {
            $this->assertContains(
                $this->app->resourcePath('lang/vendor/messages'),
                ServiceProvider::pathsToPublish(MessagesServiceProvider::class, $tag),
                $tag
            );
        }
    }

    public function test_english_and_arabic_have_the_same_keys(): void
    {
        $english = require __DIR__.'/../../resources/lang/en/messages.php';
        $arabic = require __DIR__.'/../../resources/lang/ar/messages.php';

        $this->assertSame(array_keys($english), array_keys($arabic));
    }

    private function unsavedSenderMessage(): string
    {
        try {
            Message::send(['message' => 'Hi'], new User(['name' => 'Unsaved']));
        } catch (InvalidArgumentException $exception) {
            return $exception->getMessage();
        }

        $this->fail('The unsaved sender was accepted.');
    }
}
