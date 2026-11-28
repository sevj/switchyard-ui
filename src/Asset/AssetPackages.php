<?php

declare(strict_types=1);

namespace Switchyard\Ui\Asset;

/**
 * The public directories the asset route serves, by package name ("ui" is this package).
 *
 * Configured through switchyard_ui.asset_packages.
 *
 * @internal
 */
final class AssetPackages
{
    /**
     * @var array<string, string>
     */
    private array $versions = [];

    /**
     * @param array<string, string> $directories
     */
    public function __construct(
        private readonly array $directories,
    ) {
    }

    public function has(string $package): bool
    {
        return isset($this->directories[$package]);
    }

    public function path(string $package, string $file): ?string
    {
        $directory = $this->directories[$package] ?? null;
        if (null === $directory || str_contains($file, '..') || str_contains($file, '\\')) {
            return null;
        }

        $path = rtrim($directory, '/').'/'.ltrim($file, '/');

        return is_file($path) ? $path : null;
    }

    public function version(string $package, string $file): string
    {
        $key = $package.'/'.$file;
        if (!isset($this->versions[$key])) {
            $path = $this->path($package, $file);
            $this->versions[$key] = null === $path ? '0' : substr((string) hash_file('xxh128', $path), 0, 10);
        }

        return $this->versions[$key];
    }
}
