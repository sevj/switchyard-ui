# switchyard-ui

The shared look of the Switchyard back offices: tokens and themes, the stylesheet with every building block, the fonts, the icons, the script, the asset route, the Twig helpers, signed forms and the back office language. It draws pages and knows nothing about products, users or the suite. Part of the [Switchyard](https://github.com/sevj/switchyard) suite.

This file guides an agent that develops switchyard-ui itself. To use it in a product, read `README.md`.

Design: `docs/design/ui-catalog.html` in the switchyard repository (`../switchyard`), the catalogue where every component is drawn and validated first, with `docs/design/suite-pages.html` for the suite's pages and `docs/design/suite.md` for the suite's conventions. Read the relevant part before starting a feature.

## Workflow

- Default branch: `main`. One feature or fix per branch, cut from it: `feature/<name>`, `fix/<name>`. Never commit on the default branch.
- A branch is merged with `git merge --no-ff` once the feature is complete and `composer qa` is green.
- Merging into the default branch, pushing it, tagging and releasing are asked to the user first. Feature branches can be pushed.
- Git over SSH only (`git@github.com:sevj/switchyard-ui.git`).
- `CHANGELOG.md` follows Keep a Changelog 1.1.0. The branch fills `[Unreleased]` as it goes, with *Upgrade notes* whenever the host application has something to do; entries are written for the host developer, in full sentences. The release commit turns `[Unreleased]` into the version with its date, then the version is tagged `vX.Y.Z`.
- Commit messages in English, imperative mood, one concern per commit.
- A change another Switchyard package needs (switchyard-kit, switchyard-ui, switchyard-contracts, another product) goes on a branch of that package, never on its default branch.
- A branch that needs an unreleased version of another Switchyard package declares it in `composer.json`, with that package's `vcs` repository (`"no-api": true`): `"sevj/switchyard-kit": "dev-feature/storage as 1.4.0"`, the version being the one it will be released as. `composer install` then works from a fresh clone; the release replaces it with the released constraint.

## Running things

PHP is not installed on the host: everything runs in Docker. `vendor/` and the caches (test kernel, PHPStan, php-cs-fixer) live in Docker volumes, never on the Windows bind mount: it is slow, and it makes Symfony's glob discovery skip classes in kernel tests (false "Cannot autowire" failures). Containers are capped at 2 CPUs.

The repository has no `compose.yaml`. Build the PHP image once (no extension beyond PHP's defaults):

```
docker build -t switchyard-ui-php84 - <<'EOF'
FROM php:8.4-cli-alpine
RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer
EOF
```

Then copy the sources into a volume and run the QA there, never on a bind mount of the clone:

```
docker run --rm --cpus 2 -v "$PWD:/src:ro" -v switchyard-ui_src:/app -v switchyard-ui_vendor:/app/vendor \
  -v composer-cache:/tmp/composer -w /app switchyard-ui-php84 sh -c \
  'find /app -mindepth 1 -maxdepth 1 ! -name vendor -exec rm -rf {} + ; cp -a /src/. /app/ && rm -rf /app/.git && composer install -q && composer qa'
```

The repository has no `.gitattributes` yet: a Windows clone with `core.autocrlf=true` has CRLF line endings, and php-cs-fixer then reports every file. Clone with `git -c core.autocrlf=input clone …` (or set it in the clone before checking out).

`composer qa` runs php-cs-fixer (dry run), PHPStan and PHPUnit; `composer test` and `composer cs-fix` exist too (`cs-fix` changes the copy in the volume: apply the diff it prints to the clone).

- Read the exit code of the command itself (`composer qa; echo $?`), never through a pipe.
- To see a page, drive headless Edge over CDP as `../tollbooth/scripts/browse.ts` does, on this repository's own port (9484). Never open a visible browser window.

## Architecture

- `Switchyard\Ui\SwitchyardUiBundle` extends `AbstractBundle`, with its configuration under `switchyard_ui:` (`locale`, `route_prefixes`, `asset_packages`) and every service defined in the bundle class. Templates in `templates/` (`@SwitchyardUi/_head.html.twig`, `_live.html.twig`).
- The assets are the heart of the package, in `public/`:

  | File | Role |
  | --- | --- |
  | `switchyard.css` | Tokens (`--sy-*`), the dark, light and automatic themes, palettes (`data-palette`) and contrast (`data-contrast`), every class prefixed `sy-`, all inside `@layer switchyard` |
  | `switchyard.js` | The behaviours bound to `data-*` attributes (page filter, tabs, copy, confirmations in `sy-dialog`, theme, palette and contrast choice, suite search, live refresh…), delegated clicks, no build step |
  | `icons.svg` | The icon sprite drawn by `sy_icon(name, size)` |
  | `fonts/` | Inter and JetBrains Mono with their OFL licences |
- PHP under `src/`:

  | Module | Role |
  | --- | --- |
  | `Asset` | The asset route (`switchyard_ui_asset`, route type `switchyard_ui`, `AssetRoutes::add()`), the packages products register (`AssetPackages`), content-hash versioning, `AssetController` |
  | `Twig` | `UiExtension` (the `sy_*` filters and functions) and `Format` (the same number, percent and duration formatting for PHP) |
  | `Form` | `FormGuard`: HMAC of action and subject with `kernel.secret`, plus `Sec-Fetch-Site` and `Origin` checks |
  | `Locale` | `LocaleListener` and `LocalePreferenceInterface` (tag `switchyard_ui.locale_preference`): back office pages in `en` or `fr` |
- Decisions that shape the code:
  - A component is drawn and validated in the catalogue (`ui-catalog.html`) before it lands here, with the markup the README documents.
  - Products append their own rules to `@layer switchyard`, so specificity decides as in one stylesheet.
  - Status colours never follow the palette: tones and `--sy-ok`, `--sy-warn`, `--sy-bad`, `--sy-violet`, `--sy-amber`; `--sy-accent` marks the product (links, focus, primary button, selected tab, charts).
  - The script owns its `data-*` attributes; a product names its own behaviours with its own prefix.

## For the products

- The products build on the public API (README, *Versioning*): the `sy-*` classes and `--sy-*` tokens with the markup the catalogue shows, `@layer switchyard`, the Twig filters and functions with the icon names, `_head.html.twig`, the script attributes, the asset route and route type, `AssetRoutes`, `FormGuard`, `Format`, `LocalePreferenceInterface` and the configuration. Everything else is `@internal`.
- How a page looks lives here; what lets a product appear in the back office (shell, navigation, health, users) lives in switchyard-kit; what lets two products work together lives in switchyard-contracts. The package names no product.
- A building block a second product needs moves here from the product's own stylesheet, drawn in the catalogue first. A product never redraws a `sy-*` component with inline styles.
- The package ships no translation files: a page passes the texts the script shows through its attributes (`data-confirm-*`, `data-copy-label`, `data-done`…), in the product's language; the script's English fallbacks are only a last resort.

## Public API and versioning

Semantic Versioning, from 1.0. The public API is listed in the README's *Versioning* section; everything else is `@internal` and may change in any release.

- Removing or renaming a public class, token, icon, filter, function, script attribute, route or configuration key is major; a class whose look changes keeps its meaning.
- New classes, tokens, icons, filters, functions and attributes are minor. Fixes and refactors that keep the public API are patches.
- The specificity of a `sy-*` selector may change in a minor version: a product does not override one by repeating its exact selector.

## Code style

- PHP 8.4. `declare(strict_types=1)`, constructor promotion, enums, `final` classes, `readonly` wherever possible.
- Everything in English: code, configuration keys, commits.
- Comments say why, never what. PHPDoc only for what PHP types cannot express: generics, array shapes, `@internal`.
- php-cs-fixer with the `@Symfony` rule set, PHPStan at level max.
- CSS and JavaScript ship as written, without a build step: plain CSS with custom properties, plain JavaScript without dependencies.

## Tests

- Unit tests for code that carries logic (formatting, asset packages, form signatures). No tests for getters or trivial wiring.
- A test kernel checks the bundle's wiring and the asset route.
- Layout: `tests/Unit`, `tests/Integration`.
