<?php

declare(strict_types=1);

namespace Switchyard\Ui\Twig;

use Switchyard\Ui\Asset\AssetPackages;
use Switchyard\Ui\Asset\AssetRoutes;
use Switchyard\Ui\Chart\DayPulse;
use Switchyard\Ui\Form\FormGuard;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Extension\CoreExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * The sy_* Twig filters and functions every product's templates use. The functions are the API, not
 * this class.
 *
 * @internal
 */
final class UiExtension extends AbstractExtension
{
    public const array ICONS = [
        'workflows', 'list', 'play-circle', 'chart', 'cpu', 'pulse', 'users', 'sliders', 'map', 'table', 'swap',
        'branch', 'clock', 'search', 'grid', 'play', 'pause', 'relaunch', 'x', 'check', 'alert', 'copy', 'key',
        'lock', 'logout', 'chevron', 'external', 'code', 'filter', 'menu',
    ];

    /** Seconds between two refreshes, by live mode. */
    public const array LIVE_EVERY = ['standard' => 5, 'follow' => 1];

    private const array LIVE_TEXT = [
        'en' => [
            'loading' => 'Loading…',
            'live' => 'Live',
            'paused' => 'Paused',
            'error' => 'Refresh failed',
            'offline' => 'Connection lost',
            'retry_in' => 'retry in %seconds% s',
            'last' => 'last %time%',
            'updated' => 'Last refresh at %time%',
            'pause' => 'Pause live updates',
            'resume' => 'Resume live updates',
            'retry' => 'Retry now',
        ],
        'fr' => [
            'loading' => 'Chargement…',
            'live' => 'En direct',
            'paused' => 'En pause',
            'error' => 'Échec',
            'offline' => 'Connexion perdue',
            'retry_in' => 'nouvel essai dans %seconds% s',
            'last' => 'dernière réponse %time%',
            'updated' => 'Dernier rafraîchissement à %time%',
            'pause' => 'Mettre le direct en pause',
            'resume' => 'Reprendre le direct',
            'retry' => 'Réessayer maintenant',
        ],
    ];

    private const array PULSE_TEXT = [
        'en' => ['now' => 'now', 'failed' => 'failed', 'planned' => 'planned'],
        'fr' => ['now' => 'maintenant', 'failed' => 'en échec', 'planned' => 'prévus'],
    ];

    public function __construct(
        private readonly AssetPackages $packages,
        private readonly UrlGeneratorInterface $urls,
        private readonly ?FormGuard $guard = null,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('sy_compact', Format::compact(...)),
            new TwigFilter('sy_number', Format::number(...)),
            new TwigFilter('sy_percent', Format::percent(...)),
            new TwigFilter('sy_signed', Format::signed(...)),
            new TwigFilter('sy_change', Format::change(...)),
            new TwigFilter('sy_truncate', Format::truncate(...)),
            new TwigFilter('sy_tone', self::tone(...)),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('sy_asset', $this->asset(...)),
            new TwigFunction('sy_icon', $this->icon(...), ['is_safe' => ['html']]),
            new TwigFunction('sy_token', fn (string $action, string $subject = ''): string => $this->guard?->token($action, $subject) ?? ''),
            new TwigFunction('sy_sparkline', Format::sparkline(...)),
            new TwigFunction('sy_json', Format::json(...), ['is_safe' => ['html']]),
            new TwigFunction('sy_ago', static fn (int $milliseconds): array => Format::ago($milliseconds)),
            new TwigFunction('sy_live', $this->live(...), ['is_safe' => ['html'], 'needs_environment' => true, 'needs_context' => true]),
            new TwigFunction('sy_pulse', $this->pulse(...), ['is_safe' => ['html'], 'needs_environment' => true, 'needs_context' => true]),
            new TwigFunction('sy_section', $this->section(...), ['is_safe' => ['html'], 'needs_environment' => true]),
            new TwigFunction('sy_tone', self::tone(...)),
            new TwigFunction('sy_email_color', EmailPalette::color(...)),
        ];
    }

    /**
     * The live indicator of a page header (catalogue "Live"): mode "standard" refreshes every 5 s, "follow"
     * every second for a page that follows something running. Options: url (what to fetch, the page by
     * default), key (where the pause is kept, the path by default), paused (start paused), now (load at
     * once: a page that only fills itself in the browser), every (seconds) and text (labels to replace).
     *
     * @param array<string, mixed> $context
     * @param array<string, mixed> $options
     */
    public function live(Environment $twig, array $context, string $mode = 'standard', array $options = []): string
    {
        if (!isset(self::LIVE_EVERY[$mode])) {
            throw new \InvalidArgumentException(\sprintf('Unknown live mode "%s". Known modes: %s.', $mode, implode(', ', array_keys(self::LIVE_EVERY))));
        }

        $language = self::language($context);
        $every = $options['every'] ?? null;
        $text = $options['text'] ?? [];
        $url = $options['url'] ?? null;
        $key = $options['key'] ?? null;

        return $twig->render('@SwitchyardUi/_live.html.twig', [
            'mode' => $mode,
            'every' => is_numeric($every) ? max(1, (int) $every) : self::LIVE_EVERY[$mode],
            'text' => array_replace(self::LIVE_TEXT[$language], \is_array($text) ? $text : []),
            'url' => \is_string($url) ? $url : null,
            'key' => \is_string($key) ? $key : null,
            'paused' => (bool) ($options['paused'] ?? false),
            'now' => (bool) ($options['now'] ?? false),
            // The zone the page's dates are drawn in, which the application may set per user.
            'zone' => $twig->getExtension(CoreExtension::class)->getTimezone()->getName(),
        ]);
    }

    /**
     * A product's day hour by hour (catalogue "Pulse"): one bar per hour from midnight, the failures stacked in the
     * bad tone, a mark on the current hour and, after it, what is planned in a lighter bar. Options: label (what the
     * drawing shows, for screen readers), height (pixels, 120 by default) and text (now, failed, planned).
     *
     * @param array<string, mixed> $context
     * @param array<string, mixed> $options
     */
    public function pulse(Environment $twig, array $context, DayPulse $pulse, array $options = []): string
    {
        $text = $options['text'] ?? [];
        $height = $options['height'] ?? null;
        $label = $options['label'] ?? null;

        return $twig->render('@SwitchyardUi/_pulse.html.twig', [
            'pulse' => $pulse,
            'text' => array_replace(self::PULSE_TEXT[self::language($context)], \is_array($text) ? $text : []),
            'height' => is_numeric($height) ? max(40, (int) $height) : 120,
            'label' => \is_string($label) ? $label : null,
        ]);
    }

    /**
     * @param array<string, mixed> $context
     */
    private static function language(array $context): string
    {
        $app = $context['app'] ?? null;
        $request = \is_object($app) && method_exists($app, 'getRequest') ? $app->getRequest() : null;

        return $request instanceof Request && str_starts_with($request->getLocale(), 'fr') ? 'fr' : 'en';
    }

    /**
     * Another product's section on an object page (switchyard-contracts' ObjectSection, or anything of the same
     * shape): its cards with their figures and series, then its table and its link, drawn with the suite's
     * components.
     */
    public function section(Environment $twig, mixed $section): string
    {
        return null === $section ? '' : $twig->render('@SwitchyardUi/_section.html.twig', ['section' => $section]);
    }

    /**
     * The tone class of a value another product handed over: a backed enum (switchyard-contracts' Tone) or its
     * string value; "neutral" when there is none.
     */
    public static function tone(mixed $tone): string
    {
        if ($tone instanceof \BackedEnum) {
            $tone = $tone->value;
        }

        return \is_string($tone) && 1 === preg_match('/^[a-z]+$/', $tone) ? $tone : 'neutral';
    }

    public function asset(string $package, string $file): string
    {
        if (!$this->packages->has($package)) {
            throw new \InvalidArgumentException(\sprintf('No asset package "%s" is registered with switchyard_ui.asset_packages.', $package));
        }

        return $this->urls->generate(AssetRoutes::NAME, ['package' => $package, 'file' => $file, 'v' => $this->packages->version($package, $file)]);
    }

    public function icon(string $name, string $size = ''): string
    {
        if (!\in_array($name, self::ICONS, true)) {
            throw new \InvalidArgumentException(\sprintf('Unknown icon "%s". Known icons: %s.', $name, implode(', ', self::ICONS)));
        }

        $class = 'sy-icon'.('' === $size ? '' : ' '.htmlspecialchars($size, \ENT_QUOTES));

        return '<svg class="'.$class.'" aria-hidden="true"><use href="'.htmlspecialchars($this->asset('ui', 'icons.svg'), \ENT_QUOTES).'#'.$name.'"></use></svg>';
    }
}
