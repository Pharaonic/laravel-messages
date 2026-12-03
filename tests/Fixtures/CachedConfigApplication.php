<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Fixtures;

use Intervention\Image\ImageServiceProvider;
use Orchestra\Testbench\Foundation\Application;
use Pharaonic\Laravel\Files\FilesServiceProvider;
use Pharaonic\Laravel\Messages\MessagesServiceProvider;
use Pharaonic\Laravel\Messages\Tests\TestCase;
use Pharaonic\Laravel\Readable\ReadableServiceProvider;
use Pharaonic\Laravel\Uploader\UploaderServiceProvider;

/**
 * The application bootstrap/app.php returns in the config:cache test: the
 * package installed, with settings an application would publish.
 */
class CachedConfigApplication extends Application
{
    protected function getPackageProviders($app): array
    {
        return [
            ImageServiceProvider::class,
            ReadableServiceProvider::class,
            UploaderServiceProvider::class,
            FilesServiceProvider::class,
            MessagesServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', TestCase::connection());
        $app['config']->set('pharaonic.uploader.disk', 'local');
        $app['config']->set('pharaonic.messages.model', CustomMessage::class);
        $app['config']->set('pharaonic.messages.table', 'contact_messages');
        $app['config']->set('pharaonic.messages.events', false);
        $app['config']->set('pharaonic.messages.attachment.path', 'contact/attachments');
    }
}
