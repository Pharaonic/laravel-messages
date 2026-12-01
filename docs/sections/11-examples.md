## Examples

### 1. A Laravel contact form with an attachment

A throttled route, a controller that validates and sends, and a form with an attachment field.

- ===Routes

  ```php title="routes/web.php"
  use App\Http\Controllers\ContactController;

  Route::get('/contact', [ContactController::class, 'create'])->name('contact');
  Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:3,10');
  ```

- ===Controller

  ```php title="app/Http/Controllers/ContactController.php"
  namespace App\Http\Controllers;

  use Illuminate\Http\Request;
  use Illuminate\Support\Arr;
  use Pharaonic\Laravel\Messages\Models\Message;

  class ContactController extends Controller
  {
      public function create()
      {
          return view('contact');
      }

      public function store(Request $request)
      {
          $data = $request->validate([
              'name' => ['required_without:email', 'nullable', 'string', 'max:255'],
              'email' => ['nullable', 'email'],
              'subject' => ['nullable', 'string', 'max:255'],
              'message' => ['required', 'string', 'max:5000'],
              'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,png', 'max:5120'],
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

- ===Blade View

  ```blade title="resources/views/contact.blade.php"
  <form method="POST" action="/contact" enctype="multipart/form-data">
      @csrf
      <input name="name" value="{{ old('name') }}">
      <input name="email" type="email" value="{{ old('email') }}">
      <input name="subject" value="{{ old('subject') }}">
      <textarea name="message">{{ old('message') }}</textarea>
      <input name="attachment" type="file">
      <button type="submit">Send</button>
  </form>
  ```

The `throttle:3,10` middleware allows three messages per visitor every ten minutes.

### 2. An admin inbox for contact messages

List unread messages first, and mark a message as read when it is opened:

```php title="app/Http/Controllers/Admin/MessageController.php"
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Pharaonic\Laravel\Messages\Models\Message;

class MessageController extends Controller
{
    public function index()
    {
        return view('admin.messages.index', [
            'unread' => Message::unread()->with('files', 'sender')->latest()->get(),
            'read' => Message::read()->latest('read_at')->paginate(20),
        ]);
    }

    public function show(Message $message)
    {
        $message->markAsRead();

        return view('admin.messages.show', ['message' => $message]);
    }
}
```

### 3. Email the support team about new messages

Queue a mail for every new contact message:

```php title="app/Listeners/EmailSupport.php"
namespace App\Listeners;

use App\Mail\NewContactMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Pharaonic\Laravel\Messages\Events\MessageReceived;

class EmailSupport implements ShouldQueue
{
    public function handle(MessageReceived $event)
    {
        Mail::to('support@example.com')->send(new NewContactMessage($event->message));
    }
}
```

### 4. Support messages from customers

Any saved model can be the sender. A customer portal passes the customer, whose name and email fill the form:

```php title="app/Http/Controllers/Portal/SupportController.php"
Message::send(
    ['subject' => $data['subject'], 'message' => $data['message'], 'ip' => $request->ip()],
    $request->user('customer')
);
```

Give the customer model the inverse relation to list what each customer sent:

```php title="app/Models/Customer.php"
use Pharaonic\Laravel\Messages\Models\Message;

public function messages()
{
    return $this->morphMany(Message::class, 'sender');
}
```

### 5. An unread messages badge

Show how many messages wait in the admin navigation:

```blade title="resources/views/admin/partials/nav.blade.php"
<a href="/admin/messages">
    Messages
    @if ($count = \Pharaonic\Laravel\Messages\Models\Message::unread()->count())
        <span class="badge">{{ $count }}</span>
    @endif
</a>
```
