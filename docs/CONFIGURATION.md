# Configuration

- [Options](#options)
- [form_theme](#form_theme)
- [Translations](#translations)
- [Twig overrides](#twig-overrides)
- [Runtime settings (REQ-RUNTIME-004)](#runtime-settings-req-runtime-004)

```yaml
# config/packages/nowo_tag_input.yaml
nowo_tag_input:
  value_format: array
  trim: true
  duplicates: false
  dropdown_enabled: true
  placeholder: 'tag.placeholder'
  input_aria_label: null
  form_theme: 'bootstrap_5_layout.html.twig'
```

## Table of contents

- [Options](#options)
- [form_theme](#form_theme)
- [Translations](#translations)
  - [How to override (application)](#how-to-override-application)
- [Twig overrides](#twig-overrides)
- [Runtime settings (REQ-RUNTIME-004)](#runtime-settings-req-runtime-004)

## Options

| Key | Default | Description |
|-----|---------|-------------|
| `value_format` | `array` | Model format: `array` or `string` (comma-separated) |
| `trim` | `true` | Trim whitespace from each tag |
| `pattern` | `null` | Optional regex source without delimiters (a `/` needs no escaping); matched with the PCRE `u` (UTF-8) flag on the server and as a JS `RegExp` in Tagify. Must compile, otherwise configuration / form creation fails |
| `whitelist` | `[]` | Allowed tag values (numbers are compared as strings) |
| `duplicates` | `false` | Allow duplicate tags |
| `max_tags` | `50` | Maximum number of tags accepted on submit (fail-closed: the submission fails as soon as the limit is exceeded) |
| `dropdown_enabled` | `true` | Enable Tagify dropdown for whitelist |
| `placeholder` | `tag.placeholder` | Default placeholder: a translation key or literal text, translated with the field `translation_domain` (default `NowoTagInputBundle`) before it reaches the `placeholder` and `data-nowo-tag-input-placeholder-value` attributes. `''` disables it. Without a translator service the bundled key renders no placeholder |
| `input_aria_label` | `null` | Accessible name of the visible Tagify input: a string (key or text, translated with the field `translation_domain`) becomes its `aria-label` attribute; `null` links the field label with `aria-labelledby` (fallbacks: native `aria-label`, then `tag.input_aria_label`); `false` keeps Tagify's default "Tags input field". With `null` the label gets the id `<field id>_label` unless `label_attr.id` is set: a sibling field named `<name>_label` would render the same id, so set `label_attr.id` on one of them in that case |
| `form_theme` | `form_div_layout.html.twig` | Twig form theme base layout |

## form_theme

Supported values (any other value is rejected when the configuration is loaded):

- `form_div_layout.html.twig`
- `form_table_layout.html.twig`
- `bootstrap_5_layout.html.twig`
- `bootstrap_5_horizontal_layout.html.twig`
- `bootstrap_4_layout.html.twig`
- `bootstrap_4_horizontal_layout.html.twig`
- `bootstrap_3_layout.html.twig`
- `bootstrap_3_horizontal_layout.html.twig`
- `foundation_5_layout.html.twig`
- `foundation_6_layout.html.twig`
- `tailwind_2_layout.html.twig`

## Translations

Translation domain: **`NowoTagInputBundle`** (CamelCase, matching the bundle name).

The bundle ships YAML files for `en`, `es`, `de`, `fr`, `it`, `nl`, and `pt` under `src/Resources/translations/`. Symfony loads application translations first; missing keys fall back to the bundle.

### How to override (application)

1. Use the same domain: `NowoTagInputBundle`.
2. Create a file in your application:
   - `translations/NowoTagInputBundle.<locale>.yaml` (or `.xlf` if your project uses XLF).
3. Override only the keys you need. Keys not defined in the app file use the bundle default.

Example — Spanish override:

```yaml
# translations/NowoTagInputBundle.es.yaml
tag:
  placeholder: 'Añade etiquetas y pulsa Enter'
```

4. Clear the Symfony cache in dev if translations do not appear: `php bin/console cache:clear`.

`TagType` uses `translation_domain: NowoTagInputBundle` by default. Override per field with the standard Symfony `translation_domain` form option.

## Twig overrides

**REQ-TWIG-001.** Namespace: **`NowoTagInputBundle`**. Full procedure, freeze rule, and the overridable `<subpath>` table: [USAGE.md — Overriding templates](USAGE.md#overriding-templates-req-twig-001). Theme selection follows `form_theme` — [form_theme](#form_theme).

## Runtime settings (REQ-RUNTIME-004)

**None DB-capable; every setting is env-only, so the bundle has no settings port, no Instance Settings section and no
`runtime_settings` option.** This is the documentation-only path of REQ-RUNTIME-004 (rule 6).

Every key below is a default of the `TagType` form options, and every field can override it with the option of the
same name. None is a value a host would put in `.env` (no endpoint, credential, retention, timeout or sender). The
server-side input rules (`pattern`, `whitelist`, `duplicates`, `max_tags`) bound what a submission may contain and fail
closed, so they are treated as **security controls** and never come from the database. The bundle has no database and
must work without one.

| Key | Type | Default | Secret | Env-only | Why env-only |
| --- | --- | --- | --- | --- | --- |
| `max_tags` | int (≥ 1) | `50` | no | yes | **security control**: upper bound of the tags accepted on submit (fail-closed); per-field `max_tags` option |
| `pattern` | string\|null | `null` | no | yes | **security control**: server-side tag pattern, compiled and validated when the container is built |
| `whitelist` | list | `[]` | no | yes | **security control**: allowed tag values, enforced on submit |
| `duplicates` | bool | `false` | no | yes | input rule enforced on submit (per-field option) |
| `value_format`, `trim` | enum / bool | `array` / `true` | no | yes | model mapping of the field (data shape stored by the host) |
| `dropdown_enabled`, `placeholder` | bool / string | `true` / `tag.placeholder` | no | yes | presentation defaults (per-field options) |
| `input_aria_label` | string\|false\|null | `null` | no | yes | accessibility/presentation default (per-field option): accessible name of the visible Tagify input |
| `form_theme` | enum | `form_div_layout.html.twig` | no | yes | compile-time wiring: selects the Twig form theme prepended to `twig.form_themes` |

The bundle owns no secret, stores nothing and makes no outbound request.
