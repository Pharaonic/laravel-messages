## Troubleshooting

### Column not found: ip, mobile_code or read_at

The table was created by 1.x, which named the columns `IP`, `mobile_country_code` and `has_read`. The package migration does not run again on an existing table: convert it as shown in [Upgrading from 1.x](#upgrading).

### Table not found after changing the table or connection

The migration creates the table with the `table` and `connection` options it reads when it runs. Changing them afterwards points the model at a table that does not exist. Set them before `php artisan migrate`, or move the table yourself.

### The attachment is refused on another connection

Has Files stores attachments on its own connection (`pharaonic.files.connection`) and refuses a message on another one. Set `pharaonic.messages.connection` and `pharaonic.files.connection` to the same connection.

### The sender's name and email are empty

`send()` copies only `name`, `email`, `mobile_code` and `mobile_number` from the sender, by those exact attribute names. A user model with `full_name` or `phone` fills nothing: pass those values in the attributes instead.

### The attachment is not saved in a test

`Event::fake()` without a list fakes the model events Has Files saves attachments with. Fake only the event you assert: `Event::fake([MessageReceived::class])`.

### InvalidArgumentException: The sender of a message must be a saved model

The sender passed to `send()` has no row yet. Save it first, or pass `null` for a guest.

### $message->attachment is null

6.x reads the attachment through Has Files: use `$message->file('attachment')`.
