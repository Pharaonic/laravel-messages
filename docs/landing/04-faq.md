---
view: components.home.faq
badge: FAQ
title: "{package.name}"
highlight: Questions
subtitle: "Quick answers about installing and using {package.name}."
---

## What is {package.name}?

{card.description} It's a free, open-source {technology.name} package by Pharaonic.

## How do I install {package.name}?

Run `composer require {package.composer}` in your project's root directory, then `php artisan migrate`.

## What does {package.name} require?

The latest release requires {package.requiresText}.

## How do I build a contact form in Laravel with {package.name}?

Validate the form in your controller, then call `Message::send()` with the validated attributes, the signed-in user (or `null` for a guest) and the uploaded file. The message is stored in the `messages` table, ready for your admin inbox.

## Can guests send messages, or only signed-in users?

Both. Pass `null` as the sender for a guest. Pass the signed-in user, or any saved Eloquent model, and its name, email and mobile fill the fields the form left out.

## Can a contact form message have an attachment?

Yes. Pass the uploaded file as the third argument of `Message::send()`. It is stored through Laravel Has Files on the disk and in the directory you configure, and read with `$message->file('attachment')`.

## How do I list unread messages?

Use the `unread()` scope, `Message::unread()->latest()->get()`, and call `markAsRead()` when someone opens a message. The first read time is kept in `read_at`.

## Does it validate the contact form?

No. Your application validates the request and passes the validated attributes to `Message::send()`, so the rules, the form and the route stay yours.

## How do I notify my team about a new message?

Listen to the `MessageReceived` event. It is dispatched once the message and its attachment are stored, with the message as `$event->message`.

## How do I stop one visitor from flooding the form?

Use Laravel's `throttle` middleware or `RateLimiter` on your contact route.

## Is {package.name} free to use?

Yes. {package.name} is open source under the {package.license} license, so you can use it in personal and commercial projects.

## Where can I find the {package.name} documentation?

Read the [{package.name} documentation]({package.docsUrl}) for setup, configuration, and usage examples.

## How do I report a bug or contribute to {package.name}?

Open an issue or a pull request on [GitHub]({package.githubUrl}), ask in [GitHub Discussions](https://github.com/orgs/Pharaonic/discussions), or chat with us on [Discord](https://discord.gg/XQG9RhvEvf).
