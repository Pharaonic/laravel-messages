<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\MessagesServiceProvider;
use Pharaonic\Laravel\Messages\Services\Settings;
use Pharaonic\Laravel\Messages\Tests\Fixtures\CachedConfigApplication;
use Pharaonic\Laravel\Messages\Tests\Fixtures\CustomMessage;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;
use Symfony\Component\Process\Process;

it('sends and reads a subclass through the same table', function (): void {
    config()->set('pharaonic.messages.model', CustomMessage::class);

    $message = CustomMessage::send(['message' => 'Hi', 'subject' => 'urgent: call back']);

    expect($message)->toBeInstanceOf(CustomMessage::class)
        ->and(CustomMessage::query()->firstOrFail()->isUrgent())->toBeTrue()
        ->and(CustomMessage::unread()->count())->toBe(1)
        ->and(Settings::model())->toBe(CustomMessage::class);
});

it('backs the deprecated messageable check with the configured model', function (): void {
    config()->set('pharaonic.messages.model', CustomMessage::class);
    $this->app->instance('request', Request::create('/contact', 'POST', [], [], [], ['REMOTE_ADDR' => '10.0.0.7']));

    CustomMessage::send(['message' => 'Hi', 'ip' => '10.0.0.7']);

    expect(Blade::check('messageable', 10))->toBeFalse();
});

it('refuses a model that is not a message', function (): void {
    config()->set('pharaonic.messages.model', User::class);

    expect(fn (): string => Settings::model())
        ->toThrow(InvalidArgumentException::class, 'The messages model ['.User::class.'] must be');
});

it('keeps the config class a published migration imports', function (): void {
    config()->set('pharaonic.messages.table', 'contact_messages');

    // A copy published by the first release of the line imports Pharaonic\Laravel\Messages\Support\Config.
    expect(\Pharaonic\Laravel\Messages\Support\Config::table())->toBe('contact_messages')
        ->and(\Pharaonic\Laravel\Messages\Support\Config::connection())->toBeNull();
});

it('writes a configuration with config:cache that the package reads', function (): void {
    $base = sys_get_temp_dir().'/pharaonic-messages-cache-'.bin2hex(random_bytes(4));
    // The application's bootstrap directory is "boot": Testbench 9 would
    // require a bootstrap/app.php under the base path as its own skeleton.
    // bootstrap/cache still holds the package manifest, which the
    // application locates before the callback moves the bootstrap path.
    $boot = $base.'/boot';
    mkdir($boot.'/cache', 0777, true);
    mkdir($base.'/bootstrap/cache', 0777, true);
    mkdir($base.'/storage/framework/views', 0777, true);
    file_put_contents($boot.'/app.php', '<?php return '.CachedConfigApplication::class.'::create('
        .var_export($base, true).', fn ($app) => $app->useBootstrapPath('.var_export($boot, true).'));'.PHP_EOL);

    try {
        // The real command, in its own process like `php artisan config:cache`.
        $process = new Process([PHP_BINARY, __DIR__.'/../Fixtures/cache-config.php', $boot]);
        $process->run();
        expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput())
            ->and($boot.'/cache/config.php')->toBeFile();

        $cached = require $boot.'/cache/config.php';
        expect($cached['pharaonic']['messages'])->toBe([
            'connection' => null,
            'model' => CustomMessage::class,
            'table' => 'contact_messages',
            'events' => false,
            'attachment' => ['disk' => null, 'path' => 'contact/attachments'],
        ]);

        // A fresh application loads the cached file, and the provider does not merge over it.
        $fresh = (new Application($base))->useBootstrapPath($boot);

        try {
            (new LoadConfiguration)->bootstrap($fresh);
            $fresh->register(MessagesServiceProvider::class);

            expect($fresh->configurationIsCached())->toBeTrue()
                ->and($fresh['config']->get('pharaonic.messages'))->toBe($cached['pharaonic']['messages']);
        } finally {
            Container::setInstance($this->app);
        }
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }

    // The package runs on the cached settings.
    config()->set('pharaonic.messages', $cached['pharaonic']['messages']);
    $this->artisan('migrate:refresh', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);
    Event::fake([MessageReceived::class]);

    $message = CustomMessage::send(['message' => 'Hi'], null, $this->text());

    expect(DB::table('contact_messages')->count())->toBe(1)
        ->and((string) $message->file('attachment')->get()?->upload?->path)->toContain('contact/attachments/');
    Event::assertNotDispatched(MessageReceived::class);
});
