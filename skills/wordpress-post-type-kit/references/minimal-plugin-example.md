# Minimal plugin example (book CPT)

Fictional **Acme Books** plugin (`example-plugin` text domain) with one Post Type Kit post type `acme_book`. Adjust namespaces to match your plugin.

## Constants (`class-constants.php`)

```php
<?php
declare( strict_types=1 );

namespace AcmeBooks\Book;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Traits\Default_Entity_Constants;

final class Constants implements Entity_Constants_Interface {

	use Default_Entity_Constants;

	public const TEXT_DOMAIN    = 'example-plugin';
	public const POST_TYPE      = 'acme_book';
	public const SCHEMA_VERSION = 1;

	public static function searchable_meta_map(): array {
		return array(
			'_acme_book_isbn' => 'isbn',
		);
	}

	public static function list_snapshot_keys(): array {
		return array( 'title', 'status' );
	}

	public static function get_labels(): array {
		return array(
			'post_type_singular' => __( 'Book', 'example-plugin' ),
			'post_type_plural'   => __( 'Books', 'example-plugin' ),
		);
	}
}
```

## Entity

```php
<?php
declare( strict_types=1 );

namespace AcmeBooks\Book;

use CodeSoup\PostTypeKit\Abstract_Entity;

final class Book extends Abstract_Entity {

	protected function get_constants_class(): string {
		return Constants::class;
	}

	public static function from_array( array $input, array $options = array() ): self {
		$book = new self();
		$book->set_post_id( (int) ( $options['post_id'] ?? 0 ) );
		$book->set_data( $input );
		return $book;
	}

	public function set_data( array $input ): void {
		$this->data = array(
			'title'  => sanitize_text_field( (string) ( $input['title'] ?? '' ) ),
			'isbn'   => sanitize_text_field( (string) ( $input['isbn'] ?? '' ) ),
			'status' => sanitize_key( (string) ( $input['status'] ?? 'draft' ) ),
		);
	}

	public function generate_title(): string {
		$title = (string) ( $this->data['title'] ?? '' );
		return '' !== $title ? $title : __( 'Untitled book', 'example-plugin' );
	}

	public function generate_slug(): string {
		return sanitize_title( $this->generate_title() );
	}

	public function to_list_snapshot(): array {
		return $this->pick_data_keys( Constants::list_snapshot_keys() );
	}

	public function get_searchable_meta(): array {
		$values = array();
		foreach ( Constants::searchable_meta_map() as $meta_key => $field_key ) {
			if ( isset( $this->data[ $field_key ] ) ) {
				$values[ $meta_key ] = $this->data[ $field_key ];
			}
		}
		return $values;
	}

	public function validate_domain(): void {
		if ( '' === ( $this->data['title'] ?? '' ) ) {
			$this->add_domain_error( 'title', __( 'Title is required.', 'example-plugin' ) );
		}
	}
}
```

## metabox/schema.php

Custom fields definition schema — single source of field definitions for this post type. On the recommended metabox-schema path, the same array feeds Renderer (edit screen) and Validator (save).

```php
<?php
declare( strict_types=1 );

return array(
	'title' => array(
		'type'       => 'input',
		'label'      => __( 'Title', 'example-plugin' ),
		'validation' => array( 'required' => true ),
	),
	'isbn' => array(
		'type'  => 'input',
		'label' => __( 'ISBN', 'example-plugin' ),
	),
	'status' => array(
		'type'    => 'select',
		'label'   => __( 'Status', 'example-plugin' ),
		'options' => array(
			'draft'     => __( 'Draft', 'example-plugin' ),
			'publish'   => __( 'Published', 'example-plugin' ),
		),
	),
);
```

## Admin

```php
<?php
declare( strict_types=1 );

namespace AcmeBooks\Book;

use CodeSoup\PostTypeKit\Abstract_Entity;
use CodeSoup\PostTypeKit\Abstract_Entity_Admin;
use CodeSoup\PostTypeKit\Contracts\Hook_Registrar_Interface;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

final class Book_Admin extends Abstract_Entity_Admin {

	protected function get_entity_name(): string {
		return 'book';
	}

	protected function get_constants_class(): string {
		return Constants::class;
	}

	protected function get_entity_class(): string {
		return Book::class;
	}

	protected function get_metabox_schema(): array {
		return require __DIR__ . '/metabox/schema.php';
	}

	protected function build_entity_from_validated( array $validated, array $postarr ): Abstract_Entity {
		return Book::from_array(
			$validated,
			array( 'post_id' => (int) ( $postarr['ID'] ?? 0 ) )
		);
	}
}
```

## Repository

```php
<?php
declare( strict_types=1 );

namespace AcmeBooks\Book;

use CodeSoup\PostTypeKit\Abstract_Entity_Repository;

final class Book_Repository extends Abstract_Entity_Repository {

	protected function get_entity_class(): string {
		return Book::class;
	}

	protected function get_constants_class(): string {
		return Constants::class;
	}
}
```

## Service provider sketch

```php
<?php
declare( strict_types=1 );

namespace AcmeBooks\Providers;

use AcmeBooks\Book\Book_Admin;
use AcmeBooks\Book\Constants;
use CodeSoup\PostTypeKit\Contracts\Hook_Registrar_Interface;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

final class Book_Service_Provider {

	public function __construct(
		private Hook_Registrar_Interface $hooks,
		private Plugin_Context_Interface $plugin,
		private Book_Admin $admin
	) {}

	public function register(): void {
		$this->hooks->add_action( 'init', array( $this, 'register_post_type' ) );
		$this->admin->register_hooks();
	}

	public function register_post_type(): void {
		$labels = Constants::get_labels();
		register_post_type(
			Constants::POST_TYPE,
			array(
				'label'        => $labels['post_type_plural'],
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => true,
				'supports'     => array( 'title' ),
			)
		);
	}
}
```

## Bootstrap

```php
$hooks  = new \CodeSoup\PostTypeKit\Support\Simple_Hook_Registrar();
$plugin = new \AcmeBooks\Core\Plugin_Context( __DIR__ );
$admin  = new \AcmeBooks\Book\Book_Admin( $hooks, $plugin );

( new \AcmeBooks\Providers\Book_Service_Provider( $hooks, $plugin, $admin ) )->register();

$hooks->register();
```

REST or CLI handlers receive `Book_Repository` and call `find_by_id()`, `find_for_list()`, or `save()` — not manual `json_decode` on `post_content`.