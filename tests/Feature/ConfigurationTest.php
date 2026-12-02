<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\MessagesServiceProvider;
use Pharaonic\Laravel\Messages\Services\Settings;
use Pharaonic\Laravel\Messages\Tests\Fixtures\CachedConfigApplication;
use Pharaonic\Laravel\Messages\Tests\Fixtures\CustomMessage;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;
use Pharaonic\Laravel\Messages\Tests\TestCase;
use Symfony\Component\Process\Process;

class ConfigurationTest extends TestCase
{
    public function test_a_subclass_sends_and_reads_through_the_same_table(): void
    {
        config()->set('pharaonic.messages.model', CustomMessage::class);

        $message = CustomMessage::send(['message' => 'Hi', 'subject' => 'urgent: call back']);

        $this->assertInstanceOf(CustomMessage::class, $message);
        $this->assertTrue(CustomMessage::query()->firstOrFail()->isUrgent());
        $this->assertSame(1, CustomMessage::unread()->count());
        $this->assertSame(CustomMessage::class, Settings::model());
    }

    public function test_the_configured_model_backs_the_deprecated_messageable_check(): void
    {
        config()->set('pharaonic.messages.model', CustomMessage::class);
        $request = Request::create('/contact', 'POST', [], [], [], ['REMOTE_ADDR' => '10.0.0.7']);
        $this->app->instance('request', $request);

        CustomMessage::send(['message' => 'Hi', 'ip' => '10.0.0.7']);

        $this->assertFalse(Blade::check('messageable', 10));
    }

    public function test_a_model_that_is_not_a_message_is_refused(): void
    {
        config()->set('pharaonic.messages.model', User::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The messages model ['.User::class.'] must be');

        Settings::model();
    }

    public function test_the_published_6_0_migration_still_finds_its_config_class(): void
    {
        config()->set('pharaonic.messages.table', 'contact_messages');

        // A copy published by 6.0.0 imports Pharaonic\Laravel\Messages\Support\Config.
        $this->assertSame('contact_messages', \Pharaonic\Laravel\Messages\Support\Config::table());
        $this->assertNull(\Pharaonic\Laravel\Messages\Support\Config::connection());
    }

    public function test_config_cache_writes_a_configuration_the_package_reads(): void
    {
        $base = sys_get_temp_dir().'/pharaonic-messages-cache-'.bin2hex(random_bytes(4));
        mkdir($base.'/bootstrap/cache', 0777, true);
        mkdir($base.'/storage/framework/views', 0777, true);
        file_put_contents($base.'/bootstrap/app.php', '<?php return '.CachedConfigApplication::class.'::create('.var_export($base, true).');'.PHP_EOL);

        try {
            // The real command, in its own process like `php artisan config:cache`.
            $process = new Process([PHP_BINARY, __DIR__.'/../Fixtures/cache-config.php', $base]);
            $process->run();
            $this->assertSame(0, $process->getExitCode(), $process->getOutput().$process->getErrorOutput());
            $this->assertFileExists($base.'/bootstrap/cache/config.php', $process->getOutput());

            $cached = require $base.'/bootstrap/cache/config.php';
            $this->assertSame([
                'connection' => null,
                'model' => CustomMessage::class,
                'table' => 'contact_messages',
                'events' => false,
                'attachment' => ['disk' => null, 'path' => 'contact/attachments'],
            ], $cached['pharaonic']['messages']);

            // A fresh application loads the cached file, and the provider does not merge over it.
            $fresh = new Application($base);

            try {
                (new LoadConfiguration)->bootstrap($fresh);
                $fresh->register(MessagesServiceProvider::class);

                $this->assertTrue($fresh->configurationIsCached());
                $this->assertSame($cached['pharaonic']['messages'], $fresh['config']->get('pharaonic.messages'));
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

        $this->assertSame(1, DB::table('contact_messages')->count());
        $this->assertStringContainsString('contact/attachments/', (string) $message->file('attachment')->get()?->upload?->path);
        Event::assertNotDispatched(MessageReceived::class);
    }
}
