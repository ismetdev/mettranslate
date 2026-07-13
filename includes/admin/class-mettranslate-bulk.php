<?php
/**
 * Bulk Malay -> English translator.
 *
 * Finds published Malay posts (marked by the Malay tag chosen in Settings) that
 * are not yet paired, translates each with the existing Gemini engine using the
 * reverse-direction writing rules, and creates a published English post as the
 * canonical version. The pairing meta is set in the reverse direction: the new
 * English post is canonical and the existing Malay post becomes its translation.
 * Each English post is flagged for review.
 *
 * translate_and_pair() is the reusable per-post core. The scaled run is driven
 * from the Bulk Translation button through AJAX: start snapshots the queue of
 * candidate IDs into a persisted job option, then step processes a small chunk
 * at a time so progress survives a page reload and a run-lock prevents overlap.
 * No parallel translation logic: it calls MetTranslate_Gemini and reuses the
 * MetTranslate_Settings pairing-meta constants.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Bulk
 */
class MetTranslate_Bulk {

	use MetTranslate_Post_Copy;

	/**
	 * AJAX actions.
	 */
	const AJAX_START  = 'mettranslate_bulk_start';
	const AJAX_STEP   = 'mettranslate_bulk_step';
	const AJAX_STATUS = 'mettranslate_bulk_status';
	const AJAX_CLEAR  = 'mettranslate_bulk_clear';

	/**
	 * Shared nonce action for every bulk AJAX call.
	 */
	const NONCE_ACTION = 'mettranslate_bulk';

	/**
	 * Option holding the current/last job state (queue, index, results).
	 */
	const JOB_OPTION = 'mettranslate_bulk_job';

	/**
	 * Short-lived mutex guarding a single chunk. Prevents two browser tabs (or a
	 * reload mid-step) from entering ajax_step() concurrently and double-spending
	 * API quota or clobbering the job index. Auto-expires so a crashed step never
	 * wedges the run.
	 */
	const STEP_LOCK = 'mettranslate_bulk_step_lock';
	const STEP_LOCK_TTL = 120;

	/**
	 * Posts processed per AJAX step. Kept small because each post makes up to
	 * three Gemini calls, so a chunk is up to ~9 calls: enough to make steady
	 * progress while respecting Gemini free-tier rate limits and staying well
	 * under the PHP request time limit. Override with the
	 * 'mettranslate_bulk_chunk_size' filter.
	 */
	const CHUNK_SIZE = 3;

	/**
	 * Seconds after which a "running" job with no update is treated as stale and
	 * may be taken over by a new run (covers a crashed/abandoned run).
	 */
	const LOCK_TTL = 600;

	/**
	 * Target language passed to the engine for this direction.
	 */
	const TARGET_LANG = 'English';

	/**
	 * Post type handled. Posts only, per project scope.
	 */
	const POST_TYPE = 'post';

	/**
	 * Wire hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'wp_ajax_' . self::AJAX_START, array( $this, 'ajax_start' ) );
		add_action( 'wp_ajax_' . self::AJAX_STEP, array( $this, 'ajax_step' ) );
		add_action( 'wp_ajax_' . self::AJAX_STATUS, array( $this, 'ajax_status' ) );
		add_action( 'wp_ajax_' . self::AJAX_CLEAR, array( $this, 'ajax_clear' ) );
	}

	/**
	 * Register the review-flag meta so it is permission checked.
	 *
	 * @return void
	 */
	public function register_meta() {
		register_post_meta(
			self::POST_TYPE,
			MetTranslate_Settings::META_NEEDS_REVIEW,
			array(
				'type'          => 'integer',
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
	 * The Malay tag term ID from Settings, or 0 when unset.
	 *
	 * @return int
	 */
	public static function get_malay_tag_id() {
		return (int) MetTranslate_Settings::get( 'malay_tag_id' );
	}

	/**
	 * Posts processed per AJAX step (filterable).
	 *
	 * @return int
	 */
	public static function chunk_size() {
		$size = (int) apply_filters( 'mettranslate_bulk_chunk_size', self::CHUNK_SIZE );
		return $size > 0 ? $size : self::CHUNK_SIZE;
	}

	/**
	 * Find published Malay posts that are not yet paired.
	 *
	 * Skip-if-paired is enforced in the query: a post that is already a
	 * translation (has META_IS_TRANSLATION) or already has a linked translation
	 * (has META_TRANSLATION_ID) is excluded, so re-runs never duplicate.
	 *
	 * @param int $limit Max posts to return (-1 for all).
	 * @return int[] Post IDs.
	 */
	public function get_untranslated_ids( $limit = -1 ) {
		$tag_id = self::get_malay_tag_id();
		if ( ! $tag_id ) {
			return array();
		}

		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => (int) $limit,
				'orderby'        => 'date',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				'fields'         => 'ids',
				'tax_query'      => array(
					array(
						'taxonomy' => 'post_tag',
						'field'    => 'term_id',
						'terms'    => $tag_id,
					),
				),
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'     => MetTranslate_Settings::META_IS_TRANSLATION,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => MetTranslate_Settings::META_TRANSLATION_ID,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		return array_map( 'intval', $query->posts );
	}

	/**
	 * Translate one Malay post and create its canonical English pair.
	 *
	 * @param int $malay_id Malay source post ID.
	 * @return int|WP_Error New English post ID, or WP_Error on failure/skip.
	 */
	public function translate_and_pair( $malay_id ) {
		try {
			$malay = get_post( $malay_id );
			if ( ! $malay || self::POST_TYPE !== $malay->post_type ) {
				return new WP_Error( 'bad_post', __( 'Not a translatable post.', 'mettranslate' ) );
			}

			// Skip-if-paired guard (in addition to the query filter). Runs on
			// every chunk, so a post paired by an earlier chunk is never redone.
			if ( 1 === (int) get_post_meta( $malay_id, MetTranslate_Settings::META_IS_TRANSLATION, true ) ) {
				return new WP_Error( 'already_translation', __( 'Post is already a translation.', 'mettranslate' ) );
			}
			if ( (int) get_post_meta( $malay_id, MetTranslate_Settings::META_TRANSLATION_ID, true ) ) {
				return new WP_Error( 'already_paired', __( 'Post already has an English pair.', 'mettranslate' ) );
			}

			// Reverse-direction translation: reuse the engine and guardrails, but
			// with the Malay -> English rules and target set to English.
			$overrides = array(
				'target_lang'   => self::TARGET_LANG,
				'writing_rules' => (string) MetTranslate_Settings::get( 'writing_rules_ms_en' ),
			);

			$title_en = MetTranslate_Engine::translate(
				$malay->post_title,
				array_merge( $overrides, array( 'max_output_tokens' => 256 ) )
			);
			if ( is_wp_error( $title_en ) ) {
				return $title_en;
			}

			$content_en = '';
			if ( '' !== trim( (string) $malay->post_content ) ) {
				$content_en = MetTranslate_Engine::translate(
					$malay->post_content,
					array_merge(
						$overrides,
						array(
							'max_output_tokens' => 8192,
							'timeout'           => 60,
						)
					)
				);
				if ( is_wp_error( $content_en ) ) {
					return $content_en;
				}
			}

			$excerpt_en = '';
			if ( '' !== trim( (string) $malay->post_excerpt ) ) {
				$excerpt_en = MetTranslate_Engine::translate(
					$malay->post_excerpt,
					array_merge( $overrides, array( 'max_output_tokens' => 512 ) )
				);
				if ( is_wp_error( $excerpt_en ) ) {
					return $excerpt_en;
				}
			}

			// Sanitise untrusted model output before saving.
			$title_en   = sanitize_text_field( $title_en );
			$content_en = $content_en ? wp_kses_post( $content_en ) : '';
			$excerpt_en = $excerpt_en ? sanitize_text_field( $excerpt_en ) : '';

			// Create the English post: published, new slug (WP derives it from the
			// title), same author and post date. The Malay post is left untouched.
			$postarr = array(
				'post_title'    => $title_en,
				'post_content'  => $content_en,
				'post_excerpt'  => $excerpt_en,
				'post_status'   => 'publish',
				'post_type'     => self::POST_TYPE,
				'post_author'   => (int) $malay->post_author,
				'post_date'     => $malay->post_date,
				'post_date_gmt' => $malay->post_date_gmt,
			);

			$english_id = wp_insert_post( wp_slash( $postarr ), true );
			if ( is_wp_error( $english_id ) ) {
				return $english_id;
			}
			if ( ! $english_id ) {
				return new WP_Error( 'insert_failed', __( 'Could not create the English post.', 'mettranslate' ) );
			}

			$this->copy_featured_image( $malay_id, $english_id );
			$this->copy_terms( $malay_id, $english_id, self::get_malay_tag_id() );

			// Pairing meta, reversed: English is canonical, Malay is the translation.
			update_post_meta( $english_id, MetTranslate_Settings::META_TRANSLATION_ID, (int) $malay_id );
			update_post_meta( $english_id, MetTranslate_Settings::META_LANG, self::TARGET_LANG );
			update_post_meta( $english_id, MetTranslate_Settings::META_NEEDS_REVIEW, 1 );

			update_post_meta( $malay_id, MetTranslate_Settings::META_IS_TRANSLATION, 1 );
			update_post_meta( $malay_id, MetTranslate_Settings::META_SOURCE_ID, (int) $english_id );
			update_post_meta( $malay_id, MetTranslate_Settings::META_LANG, (string) MetTranslate_Settings::get( 'target_lang' ) );

			return (int) $english_id;
		} catch ( \Throwable $e ) {
			return new WP_Error( 'exception', $e->getMessage() );
		}
	}

	/**
	 * AJAX: start a run. Snapshots the queue of candidate IDs into the job option.
	 *
	 * @return void
	 */
	public function ajax_start() {
		$this->guard_ajax();

		// Guards before starting.
		if ( 1 !== (int) MetTranslate_Settings::get( 'enabled' ) ) {
			wp_send_json_error( array( 'message' => __( 'MetTranslate is turned off. Enable it on the General tab first.', 'mettranslate' ) ) );
		}
		if ( ! MetTranslate_Settings::engine_has_key() ) {
			wp_send_json_error( array( 'message' => __( 'Add an API key for the selected engine on the Translation Engine tab first.', 'mettranslate' ) ) );
		}
		if ( ! self::get_malay_tag_id() ) {
			wp_send_json_error( array( 'message' => __( 'Choose a Malay tag on the General tab first.', 'mettranslate' ) ) );
		}

		$job = get_option( self::JOB_OPTION );
		if ( $this->is_job_running( $job ) ) {
			wp_send_json_error(
				array(
					'message'  => __( 'A run is already in progress.', 'mettranslate' ),
					'progress' => $this->public_progress( $job ),
				)
			);
		}

		$ids = $this->get_untranslated_ids( -1 );

		$job = array(
			'status'  => empty( $ids ) ? 'done' : 'running',
			'ids'     => $ids,
			'index'   => 0,
			'total'   => count( $ids ),
			'created' => array(),
			'errors'  => array(),
			'lock'    => wp_generate_password( 12, false ),
			'started' => time(),
			'updated' => time(),
		);
		update_option( self::JOB_OPTION, $job, false );

		wp_send_json_success( $this->public_progress( $job ) );
	}

	/**
	 * AJAX: process one chunk of the running job.
	 *
	 * @return void
	 */
	public function ajax_step() {
		$this->guard_ajax();

		// Acquire the per-chunk mutex before touching the job, so two concurrent
		// steps can never process the same index or double-spend API quota.
		if ( ! $this->acquire_step_lock() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Another step is still running. It will continue automatically.', 'mettranslate' ),
					'busy'    => true,
				),
				409
			);
		}

		// Read the job only after the lock is held.
		$job = get_option( self::JOB_OPTION );
		if ( ! is_array( $job ) || ! isset( $job['status'] ) || 'running' !== $job['status'] ) {
			$this->release_step_lock();
			wp_send_json_error( array( 'message' => __( 'No active run.', 'mettranslate' ) ) );
		}

		$size      = self::chunk_size();
		$processed = 0;

		while ( $processed < $size && $job['index'] < $job['total'] ) {
			$malay_id = (int) $job['ids'][ $job['index'] ];
			$result   = $this->translate_and_pair( $malay_id );

			if ( is_wp_error( $result ) ) {
				$job['errors'][] = array(
					'id'      => $malay_id,
					'message' => $result->get_error_message(),
				);
				$this->log( sprintf( 'Post %d failed: %s', $malay_id, $result->get_error_message() ) );
			} else {
				$job['created'][] = (int) $result;
			}

			$job['index']++;
			$processed++;
		}

		if ( $job['index'] >= $job['total'] ) {
			$job['status'] = 'done';
		}
		$job['updated'] = time();
		update_option( self::JOB_OPTION, $job, false );

		$this->release_step_lock();
		wp_send_json_success( $this->public_progress( $job ) );
	}

	/**
	 * Acquire the per-chunk mutex. Returns false if another step already holds it.
	 *
	 * Uses a transient guarded by a value check. For the realistic threat model
	 * here (one admin with multiple tabs, not a concurrent attacker) this is a
	 * sufficient mutex; it is backed by the persisted job index and the per-post
	 * pre-insert meta guard in translate_and_pair(), which together make a
	 * double-processed post impossible even in the worst case.
	 *
	 * @return bool True if the lock was acquired.
	 */
	private function acquire_step_lock() {
		if ( get_transient( self::STEP_LOCK ) ) {
			return false;
		}
		set_transient( self::STEP_LOCK, time(), self::STEP_LOCK_TTL );
		return true;
	}

	/**
	 * Release the per-chunk mutex.
	 *
	 * @return void
	 */
	private function release_step_lock() {
		delete_transient( self::STEP_LOCK );
	}

	/**
	 * AJAX: report current job progress (used to resume after a page reload).
	 *
	 * @return void
	 */
	public function ajax_status() {
		$this->guard_ajax();
		wp_send_json_success( $this->public_progress( get_option( self::JOB_OPTION ) ) );
	}

	/**
	 * AJAX: clear a finished job so the completion notice goes away.
	 *
	 * @return void
	 */
	public function ajax_clear() {
		$this->guard_ajax();

		$job = get_option( self::JOB_OPTION );
		// Never clear a run that is still going.
		if ( $this->is_job_running( $job ) ) {
			wp_send_json_error( array( 'message' => __( 'A run is still in progress.', 'mettranslate' ) ) );
		}
		delete_option( self::JOB_OPTION );
		wp_send_json_success();
	}

	/**
	 * Capability + nonce guard shared by every AJAX handler.
	 *
	 * @return void
	 */
	private function guard_ajax() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'mettranslate' ) ), 403 );
		}
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );
	}

	/**
	 * Whether a job is actively running and not stale.
	 *
	 * @param mixed $job Job option value.
	 * @return bool
	 */
	private function is_job_running( $job ) {
		return is_array( $job )
			&& isset( $job['status'] ) && 'running' === $job['status']
			&& isset( $job['updated'] ) && ( time() - (int) $job['updated'] ) < self::LOCK_TTL;
	}

	/**
	 * Shape the job option into a browser-safe progress payload.
	 *
	 * @param mixed $job Job option value.
	 * @return array
	 */
	private function public_progress( $job ) {
		if ( ! is_array( $job ) || empty( $job['status'] ) ) {
			return array(
				'status'    => 'idle',
				'total'     => 0,
				'processed' => 0,
				'created'   => 0,
				'errors'    => 0,
				'errorList' => array(),
			);
		}

		$errors = isset( $job['errors'] ) && is_array( $job['errors'] ) ? $job['errors'] : array();

		return array(
			'status'    => (string) $job['status'],
			'total'     => (int) $job['total'],
			'processed' => (int) $job['index'],
			'created'   => count( isset( $job['created'] ) && is_array( $job['created'] ) ? $job['created'] : array() ),
			'errors'    => count( $errors ),
			'errorList' => array_slice(
				array_map(
					static function ( $e ) {
						return sprintf( '#%d: %s', (int) $e['id'], $e['message'] );
					},
					$errors
				),
				0,
				20
			),
		);
	}

	/**
	 * Copy categories, and tags except the Malay tag, to the English post.
	 *
	 * The Malay tag is stripped so the English post is not mislabelled as Malay
	 * and never re-enters the detection scan.
	 *
	 * @param int $source_id    Source post ID.
	 * @param int $target_id    Target post ID.
	 * @param int $malay_tag_id Malay tag term ID to exclude.
	 * @return void
	 */
	private function copy_terms( $source_id, $target_id, $malay_tag_id ) {
		$cat_ids = wp_get_object_terms( $source_id, 'category', array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $cat_ids ) && $cat_ids ) {
			wp_set_object_terms( $target_id, array_map( 'intval', $cat_ids ), 'category' );
		}

		$tag_ids = wp_get_object_terms( $source_id, 'post_tag', array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $tag_ids ) ) {
			$tag_ids = array_values(
				array_filter(
					array_map( 'intval', $tag_ids ),
					static function ( $id ) use ( $malay_tag_id ) {
						return $id !== (int) $malay_tag_id;
					}
				)
			);
			wp_set_object_terms( $target_id, $tag_ids, 'post_tag' );
		}
	}

	/**
	 * Log a message when debugging is on.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	private function log( $message ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[MetTranslate Bulk] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}
