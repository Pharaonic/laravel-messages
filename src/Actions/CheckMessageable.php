<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Actions;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Pharaonic\Laravel\Messages\Services\Settings;

/**
 * Whether an IP sent no message in the last minutes. Backs the deprecated
 * messageable() and @messageable.
 *
 * @internal
 */
final class CheckMessageable
{
    public function handle(?string $ip, int $minutes): bool
    {
        $latest = Settings::model()::query()->where('ip', $ip)->latest()->first();

        if (! $latest instanceof Model) {
            return true;
        }

        $sentAt = $latest->getAttribute('created_at');

        return ! $sentAt instanceof CarbonInterface || $sentAt->copy()->addMinutes($minutes)->lessThanOrEqualTo(Carbon::now());
    }
}
