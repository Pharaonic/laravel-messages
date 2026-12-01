<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Services\AfterCommit;
use Pharaonic\Laravel\Messages\Tests\TestCase;

/**
 * MessageReceived waits for the outermost commit, never fires for rolled-back
 * messages, and can be turned off by configuration or for one callback.
 */
class EventsTest extends TestCase
{
    /**
     * @var list<array{message: string, level: int}>
     */
    private array $received = [];

    protected function setUp(): void
    {
        parent::setUp();

        Event::listen(MessageReceived::class, function (MessageReceived $event): void {
            $this->received[] = ['message' => $event->message->message, 'level' => DB::transactionLevel()];
        });
    }

    public function test_without_a_transaction_it_dispatches_after_the_write(): void
    {
        Message::send(['message' => 'Hi']);

        $this->assertSame([['message' => 'Hi', 'level' => 0]], $this->received);
    }

    public function test_it_waits_for_the_outermost_commit_of_a_caller_transaction(): void
    {
        DB::transaction(function (): void {
            Message::send(['message' => 'Hi']);

            $this->assertSame([], $this->received);
        });

        $this->assertSame([['message' => 'Hi', 'level' => 0]], $this->received);
    }

    public function test_it_dispatches_nothing_when_the_caller_rolls_back(): void
    {
        DB::beginTransaction();
        Message::send(['message' => 'Hi']);
        DB::rollBack();

        $this->assertSame([], $this->received);
        $this->assertSame(0, DB::table('messages')->count());
        $this->assertFalse(AfterCommit::instance()->isPending('testing'));
    }

    public function test_an_inner_commit_followed_by_an_outer_rollback_dispatches_nothing(): void
    {
        DB::beginTransaction();
        DB::transaction(function (): void {
            Message::send(['message' => 'Inner']);
        });
        $this->assertSame([], $this->received);
        DB::rollBack();

        $this->assertSame([], $this->received);
        $this->assertSame(0, DB::table('messages')->count());
    }

    public function test_an_inner_rollback_drops_only_the_messages_sent_inside_it(): void
    {
        DB::transaction(function (): void {
            Message::send(['message' => 'Kept']);

            DB::beginTransaction();
            Message::send(['message' => 'Dropped']);
            DB::rollBack();
        });

        $this->assertSame([['message' => 'Kept', 'level' => 0]], $this->received);
        $this->assertSame(['Kept'], DB::table('messages')->pluck('message')->all());
    }

    public function test_a_rolled_back_message_never_reaches_a_later_commit(): void
    {
        DB::beginTransaction();
        Message::send(['message' => 'Rolled back']);
        DB::rollBack();

        DB::transaction(function (): void {
            Message::send(['message' => 'Committed']);
        });

        $this->assertSame([['message' => 'Committed', 'level' => 0]], $this->received);
    }
}
