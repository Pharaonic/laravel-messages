<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;

it('stores a guest message', function (): void {
    $message = Message::send([
        'name' => 'Guest',
        'email' => 'guest@example.com',
        'subject' => 'Hello',
        'message' => 'Hi there',
        'ip' => '10.0.0.1',
    ]);

    expect($message->exists)->toBeTrue()
        ->and($message->fresh()->name)->toBe('Guest')
        ->and($message->fresh()->ip)->toBe('10.0.0.1')
        ->and($message->sender_type)->toBeNull()
        ->and($message->sender)->toBeNull()
        ->and($message->isUnread())->toBeTrue();
});

it('fills the attributes left out from the sender', function (): void {
    $user = User::create(['name' => 'Raggi', 'email' => 'raggi@example.com', 'mobile_code' => '+20', 'mobile_number' => '100']);

    $fresh = Message::send(['message' => 'Hi', 'email' => null], $user)->fresh();

    expect($fresh->name)->toBe('Raggi')
        ->and($fresh->email)->toBe('raggi@example.com')
        ->and($fresh->mobile_code)->toBe('+20')
        ->and($fresh->mobile_number)->toBe('100')
        ->and($fresh->sender_type)->toBe($user->getMorphClass())
        ->and((string) $fresh->sender_id)->toBe((string) $user->getKey())
        ->and($fresh->sender->is($user))->toBeTrue();
});

it('lets given attributes win over the sender', function (): void {
    $user = User::create(['name' => 'Raggi', 'email' => 'raggi@example.com']);

    $fresh = Message::send(['message' => 'Hi', 'name' => 'Someone', 'email' => 'someone@example.com'], $user)->fresh();

    expect($fresh->name)->toBe('Someone')
        ->and($fresh->email)->toBe('someone@example.com');
});

it('never takes the sender or the read state from the attributes', function (): void {
    $victim = User::create(['name' => 'Admin']);
    $sender = User::create(['name' => 'Raggi']);
    $forged = ['message' => 'Hi', 'sender_type' => $victim->getMorphClass(), 'sender_id' => $victim->getKey(), 'read_at' => '2026-01-01 00:00:00'];

    $guest = Message::send($forged)->fresh();
    expect($guest->sender_type)->toBeNull()
        ->and($guest->sender_id)->toBeNull()
        ->and($guest->read_at)->toBeNull();

    $signed = Message::send($forged, $sender)->fresh();
    expect($signed->sender->is($sender))->toBeTrue()
        ->and($signed->read_at)->toBeNull();
});

it('refuses an unsaved sender before anything is written', function (): void {
    expect(fn (): Message => Message::send(['message' => 'Hi'], new User(['name' => 'Ghost'])))
        ->toThrow(InvalidArgumentException::class, 'The sender of a message must be a saved model.')
        ->and(DB::table('messages')->count())->toBe(0);
});

it('loads integer-keyed senders eagerly and filters them by morph', function (): void {
    $users = [User::create(['name' => 'One']), User::create(['name' => 'Two'])];
    Message::send(['message' => 'First'], $users[0]);
    Message::send(['message' => 'Second'], $users[1]);
    Message::send(['message' => 'Guest']);

    $messages = Message::query()->with('sender')->orderBy('id')->get();

    expect($messages[0]->sender->is($users[0]))->toBeTrue()
        ->and($messages[1]->sender->is($users[1]))->toBeTrue()
        ->and($messages[2]->sender)->toBeNull()
        ->and(Message::query()
            ->where('sender_type', $users[1]->getMorphClass())
            ->where('sender_id', (string) $users[1]->getKey())
            ->pluck('message')->all())->toBe(['Second']);
});

it('stores the attachment', function (): void {
    $file = Message::send(['message' => 'See attached'], null, $this->text('brief.txt'))->fresh()->file('attachment');

    expect($file->exists())->toBeTrue()
        ->and($file->get()->upload->name)->toBe('brief.txt')
        ->and($file->get()->upload->path)->toStartWith('/messages/attachments/');
});

it('takes the attachment disk and path from the configuration', function (): void {
    config()->set('filesystems.disks.inbox', ['driver' => 'local', 'root' => sys_get_temp_dir().'/pharaonic-messages-inbox']);
    Storage::fake('inbox');
    config()->set('pharaonic.messages.attachment', ['disk' => 'inbox', 'path' => 'contact']);

    $upload = Message::send(['message' => 'See attached'], null, $this->text())->file('attachment')->get()->upload;

    expect($upload->disk)->toBe('inbox')
        ->and($upload->path)->toStartWith('/contact/');
    Storage::disk('inbox')->assertExists($upload->path);
});

it('stores attachments on the uploader disk by default', function (): void {
    $upload = Message::send(['message' => 'See attached'], null, $this->text())->file('attachment')->get()->upload;

    expect($upload->disk)->toBe('local');
    Storage::disk('local')->assertExists($upload->path);
});

it('dispatches MessageReceived once with the stored message', function (): void {
    Event::fake([MessageReceived::class]);

    $message = Message::send(['message' => 'Hi'], null, $this->text());

    Event::assertDispatchedTimes(MessageReceived::class, 1);
    Event::assertDispatched(MessageReceived::class, function (MessageReceived $event) use ($message): bool {
        return $event->message->is($message) && $event->message->exists && $event->message->file('attachment')->exists();
    });
});

it('uses the configured table', function (): void {
    config()->set('pharaonic.messages.table', 'contact_messages');
    $this->artisan('migrate:refresh', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

    Message::send(['message' => 'Hi']);

    expect((new Message)->getTable())->toBe('contact_messages')
        ->and(DB::table('contact_messages')->count())->toBe(1);
});

it('uses the configured connection', function (): void {
    config()->set('database.connections.inbox', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    config()->set('pharaonic.messages.connection', 'inbox');
    $this->artisan('migrate:refresh', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

    $message = Message::send(['message' => 'Hi']);

    expect($message->getConnectionName())->toBe('inbox')
        ->and(DB::connection('inbox')->table('messages')->count())->toBe(1)
        ->and(Message::query()->firstOrFail()->message)->toBe('Hi')
        ->and(DB::table('messages')->count())->toBe(0);
});
