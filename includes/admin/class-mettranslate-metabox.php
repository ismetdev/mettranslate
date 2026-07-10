<?php
/**
 * Editor meta box.
 *
 * Adds a MetTranslate box to the post editor. One button sends the post to
 * Gemini and creates (or updates) a linked Bahasa Melayu draft. The two posts
 * are linked both ways with post meta so Phase 4 can add hreflang. The four
 * Yoast SEO fields on the Malay post are left empty for manual completion.
 *
 * Follows the same admin-ajax + nonce + capability pattern as the Phase 2
 * "Test connection" button. No block-editor build tooling is used; the box is
 * a classic PHP meta box that still renders inside Gutenberg.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Metabox
 */
class MetTranslate_Metabox {

	/**
	 * AJAX action name (also used as the nonce action).
	 */
	const AJAX_ACTION = 'mettranslate_create_translation';

	/**
	 * Post type that gets the box. Posts only, per the project scope.
	 */
	const POST_TYPE = 'post';

	/**
	 * Link meta keys. Aliased from MetTranslate_Settings so there is one
	 * canonical value, while keeping this class's public API stable.
	 */
	const META_TRANSLATION_ID = MetTranslate_Settings::META_TRANSLATION_ID;
	const META_SOURCE_ID      = MetTranslate_Settings::META_SOURCE_ID;
	const META_LANG           = MetTranslate_Settings::META_LANG;
	const META_IS_TRANSLATION = MetTranslate_Settings::META_IS_TRANSLATION;

	/**
	 * Wire hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'handle_create' ) );
	}

	/**
	 * Register the link meta so it is sanitised and permission checked.
	 *
	 * @return void
	 */
	public function register_meta() {
		$int_args = array(
			'type'          => 'integer',
			'single'        => true,
			'show_in_rest'  => false,
			'auth_callback' => array( $this, 'can_edit_posts' ),
		);

		register_post_meta( self::POST_TYPE, self::META_TRANSLATION_ID, $int_args );
		register_post_meta( self::POST_TYPE, self::META_SOURCE_ID, $int_args );
		register_post_meta( self::POST_TYPE, self::META_IS_TRANSLATION, $int_args );

		register_post_meta(
			self::POST_TYPE,
			self::META_LANG,
			array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => false,
				'auth_callback' => array( $this, 'can_edit_posts' ),
			)
		);
	}

	/**
	 * Auth callback for the registered meta.
	 *
	 * @return bool
	 */
	public function can_edit_posts() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Register the meta box on the post editor sidebar.
	 *
	 * @return void
	 */
	public function register_box() {
		add_meta_box(
			'mettranslate-box',
			__( 'MetTranslate', 'mettranslate' ),
			array( $this, 'render_box' ),
			self::POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * Render the box. Prepares state, then includes the view.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function render_box( $post ) {
		$is_translation   = 1 === (int) get_post_meta( $post->ID, self::META_IS_TRANSLATION, true );
		$source_id        = (int) get_post_meta( $post->ID, self::META_SOURCE_ID, true );
		$translation_id   = (int) get_post_meta( $post->ID, self::META_TRANSLATION_ID, true );
		$source_post      = $source_id ? get_post( $source_id ) : null;
		$translation_post = $translation_id ? get_post( $translation_id ) : null;

		// A linked draft only counts if it still exists and is not trashed.
		if ( $translation_post && 'trash' === $translation_post->post_status ) {
			$translation_post = null;
		}

		$settings_enabled = 1 === (int) MetTranslate_Settings::get( 'enabled' );
		$has_key          = MetTranslate_Settings::engine_has_key();
		$settings_url     = admin_url( 'admin.php?page=mettranslate&tab=api' );

		require METTRANSLATE_PATH . 'includes/admin/views/metabox.php';
	}

	/**
	 * Enqueue the box script and style on the post editor only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		// Shared progress bar, reused from the Bulk Translation flow.
		wp_enqueue_style(
			'mettranslate-progress',
			METTRANSLATE_URL . 'assets/css/progress.css',
			array(),
			METTRANSLATE_VERSION
		);

		wp_enqueue_style(
			'mettranslate-metabox',
			METTRANSLATE_URL . 'assets/css/metabox.css',
			array( 'mettranslate-progress' ),
			METTRANSLATE_VERSION
		);

		wp_enqueue_script(
			'mettranslate-metabox',
			METTRANSLATE_URL . 'assets/js/metabox.js',
			array(),
			METTRANSLATE_VERSION,
			true
		);

		wp_localize_script(
			'mettranslate-metabox',
			'MetTranslateBox',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::AJAX_ACTION,
				'nonce'   => wp_create_nonce( self::AJAX_ACTION ),
				'i18n'    => array(
					'working'       => __( 'Translating, please wait…', 'mettranslate' ),
					'created'       => __( 'Malay draft ready', 'mettranslate' ),
					'failed'        => __( 'Translation failed', 'mettranslate' ),
					'network'       => __( 'Could not reach the server. Try again.', 'mettranslate' ),
					'statusLabel'   => __( 'Status:', 'mettranslate' ),
					'updateLabel'   => __( 'Update Malay draft', 'mettranslate' ),
					'confirmUpdate' => __( 'This replaces the Malay title, content, and excerpt. The Yoast SEO fields stay as they are. Continue?', 'mettranslate' ),
				),
			)
		);
	}

	/**
	 * AJAX: create or update the linked Malay draft.
	 *
	 * @return void
	 */
	public function handle_create() {
		check_ajax_referer( self::AJAX_ACTION, 'nonce' );

		$source_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		if ( ! $source_id || ! current_user_can( 'edit_post', $source_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'mettranslate' ) ), 403 );
		}

		$source = get_post( $source_id );
		if ( ! $source || self::POST_TYPE !== $source->post_type ) {
			wp_send_json_error( array( 'message' => __( 'This is not a translatable post.', 'mettranslate' ) ) );
		}

		// Guards.
		if ( 1 !== (int) MetTranslate_Settings::get( 'enabled' ) ) {
			wp_send_json_error( array( 'message' => __( 'Translation is turned off in MetTranslate settings.', 'mettranslate' ) ) );
		}
		if ( ! MetTranslate_Settings::engine_has_key() ) {
			wp_send_json_error( array( 'message' => __( 'Add an API key for the selected engine in MetTranslate settings first.', 'mettranslate' ) ) );
		}
		if ( 1 === (int) get_post_meta( $source_id, self::META_IS_TRANSLATION, true ) ) {
			wp_send_json_error( array( 'message' => __( 'This post is already a translation.', 'mettranslate' ) ) );
		}
		if ( 'auto-draft' === $source->post_status || '' === trim( $source->post_title . $source->post_content ) ) {
			wp_send_json_error( array( 'message' => __( 'Save the post first, then translate.', 'mettranslate' ) ) );
		}

		// Translate the parts. Title and content are the core; excerpt is optional.
		$title_bm = MetTranslate_Engine::translate( $source->post_title, array( 'max_output_tokens' => 256 ) );
		if ( is_wp_error( $title_bm ) ) {
			$this->send_translate_error( $title_bm );
		}

		$content_bm = '';
		if ( '' !== trim( (string) $source->post_content ) ) {
			$content_bm = MetTranslate_Engine::translate(
				$source->post_content,
				array(
					'max_output_tokens' => 8192,
					'timeout'           => 60,
				)
			);
			if ( is_wp_error( $content_bm ) ) {
				$this->send_translate_error( $content_bm );
			}
		}

		$excerpt_bm = '';
		if ( '' !== trim( (string) $source->post_excerpt ) ) {
			$excerpt_bm = MetTranslate_Engine::translate( $source->post_excerpt, array( 'max_output_tokens' => 512 ) );
			if ( is_wp_error( $excerpt_bm ) ) {
				$this->send_translate_error( $excerpt_bm );
			}
		}

		// Sanitise untrusted model output before saving.
		$title_bm   = sanitize_text_field( $title_bm );
		$content_bm = $content_bm ? wp_kses_post( $content_bm ) : '';
		$excerpt_bm = $excerpt_bm ? sanitize_text_field( $excerpt_bm ) : '';

		// Update the existing linked draft if there is one; else create.
		$existing_id = (int) get_post_meta( $source_id, self::META_TRANSLATION_ID, true );
		$existing    = $existing_id ? get_post( $existing_id ) : null;
		$is_update   = $existing && self::POST_TYPE === $existing->post_type && 'trash' !== $existing->post_status;

		$postarr = array(
			'post_title'   => $title_bm,
			'post_content' => $content_bm,
			'post_excerpt' => $excerpt_bm,
			'post_type'    => self::POST_TYPE,
		);

		if ( $is_update ) {
			// Keep the current status and slug. Do not touch the Yoast fields.
			$postarr['ID'] = $existing_id;
			$bm_id         = wp_update_post( wp_slash( $postarr ), true );
		} else {
			$postarr['post_status'] = 'draft';
			$postarr['post_author'] = get_current_user_id();
			$bm_id                  = wp_insert_post( wp_slash( $postarr ), true );
		}

		if ( is_wp_error( $bm_id ) || ! $bm_id ) {
			wp_send_json_error( array( 'message' => __( 'Could not save the Malay draft.', 'mettranslate' ) ) );
		}

		// Copy taxonomies (categories, tags) and the featured image.
		$this->copy_taxonomies( $source_id, $bm_id );
		$this->copy_featured_image( $source_id, $bm_id );

		// Link both ways.
		update_post_meta( $bm_id, self::META_SOURCE_ID, $source_id );
		update_post_meta( $bm_id, self::META_IS_TRANSLATION, 1 );
		update_post_meta( $bm_id, self::META_LANG, (string) MetTranslate_Settings::get( 'target_lang' ) );
		update_post_meta( $source_id, self::META_TRANSLATION_ID, (int) $bm_id );

		wp_send_json_success(
			array(
				'post_id'   => (int) $bm_id,
				'edit_link' => admin_url( 'post.php?post=' . (int) $bm_id . '&action=edit' ),
				'title'     => get_the_title( $bm_id ),
				'status'    => get_post_status( $bm_id ),
				'updated'   => (bool) $is_update,
			)
		);
	}

	/**
	 * Send a Gemini WP_Error back to the browser and stop.
	 *
	 * @param WP_Error $error Error from the client.
	 * @return void
	 */
	private function send_translate_error( $error ) {
		wp_send_json_error(
			array(
				'code'    => $error->get_error_code(),
				'message' => $error->get_error_message(),
			)
		);
	}

	/**
	 * Copy every taxonomy of the post type from source to target.
	 *
	 * @param int $source_id Source post id.
	 * @param int $target_id Target post id.
	 * @return void
	 */
	private function copy_taxonomies( $source_id, $target_id ) {
		$taxonomies = get_object_taxonomies( self::POST_TYPE );
		foreach ( $taxonomies as $taxonomy ) {
			$term_ids = wp_get_object_terms( $source_id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $term_ids ) ) {
				wp_set_object_terms( $target_id, $term_ids, $taxonomy );
			}
		}
	}

	/**
	 * Copy the featured image from source to target.
	 *
	 * @param int $source_id Source post id.
	 * @param int $target_id Target post id.
	 * @return void
	 */
	private function copy_featured_image( $source_id, $target_id ) {
		$thumb_id = get_post_thumbnail_id( $source_id );
		if ( $thumb_id ) {
			set_post_thumbnail( $target_id, $thumb_id );
		} else {
			delete_post_thumbnail( $target_id );
		}
	}
}
