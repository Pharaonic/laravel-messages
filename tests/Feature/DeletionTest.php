<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;
use Pharaonic\Laravel\Messages\Tests\TestCase;

class DeletionTest extends TestCase
{
    public function test_deleting_a_message_detaches_its_attachment(): void
    {
        $message = Message::send(['message' => 'Hi'], null, $this->text());
        $this->assertSame(1, DB::table('files')->count());

        $message->delete();

        $this->assertSame(0, DB::table('messages')->count());
        $this->assertSame(0, DB::table('files')->count());
    }

    public function test_messages_outlive_their_sender(): void
    {
        $user = User::create(['name' => 'Raggi', 'email' => 'raggi@example.com']);
        $message = Message::send(['message' => 'Hi'], $user);

        $user->delete();
        $fresh = $message->fresh();

        $this->assertNotNull($fresh);
        $this->assertSame('Raggi', $fresh->name);
        $this->assertSame($user->getMorphClass(), $fresh->sender_type);
        $this->assertNull($fresh->sender);
    }
}
