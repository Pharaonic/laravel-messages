# Maintaining This Package

This file records package-specific maintainer facts that are safe to keep in the public repository.

## Purpose

Store contact-us messages from guests or signed-in models, with an optional attachment through Laravel Has Files, read state, and a `MessageReceived` event. Forms, validation, routes, notifications and admin screens belong to the application.

## Supported Laravel lines

One branch per Laravel major, from `6.x` to the newest major. Each line's PHP range, `illuminate/*` constraint, and tools follow the Pharaonic Laravel line table. `6.x` runs PHPUnit, because Pest cannot install on Laravel 6; later lines run Pest.

Releases 1.0.x supported Laravel 6+ on PHP 7.2+. The `N.x` lines replace them; 1.x receives no further releases. 6.0.0 moves the model to `Models\Message` with no alias, renames the `IP` and `has_read` columns, and moves attachments to Has Files 6, all documented as breaking in the changelog.

From `10.x` the package ships Laravel Boost resources (`resources/boost/`: the guideline and the `messages-development` skill), with `BoostResourcesTest` and `BoostDiscoveryTest` (Boost's own discovery in a fixture application; `laravel/boost` is a development dependency, the guideline check runs with Boost 1.8+ and the skill check with Boost 2), the README `AI Ready` badge and the docs `ai-ready` section. They describe only public API, are the same on every line from `10.x`, and a change to them is ported like a fix. The one difference: on `10.x`, whose only Boost is Boost 1 (Laravel 10.49+, guidelines only), the guideline and the AI Ready docs name the skill as a Boost 2 addition. The lines below `10.x` have none, because Boost needs Laravel 10.

## Core library

None. Attachments belong to `pharaonic/laravel-has-files`, required at the same line. The package requires the `illuminate/*` components it uses: container, database, events, http, support, translation and view.

## Public API invariants

Configuration keys (`pharaonic.messages.*`), publish tags, and registered Blade, Artisan, macro, and validation names are public API.

- Configuration, in this order: `pharaonic.messages.connection` (default `null`, the application's default connection), `pharaonic.messages.model` (default `Models\Message`; a subclass is accepted, anything else throws `InvalidArgumentException`), `pharaonic.messages.table` (default `messages`), `pharaonic.messages.events` (default `true`), `pharaonic.messages.attachment.disk` (default `null`, the Uploader's disk) and `pharaonic.messages.attachment.path` (default `messages/attachments`). Messages with an attachment must share their connection with Has Files (`pharaonic.files.connection`), which refuses another one.
- Publish tags: `pharaonic`, `laravel-messages`, `pharaonic-config`, `messages-config`, `pharaonic-migrations`, `messages-migrations`, `pharaonic-translations` and `messages-translations`.
- Translations: namespace `messages`, keys `messages.unsaved_sender` and `messages.invalid_model`, in English and Arabic under `resources/lang`.
- `Models\Message`: `send()`, `sender()`, `isRead()`, `isUnread()`, `markAsRead()`, `markAsUnread()`, `scopeRead()`, `scopeUnread()`, `withoutMessageEvents()`, the `attachment` fileable, the `$fillable` list (`name`, `email`, `mobile_code`, `mobile_number`, `subject`, `message`, `ip`, `attachment`; never the sender columns or `read_at`, so attributes cannot forge a sender or a read state), and the columns `name`, `email`, `mobile_code`, `mobile_number`, `subject`, `message`, `ip`, `read_at`, `sender_type`, `sender_id`.
- `send()` fills `name`, `email`, `mobile_code` and `mobile_number` from the sender only when the attributes leave them out or null; it throws `InvalidArgumentException` for an unsaved sender before writing anything, saves in a transaction, then dispatches `MessageReceived` once, after the outermost transaction of the message's connection commits (from 10.1.0; never on rollback). When a model listener cancels the save, it stores nothing, dispatches nothing and returns the unsaved message without throwing (from 10.2.0, owner decision 2026-12-02). Whether it dispatches is decided when `send()` runs: `events` off or inside `withoutMessageEvents()` means no event, even when the commit comes later.
- `withoutMessageEvents()` is not named `withoutEvents()` because Eloquent's static `Model::withoutEvents()` mutes model events, which Has Files needs to store the attachment.
- `markAsRead()` and `markAsUnread()` return false for an unsaved message and write only when the state changes; a read message keeps its first read time.
- `Events\MessageReceived` with public `$message`.
- Deprecated since 6.0.0, kept and tested until an approved breaking line (owner decision, confirmed 2026-12-02): `messageable()`, the `@messageable` Blade condition, and the `IP` and `has_read` accessors.

## Package-specific constraints

- The logic lives in `Actions\SendMessage`, `Actions\MarkMessage` and `Actions\CheckMessageable` (one `handle()` each, as in Has Files and the Uploader). `Services\Settings` reads the settings and translations, `Services\AfterCommit` (a singleton fed the transaction events, needed because Laravel's after-commit support starts at 8.19) holds callbacks until the outermost commit, and `Services\MessageEvents` (a singleton) owns the suppression depth, restored in `finally`. All of them are `@internal`; the model methods are the public API.
- 10.0 kept the settings reader in `Support\Config`, which the published migration imports. The service provider aliases `Services\Settings` under that name (`class_alias`) so a migration published by 10.0 can still run `down()`. Keep the alias until an approved breaking line.
- Message keeps `getTable()`, `getConnectionName()` and `sender()` without native return types: adding them to a public non-final model would break subclasses that override them.

- The package has two migrations, whose file names and classes never change; the classes stay named while `6.x`–`8.x` exist. `2021_02_01_000018_create_messages_table.php` (`CreateMessagesTable`) creates the table. From 6.0.0 its content creates `ip` and `read_at` on the configured table and connection (owner decision, 2026-11-29: no conversion migration). A table created by 1.x keeps `IP` and `has_read` until the application converts it, as the 6.0.0 changelog shows.
- `2026_12_02_000000_add_sender_index_to_messages_table.php` (`AddSenderIndexToMessagesTable`, 10.2.0) only adds `<table>_sender_index` on `sender_type` and `sender_id`, so it runs on any existing table, and skips a missing one. MySQL and MariaDB get 191-character prefixes through a raw statement: the full `varchar(255)` pair exceeds the 767-byte key part limit of `COMPACT`/`REDUNDANT` InnoDB tables with `utf8mb4`.
- `sender_id` stays one string column for every key type (no `key_type` option; owner decision, 2026-12-02): a released column type is not rewritten, and the docs state its length, collation and integer-to-string storage. Integer, UUID, ULID and string keys are tested on every engine. A `key_type` option would need an explicit migration for deployed tables.
- Messages outlive their sender (no `cleanup_on_*` options; owner decision, 2026-12-02): they record what people wrote, the package puts no trait on sender models to observe, and the docs show how to delete them. Deleting a message detaches its attachment through Has Files.
- PHP method names ignore case, so the deprecated `getIPAttribute()` also serves `ip`; it returns the raw value and never triggers a notice.
- The test suite runs on SQLite by default. `MESSAGES_DB=mysql|mariadb|pgsql` with `MESSAGES_DB_HOST`, `_PORT`, `_DATABASE`, `_USERNAME` and `_PASSWORD` runs it on a server, migrating afresh per test. CI runs it on MySQL 8.4, MariaDB 11 and PostgreSQL 16 in the gated `databases` stage of `build.yml`, a package addition to the template.

## Branch notes

Fixes land on the oldest affected line and are ported to every later line and `develop`.

## Documentation

https://pharaonic.dev/packages/laravel/messages

Keep this file factual and package-specific. General Pharaonic engineering policy belongs in the private engineering repository, not here.
