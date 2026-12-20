<?php
/**
 * Base domain entity stored as JSON in post_content.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
defined( 'ABSPATH' ) || exit;

/**
 * Child classes implement mapping hooks and domain rules; no persistence I/O here.
 *
 * @phpstan-consistent-constructor
 */
abstract class Abstract_Entity {

	/**
	 * Override when the constants class is not `{namespace}\Constants`.
	 *
	 * @var class-string<Entity_Constants_Interface>|''
	 */
	protected const ENTITY_CONSTANTS_CLASS = '';

	/**
	 * @var int
	 */
	protected int $post_id = 0;

	/**
	 * Entity document fields (excluding schema_version).
	 *
	 * @var array<string, mixed>
	 */
	protected array $data = array();

	/**
	 * @return class-string<Entity_Constants_Interface>
	 */
	protected function get_constants_class(): string {
		if ( '' !== static::ENTITY_CONSTANTS_CLASS ) {
			return static::ENTITY_CONSTANTS_CLASS;
		}

		$candidate = self::resolve_module_namespace( static::class ) . '\\Constants';
		if ( ! class_exists( $candidate ) ) {
			throw new \LogicException(
				sprintf(
					'Define %s::ENTITY_CONSTANTS_CLASS or add class %s.',
					static::class,
					$candidate
				)
			);
		}

		return $candidate;
	}

	/**
	 * Hydrate internal state from a document fragment.
	 *
	 * @param array<string, mixed> $input Document fields.
	 */
	abstract public function set_data( array $input ): void;

	/**
	 * Create an instance from a document array.
	 *
	 * @param array<string, mixed> $input   Document fields.
	 * @param array<string, mixed> $options Optional context (e.g. post_id).
	 */
	public static function from_array( array $input, array $options = array() ): static {
		$entity = new static();
		$entity->set_post_id( (int) ( $options['post_id'] ?? 0 ) );
		$entity->set_data( $input );

		return $entity;
	}

	/**
	 * Human-readable post title.
	 */
	public function generate_title(): string {
		$key = $this->title_field_key();
		if ( '' !== $key && isset( $this->data[ $key ] ) ) {
			$title = trim( (string) $this->data[ $key ] );
			if ( '' !== $title ) {
				return $title;
			}
		}

		return $this->untitled_title();
	}

	/**
	 * Sanitized post_name.
	 */
	public function generate_slug(): string {
		return sanitize_title( $this->generate_title() );
	}

	/**
	 * Subset of data for post_excerpt JSON list snapshots.
	 *
	 * @return array<string, mixed>
	 */
	public function to_list_snapshot(): array {
		$constants = $this->get_constants_class();

		return array_intersect_key(
			$this->data,
			array_flip( $constants::list_snapshot_keys() )
		);
	}

	/**
	 * Meta projections for WP_Query (meta_key => scalar value).
	 *
	 * @return array<string, scalar>
	 */
	public function get_searchable_meta(): array {
		$constants = $this->get_constants_class();
		$values    = array();

		foreach ( $constants::searchable_meta_map() as $meta_key => $field_key ) {
			if ( ! isset( $this->data[ $field_key ] ) ) {
				continue;
			}

			$value = $this->data[ $field_key ];
			if ( is_scalar( $value ) ) {
				$values[ $meta_key ] = $value;
			}
		}

		return $values;
	}

	/**
	 * Document field used for {@see generate_title()} when present.
	 */
	protected function title_field_key(): string {
		return 'title';
	}

	/**
	 * Fallback post title when {@see title_field_key()} is empty.
	 */
	protected function untitled_title(): string {
		$labels = $this->get_constants_class()::get_labels();

		return sprintf(
			/* translators: %s: post type singular label. */
			__( 'Untitled %s', 'codesoup-post-type-kit' ),
			$labels['post_type_singular']
		);
	}

	/**
	 * Namespace of the CPT module (parent of the entity class).
	 */
	protected function resolve_entity_namespace(): string {
		return self::resolve_module_namespace( static::class );
	}

	/**
	 * Parent namespace for an Admin / Entity / Constants trio (e.g. `AcmeBooks\Book\Admin` → `AcmeBooks\Book`).
	 */
	public static function resolve_module_namespace( string $class ): string {
		$pos = strrpos( $class, '\\' );
		if ( false === $pos ) {
			return $class;
		}

		return substr( $class, 0, $pos );
	}

	/**
	 * Load full document from a WordPress post.
	 */
	public static function from_post( \WP_Post $post ): static {
		$content = trim( (string) $post->post_content );
		$data    = array();

		if ( '' !== $content ) {
			$decoded = json_decode( $content, true, 512 );
			if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
				$data = $decoded;
			}
		}

		unset( $data['schema_version'] );

		return static::from_array( $data, array( 'post_id' => (int) $post->ID ) );
	}

	/**
	 * Load list-oriented fields from post_excerpt when present; otherwise full document.
	 */
	public static function from_post_for_list( \WP_Post $post ): static {
		$snapshot = static::decode_list_snapshot( $post );
		if ( is_array( $snapshot ) ) {
			return static::from_array( $snapshot, array( 'post_id' => (int) $post->ID ) );
		}

		return static::from_post( $post );
	}

	/**
	 * Decode excerpt JSON without loading post_content.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function decode_list_snapshot( \WP_Post $post ): ?array {
		return self::decode_excerpt_json( $post );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function decode_list_snapshot_or_empty( \WP_Post $post ): array {
		$data = self::decode_excerpt_json( $post );

		return is_array( $data ) ? $data : array();
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private static function decode_excerpt_json( \WP_Post $post ): ?array {
		$excerpt = trim( (string) $post->post_excerpt );
		if ( '' === $excerpt ) {
			return null;
		}

		$data = json_decode( $excerpt, true );

		return is_array( $data ) ? $data : null;
	}

	public function get_post_id(): int {
		return $this->post_id;
	}

	public function set_post_id( int $id ): void {
		$this->post_id = $id;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_data(): array {
		return $this->data;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$constants_class = $this->get_constants_class();
		$version         = defined( $constants_class . '::SCHEMA_VERSION' )
			? $constants_class::SCHEMA_VERSION
			: 1;

		return array_merge(
			array(
				'schema_version' => $version,
			),
			$this->data
		);
	}

	public function to_json(): string {
		$json = wp_json_encode( $this->to_array(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false === $json ) {
			throw new \RuntimeException(
				sprintf( 'Failed to encode %s to JSON.', static::class )
			);
		}
		return $json;
	}

	public function to_list_snapshot_json(): string {
		$json = wp_json_encode( $this->to_list_snapshot(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false === $json ) {
			throw new \RuntimeException(
				sprintf( 'Failed to encode list snapshot for %s.', static::class )
			);
		}
		return $json;
	}
}