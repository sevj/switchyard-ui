# Changelog

All notable changes to **switchyard-ui** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html). See *Versioning* in the README for what the API is.

## [Unreleased]

## [1.10.0] - 2026-12-10

### Added
- Emails in the suite's look: `@SwitchyardUi/email/layout.html.twig` (dark theme, amber accent, the message's
  tone on its left edge, the product's name above it) and the macros of `@SwitchyardUi/email/components.html.twig`
  (heading, text, facts, buttons, summary section, divider). Mail clients ignore stylesheets, so they write the
  dark theme's values inline; `sy_email_color(name)` gives those values to a product that draws something more.
  See "Emails" in the README. Flagman's alerts and digests use them.

## [1.9.0] - 2026-12-09

### Added
- The side menu folds and filters. `details.sy-side-group[data-nav-group="<key>"]` is a section that folds under its
  `summary` (with `.label` and `.count`), nested as deep as needed; the browser remembers, by key, whether the user
  left it open, unless it holds the current page (`data-nav-current`), which always opens. `.sy-side-section`
  wraps a section and its line without changing the menu's layout. `input.sy-side-filter[data-nav-filter]` filters
  the entries by their text and the labels of the sections they are in, opens those sections while it is filled and
  folds them back when it is cleared (Escape clears it); `[data-nav-empty]` shows when nothing matches.

### Changed
- `sy_live()` tells the browser the zone the page's dates are drawn in, Twig's, instead of PHP's: the last
  refresh time matches the page's times when the application shows dates in the user's zone (switchyard-kit 1.10).

## [1.8.0] - 2026-12-06

### Added
- A product's home page, "the product's day", has its building blocks: `.sy-day` lays out the page, `.sy-verdict`
  the short sentence with its context line (`.bad`, `.warning` for its tone) and the live indicator beside it.
- `sy_pulse(pulse, options)` draws the day hour by hour from a `Switchyard\Ui\Chart\DayPulse`: one bar per hour from
  midnight, failures stacked in the bad tone, the current hour marked and lighter, and what is planned after it.
  `DayPulse::fromUtcHours()` reads rows a database grouped by hour in UTC; `withPlanned()` adds a schedule.
- `.sy-bars > .later` is a bar still to come, `.sy-bars > i.now` marks the current bar with its label.
- `.sy-feed.big` rows are whole links (`a.sy-feed-row`) with a name, what it is about and the time;
  `.sy-feed-more` links to the full list under them.
- Line charts in `.sy-chart`: a series is a `<polyline class="l">` in a tone class or the accent (`.thin` for a
  quieter one), a threshold a dashed `<line class="th">` in a tone or the edge colour; both keep their width when
  the SVG stretches to the panel.
- `.sy-chart .plot` with `.y` puts the value axis in HTML beside the drawing, so its labels no longer stretch with
  the SVG; the `.sy-bars-axis` under the drawing lines up with it.
- `.sy-bars > i.th` draws a dashed threshold across bars, its `--v` on the bars' own scale.
- `.sy-tr.group` is the header row of a group inside a table, with its own totals in the columns; `.in1` and
  `.in2` on a row's first cell indent it under its group and subgroup.
- `.sy-gantt` and `.sy-lane` draw a time line: lanes with their label, each holding spans placed in percent of the
  whole (`--at`, `--len`) in a tone or the accent, as for the SQL queries of one request; a `.sy-lane.sm` alone shows
  one span in a table cell.

### Changed
- The legend's `i.dash` takes a tone class, like `i.line`; without one it stays in the edge colour.

## [1.7.1] - 2026-12-04

### Fixed
- The scrollbars follow the design, in every theme, palette and contrast: thin, square, without a track, the thumb in
  the accent while it is dragged. They were the browser's own, on the page as in every block that scrolls (tables,
  code, diagrams, the search palette). The products have nothing to change.
- `sy_sparkline()` draws a flat line for values that are all the same integers, such as a row of zeros; it failed
  with a division by zero, only floats were caught.

## [1.7.0] - 2026-12-01

### Added
- `sy_section(section)` draws another product's section on an object page: switchyard-contracts'
  `ObjectSection`, or anything of the same shape. Its cards go side by side with their figures and series
  (the highlighted part of each point stacked in the warning tone), then its table and its link, with the
  existing components only. Fluxx's run page shows Signalbox's partner calls with it.
- `sy_tone(tone)`, as a function and a filter, turns a tone another product handed over (a backed enum or its
  string value) into its class name, `neutral` when there is none.
- `data-refresh-keep` on a `<details>` keeps the user's unfolded or folded group across a live refresh.

## [1.6.1] - 2026-12-01

### Fixed
- The page filter keeps working on a live page: the rows a live refresh puts in place are filtered by what is
  typed, like the ones they replace (the filter used to hold only the rows of the first load).
- The page filter ignores case in the rows' text as it already did in the typed terms.

## [1.6.0] - 2026-12-01

### Added
- `.sy-notice.waiting`: a notice in the waiting tone, for something that waits on purpose and will go on by itself
  (a reception or a step held until a time), next to `ok`, `warning` and `bad`.

## [1.5.0] - 2026-12-01

### Added
- A component gallery for developers, `docs/components.html`: every `sy-*` class, token, icon and script
  behaviour, drawn with the package's own stylesheet and script, with the theme, palette and contrast
  choices, and each block's markup as a template writes it (icons as `sy_icon()`), ready to copy. Serve the
  repository root with `node docs/serve.mjs` and open http://localhost:9485/docs/components.html. A test
  keeps it complete: it fails when a class of the stylesheet or an icon is missing from the gallery.

### Fixed
- The sparkline of a figure tile (`.sy-kpi svg`) is 28 px high and as wide as the tile, as the catalogue
  draws it; it used to stretch to the browser's default 150 px unless the template gave the `<svg>` a
  `width` and a `height`. Templates that give them keep working.
- A disabled danger button (`.sy-btn.dng`, `.sy-btn.dng.solid`, through `disabled` or `aria-disabled="true"`)
  looks disabled, like the others; it kept its red, so the strong confirmation's button seemed ready before
  its box was ticked, in the suite's dialog and on a page with `data-ack-target`.

## [1.4.0] - 2026-11-30

### Added (building blocks, UI audit of 2026-11-29)
- Layout and text: `.sy-split` (main + side, `.even`), `.sy-pad`, `.sy-ph .sub` and `.sy-ph .more`, `.sy-text-ok/-warn/-bad/-muted`.
- Tables: `.sy-tr > .wrap`, `.sy-tr .clamp` (2 lines), `.sy-tr > .span` (across the table), and rows that open
  their item (`.sy-tr.link[data-href]`, followed by switchyard.js).
- `.sy-inline-form`, link tabs with a count (`.sy-tabs a[aria-current]`, `.sy-tabs .n`), the product mark
  (`.sy-product`, `.sy-product-mark`, `--mark`) so that switchyard-kit's `sy_product()` needs no inline style.
- Series and steps: `.sy-bars` (and `.stack`, `.sy-bars-axis`), `.sy-strip`, `.sy-trail`, `.sy-method`.
- Fields that depend on a choice: `data-show-for` + `data-show-value` show a block only for the chosen value(s).
- Cards and figures: `.sy-grid`, `.sy-stats.flush` (`--n`), `.sy-feed-row.untimed`, `.sy-clamp`; a figure's value stays aligned when its label wraps, and a `.sy-panel.sy-col` no longer spaces its own parts.
- Choices: `.sy-choices` (labelled radios and checkboxes), square `input.sy-radio` and `input.sy-checkbox`.

### Changed
- Readable light theme (UI audit of 2026-11-29): `--sy-faint` and `--sy-muted` pass WCAG AA on every
  background, links and accent text use the darker `--sy-link` (the palette's soft accent in light),
  fields have a visible edge (`--sy-field-bg`, `--sy-field-line`), the current sidebar item stands out,
  and the soft contrast mode keeps labels at AA. In dark, a failing row is tinted enough to be seen.
- One tone vocabulary: `critical` is `bad` (badges, rows, check rows), `.sy-tr.warning` is `.sy-tr.warn`,
  every dot follows its tone (`--sy-warn` for warning, dim when it has none), info and off badges are
  written in `--sy-muted`, and `.sy-notice.ok` exists.
- What the catalog asked and the stylesheet had lost: figures in tabular numbers, buttons that never wrap,
  form actions that do, notices aligned on their first line, a 130 px key/value label (`--kv-label` to
  change it), segments that wrap, disabled and `aria-disabled` buttons that stay readable, disabled and
  read-only fields.
- Flat style: dialogs, tooltips and menus lose their drop shadow.
- On a phone, a health check row puts its detail under its name.
- On a phone (720 px and less), the sidebar becomes a menu that `[data-nav-toggle]` opens (`menu` icon), the
  top bar keeps one row (suite search as an icon, avatar without the name, `.sy-launch-label`,
  `.sy-bar-name` and the brand's `span` hidden) and the environment pill (`.sy-env`) leaves the page header.
  The page sets `data-js` on `<html>` first, so a page without the script keeps its sidebar.
- The live indicator tells the time of the last refresh in the server's zone, like the rest of the page
  (`data-refresh-zone`), instead of the browser's.

### Added
- `sy_live(mode, options)`: one live indicator for every product, first in the page header's actions.
  Modes `standard` (5 s, a bar that fills up to the next refresh) and `follow` (1 s, a pulsing dot); states
  loading, live, paused, failed (retried after 5, 10, 20 then 30 s) and lost connection, with the time of the
  last refresh; a button that pauses, resumes or retries. Labels in English and French.
- `switchyard.js` runs it: no refresh while the tab is hidden or the previous one runs, the pause kept for the
  tab, `[data-refresh-region]` replaced from the page by default, or the page's own loading through the
  `sy:refresh` event (`event.detail.wait(promise)`); `sy:refreshed` and `sy:refresh-now` around it.

## [1.3.0] - 2026-11-28

### Added
- Three more palettes: `teal`, `iris` and `slate`.
- Contrast on its own: `data-contrast` (`low` or `high`, normal when absent) with `[data-contrast-choice]`
  buttons, kept in the browser (`switchyard.contrast`). It changes text, lines and surfaces, never the
  accent, so it goes with any palette and theme.

### Changed
- The palette `contrast` of 1.2 becomes amber with high contrast: a browser that kept it switches over
  on its next page, and `data-palette=contrast` still renders as before.

## [1.2.0] - 2026-11-28

### Added
- Palettes: `data-palette` on `<html>` (`cobalt`, `raspberry`, `contrast`; amber when absent) changes the
  accent in light and dark, and `contrast` also strengthens text and lines. `[data-palette-choice]`
  buttons in a `.sy-swatches` group switch it and keep the choice in the browser (`switchyard.palette`),
  applied before the first paint like the theme.
- `--sy-amber` and `--sy-tint-amber`: the amber of statuses ("running", what nears a limit), which stays
  the same in every palette.

### Changed
- The "running" tone, `.sy-count.running` and `.sy-dot.warning` use `--sy-amber` instead of the accent, so
  a palette never changes what a status looks like.

## [1.1.0] - 2026-11-28

### Changed
- `data-confirm` opens the suite's confirmation dialog (catalogue "Confirmations") instead of the browser's
  `confirm()`: the question, and with the new optional attributes `data-confirm-text`, `data-confirm-what`,
  `data-confirm-action`, `data-confirm-cancel` and `data-confirm-ack` the explanation, the object, the button
  labels and the strong level. Existing forms keep working unchanged and get the dialog.

## [1.0.0] - 2026-11-28

### Added
- The route type `switchyard_ui`: a product imports the asset route under its prefix
  (`resource: .`, `type: switchyard_ui`) instead of declaring `AssetController` and its requirements itself.
- The README lists the script attributes the UI owns and states what the public API is.

### Changed
- Tabs, copy buttons and `data-keep-hash` links listen through the document, so they work in HTML a page
  inserts after loading (a live refresh), like `data-confirm` and `data-autosubmit` already did.
- `UiExtension` and `AssetPackages` are `@internal`: templates use the `sy_*` filters and functions, and
  packages come from `switchyard_ui.asset_packages`.

### Removed
- The theme bootstrap no longer reads the old `tollbooth.theme` storage key, only `switchyard.theme`.

### Upgrade notes
- A product declaring the asset route with `Switchyard\Ui\Asset\AssetController` imports
  `type: switchyard_ui` instead (or keeps calling `AssetRoutes::add`). The controller is `@internal`.

## [0.1.8] - 2026-11-28

### Added
- `.sy-stat .v`: the figure of a stat band (mono, 22px), with a `<small>` for its unit or total, as in the
  catalogue's "stat band" and as Tollbooth drew it. Products can drop their own copy of the rule.

## [0.1.7] - 2026-11-28

### Added
- `.sy-stat .v.ok`, `.v.warning` and `.v.bad`: a figure in its tone's colour, such as a non-zero error count.
- Links inside `.sy-feed-row` keep the row's text colour and are underlined on hover.

## [0.1.6] - 2026-11-28

### Added
- The suite search dialog shows each product's mark before its group headings and on its filter chip,
  taken from `marks` in the JSON answer (`{"fluxx": "<svg…>"}`). Only a plain drawing is kept: an `<svg>` of
  shapes without scripts, event handlers or links, or an `<img>` of a web image.

## [0.1.5] - 2026-11-28

### Added
- Suite search dialog (Ctrl K): an element with `data-suite-search="<url>"` (a link, a button or the suite
  bar's search form) opens a dialog that asks `<url>?q=…&format=json` as the user types (debounced, the
  previous request aborted) and lists the results grouped by product and type, with a chip per product to
  narrow them. ↑ ↓ move, Enter opens the selected result (Ctrl Enter in a new tab), Shift Enter or Enter
  without results opens the full search page, Escape or a click outside closes. The footer names the
  products that ran late or failed. `data-suite-search-text` holds the dialog's translated text as JSON
  (`label`, `placeholder`, `all`, `short`, `none`, `error`, `late`, `failed`, `summary`, `summary_one` for a
  single result in languages that make the difference, `hint`), with
  English defaults. Results are built as text, and only http(s) links are kept. Without the script the
  element still leads to the full search page.
- `.sy-palette`: the dialog's look, on a native `<dialog>` with the theme's scrim.

## [0.1.4] - 2026-11-28

### Added
- `Switchyard\Ui\Locale\LocalePreferenceInterface`: a service implementing it (tagged
  `switchyard_ui.locale_preference` automatically) gives the request's language, such as the logged-in
  user's; it wins over `switchyard_ui.locale` and the browser's language. switchyard-kit uses it for the
  language each user chooses.
- `data-autosubmit` on a field submits its form when the value changes, for filter selects.
- A `<select>` or a date `<input>` inside a `.sy-flt` filter chip is styled like the chip's value.
- `.sy-tr.warn`: a table row tinted for a warning, next to `.sy-tr.bad`.

### Changed
- `form[data-confirm]`, `[data-ack]` and `[data-autosubmit]` are handled by delegation: forms a page inserts
  later (a tab loaded over HTTP) get their confirmation too.

### Fixed
- Rows dimmed by the page filter (`/`) stayed fully visible: `.sy-tr.dim` and any other dimmed
  `[data-search-text]` element are now faded.

## [0.1.3] - 2026-11-28

### Fixed
- Segmented controls drawn with `<button aria-pressed>`, as in the catalogue, showed the browser's button
  background and border: `.sy-seg` now resets them, and a pressed or selected segment looks like `.sel`.

## [0.1.2] - 2026-11-28

### Fixed
- The suite bar's product launcher and user menu opened only as wide as their button (about 90 px): the
  menu now takes its 260 px, and the product marks in it no longer shrink to nothing.

## [0.1.1] - 2026-11-28

### Fixed
- Assets kept no cache behind a firewall that uses the session: Symfony turned their headers into
  `private, max-age=0`, so every page revalidated the stylesheet and the fonts, and the text moved when
  the fonts swapped in. The asset route now keeps its own cache headers.
- The fonts are loaded by version (`?v=` of their content), cached for a year like the stylesheet, and
  preloaded by the head, so pages paint in the right font from the start.

## [0.1.0] - 2026-11-28

### Added
- The stylesheet, tokens and themes taken from Tollbooth's dashboard, every class prefixed `sy-`, plus the
  components validated in the catalogue: status badges and tones, step types, tables with a card mode,
  pagination, dialogs and confirmation levels, switches, charts, error boxes, health checks, activity feed,
  live indicator, login and menus.
- The shared script, the fonts and the icon sprite.
- The asset route and package registry, the `sy_*` Twig helpers, signed forms and the back office language.
