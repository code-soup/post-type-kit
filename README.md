# Post Type Kit

A set of abstract base classes that give WordPress custom post types a consistent data layer.

An **Entity** is a domain object for one post. A **Repository** loads, queries, saves and removes entities. An optional **Admin** class wires up the edit screen. You extend these in your plugin, so every post type is organized the same way.

Post Type Kit doesn't run on its own. It sits inside a host plugin and is built for WordPress plugin developers who want an organized, systematic and predictable workflow across multiple projects.

## Why Post Type Kit

Custom post types tend to grow differently in every plugin. Field reads end up in templates, queries get rebuilt in REST callbacks, and save logic gets scattered across hooks.

Post Type Kit moves that into one structure per post type:

- An **Entity** holds the post's data and as many getter methods as you need.
- A **Repository** handles finding, saving and removing, so you don't repeat `WP_Query` and `wp_insert_post()` code.
- An optional **Admin** class handles the metabox, validation and save cycle.
- Abstract methods define what each class must provide, so every post type follows the same contract.

## Install

```bash
composer require codesoup/post-type-kit
```

For admin forms (the typical Code Soup setup), add Metabox Schema:

```bash
composer require codesoup/post-type-kit codesoup/metabox-schema
```

If Composer cannot resolve `metabox-schema`, add its VCS repository:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/code-soup/metabox-schema.git"
        }
    ]
}

```

## Core concepts

| Class                                         | Role                                                                                                                                                                                                                                                                        |
| --------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Entity** (`Abstract_Entity`)                | A domain object for one post. It's built from a `WP_Post` and keeps its fields in a data array. Add your own getter methods to read data from it. It handles JSON encoding and decoding, domain validation, and generates the post title and slug. It does no database I/O. |
| **Repository** (`Abstract_Entity_Repository`) | `find_by_id()`, `find_for_list()`, `save()` and `remove()`. List queries run through `WP_Query`.                                                                                                                                                                            |
| **Admin** (`Abstract_Entity_Admin`)           | Optional. Registers the metabox, validates input and runs the save cycle. Requires Metabox Schema. Optional [custom admin list UI](docs/admin-list-ui.md) per post type.                                                                                                                                                                   |

Add methods to your Entity as the plugin grows. Templates, REST handlers, WP-CLI commands and cron jobs can then call the same Entity methods instead of parsing raw post data.

### What you implement

Each post type needs a few small classes that fill in the abstract parts:

- **Constants class** implementing `Entity_Constants_Interface` and using `Traits\Default_Entity_Constants`. It defines `POST_TYPE`, optionally `TEXT_DOMAIN` and `SCHEMA_VERSION`, `get_labels()`, `list_snapshot_keys()`, `searchable_meta_map()`, optional `post_type_capability_type()` / `post_type_extra_capabilities()`, optional `post_type_args()` / `post_type_labels()` partials for `register_post_type()`, and — for custom list UIs — `admin_list_mode()`, `admin_list_menu_config()`, optional `admin_list_back_url()` / `admin_list_show_search()`, plus overrides for `admin_list_strings()`, `admin_list_columns()`, or `list_column_cell()` when needed. Use `capability_edit_posts()`, `capability_list_posts()`, and `capability_delete_posts()` instead of hard-coded cap slugs. See [admin list UI](docs/admin-list-ui.md).
- **Entity** extending `Abstract_Entity`. It implements `from_array()`, `set_data()`, `generate_title()`, `generate_slug()`, `to_list_snapshot()` and `get_searchable_meta()`.
- **Repository** extending `Abstract_Entity_Repository`. It declares the entity and constants classes.
- **Admin** (optional) extending `Abstract_Entity_Admin`. It supplies the entity name, the metabox schema, and how to build an entity from validated input.

### How data is stored

`Repository::save()` writes three things:

| Destination    | Content                                                        | Use it for                                                      |
| -------------- | -------------------------------------------------------------- | --------------------------------------------------------------- |
| `post_content` | The full document as JSON, including a `schema_version`        | The complete record. Load it when you need everything.          |
| `post_excerpt` | A compact JSON snapshot of the smaller, frequently used fields | List screens and other views that don't need the full document. |
| `post_meta`    | The fields mapped in `searchable_meta_map()`                   | Filtering and sorting with `meta_query`.                        |

`Repository::save()` stores the title, slug, content and excerpt, then syncs searchable meta. Meta keys the entity doesn't provide are deleted.

### Loading data

- `find_by_id()` returns a fully hydrated entity from `post_content`. It returns `null` if the post doesn't exist or is a different post type.
- `find_for_list()` builds entities from the `post_excerpt` snapshot and falls back to `post_content` when the excerpt is empty. Pass `$full = true` to always load the full document.
- `find_for_list()` defaults to 20 posts, newest first, any status. It skips found-rows counting and the meta and term caches. Override any default through `$query_args`. Because found-rows counting is off, it returns no totals.
- `remove()` deletes a post only if it belongs to the Repository's post type.

## Usage

### With Metabox Schema (recommended)

Add [codesoup/metabox-schema](https://github.com/code-soup/metabox-schema). Your Admin class returns the field schema, and Metabox Schema renders, sanitizes and validates it. `Abstract_Entity_Admin` then:

- Registers the metabox and checks a nonce, user capability and autosave state.
- Validates input on `wp_insert_post_data` via Metabox Schema.
- Writes `post_content` and `post_excerpt` JSON and sets the title and slug when validation passes.
- Saves the post as a draft and shows the errors as an admin notice when validation fails.
- Syncs searchable meta on `save_post_{post_type}`.

### Without Metabox Schema

Skip `Abstract_Entity_Admin` and call `Repository::save()` from your own metabox, REST handler or any other code. The Entity and Repository handle `post_content` JSON, the excerpt snapshot and `post_meta` the same way.

### Document field schema (with metabox-schema 1.4+)

Keep one `metabox/schema.php` per post type as the **document** field map (not one schema per WordPress metabox). Point constants at the file with `METABOX_SCHEMA_PATH` and load via `metabox_schema()` (consumer pattern), or override `Abstract_Entity_Admin::get_metabox_schema()`. Hydrate entities with `MetaboxSchema\Schema::normalize()` in `set_data()` so stored JSON and admin validation share the same rules.

## Example plugin

[`example/acme-books/`](example/acme-books/) is a working host plugin that registers three post types: `acme_book`, `acme_author` and `acme_review`. See its [README](example/acme-books/README.md) and the [walkthrough](skills/wordpress-post-type-kit/references/minimal-plugin-example.md).

```
example/acme-books/
├── acme-books.php
├── includes/
│   ├── acme_book/
│   ├── acme_author/
│   └── acme_review/
└── providers/Acme_Books_Service_Provider.php
```

Plugin entry point: [`acme-books.php`](example/acme-books/acme-books.php).

Every `includes/<post_type>/` folder uses the same WordPress-style filenames (`acme_book` shown):

| File                                                                                   | Purpose                                                                                                               |
| -------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| [`class-constants.php`](example/acme-books/includes/acme_book/class-constants.php)   | `POST_TYPE`, `TEXT_DOMAIN`, labels for `register_post_type()`, excerpt snapshot keys, and the `post_meta` keys used in `meta_query`. |
| [`class-entity.php`](example/acme-books/includes/acme_book/class-entity.php)           | Extends `Abstract_Entity`. Holds the post type's getters and domain rules, and defines its list snapshot.             |
| [`class-admin.php`](example/acme-books/includes/acme_book/class-admin.php)             | Extends `Abstract_Entity_Admin`. Wires up the metabox and save cycle.                                                 |
| [`class-repository.php`](example/acme-books/includes/acme_book/class-repository.php) | Extends `Abstract_Entity_Repository`.                                                                                 |
| [`metabox/schema.php`](example/acme-books/includes/acme_book/metabox/schema.php)       | The custom fields for this post type.                                                                                 |

`acme_author` and `acme_review` use the same filenames.

[`Acme_Books_Service_Provider.php`](example/acme-books/providers/Acme_Books_Service_Provider.php) calls `Post_Type::register()` for each CPT and `Admin::register_hooks()`.

## Hooks and context

- `Abstract_Entity_Admin::register_hooks()` and `Entity_Admin_List_Controller::register_hooks()` call WordPress `add_action` / `add_filter` directly. Host plugins wire bootstrap the same way (see `example/acme-books/acme-books.php`); use your own deferred registrar only if you need one.
- `Plugin_Context_Interface` gives the Admin class your plugin's base path (`get_plugin_base_path()`) and text domain (`get_text_domain()`).

## Reference

Namespace: `CodeSoup\PostTypeKit` (Composer classmap autoload under `src/`, WordPress-style `class-*.php` filenames).

- `Post_Type` — register CPTs from a constants class (`register()`, `Constants::register_post_type()`)
- `Post_Type_Capabilities` — capability map helpers for string `capability_type`
- `Abstract_Entity`
- `Abstract_Entity_Repository`
- `Abstract_Entity_Admin` (requires Metabox Schema)
- `Admin\Abstract_Entity_Admin_List_Table`, `Admin\Entity_Admin_List_Controller`, `Admin\Admin_List_Menu_Config` ([admin list UI](docs/admin-list-ui.md)) — classes under `src/admin/`
- `Contracts\Entity_Constants_Interface`, `Contracts\Plugin_Context_Interface` — under `src/contracts/`
- `Traits\Default_Entity_Constants` (WordPress core list defaults, list copy, columns, cell rendering) — under `src/traits/`
Site-wide settings tabs belong in [codesoup/options](https://github.com/code-soup/options), not in Post Type Kit's post JSON.

## Development

```bash
composer install
composer lint
composer lint:phpcs
composer phpstan
composer test
composer test:coverage
```

GitHub Actions runs the same checks on every push and pull request.

## License

MIT. See [LICENSE](LICENSE).