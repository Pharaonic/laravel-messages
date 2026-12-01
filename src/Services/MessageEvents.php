<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Services;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Messages\Events\MessageReceived;
use Pharaonic\Laravel\Messages\Models\Message;

/**
 * Dispatches the package events: only when `pharaonic.messages.events` is on,
 * outside Message::withoutMessageEvents(), and after the outermost commit of
 * the message's connection.
 *
 * Bound as a singleton. The suppression depth is restored by a finally block,
 * so it never outlives the callback that raised it, even when it throws.
 *
 * @internal
 */
final class MessageEvents
{
    private int $suppressed = 0;

    /**
     * The container key of the singleton. A string key resolves to mixed on
     * every Laravel line, so the same narrowing passes PHPStan on all of them.
     */
    public const KEY = 'pharaonic.messages.events';

    public function __construct(private AfterCommit $afterCommit)
    {
    }

    /**
     * The instance bound in the current container (a singleton).
     */
    public static function instance(): self
    {
        $instance = Container::getInstance()->make(self::KEY);
        assert($instance instanceof self);

        return $instance;
    }

    /**
     * Run the callback without dispatching the package events for the messages it sends.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function without(callable $callback): mixed
    {
        $this->suppressed++;

        try {
            return $callback();
        } finally {
            $this->suppressed--;
        }
    }

    /**
     * Whether a message sent now dispatches MessageReceived. Decided when the
     * message is sent, so a commit after the scope ended keeps the decision.
     */
    public function enabled(): bool
    {
        return $this->suppressed === 0 && Settings::events();
    }

    public function received(Message $message): void
    {
        $this->afterCommit->run($message->getConnection(), function () use ($message): void {
            Event::dispatch(new MessageReceived($message));
        });
    }
}
