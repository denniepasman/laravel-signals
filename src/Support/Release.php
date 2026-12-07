<?php

declare(strict_types=1);

namespace Dennieos\LaravelSignals\Support;

/**
 * The release that is sent as context.release.
 *
 * A deploy that keeps one directory per release (Deployer, Envoyer and similar:
 * `/srv/app/releases/<name>/`, with `current` a symlink to it) is recognised from the app's own
 * base path, so the release is always the one that is running. Only when the app does not run
 * from such a directory is DENNIEOS_RELEASE used. The path wins over the variable because the
 * variable is set by hand and goes stale (dennie-os#2355); a name read from the running code cannot.
 */
final class Release
{
    private const RELEASE_DIRECTORY = '~[/\\\\]releases[/\\\\]([^/\\\\]+)[/\\\\]?$~';

    public static function resolve(string $basePath, ?string $configured): ?string
    {
        $derived = self::fromBasePath($basePath);
        if ($derived !== null) {
            return $derived;
        }
        $configured = $configured === null ? '' : trim($configured);

        return $configured === '' ? null : $configured;
    }

    /** The name of the release directory the app runs from, or null when it does not run from one. */
    public static function fromBasePath(string $basePath): ?string
    {
        if (preg_match(self::RELEASE_DIRECTORY, $basePath, $match) !== 1) {
            return null;
        }
        $name = trim($match[1]);

        return $name === '' || $name === '.' || $name === '..' ? null : $name;
    }
}
