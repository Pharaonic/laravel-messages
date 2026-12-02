<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * A sender keyed by a uuid primary key.
 */
class UuidSender extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];
}
