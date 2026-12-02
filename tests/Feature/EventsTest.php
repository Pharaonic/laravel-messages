<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Services\AfterCommit;
use Pharaonic\Laravel\Messages\Tests\TestCase;
use RuntimeException;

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

    public function test_a_cancelled_save_dispatches_nothing_and_returns_the_unsaved_message(): void
    {
        Message::creating(fn (): bool => false);

        $message = Message::send(['message' => 'Cancelled'], null, $this->text());

        $this->assertFalse($message->exists);
        $this->assertSame(0, DB::table('messages')->count());
        $this->assertSame(0, DB::table('files')->count());
        $this->assertSame([], $this->received);
    }

    public function test_a_cancelled_save_inside_a_caller_transaction_dispatches_nothing_at_commit(): void
    {
        Message::saving(fn (Message $message): bool => $message->message !== 'Cancelled');

        DB::transaction(function (): void {
            Message::send(['message' => 'Cancelled']);
            Message::send(['message' => 'Kept']);
        });

        $this->assertSame([['message' => 'Kept', 'level' => 0]], $this->received);
        $this->assertFalse(AfterCommit::instance()->isPending('testing'));
    }

    public function test_the_configuration_turns_the_event_off(): void
    {
        config()->set('pharaonic.messages.events', false);

        Message::send(['message' => 'Hi']);

        $this->assertSame([], $this->received);
        $this->assertSame(1, DB::table('messages')->count());
    }

    public function test_without_message_events_suppresses_and_returns_the_callback_result(): void
    {
        $message = Message::withoutMessageEvents(fn (): Message => Message::send(['message' => 'Quiet']));

        Message::send(['message' => 'Loud']);

        $this->assertInstanceOf(Message::class, $message);
        $this->assertTrue($message->exists);
        $this->assertSame([['message' => 'Loud', 'level' => 0]], $this->received);
    }

    public function test_nested_scopes_restore_the_outer_scope(): void
    {
        Message::withoutMessageEvents(function (): void {
            Message::withoutMessageEvents(fn (): Message => Message::send(['message' => 'Inner']));
            Message::send(['message' => 'Outer']);
        });

        $this->assertSame([], $this->received);
    }

    public function test_the_scope_is_restored_when_the_callback_throws(): void
    {
        try {
            Message::withoutMessageEvents(function (): void {
                throw new RuntimeException('Boom');
            });
            $this->fail('The exception was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Boom', $exception->getMessage());
        }

        Message::send(['message' => 'After']);

        $this->assertSame([['message' => 'After', 'level' => 0]], $this->received);
    }

    public function test_a_commit_after_the_scope_ended_stays_suppressed(): void
    {
        DB::beginTransaction();
        Message::withoutMessageEvents(fn (): Message => Message::send(['message' => 'Quiet']));
        Message::send(['message' => 'Loud']);
        DB::commit();

        $this->assertSame([['message' => 'Loud', 'level' => 0]], $this->received);
        $this->assertSame(2, DB::table('messages')->count());
    }

    public function test_the_scope_keeps_eloquent_events_so_the_attachment_is_stored(): void
    {
        $message = Message::withoutMessageEvents(fn (): Message => Message::send(['message' => 'Quiet'], null, $this->text()));

        $this->assertTrue($message->fresh()->file('attachment')->exists());
        $this->assertSame([], $this->received);
    }

    public function test_consecutive_operations_in_one_worker_are_isolated(): void
    {
        foreach (range(1, 3) as $round) {
            DB::beginTransaction();
            Message::withoutMessageEvents(fn (): Message => Message::send(['message' => "Quiet {$round}"]));
            Message::send(['message' => "Rolled back {$round}"]);
            DB::rollBack();

            Message::send(['message' => "Sent {$round}"]);
        }

        $this->assertSame(['Sent 1', 'Sent 2', 'Sent 3'], array_column($this->received, 'message'));
        $this->assertFalse(AfterCommit::instance()->isPending('testing'));
    }
}
