<?php

declare(strict_types=1);

use Dennieos\LaravelSignals\Support\Release;

// dennie-os#2355: Hollandia sent "888e2468-lokaal" for weeks while it ran
// /srv/hvh/production/releases/2026-10-20_1118_6de87192-lokaal/.

it('takes the release from the release directory the app runs from', function (string $basePath, string $expected): void {
    expect(Release::fromBasePath($basePath))->toBe($expected);
})->with([
    'Deployer' => ['/srv/hvh/production/releases/2026-10-20_1118_6de87192-lokaal', '2026-10-20_1118_6de87192-lokaal'],
    'trailing slash' => ['/var/www/app/releases/42/', '42'],
    'Windows separators' => ['D:\\sites\\app\\releases\\20261020', '20261020'],
]);

it('finds no release outside a release directory', function (string $basePath): void {
    expect(Release::fromBasePath($basePath))->toBeNull();
})->with([
    'plain checkout' => ['/var/www/app'],
    'current symlink not resolved' => ['/srv/app/current'],
    'releases is the base path itself' => ['/srv/app/releases'],
    'release directory deeper up' => ['/srv/app/releases/42/public'],
]);

it('lets the release directory win over a stale DENNIEOS_RELEASE', function (): void {
    expect(Release::resolve('/srv/hvh/production/releases/2026-10-20_1118_6de87192-lokaal', '888e2468-lokaal'))
        ->toBe('2026-10-20_1118_6de87192-lokaal');
});

it('falls back to DENNIEOS_RELEASE outside a release directory', function (): void {
    expect(Release::resolve('/var/www/app', ' v1.4.0 '))->toBe('v1.4.0')
        ->and(Release::resolve('/var/www/app', ''))->toBeNull()
        ->and(Release::resolve('/var/www/app', null))->toBeNull();
});
