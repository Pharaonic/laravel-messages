<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Services\Settings;

class MessagesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/messages.php', 'pharaonic.messages');

        // 6.0 published the migration importing Support\Config; keep that copy working.
        if (! class_exists('Pharaonic\Laravel\Messages\Support\Config', false)) {
            class_alias(Settings::class, 'Pharaonic\Laravel\Messages\Support\Config');
        }
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Deprecated since 6.0.0: throttle with Laravel's RateLimiter instead.
        $app = $this->app;

        Blade::if('messageable', function (int $minutes = 10) use ($app): bool {
            $request = $app->make('request');

            return $request instanceof Request && Message::messageable($request, $minutes);
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/messages.php' => $this->app->configPath('pharaonic/messages.php'),
            ], ['pharaonic', 'laravel-messages', 'pharaonic-config', 'messages-config']);

            $this->publishes([
                __DIR__.'/../database/migrations' => $this->app->databasePath('migrations'),
            ], ['pharaonic', 'laravel-messages', 'pharaonic-migrations', 'messages-migrations']);
        }
    }
}
