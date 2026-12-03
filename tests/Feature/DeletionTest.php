<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;

it('detaches the attachment of a deleted message', function (): void {
    $message = Message::send(['message' => 'Hi'], null, $this->text());
    expect(DB::table('files')->count())->toBe(1);

    $message->delete();

    expect(DB::table('messages')->count())->toBe(0)
        ->and(DB::table('files')->count())->toBe(0);
});

it('keeps messages when their sender is deleted', function (): void {
    $user = User::create(['name' => 'Raggi', 'email' => 'raggi@example.com']);
    $message = Message::send(['message' => 'Hi'], $user);

    $user->delete();
    $fresh = $message->fresh();

    expect($fresh)->not->toBeNull()
        ->and($fresh->name)->toBe('Raggi')
        ->and($fresh->sender_type)->toBe($user->getMorphClass())
        ->and($fresh->sender)->toBeNull();
});
