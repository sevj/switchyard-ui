<?php

declare(strict_types=1);

namespace Switchyard\Ui\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Switchyard\Ui\Twig\UiExtension;

/**
 * docs/components.html is the developer's map of the package: a class or an icon missing from it is one
 * nobody finds.
 */
final class ComponentGalleryTest extends TestCase
{
    /** Drawn by switchyard.js itself, never written in a template. */
    private const array BUILT_BY_THE_SCRIPT = ['sy-confirm', 'sy-palette', 'sy-palette-mark'];

    private string $gallery;

    protected function setUp(): void
    {
        $this->gallery = self::read('docs/components.html');
    }

    #[Test]
    public function itShowsEveryClassOfTheStylesheet(): void
    {
        preg_match_all('/\.(sy-[a-z0-9-]+)/', self::read('public/switchyard.css'), $declared);
        preg_match_all('/\bclass="([^"]*)"/', $this->gallery, $attributes);
        $shown = array_merge(...array_map(static fn (string $classes): array => preg_split('/\s+/', $classes) ?: [], $attributes[1]));

        $missing = array_values(array_diff(array_unique($declared[1]), $shown, self::BUILT_BY_THE_SCRIPT));

        self::assertSame([], $missing, 'Add these classes to docs/components.html.');
    }

    #[Test]
    public function itShowsEveryIcon(): void
    {
        $missing = array_values(array_filter(UiExtension::ICONS, fn (string $icon): bool => !str_contains($this->gallery, \sprintf('data-icon="%s"', $icon))));

        self::assertSame([], $missing, 'Add these icons to docs/components.html.');
    }

    private static function read(string $file): string
    {
        $content = file_get_contents(\dirname(__DIR__, 2).'/'.$file);
        self::assertIsString($content);

        return $content;
    }
}
