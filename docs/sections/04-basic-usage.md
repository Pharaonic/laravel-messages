## Basic Usage

### Store a contact form message

Validate the contact form, then pass the attributes you accepted to `Message::send()`. The second argument is the sender (the signed-in user, or `null` for a guest), and the third is the uploaded attachment:

```php title="app/Http/Controllers/ContactController.php"
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Pharaonic\Laravel\Messages\Models\Message;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email'],
            'mobile_code' => ['nullable', 'string', 'max:8'],
            'mobile_number' => ['nullable', 'string', 'max:20'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);

        Message::send(
            Arr::except($data, 'attachment') + ['ip' => $request->ip()],
            $request->user(),
            $request->file('attachment')
        );

        return back()->with('status', 'Thank you, we will get back to you soon.');
    }
}
```

`send()` returns the stored `Message`. The `message` column is the only one that cannot be empty; every other attribute is optional.

### Read the contact inbox

The `unread()` and `read()` scopes filter messages by their read state:

```php
$inbox = Message::unread()->latest()->paginate(20);

$message = Message::findOrFail($id);
$message->subject;     // "Partnership"
$message->ip;          // "203.0.113.7"
$message->isRead();    // false
```

### Mark a message as read

```php
$message->markAsRead();   // true
$message->read_at;        // Illuminate\Support\Carbon
$message->markAsUnread(); // true
```

### Read the message attachment

The attachment is read through Has Files:

```php
$attachment = $message->file('attachment');

$attachment->exists(); // true
$attachment->url;      // the file URL
$attachment->get();    // Pharaonic\Laravel\Files\Models\File, or null
```

See [Attachments](#attachments) for everything the handler does.
