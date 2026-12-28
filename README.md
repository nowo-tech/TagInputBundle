# Tag Input Bundle

[![CI](https://github.com/nowo-tech/TagInputBundle/actions/workflows/ci.yml/badge.svg)](https://github.com/nowo-tech/TagInputBundle/actions/workflows/ci.yml) [![Packagist Version](https://img.shields.io/packagist/v/nowo-tech/tag-input-bundle.svg?style=flat)](https://packagist.org/packages/nowo-tech/tag-input-bundle) [![Packagist Downloads](https://img.shields.io/packagist/dt/nowo-tech/tag-input-bundle.svg)](https://packagist.org/packages/nowo-tech/tag-input-bundle) [![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE) [![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php)](https://php.net) [![Symfony](https://img.shields.io/badge/Symfony-6.4%2B%20%7C%207.4%2B%20%7C%208.0%20%7C%208.1%2B-000000?logo=symfony)](https://symfony.com) [![GitHub stars](https://img.shields.io/github/stars/nowo-tech/TagInputBundle.svg?style=social&label=Star)](https://github.com/nowo-tech/TagInputBundle) [![Coverage](https://img.shields.io/badge/Coverage-100%25-brightgreen)](#tests-and-coverage)

> ⭐ **Found this useful?** [Install from Packagist](https://packagist.org/packages/nowo-tech/tag-input-bundle) · Give it a **star** on [GitHub](https://github.com/nowo-tech/TagInputBundle) so more developers can find it.

Symfony `FormType` for multi-tag text inputs powered by [Tagify](https://github.com/yairEO/tagify).

<table>
  <tr>
    <td align="center" width="50%">
      <img src="docs/images/demo/overview.webp" alt="Demo navbar and tag input with existing tags" />
      <br /><sub>Full demo — existing tags</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/images/demo/interaction.webp" alt="Demo navbar and tag input after adding a new tag" />
      <br /><sub>Full demo — new tag added</sub>
    </td>
  </tr>
</table>

![FrankenPHP Friendly Worker Mode](docs/images/frankenphp-friendly.png)

This bundle is **FrankenPHP worker mode friendly**.

It is **100% compatible** with FrankenPHP **worker** mode when the host runs with **`FRANKENPHP_RESET_KERNEL=false`** (sticky Kernel). See the [worker audit](docs/FRANKENPHP-WORKER-AUDIT.md).

## Features

- `TagType::class` for keywords, labels, emails, skills, categories, and more.
- Tagify UI on a standard text input with Twig form themes.
- Model value as `array<string>` or comma-separated `string`.
- Whitelist, max tags, pattern validation, duplicates, and dropdown suggestions.
- TypeScript + Vite assets bundling Tagify in `src/Resources/assets`.

## Quick usage

```php
use Nowo\TagInputBundle\Form\TagType;

$builder->add('tags', TagType::class, [
    'placeholder' => 'Add tags and press Enter',
    'max_tags' => 10,
    'whitelist' => ['php', 'symfony', 'twig'],
    'input_class' => 'form-control',
]);
```

Include the bundle assets in your layout or form template:

```twig
<link rel="stylesheet" href="{{ asset('tag-input.css', 'nowo_tag_input') }}">
<script src="{{ asset('tag-input.js', 'nowo_tag_input') }}"></script>
```

Run `php bin/console assets:install public` after installing the bundle.

The submitted value is an array of strings by default, e.g. `['php', 'symfony']`.

## Version information

Current stable release: **v1.2.1** ([changelog](docs/CHANGELOG.md)).

## Documentation

- [Installation](docs/INSTALLATION.md)
- [Configuration](docs/CONFIGURATION.md)
- [Usage](docs/USAGE.md)
- [Contributing](docs/CONTRIBUTING.md)
- [Code of Conduct](CODE_OF_CONDUCT.md)
- [Changelog](docs/CHANGELOG.md)
- [Upgrading](docs/UPGRADING.md)
- [Release](docs/RELEASE.md)
- [Security](docs/SECURITY.md)
- [Engram](docs/ENGRAM.md)
- [Spec-driven development](docs/SPEC-DRIVEN-DEVELOPMENT.md)
- [GitHub Spec Kit](docs/SPEC-KIT.md)

### Additional documentation

- [PSR evaluation (REQ-CS-007)](docs/PSR.md)
- [FrankenPHP worker audit (`reset_kernel: false`)](docs/FRANKENPHP-WORKER-AUDIT.md)
- [GitHub Actions CI requirements](docs/GITHUB_CI.md)
- [Demo notes](docs/DEMO-FRANKENPHP.md)

## Tests and coverage

PHPUnit unit/integration tests (`make test`, `make test-coverage`) and Vitest + happy-dom tests for the TypeScript assets (`make test-ts`). Both suites run in CI with enforced gates (REQ-TEST-003): PHP Clover coverage must stay at 100% (`composer test-coverage-100`) and Vitest fails below the thresholds in `vitest.config.ts`.

- PHP: 100% (lines)
- TS/JS: 100% (lines, statements, functions; 98.34% branches)
- Python: N/A

## License

This bundle is released under the MIT License — see [LICENSE](LICENSE).
