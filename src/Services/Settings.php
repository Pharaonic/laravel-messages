<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Services;

use Illuminate\Support\Facades\Config;

/**
 * Reads the package settings under `pharaonic.messages`.
 *
 * The service provider aliases it as the 6.0 `Support\Config` class, which a
 * published copy of the migration still imports.
 *
 * @internal
 */
final class Settings
{
    public static function connection(): ?string
    {
        return self::string('pharaonic.messages.connection');
    }

    public static function table(): string
    {
        return self::string('pharaonic.messages.table') ?? 'messages';
    }

    public static function events(): bool
    {
        return Config::get('pharaonic.messages.events', true) !== false;
    }

    public static function attachmentDisk(): ?string
    {
        return self::string('pharaonic.messages.attachment.disk');
    }

    public static function attachmentPath(): string
    {
        return self::string('pharaonic.messages.attachment.path') ?? 'messages/attachments';
    }

    private static function string(string $key): ?string
    {
        $value = Config::get($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
