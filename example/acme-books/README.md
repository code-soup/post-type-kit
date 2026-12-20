# Acme Books example

[`acme-books.php`](acme-books.php) boots the plugin. [`providers/Acme_Books_Service_Provider.php`](providers/Acme_Books_Service_Provider.php) calls `Post_Type::register()` for three CPTs. Copy the tree into a plugin that autoloads these classes and requires `codesoup/metabox-schema`.

| Folder | Post type | `schema.php` custom fields |
|--------|-----------|----------------------------|
| [`includes/acme_book/`](includes/acme_book/) | `acme_book` | `title`, `isbn`, `status`. `post_meta` `_acme_book_isbn` for `meta_query`. |
| [`includes/acme_author/`](includes/acme_author/) | `acme_author` | `name`, `country`, `bio`. `post_meta` `_acme_author_country` for `meta_query`. |
| [`includes/acme_review/`](includes/acme_review/) | `acme_review` | `headline`, `rating`, `body`, `book_post_id`. `post_meta` `_acme_review_book_id` for `meta_query`. |

Each `includes/<post_type>/` folder uses the same filenames (`acme_book` shown):

| File | What it does |
|------|----------------|
| [`class-constants.php`](includes/acme_book/class-constants.php) | `POST_TYPE`, `TEXT_DOMAIN`, labels for `register_post_type()`. Excerpt list keys. `post_meta` keys for `meta_query`. List UI strings/columns when using a custom admin list. |
| [`class-entity.php`](includes/acme_book/class-entity.php) | Extends `Abstract_Entity`. Reads and writes `post_content` JSON; `to_list_snapshot()` is the excerpt list JSON. |
| [`class-admin.php`](includes/acme_book/class-admin.php) | Extends `Abstract_Entity_Admin`. Metabox Schema render/validate and save-cycle hooks. |
| [`class-repository.php`](includes/acme_book/class-repository.php) | Extends `Abstract_Entity_Repository`. Query, save, and delete. |
| [`metabox/schema.php`](includes/acme_book/metabox/schema.php) | Custom fields for this post type. |

Same filenames under [`includes/acme_author/`](includes/acme_author/) and [`includes/acme_review/`](includes/acme_review/).
