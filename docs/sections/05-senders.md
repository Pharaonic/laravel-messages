## Senders

A message can come from a guest or from any saved Eloquent model, usually your signed-in user. Pass that model as the second argument of `send()`:

```php
$message = Message::send(['message' => 'Where is my order?'], $request->user());

$message->sender;      // App\Models\User
$message->sender_type; // "App\Models\User"
$message->sender_id;   // 42
```

`sender()` is a polymorphic `morphTo` relation, so the sender can be a user, a customer, a vendor, or any other model. `sender_id` is a string column (255 characters, the table's default collation), so integer, UUID, ULID and string keys all fit. An integer key is stored as its decimal string (`42` as `"42"`), and Eloquent reads `sender` back by the sender's own key. To filter by sender yourself, compare with the key as a string: `Message::where('sender_type', $user->getMorphClass())->where('sender_id', (string) $user->getKey())`. The two columns share an index, so this query does not scan the table.

### Filled from the sender

When the attributes leave out `name`, `email`, `mobile_code` or `mobile_number`, or set them to `null`, `send()` copies them from the sender, so the inbox shows who wrote even when the form only had a message field:

```php
$user = User::create(['name' => 'Raggi', 'email' => 'raggi@example.com']);

$message = Message::send(['message' => 'Hi', 'email' => null], $user);

$message->name;  // "Raggi"
$message->email; // "raggi@example.com"
```

Attributes you pass win over the sender's:

```php
Message::send(['message' => 'Hi', 'email' => 'work@example.com'], $user)->email; // "work@example.com"
```

:::info Matching attribute names
The sender fills only the attributes it has under the same names: `name`, `email`, `mobile_code` and `mobile_number`. A sender without them leaves those columns empty.
:::

### Unsaved senders

A sender that is not saved yet is refused with an `InvalidArgumentException` before anything is written:

```php
Message::send(['message' => 'Hi'], new User); // InvalidArgumentException
```

### Guests

Pass `null`, or leave the argument out, for a guest. The message then has no sender:

```php
$message = Message::send(['name' => 'Guest', 'email' => 'guest@example.com', 'message' => 'Hi']);

$message->sender; // null
```

### When the sender is deleted

Messages are the record of what people wrote to you, so they outlive their sender. Deleting the sender keeps its messages with the name, email and mobile they were sent with; `sender` then returns `null`, while `sender_type` and `sender_id` still say who it was. Delete the messages yourself when your retention policy requires it:

```php
Message::where('sender_type', $user->getMorphClass())
    ->where('sender_id', (string) $user->getKey())
    ->get()
    ->each->delete();
```

Deleting a message also removes its attachment.
