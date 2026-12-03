<?php

declare(strict_types=1);

/*
 * Laravel Boost is a development dependency. Every Boost release that
 * accepts Laravel 13 is Boost 2, which reads package guidelines and skills,
 * so both tests run with lowest and highest dependencies; the version check
 * only guards an install without Boost. The fixture is an application that
 * requires the package and has it in vendor/, as Boost's discovery expects.
 */

use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;
use Laravel\Boost\Install\GuidelineComposer;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Roster\ProjectManager;
use Laravel\Roster\Roster;

const BOOST_PACKAGE = 'pharaonic/laravel-messages';

function boostFixture(): string
{
    return sys_get_temp_dir().'/laravel-messages-boost-'.getmypid();
}

beforeEach(function (): void {
    if (! class_exists(GuidelineComposer::class)
        || ! InstalledVersions::isInstalled('laravel/boost')
        || version_compare((string) InstalledVersions::getVersion('laravel/boost'), '1.8.0.0', '<')) {
        $this->markTestSkipped('Laravel Boost 1.8 or later is not installed.');
    }

    $fixture = boostFixture();
    $files = new Filesystem;
    $files->deleteDirectory($fixture);
    $files->copyDirectory(__DIR__.'/../../resources/boost', $fixture.'/vendor/'.BOOST_PACKAGE.'/resources/boost');
    $files->ensureDirectoryExists($fixture.'/app');
    $files->put($fixture.'/composer.json', (string) json_encode(['require' => [BOOST_PACKAGE => '*']]));
    $files->put($fixture.'/composer.lock', (string) json_encode([
        'packages' => [['name' => BOOST_PACKAGE, 'version' => '13.2.0']],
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
        $this->markTestSkipped('Boost 1 installs guidelines only; the skill needs Boost 2.');
    }

    $config = new GuidelineConfig;
    $config->aiGuidelines = [BOOST_PACKAGE];

    // Boost 2.4 and earlier take a scanned Roster; from 2.5 they take its ProjectManager.
    if (class_exists(ProjectManager::class)) {
        $project = new ProjectManager;
        $project->fresh();
    } else {
        $project = Roster::scan($this->app->basePath());
    }

    $skills = (new SkillComposer($project, $config))->skills();

    expect($skills->keys()->all())->toContain('messages-development')
        ->and($skills->get('messages-development')->package)->toBe(BOOST_PACKAGE);
});
