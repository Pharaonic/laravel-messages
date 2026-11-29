<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = [];
}
