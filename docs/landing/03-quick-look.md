---
view: components.packages.quick-look
title: A quick look
subtitle: Validate the form, store the message with its sender and attachment, and read it later.
file: app/Http/Controllers/ContactController.php
language: php
code: |
  $data = $request->validate([
      'message' => ['required', 'string'],
      'attachment' => ['nullable', 'file', 'max:5120'],
  ]);

  $message = Message::send(
      ['message' => $data['message'], 'ip' => $request->ip()],
      $request->user(),
      $request->file('attachment')
  );

  Message::unread()->latest()->get();
  $message->markAsRead();
---
