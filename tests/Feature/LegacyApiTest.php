<?php

declare(strict_types=1);

/*
 * The 1.x API deprecated in 6.0.0 (messageable and the IP and has_read
 * attributes), kept until an approved breaking line.
 */

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Pharaonic\Laravel\Messages\Models\Message;

afterEach(function (): void {
    Carbon::setTestNow();
});

function contactRequest(string $ip = '10.1.2.3'): Request
{
    return Request::create('/contact', 'POST', ['message' => 'Hi'], [], [], ['REMOTE_ADDR' => $ip]);
}

it('checks the last message of the IP with messageable', function (): void {
    Carbon::setTestNow('2026-11-29 10:00:00');
    $request = contactRequest();

    expect(Message::messageable($request, 10))->toBeTrue();

    Message::send(['message' => 'Hi', 'ip' => $request->ip()]);

    Carbon::setTestNow('2026-11-29 10:09:59');
    expect(Message::messageable($request, 10))->toBeFalse()
        ->and(Message::messageable($request, 5))->toBeTrue()
        ->and(Message::messageable(contactRequest('10.9.9.9'), 10))->toBeTrue();

    Carbon::setTestNow('2026-11-29 10:10:00');
    expect(Message::messageable($request, 10))->toBeTrue();
});

it('reads the current request in the messageable blade condition', function (): void {
    Carbon::setTestNow('2026-11-29 10:00:00');
    $request = contactRequest();
    $this->app->instance('request', $request);

    Message::send(['message' => 'Hi', 'ip' => $request->ip()]);

    expect(Blade::check('messageable', 10))->toBeFalse()
        ->and(Blade::check('messageable', 0))->toBeTrue();
});

it('follows a swapped request in the messageable blade condition', function (): void {
    Carbon::setTestNow('2026-11-29 10:00:00');
    Message::send(['message' => 'Hi', 'ip' => '10.0.0.1']);

    // A long-running worker binds a new request for every one it serves.
    $this->app->instance('request', contactRequest('10.0.0.1'));
    expect(Blade::check('messageable', 10))->toBeFalse();

    $this->app->instance('request', contactRequest('10.0.0.2'));
    expect(Blade::check('messageable', 10))->toBeTrue();
});

it('still reads the IP and has_read attributes', function (): void {
    $message = Message::send(['message' => 'Hi', 'ip' => '10.0.0.1']);

    expect($message->IP)->toBe('10.0.0.1')
        ->and($message->ip)->toBe('10.0.0.1')
        ->and($message->has_read)->toBeFalse();

    $message->markAsRead();

    expect($message->fresh()->has_read)->toBeTrue()
        ->and($message->toArray())->not->toHaveKey('has_read')
        ->and($message->toArray()['ip'])->toBe('10.0.0.1');
});
