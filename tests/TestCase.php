<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Pharaonic\Laravel\Files\FilesServiceProvider;
use Pharaonic\Laravel\Messages\MessagesServiceProvider;
use Pharaonic\Laravel\Readable\ReadableServiceProvider;
use Pharaonic\Laravel\Uploader\UploaderServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    /**
     * @var list<string>
     */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile_code')->nullable();
            $table->string('mobile_number')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');

        foreach ($this->temporaryFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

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
        $app['config']->set('database.connections.testing', self::connection());
        $app['config']->set('pharaonic.uploader.disk', 'local');
    }

    /**
     * SQLite in memory, or the server named by MESSAGES_DB (mysql, mariadb or
     * pgsql) with MESSAGES_DB_HOST, _PORT, _DATABASE, _USERNAME and _PASSWORD.
     *
     * @return array<string, mixed>
     */
    public static function connection(): array
    {
        $engine = getenv('MESSAGES_DB') ?: 'sqlite';

        if ($engine === 'sqlite') {
            return ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
        }

        $env = fn (string $key, string $default): string => getenv('MESSAGES_DB_'.$key) ?: $default;

        return [
            'driver' => $engine === 'mariadb' ? 'mysql' : $engine,
            'host' => $env('HOST', '127.0.0.1'),
            'port' => $env('PORT', $engine === 'pgsql' ? '5432' : '3306'),
            'database' => $env('DATABASE', 'messages'),
            'username' => $env('USERNAME', $engine === 'pgsql' ? 'postgres' : 'root'),
            'password' => $env('PASSWORD', ''),
            'charset' => $engine === 'pgsql' ? 'utf8' : 'utf8mb4',
            'collation' => $engine === 'pgsql' ? null : 'utf8mb4_unicode_ci',
            'prefix' => '',
            'schema' => 'public',
        ];
    }

    public function refreshDatabase(): void
    {
        if ($this->usingInMemoryDatabase()) {
            $this->refreshInMemoryDatabase();

            return;
        }

        // Has Files runs its events after real commits, so tests are not wrapped in a transaction.
        $this->artisan('migrate:fresh');
    }

    protected function text(string $name = 'notes.txt', string $content = "Some plain notes.\n"): UploadedFile
    {
        $directory = sys_get_temp_dir().'/pharaonic-messages-tests/'.bin2hex(random_bytes(6));
        @mkdir($directory, 0777, true);

        $path = $directory.'/'.$name;
        file_put_contents($path, $content);
        $this->temporaryFiles[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }
}
