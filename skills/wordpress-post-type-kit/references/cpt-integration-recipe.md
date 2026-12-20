# Wire one Post Type Kit custom post type

Use this checklist per custom post type in a host plugin (e.g. **Acme Books** / `acme_book`). All class names are examples; keep neutral fiction in user-facing copy.

## 1. Composer packages

```bash
composer require codesoup/post-type-kit
```

**Recommended (typical Code Soup admin UI):**

```bash
composer require codesoup/metabox-schema
```

Declare a VCS repository for metabox-schema if needed (see Post Type Kit README).

**Optional:** `composer require codesoup/options` when the plugin has global settings tabs (not per-record CPT data).

**Without metabox-schema:** stop before steps 4–5; use entity + repository from step 3 onward and implement your own save/UI that sets `post_content` / `post_excerpt` via the entity or `Repository::save()`.

## 2. Register CPT + constants class

Create `class-constants.php` implementing `Entity_Constants_Interface` and using `Default_Entity_Constants`:

- `POST_TYPE` — registered slug.
- `TEXT_DOMAIN` — your plugin text domain (literal string for `__()` in this file only).
- `SCHEMA_VERSION` — integer stored in JSON.
- `searchable_meta_map()` — meta key → document field key.
- `list_snapshot_keys()` — fields encoded to `post_excerpt`.
- `get_labels()` — `post_type_singular`, `post_type_plural`.
- Optional `post_type_capability_type()` (defaults to sanitized `POST_TYPE` slug; plural stem gets an `s` like WordPress) and `post_type_extra_capabilities()` for non-standard meta caps only.
- Optional `post_type_args()` / `post_type_labels()` partials for `register_post_type()` (empty defaults on the trait). Do not pass a full `capabilities` map unless you need extras — `Post_Type::build_args()` sets `capability_type`, `map_meta_cap`, and merges extras only.
- `capability_edit_posts()`, `capability_delete_posts()`, `capability_list_posts()` from the trait (override when cap slugs differ).
- Custom list menus: `admin_list_mode()` + `admin_list_menu_config()` (see package `docs/admin-list-ui.md`).
- Inherited defaults: `admin_list_strings()`, `admin_list_columns()`, `list_column_cell()` (override keys or columns as needed).
- Core `edit.php` list by default from the trait, or set `admin_list_mode()` to `CUSTOM` (see package `docs/admin-list-ui.md`).

Register the CPT and admin from your service provider (one call when args live on the constants class):

```php
$admin->register();
```

`register()` schedules the CPT on `init` via `Constants::register_post_type()` and attaches admin hooks in the dashboard.

For call-site overrides or multiple CPTs, use `Post_Type::register( Constants::class, array( … ) )` and `register_hooks()` separately (see Acme Books example).

## 3. Concrete entity

Extend `Abstract_Entity`:

- `from_array()` / `set_data()` — map validated schema input to `$this->data`.
- `generate_title()` / `generate_slug()` — presentation for `wp_posts`.
- `to_list_snapshot()` — usually `array_intersect_key( $this->data, array_flip( Constants::list_snapshot_keys() ) )`.
- `get_searchable_meta()` — map document fields to meta keys from `searchable_meta_map()`.

Express field rules in metabox schema (`validation`, custom validators); admin save uses `MetaboxSchema\Validator` only.

## 4. Single schema source (recommended metabox path)

When using **codesoup/metabox-schema**, add `includes/book/metabox/schema.php` (or your entity path) as the **custom fields definition schema** — the single source of field definitions for that post type. Return the metabox-schema field array from that file; require it from admin; do not duplicate field definitions elsewhere. Metabox Schema consumes this array on the recommended integration path (Renderer for the edit screen, Validator on save).

## 5. Concrete admin (recommended metabox path)

Requires **codesoup/metabox-schema**. Extend `Abstract_Entity_Admin`:

- Inject `Plugin_Context_Interface` into `Abstract_Entity_Admin` (`new Book_Admin( $plugin )`).
- `get_metabox_schema()` — return the schema array from step 4.
- `build_entity_from_validated()` — `Book::from_array( $validated, [ 'post_id' => (int) ( $postarr['ID'] ?? 0 ) ] )`.
- Call `register_hooks()` from your service provider (uses WordPress `add_action` / `add_filter` inside the package).

Edit-screen rendering uses `MetaboxSchema\Renderer`; field sanitization and validation on save use `MetaboxSchema\Validator` (already wired in the abstract admin).

**Custom list UI:** extend `Abstract_Entity_Admin_List_Table` (pass `Constants::class` to the parent constructor; implement `get_query_args()` only), override `create_admin_list_table()` on your admin class, and configure constants (`admin_list_page_slug`, menu parent, capabilities, list strings/columns). Override individual files under `{plugin}/templates/admin-list/` when you need different markup — copy only the partials you change. Package docs: `docs/admin-list-ui.md`.

## 6. Repository

Extend `Abstract_Entity_Repository`:

- `get_entity_class()` / `get_constants_class()`.
- Use `find_for_list()` for admin tables (excerpt-first hydration by default).
- Use `save( $entity )` when REST or CLI creates/updates outside the classic post editor filter (admin save still sets content/excerpt in `wp_insert_post_data`).

## 7. Service provider

In your service provider:

- `add_action( 'init', … )` to register the CPT; call each admin's `register_hooks()`.
- REST controllers and queue processors depend on **repository + entity**, not raw JSON in `post_content`.

## 8. options vs Post Type Kit CPT

| Concern | Package |
|---------|---------|
| Global plugin settings, multi-tab options pages | `codesoup/options` |
| Repeatable domain records (books, licenses, deployments) | `codesoup/post-type-kit` CPT + entity |

Do not store site-wide configuration inside Post Type Kit JSON documents unless it is truly per-record data.