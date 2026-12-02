<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * A sender keyed by a string primary key.
 */
class CodeSender extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];
}
