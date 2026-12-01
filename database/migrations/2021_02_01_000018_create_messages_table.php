<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Messages\Services\Settings;

/**
 * Released in 1.0.0; the file name and class never change. From 6.0.0 it
 * creates the `ip` and `read_at` columns, on the configured table and
 * connection. Installs that ran the 1.x version convert their table as the
 * 6.0.0 changelog shows.
 */
class CreateMessagesTable extends Migration
{
    /**
     * @return void
     */
    public function up()
    {
        Schema::connection($this->getConnection())->create($this->table(), function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('name')->nullable();
            $table->string('email')->nullable();

            $table->string('mobile_code')->nullable();
            $table->string('mobile_number')->nullable();

            $table->string('sender_type')->nullable();
            $table->string('sender_id')->nullable();

            $table->string('subject')->nullable();
            $table->text('message');

            $table->string('ip')->nullable();

            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::connection($this->getConnection())->dropIfExists($this->table());
    }

    /**
     * @return string|null
     */
    public function getConnection()
    {
        return Settings::connection();
    }

    private function table(): string
    {
        return Settings::table();
    }
}
