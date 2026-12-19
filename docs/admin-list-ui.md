# Admin list UI

Post Type Kit post types can use the WordPress core list at `edit.php?post_type=…` or a **custom admin list page** with bundled table templates and hook points.

## Configuration (constants class)

Implement `Entity_Constants_Interface` and either:

- use `CodeSoup\PostTypeKit\Traits\Default_Admin_List_Constants` for the core list (default), or
- override the admin list methods for a custom page.

| Method | Purpose |
| --- | --- |
| `admin_list_mode()` | `Admin_List_Mode::WORDPRESS` (default) or `Admin_List_Mode::CUSTOM`. |
| `admin_list_page_slug()` | `admin.php?page=` slug when mode is `CUSTOM`. |
| `admin_list_menu_parent_slug()` | Parent menu slug for a submenu; `null` registers a top-level menu. |
| `admin_list_menu_title()` | Menu label; empty uses `post_type_plural` from `get_labels()`. |
| `admin_list_hide_wordpress_menu()` | When `true` (default), removes the core CPT list menu and redirects `load-edit.php`. |
| `CAPABILITY_LIST` | Capability for viewing the list (defaults to `edit_posts`; align with your CPT capability map). |

`CAPABILITY_EDIT` still governs metabox save; both respect WordPress `map_meta_cap`.

### Example: custom list under Settings

```php
use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;
use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;

final class Constants implements Entity_Constants_Interface {

	public const CAPABILITY_LIST = 'edit_books';

	public static function admin_list_mode(): string {
		return Admin_List_Mode::CUSTOM;
	}

	public static function admin_list_page_slug(): string {
		return 'acme-books-list';
	}

	public static function admin_list_menu_parent_slug(): ?string {
		return 'options-general.php';
	}

	public static function admin_list_menu_title(): string {
		return 'Books';
	}

	public static function admin_list_hide_wordpress_menu(): bool {
		return true;
	}

	// …searchable_meta_map(), list_snapshot_keys(), get_labels()…
}
```

Register the post type with `show_in_menu` pointing at the same parent when using a submenu, so edit screens highlight the correct menu entry.

## List table class

Extend `Abstract_Entity_Admin_List_Table` and implement query/column hooks. Use `Abstract_Entity_Repository::find_for_list()` in `get_query_args()` when loading entities from excerpt snapshots.

## Wiring in Admin

Override `Abstract_Entity_Admin::create_admin_list_table()` to return your list table when mode is `CUSTOM`. `register_hooks()` registers menu, redirect, and menu-highlight filters automatically.

```php
protected function create_admin_list_table(): ?Abstract_Entity_Admin_List_Table {
	if ( Admin_List_Mode::CUSTOM !== Constants::admin_list_mode() ) {
		return null;
	}
	return new Book_List_Table( $this->plugin );
}
```

## Templates and overrides

Default partials live in the package at `templates/admin-list/`:

- `page-header.php`, `search.php`, `table.php`, `table-headers.php`, `table-row.php`, `pagination.php`, `page-footer.php`

Override paths (first match wins):

1. `{your-plugin}/templates/admin-list/{template}.php`
2. Package templates

| Filter | Arguments | Purpose |
| --- | --- | --- |
| `post_type_kit_admin_list_template_paths` | `$paths`, `$template` | Reorder or add template directories. |
| `post_type_kit_admin_list_template_file` | `$file`, `$template` | Adjust resolved file path. |
| `post_type_kit_admin_list_render_template` | `$override`, `$template`, `$args`, `$file` | Return HTML string to replace a partial. |
| `post_type_kit_admin_list_posts_per_page` | `$per_page`, `$post_type` | Rows per page (default 20). |

Inject a custom renderer by passing `Admin_List_Template_Renderer_Interface` into the list table constructor (for tests or full replacement).

## Behaviour summary

When mode is `CUSTOM` and a list table is provided:

1. Registers an admin menu page (top-level or submenu) requiring `CAPABILITY_LIST`.
2. Optionally removes the core CPT list menu and redirects `edit.php?post_type=…` to the custom page.
3. Renders the list via your `Abstract_Entity_Admin_List_Table` subclass.
4. Highlights the custom menu item on post edit screens when a submenu parent is configured.