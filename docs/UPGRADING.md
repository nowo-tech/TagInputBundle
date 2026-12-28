# Upgrading

## Table of contents

- [From 1.4.0 to 1.5.0](#from-140-to-150)
- [From 1.3.2 to 1.4.0](#from-132-to-140)
- [From 1.3.1 to 1.3.2](#from-131-to-132)
- [From 1.3.0 to 1.3.1](#from-130-to-131)
- [From 1.2.2 to 1.3.0](#from-122-to-130)
- [From 1.2.0 to 1.2.1](#from-120-to-121)
- [From 1.1.3 to 1.2.0](#from-113-to-120)
- [From 1.1.2 to 1.1.3](#from-112-to-113)
- [Current compatibility baseline](#current-compatibility-baseline)
- [Public API reminders](#public-api-reminders)
- [1.0.6 (2026-07-30)](#106-2026-07-30)
- [1.0.5 (2026-07-29)](#105-2026-07-29)
  - [Asset package (REQ-ASSETS-004)](#asset-package-req-assets-004)
  - [Other](#other)
- [1.0.4 (2026-07-16)](#104-2026-07-16)
- [1.0.3 (2026-07-13)](#103-2026-07-13)
- [1.0.2 (2026-07-09)](#102-2026-07-09)
- [1.0.1 (2026-07-05)](#101-2026-07-05)
- [1.0.0 (2026-07-05)](#100-2026-07-05)
- [Breaking changes](#breaking-changes)
- [Unreleased](#unreleased)
- [To 1.7.0](#to-170)
- [To 1.6.2](#to-162)
- [To 1.6.1](#to-161)
- [To 1.6.0](#to-160)
- [To 1.5.4](#to-154)
- [To Unreleased (CSP stylesheet)](#to-unreleased-csp-stylesheet)
- [To 1.5.3](#to-153)
- [To 1.5.2](#to-152)
- [To 1.5.1](#to-151)
- [To 1.3.0](#to-130)
- [To 1.2.2](#to-122)
- [To 1.1.2](#to-112)
- [To 1.1.1](#to-111)
- [To 1.1.0](#to-110)
  - [Twig Extra Bundle (REQ-TWIG-004)](#twig-extra-bundle-req-twig-004)
  - [Twig-CS-Fixer (maintainers)](#twig-cs-fixer-maintainers)

## From 1.4.0 to 1.5.0

From **1.4.0** — translated placeholder by default, Symfony >=6.4, vitest 4.

```bash
composer update nowo-tech/tag-input-bundle
```

- **Symfony 6.4+ required:** constraints are now `^6.4 || ^7.0 || ^8.0`. Apps on Symfony 6.0–6.3 must upgrade to 6.4 first.
- **Placeholder translated by default:** `nowo_tag_input.placeholder` now defaults to the translation key `tag.placeholder`, and `TagType` translates the `placeholder` option with the field `translation_domain` (default `NowoTagInputBundle`) when a `translator` service exists. Fields without an explicit placeholder now show the bundled text (e.g. "Add tags and press Enter"). To keep the previous empty placeholder set `nowo_tag_input.placeholder: ''`. Literal placeholder texts keep working (a missing key is returned unchanged); pass `translation_domain: false` to skip translation for a field.

## From 1.3.2 to 1.4.0

From **1.3.2** — security - escaped pattern delimiter, validated patterns, early max_tags, strict form_theme.

```bash
composer update nowo-tech/tag-input-bundle
```

- A `pattern` that does not compile now fails at config load / form build (it used to fail on submit). Patterns containing `/` now work.
- An unknown `form_theme` now fails config validation (it silently fell back to the div layout).
- Numeric whitelist entries now match string tags.

## From 1.3.1 to 1.3.2

From **1.3.1** — dependency refresh and repository maintenance.

```bash
composer update nowo-tech/tag-input-bundle
```

- No breaking changes. No application upgrade steps.

## From 1.3.0 to 1.3.1

Rebuilt front-end assets (tagify 4.39.0) and dependency refresh. **No breaking changes.**

```bash
composer update nowo-tech/tag-input-bundle
php bin/console assets:install
```

- Re-run `assets:install` (or your asset pipeline) so the rebuilt `tag-input.js` / `tag-input.css` are published.
## From 1.2.2 to 1.3.0

From **1.2.2** — default `max_tags` 50 (fail-closed); demo e2e.

```bash
composer update nowo-tech/tag-input-bundle
php bin/console cache:clear
```

- Default `max_tags` is **50**; overflow fails closed. Raise the limit in config if forms legitimately need more tags.

## From 1.2.0 to 1.2.1

Confirmed **100% compatible** with FrankenPHP **worker** mode when the host runs with **`FRANKENPHP_RESET_KERNEL=false`** (sticky Kernel). See [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md).

No application upgrade steps.

```bash
composer update nowo-tech/tag-input-bundle
```

## From 1.1.3 to 1.2.0

The default form theme now wraps the Tagify field in `<nowo-tag-input>`. Include the same `tag-input.js` asset. Custom theme overrides should use `<nowo-tag-input>` as the outer host (`data-controller="nowo-tag-input"` fields still initialize).

```bash
composer update nowo-tech/tag-input-bundle
php bin/console assets:install
```

## From 1.1.2 to 1.1.3

Review the [CHANGELOG](CHANGELOG.md) entry. PHP **8.2+** may now be required.

```bash
composer update nowo-tech/tag-input-bundle
```

# Upgrading

This document describes upgrade notes for `TagInputBundle`.

## Current compatibility baseline

- PHP: `>=8.2` (<8.6). Symfony **8.0** and **8.1** require **PHP 8.4+**.
- Symfony components: `^6.4 || ^7.0 || ^8.0` (CI matrix tests **6.4**, **7.0**, **7.4**, **8.0**, **8.1**).
- FrankenPHP: **100% compatible** with worker mode and `FRANKENPHP_RESET_KERNEL=false` (see [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md)).

## Public API reminders

- Main form type: `Nowo\TagInputBundle\Form\TagType`
- Value format enum: `Nowo\TagInputBundle\Form\ValueFormat` (`array` | `string`)
- Root config key: `nowo_tag_input`
- Global config options (defaults for every `TagType` field):
  - `value_format` (`array` | `string`, default `array`)
  - `trim` (default `true`)
  - `pattern` (optional regex without delimiters)
  - `whitelist` (default `[]`)
  - `duplicates` (default `false`)
  - `max_tags` (optional integer)
  - `dropdown_enabled` (default `true`)
  - `placeholder` (default `''`)
  - `form_theme` (default `form_div_layout.html.twig`)

Per-field options override globals; see [Configuration](CONFIGURATION.md) and [Usage](USAGE.md).

# Upgrading

## 1.0.6 (2026-07-30)

Documentation polish for Twig form-theme overrides (REQ-TWIG-001 freeze rule). **No config or API migration.**

```bash
composer require nowo-tech/tag-input-bundle:^1.0.6
```

See [USAGE.md — Overriding templates](USAGE.md#overriding-templates-req-twig-001). Hosts already on **1.0.5** need no application changes.

## 1.0.5 (2026-07-29)

Named Symfony asset package and compliance remedia. **Template update recommended** if you load Tagify assets via Twig.

### Asset package (REQ-ASSETS-004)

- The bundle registers package `nowo_tag_input` (`base_path` `/bundles/nowotaginput`).
- Prefer:

```twig
<link rel="stylesheet" href="{{ asset('tag-input.css', 'nowo_tag_input') }}">
<script src="{{ asset('tag-input.js', 'nowo_tag_input') }}"></script>
```

instead of `asset('bundles/nowotaginput/tag-input.css')` (still works after `assets:install`, but the named package is the supported path).

### Other

- FrankenPHP worker mode is declared friendly; demo Symfony 8 uses PHP **8.5**.
- Contributors: PHPStan + `phpstan-frankenphp` rulesets after `composer install`.

Upgrade from `1.0.4` with `composer update nowo-tech/tag-input-bundle` — no form/config API changes.

## 1.0.4 (2026-07-16)

Maintainer / community-docs release. **No breaking changes** for bundle consumers.

- Code of Conduct and `docs/GITHUB_CI.md` (REQ-GIT-001: no Cursor co-author trailers).
- Local hooks/scripts and CI `git-hygiene` job; `release-check` runs `check-no-cursor-coauthor`.
- Contributor toolchain: `@types/node` 26.1.1; Composer lock refresh (php-cs-fixer, rector, demo `twig-inspector-bundle` v1.0.36).

Upgrade from `1.0.3` with `composer update nowo-tech/tag-input-bundle` — no application code changes required.

## 1.0.3 (2026-07-13)

Maintenance release. **No breaking changes** for bundle consumers.

- Contributor toolchain: `@types/node` 26, `codecov/codecov-action` v7.
- Composer lock refresh (php-cs-fixer, rector; demo `twig-inspector-bundle` v1.0.35).
- Rector skips Symfony test fixture cache (`tests/Fixtures/app/var`).

Upgrade from `1.0.2` with `composer update nowo-tech/tag-input-bundle` — no application code changes required.

## 1.0.2 (2026-07-09)

Documentation and maintainer-tooling release. **No breaking changes** for bundle consumers.

- GitHub Spec Kit baseline (`.specify/`, `specs/001-baseline/`, Cursor skills) and new [`SPEC-KIT.md`](SPEC-KIT.md).
- [`SECURITY.md`](SECURITY.md) and [`SPEC-DRIVEN-DEVELOPMENT.md`](SPEC-DRIVEN-DEVELOPMENT.md) corrected for TagInputBundle (removed stale OTP-input wording).
- Demo Makefile variable rename (`DOCKER_COMPOSE`); demo lock-file cleanup.

Upgrade from `1.0.1` with `composer update nowo-tech/tag-input-bundle` — no application code changes required.

## 1.0.1 (2026-07-05)

Maintenance release. **No breaking changes** for bundle consumers.

- New placeholder translations: `de`, `fr`, `it`, `nl`, `pt` (domain `NowoTagInputBundle`).
- Demo Docker images install the `intl` PHP extension (demo infrastructure only).
- Contributor toolchain bumps: TypeScript 6, Vite 8, happy-dom 20, and updated GitHub Actions pins.

Upgrade from `1.0.0` with `composer update nowo-tech/tag-input-bundle` — no application code changes required.

## 1.0.0 (2026-07-05)

Initial public release. There is no earlier tagged version to migrate from.

After `composer require nowo-tech/tag-input-bundle`:

1. Enable the bundle (Flex recipe or manual registration in `config/bundles.php`).
2. Review `config/packages/nowo_tag_input.yaml` if the recipe was applied.
3. Run `php bin/console assets:install public` and include assets via the named package: `asset('tag-input.css', 'nowo_tag_input')` and `asset('tag-input.js', 'nowo_tag_input')`.
4. Use `TagType::class` in forms; model data is `array<string>` unless you set `value_format` to `string`.

## Breaking changes

No breaking changes are documented after `1.0.0` (including through `1.2.1`).

When a future release introduces BC breaks, this file will include:

- affected version
- old behavior vs new behavior
- migration steps

## Unreleased

## To 1.7.0

From **1.6.2**:

```bash
composer update nowo-tech/tag-input-bundle
```

The visible Tagify input is now named by the field label (`aria-labelledby`) instead of Tagify's English default
"Tags input field". The label gets `id="<field id>_label"` unless `label_attr.id` is set. To keep the previous behaviour
globally set `nowo_tag_input.input_aria_label: false` (or per field `'input_aria_label' => false`); pass a string to set
an explicit translated name. Rebuild/republish the assets (`assets:install`) so `tag-input.js` is updated. Custom form
themes that render the label themselves must keep `label_attr` on the `<label>`. A host script that sets
`aria-labelledby` on `.tagify__input` itself (e.g. Beacon's `tag_input_label.ts`) can be removed.

## To 1.6.2

From **1.6.1**:

```bash
composer update nowo-tech/tag-input-bundle
```

## To 1.6.1

From **1.6.0**:

```bash
composer update nowo-tech/tag-input-bundle
```

## To 1.6.0

From **1.5.4**:

```bash
composer update nowo-tech/tag-input-bundle
```

## To 1.5.4

From **1.5.3**:

```bash
composer update nowo-tech/tag-input-bundle
```

## To Unreleased (CSP stylesheet)

`tag-input.js` no longer injects the Tagify CSS at runtime (it was an inline `<style>` without a nonce, refused by a strict `style-src` CSP). **Hosts must load the stylesheet**, which they should already do:

```twig
<link rel="stylesheet" href="{{ asset('tag-input.css', 'nowo_tag_input') }}">
<script src="{{ asset('tag-input.js', 'nowo_tag_input') }}"></script>
```

Run `php bin/console assets:install public` again. A host that only loaded the JS would now see an unstyled input.

## To 1.5.3

From **1.5.2**:

```bash
composer update nowo-tech/tag-input-bundle
```

## To 1.5.2

From **1.5.1**:

```bash
composer update nowo-tech/tag-input-bundle
```

## To 1.5.1

From **1.5.0**:

```bash
composer update nowo-tech/tag-input-bundle
```

## To 1.3.0

From **1.2.2** — default `max_tags` 50 (fail-closed); demo e2e.

```bash
composer update nowo-tech/tag-input-bundle
php bin/console cache:clear
```

- Default `max_tags` is **50**; overflow fails closed. Raise the limit in config if forms legitimately need more tags.

## To 1.2.2

From **1.2.1** — REQ-CS-008 Igor FrankenPHP worker audit (igor-php require-dev, igor.json, make igor).

```bash
composer update nowo-tech/tag-input-bundle
php bin/console cache:clear
```

- No application upgrade steps for require-dev Igor tooling (REQ-CS-008). Consumers do not pull `igor-php/igor-php` transitively.

## To 1.1.2

No application upgrade steps.

```bash
composer update nowo-tech/tag-input-bundle
```

## To 1.1.1

No application upgrade steps. **Demos only:** Hot Reload Bundle `^1.4` (FrankenPHP Mercure/`hot_reload`, `dev`/`test`). Shipped demos are Symfony 8 only (Symfony 6/7 demo apps removed).

```bash
composer update nowo-tech/tag-input-bundle
php bin/console cache:clear
```

## To 1.1.0

From **1.0.6** — Adds required Twig Extra (REQ-TWIG-004) and Twig-CS-Fixer. Register TwigExtraBundle if Flex did not.

```bash
composer update nowo-tech/tag-input-bundle
php bin/console cache:clear
```

### Twig Extra Bundle (REQ-TWIG-004)

Hosts that render this bundle's Twig templates must install:

```bash
composer require twig/extra-bundle twig/string-extra
```

and enable `Twig\Extra\TwigExtraBundle\TwigExtraBundle`. Flex recipes usually register it automatically.

### Twig-CS-Fixer (maintainers)

Package maintainers: `composer twig:lint` / `composer twig:fix` use `.twig-cs-fixer.php` over `src/` (and `templates/` when present).

