<?php

declare(strict_types=1);

/*
 * The message and its attachment rows are written together or not at all.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;

it('rolls everything back when a write after the message fails', function (): void {
    Event::fake([MessageReceived::class]);
    Message::saved(function (): void {
        throw new RuntimeException('Write failed');
    });

    expect(fn (): Message => Message::send(['message' => 'Hi'], null, $this->text()))
        ->toThrow(RuntimeException::class, 'Write failed');

    expect(DB::table('messages')->count())->toBe(0)
        ->and(DB::table('files')->count())->toBe(0);
    Event::assertNotDispatched(MessageReceived::class);
});

it('removes the message, its attachment rows and the stored file when the caller rolls back', function (): void {
    DB::beginTransaction();
    Message::send(['message' => 'Hi'], null, $this->text());
    expect(DB::table('files')->count())->toBe(1)
        ->and(Storage::disk('local')->allFiles())->toHaveCount(1);
    DB::rollBack();

    expect(DB::table('messages')->count())->toBe(0)
        ->and(DB::table('files')->count())->toBe(0)
        ->and(DB::table('uploads')->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});
