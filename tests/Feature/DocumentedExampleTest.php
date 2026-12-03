<?php

declare(strict_types=1);

/*
 * The minimal path of the docs: a validated contact form posted by a guest
 * and by a signed-in user, with an attachment.
 */

use Illuminate\Support\Facades\Route;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\Fixtures\ContactController;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;

beforeEach(function (): void {
    // The web group encrypts cookies and starts a session.
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));

    Route::middleware('web')->post('/contact', [ContactController::class, 'store']);
});

it('stores a guest contact form with an attachment', function (): void {
    $this->from('/contact')->post('/contact', [
        'name' => 'Guest',
        'email' => 'guest@example.com',
        'subject' => 'Partnership',
        'message' => 'Hello there',
        'attachment' => $this->text('brief.txt'),
    ], ['REMOTE_ADDR' => '203.0.113.7'])->assertRedirect('/contact')->assertSessionHas('status');

    $message = Message::query()->firstOrFail();

    expect($message->subject)->toBe('Partnership')
        ->and($message->ip)->toBe('203.0.113.7')
        ->and($message->sender)->toBeNull()
        ->and($message->file('attachment')->get()->upload->name)->toBe('brief.txt');
});

it('makes the signed-in user the sender', function (): void {
    $user = User::create(['name' => 'Raggi', 'email' => 'raggi@example.com']);

    $this->actingAs($user)->from('/contact')->post('/contact', ['name' => 'Raggi', 'message' => 'Hi'])->assertRedirect('/contact');

    $message = Message::query()->firstOrFail();

    expect($message->sender->is($user))->toBeTrue()
        ->and($message->email)->toBe('raggi@example.com');
});

it('stores nothing for invalid input', function (): void {
    $this->from('/contact')->post('/contact', ['email' => 'not-an-email'])->assertSessionHasErrors(['message', 'email']);

    expect(Message::query()->count())->toBe(0);
});
