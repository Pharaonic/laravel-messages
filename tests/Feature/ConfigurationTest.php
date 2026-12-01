<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Feature;

use Pharaonic\Laravel\Messages\Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function test_the_published_6_0_migration_still_finds_its_config_class(): void
    {
        config()->set('pharaonic.messages.table', 'contact_messages');

        // A copy published by 6.0.0 imports Pharaonic\Laravel\Messages\Support\Config.
        $this->assertSame('contact_messages', \Pharaonic\Laravel\Messages\Support\Config::table());
        $this->assertNull(\Pharaonic\Laravel\Messages\Support\Config::connection());
    }
}
