<?php

declare(strict_types=1);

/*
 * Laravel Boost is a development dependency. Boost reads package guidelines
 * from 1.3 and package skills from 2.0, and both need Laravel 11.45.3. The
 * tests need Boost 1.8 or later, so a lowest-dependency install (Boost 1.0 on
 * Laravel 11.44) skips them and a highest-dependency install (Boost 2) runs both. The fixture is an application that requires the package
 * and has it in vendor/, as Boost's discovery expects.
 */

use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;
use Laravel\Boost\Install\GuidelineComposer;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Roster\ProjectManager;

const BOOST_PACKAGE = 'pharaonic/laravel-messages';

function boostFixture(): string
{
    return sys_get_temp_dir().'/laravel-messages-boost-'.getmypid();
}

beforeEach(function (): void {
    if (! class_exists(GuidelineComposer::class)
        || ! InstalledVersions::isInstalled('laravel/boost')
        || version_compare((string) InstalledVersions::getVersion('laravel/boost'), '1.8.0.0', '<')) {
        $this->markTestSkipped('Laravel Boost 1.8 or later is not installed (lowest dependencies).');
    }

    $fixture = boostFixture();
    $files = new Filesystem;
    $files->deleteDirectory($fixture);
    $files->copyDirectory(__DIR__.'/../../resources/boost', $fixture.'/vendor/'.BOOST_PACKAGE.'/resources/boost');
    $files->ensureDirectoryExists($fixture.'/app');
    $files->put($fixture.'/composer.json', (string) json_encode(['require' => [BOOST_PACKAGE => '*']]));
    $files->put($fixture.'/composer.lock', (string) json_encode([
        'packages' => [['name' => BOOST_PACKAGE, 'version' => '11.2.0']],
        'packages-dev' => [],
    ]));
    $this->app->setBasePath($fixture);
});

afterEach(function (): void {
    (new Filesystem)->deleteDirectory(boostFixture());
});

it('lets boost discover the guideline of the selected package', function (): void {
    $config = new GuidelineConfig;
    $config->aiGuidelines = [BOOST_PACKAGE];

    $guidelines = $this->app->make(GuidelineComposer::class)->config($config)->guidelines();
    $keys = $guidelines->keys()->filter(fn (string $key): bool => str_starts_with($key, BOOST_PACKAGE));

    expect($keys)->not->toBeEmpty()
        ->and($guidelines->get($keys->first())['content'])->toContain('Message::send(');
});

it('lets boost 2 discover the skill of the selected package', function (): void {
    if (! class_exists(SkillComposer::class)) {
        $this->markTestSkipped('Boost 1 installs guidelines only; the skill needs Boost 2 (Laravel 11.45.3 or later).');
    }

    $config = new GuidelineConfig;
    $config->aiGuidelines = [BOOST_PACKAGE];
    $project = new ProjectManager;
    $project->fresh();

    $skills = (new SkillComposer($project, $config))->skills();

    expect($skills->keys()->all())->toContain('messages-development')
        ->and($skills->get('messages-development')->package)->toBe(BOOST_PACKAGE);
});
