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

beforeEach(function () {
    $this->received = [];

    Event::listen(MessageReceived::class, function (MessageReceived $event): void {
        $this->received[] = ['message' => $event->message->message, 'level' => DB::transactionLevel()];
    });
});

it('dispatches after the write without a transaction', function () {
    Message::send(['message' => 'Hi']);

    expect($this->received)->toBe([['message' => 'Hi', 'level' => 0]]);
});

it('waits for the outermost commit of a caller transaction', function () {
    DB::transaction(function (): void {
        Message::send(['message' => 'Hi']);

        expect($this->received)->toBe([]);
    });

    expect($this->received)->toBe([['message' => 'Hi', 'level' => 0]]);
});

it('dispatches nothing when the caller rolls back', function () {
    DB::beginTransaction();
    Message::send(['message' => 'Hi']);
    DB::rollBack();

    expect($this->received)->toBe([])
        ->and(DB::table('messages')->count())->toBe(0)
        ->and(AfterCommit::instance()->isPending('testing'))->toBeFalse();
});

it('dispatches nothing for an inner commit followed by an outer rollback', function () {
    DB::beginTransaction();
    DB::transaction(function (): void {
        Message::send(['message' => 'Inner']);
    });
    expect($this->received)->toBe([]);
    DB::rollBack();

    expect($this->received)->toBe([])
        ->and(DB::table('messages')->count())->toBe(0);
});

it('drops only the messages sent inside an inner rollback', function () {
    DB::transaction(function (): void {
        Message::send(['message' => 'Kept']);

        DB::beginTransaction();
        Message::send(['message' => 'Dropped']);
        DB::rollBack();
    });

    expect($this->received)->toBe([['message' => 'Kept', 'level' => 0]])
        ->and(DB::table('messages')->pluck('message')->all())->toBe(['Kept']);
});

it('never lets a rolled-back message reach a later commit', function () {
    DB::beginTransaction();
    Message::send(['message' => 'Rolled back']);
    DB::rollBack();

    DB::transaction(function (): void {
        Message::send(['message' => 'Committed']);
    });

    expect($this->received)->toBe([['message' => 'Committed', 'level' => 0]]);
});
