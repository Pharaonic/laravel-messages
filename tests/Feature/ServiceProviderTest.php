<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Messages\MessagesServiceProvider;
use Pharaonic\Laravel\Messages\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_it_registers_the_service_provider(): void
    {
        $this->assertNotEmpty($this->app->getProviders(MessagesServiceProvider::class));
    }

    public function test_it_merges_the_default_configuration(): void
    {
        $this->assertSame(
            ['connection' => null, 'model' => \Pharaonic\Laravel\Messages\Models\Message::class, 'table' => 'messages', 'events' => true, 'attachment' => ['disk' => null, 'path' => 'messages/attachments']],
            config('pharaonic.messages')
        );
    }

    public function test_it_publishes_the_configuration_under_its_four_tags(): void
    {
        foreach (['pharaonic', 'laravel-messages', 'pharaonic-config', 'messages-config'] as $tag) {
            $paths = ServiceProvider::pathsToPublish(MessagesServiceProvider::class, $tag);

            $this->assertContains($this->app->configPath('pharaonic/messages.php'), $paths, $tag);
        }

        $this->assertNotContains(
            $this->app->configPath('pharaonic/messages.php'),
            ServiceProvider::pathsToPublish(MessagesServiceProvider::class, 'messages-migrations')
        );
    }

    public function test_it_publishes_the_migrations_under_their_four_tags(): void
    {
        foreach (['pharaonic', 'laravel-messages', 'pharaonic-migrations', 'messages-migrations'] as $tag) {
            $paths = ServiceProvider::pathsToPublish(MessagesServiceProvider::class, $tag);

            $this->assertContains($this->app->databasePath('migrations'), $paths, $tag);
        }

        $this->assertNotContains(
            $this->app->databasePath('migrations'),
            ServiceProvider::pathsToPublish(MessagesServiceProvider::class, 'messages-config')
        );
    }

    public function test_it_registers_the_deprecated_messageable_blade_condition(): void
    {
        $this->assertTrue(Blade::check('messageable', 10));
        $this->assertTrue(Blade::check('messageable'));
    }
}
