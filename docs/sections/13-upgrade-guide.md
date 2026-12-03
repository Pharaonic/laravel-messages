## Upgrade Guide

### From 10.1 to 10.2

10.2.0 adds a migration and fixes one edge of `send()`; the code you call does not change.

- **Run the migrations:** `php artisan migrate` adds an index on `sender_type` and `sender_id` to the configured table. It only adds the index, so it runs on a table any earlier release created, including one converted from 1.x. If you published the migrations, publish them again (`--tag=messages-migrations`) to copy the new one.
- **Cancelled saves:** when one of your model listeners cancels the save, `send()` no longer dispatches `MessageReceived`; it stores nothing and returns the unsaved message. Check `$message->exists` if your listeners can refuse messages.
- **Laravel Boost:** run `php artisan boost:update` so your coding agent learns about cancelled saves and the index.

### From 10.0 to 10.1

10.1.0 changes when `MessageReceived` is dispatched and adds options; the code you call does not change.

- **Event timing:** `MessageReceived` now waits for the outermost transaction of the message's connection. When you send inside a transaction of your own, listeners run after your commit, and nothing is dispatched when it rolls back. Without a surrounding transaction nothing changes. Move listener code that relied on running inside your transaction into that transaction.
- **New options:** `model` and `events`, see [Configuration](#configuration). A published `config/pharaonic/messages.php` keeps working without them: the defaults apply.
- **Translations:** the `InvalidArgumentException` for an unsaved sender is translated (English and Arabic), and published with `--tag=messages-translations`.
- A migration published by 10.0 keeps working.

### Between Laravel lines

Every Laravel major has its own line (`6.x` for Laravel 6 … `13.x` for Laravel 13) with the same package code. When you upgrade Laravel, require the line of the new major, for example on Laravel 13:

```bash title="Terminal" no-line-numbers
composer require pharaonic/laravel-messages:^13.0
```

No migration or code change is needed between lines.

### From 1.x

6.0.0 is the first release of the per-Laravel lines and changes the 1.x API. Plan the upgrade as a breaking one.

#### What changed

| 1.x | 6.x |
| --- | --- |
| `Pharaonic\Laravel\Messages\Message` | `Pharaonic\Laravel\Messages\Models\Message` |
| `Message::send($request)` | `Message::send($attributes, $sender, $attachment)` |
| `IP` column | `ip` |
| `mobile_country_code` column | `mobile_code` |
| `has_read` column | `read_at` timestamp, `isRead()`, `read()` and `unread()` |
| `$message->attachment` | `$message->file('attachment')` |
| `laravel/framework` and Has Files 2.x or 3.x | the `illuminate/*` components and Has Files 6.x |

#### 1. Convert the table

The package migration keeps its 1.x file name, so Laravel does not run it again on a table 1.x created. Convert that table with a migration of your own before you deploy 6.x. On PostgreSQL and SQLite:

```php title="database/migrations/2026_12_01_000000_upgrade_messages_table.php"
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpgradeMessagesTable extends Migration
{
    public function up()
    {
        DB::statement('alter table messages rename column "IP" to ip');
        DB::statement('alter table messages rename column mobile_country_code to mobile_code');

        Schema::table('messages', function (Blueprint $table) {
            $table->timestamp('read_at')->nullable();
        });

        DB::table('messages')->where('has_read', true)->update([
            'read_at' => DB::raw('coalesce(updated_at, created_at)'),
        ]);

        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('has_read');
        });
    }
}
```

On MySQL 8, write the renames with backticks: ``rename column `IP` to `ip` ``. Before Laravel 10, `dropColumn()` on SQLite needs `doctrine/dbal`.

A read message gets its last update time as `read_at`, the closest value 1.x kept.

#### 2. Update the imports

```php
use Pharaonic\Laravel\Messages\Message;        // 1.x
use Pharaonic\Laravel\Messages\Models\Message; // 6.x
```

#### 3. Validate, then send

1.x read the request itself and let its input override the signed-in user's name and email. 6.x stores only what you pass:

```php
// 1.x
Message::send($request);

// 6.x
$data = $request->validate(['message' => ['required', 'string']]);

Message::send($data + ['ip' => $request->ip()], $request->user(), $request->file('attachment'));
```

#### 4. Read state and attachments

Move queries on `has_read` to the scopes, and `$message->attachment` to the Has Files handler:

```php
Message::where('has_read', false)->get(); // 1.x
Message::unread()->get();                 // 6.x

$message->attachment;                     // 1.x
$message->file('attachment')->url;        // 6.x
```

:::warning Attachments stored by 1.x
Has Files 6 is a redesign with no upgrade path from 3.x, so attachments stored by 1.x are not read by 6.x. Keep the old files table and storage if you still need them.
:::

#### Deprecated

These still work in 6.x and will be removed in a later breaking line:

- `$message->IP` and `$message->has_read` read `ip` and `isRead()`.
- `Message::messageable($request, $minutes)` and the `@messageable($minutes)` Blade condition check whether the request's IP sent a message in the last minutes. Throttle your contact route with Laravel's `throttle` middleware or `RateLimiter` instead.
