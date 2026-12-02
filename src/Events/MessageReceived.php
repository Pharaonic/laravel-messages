<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Events;

use Pharaonic\Laravel\Messages\Models\Message;

/**
 * Dispatched by Message::send(), once per message, after the message and its
 * attachment are stored and the outermost transaction of the message's
 * connection committed. Never dispatched when that transaction rolls back,
 * when a model listener cancels the save, when `pharaonic.messages.events`
 * is false, or inside Message::withoutMessageEvents().
 */
final class MessageReceived
{
    public function __construct(public Message $message)
    {
    }
}
