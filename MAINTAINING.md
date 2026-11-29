# Maintaining This Package

This file records package-specific maintainer facts that are safe to keep in the public repository.

## Purpose

Store contact-us messages from guests or signed-in models, with an optional attachment through Laravel Has Files, read state, and a `MessageReceived` event. Forms, validation, routes, notifications and admin screens belong to the application.

## Supported Laravel lines

One branch per Laravel major, from `6.x` to the newest major. Each line's PHP range, `illuminate/*` constraint, and tools follow the Pharaonic Laravel line table. `6.x` runs PHPUnit, because Pest cannot install on Laravel 6; later lines run Pest.

Releases 1.0.x supported Laravel 6+ on PHP 7.2+. The `N.x` lines replace them; 1.x receives no further releases. 6.0.0 moves the model to `Models\Message` with no alias, renames the `IP` and `has_read` columns, and moves attachments to Has Files 6, all documented as breaking in the changelog.

From `10.x` the package ships Laravel Boost resources (`resources/boost/`: the guideline and the `messages-development` skill), with `BoostResourcesTest`, the README `AI Ready` badge and the docs `ai-ready` section. They describe only public API, are the same on every line from `10.x`, and a change to them is ported like a fix. The lines below `10.x` have none, because Boost needs Laravel 10.

## Core library

None. Attachments belong to `pharaonic/laravel-has-files`, required at the same line.

## Public API invariants

Configuration keys (`pharaonic.messages.*`), publish tags, and registered Blade, Artisan, macro, and validation names are public API.

- Configuration: `pharaonic.messages.table` (default `messages`), `pharaonic.messages.connection` (default `null`, the application's default connection), `pharaonic.messages.attachment.disk` (default `null`, the Uploader's disk) and `pharaonic.messages.attachment.path` (default `messages/attachments`). Messages with an attachment must share their connection with Has Files (`pharaonic.files.connection`), which refuses another one.
- Publish tags: `pharaonic`, `laravel-messages`, `pharaonic-config`, `messages-config`, `pharaonic-migrations`, and `messages-migrations`.
- `Models\Message`: `send()`, `sender()`, `isRead()`, `isUnread()`, `markAsRead()`, `markAsUnread()`, `scopeRead()`, `scopeUnread()`, the `attachment` fileable, the `$fillable` list (`name`, `email`, `mobile_code`, `mobile_number`, `subject`, `message`, `ip`, `attachment`; never the sender columns or `read_at`, so attributes cannot forge a sender or a read state), and the columns `name`, `email`, `mobile_code`, `mobile_number`, `subject`, `message`, `ip`, `read_at`, `sender_type`, `sender_id`.
- `send()` fills `name`, `email`, `mobile_code` and `mobile_number` from the sender only when the attributes leave them out or null; it throws `InvalidArgumentException` for an unsaved sender before writing anything, saves in a transaction, then dispatches `MessageReceived` once.
- `markAsRead()` and `markAsUnread()` return false for an unsaved message and write only when the state changes; a read message keeps its first read time.
- `Events\MessageReceived` with public `$message`.
- Deprecated since 6.0.0, kept and tested until an approved breaking line: `messageable()`, the `@messageable` Blade condition, and the `IP` and `has_read` accessors.

## Package-specific constraints

- The logic lives in `Actions\SendMessage`, `Actions\MarkMessage` and `Actions\CheckMessageable` (one `handle()` each, as in Has Files and the Uploader), and the settings are read through `Support\Config`. All of them are `@internal`; the model methods are the public API.

- The package has one migration, `2021_02_01_000018_create_messages_table.php`, whose file name and class `CreateMessagesTable` never change; the class stays named while `6.x`–`8.x` exist. From 6.0.0 its content creates `ip` and `read_at` on the configured table and connection (owner decision, 2026-11-29: no conversion migration). A table created by 1.x keeps `IP` and `has_read` until the application converts it, as the 6.0.0 changelog shows.
- PHP method names ignore case, so the deprecated `getIPAttribute()` also serves `ip`; it returns the raw value and never triggers a notice.
- The test suite runs on SQLite by default. `MESSAGES_DB=mysql|mariadb|pgsql` with `MESSAGES_DB_HOST`, `_PORT`, `_DATABASE`, `_USERNAME` and `_PASSWORD` runs it on a server, migrating afresh per test.

## Branch notes

Fixes land on the oldest affected line and are ported to every later line and `develop`.

## Documentation

https://pharaonic.dev/packages/laravel/messages

Keep this file factual and package-specific. General Pharaonic engineering policy belongs in the private engineering repository, not here.
