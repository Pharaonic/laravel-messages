## Events

### MessageReceived

Use this event to notify your team, send an auto-reply or push the message to a help desk.

`Pharaonic\Laravel\Messages\Events\MessageReceived` is dispatched by `Message::send()`, once per message, after the message and its attachment are stored and their transaction committed. Its public `$message` property is the stored message.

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

`send()` refuses an unsaved sender before it writes anything, and a failed write throws, so the event is never dispatched for a message that was not stored.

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
