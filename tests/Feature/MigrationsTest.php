<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Messages\Tests\TestCase;

class MigrationsTest extends TestCase
{
    public function test_the_migration_creates_the_6_x_columns(): void
    {
        $columns = Schema::getColumnListing('messages');

        foreach (['id', 'name', 'email', 'mobile_code', 'mobile_number', 'subject', 'message', 'ip', 'read_at', 'sender_type', 'sender_id', 'created_at', 'updated_at'] as $column) {
            $this->assertContains($column, $columns);
        }

        $this->assertNotContains('IP', $columns);
        $this->assertNotContains('has_read', $columns);
    }

    public function test_the_migration_keeps_its_released_name_and_class(): void
    {
        $path = __DIR__.'/../../database/migrations/2021_02_01_000018_create_messages_table.php';

        $this->assertFileExists($path);
        $this->assertSame([basename($path)], array_map('basename', glob(dirname($path).'/*.php') ?: []));

        require_once $path;
        $this->assertTrue(class_exists('CreateMessagesTable', false));
    }

    public function test_rolling_back_drops_the_configured_table_on_the_configured_connection(): void
    {
        config()->set('database.connections.inbox', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        config()->set('pharaonic.messages.connection', 'inbox');
        config()->set('pharaonic.messages.table', 'contact_messages');

        require_once __DIR__.'/../../database/migrations/2021_02_01_000018_create_messages_table.php';
        $migration = new \CreateMessagesTable;

        $migration->up();
        $this->assertTrue(Schema::connection('inbox')->hasTable('contact_messages'));
        $this->assertSame('inbox', $migration->getConnection());

        $migration->down();
        $this->assertFalse(Schema::connection('inbox')->hasTable('contact_messages'));
        $this->assertTrue(Schema::hasTable('messages'));
    }
}
