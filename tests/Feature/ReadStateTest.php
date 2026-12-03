<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Messages\Models\Message;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('stores the read time', function (): void {
    Carbon::setTestNow('2026-11-29 10:00:00');
    $message = Message::send(['message' => 'Hi']);

    expect($message->markAsRead())->toBeTrue()
        ->and($message->fresh()->isRead())->toBeTrue()
        ->and($message->fresh()->isUnread())->toBeFalse()
        ->and($message->fresh()->read_at->format('Y-m-d H:i:s'))->toBe('2026-11-29 10:00:00');
});

it('keeps the first read time', function (): void {
    Carbon::setTestNow('2026-11-29 10:00:00');
    $message = Message::send(['message' => 'Hi']);
    $message->markAsRead();

    Carbon::setTestNow('2026-11-30 10:00:00');

    expect($message->markAsRead())->toBeTrue()
        ->and($message->fresh()->read_at->format('Y-m-d H:i:s'))->toBe('2026-11-29 10:00:00')
        ->and($message->fresh()->updated_at->format('Y-m-d H:i:s'))->toBe('2026-11-29 10:00:00');
});

it('clears the read time when marked as unread', function (): void {
    $message = Message::send(['message' => 'Hi']);
    $message->markAsRead();

    expect($message->markAsUnread())->toBeTrue()
        ->and($message->markAsUnread())->toBeTrue()
        ->and($message->fresh()->read_at)->toBeNull()
        ->and($message->fresh()->isUnread())->toBeTrue();
});

it('does not write an unsaved message', function (): void {
    $message = new Message(['message' => 'Hi']);

    expect($message->markAsRead())->toBeFalse()
        ->and($message->markAsUnread())->toBeFalse()
        ->and(DB::table('messages')->count())->toBe(0);
});

it('filters with the read and unread scopes', function (): void {
    $read = Message::send(['message' => 'Read']);
    $read->markAsRead();
    $unread = Message::send(['message' => 'Unread']);

    expect(Message::read()->pluck('id')->map('intval')->all())->toBe([$read->getKey()])
        ->and(Message::unread()->pluck('id')->map('intval')->all())->toBe([$unread->getKey()]);
});
