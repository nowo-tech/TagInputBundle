# Usage

## Screenshots

| Overview | Interaction |
|----------|-------------|
| ![Tag input with existing tags and empty entry field](images/demo/overview.webp) | ![Tag input after adding a new tag](images/demo/interaction.webp) |

Regenerate with `make -C demo/symfony8 demo-screenshots` (REQ-DEMO-013).

## Table of contents

- [Screenshots](#screenshots)

- [Form type](#form-type)
- [Overriding templates (REQ-TWIG-001)](#overriding-templates-req-twig-001)
- [Translations](#translations)
- [Assets](#assets)
- [Customization](#customization)
- [Using it from a DDD / hexagonal application](#using-it-from-a-ddd--hexagonal-application)
- [Browser console](#browser-console)

## Form type

Use `TagType` in any Symfony form:

```php
use Nowo\TagInputBundle\Form\TagType;
use Nowo\TagInputBundle\Form\ValueFormat;

$builder->add('tags', TagType::class, [
    'placeholder' => 'Add tags and press Enter',
    'max_tags' => 10,
    'whitelist' => ['php', 'symfony', 'twig'],
    'input_class' => 'form-control',
]);
```

The field value is an array of strings by default, for example `['php', 'symfony']`.

Use `value_format => ValueFormat::STRING` to receive a comma-separated string instead.

**Forms (REQ-TWIG-003 / REQ-TWIG-005):** host pages and the demo render the form that contains this field only through a PHP Form Type and the Twig form helpers, with the rendered-aware child loop:

```twig
{{ form_start(form) }}
    {% for child in form %}
        {% if not child.rendered %}
            {{ form_row(child) }}
        {% endif %}
    {% endfor %}
    <button type="submit">Save</button>
{{ form_end(form) }}
```

Hosts and demos must not reintroduce raw `<form>` / `<input>` / `<textarea>` / `<select>` markup; `make check-no-raw-html-form` (part of `make release-check`) fails when bundle or demo Twig contains them.

## Overriding templates (REQ-TWIG-001)

The bundle registers the Twig namespace **`@NowoTagInputBundle/`**. Application files under **`templates/bundles/NowoTagInputBundle/`** **always win** over the copies inside the package (`TwigPathsPass` adds the bundle views path after application paths so your copies are tried first).

**Freeze rule:** a full-file override hides vendor updates for that `<subpath>` until you delete or manually merge it. Prefer selecting the matching form theme via **`nowo_tag_input.form_theme`** (see [CONFIGURATION.md](CONFIGURATION.md#form_theme)) and only override the one theme file you customise.

**Procedure**

1. Identify the `<subpath>` from the table below (path relative to `src/Resources/views/`).
2. Create in your application: `templates/bundles/NowoTagInputBundle/<subpath>` (same relative path and filename).
3. Clear the cache in dev if needed: `php bin/console cache:clear`.

Example — override the default form theme:

```text
templates/bundles/NowoTagInputBundle/Form/tag_input_theme.html.twig
```

Logical names look like `@NowoTagInputBundle/Form/tag_input_theme.html.twig`.

**Overridable templates**

| Subpath | Purpose |
| --- | --- |
| `Form/tag_input_theme.html.twig` | Default form theme (`form_div_layout`) |
| `Form/tag_input_theme_table.html.twig` | Table form layout |
| `Form/tag_input_theme_bootstrap3.html.twig` | Bootstrap 3 |
| `Form/tag_input_theme_bootstrap3_horizontal.html.twig` | Bootstrap 3 horizontal |
| `Form/tag_input_theme_bootstrap4.html.twig` | Bootstrap 4 |
| `Form/tag_input_theme_bootstrap4_horizontal.html.twig` | Bootstrap 4 horizontal |
| `Form/tag_input_theme_bootstrap5.html.twig` | Bootstrap 5 |
| `Form/tag_input_theme_bootstrap5_horizontal.html.twig` | Bootstrap 5 horizontal |
| `Form/tag_input_theme_foundation5.html.twig` | Foundation 5 |
| `Form/tag_input_theme_foundation6.html.twig` | Foundation 6 |
| `Form/tag_input_theme_tailwind2.html.twig` | Tailwind 2 |

Pick the row that matches `form_theme` in `config/packages/nowo_tag_input.yaml` (or your app `twig.form_themes`).

## Translations

Override translation keys from your application. See [Configuration — Translations](CONFIGURATION.md#translations).

## Assets

Publish and include the bundle assets:

```bash
php bin/console assets:install public
```

```twig
<link rel="stylesheet" href="{{ asset('tag-input.css', 'nowo_tag_input') }}">
<script src="{{ asset('tag-input.js', 'nowo_tag_input') }}"></script>
```

The widget is `<nowo-tag-input>` (light DOM: native input wrapped by Tagify). Legacy `[data-nowo-tag-container="1"]` hosts still initialize.

## Customization

- `value_format`: `array` (default) or `string`
- `max_tags`: maximum number of tags
- `whitelist`: allowed tag values (enables suggestions)
- `pattern`: regex pattern without delimiters (validated when the form is built; `/` needs no escaping; UTF-8 aware)
- `duplicates`: allow duplicate tags
- `dropdown_enabled`: Tagify dropdown for whitelist suggestions
- `placeholder`: input placeholder (translation key or text, translated with the field `translation_domain`; defaults to `nowo_tag_input.placeholder`, i.e. `tag.placeholder`)
- `input_aria_label`: accessible name of the visible Tagify input. `null` (default) names it by the field label
  (`aria-labelledby`; `label_attr.id` defaults to `<id>_label`; clicking the label focuses the input), falling back to
  the native input's `aria-label` and then to the translation `tag.input_aria_label`. A string is translated with the
  field `translation_domain` and set as the input's `aria-label`; `false` keeps Tagify's default. Defaults to `nowo_tag_input.input_aria_label`
  The generated `<id>_label` can clash with a sibling field named `<name>_label` (same rendered id): set `label_attr.id`
  on the tag field in that case.
- `container_class`, `input_class`: CSS classes

## Using it from a DDD / hexagonal application

TagInputBundle is a **presentation-layer** component: one form type (`TagType`) and its assets. It has no entities, no
persistence, no events and no Doctrine dependency, so it never touches your domain model.

- **Model value:** a `list<string>` (default) or a comma-separated `string` (`value_format: string`). Trim, `pattern`,
  `whitelist`, `duplicates` and `max_tags` are enforced again on the server when the form is submitted.
- **Keep the domain free of the bundle:** bind the form to a command / DTO with a plain `array $tags` property, and let
  your application service turn the strings into domain value objects or tag entities.

```php
final class TagArticleCommand
{
    /** @var list<string> */
    public array $tags = [];
}

$builder->add('tags', TagType::class, ['max_tags' => 10]);   // form with data_class: TagArticleCommand

// Application service (your code): map strings to the domain
$article->retag(array_map(Tag::fromString(...), $command->tags));
```

- **Suggestions from your own repository:** query it when building the form and pass the result as `whitelist`.

Known limitations:

- The whitelist is a static array. There is no suggestion port or remote endpoint yet, so large or per-user vocabularies
  must be resolved in your form type.
- Domain rules about tags (allowed values, ownership, uniqueness across aggregates) stay in your domain. The field only
  normalises input.

## Browser console

The bundle's script logs one line when it loads (`📦 [tag-input] script loaded, build: 2026-11-23 14:05 UTC`) so a developer can tell which build a page runs. To silence it, set `<html data-nowo-console="quiet">` or `globalThis.NOWO_CONSOLE = 'quiet'` before the script loads; nothing is printed then. The default is unchanged.
