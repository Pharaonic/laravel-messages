<?php

declare(strict_types=1);

/*
 * sender_id is one string column for every key type: UUID, ULID and string
 * keys are stored as given and read back through the sender relation.
 */

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\Fixtures\CodeSender;
use Pharaonic\Laravel\Messages\Tests\Fixtures\UlidSender;
use Pharaonic\Laravel\Messages\Tests\Fixtures\UuidSender;

afterEach(function (): void {
    foreach (['uuid_senders', 'ulid_senders', 'code_senders'] as $table) {
        Schema::dropIfExists($table);
    }
});

function assertSendersRoundTrip(Model $first, Model $second): void
{
    Message::send(['message' => 'From the first'], $first);
    Message::send(['message' => 'From the second'], $second);

    expect(DB::table('messages')->orderBy('id')->pluck('sender_id')->all())
        ->toBe([(string) $first->getKey(), (string) $second->getKey()]);

    $messages = Message::query()->with('sender')->orderBy('id')->get();
    expect($messages[0]->sender->is($first))->toBeTrue()
        ->and($messages[1]->sender->is($second))->toBeTrue()
        ->and($messages[0]->name)->toBe('First')
        ->and(Message::query()->firstOrFail()->sender->is($first))->toBeTrue()
        ->and(Message::query()
            ->where('sender_type', $second->getMorphClass())
            ->where('sender_id', (string) $second->getKey())
            ->pluck('message')->all())->toBe(['From the second']);
}

it('stores uuid senders', function (): void {
    Schema::create('uuid_senders', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    assertSendersRoundTrip(
        UuidSender::create(['id' => '0b0e7c3e-2f43-4b9c-9a59-6f0f2a1c9d10', 'name' => 'First']),
        UuidSender::create(['id' => 'f47ac10b-58cc-4372-a567-0e02b2c3d479', 'name' => 'Second'])
    );
});

it('stores ulid senders', function (): void {
    Schema::create('ulid_senders', function (Blueprint $table): void {
        $table->char('id', 26)->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    assertSendersRoundTrip(
        UlidSender::create(['id' => '01HQ3Z8M5V7K2N4P6R8T0W2Y4A', 'name' => 'First']),
        UlidSender::create(['id' => '01HQ3Z8M5V7K2N4P6R8T0W2Y4B', 'name' => 'Second'])
    );
});

it('stores string senders', function (): void {
    Schema::create('code_senders', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->timestamps();
    });

    assertSendersRoundTrip(
        CodeSender::create(['id' => 'acme-support', 'name' => 'First']),
        CodeSender::create(['id' => str_repeat('k', 255), 'name' => 'Second'])
    );
});
