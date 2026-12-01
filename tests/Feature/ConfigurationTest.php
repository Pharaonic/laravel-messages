<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Services\Settings;
use Pharaonic\Laravel\Messages\Tests\Fixtures\CustomMessage;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;
use Pharaonic\Laravel\Messages\Tests\TestCase;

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

    public function test_it_works_from_a_cached_configuration(): void
    {
        config()->set('pharaonic.messages.table', 'contact_messages');
        config()->set('pharaonic.messages.events', false);
        $this->artisan('migrate:refresh', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

        // What config:cache writes: the merged configuration exported with var_export().
        $path = sys_get_temp_dir().'/pharaonic-messages-config-'.bin2hex(random_bytes(4)).'.php';
        file_put_contents($path, '<?php return '.var_export($this->app['config']->all(), true).';'.PHP_EOL);
        $cached = require $path;
        unlink($path);

        $this->app['config']->set($cached);

        $this->assertSame(
            ['connection' => null, 'model' => Message::class, 'table' => 'contact_messages', 'events' => false, 'attachment' => ['disk' => null, 'path' => 'messages/attachments']],
            $cached['pharaonic']['messages']
        );

        Message::send(['message' => 'Hi'], null, $this->text());

        $this->assertSame(1, DB::table('contact_messages')->count());
    }
}
