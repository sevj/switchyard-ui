<?php

declare(strict_types=1);

namespace Switchyard\Ui\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Switchyard\Ui\Asset\AssetPackages;

final class AssetPackagesTest extends TestCase
{
    private AssetPackages $packages;

    protected function setUp(): void
    {
        $this->packages = new AssetPackages(['ui' => \dirname(__DIR__, 2).'/public']);
    }

    #[Test]
    public function itFindsAFileOfARegisteredPackage(): void
    {
        self::assertSame(\dirname(__DIR__, 2).'/public/fonts/inter.woff2', $this->packages->path('ui', 'fonts/inter.woff2'));
        self::assertTrue($this->packages->has('ui'));
    }

    #[Test]
    public function itRefusesUnknownPackagesMissingFilesAndPathsLeavingTheDirectory(): void
    {
        self::assertNull($this->packages->path('tollbooth', 'switchyard.css'));
        self::assertNull($this->packages->path('ui', 'missing.css'));
        self::assertNull($this->packages->path('ui', '../composer.json'));
        self::assertFalse($this->packages->has('tollbooth'));
    }

    #[Test]
    public function theVersionFollowsTheFileContent(): void
    {
        $version = $this->packages->version('ui', 'switchyard.css');

        self::assertMatchesRegularExpression('/^[0-9a-f]{10}$/', $version);
        self::assertSame($version, $this->packages->version('ui', 'switchyard.css'));
        self::assertSame('0', $this->packages->version('ui', 'missing.css'));
    }
}
