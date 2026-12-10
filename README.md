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
| Script | `public/switchyard.js`: page filter (`/`), tabs, copy, confirmations, theme choice, suite search dialog (Ctrl K), live refresh |
| Fonts | Inter and JetBrains Mono, shipped with their OFL licences |
| Icons | `public/icons.svg`, drawn with `sy_icon(name, size)` |
| Head | `@SwitchyardUi/_head.html.twig`: theme bootstrap, stylesheet and script |
| Asset route | `switchyard_ui_asset`, at `{prefix}/assets/{package}/{file}`, versioned by content hash: import the route type `switchyard_ui` under the product's prefix, or call `Switchyard\Ui\Asset\AssetRoutes::add($routes, $prefix)` from a route loader |
| Twig filters | `sy_number`, `sy_percent`, `sy_compact`, `sy_signed`, `sy_change`, `sy_truncate`, `sy_tone` |
| Twig functions | `sy_asset(package, file)`, `sy_icon(name, size)`, `sy_token(action, subject)`, `sy_sparkline`, `sy_json`, `sy_ago`, `sy_live(mode, options)`, `sy_pulse(pulse, options)`, `sy_section(section)`, `sy_tone(tone)`, `sy_email_color(name)` |
| Emails | `@SwitchyardUi/email/layout.html.twig` and its blocks, the macros of `@SwitchyardUi/email/components.html.twig` |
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
| `.sy-tr[data-href]` | a row that opens its item on a click (Ctrl, ⌘ or middle click: a new tab), unless a link, button or field inside it was clicked |
| `data-show-for`, `data-show-value` | a block shown only while a select (its id) or a radio group (its name) holds one of the values (`a|b`); its fields are disabled while hidden |
| `data-nav-toggle` | the menu button of a phone: opens and closes the sidebar its `aria-controls` names (hidden above 720 px); without the script the sidebar stays shown |
| `data-refresh`, `data-refresh-region` | the live indicator drawn by `sy_live()` and the parts of the page it refreshes (see *Live pages*) |
| `data-refresh-keep` | on a `<details>` inside a refreshed region: its key, so the group the user unfolded or folded stays so after a refresh |

## Building blocks

What the products kept writing inline or in their own stylesheet (UI audit of 2026-11-29), drawn in the
catalog. Use them instead of a `style="…"`.

| Class | For | Markup |
| --- | --- | --- |
| `.sy-split` (`.even`) | a main column and a narrower side one (halves with `.even`), stacked under 1100 px | `<div class="sy-split"><div>…panels…</div><div>…</div></div>` |
| `.sy-pad` | a block inside a panel at the panel's padding | `<dl class="sy-kv sy-pad">` |
| `.sy-ph .sub`, `.sy-ph .more` | a quiet line next to a panel title, a link to the rest | `<div class="sy-ph"><h2>Runs</h2><span class="sub">24 h</span><a class="more" href="…">all →</a></div>` |
| `--kv-label` | the label width of a `.sy-kv` (130 px) | `<dl class="sy-kv" style="--kv-label: 180px">` |
| `.sy-text-ok`, `-warn`, `-bad`, `-muted` | text in a tone | `<span class="sy-text-bad">3 failed</span>` |
| `.sy-tr > .wrap`, `.sy-tr .clamp`, `.sy-tr > .span` | a cell that wraps, a text kept to 2 lines (give the whole text a `title`), a cell across the table | `<span role="cell" class="wrap">`, `<span class="clamp" title="…">…</span>`, `<div class="sy-tr"><span class="span">Nothing yet.</span></div>` |
| `.sy-inline-form` | a form that is only a button | `<form class="sy-inline-form" method="post">` |
| `.sy-tabs a[aria-current]`, `.sy-tabs .n` | tabs that are links, with a count (`.n.bad` for failures) | `<nav class="sy-tabs"><a href="…" aria-current="page">Alerts <span class="n">3</span></a></nav>` |
| `.sy-product`, `.sy-product-mark` | a product's mark and name (drawn by switchyard-kit's `sy_product()`); `--mark` sets the size | — |
| `.sy-bars`, `.sy-bars-axis` | bars of a series: `--max` on the container, `--v` and a tone class per bar; `.stack` bars hold `<i>` parts of `--p` % | `<div class="sy-bars" style="--max: 40"><span class="ok" style="--v: 12" title="12 at 14:00"></span>…</div>` |
| `.sy-bars > i.th` | a threshold across the bars, dashed, its `--v` on the bars' scale, in a tone or the edge colour | `<i class="th warning" style="--v: 50"></i>` as the last child of `.sy-bars` |
| `.sy-chart .l` (`.thin`), `.sy-chart .th` | a series drawn as a line (a tone class or the accent; `.thin` for a quieter one) and a dashed threshold, both keeping their width when the SVG stretches | `<polyline class="l" points="…"/>`, `<line class="th warning" x1="0" x2="600" y1="40" y2="40"/>` |
| `.sy-chart .plot`, `.y` | the value axis in HTML beside the drawing, so its text never stretches: `.y` (highest value first), the SVG, then a `.sy-bars-axis` | `<div class="plot"><div class="y"><span>4 s</span><span>2 s</span><span>0</span></div><svg>…</svg><div class="sy-bars-axis">…</div></div>` |
| `.sy-gantt`, `.sy-lane` (`.sm`) | a time line: lanes with their label, each holding `<i>` spans placed in percent of the whole (`--at` start, `--len` length) in a tone or the accent; a `.sy-lane` alone shows one span in a cell | `<div class="sy-gantt"><span>SQL</span><span class="sy-lane"><i class="warning" style="--at: 12; --len: 3"></i></span></div>` |
| `.sy-day`, `.sy-verdict` (`.bad`, `.warning`, on the verdict or on its `h1` inside a refreshed region) | a product's home page, "the product's day": the verdict (a short sentence in `h1`, a context line in `p`, the live indicator beside), then the pulse panel, then a `.sy-split.even` of what needs someone and what goes on | `<div class="sy-day"><header class="sy-verdict bad"><div><h1>Two failures.</h1><p>1 240 runs today.</p></div>{{ sy_live() }}</header>…</div>` |
| `sy_pulse(pulse, options)`, `.sy-pulse` | the day hour by hour from a `Switchyard\Ui\Chart\DayPulse`: failures stacked in the bad tone, the current hour marked (`.sy-bars > .now`, `i.now` with `--at`), the planned hours after it (`.later`); options `label`, `height`, `text` | `<section class="sy-panel"><div class="sy-ph"><h2>Today</h2></div>{{ sy_pulse(pulse, {label: 'Runs per hour'}) }}</section>` |
| `.sy-feed.big`, `a.sy-feed-row`, `.sy-feed-more` | rows a reader opens, each a whole link (a dot, the name in `<b>` with `.what`, the time), and the link to the full list | `<div class="sy-feed big"><a class="sy-feed-row" href="…"><span class="sy-dot bad"></span><span><b>Order export</b><span class="what">503</span></span><time>10:42</time></a></div><a class="sy-feed-more" href="…">all →</a>` |
| `.sy-strip` | the last outcomes, oldest first | `<span class="sy-strip"><i class="ok"></i><i class="bad"></i></span>` |
| `.sy-trail` | what happened, in order | `<ol class="sy-trail"><li><span class="sy-dot ok"></span><div><b>Sent</b><small>200 in 84 ms</small></div><time>14:02</time></li></ol>` |
| `.sy-grid` | cards (panels) in as many columns as fit, their foot at the bottom | `<div class="sy-grid"><section class="sy-panel">…</section>…</div>` |
| `.sy-stats.flush` (`--n`) | figures inside a panel, one column per figure | `<div class="sy-stats flush" style="--n: 3">` |
| `.sy-feed-row.untimed` | a feed row without its time | — |
| `.sy-clamp` | a text kept to 2 lines anywhere | `<span class="sy-clamp" title="…">…</span>` |
| `.sy-method` (`.get` … `.delete`, `.solid`) | an HTTP method | `<span class="sy-method get">GET</span>` |
| `.sy-tr.link[data-href]` | a row that opens its item; keep a real link in its first cell for the keyboard | `<div class="sy-tr link" role="row" data-href="/jobs/42">` |
| `.sy-choices`, `input.sy-radio`, `input.sy-checkbox` | a choice among a few as labelled boxes; square inputs anywhere | `<div class="sy-choices"><label><input type="radio" name="o" checked> skip</label>…</div>` |

## Live pages

A page that refreshes itself shows `{{ sy_live() }}` as the first item of its header's `.sy-actions`, before
the other buttons, the primary one last. There are two modes, the same in every product:

| Mode | Every | For |
| --- | --- | --- |
| `standard` (default) | 5 s, with a bar that fills up to the next refresh | lists and dashboards |
| `follow` | 1 s, with a pulsing dot | a page that follows something running (active runs, a run in progress) |

The indicator shows loading, live, paused, failed (retried after 5, 10, 20 then 30 s) and lost connection,
with the time of the last refresh; its button pauses, resumes or retries now. Nothing is fetched while the
tab is hidden or while the previous refresh runs. The labels are in English or French, by the page's locale.

```twig
{{ sy_live() }}                                   {# standard: replaces each [data-refresh-region] from the page itself #}
{{ sy_live('follow', {now: true, key: 'runs'}) }} {# loads at once, the pause kept under "runs" #}
```

Options: `url` (what to fetch, the page by default), `key` (where the pause is kept for the tab, the path by
default), `paused` (start paused), `now` (load at once, for a page that only fills itself in the browser),
`every` (seconds, for an exception) and `text` (labels to replace). Without JavaScript the indicator is
hidden and the page static.

By default each refresh fetches the page and replaces every `[data-refresh-region]` by the same region of
the answer, matched by its value or its position. A page that renders its own data listens instead:

```js
document.addEventListener('sy:refresh', (event) => event.detail.wait(loadAndRender()));
```

The indicator follows the promise: resolved is live, rejected is failed, a network error is a lost
connection. `sy:refreshed` follows each successful refresh; dispatch `sy:refresh-now` on the document to
refresh at once, after an action.

A refresh replaces the regions, and with them which groups are unfolded. Give each `<details>` a stable key
and the user's choice survives: `<details data-refresh-keep="fluxx:run:412">`. A group the server renders
open stays open until the user folds it.

## Object sections

A product shows its part of another product's object page as data, never as HTML: switchyard-contracts'
`ObjectSection` (Signalbox's partner calls on a Fluxx run). The object's page draws it with the suite's
components:

```twig
{% for section in sections %}{{ sy_section(section) }}{% endfor %}
```

The cards go side by side (`.sy-grid` of `.sy-panel`), each with its figures (`.sy-stats.flush`) and its
series (`.sy-bars`, the highlighted part of each point stacked in the warning tone, `.sy-bars-axis` under it);
then the table (`.sy-table`, the first column the widest, numeric columns right-aligned, a row's tone as its
tint, a cell's tone as its text colour) and the section's link in the foot. Anything of the same shape works,
arrays included, so this package does not depend on the contracts.

`sy_tone(tone)` turns a tone another product handed over (a backed enum such as the contracts' `Tone`, or its
string value) into its class name: `neutral`, `ok`, `running`, `warning`, `bad`; `neutral` when there is none.

## Emails

A product's emails look like the suite: dark, the amber accent, the tones of the screens. Mail clients ignore
stylesheets and custom properties, so the templates write the dark theme's values inline (a test keeps them equal
to the tokens), draw with tables, and fall back to the system fonts when Inter and JetBrains Mono are missing.
There is no light version: `color-scheme: dark` keeps the clients that support it from inverting the colours.

```twig
{% extends '@SwitchyardUi/email/layout.html.twig' %}
{% import '@SwitchyardUi/email/components.html.twig' as mail %}
{% block title %}{{ message.subject }}{% endblock %}
{% block preheader %}{{ message.summary }}{% endblock %}
{% block product %}Flagman{% endblock %}
{% block tone %}{{ message.tone }}{% endblock %}
{% block body %}
{{ mail.heading(message.title, 'critical · alert opened', message.tone) }}
{{ mail.text(message.summary) }}
{{ mail.facts(message.facts) }}
{{ mail.buttons([{label: 'Acknowledge', url: ackUrl, primary: true}, {label: 'Open the alert', url: url}]) }}
{% for section in sections %}{{ mail.section(section) }}{% endfor %}
{% endblock %}
{% block footer %}{{ message.footer }}{% endblock %}
```

- Layout blocks: `lang` (`en`), `title`, `preheader` (the hidden line clients show after the subject),
  `product` (its name with the accent mark, above the message), `tone` (the colour of the message's left edge:
  `ok`, `warning`, `bad`, `info`, `neutral`… or a backed enum, as `sy_tone` takes), `body`, `footer`.
- `mail.heading(title, eyebrow, tone, subtitle)`: the eyebrow line in the tone, the title, a line under it.
- `mail.text(content, muted)`: a paragraph.
- `mail.facts(facts)`: a key–value list, from a mapping `{label: value}` or a list of `{label, value, tone}`.
- `mail.buttons(buttons)`: a row of `{label, url, primary}`; a button without a URL is left out.
- `mail.section(section)`: a summary section in switchyard-contracts' shape, objects or arrays: title, tone,
  count, figures (`facts`), cards with their figures, a table (row tones as tints, cell tones as text colours,
  cells with a URL as links) and a link. Series are not drawn.
- `mail.divider()`: a line between two parts of the body.
- `sy_email_color(name)` gives one of the values to a product that draws something more: `bg`, `panel`,
  `raise`, `line`, `line-strong`, `text`, `text-strong`, `muted`, `faint`, `accent`, `on-accent`, `btn-text`,
  the tones, and their tints (`tint-bad`…).

Texts passed to the macros are escaped. A product writes the text version of its emails itself.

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
`Format`, `Chart\DayPulse`, `LocalePreferenceInterface` with its tag `switchyard_ui.locale_preference`, and the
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

### Component gallery

`docs/components.html` shows every class, token, icon and script behaviour of this package, drawn with the
package's own `public/` files, each block with its markup as a template writes it, ready to copy. Serve the
repository root (a browser does not load the icon sprite from `file://`), with Node and no dependency:

```
node docs/serve.mjs     # http://localhost:9485/docs/components.html
```

A test fails when a `sy-*` class of the stylesheet or an icon is missing from the gallery: add the new
building block there with the change that brings it.
