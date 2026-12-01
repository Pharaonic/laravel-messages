## Attachments

Each contact form message has one optional `attachment`, declared through [Laravel Has Files](https://pharaonic.dev/packages/laravel/has-files) and stored by Laravel Uploader. Pass the uploaded file as the third argument of `send()`:

```php
$message = Message::send(['message' => 'See attached'], null, $request->file('attachment'));
```

The message and its attachment are saved in one database transaction. When it rolls back, because a write failed or because your own surrounding transaction rolled back, the message, its attachment rows and the stored file are all removed.

### Validate the file

Validate the attachment in your request, as you do for the other fields. Messages accepts any file you pass, so the rules decide which types and sizes are allowed:

```php
$request->validate([
    'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,png', 'max:5120'],
]);
```

### Read it

`file('attachment')` returns the Has Files handler, even when the message has no attachment:

```php
$attachment = $message->file('attachment');

$attachment->exists();          // true
$attachment->url;               // the file URL
$attachment->mime;              // "application/pdf"
$attachment->size;              // 48213
$attachment->temporaryUrl(10);  // a URL valid for 10 minutes, on disks that support them
$attachment->get();             // Pharaonic\Laravel\Files\Models\File, or null
```

### Remove it

```php
$message->file('attachment')->remove();
```

### Where it is stored

New attachments go to the `attachment.disk` and `attachment.path` options (see [Configuration](#configuration)):

```php title="config/pharaonic/messages.php"
'attachment' => [
    'disk' => 's3',
    'path' => 'contact/attachments',
],
```

:::tip Eager loading
Load `files` with the messages you list, and each message reads its attachment without another query: `Message::with('files')->latest()->get()`.
:::
