<?php
/**
 * Base constants class with package-default admin list copy.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Traits\Default_Admin_List_Constants;
use CodeSoup\PostTypeKit\Traits\Default_Entity_Constants;

defined( 'ABSPATH' ) || exit;

/**
 * Extend in plugins: override label, list string, or column methods with your plugin text domain literals.
 */
abstract class Abstract_Entity_Constants implements Entity_Constants_Interface {

	use Default_Admin_List_Constants;
	use Default_Entity_Constants;

	public const TEXT_DOMAIN = 'codesoup-post-type-kit';

	abstract public static function searchable_meta_map(): array;

	abstract public static function list_snapshot_keys(): array;

	abstract public static function get_labels(): array;
}