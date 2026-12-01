:::badges
- Laravel Package {color=blue}
- {release.label} {color=green}
- {package.license} License {color=purple}
:::

# Messages

Messages is a Laravel contact form package: it stores the contact-us messages visitors and signed-in users send, with an optional attachment, and gives your team a read and unread inbox. You validate the request, then call `Message::send()` with the validated attributes, the signed-in user (or nobody, for a guest) and an optional attachment. The message lands in one `messages` table, its attachment is stored through [Laravel Has Files](https://pharaonic.dev/packages/laravel/has-files), and a `MessageReceived` event tells your application it arrived. Your team then reads the inbox with the `unread()` scope and marks messages as read.

:::features
### One Call to Store {icon="mail"}
Pass the attributes you validated, the sender and the attachment; the message is saved in one transaction.

### Guests or Signed-in Senders {icon="users"}
A signed-in sender fills the name, email and mobile the form left out, and stays linked to the message.

### Optional Attachment {icon="paper-clip"}
One file per message, stored on the disk and in the directory you configure.

### Read and Unread {icon="check-circle"}
Mark messages read or unread and list either kind; a read message keeps its first read time.

### Received Event {icon="bolt"}
MessageReceived is dispatched once the message and its attachment are stored and your outermost transaction commits; never for a rolled-back message.

### Your Table, Your Connection {icon="database"}
Choose the connection and table the messages live on, and your own `Message` subclass.
:::

:::info Quick Tip
Messages never reads the request for you: validate the form in your controller and pass only what you accepted, including the IP when you want to keep it.
:::
