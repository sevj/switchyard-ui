<?php

declare(strict_types=1);

namespace Switchyard\Ui\Twig;

use Switchyard\Ui\Asset\AssetPackages;
use Switchyard\Ui\Asset\AssetRoutes;
use Switchyard\Ui\Form\FormGuard;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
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
        'lock', 'logout', 'chevron', 'external', 'code', 'filter',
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
        ];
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
