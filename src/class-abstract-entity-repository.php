<?php
/**
 * Persists Post Type Kit entities to wp_posts and post meta.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Subclasses declare entity and constants classes.
 */
abstract class Abstract_Entity_Repository {

	/**
	 * @var \WP_Query
	 */
	protected \WP_Query $query;

	public function __construct( ?\WP_Query $query = null ) {
		$this->query = $query ?? new \WP_Query();
	}

	/**
	 * @return class-string<Abstract_Entity>
	 */
	abstract protected function get_entity_class(): string;

	/**
	 * @return class-string<Entity_Constants_Interface>
	 */
	abstract protected function get_constants_class(): string;

	public function find_by_id( int $id ): ?Abstract_Entity {
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		$constants = $this->get_constants_class();
		if ( $constants::POST_TYPE !== $post->post_type ) {
			return null;
		}

		$class = $this->get_entity_class();
		return $class::from_post( $post );
	}

	/**
	 * Query posts for admin list screens; hydrates via excerpt-first helper by default.
	 *
	 * @param array<string, mixed> $query_args WP_Query arguments merged over defaults.
	 * @param bool                 $full       When true, hydrate from full post_content.
	 * @return list<Abstract_Entity>
	 */
	public function find_for_list( array $query_args = array(), bool $full = false ): array {
		$constants = $this->get_constants_class();
		$defaults  = array(
			'post_type'              => $constants::POST_TYPE,
			'post_status'            => 'any',
			'posts_per_page'         => 20,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'orderby'                => 'date',
			'order'                  => 'DESC',
		);

		$posts = $this->query->query( array_merge( $defaults, $query_args ) );
		if ( ! is_array( $posts ) ) {
			return array();
		}

		$class    = $this->get_entity_class();
		$entities = array();

		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$entities[] = $full ? $class::from_post( $post ) : $class::from_post_for_list( $post );
		}

		return $entities;
	}

	/**
	 * Save entity: post fields, full JSON content, excerpt snapshot, searchable meta.
	 *
	 * @param array<string, mixed> $post_overrides Optional wp_insert_post / wp_update_post fields.
	 * @return int|\WP_Error Post ID on success.
	 */
	public function save( Abstract_Entity $entity, array $post_overrides = array() ) {
		$constants = $this->get_constants_class();
		$post_id   = $entity->get_post_id();

		$postarr = array_merge(
			array(
				'post_type'    => $constants::POST_TYPE,
				'post_title'   => $entity->generate_title(),
				'post_name'    => $entity->generate_slug(),
				'post_content' => $entity->to_json(),
				'post_excerpt' => $entity->to_list_snapshot_json(),
			),
			$post_overrides
		);

		if ( $post_id > 0 ) {
			$postarr['ID'] = $post_id;
			$result        = wp_update_post( $postarr, true );
		} else {
			$result = wp_insert_post( $postarr, true );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$post_id = (int) $result;
		$entity->set_post_id( $post_id );

		$this->sync_searchable_meta( $post_id, $entity );

		return $post_id;
	}

	public function remove( int $post_id, bool $force_delete = false ): bool {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		$constants = $this->get_constants_class();
		if ( $constants::POST_TYPE !== $post->post_type ) {
			return false;
		}

		$deleted = wp_delete_post( $post_id, $force_delete );
		return $deleted instanceof \WP_Post;
	}

	protected function sync_searchable_meta( int $post_id, Abstract_Entity $entity ): void {
		$constants = $this->get_constants_class();
		$map       = $constants::searchable_meta_map();
		$values    = $entity->get_searchable_meta();

		foreach ( $map as $meta_key => $field_key ) {
			if ( array_key_exists( $field_key, $values ) ) {
				update_post_meta( $post_id, $meta_key, $values[ $field_key ] );
				continue;
			}

			if ( array_key_exists( $meta_key, $values ) ) {
				update_post_meta( $post_id, $meta_key, $values[ $meta_key ] );
				continue;
			}

			delete_post_meta( $post_id, $meta_key );
		}
	}
}