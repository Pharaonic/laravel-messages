<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Facades\DB;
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
        $this->assertSame(
            [basename($path), '2026_12_02_000000_add_sender_index_to_messages_table.php'],
            array_map('basename', glob(dirname($path).'/*.php') ?: [])
        );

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

    public function test_the_sender_columns_are_indexed(): void
    {
        $this->assertContains('messages_sender_index', $this->indexes('messages'));
    }

    public function test_the_sender_index_follows_the_configured_table_and_rolls_back(): void
    {
        config()->set('pharaonic.messages.table', 'contact_messages');
        $this->artisan('migrate:refresh', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

        $this->assertContains('contact_messages_sender_index', $this->indexes('contact_messages'));

        require_once __DIR__.'/../../database/migrations/2026_12_02_000000_add_sender_index_to_messages_table.php';
        (new \AddSenderIndexToMessagesTable)->down();

        $this->assertNotContains('contact_messages_sender_index', $this->indexes('contact_messages'));
        $this->assertTrue(Schema::hasTable('contact_messages'));
    }

    public function test_the_sender_index_is_added_to_a_table_an_earlier_release_created(): void
    {
        require_once __DIR__.'/../../database/migrations/2026_12_02_000000_add_sender_index_to_messages_table.php';
        $migration = new \AddSenderIndexToMessagesTable;

        // The table as 6.0 and 6.1 left it, holding messages, without the index.
        $migration->down();
        DB::table('messages')->insert(['message' => 'Kept', 'sender_type' => 'App\\User', 'sender_id' => '42']);
        $this->assertNotContains('messages_sender_index', $this->indexes('messages'));

        $migration->up();

        $this->assertContains('messages_sender_index', $this->indexes('messages'));
        $this->assertSame(['Kept'], DB::table('messages')->where('sender_id', '42')->pluck('message')->all());
    }

    public function test_the_sender_index_skips_a_missing_table(): void
    {
        config()->set('pharaonic.messages.table', 'missing_messages');

        require_once __DIR__.'/../../database/migrations/2026_12_02_000000_add_sender_index_to_messages_table.php';
        $migration = new \AddSenderIndexToMessagesTable;
        $migration->up();
        $migration->down();

        $this->assertFalse(Schema::hasTable('missing_messages'));
    }

    /**
     * @return list<string>
     */
    private function indexes(string $table): array
    {
        $connection = DB::connection();
        $prefixed = $connection->getTablePrefix().$table;

        $rows = match ($connection->getDriverName()) {
            'sqlite' => $connection->select("select name as idx from sqlite_master where type = 'index' and tbl_name = ?", [$prefixed]),
            'mysql' => $connection->select('select distinct index_name as idx from information_schema.statistics where table_schema = database() and table_name = ?', [$prefixed]),
            'pgsql' => $connection->select('select indexname as idx from pg_indexes where tablename = ?', [$prefixed]),
            default => [],
        };

        return array_values(array_map(static fn (object $row): string => (string) $row->idx, $rows));
    }
}
