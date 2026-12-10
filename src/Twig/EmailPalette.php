<?php

declare(strict_types=1);

namespace Switchyard\Ui\Twig;

/**
 * The dark theme's colours, for emails: mail clients ignore stylesheets and custom properties, so the email
 * templates write these values inline. Each entry names the token it copies; a test keeps them equal.
 *
 * @internal
 */
final class EmailPalette
{
    /** @var array<string, array{string, string}> name => [token, value] */
    public const array COLORS = [
        'bg' => ['--sy-bg', '#0D0E10'],
        'panel' => ['--sy-panel', '#131518'],
        'raise' => ['--sy-raise', '#1A1D21'],
        'line' => ['--sy-line', '#24282D'],
        'line-strong' => ['--sy-line-strong', '#2C3036'],
        'text' => ['--sy-text', '#EDEAE3'],
        'text-strong' => ['--sy-text-strong', '#F4F1EA'],
        'muted' => ['--sy-muted', '#9C988F'],
        'faint' => ['--sy-faint', '#8A867D'],
        'accent' => ['--sy-accent', '#F0B429'],
        'on-accent' => ['--sy-on-accent', '#0D0E10'],
        'btn-text' => ['--sy-btn-text', '#E4E1DA'],
        'ok' => ['--sy-ok', '#8FD69C'],
        'warning' => ['--sy-warn', '#FFB36B'],
        'bad' => ['--sy-bad', '#FF8A7A'],
        'critical' => ['--sy-bad', '#FF8A7A'],
        'info' => ['--sy-dim', '#6B7078'],
        'neutral' => ['--sy-neutral', '#C9C5BC'],
        'running' => ['--sy-amber', '#F0B429'],
        'waiting' => ['--sy-violet', '#C3A8FF'],
        'off' => ['--sy-off', '#5E5A53'],
        'tint-ok' => ['--sy-tint-ok', '#1D2A20'],
        'tint-warning' => ['--sy-tint-warn', '#33240F'],
        'tint-bad' => ['--sy-tint-bad', '#2D1D1B'],
        'tint-critical' => ['--sy-tint-bad', '#2D1D1B'],
        'tint-info' => ['--sy-tint-neutral', '#24272B'],
        'tint-neutral' => ['--sy-tint-neutral', '#24272B'],
        'tint-running' => ['--sy-tint-amber', '#33290F'],
        'tint-waiting' => ['--sy-tint-violet', '#2A2335'],
        'tint-off' => ['--sy-tint-neutral', '#24272B'],
    ];

    public static function color(string $name): string
    {
        return self::COLORS[$name][1] ?? self::COLORS['neutral'][1];
    }
}
