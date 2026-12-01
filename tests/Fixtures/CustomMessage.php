<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Fixtures;

use Pharaonic\Laravel\Messages\Models\Message;

class CustomMessage extends Message
{
    public function isUrgent(): bool
    {
        return str_contains((string) $this->subject, 'urgent');
    }
}
