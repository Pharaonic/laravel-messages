# Changelog

All notable changes to this project are documented here.

## 13.2.0 - Unreleased

### Added

- A migration, `2026_12_02_000000_add_sender_index_to_messages_table.php`, that indexes `sender_type` and `sender_id` on the configured table and connection, so reading a sender's messages does not scan the table. It only adds the index, so it runs on tables created by any earlier release, and it skips a table that does not exist. On MySQL and MariaDB it indexes the first 191 characters of each column, which fits every InnoDB row format with `utf8mb4`.

### Changed

- The Laravel Boost guideline and `messages-development` skill describe cancelled saves, both migrations and the sender index; run `php artisan boost:update` after updating.

### Fixed

- When a model listener cancels the save (`creating` or `saving` returning `false`), `send()` no longer dispatches `MessageReceived` for the message it did not store; it returns the unsaved message.
- The documentation gives both Laravel 13 locations of published translations: `lang/vendor/messages`, or `resources/lang/vendor/messages` when the application keeps a `resources/lang` directory.

## 13.1.0 - 2026-12-01

### Behavior Changes from 13.0.x

- `MessageReceived` is dispatched after the outermost transaction of the message's connection commits. Called inside a transaction of your own, `send()` used to dispatch before that transaction committed, and dispatched even when it then rolled back.

### Added

- The `model` option: the package reads messages through `Message` or a subclass of it.
- The `events` option and `Message::withoutMessageEvents()`, to store messages without `MessageReceived`.
- English and Arabic translations of the package's messages, under the `messages` namespace, published with `messages-translations`.

### Changed

- The configuration file lists `connection`, `model`, `table`, `events`, then `attachment`. A published file keeps working: missing options use their defaults.
- The package requires `illuminate/container`, `illuminate/events` and `illuminate/translation`, which it uses directly.
- The documentation's upgrade guide moved to the end and covers moving between lines.
- The Laravel Boost guideline and skill cover the event timing, `withoutMessageEvents()` and the new options. The AI Ready docs say which Boost releases install the guideline and the skill (checked with Boost 1.8.13 on Laravel 10 and Boost 2.10.4 on Laravel 11, 12 and 13), and the README's AI Ready badge comes after the Packagist badges.

### Fixed

- A message sent inside a transaction that rolls back no longer dispatches `MessageReceived`.
- The deprecated `@messageable` condition reads the current request, also in a long-running worker.

## 13.0.0 - 2026-11-29

`13.x` supports Laravel 13 on PHP 8.3, 8.4 and 8.5.

### Compatibility

- Laravel 13.0+ on PHP 8.3, 8.4 or 8.5.
- Requires `pharaonic/laravel-has-files` `^13.0`.
- The same API, configuration, migration, behavior and Laravel Boost resources as 12.0.0.

## 12.0.0 - 2026-11-29

`12.x` supports Laravel 12 on PHP 8.2, 8.3, 8.4 and 8.5.

### Compatibility

- Laravel 12.0+ on PHP 8.2, 8.3, 8.4 or 8.5.
- Requires `pharaonic/laravel-has-files` `^12.0`.
- The same API, configuration, migration, behavior and Laravel Boost resources as 11.0.0.

## 11.0.0 - 2026-11-29

`11.x` supports Laravel 11 on PHP 8.2, 8.3 and 8.4.

### Compatibility

- Laravel 11.0+ on PHP 8.2, 8.3 or 8.4.
- Requires `pharaonic/laravel-has-files` `^11.0`.
- The same API, configuration, migration, behavior and Laravel Boost resources as 10.0.0.

## 10.0.0 - 2026-11-29

`10.x` supports Laravel 10 on PHP 8.1, 8.2 and 8.3.

### Added

- Laravel Boost resources: a guideline in `resources/boost/guidelines/core.blade.php` and the `messages-development` skill, so `php artisan boost:install` teaches a coding agent the package. Documented in the new AI Ready section.

### Compatibility

- Laravel 10.0+ on PHP 8.1, 8.2 or 8.3.
- Requires `pharaonic/laravel-has-files` `^10.0`.
- The same API, configuration, migration and behavior as 9.0.0.

## 9.0.0 - 2026-11-29

`9.x` supports Laravel 9 on PHP 8.0, 8.1 and 8.2.

### Compatibility

- Laravel 9.33+ on PHP 8.0, 8.1 or 8.2. Laravel Has Files 9.x needs Laravel 9.33, the first 9.x release that requires a Carbon release working on PHP 8.2.
- Requires `pharaonic/laravel-has-files` `^9.0`.
- The same API, configuration, migration and behavior as 8.0.0.

## 8.0.0 - 2026-11-29

`8.x` supports Laravel 8 on PHP 8.0 and 8.1.

### Compatibility

- Laravel 8.75+ on PHP 8.0 or 8.1.
- Requires `pharaonic/laravel-has-files` `^8.0`.
- The same API, configuration, migration and behavior as 7.0.0.

## 7.0.0 - 2026-11-29

`7.x` supports Laravel 7 on PHP 8.0.

### Compatibility

- Laravel 7.30+ on PHP 8.0.
- Requires `pharaonic/laravel-has-files` `^7.0`.
- The same API, configuration, migration and behavior as 6.0.0.
- The test suite runs on Pest.

## 6.0.0 - 2026-11-29

The first release of the per-Laravel-major lines. `6.x` supports Laravel 6 on PHP 8.0.

### Added

- `Models\Message::send($attributes, $sender, $attachment)`: stores a message from attributes the application validated. The sender's `name`, `email`, `mobile_code` and `mobile_number` fill the ones the attributes leave out, and an unsaved sender is refused with `InvalidArgumentException`.
- `markAsUnread()`, `isRead()`, `isUnread()`, and the `read()` and `unread()` scopes. `markAsRead()` keeps the first read time.
- The `Events\MessageReceived` event, dispatched once the message and its attachment are stored.
- The `table`, `connection`, `attachment.disk` and `attachment.path` config options under `pharaonic.messages`, published with the `messages-config` tag; the migration is published with `messages-migrations`.
- Feature tests, PHPStan, Laravel Pint, GitHub community files, Dependabot and a CI matrix.

### Changed

- Breaking: the `IP` column is renamed `ip`, `mobile_country_code` is renamed `mobile_code`, and the `has_read` column is replaced by the `read_at` timestamp. The released migration now creates them; Laravel does not run it again on a table 1.x created, so convert that table with a migration of your own before upgrading, then move code on `IP`, `mobile_country_code` or `has_read` to `ip`, `mobile_code` and `read_at` (`read()` and `unread()`). The `IP` and `has_read` attributes still read. On PostgreSQL or MySQL 8:

  ```php
  DB::statement('alter table messages rename column "IP" to ip'); // MySQL: rename column `IP` to `ip`
  DB::statement('alter table messages rename column mobile_country_code to mobile_code');
  Schema::table('messages', fn (Blueprint $table) => $table->timestamp('read_at')->nullable());
  DB::table('messages')->where('has_read', true)->update(['read_at' => DB::raw('coalesce(updated_at, created_at)')]);
  Schema::table('messages', fn (Blueprint $table) => $table->dropColumn('has_read'));
  ```

  Before Laravel 10, `dropColumn()` on SQLite needs `doctrine/dbal`.
- Breaking: attachments are stored through Laravel Has Files 6 and read with `$message->file('attachment')`; `$message->attachment` no longer returns the file. Attachments stored by 1.x are not carried over, since Has Files 6 has no upgrade path from 3.x.
- Breaking: `send()` takes the validated attributes, the sender and the attachment instead of the request; it no longer reads the request input or its user. Pass `$request->ip()` as `ip`.
- Breaking: `sender_type`, `sender_id` and `read_at` are no longer fillable, so mass-assigned attributes cannot forge a sender or a read state; the sender comes only from the `send()` argument.
- Breaking: the model moves from `Pharaonic\Laravel\Messages\Message` to `Pharaonic\Laravel\Messages\Models\Message`, with no alias; update the imports.
- The package requires only the `illuminate/*` components it uses, instead of `laravel/framework`.

### Deprecated

- `Message::messageable()` and the `@messageable` Blade condition: throttle with Laravel's `RateLimiter` or the `throttle` middleware.
- The `IP` and `has_read` attributes: read `ip`, `read_at` or `isRead()`.
