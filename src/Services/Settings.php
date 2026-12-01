<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Lang;
use InvalidArgumentException;
use Pharaonic\Laravel\Messages\Models\Message;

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

    /**
     * @return class-string<Message>
     *
     * @throws InvalidArgumentException when the option names another class.
     */
    public static function model(): string
    {
        $model = self::string('pharaonic.messages.model') ?? Message::class;

        if ($model !== Message::class && ! is_subclass_of($model, Message::class)) {
            throw new InvalidArgumentException(self::translate('invalid_model', ['model' => $model]));
        }

        return $model;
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

    /**
     * A package message in the current locale.
     *
     * @param  array<string, string>  $replace
     */
    public static function translate(string $key, array $replace = []): string
    {
        $line = Lang::get('messages::messages.'.$key, $replace);

        return is_string($line) ? $line : $key;
    }

    private static function string(string $key): ?string
    {
        $value = Config::get($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
