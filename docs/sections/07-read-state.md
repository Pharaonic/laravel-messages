## Read State

A message is unread until someone marks it as read. The `read_at` column keeps when that happened.

### Mark messages

```php
$message->markAsRead();   // true
$message->isRead();       // true
$message->read_at;        // Illuminate\Support\Carbon

$message->markAsUnread(); // true
$message->isUnread();     // true
$message->read_at;        // null
```

Both methods write only when the state changes. Marking a read message as read again returns `true` and keeps its first read time, so `read_at` always tells you when the message was first opened.

Both return `false`, and write nothing, for a message that is not saved.

### Query by state

```php
Message::unread()->count();               // 3
Message::read()->latest('read_at')->get();
Message::unread()->where('email', 'guest@example.com')->get();
```

### Mark many at once

The scopes return a query builder, so a bulk update works as usual:

```php
Message::unread()->whereKey($ids)->update(['read_at' => now()]);
```

:::info Bulk updates
A bulk `update()` runs one query and skips the model, so it fires no model events. Use `markAsRead()` on each message when your application listens to them.
:::
