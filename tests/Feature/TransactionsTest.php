<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\TestCase;
use RuntimeException;

/**
 * The message and its attachment rows are written together or not at all.
 */
class TransactionsTest extends TestCase
{
    public function test_a_failure_after_the_message_is_written_rolls_everything_back(): void
    {
        Event::fake([MessageReceived::class]);
        Message::saved(function (): void {
            throw new RuntimeException('Write failed');
        });

        try {
            Message::send(['message' => 'Hi'], null, $this->text());
            $this->fail('The failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Write failed', $exception->getMessage());
        }

        $this->assertSame(0, DB::table('messages')->count());
        $this->assertSame(0, DB::table('files')->count());
        Event::assertNotDispatched(MessageReceived::class);
    }

    public function test_a_caller_rollback_removes_the_message_its_attachment_rows_and_the_stored_file(): void
    {
        DB::beginTransaction();
        Message::send(['message' => 'Hi'], null, $this->text());
        $this->assertSame(1, DB::table('files')->count());
        $this->assertCount(1, Storage::disk('local')->allFiles());
        DB::rollBack();

        $this->assertSame(0, DB::table('messages')->count());
        $this->assertSame(0, DB::table('files')->count());
        $this->assertSame(0, DB::table('uploads')->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
