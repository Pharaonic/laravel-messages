:::badges
- Laravel Package {color=blue}
- {release.label} {color=green}
- {package.license} License {color=purple}
- AI Ready {color=violet}
:::

# Messages

Messages is a Laravel contact form package: it stores the contact-us messages visitors and signed-in users send, with an optional attachment, and gives your team a read and unread inbox. You validate the request, then call `Message::send()` with the validated attributes, the signed-in user (or nobody, for a guest) and an optional attachment. The message lands in one `messages` table, its attachment is stored through [Laravel Has Files](https://pharaonic.dev/packages/laravel/has-files), and a `MessageReceived` event tells your application it arrived. Your team then reads the inbox with the `unread()` scope and marks messages as read.

:::features
### One Call to Store {icon="mail"}
Pass the attributes you validated, the sender and the attachment; the message is saved, then MessageReceived is dispatched.

### Guests or Signed-in Senders {icon="users"}
A signed-in sender fills the name, email and mobile the form left out, and stays linked to the message.

### Optional Attachment {icon="paper-clip"}
One file per message, stored on the disk and in the directory you configure.

### Read and Unread {icon="check-circle"}
Mark messages read or unread and list either kind; a read message keeps its first read time.

### AI Ready {icon="bot"}
Laravel Boost guideline and skill included, so php artisan boost:install teaches your coding agent the package on Laravel 12.28.1 and newer (the skill from 12.41.1).

### Your Table, Your Connection {icon="database"}
Choose the connection and table the messages live on, and your own `Message` subclass.
:::

:::success AI Ready
Messages ships Laravel Boost resources: a guideline loaded in every session and a `messages-development` skill (Boost 2, Laravel 12.41.1 or newer) loaded when your agent builds a contact form or an inbox. On Laravel 12.28.1 or newer, run `php artisan boost:install` and Claude Code, Cursor, Codex, Copilot or Gemini CLI store and read messages correctly. See [AI Ready](#ai-ready).
:::

:::info Quick Tip
Messages never reads the request for you: validate the form in your controller and pass only what you accepted, including the IP when you want to keep it.
:::
