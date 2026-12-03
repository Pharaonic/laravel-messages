## Events

### MessageReceived

Use this event to notify your team, send an auto-reply or push the message to a help desk.

`Pharaonic\Laravel\Messages\Events\MessageReceived` is dispatched by `Message::send()`, once per message, after the message and its attachment are stored and the outermost transaction of the message's connection committed. Its public `$message` property is the stored message.

Register a listener in your `EventServiceProvider`:

```php title="app/Providers/EventServiceProvider.php"
use App\Listeners\NotifySupportTeam;
use Pharaonic\Laravel\Messages\Events\MessageReceived;

protected $listen = [
    MessageReceived::class => [
        NotifySupportTeam::class,
    ],
];
```

```php title="app/Listeners/NotifySupportTeam.php"
namespace App\Listeners;

use App\Notifications\NewContactMessage;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Pharaonic\Laravel\Messages\Events\MessageReceived;

class NotifySupportTeam
{
    public function handle(MessageReceived $event)
    {
        Notification::send(User::where('is_support', true)->get(), new NewContactMessage($event->message));
    }
}
```

`send()` refuses an unsaved sender before it writes anything, and a failed write throws, so the event is never dispatched for a message that was not stored. When one of your model listeners cancels the save by returning `false` (from `creating` or `saving`), `send()` stores nothing, dispatches nothing and returns the unsaved message:

```php
$message = Message::send($data, $user);

if (! $message->exists) {
    // a listener refused the message
}
```

### Inside your transactions

When you call `send()` inside a transaction of your own, the event waits until that transaction commits. If it rolls back, the message is gone and no event is dispatched:

```php
DB::transaction(function () use ($data, $user) {
    Message::send($data, $user);
    $user->increment('messages_sent');
}); // MessageReceived is dispatched here, after the commit
```

A rollback inside a nested transaction drops only the messages sent inside it.

### Turn the event off

Set `events` to `false` to store messages without the event, for example in an import:

```php title="config/pharaonic/messages.php"
'events' => false,
```

### Send without the event

`Message::withoutMessageEvents()` turns the event off for the messages sent inside its callback and returns what the callback returns. It nests, restores the previous state when the callback throws, and keeps the decision when the surrounding transaction commits after the callback ended. Eloquent's model events still run, so attachments are stored:

```php
$message = Message::withoutMessageEvents(fn () => Message::send($data, $user, $file));
```

:::info Not Eloquent's withoutEvents()
`Message::withoutEvents()` is Eloquent's own method: it mutes the model events Has Files stores attachments with. Use `withoutMessageEvents()` to skip only `MessageReceived`.
:::

### Testing

Fake only this event, so the attachment is still stored through its model events:

```php
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Messages\Events\MessageReceived;

Event::fake([MessageReceived::class]);

$this->post('/contact', ['message' => 'Hi']);

Event::assertDispatched(MessageReceived::class, function (MessageReceived $event) {
    return $event->message->message === 'Hi';
});
```

:::warning Fake the event by name
`Event::fake()` without a list also fakes the model events Has Files uses to store attachments, so the attachment would not be saved in that test.
:::
