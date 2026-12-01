## Installation

Install the package with Composer. Laravel discovers the service provider, and the migration runs with your own.

### Requirements

- PHP 8.2, 8.3, 8.4 or 8.5
- Laravel 12.0 or newer within 12.x
- `pharaonic/laravel-has-files` 12.x, which brings `pharaonic/laravel-uploader` for attachments (installed automatically)

### Composer Installation

```bash title="Terminal" no-line-numbers
composer require pharaonic/laravel-messages
```

### Run Migrations

The package loads its migration automatically. `migrate` creates the `messages` table, next to the `uploads` and `files` tables of Laravel Uploader and Has Files:

```bash title="Terminal" no-line-numbers
php artisan migrate
```

Set the [`table` and `connection` options](#configuration) before you run it: the migration reads them. To copy the migration into `database/migrations` instead, publish it:

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=messages-migrations
```

### Publish Configuration

Publish the configuration file to `config/pharaonic/messages.php` when you need to change a default:

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=messages-config
```

Publish the translations to `lang/vendor/messages` to change the package's messages (English and Arabic ship with it):

```bash title="Terminal" no-line-numbers
php artisan vendor:publish --tag=messages-translations
```

The `pharaonic` and `laravel-messages` tags publish the configuration, the migration and the translations.

:::warning Upgrading from 1.x?
6.0.0 renames columns and changes `send()`. Read [From 1.x in the Upgrade Guide](#upgrade-guide) before you install it in an existing application.
:::

:::success Installation Complete
You're all set! Store your first message in [Basic Usage](#basic-usage).
:::
