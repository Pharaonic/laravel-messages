<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Messages\Services\Settings;

/**
 * Added in 13.2.0: indexes the sender columns of the configured table, so
 * reading a sender's messages does not scan the table. It only adds an
 * index, so it runs on tables created by any earlier release, and it skips
 * a table that does not exist.
 *
 * MySQL and MariaDB index the first 191 characters of each column, which fits
 * every InnoDB row format with utf8mb4 (the full 255 characters do not).
 */
class AddSenderIndexToMessagesTable extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        if (! $schema->hasTable($this->table())) {
            return;
        }

        $connection = DB::connection($this->getConnection());

        if ($connection->getDriverName() === 'mysql') {
            $grammar = $connection->getSchemaGrammar();

            $connection->statement(sprintf(
                'alter table %s add index %s (%s(191), %s(191))',
                $grammar->wrapTable($this->table()),
                $grammar->wrap($this->index()),
                $grammar->wrap('sender_type'),
                $grammar->wrap('sender_id')
            ));

            return;
        }

        $schema->table($this->table(), function (Blueprint $table): void {
            $table->index(['sender_type', 'sender_id'], $this->index());
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());

        if (! $schema->hasTable($this->table())) {
            return;
        }

        $schema->table($this->table(), function (Blueprint $table): void {
            $table->dropIndex($this->index());
        });
    }

    public function getConnection(): ?string
    {
        return Settings::connection();
    }

    private function table(): string
    {
        return Settings::table();
    }

    private function index(): string
    {
        return str_replace(['-', '.'], '_', strtolower($this->table())).'_sender_index';
    }
}
