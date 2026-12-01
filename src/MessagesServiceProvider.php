<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages;

use Illuminate\Container\Container;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Services\AfterCommit;
use Pharaonic\Laravel\Messages\Services\MessageEvents;
use Pharaonic\Laravel\Messages\Services\Settings;

class MessagesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/messages.php', 'pharaonic.messages');

        $this->app->singleton(AfterCommit::class);
        $this->app->alias(AfterCommit::class, AfterCommit::KEY);
        $this->app->singleton(MessageEvents::class);
        $this->app->alias(MessageEvents::class, MessageEvents::KEY);

        // 6.0 published the migration importing Support\Config; keep that copy working.
        if (! class_exists('Pharaonic\Laravel\Messages\Support\Config', false)) {
            class_alias(Settings::class, 'Pharaonic\Laravel\Messages\Support\Config');
        }
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'messages');

        Event::listen(TransactionBeginning::class, function (TransactionBeginning $event): void {
            AfterCommit::instance()->began($event);
        });
        Event::listen(TransactionCommitted::class, function (TransactionCommitted $event): void {
            AfterCommit::instance()->committed($event);
        });
        Event::listen(TransactionRolledBack::class, function (TransactionRolledBack $event): void {
            AfterCommit::instance()->rolledBack($event);
        });

        // Deprecated since 6.0.0: throttle with Laravel's RateLimiter instead.
        // The request is resolved from the current container on every check, so a
        // long-running worker (Octane) never reads the request it booted with.
        Blade::if('messageable', function (int $minutes = 10): bool {
            $request = Container::getInstance()->make('request');

            return $request instanceof Request && Message::messageable($request, $minutes);
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/messages.php' => $this->app->configPath('pharaonic/messages.php'),
            ], ['pharaonic', 'laravel-messages', 'pharaonic-config', 'messages-config']);

            $this->publishes([
                __DIR__.'/../database/migrations' => $this->app->databasePath('migrations'),
            ], ['pharaonic', 'laravel-messages', 'pharaonic-migrations', 'messages-migrations']);

            $this->publishes([
                __DIR__.'/../resources/lang' => $this->app->resourcePath('lang/vendor/messages'),
            ], ['pharaonic', 'laravel-messages', 'pharaonic-translations', 'messages-translations']);
        }
    }
}
