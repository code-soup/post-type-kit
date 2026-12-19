<?php
/**
 * Base domain entity stored as JSON in post_content.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Exception\Json_Encode_Exception;

defined( 'ABSPATH' ) || exit;

/**
 * Child classes implement mapping hooks and domain rules; no persistence I/O here.
 */
abstract class Abstract_Entity {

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
	 * Domain validation messages keyed by field.
	 *
	 * @var array<string, string>
	 */
	protected array $domain_errors = array();

	/**
	 * @return class-string<Entity_Constants_Interface>
	 */
	abstract protected function get_constants_class(): string;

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
	abstract public static function from_array( array $input, array $options = array() ): static;

	/**
	 * Human-readable post title.
	 */
	abstract public function generate_title(): string;

	/**
	 * Sanitized post_name.
	 */
	abstract public function generate_slug(): string;

	/**
	 * Subset of data for post_excerpt JSON list snapshots.
	 *
	 * @return array<string, mixed>
	 */
	abstract public function to_list_snapshot(): array;

	/**
	 * Meta projections for WP_Query (meta_key => scalar value).
	 *
	 * @return array<string, scalar>
	 */
	abstract public function get_searchable_meta(): array;

	/**
	 * Apply domain invariants after schema validation.
	 */
	abstract public function validate_domain(): void;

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
		$excerpt = trim( (string) $post->post_excerpt );

		if ( '' !== $excerpt ) {
			$snapshot = json_decode( $excerpt, true );
			if ( is_array( $snapshot ) ) {
				return static::from_array( $snapshot, array( 'post_id' => (int) $post->ID ) );
			}
		}

		return static::from_post( $post );
	}

	/**
	 * Decode excerpt JSON without loading post_content.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function decode_list_snapshot( \WP_Post $post ): ?array {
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
			throw new Json_Encode_Exception(
				sprintf( 'Failed to encode %s to JSON.', static::class )
			);
		}
		return $json;
	}

	public function to_list_snapshot_json(): string {
		$json = wp_json_encode( $this->to_list_snapshot(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false === $json ) {
			throw new Json_Encode_Exception(
				sprintf( 'Failed to encode list snapshot for %s.', static::class )
			);
		}
		return $json;
	}

	public function has_validation_errors(): bool {
		return ! empty( $this->domain_errors );
	}

	/**
	 * @return array<string, string>
	 */
	public function get_validation_errors(): array {
		return $this->domain_errors;
	}

	protected function add_domain_error( string $field, string $message ): void {
		$this->domain_errors[ $field ] = $message;
	}

	public function clear_domain_errors(): void {
		$this->domain_errors = array();
	}

	/**
	 * @param list<string> $keys
	 * @return array<string, mixed>
	 */
	protected function pick_data_keys( array $keys ): array {
		$result = array();
		foreach ( $keys as $key ) {
			if ( array_key_exists( $key, $this->data ) ) {
				$result[ $key ] = $this->data[ $key ];
			}
		}
		return $result;
	}

	protected function format_date_ymd( string $date ): string {
		$timestamp = strtotime( $date );
		if ( false === $timestamp ) {
			return '';
		}
		return gmdate( 'Y-m-d', $timestamp );
	}
}