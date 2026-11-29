<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Support;

use Illuminate\Support\Facades\Config as Repository;

/**
 * @internal
 */
final class Config
{
    public static function table(): string
    {
        return self::string('pharaonic.messages.table') ?? 'messages';
    }

    public static function connection(): ?string
    {
        return self::string('pharaonic.messages.connection');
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
        $value = Repository::get($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
