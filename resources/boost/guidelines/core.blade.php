## Messages (pharaonic/laravel-messages)

Stores contact form messages from guests or signed-in models in one `messages` table, with an optional attachment through `pharaonic/laravel-has-files`, read state, and a `MessageReceived` event. With Boost 2 (Laravel 11 and newer), the `messages-development` skill adds the full API.

### Conventions

- The model is `Pharaonic\Laravel\Messages\Models\Message`. Store messages with `Message::send($attributes, $sender, $attachment)` only, never with `Message::create()`: `send()` fills from the sender, stores the attachment and dispatches the event.
- Validate the request first and pass only the validated attributes. The package does not read the request; pass `'ip' => $request->ip()` yourself.
- The sender is any saved Eloquent model, or `null` for a guest. `sender_type`, `sender_id` and `read_at` are not fillable: the sender comes from the argument, the read state from `markAsRead()` and `markAsUnread()`.
- Read the attachment with `$message->file('attachment')`, the Has Files handler; `$message->attachment` is not a reader.
- Listen to `Events\MessageReceived` for notifications. It is dispatched after the outermost transaction commits, never for a rolled-back message or a save a model listener cancelled (then `send()` returns the unsaved message: check `$message->exists`). Skip it with `Message::withoutMessageEvents(fn () => ...)` (not Eloquent's `withoutEvents()`, which stops the attachment from being stored) or `'events' => false`. In tests, fake it by name (`Event::fake([MessageReceived::class])`).
- Throttle the contact route with Laravel's `throttle` middleware; `messageable()` and `@messageable` are deprecated.

### Main features

@verbatim
<code-snippet name="Store a contact form message" lang="php">
use Illuminate\Support\Arr;
use Pharaonic\Laravel\Messages\Models\Message;

$data = $request->validate([
    'name' => ['nullable', 'string', 'max:255'],
    'email' => ['nullable', 'email'],
    'subject' => ['nullable', 'string', 'max:255'],
    'message' => ['required', 'string', 'max:5000'],
    'attachment' => ['nullable', 'file', 'max:5120'],
]);

$message = Message::send(
    Arr::except($data, 'attachment') + ['ip' => $request->ip()],
    $request->user(),            // or null for a guest
    $request->file('attachment')
);
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Read the inbox" lang="php">
Message::unread()->with('files', 'sender')->latest()->paginate(20);

$message->markAsRead();              // keeps the first read time in read_at
$message->isRead();                  // true
$message->file('attachment')->url;   // the attachment URL
</code-snippet>
@endverbatim
