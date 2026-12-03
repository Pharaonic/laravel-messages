---
name: messages-development
description: Storing and reading contact form messages with pharaonic/laravel-messages (Message::send with validated attributes, a sender model and an attachment, the sender fallbacks, read and unread state, the read() and unread() scopes, the MessageReceived event and withoutMessageEvents(), the connection, model, table, events and attachment configuration, and upgrading from 1.x). Use when building a contact or support form, an admin inbox, notifications for new messages, or testing that code.
---

# Messages Development

## When to use this skill

Use this skill when you build a contact-us or support form that stores what visitors send, list or open messages in an admin inbox, mark them read or unread, notify a team when a message arrives, read a message's attachment, or write tests for that code.

## Setup

The package is auto-discovered and requires `pharaonic/laravel-has-files`, which stores attachments through `pharaonic/laravel-uploader`. Publish the config only to change a default, before migrating:

```bash
php artisan vendor:publish --tag=messages-config      # config/pharaonic/messages.php
php artisan vendor:publish --tag=messages-migrations  # optional: copy the migrations
php artisan migrate
```

```php
'connection' => null,              // null: the default connection; must match pharaonic.files.connection for attachments
'model' => \Pharaonic\Laravel\Messages\Models\Message::class, // or a subclass; send through it: YourMessage::send()
'table' => 'messages',
'events' => true,                  // false: no MessageReceived
'attachment' => [
    'disk' => null,                // null: the Uploader's disk
    'path' => 'messages/attachments',
],
```

`table` and `connection` are read when the migrations run: one creates the table, the other indexes `sender_type` and `sender_id`. Every option is a string, boolean or null, so `config:cache` works. Publish `--tag=messages-translations` to change the package's messages (English and Arabic).

## Storing a message

`Message::send(array $attributes, ?Model $sender = null, ?UploadedFile $attachment = null): Message`

```php
use Illuminate\Support\Arr;
use Pharaonic\Laravel\Messages\Models\Message;

public function store(Request $request)
{
    $data = $request->validate([
        'name' => ['nullable', 'string', 'max:255'],
        'email' => ['nullable', 'email'],
        'mobile_code' => ['nullable', 'string', 'max:8'],
        'mobile_number' => ['nullable', 'string', 'max:20'],
        'subject' => ['nullable', 'string', 'max:255'],
        'message' => ['required', 'string', 'max:5000'],
        'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,png', 'max:5120'],
    ]);

    Message::send(
        Arr::except($data, 'attachment') + ['ip' => $request->ip()],
        $request->user(),
        $request->file('attachment')
    );

    return back()->with('status', 'Thank you.');
}
```

- Fillable attributes: `name`, `email`, `mobile_code`, `mobile_number`, `subject`, `message` (required), `ip`, `attachment`.
- The sender is any saved Eloquent model (`morphTo` relation `sender()`), or `null` for a guest. Its `name`, `email`, `mobile_code` and `mobile_number` fill the attributes left out or null; attributes you pass win.
- An unsaved sender throws `InvalidArgumentException` before anything is written.
- The message and its attachment are saved in one transaction; a rollback removes the message, its attachment rows and the stored file. `MessageReceived` is dispatched once, after the outermost transaction of the message's connection commits.
- When a model listener cancels the save (`creating` or `saving` returning `false`), `send()` stores and dispatches nothing and returns the unsaved message without throwing: check `$message->exists`.

## Reading and read state

```php
Message::unread()->with('files', 'sender')->latest()->get();
Message::read()->latest('read_at')->paginate(20);

$message->isRead();        // bool
$message->isUnread();      // bool
$message->markAsRead();    // true; keeps the first read time in read_at
$message->markAsUnread();  // true; clears read_at
$message->sender;          // the sender model, or null
```

`markAsRead()` and `markAsUnread()` return `false` and write nothing for an unsaved message. A bulk `update(['read_at' => now()])` works but fires no model events.

## Attachments

```php
$attachment = $message->file('attachment');   // Has Files SingleFile handler, even when empty

$attachment->exists();
$attachment->url;
$attachment->mime;
$attachment->size;
$attachment->temporaryUrl(10);
$attachment->remove();
```

## Events

`Pharaonic\Laravel\Messages\Events\MessageReceived` with a public `$message`, dispatched by `send()` once per message after the outermost transaction commits; inside `DB::transaction()` listeners run after the commit, and a rollback dispatches nothing.

```php
use Pharaonic\Laravel\Messages\Events\MessageReceived;

Event::listen(MessageReceived::class, function (MessageReceived $event) {
    Notification::send($supportTeam, new NewContactMessage($event->message));
});
```

To store messages without the event (imports, seeders), wrap the calls or turn it off:

```php
Message::withoutMessageEvents(fn () => Message::send($attributes, $user)); // returns the callback's result; nests
// config/pharaonic/messages.php: 'events' => false
```

## Pitfalls

- Never pass `$request->all()`: validate first. Never use `Message::create()` to store a contact message; it skips the sender fallbacks, the attachment and the event.
- `sender_type`, `sender_id` and `read_at` cannot be mass assigned; pass the sender as the second argument.
- `Message::withoutEvents()` is Eloquent's: it mutes the model events Has Files stores attachments with. Use `withoutMessageEvents()`.
- `sender_id` is a string column (integer, UUID, ULID and string keys fit; the sender columns are indexed): compare with `(string) $user->getKey()`. Deleting a sender keeps its messages; `sender` becomes null.
- A message with an attachment must be on Has Files' connection (`pharaonic.files.connection`).
- The sender fills only attributes with the exact names `name`, `email`, `mobile_code` and `mobile_number`.
- `messageable()`, `@messageable`, `$message->IP` and `$message->has_read` are deprecated; use the `throttle` middleware, `ip` and `isRead()`.
- A table created by 1.x has `IP`, `mobile_country_code` and `has_read`; convert it with a migration of the application's own before upgrading.

## Testing

```php
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;

Storage::fake('local');
Event::fake([MessageReceived::class]); // by name: a bare Event::fake() stops the attachment from being stored

$this->post('/contact', [
    'message' => 'Hi',
    'attachment' => UploadedFile::fake()->createWithContent('brief.txt', 'Hello'),
])->assertRedirect();

$message = Message::latest()->first();
expect($message->file('attachment')->exists())->toBeTrue();
Event::assertDispatched(MessageReceived::class);
```
