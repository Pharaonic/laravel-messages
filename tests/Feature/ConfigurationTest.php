<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Services\Settings;
use Pharaonic\Laravel\Messages\Tests\Fixtures\CustomMessage;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;

it('sends and reads a subclass through the same table', function () {
    config()->set('pharaonic.messages.model', CustomMessage::class);

    $message = CustomMessage::send(['message' => 'Hi', 'subject' => 'urgent: call back']);

    expect($message)->toBeInstanceOf(CustomMessage::class)
        ->and(CustomMessage::query()->firstOrFail()->isUrgent())->toBeTrue()
        ->and(CustomMessage::unread()->count())->toBe(1)
        ->and(Settings::model())->toBe(CustomMessage::class);
});

it('backs the deprecated messageable check with the configured model', function () {
    config()->set('pharaonic.messages.model', CustomMessage::class);
    $this->app->instance('request', Request::create('/contact', 'POST', [], [], [], ['REMOTE_ADDR' => '10.0.0.7']));

    CustomMessage::send(['message' => 'Hi', 'ip' => '10.0.0.7']);

    expect(Blade::check('messageable', 10))->toBeFalse();
});

it('refuses a model that is not a message', function () {
    config()->set('pharaonic.messages.model', User::class);

    expect(fn () => Settings::model())
        ->toThrow(InvalidArgumentException::class, 'The messages model ['.User::class.'] must be');
});

it('keeps the config class a published migration imports', function () {
    config()->set('pharaonic.messages.table', 'contact_messages');

    // A copy published by the first release of the line imports Pharaonic\Laravel\Messages\Support\Config.
    expect(\Pharaonic\Laravel\Messages\Support\Config::table())->toBe('contact_messages')
        ->and(\Pharaonic\Laravel\Messages\Support\Config::connection())->toBeNull();
});

it('works from a cached configuration', function () {
    config()->set('pharaonic.messages.table', 'contact_messages');
    config()->set('pharaonic.messages.events', false);
    $this->artisan('migrate:refresh', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

    // What config:cache writes: the merged configuration exported with var_export().
    $path = sys_get_temp_dir().'/pharaonic-messages-config-'.bin2hex(random_bytes(4)).'.php';
    file_put_contents($path, '<?php return '.var_export($this->app['config']->all(), true).';'.PHP_EOL);
    $cached = require $path;
    unlink($path);

    $this->app['config']->set($cached);

    expect($cached['pharaonic']['messages'])->toBe([
        'connection' => null, 'model' => Message::class, 'table' => 'contact_messages', 'events' => false,
        'attachment' => ['disk' => null, 'path' => 'messages/attachments'],
    ]);

    Message::send(['message' => 'Hi'], null, $this->text());

    expect(DB::table('contact_messages')->count())->toBe(1);
});
