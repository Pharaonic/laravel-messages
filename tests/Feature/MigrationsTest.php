<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('creates the 6.x columns', function (): void {
    $columns = Schema::getColumnListing('messages');

    expect($columns)->toContain(
        'id', 'name', 'email', 'mobile_code', 'mobile_number', 'subject', 'message',
        'ip', 'read_at', 'sender_type', 'sender_id', 'created_at', 'updated_at'
    )->not->toContain('IP')->not->toContain('has_read');
});

it('keeps its released name and class', function (): void {
    $path = __DIR__.'/../../database/migrations/2021_02_01_000018_create_messages_table.php';

    expect($path)->toBeFile()
        ->and(array_map('basename', glob(dirname($path).'/*.php') ?: []))
        ->toBe([basename($path), '2026_12_02_000000_add_sender_index_to_messages_table.php']);

    require_once $path;
    expect(class_exists('CreateMessagesTable', false))->toBeTrue();
});

it('rolls back the configured table on the configured connection', function (): void {
    config()->set('database.connections.inbox', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    config()->set('pharaonic.messages.connection', 'inbox');
    config()->set('pharaonic.messages.table', 'contact_messages');

    require_once __DIR__.'/../../database/migrations/2021_02_01_000018_create_messages_table.php';
    $migration = new CreateMessagesTable;

    $migration->up();
    expect(Schema::connection('inbox')->hasTable('contact_messages'))->toBeTrue()
        ->and($migration->getConnection())->toBe('inbox');

    $migration->down();
    expect(Schema::connection('inbox')->hasTable('contact_messages'))->toBeFalse()
        ->and(Schema::hasTable('messages'))->toBeTrue();
});

/**
 * @return list<string>
 */
function messageIndexes(string $table): array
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

it('indexes the sender columns', function (): void {
    expect(messageIndexes('messages'))->toContain('messages_sender_index');
});

it('indexes the configured table and rolls the index back', function (): void {
    config()->set('pharaonic.messages.table', 'contact_messages');
    $this->artisan('migrate:refresh', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

    expect(messageIndexes('contact_messages'))->toContain('contact_messages_sender_index');

    require_once __DIR__.'/../../database/migrations/2026_12_02_000000_add_sender_index_to_messages_table.php';
    (new AddSenderIndexToMessagesTable)->down();

    expect(messageIndexes('contact_messages'))->not->toContain('contact_messages_sender_index')
        ->and(Schema::hasTable('contact_messages'))->toBeTrue();
});

it('adds the sender index to a table an earlier release created', function (): void {
    require_once __DIR__.'/../../database/migrations/2026_12_02_000000_add_sender_index_to_messages_table.php';
    $migration = new AddSenderIndexToMessagesTable;

    // The table as 10.0 and 10.1 left it, holding messages, without the index.
    $migration->down();
    DB::table('messages')->insert(['message' => 'Kept', 'sender_type' => 'App\\User', 'sender_id' => '42']);
    expect(messageIndexes('messages'))->not->toContain('messages_sender_index');

    $migration->up();

    expect(messageIndexes('messages'))->toContain('messages_sender_index')
        ->and(DB::table('messages')->where('sender_id', '42')->pluck('message')->all())->toBe(['Kept']);
});

it('skips the sender index for a missing table', function (): void {
    config()->set('pharaonic.messages.table', 'missing_messages');

    require_once __DIR__.'/../../database/migrations/2026_12_02_000000_add_sender_index_to_messages_table.php';
    $migration = new AddSenderIndexToMessagesTable;
    $migration->up();
    $migration->down();

    expect(Schema::hasTable('missing_messages'))->toBeFalse();
});
