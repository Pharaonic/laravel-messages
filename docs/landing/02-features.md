---
view: components.packages.features
variant: compact
badge: Key Features
title: Everything a contact inbox needs
subtitle: Ready-made migrations, one model and one call to store a message.
items:
  - icon: mail
    title: One Call to Store
    text: "`Message::send()` takes the attributes you validated, the sender and the attachment, then dispatches `MessageReceived`."
  - icon: users
    title: Guests or Signed-in Senders
    text: A signed-in sender fills the name, email and mobile the form left out, and stays linked to the message.
  - icon: paper-clip
    title: Optional Attachment
    text: "Stored through Laravel Has Files and read with `$message->file('attachment')`."
  - icon: check-circle
    title: Read and Unread
    text: "`markAsRead()`, `markAsUnread()` and the `read()` and `unread()` scopes, with the first read time kept."
  - icon: bot
    title: AI Ready
    text: "Ships a Laravel Boost guideline and a `messages-development` skill, so on Laravel 12.28.1 or newer `php artisan boost:install` teaches Claude Code, Cursor, Codex or Copilot the package (the skill needs 12.41.1)."
  - icon: database
    title: Your Table, Your Connection
    text: Configure the table, the connection, and the disk and directory of attachments.
---
