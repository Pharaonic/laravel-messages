<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\TestCase;

/**
 * The 1.x API deprecated in 6.0.0 (messageable and the IP and has_read
 * attributes), kept until an approved breaking line.
 */
class LegacyApiTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_messageable_checks_the_last_message_of_the_ip(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');
        $request = $this->request(['message' => 'Hi']);

        $this->assertTrue(Message::messageable($request, 10));

        Message::send(['message' => 'Hi', 'ip' => $request->ip()]);

        Carbon::setTestNow('2026-11-29 10:09:59');
        $this->assertFalse(Message::messageable($request, 10));
        $this->assertTrue(Message::messageable($request, 5));
        $this->assertTrue(Message::messageable($this->request(['message' => 'Hi'], '10.9.9.9'), 10));

        Carbon::setTestNow('2026-11-29 10:10:00');
        $this->assertTrue(Message::messageable($request, 10));
    }

    public function test_the_messageable_blade_condition_reads_the_current_request(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');
        $request = $this->request(['message' => 'Hi']);
        $this->app->instance('request', $request);

        Message::send(['message' => 'Hi', 'ip' => $request->ip()]);

        $this->assertFalse(Blade::check('messageable', 10));
        $this->assertTrue(Blade::check('messageable', 0));
    }

    public function test_the_messageable_blade_condition_follows_a_swapped_request(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');
        Message::send(['message' => 'Hi', 'ip' => '10.0.0.1']);

        // A long-running worker binds a new request for every one it serves.
        $this->app->instance('request', $this->request(['message' => 'Hi'], '10.0.0.1'));
        $this->assertFalse(Blade::check('messageable', 10));

        $this->app->instance('request', $this->request(['message' => 'Hi'], '10.0.0.2'));
        $this->assertTrue(Blade::check('messageable', 10));
    }

    public function test_the_ip_and_has_read_attributes_still_read(): void
    {
        $message = Message::send(['message' => 'Hi', 'ip' => '10.0.0.1']);

        $this->assertSame('10.0.0.1', $message->IP);
        $this->assertSame('10.0.0.1', $message->ip);
        $this->assertFalse($message->has_read);

        $message->markAsRead();

        $this->assertTrue($message->fresh()->has_read);
        $this->assertArrayNotHasKey('has_read', $message->toArray());
        $this->assertSame('10.0.0.1', $message->toArray()['ip']);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function request(array $input, string $ip = '10.1.2.3'): Request
    {
        return Request::create('/contact', 'POST', $input, [], [], ['REMOTE_ADDR' => $ip]);
    }
}
