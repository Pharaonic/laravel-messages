## Configuration

The options live under `pharaonic.messages`. Publish `config/pharaonic/messages.php` with `--tag=messages-config` to change them.

```php title="config/pharaonic/messages.php"
return [
    'connection' => null,

    'model' => \Pharaonic\Laravel\Messages\Models\Message::class,

    'table' => 'messages',

    'events' => true,

    'attachment' => [
        'disk' => null,
        'path' => 'messages/attachments',
    ],
];
```

| Option | Default | Description |
| --- | --- | --- |
| `connection` | `null` | The database connection of the table; `null` uses your default connection. |
| `model` | `Models\Message` | The model the package reads messages through: `Message` or a subclass of it. |
| `table` | `messages` | The table the migration creates and the `Message` model reads and writes. |
| `events` | `true` | Dispatch [`MessageReceived`](#events) after a message is stored. |
| `attachment.disk` | `null` | The disk new attachments are stored on; `null` uses Laravel Uploader's disk. |
| `attachment.path` | `messages/attachments` | The directory of new attachments, under the Uploader's base path. |

Every value is a string, a boolean or `null`, so `php artisan config:cache` keeps them all.

:::warning Set the table and connection first
The migration reads `table` and `connection` when it runs. Changing them afterwards points the model at another table, but does not move the one you already have.
:::

:::info Attachments and connections
Has Files writes a message's attachment in the same transaction as the message, so a message with an attachment must be on the connection Has Files uses (`pharaonic.files.connection`). Keep both options equal when you move messages to another connection.
:::

Attachments already stored keep their disk and directory when you change `attachment.disk` or `attachment.path`; only new ones go to the new place.

### Use your own model

Extend `Message` to add your own methods or relations, set it as the `model`, and send through it:

- ===Model

  ```php title="app/Models/ContactMessage.php"
  namespace App\Models;

  use Pharaonic\Laravel\Messages\Models\Message;

  class ContactMessage extends Message
  {
      public function isUrgent(): bool
      {
          return str_contains((string) $this->subject, 'urgent');
      }
  }
  ```

- ===Configuration

  ```php title="config/pharaonic/messages.php"
  'model' => \App\Models\ContactMessage::class,
  ```

- ===Usage

  ```php title="app/Http/Controllers/ContactController.php"
  use App\Models\ContactMessage;

  $message = ContactMessage::send($data, $request->user());

  $message->isUrgent();
  ContactMessage::unread()->latest()->get();
  ```

`send()` returns an instance of the class you call it on, and the package reads messages through the `model` option. A subclass that sets `$table` or `$connection` uses them instead of the options above. Another class than `Message` or a subclass of it is refused with an `InvalidArgumentException`.
