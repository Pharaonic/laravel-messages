<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\TestCase;

class ReadStateTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_mark_as_read_stores_the_read_time(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');
        $message = Message::send(['message' => 'Hi']);

        $this->assertTrue($message->markAsRead());

        $this->assertTrue($message->fresh()->isRead());
        $this->assertFalse($message->fresh()->isUnread());
        $this->assertSame('2026-11-29 10:00:00', $message->fresh()->read_at->format('Y-m-d H:i:s'));
    }

    public function test_mark_as_read_keeps_the_first_read_time(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');
        $message = Message::send(['message' => 'Hi']);
        $message->markAsRead();

        Carbon::setTestNow('2026-11-30 10:00:00');
        $this->assertTrue($message->markAsRead());

        $this->assertSame('2026-11-29 10:00:00', $message->fresh()->read_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-29 10:00:00', $message->fresh()->updated_at->format('Y-m-d H:i:s'));
    }

    public function test_mark_as_unread_clears_the_read_time(): void
    {
        $message = Message::send(['message' => 'Hi']);
        $message->markAsRead();

        $this->assertTrue($message->markAsUnread());
        $this->assertTrue($message->markAsUnread());

        $this->assertNull($message->fresh()->read_at);
        $this->assertTrue($message->fresh()->isUnread());
    }

    public function test_an_unsaved_message_is_not_written(): void
    {
        $message = new Message(['message' => 'Hi']);

        $this->assertFalse($message->markAsRead());
        $this->assertFalse($message->markAsUnread());
        $this->assertSame(0, DB::table('messages')->count());
    }

    public function test_the_read_and_unread_scopes(): void
    {
        $read = Message::send(['message' => 'Read']);
        $read->markAsRead();
        $unread = Message::send(['message' => 'Unread']);

        $this->assertSame([$read->getKey()], Message::read()->pluck('id')->map('intval')->all());
        $this->assertSame([$unread->getKey()], Message::unread()->pluck('id')->map('intval')->all());
    }
}
