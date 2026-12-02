<?php

declare(strict_types=1);

/*
 * Runs `config:cache` in the application whose base path is the first
 * argument, as `php artisan config:cache` does: in its own process.
 */

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require $argv[1].'/bootstrap/app.php';

exit($app->make(Kernel::class)->call('config:cache'));
