---
name: wordpress-post-type-kit
description: |
  Post Type Kit is a PHP library for WordPress plugin developers. It gives custom post types a consistent data layer: an Entity wraps WP_Post and a Repository wraps WP_Query. Every project is organized the same way. Use when adding or refactoring a CPT-heavy Code Soup plugin.
metadata:
  author: code-soup
  version: "1.0"
  repository: https://github.com/code-soup/post-type-kit
---

# Post Type Kit

Post Type Kit is a PHP library for WordPress plugin developers. It gives custom post types a consistent data layer: an Entity wraps `WP_Post` and a Repository wraps `WP_Query`. Every project is organized the same way.

**Recommended:** `composer require codesoup/metabox-schema`, define fields in `metabox/schema.php`, extend `Abstract_Entity_Admin` so Renderer + Validator handle the edit screen and save-time field rules. **Solo:** Post Type Kit only; subclass entity/repository and supply your own save entry points (metabox, REST, etc.).

## When to use

- Adding or refactoring a **custom post type** with many fields and a stable JSON document model.
- You want **entity + repository** boundaries (see mad-skills `wordpress-oop-patterns`) instead of ad hoc `get_post` + `json_decode` in REST or processors.
- **Typical Code Soup setup:** **metabox-schema** for admin forms, field sanitization, and save-time validation; **Post Type Kit** for persistence.
- **Site-wide settings** (tabs, API keys, defaults) should stay in **codesoup/options**, not in Post Type Kit CPT JSON.

## Dependencies

```bash
composer require codesoup/post-type-kit
# recommended — schema-driven admin (Abstract_Entity_Admin):
composer require codesoup/metabox-schema
# optional — global settings only:
composer require codesoup/options
```

## Core classes

| Piece | Base class / interface |
|-------|-------------------------|
| Domain model | `CodeSoup\PostTypeKit\Abstract_Entity` |
| Admin save cycle | `CodeSoup\PostTypeKit\Abstract_Entity_Admin` (requires metabox-schema) |
| Persistence | `CodeSoup\PostTypeKit\Abstract_Entity_Repository` |
| Per-type config | `CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface` |
| CPT registration | `CodeSoup\PostTypeKit\Post_Type` + `Traits\Default_Entity_Constants` |

## How to use

Read the numbered workflow: [references/cpt-integration-recipe.md](references/cpt-integration-recipe.md).

For end-to-end stubs (fictional **book** CPT, `ExamplePlugin` / **Acme Books**), see [references/minimal-plugin-example.md](references/minimal-plugin-example.md).

## Capabilities

- Declare `post_type_capability_type()` on the constants class (trait default: sanitized `POST_TYPE` slug).
- `Post_Type::build_args()` registers with `capability_type`, `map_meta_cap => true`, and merges only `post_type_extra_capabilities()` (or partial `capabilities` in `post_type_args()` / `register()` overrides) — not a full WordPress capability map.
- Admin and custom list code call `capability_edit_posts()`, `capability_list_posts()`, and `capability_delete_posts()` (trait derives `edit_{plural}` / `delete_{plural}`).

**Breaking change:** remove `CAPABILITY_EDIT` / `CAPABILITY_LIST` interface constants; replace usages with the methods above and drop hand-built `capabilities` arrays from constants unless you need extra meta caps.

## Persistence rules

1. **Full document** → `post_content` via `Abstract_Entity::to_json()`.
2. **List columns / badges** → `post_excerpt` via `to_list_snapshot()` (decode with `Abstract_Entity::decode_list_snapshot()` or hydrate with `from_post_for_list()`).
3. **Queryable meta** → `get_searchable_meta()` written on save; keys declared in `searchable_meta_map()` on your constants class.

## Validation split

- **Form/schema** (metabox path) — `MetaboxSchema\Validator` inside `Abstract_Entity_Admin::validate_before_save()`.
- **Domain** — concrete entity `validate_domain()` after `set_data()` (title/slug rules, cross-field logic).

## Related skills

- [code-soup/mad-skills](https://github.com/code-soup/mad-skills) — `wordpress-oop-patterns` (entity/repository), `creating-skills` (this layout).

## Best practices

- **With metabox-schema:** keep **one** `metabox/schema.php` (or equivalent) as the custom fields definition schema for that post type; pass the same array to Renderer and Validator.
- Use the **repository** in REST controllers and background processors; never duplicate persistence field mapping.
- Call `register_hooks()` on each `Abstract_Entity_Admin` during bootstrap; the package uses WordPress `add_action` / `add_filter` directly (see `example/acme-books/`).