<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Pharaonic\Laravel\Messages\Models\Message;
use Pharaonic\Laravel\Messages\Tests\Fixtures\ContactController;
use Pharaonic\Laravel\Messages\Tests\Fixtures\User;
use Pharaonic\Laravel\Messages\Tests\TestCase;

/**
 * The minimal path of the docs: a validated contact form posted by a guest
 * and by a signed-in user, with an attachment.
 */
class DocumentedExampleTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        // The web group encrypts cookies and starts a session.
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->post('/contact', [ContactController::class, 'store']);
    }

    public function test_a_guest_posts_the_contact_form_with_an_attachment(): void
    {
        $this->from('/contact')->post('/contact', [
            'name' => 'Guest',
            'email' => 'guest@example.com',
            'subject' => 'Partnership',
            'message' => 'Hello there',
            'attachment' => $this->text('brief.txt'),
        ], ['REMOTE_ADDR' => '203.0.113.7'])->assertRedirect('/contact')->assertSessionHas('status');

        $message = Message::query()->firstOrFail();

        $this->assertSame('Partnership', $message->subject);
        $this->assertSame('203.0.113.7', $message->ip);
        $this->assertNull($message->sender);
        $this->assertSame('brief.txt', $message->file('attachment')->get()->upload->name);
    }

    public function test_a_signed_in_user_is_the_sender(): void
    {
        $user = User::create(['name' => 'Raggi', 'email' => 'raggi@example.com']);

        $this->actingAs($user)->from('/contact')->post('/contact', ['name' => 'Raggi', 'message' => 'Hi'])->assertRedirect('/contact');

        $message = Message::query()->firstOrFail();
        $this->assertTrue($message->sender->is($user));
        $this->assertSame('raggi@example.com', $message->email);
    }

    public function test_invalid_input_stores_nothing(): void
    {
        $this->from('/contact')->post('/contact', ['email' => 'not-an-email'])->assertSessionHasErrors(['message', 'email']);

        $this->assertSame(0, Message::query()->count());
    }
}
