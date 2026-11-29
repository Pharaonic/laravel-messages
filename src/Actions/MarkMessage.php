<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Actions;

use Pharaonic\Laravel\Messages\Models\Message;

/**
 * Mark a saved message as read or unread, writing only when the state changes,
 * so a read message keeps its first read time.
 *
 * @internal
 */
final class MarkMessage
{
    public function handle(Message $message, bool $read): bool
    {
        if (! $message->exists) {
            return false;
        }

        if ($message->isRead() === $read) {
            return true;
        }

        $message->setAttribute('read_at', $read ? $message->freshTimestamp() : null);

        return $message->save();
    }
}
