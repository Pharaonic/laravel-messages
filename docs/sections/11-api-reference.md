## API Reference

### Message model

`Pharaonic\Laravel\Messages\Models\Message`

| Method | Description | Returns |
| --- | --- | --- |
| `Message::send(array $attributes, ?Model $sender = null, ?UploadedFile $attachment = null)` | Stores a message, fills missing `name`, `email`, `mobile_code` and `mobile_number` from the sender, stores the attachment, then dispatches `MessageReceived`. Throws `InvalidArgumentException` for an unsaved sender. | `Message` |
| `sender()` | The polymorphic sender relation. | `MorphTo` |
| `file('attachment')` | The Has Files handler of the attachment. | `SingleFile` |
| `isRead()` | Whether the message was read. | `bool` |
| `isUnread()` | Whether the message was not read yet. | `bool` |
| `markAsRead()` | Sets `read_at` on a saved message that was not read; keeps an existing read time. | `bool` (`false` when unsaved) |
| `markAsUnread()` | Clears `read_at` on a saved message. | `bool` (`false` when unsaved) |
| `Message::read()` | Scope: messages with a `read_at`. | `Builder` |
| `Message::unread()` | Scope: messages without a `read_at`. | `Builder` |

### Columns

| Column | Type | Description |
| --- | --- | --- |
| `id` | big integer | Primary key. |
| `name` | string, nullable | Sender name. |
| `email` | string, nullable | Sender email. |
| `mobile_code` | string, nullable | Mobile country code. |
| `mobile_number` | string, nullable | Mobile number. |
| `subject` | string, nullable | Subject. |
| `message` | text | The message. Required. |
| `ip` | string, nullable | The IP you passed. |
| `read_at` | timestamp, nullable | When the message was first read; cast to `Carbon`. |
| `sender_type` | string, nullable | Morph type of the sender. |
| `sender_id` | string, nullable | Key of the sender. |
| `created_at`, `updated_at` | timestamps | |

`name`, `email`, `mobile_code`, `mobile_number`, `subject`, `message`, `ip` and `attachment` are fillable. `sender_type`, `sender_id` and `read_at` are not: the sender comes only from the `send()` argument, and the read state only from `markAsRead()` and `markAsUnread()`.

### Event

| Class | Properties | Dispatched |
| --- | --- | --- |
| `Pharaonic\Laravel\Messages\Events\MessageReceived` | `$message` | By `send()`, once the message and its attachment are stored. |

### Configuration and publish tags

| Key | Default |
| --- | --- |
| `pharaonic.messages.table` | `messages` |
| `pharaonic.messages.connection` | `null` |
| `pharaonic.messages.attachment.disk` | `null` |
| `pharaonic.messages.attachment.path` | `messages/attachments` |

| Tag | Publishes |
| --- | --- |
| `messages-config`, `pharaonic-config` | `config/pharaonic/messages.php` |
| `messages-migrations`, `pharaonic-migrations` | the migration, into `database/migrations` |
| `laravel-messages`, `pharaonic` | both |

### Deprecated

| Member | Use instead |
| --- | --- |
| `Message::messageable(Request $request, int $minutes = 10)` | Laravel's `throttle` middleware or `RateLimiter` |
| `@messageable($minutes)` Blade condition | Laravel's `throttle` middleware or `RateLimiter` |
| `$message->IP` | `$message->ip` |
| `$message->has_read` | `$message->isRead()` or `read_at` |
