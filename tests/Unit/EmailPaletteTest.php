<?php

declare(strict_types=1);

namespace Switchyard\Ui\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Switchyard\Ui\Twig\EmailPalette;

final class EmailPaletteTest extends TestCase
{
    #[Test]
    public function itCopiesTheDarkThemeTokens(): void
    {
        $css = file_get_contents(\dirname(__DIR__, 2).'/public/switchyard.css');
        self::assertIsString($css);
        if (1 !== preg_match('/:root\{([^}]*)\}/', $css, $root)) {
            self::fail('switchyard.css has no :root block.');
        }
        preg_match_all('/(--sy-[a-z0-9-]+):([^;]+);/', $root[1], $declarations);
        $tokens = array_combine($declarations[1], array_map('trim', $declarations[2]));

        foreach (EmailPalette::COLORS as $name => [$token, $value]) {
            self::assertArrayHasKey($token, $tokens, \sprintf('"%s" copies %s, which the dark theme does not declare.', $name, $token));
            $declared = $tokens[$token];
            if (1 === preg_match('/^var\((--sy-[a-z0-9-]+)\)$/', $declared, $alias)) {
                $declared = $tokens[$alias[1]];
            }
            self::assertSame(strtoupper($declared), strtoupper($value), \sprintf('"%s" must equal %s in switchyard.css.', $name, $token));
        }
    }

    #[Test]
    public function anUnknownNameIsNeutral(): void
    {
        self::assertSame(EmailPalette::color('neutral'), EmailPalette::color('nope'));
    }
}
