<?php
/**
 * Shared post-copy helpers.
 *
 * Small pieces of the "clone a post into its translation" flow that both the
 * editor meta box and the bulk translator need. Kept in one trait so the copy
 * behaviour stays identical across both entry points.
 *
 * Term copying is intentionally NOT shared: the meta box mirrors every taxonomy,
 * while the bulk flow copies category/tags but strips the Malay tag so the new
 * English post never re-enters the detection scan.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Trait MetTranslate_Post_Copy
 */
trait MetTranslate_Post_Copy {

	/**
	 * Copy the featured image from source to target.
	 *
	 * @param int  $source_id       Source post ID.
	 * @param int  $target_id       Target post ID.
	 * @param bool $delete_if_empty When true, remove the target thumbnail if the
	 *                              source has none (meta-box re-run behaviour).
	 * @return void
	 */
	protected function copy_featured_image( $source_id, $target_id, $delete_if_empty = false ) {
		$thumb_id = get_post_thumbnail_id( $source_id );
		if ( $thumb_id ) {
			set_post_thumbnail( $target_id, $thumb_id );
		} elseif ( $delete_if_empty ) {
			delete_post_thumbnail( $target_id );
		}
	}
}
