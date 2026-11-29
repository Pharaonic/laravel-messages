<p align="center"><a href="https://pharaonic.dev/packages/laravel/messages" target="_blank"><img src="https://raw.githubusercontent.com/Pharaonic/laravel-messages/develop/docs/cover.webp"></a></p>

<p align="center">
  <a href="https://php.net" target="_blank"><img src="https://img.shields.io/static/v1?label=PHP&message=8.2%20|%208.3%20|%208.4%20|%208.5&color=blue&style=flat-square" alt="PHP Version : 8.2 | 8.3 | 8.4 | 8.5"></a>
  <a href="https://laravel.com" target="_blank"><img src="https://img.shields.io/static/v1?label=Laravel&message=12.x&color=F05340&style=flat-square" alt="Laravel Version : 12.x"></a>
  <img src="https://img.shields.io/static/v1?label=License&message=MIT&color=brightgreen&style=flat-square" alt="License">
  <img src="https://github.com/Pharaonic/laravel-messages/actions/workflows/build.yml/badge.svg?branch=12.x" alt="Build">
  <br>
  <a href="https://pharaonic.dev/packages/laravel/messages#ai-ready" target="_blank"><img src="https://img.shields.io/static/v1?label=AI%20Ready&message=Laravel%20Boost&color=8B5CF6&style=flat-square" alt="AI Ready: Laravel Boost"></a>
  <a href="https://packagist.org/packages/Pharaonic/laravel-messages" target="_blank"><img src="https://img.shields.io/static/v1?label=Packagist&message=pharaonic/laravel-messages&color=blue&logo=packagist&logoColor=white" alt="Source"></a>
  <a href="https://packagist.org/packages/pharaonic/laravel-messages" target="_blank"><img src="https://poser.pugx.org/pharaonic/laravel-messages/v" alt="Packagist Version"></a>
  <a href="https://packagist.org/packages/pharaonic/laravel-messages" target="_blank"><img src="https://poser.pugx.org/pharaonic/laravel-messages/downloads" alt="Packagist Downloads"></a>
</p>

<h3 align="center">Contact-us messages for Laravel: from guests or signed-in users, with an attachment, read state and a received event.</h3>
<br>

## Installation

```bash
composer require pharaonic/laravel-messages
php artisan migrate
```

The service provider is registered automatically. Publish the configuration when you need to change it:

```bash
php artisan vendor:publish --tag=messages-config
```

## Usage

```php
use Illuminate\Support\Arr;
use Pharaonic\Laravel\Messages\Models\Message;

$data = $request->validate([
    'name' => ['nullable', 'string', 'max:255'],
    'email' => ['nullable', 'email'],
    'subject' => ['nullable', 'string', 'max:255'],
    'message' => ['required', 'string'],
    'attachment' => ['nullable', 'file', 'max:5120'],
]);

$message = Message::send(
    Arr::except($data, 'attachment') + ['ip' => $request->ip()],
    $request->user(),
    $request->file('attachment')
);

$message->file('attachment')->url;
$message->markAsRead();

Message::unread()->latest()->get();
```

Listen to `Pharaonic\Laravel\Messages\Events\MessageReceived` to notify your team.

## Documentation

Full documentation: [Laravel Messages Documentation](https://pharaonic.dev/packages/laravel/messages).

## Support & Security

See [SUPPORT.md](SUPPORT.md) and [SECURITY.md](SECURITY.md). Contributions are welcome; see [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE](LICENSE).
