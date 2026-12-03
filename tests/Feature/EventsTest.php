<?php

declare(strict_types=1);

/*
 * MessageReceived waits for the outermost commit, never fires for rolled-back
 * messages, and can be turned off by configuration or for one callback.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Services\AfterCommit;

beforeEach(function (): void {
    $this->received = [];

    Event::listen(MessageReceived::class, function (MessageReceived $event): void {
        $this->received[] = ['message' => $event->message->message, 'level' => DB::transactionLevel()];
    });
});

it('dispatches after the write without a transaction', function (): void {
    Message::send(['message' => 'Hi']);

    expect($this->received)->toBe([['message' => 'Hi', 'level' => 0]]);
});

it('waits for the outermost commit of a caller transaction', function (): void {
    DB::transaction(function (): void {
        Message::send(['message' => 'Hi']);

        expect($this->received)->toBe([]);
    });

    expect($this->received)->toBe([['message' => 'Hi', 'level' => 0]]);
});

it('dispatches nothing when the caller rolls back', function (): void {
    DB::beginTransaction();
    Message::send(['message' => 'Hi']);
    DB::rollBack();

    expect($this->received)->toBe([])
        ->and(DB::table('messages')->count())->toBe(0)
        ->and(AfterCommit::instance()->isPending('testing'))->toBeFalse();
});

it('dispatches nothing for an inner commit followed by an outer rollback', function (): void {
    DB::beginTransaction();
    DB::transaction(function (): void {
        Message::send(['message' => 'Inner']);
    });
    expect($this->received)->toBe([]);
    DB::rollBack();

    expect($this->received)->toBe([])
        ->and(DB::table('messages')->count())->toBe(0);
});

it('drops only the messages sent inside an inner rollback', function (): void {
    DB::transaction(function (): void {
        Message::send(['message' => 'Kept']);

        DB::beginTransaction();
        Message::send(['message' => 'Dropped']);
        DB::rollBack();
    });

    expect($this->received)->toBe([['message' => 'Kept', 'level' => 0]])
        ->and(DB::table('messages')->pluck('message')->all())->toBe(['Kept']);
});

it('never lets a rolled-back message reach a later commit', function (): void {
    DB::beginTransaction();
    Message::send(['message' => 'Rolled back']);
    DB::rollBack();

    DB::transaction(function (): void {
        Message::send(['message' => 'Committed']);
    });

    expect($this->received)->toBe([['message' => 'Committed', 'level' => 0]]);
});

it('dispatches nothing and returns the unsaved message when a listener cancels the save', function (): void {
    Message::creating(fn (): bool => false);

    $message = Message::send(['message' => 'Cancelled'], null, $this->text());

    expect($message->exists)->toBeFalse()
        ->and(DB::table('messages')->count())->toBe(0)
        ->and(DB::table('files')->count())->toBe(0)
        ->and($this->received)->toBe([]);
});

it('dispatches nothing at commit for a save cancelled inside a caller transaction', function (): void {
    Message::saving(fn (Message $message): bool => $message->message !== 'Cancelled');

    DB::transaction(function (): void {
        Message::send(['message' => 'Cancelled']);
        Message::send(['message' => 'Kept']);
    });

    expect($this->received)->toBe([['message' => 'Kept', 'level' => 0]])
        ->and(AfterCommit::instance()->isPending('testing'))->toBeFalse();
});

it('turns the event off through the configuration', function (): void {
    config()->set('pharaonic.messages.events', false);

    Message::send(['message' => 'Hi']);

    expect($this->received)->toBe([])
        ->and(DB::table('messages')->count())->toBe(1);
});

it('suppresses the event and returns the callback result', function (): void {
    $message = Message::withoutMessageEvents(fn (): Message => Message::send(['message' => 'Quiet']));

    Message::send(['message' => 'Loud']);

    expect($message)->toBeInstanceOf(Message::class)
        ->and($message->exists)->toBeTrue()
        ->and($this->received)->toBe([['message' => 'Loud', 'level' => 0]]);
});

it('restores the outer scope after a nested one', function (): void {
    Message::withoutMessageEvents(function (): void {
        Message::withoutMessageEvents(fn (): Message => Message::send(['message' => 'Inner']));
        Message::send(['message' => 'Outer']);
    });

    expect($this->received)->toBe([]);
});

it('restores the scope when the callback throws', function (): void {
    expect(fn (): mixed => Message::withoutMessageEvents(function (): void {
        throw new RuntimeException('Boom');
    }))->toThrow(RuntimeException::class, 'Boom');

    Message::send(['message' => 'After']);

    expect($this->received)->toBe([['message' => 'After', 'level' => 0]]);
});

it('keeps a message suppressed when its commit comes after the scope ended', function (): void {
    DB::beginTransaction();
    Message::withoutMessageEvents(fn (): Message => Message::send(['message' => 'Quiet']));
    Message::send(['message' => 'Loud']);
    DB::commit();

    expect($this->received)->toBe([['message' => 'Loud', 'level' => 0]])
        ->and(DB::table('messages')->count())->toBe(2);
});

it('keeps eloquent events in the scope so the attachment is stored', function (): void {
    $message = Message::withoutMessageEvents(fn (): Message => Message::send(['message' => 'Quiet'], null, $this->text()));

    expect($message->fresh()->file('attachment')->exists())->toBeTrue()
        ->and($this->received)->toBe([]);
});

it('isolates consecutive operations in one worker', function (): void {
    foreach (range(1, 3) as $round) {
        DB::beginTransaction();
        Message::withoutMessageEvents(fn (): Message => Message::send(['message' => "Quiet {$round}"]));
        Message::send(['message' => "Rolled back {$round}"]);
        DB::rollBack();

        Message::send(['message' => "Sent {$round}"]);
    }

    expect(array_column($this->received, 'message'))->toBe(['Sent 1', 'Sent 2', 'Sent 3'])
        ->and(AfterCommit::instance()->isPending('testing'))->toBeFalse();
});
