<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;
use Pharaonic\Laravel\Messages\Tests\TestCase;

class SendTest extends TestCase
{
    public function test_it_stores_a_guest_message(): void
    {
        $message = Message::send([
            'name' => 'Guest',
            'email' => 'guest@example.com',
            'subject' => 'Hello',
            'message' => 'Hi there',
            'ip' => '10.0.0.1',
        ]);

        $this->assertTrue($message->exists);
        $this->assertSame('Guest', $message->fresh()->name);
        $this->assertSame('10.0.0.1', $message->fresh()->ip);
        $this->assertNull($message->sender_type);
        $this->assertNull($message->sender);
        $this->assertTrue($message->isUnread());
    }

    public function test_the_sender_fills_the_attributes_left_out(): void
    {
        $user = User::create(['name' => 'Raggi', 'email' => 'raggi@example.com', 'mobile_code' => '+20', 'mobile_number' => '100']);

        $message = Message::send(['message' => 'Hi', 'email' => null], $user);
        $fresh = $message->fresh();

        $this->assertSame('Raggi', $fresh->name);
        $this->assertSame('raggi@example.com', $fresh->email);
        $this->assertSame('+20', $fresh->mobile_code);
        $this->assertSame('100', $fresh->mobile_number);
        $this->assertSame($user->getMorphClass(), $fresh->sender_type);
        $this->assertSame((string) $user->getKey(), (string) $fresh->sender_id);
        $this->assertTrue($fresh->sender->is($user));
    }

    public function test_given_attributes_win_over_the_sender(): void
    {
        $user = User::create(['name' => 'Raggi', 'email' => 'raggi@example.com']);

        $message = Message::send(['message' => 'Hi', 'name' => 'Someone', 'email' => 'someone@example.com'], $user);

        $this->assertSame('Someone', $message->fresh()->name);
        $this->assertSame('someone@example.com', $message->fresh()->email);
    }

    public function test_the_sender_and_read_state_never_come_from_the_attributes(): void
    {
        $victim = User::create(['name' => 'Admin']);
        $sender = User::create(['name' => 'Raggi']);
        $forged = ['message' => 'Hi', 'sender_type' => $victim->getMorphClass(), 'sender_id' => $victim->getKey(), 'read_at' => '2026-01-01 00:00:00'];

        $guest = Message::send($forged)->fresh();
        $this->assertNull($guest->sender_type);
        $this->assertNull($guest->sender_id);
        $this->assertNull($guest->read_at);

        $signed = Message::send($forged, $sender)->fresh();
        $this->assertTrue($signed->sender->is($sender));
        $this->assertNull($signed->read_at);
    }

    public function test_an_unsaved_sender_is_refused_before_anything_is_written(): void
    {
        try {
            Message::send(['message' => 'Hi'], new User(['name' => 'Ghost']));
            $this->fail('An unsaved sender was accepted.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('The sender of a message must be a saved model.', $exception->getMessage());
        }

        $this->assertSame(0, DB::table('messages')->count());
    }

    public function test_senders_with_integer_keys_load_eagerly_and_filter_by_morph(): void
    {
        $users = [User::create(['name' => 'One']), User::create(['name' => 'Two'])];
        Message::send(['message' => 'First'], $users[0]);
        Message::send(['message' => 'Second'], $users[1]);
        Message::send(['message' => 'Guest']);

        $messages = Message::query()->with('sender')->orderBy('id')->get();

        $this->assertTrue($messages[0]->sender->is($users[0]));
        $this->assertTrue($messages[1]->sender->is($users[1]));
        $this->assertNull($messages[2]->sender);
        $this->assertSame(['Second'], Message::query()
            ->where('sender_type', $users[1]->getMorphClass())
            ->where('sender_id', (string) $users[1]->getKey())
            ->pluck('message')->all());
    }

    public function test_it_stores_the_attachment(): void
    {
        $message = Message::send(['message' => 'See attached'], null, $this->text('brief.txt'));

        $file = $message->fresh()->file('attachment');

        $this->assertTrue($file->exists());
        $this->assertSame('brief.txt', $file->get()->upload->name);
        $this->assertStringStartsWith('/messages/attachments/', $file->get()->upload->path);
    }

    public function test_the_attachment_disk_and_path_come_from_the_configuration(): void
    {
        config()->set('filesystems.disks.inbox', ['driver' => 'local', 'root' => sys_get_temp_dir().'/pharaonic-messages-inbox']);
        Storage::fake('inbox');
        config()->set('pharaonic.messages.attachment', ['disk' => 'inbox', 'path' => 'contact']);

        $upload = Message::send(['message' => 'See attached'], null, $this->text())->file('attachment')->get()->upload;

        $this->assertSame('inbox', $upload->disk);
        $this->assertStringStartsWith('/contact/', $upload->path);
        Storage::disk('inbox')->assertExists($upload->path);
    }

    public function test_the_default_attachment_disk_is_the_uploader_disk(): void
    {
        $upload = Message::send(['message' => 'See attached'], null, $this->text())->file('attachment')->get()->upload;

        $this->assertSame('local', $upload->disk);
        Storage::disk('local')->assertExists($upload->path);
    }

    public function test_it_dispatches_message_received_once_with_the_stored_message(): void
    {
        Event::fake([MessageReceived::class]);

        $message = Message::send(['message' => 'Hi'], null, $this->text());

        Event::assertDispatchedTimes(MessageReceived::class, 1);
        Event::assertDispatched(MessageReceived::class, function (MessageReceived $event) use ($message): bool {
            return $event->message->is($message) && $event->message->exists && $event->message->file('attachment')->exists();
        });
    }

    public function test_it_uses_the_configured_table(): void
    {
        config()->set('pharaonic.messages.table', 'contact_messages');
        $this->artisan('migrate:refresh', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

        Message::send(['message' => 'Hi']);

        $this->assertSame('contact_messages', (new Message)->getTable());
        $this->assertSame(1, DB::table('contact_messages')->count());
    }

    public function test_it_uses_the_configured_connection(): void
    {
        config()->set('database.connections.inbox', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        config()->set('pharaonic.messages.connection', 'inbox');
        $this->artisan('migrate:refresh', ['--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);

        $message = Message::send(['message' => 'Hi']);

        $this->assertSame('inbox', $message->getConnectionName());
        $this->assertSame(1, DB::connection('inbox')->table('messages')->count());
        $this->assertSame('Hi', Message::query()->firstOrFail()->message);
        $this->assertSame(0, DB::table('messages')->count());
    }
}
