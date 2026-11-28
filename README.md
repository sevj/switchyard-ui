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
| Asset route | `switchyard_ui_asset`, at `{prefix}/assets/{package}/{file}`, versioned by content hash: import the route type `switchyard_ui` under the product's prefix, or call `Switchyard\Ui\Asset\AssetRoutes::add($routes, $prefix)` from a route loader |
| Twig filters | `sy_number`, `sy_percent`, `sy_compact`, `sy_signed`, `sy_change`, `sy_truncate` |
| Twig functions | `sy_asset(package, file)`, `sy_icon(name, size)`, `sy_token(action, subject)`, `sy_sparkline`, `sy_json`, `sy_ago` |
| PHP formatting | `Switchyard\Ui\Twig\Format`: the filters' number, percent and duration formatting, for text a product builds in PHP (a summary card) |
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
AssetRoutes::add($routes, '/switchyard/tollbooth');
```

Or, in a product's routes file:

```yaml
acme_assets:
    resource: .
    type: switchyard_ui
    prefix: /switchyard/acme
```

Several products may each add the route. It has one name, so the last one imported is the one that
serves every package and that `sy_asset()` links to: the host's access rules leave each product's
`…/assets` path public, since the login page loads them before anyone signs in.

```twig
{% include '@SwitchyardUi/_head.html.twig' %}
<link rel="stylesheet" href="{{ sy_asset('tollbooth', 'dashboard.css') }}">
```

## Configuration

```yaml
switchyard_ui:
    locale: ~            # en or fr for everyone; null follows the browser among en and fr
    route_prefixes: []   # route name prefixes of the back office pages that get that language; products add theirs
    asset_packages: {}   # package name: public directory served by the asset route; products add theirs
```

## Script behaviours

`switchyard.js` owns these attributes: a product does not give them another meaning, and names its own
behaviours with its own prefix. Clicks are delegated, so HTML a page inserts later works too.

| Attribute | Behaviour |
| --- | --- |
| `data-search`, `data-search-text` | the page filter field (`/`) and the rows it filters by their text |
| `data-tabs`, `data-tabs-hash`, `data-keep-hash` | tabs of `[role=tab]` buttons with `aria-controls`; the hash keeps the tab in the URL, and links keep it |
| `data-copy`, `data-copy-label`, `data-done` | copy a text, and say so for a moment |
| `data-confirm`, `data-confirm-text`, `data-confirm-what`, `data-confirm-action`, `data-confirm-cancel`, `data-confirm-ack` | ask before a form is sent, in the suite's confirmation dialog (`.sy-dialog`, never the browser's): the question, what happens, the object, the confirming button's label (the submit button's by default), the other button's label, and a box to tick first for the strong level; a `.dng` submit button makes the confirming button red |
| `data-ack`, `data-ack-target` | a checkbox that enables a dangerous button |
| `data-autosubmit` | send the form when the field changes |
| `data-menu` | a `<details>` menu that closes when the user clicks elsewhere |
| `data-theme-choice` | the auto, light and dark buttons; the choice is kept in `localStorage` under `switchyard.theme` |
| `data-palette-choice` | the palette buttons (`amber`, `cobalt`, `raspberry`, `teal`, `iris`, `slate`, in a `.sy-swatches` group); the choice is kept under `switchyard.palette` |
| `data-contrast-choice` | the contrast buttons (`low`, `normal`, `high`); the choice is kept under `switchyard.contrast` |

## Palettes

Each user picks a palette on top of the theme: `amber` (the default), `cobalt`, `raspberry`, `teal`,
`iris` or `slate`. It sets `data-palette` on `<html>`, before the first paint, and changes the accent
tokens (`--sy-accent`, `--sy-accent-soft`, `--sy-accent-hover`, `--sy-on-accent`, `--sy-tint-accent` and
the share fills), in light and dark.

Contrast is set apart, with `data-contrast` (`low`, `high`; normal when absent) and
`[data-contrast-choice]` buttons (`low`, `normal`, `high`), kept under `switchyard.contrast`: it softens
or strengthens text, lines and surfaces, never the accent, so any palette goes with any contrast. The
1.2 palette `contrast` still works and is read as amber with high contrast.

Status colours never follow the palette. A product draws a status with the tone classes or with
`--sy-ok`, `--sy-warn`, `--sy-bad`, `--sy-violet` and `--sy-amber` (with `--sy-tint-amber`), the amber of
"running" and of what nears a limit, which stays amber in every palette; `--sy-accent` is for what marks
the product: links, focus, the primary button, the selected tab, charts.
| `data-suite-search`, `data-suite-search-text` | the suite search dialog (Ctrl K) |

## Versioning

Semantic Versioning, from 1.0. The public API is the `sy-*` classes and `--sy-*` tokens of
`switchyard.css` with the markup the catalogue shows for them, `@layer switchyard`, the Twig filters and
functions above with the icon names of `sy_icon`, `@SwitchyardUi/_head.html.twig`, the script attributes
above, the route name `switchyard_ui_asset` and route type `switchyard_ui`, `AssetRoutes`, `FormGuard`,
`Format`, `LocalePreferenceInterface` with its tag `switchyard_ui.locale_preference`, and the
configuration. What is marked `@internal` is not.

- A new class, token, icon, filter or attribute comes in a minor version. Removing or renaming one is a
  major version; a class whose look changes keeps its meaning.
- Products append their rules to `@layer switchyard`. The specificity of a `sy-*` selector may change in
  a minor version, so a product does not override one by repeating its exact selector.

## Development

```
composer install
composer qa             # php-cs-fixer, PHPStan level max, PHPUnit
```
