<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

it('creates the 6.x columns', function () {
    $columns = Schema::getColumnListing('messages');

    expect($columns)->toContain(
        'id', 'name', 'email', 'mobile_code', 'mobile_number', 'subject', 'message',
        'ip', 'read_at', 'sender_type', 'sender_id', 'created_at', 'updated_at'
    )->not->toContain('IP')->not->toContain('has_read');
});

it('keeps its released name and class', function () {
    $path = __DIR__.'/../../database/migrations/2021_02_01_000018_create_messages_table.php';

    expect($path)->toBeFile()
        ->and(array_map('basename', glob(dirname($path).'/*.php') ?: []))->toBe([basename($path)]);

    require_once $path;
    expect(class_exists('CreateMessagesTable', false))->toBeTrue();
});

it('rolls back the configured table on the configured connection', function () {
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
