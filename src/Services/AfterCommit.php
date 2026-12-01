<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Services;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;

/**
 * Runs callbacks once the outermost transaction of a connection commits, and
 * drops them when the level they were registered at rolls back. Laravel's own
 * after-commit support starts at 8.19, and every line shares this code.
 *
 * Laravel lowers the transaction level without an event when a commit fails,
 * so an entry above the level a transaction ends at is dropped before anything
 * else runs: it never reaches a later, unrelated commit.
 *
 * Bound as a singleton; the service provider feeds it the transaction events.
 *
 * @internal
 */
final class AfterCommit
{
    /**
     * Callbacks per connection, grouped by the transaction level they wait on.
     *
     * @var array<string, array<int, list<Closure>>>
     */
    private array $pending = [];

    /**
     * The container key of the singleton. A string key resolves to mixed on
     * every Laravel line, so the same narrowing passes PHPStan on all of them.
     */
    public const KEY = 'pharaonic.messages.after-commit';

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
     * Run the callback after the outermost transaction commits, or now when none is open.
     */
    public function run(ConnectionInterface $connection, Closure $callback): void
    {
        $name = self::name($connection);
        $level = $connection->transactionLevel();
        $this->discardAbove($name, $level);

        if ($level === 0) {
            $callback();

            return;
        }

        $this->pending[$name][$level][] = $callback;
    }

    /**
     * A transaction beginning at a level means the earlier ones at that level or above have ended.
     */
    public function began(TransactionBeginning $event): void
    {
        $this->discardAbove((string) $event->connectionName, $event->connection->transactionLevel() - 1);
    }

    public function committed(TransactionCommitted $event): void
    {
        $name = (string) $event->connectionName;
        $level = $event->connection->transactionLevel();

        // The transaction that committed was at $level + 1; anything above it ended unnoticed.
        $this->discardAbove($name, $level + 1);

        if (! isset($this->pending[$name][$level + 1])) {
            return;
        }

        $committed = $this->pending[$name][$level + 1];
        unset($this->pending[$name][$level + 1]);

        if ($level > 0) {
            // The callbacks now wait on the enclosing transaction.
            $this->pending[$name][$level] = array_merge($this->pending[$name][$level] ?? [], $committed);

            return;
        }

        unset($this->pending[$name]);

        foreach ($committed as $callback) {
            $callback();
        }
    }

    public function rolledBack(TransactionRolledBack $event): void
    {
        $this->discardAbove((string) $event->connectionName, $event->connection->transactionLevel());
    }

    /**
     * Whether callbacks wait on a connection; used by the tests.
     */
    public function isPending(string $connection): bool
    {
        return isset($this->pending[$connection]);
    }

    private function discardAbove(string $name, int $level): void
    {
        if (! isset($this->pending[$name])) {
            return;
        }

        foreach (array_keys($this->pending[$name]) as $pendingLevel) {
            if ($pendingLevel > $level) {
                unset($this->pending[$name][$pendingLevel]);
            }
        }

        if ($this->pending[$name] === []) {
            unset($this->pending[$name]);
        }
    }

    private static function name(ConnectionInterface $connection): string
    {
        return $connection instanceof Connection ? (string) $connection->getName() : '';
    }
}
