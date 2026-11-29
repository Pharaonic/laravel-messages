## Configuration

The options live under `pharaonic.messages`. Publish `config/pharaonic/messages.php` with `--tag=messages-config` to change them.

```php title="config/pharaonic/messages.php"
return [
    'table' => 'messages',

    'connection' => null,

    'attachment' => [
        'disk' => null,
        'path' => 'messages/attachments',
    ],
];
```

| Option | Default | Description |
| --- | --- | --- |
| `table` | `messages` | The table the migration creates and the `Message` model reads and writes. |
| `connection` | `null` | The database connection of the table; `null` uses your default connection. |
| `attachment.disk` | `null` | The disk new attachments are stored on; `null` uses Laravel Uploader's disk. |
| `attachment.path` | `messages/attachments` | The directory of new attachments, under the Uploader's base path. |

:::warning Set the table and connection first
The migration reads `table` and `connection` when it runs. Changing them afterwards points the model at another table, but does not move the one you already have.
:::

:::info Attachments and connections
Has Files writes a message's attachment in the same transaction as the message, so a message with an attachment must be on the connection Has Files uses (`pharaonic.files.connection`). Keep both options equal when you move messages to another connection.
:::

Attachments already stored keep their disk and directory when you change `attachment.disk` or `attachment.path`; only new ones go to the new place.
