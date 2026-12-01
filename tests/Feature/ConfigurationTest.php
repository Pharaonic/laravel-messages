<?php

declare(strict_types=1);

it('keeps the config class a published migration imports', function () {
    config()->set('pharaonic.messages.table', 'contact_messages');

    // A copy published by the first release of the line imports Pharaonic\Laravel\Messages\Support\Config.
    expect(\Pharaonic\Laravel\Messages\Support\Config::table())->toBe('contact_messages')
        ->and(\Pharaonic\Laravel\Messages\Support\Config::connection())->toBeNull();
});
