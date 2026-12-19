<?php
/**
 * Thrown when entity JSON encoding fails.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Exception;

/**
 * Runtime exception for wp_json_encode failures on entity payloads.
 */
class Json_Encode_Exception extends \RuntimeException {
}