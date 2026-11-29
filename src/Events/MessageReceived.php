<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Events;

use Pharaonic\Laravel\Messages\Models\Message;

/**
 * Dispatched by Message::send() once the message and its attachment are
 * stored and their transaction committed.
 */
final class MessageReceived
{
    public function __construct(public Message $message)
    {
    }
}
