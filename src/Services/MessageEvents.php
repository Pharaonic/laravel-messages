<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Services;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;

/**
 * Dispatches MessageReceived after the outermost commit of the message's
 * connection, and never when that transaction rolls back.
 *
 * Bound as a singleton.
 *
 * @internal
 */
final class MessageEvents
{
    public function __construct(private AfterCommit $afterCommit)
    {
    }

    /**
     * The container key of the singleton. A string key resolves to mixed on
     * every Laravel line, so the same narrowing passes PHPStan on all of them.
     */
    public const KEY = 'pharaonic.messages.events';

    /**
     * The instance bound in the current container (a singleton).
     */
    public static function instance(): self
    {
        $instance = Container::getInstance()->make(self::KEY);
        assert($instance instanceof self);

        return $instance;
    }

    public function received(Message $message): void
    {
        $this->afterCommit->run($message->getConnection(), function () use ($message): void {
            Event::dispatch(new MessageReceived($message));
        });
    }
}
