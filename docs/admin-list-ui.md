# Admin list UI

Post Type Kit post types can use the WordPress core list at `edit.php?post_type=…` or a **custom admin list page** with bundled table templates and hook points.

## Configuration (constants class)

Implement `Entity_Constants_Interface` and use `CodeSoup\PostTypeKit\Traits\Default_Entity_Constants` for the core `edit.php` list (default). Override admin list methods when you need a custom page.

| Method | Purpose |
| --- | --- |
| `admin_list_mode()` | `Admin_List_Mode::WORDPRESS` (default) or `Admin_List_Mode::CUSTOM`. |
| `admin_list_menu_config()` | When mode is `CUSTOM`: `page_slug`, optional `parent_slug`, `page_title`, `menu_title`, `icon`, `position`, `parent_shell`, `redirect_from`, `hide_core_menu`. See below. |
| `capability_list_posts()` | Capability for viewing the list (trait default: `edit_{plural}` from `post_type_capability_type()`). |
| `admin_list_strings()` | Translatable copy for bundled list partials (already translated; passed to templates as `$strings`). |
| `admin_list_columns()` | Column id => header label for the custom list table. |
| `list_column_cell()` | Per-column HTML (default: `title` links to the edit screen; other columns read the excerpt snapshot key matching the column id). |

### `admin_list_menu_config()` keys

| Key | Purpose |
| --- | --- |
| `page_slug` | Required. `admin.php?page=` slug for the custom list. |
| `parent_slug` | `null` or omit for a **top-level** menu; otherwise submenu under this parent slug. |
| `page_title` | `add_menu_page()` first argument; empty uses `post_type_plural`. |
| `menu_title` | Sidebar label; empty uses `post_type_plural`. |
| `icon` | Dashicon for a top-level list menu (default `dashicons-admin-post`). |
| `position` | Menu position for top-level (default `26` in the controller). |
| `parent_shell` | Optional `{ menu_title, page_title?, icon?, position? }` to register an empty top-level parent (plugin dashboard). |
| `redirect_from` | Top-level slug that runs an early redirect; defaults to `parent_slug` when `parent_shell` is set. Use `false` to disable. |
| `shell_redirect_page` | When set, the shell slug redirects here (`admin.php?page=`) instead of the custom list. |
| `hide_core_menu` | When `true` (default), hides `edit.php?post_type=…` and redirects `load-edit.php`. |
| `show_search` | When `false`, skips the bundled `search.php` partial on the custom list page (default `true`). |
| `collapse_top_level_submenu` | When `true` (default), removes the duplicate top-level submenu so a lone menu row shows. Set `false` when other post types use this `page_slug` as `show_in_menu`; PTK registers the top-level list at `admin_menu` priority 9 and normalizes submenu order at 100 so the custom list appears before CPT children. |

Override `admin_list_back_url()` for the list header back button URL; empty hides it. Label comes from `admin_list_strings()['back_to_dashboard']`.

Legacy alias: `parent_menu` in the array is accepted as `parent_shell`.

Example (submenu under a plugin dashboard):

```php
public static function admin_list_menu_config(): array {
	return array(
		'page_slug'    => 'my-plugin-items',
		'parent_slug'  => 'my-plugin',
		'menu_title'   => __( 'All items', 'my-plugin' ),
		'parent_shell' => array(
			'page_title' => __( 'My Plugin', 'my-plugin' ),
			'menu_title' => 'My Plugin',
			'icon'       => 'dashicons-admin-generic',
			'position'   => 80,
		),
	);
}
```

In your plugin `class-constants.php`, implement the interface and `use Default_Entity_Constants`. Override `admin_list_strings()`, columns, or `list_column_cell()` with **literal** text domains in every `__()` call (e.g. `'acme-books'`). When a column id differs from its snapshot key, override protected `admin_list_column_snapshot_key_overrides()` in the constants class. Package defaults use `'codesoup-post-type-kit'`. Bundled templates never call `__()` — all i18n stays in the constants class.

`capability_edit_posts()` governs metabox save and meta sync; registration uses `map_meta_cap => true`.

### Example: custom list under Settings

```php
use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;
use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Traits\Default_Entity_Constants;

final class Constants implements Entity_Constants_Interface {

	use Default_Entity_Constants;

	public static function admin_list_mode(): string {
		return Admin_List_Mode::CUSTOM;
	}

	public static function admin_list_menu_config(): array {
		return array(
			'page_slug'   => 'acme-books-list',
			'parent_slug' => 'options-general.php',
			'menu_title'  => __( 'Books', 'acme-books' ),
		);
	}
}
```

## List table

Extend `Abstract_Entity_Admin_List_Table`, pass your constants class to the parent constructor, and implement `get_query_args()` only. Column labels and cell HTML come from the constants class (`admin_list_columns()`, `list_column_cell()`). Use `Abstract_Entity_Repository::find_for_list()` in `get_query_args()` when loading entities from excerpt snapshots.

```php
final class Book_List_Table extends Abstract_Entity_Admin_List_Table {

	public function __construct( Plugin_Context_Interface $plugin ) {
		parent::__construct( $plugin, Constants::class );
	}

	protected function get_query_args( int $paged, int $per_page ): array {
		return array(
			'post_type'      => Constants::POST_TYPE,
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'post_status'    => 'any',
		);
	}
}
```

Override `Abstract_Entity_Admin::create_admin_list_table()` to return your list table when mode is `CUSTOM`. `register_hooks()` registers menu, redirect, and menu-highlight filters automatically.

## Templates

Bundled under `codesoup/post-type-kit/templates/admin-list/`:

- `page-header.php`, `search.php`, `table.php`, `table-headers.php`, `table-row.php`, `pagination.php`, `page-footer.php`

Override resolution order:

1. `{your-plugin}/templates/admin-list/{template}.php` — e.g. override `page-header.php` alone.
2. Package templates.

Inject a custom renderer by passing `Admin_List_Template_Renderer_Interface` into the list table constructor (for tests or full replacement).

## What Post Type Kit registers for you

When `admin_list_mode()` is `CUSTOM` and `page_slug` is set:

1. Optional empty parent menu from `parent_shell`.
2. Custom list page (top-level or submenu) requiring `capability_list_posts()`, with your `icon` / `position` when applicable.
3. For a **submenu** list, `show_in_menu` on the CPT points at `page_slug`; for a **top-level** list it stays `false` so WordPress does not add `edit.php?post_type=…` under the custom page.
4. Optionally removes the core CPT list menu and redirects `edit.php?post_type=…` to the custom page.
5. Optional early redirect from `redirect_from` (or parent slug when `parent_shell` is used).
6. `parent_file` / `submenu_file` filters so post list, edit, and new screens highlight the custom menu (top-level uses `page_slug` as the parent).
7. Renders the list via your `Abstract_Entity_Admin_List_Table` subclass.
