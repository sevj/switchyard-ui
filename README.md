# switchyard-ui

The shared look of the [Switchyard](https://github.com/sevj/switchyard) back offices (Fluxx, Tollbooth and
the products to come): tokens and themes, the stylesheet with every building block, the fonts, the icons,
the script, the asset route and the Twig helpers. It draws pages; it knows nothing about products, users or
the suite. The suite itself (shell, navigation, search, health, users) is
[switchyard-kit](https://github.com/sevj/switchyard-kit).

Products require it; an application never needs to configure it.

Requires PHP 8.4 and Symfony 7.4 or 8.x. MIT licence.

## What it provides

| Piece | Name |
| --- | --- |
| Stylesheet | `public/switchyard.css`: tokens (`--sy-*`), dark, light and automatic themes, every class prefixed `sy-`, inside `@layer switchyard`; a product appends its own rules to the same layer, so selector specificity decides as in one stylesheet |
| Script | `public/switchyard.js`: page filter (`/`), tabs, copy, confirmations, theme choice, suite search dialog (Ctrl K) |
| Fonts | Inter and JetBrains Mono, shipped with their OFL licences |
| Icons | `public/icons.svg`, drawn with `sy_icon(name, size)` |
| Head | `@SwitchyardUi/_head.html.twig`: theme bootstrap, stylesheet and script |
| Asset route | `Switchyard\Ui\Asset\AssetRoutes::add($routes, $prefix)` adds `{prefix}/assets/{package}/{file}`, versioned by content hash |
| Twig filters | `sy_number`, `sy_percent`, `sy_compact`, `sy_signed`, `sy_change`, `sy_truncate` |
| Twig functions | `sy_asset(package, file)`, `sy_icon(name, size)`, `sy_token(action, subject)`, `sy_sparkline`, `sy_json`, `sy_ago` |
| Signed forms | `Switchyard\Ui\Form\FormGuard`: HMAC of action and subject with `kernel.secret`, plus `Sec-Fetch-Site` and `Origin` checks |
| Language | back office pages get `en` or `fr`: a `Switchyard\Ui\Locale\LocalePreferenceInterface` service (the user's choice) first, then the configured one, then the browser's |

The components are drawn and validated in the catalogue first:
[docs/design/ui-catalog.html](https://github.com/sevj/switchyard/blob/main/docs/design/ui-catalog.html).

## For a product

```php
// The product's extension, prepend():
$builder->prependExtensionConfig('switchyard_ui', [
    'route_prefixes' => ['tollbooth_dashboard'],
    'asset_packages' => ['tollbooth' => __DIR__.'/Resources/public'],
]);

// The product's route loader:
AssetRoutes::add($routes, '/_tollbooth');
```

```twig
{% include '@SwitchyardUi/_head.html.twig' %}
<link rel="stylesheet" href="{{ sy_asset('tollbooth', 'dashboard.css') }}">
```

## Configuration

```yaml
switchyard_ui:
    locale: ~            # en or fr for everyone; null follows the browser among en and fr
```

## Development

```
composer install
composer qa             # php-cs-fixer, PHPStan level max, PHPUnit
```
