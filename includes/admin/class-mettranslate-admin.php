<?php
/**
 * Admin page controller.
 *
 * Registers the menu, enqueues assets only on our page, renders the tabbed
 * shell, and handles the import/export POST actions.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetTranslate_Admin
 */
class MetTranslate_Admin {

	/**
	 * Admin page slug (the Settings submenu, and the parent menu slug).
	 */
	const PAGE_SLUG = 'mettranslate';

	/**
	 * Bulk Translation submenu slug.
	 */
	const BULK_PAGE_SLUG = 'mettranslate-bulk';

	/**
	 * Nonce action prefix for opening a post's review page.
	 */
	const REVIEW_NONCE = 'mettranslate_view';

	/**
	 * Nonce action prefix for deleting + un-pairing a translation.
	 */
	const UNPAIR_NONCE = 'mettranslate_unpair';

	/**
	 * Hook suffix for the Settings page, used to scope asset loading.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Hook suffix for the Bulk Translation page, used to scope asset loading.
	 *
	 * @var string
	 */
	private $bulk_hook_suffix = '';

	/**
	 * Wire hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( 'MetTranslate_Settings', 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Import / export use admin-post handlers.
		add_action( 'admin_post_mettranslate_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_mettranslate_import', array( $this, 'handle_import' ) );

		// Test connection uses admin-ajax.
		add_action( 'wp_ajax_mettranslate_test_connection', array( $this, 'handle_test_connection' ) );

		// Review page Save / Publish.
		add_action( 'admin_post_mettranslate_review_save', array( $this, 'handle_review_save' ) );

		// Delete + un-pair a translation from the review list.
		add_action( 'admin_post_mettranslate_unpair', array( $this, 'handle_unpair' ) );
	}

	/**
	 * Register the top-level admin menu with two submenus.
	 *
	 * The parent uses the existing settings slug, so re-adding it as the first
	 * submenu simply relabels that default entry to "Settings" without changing
	 * its URL. Bulk Translation is a second submenu. WordPress handles the
	 * active/inactive submenu highlighting automatically.
	 *
	 * @return void
	 */
	public function register_menu() {
		$this->hook_suffix = add_menu_page(
			__( 'MetTranslate', 'mettranslate' ),
			__( 'MetTranslate', 'mettranslate' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-translation',
			81
		);

		// Relabel the auto-created first submenu to "Settings" (same slug/URL).
		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Settings', 'mettranslate' ),
			__( 'Settings', 'mettranslate' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);

		// Bulk Translation page.
		$this->bulk_hook_suffix = add_submenu_page(
			self::PAGE_SLUG,
			__( 'Bulk Translation', 'mettranslate' ),
			__( 'Bulk Translation', 'mettranslate' ),
			'manage_options',
			self::BULK_PAGE_SLUG,
			array( $this, 'render_bulk_page' )
		);
	}

	/**
	 * Enqueue CSS/JS only on our settings page.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		$is_settings = ( $hook === $this->hook_suffix );
		$is_bulk     = ( '' !== $this->bulk_hook_suffix && $hook === $this->bulk_hook_suffix );

		if ( ! $is_settings && ! $is_bulk ) {
			return;
		}

		// Shared admin styling (wrap, header, panels) on both pages.
		wp_enqueue_style(
			'mettranslate-admin',
			METTRANSLATE_URL . 'assets/css/admin.css',
			array(),
			METTRANSLATE_VERSION
		);

		// Bulk Translation page: its own progress styling and runner script.
		if ( $is_bulk ) {
			wp_enqueue_style(
				'mettranslate-progress',
				METTRANSLATE_URL . 'assets/css/progress.css',
				array(),
				METTRANSLATE_VERSION
			);
			wp_enqueue_style(
				'mettranslate-bulk',
				METTRANSLATE_URL . 'assets/css/bulk.css',
				array( 'mettranslate-admin', 'mettranslate-progress' ),
				METTRANSLATE_VERSION
			);
			wp_enqueue_script(
				'mettranslate-bulk',
				METTRANSLATE_URL . 'assets/js/bulk.js',
				array(),
				METTRANSLATE_VERSION,
				true
			);
			wp_localize_script(
				'mettranslate-bulk',
				'MetTranslateBulk',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( MetTranslate_Bulk::NONCE_ACTION ),
					'actions' => array(
						'start'  => MetTranslate_Bulk::AJAX_START,
						'step'   => MetTranslate_Bulk::AJAX_STEP,
						'status' => MetTranslate_Bulk::AJAX_STATUS,
						'clear'  => MetTranslate_Bulk::AJAX_CLEAR,
					),
					'i18n'    => array(
						'starting'   => __( 'Starting…', 'mettranslate' ),
						/* translators: 1: processed count, 2: total count. */
						'progress'   => __( 'Translating %1$s of %2$s…', 'mettranslate' ),
						/* translators: 1: created count, 2: total count. */
						'complete'   => __( 'Done. Created %1$s English post(s) from %2$s found.', 'mettranslate' ),
						/* translators: %s: error count. */
						'withErrors' => __( '%s skipped or failed.', 'mettranslate' ),
						'nothing'    => __( 'No unpaired Malay posts found.', 'mettranslate' ),
						'clear'      => __( 'Clear', 'mettranslate' ),
						'error'      => __( 'Something went wrong.', 'mettranslate' ),
						'network'    => __( 'Could not reach the server. Try again.', 'mettranslate' ),
					),
				)
			);
		}

		// The remaining assets below belong to the Settings page only.
		if ( ! $is_settings ) {
			return;
		}

		wp_enqueue_script(
			'mettranslate-admin',
			METTRANSLATE_URL . 'assets/js/admin.js',
			array(),
			METTRANSLATE_VERSION,
			true
		);

		wp_localize_script(
			'mettranslate-admin',
			'MetTranslate',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'mettranslate_test_connection' ),
				'i18n'    => array(
					'testing'   => __( 'Testing…', 'mettranslate' ),
					'connected' => __( 'Connected', 'mettranslate' ),
					'failed'    => __( 'Failed', 'mettranslate' ),
					'network'   => __( 'Could not reach the server. Try again.', 'mettranslate' ),
				),
			)
		);

		// The Language Switch tab needs the shared front-end look plus its own
		// layout and live-preview script.
		if ( 'switch' === $this->get_active_tab() ) {
			wp_enqueue_style(
				'mettranslate-frontend',
				METTRANSLATE_URL . 'assets/css/frontend.css',
				array(),
				METTRANSLATE_VERSION
			);
			wp_enqueue_style(
				'mettranslate-switch-admin',
				METTRANSLATE_URL . 'assets/css/switch-admin.css',
				array( 'mettranslate-admin', 'mettranslate-frontend' ),
				METTRANSLATE_VERSION
			);
			wp_enqueue_script(
				'mettranslate-switch-admin',
				METTRANSLATE_URL . 'assets/js/switch-admin.js',
				array(),
				METTRANSLATE_VERSION,
				true
			);

			$defaults = MetTranslate_Settings::get_defaults();
			wp_localize_script(
				'mettranslate-switch-admin',
				'MetTranslateSwitch',
				array(
					'flags'     => array(
						'en' => METTRANSLATE_URL . 'assets/flags/gb.svg',
						'ms' => METTRANSLATE_URL . 'assets/flags/my.svg',
					),
					'defaults'  => array(
						'switch_enabled'        => (int) $defaults['switch_enabled'],
						'switch_position'       => $defaults['switch_position'],
						'switch_show_flag'      => (int) $defaults['switch_show_flag'],
						'switch_show_name'      => (int) $defaults['switch_show_name'],
						'switch_label_en_on_en' => $defaults['switch_label_en_on_en'],
						'switch_label_ms_on_en' => $defaults['switch_label_ms_on_en'],
						'switch_label_en_on_ms' => $defaults['switch_label_en_on_ms'],
						'switch_label_ms_on_ms' => $defaults['switch_label_ms_on_ms'],
					),
					'hoverHint' => __( 'Preview. Hover the switch to see the reveal.', 'mettranslate' ),
					'offHint'   => __( 'The switch is turned off. Turn it on and save to show it.', 'mettranslate' ),
				)
			);
		}
	}

	/**
	 * Determine the active tab from the query string, falling back safely.
	 *
	 * @return string
	 */
	private function get_active_tab() {
		$tabs = MetTranslate_Settings::get_tabs();
		$requested = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';
		return array_key_exists( $requested, $tabs ) ? $requested : 'dashboard';
	}

	/**
	 * Build the URL for a given tab.
	 *
	 * @param string $tab Tab key.
	 * @return string
	 */
	public static function tab_url( $tab ) {
		return add_query_arg(
			array(
				'page' => self::PAGE_SLUG,
				'tab'  => $tab,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Render the whole page: header, tab nav, active panel.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs       = MetTranslate_Settings::get_tabs();
		$active_tab = $this->get_active_tab();
		$settings   = MetTranslate_Settings::get_all();

		echo '<div class="mtwp-wrap">';

		// Branded header.
		require METTRANSLATE_PATH . 'includes/admin/views/header.php';

		// Tab navigation.
		echo '<nav class="mtwp-tabs" aria-label="' . esc_attr__( 'Settings tabs', 'mettranslate' ) . '">';
		foreach ( $tabs as $key => $tab ) {
			$is_active = ( $key === $active_tab );
			printf(
				'<a href="%1$s" class="mtwp-tab%2$s"><span class="dashicons %3$s"></span><span class="mtwp-tab-label">%4$s</span></a>',
				esc_url( self::tab_url( $key ) ),
				$is_active ? ' is-active' : '',
				esc_attr( $tab['icon'] ),
				esc_html( $tab['label'] )
			);
		}
		echo '</nav>';

		// Active panel body.
		echo '<div class="mtwp-body">';
		$view_file = METTRANSLATE_PATH . 'includes/admin/views/' . $tabs[ $active_tab ]['view'] . '.php';
		if ( file_exists( $view_file ) ) {
			// $settings is available inside the view.
			require $view_file;
		} else {
			echo '<p>' . esc_html__( 'View not found.', 'mettranslate' ) . '</p>';
		}
		echo '</div>'; // .mtwp-body

		echo '</div>'; // .mtwp-wrap
	}

	/**
	 * Build the URL that opens a post's dedicated review page.
	 *
	 * @param int $post_id English post ID.
	 * @return string
	 */
	public static function review_url( $post_id ) {
		return add_query_arg(
			array(
				'page'       => self::BULK_PAGE_SLUG,
				'mtwp_view'  => (int) $post_id,
				'_mtwpnonce' => wp_create_nonce( self::REVIEW_NONCE . '_' . (int) $post_id ),
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * URL of the Bulk Translation list (no review post).
	 *
	 * @return string
	 */
	public static function bulk_list_url() {
		return add_query_arg( 'page', self::BULK_PAGE_SLUG, admin_url( 'admin.php' ) );
	}

	/**
	 * Nonced URL that deletes an English post and un-pairs its Malay original.
	 *
	 * @param int $post_id English post ID.
	 * @return string
	 */
	public static function unpair_url( $post_id ) {
		$url = add_query_arg(
			array(
				'action' => 'mettranslate_unpair',
				'post'   => (int) $post_id,
			),
			admin_url( 'admin-post.php' )
		);
		return wp_nonce_url( $url, self::UNPAIR_NONCE . '_' . (int) $post_id );
	}

	/**
	 * Render the Bulk Translation page: either the run controls + review list,
	 * or the dedicated review page for a single post when one is requested.
	 *
	 * @return void
	 */
	public function render_bulk_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$view_id = isset( $_GET['mtwp_view'] ) ? (int) $_GET['mtwp_view'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked in render_review().

		echo '<div class="mtwp-wrap">';

		// Reuse the branded header for a consistent look.
		require METTRANSLATE_PATH . 'includes/admin/views/header.php';

		echo '<div class="mtwp-body">';
		if ( $view_id ) {
			$this->render_review( $view_id );
		} else {
			$settings = MetTranslate_Settings::get_all();
			require METTRANSLATE_PATH . 'includes/admin/views/bulk.php';
			$this->render_review_list();
		}
		echo '</div>'; // .mtwp-body

		echo '</div>'; // .mtwp-wrap
	}

	/**
	 * Render the review list table below the run controls.
	 *
	 * @return void
	 */
	private function render_review_list() {
		require_once METTRANSLATE_PATH . 'includes/admin/class-mettranslate-review-list.php';

		$table = new MetTranslate_Review_List_Table();
		$table->prepare_items();

		echo '<div class="mtwp-panel">';

		// Notices after a review-page action.
		$done = isset( $_GET['mtwp_review_done'] ) ? sanitize_key( wp_unslash( $_GET['mtwp_review_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice.
		if ( 'published' === $done ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Translation reviewed and finalised.', 'mettranslate' ) . '</p></div>';
		} elseif ( 'unpaired' === $done ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'English post moved to Trash and its Malay original un-paired. The Malay post can be translated again.', 'mettranslate' ) . '</p></div>';
		}

		echo '<h2 class="mtwp-panel-title">' . esc_html__( 'Waiting for review', 'mettranslate' ) . '</h2>';
		echo '<p class="mtwp-panel-desc">' . esc_html__( 'English posts created by Bulk Translation that still need a human review.', 'mettranslate' ) . '</p>';
		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::BULK_PAGE_SLUG ) . '" />';
		$table->display();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Render the dedicated review page for one English post: the editable
	 * two-column workspace showing the post beside its Malay source pair.
	 *
	 * @param int $view_id English post ID.
	 * @return void
	 */
	private function render_review( $view_id ) {
		$nonce = isset( $_GET['_mtwpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_mtwpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::REVIEW_NONCE . '_' . $view_id ) ) {
			echo '<div class="mtwp-panel"><p>' . esc_html__( 'This review link has expired. Open it again from the list.', 'mettranslate' ) . '</p>';
			echo '<p><a href="' . esc_url( self::bulk_list_url() ) . '">' . esc_html__( '← Back to Bulk Translation', 'mettranslate' ) . '</a></p></div>';
			return;
		}

		$english = get_post( $view_id );
		if ( ! $english || 'post' !== $english->post_type ) {
			echo '<div class="mtwp-panel"><p>' . esc_html__( 'That post could not be found.', 'mettranslate' ) . '</p>';
			echo '<p><a href="' . esc_url( self::bulk_list_url() ) . '">' . esc_html__( '← Back to Bulk Translation', 'mettranslate' ) . '</a></p></div>';
			return;
		}

		$malay_id = (int) get_post_meta( $view_id, MetTranslate_Settings::META_TRANSLATION_ID, true );
		$malay    = $malay_id ? get_post( $malay_id ) : null;

		require METTRANSLATE_PATH . 'includes/admin/views/review.php';
	}

	/**
	 * admin-post: save (and optionally publish/finalise) a reviewed English post.
	 *
	 * Save keeps the review flag so the row stays in the list; Publish clears the
	 * flag so the post leaves the review list. The post is already public either
	 * way, so this only edits its content and the review flag.
	 *
	 * @return void
	 */
	public function handle_review_save() {
		$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'Permission denied.', 'mettranslate' ) );
		}
		check_admin_referer( self::REVIEW_NONCE . '_' . $post_id );

		$post = get_post( $post_id );
		if ( ! $post || 'post' !== $post->post_type ) {
			wp_safe_redirect( self::bulk_list_url() );
			exit;
		}

		$title   = isset( $_POST['mtwp_title'] ) ? sanitize_text_field( wp_unslash( $_POST['mtwp_title'] ) ) : '';
		$content = isset( $_POST['mtwp_content'] ) ? wp_kses_post( wp_unslash( $_POST['mtwp_content'] ) ) : '';
		$excerpt = isset( $_POST['mtwp_excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mtwp_excerpt'] ) ) : '';

		wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_title'   => $title,
					'post_content' => $content,
					'post_excerpt' => $excerpt,
				)
			)
		);

		// Publish = reviewed and final: clear the flag so it leaves the list.
		if ( isset( $_POST['publish'] ) ) {
			delete_post_meta( $post_id, MetTranslate_Settings::META_NEEDS_REVIEW );
			wp_safe_redirect( add_query_arg( 'mtwp_review_done', 'published', self::bulk_list_url() ) );
			exit;
		}

		// Save = keep reviewing: return to the review page with a saved notice.
		wp_safe_redirect( add_query_arg( 'mtwp_saved', '1', self::review_url( $post_id ) ) );
		exit;
	}

	/**
	 * admin-post: delete an English post and un-pair its Malay original.
	 *
	 * Trashes the English post (reversible) and clears the translation meta on
	 * the Malay original, so the Malay post returns to the unpaired pool and can
	 * be translated again. Useful for clearing test/mock runs and for undoing a
	 * bad pairing.
	 *
	 * @return void
	 */
	public function handle_unpair() {
		$english_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;

		if ( ! current_user_can( 'delete_post', $english_id ) ) {
			wp_die( esc_html__( 'Permission denied.', 'mettranslate' ) );
		}
		check_admin_referer( self::UNPAIR_NONCE . '_' . $english_id );

		$post = get_post( $english_id );
		if ( $post && 'post' === $post->post_type ) {
			$malay_id = (int) get_post_meta( $english_id, MetTranslate_Settings::META_TRANSLATION_ID, true );
			if ( $malay_id ) {
				delete_post_meta( $malay_id, MetTranslate_Settings::META_IS_TRANSLATION );
				delete_post_meta( $malay_id, MetTranslate_Settings::META_SOURCE_ID );
				delete_post_meta( $malay_id, MetTranslate_Settings::META_LANG );
			}
			wp_trash_post( $english_id );
		}

		wp_safe_redirect( add_query_arg( 'mtwp_review_done', 'unpaired', self::bulk_list_url() ) );
		exit;
	}

	/**
	 * Export current settings as a downloadable JSON file.
	 *
	 * @return void
	 */
	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'mettranslate' ) );
		}
		check_admin_referer( 'mettranslate_export' );

		$settings      = MetTranslate_Settings::get_all();
		$include_key   = isset( $_POST['include_api_key'] ) && $_POST['include_api_key'];

		// Keys locked by a wp-config.php constant live outside the DB and must
		// never be exported. When the user opts out, blank every engine's key.
		foreach ( MetTranslate_Settings::key_constants() as $engine => $meta ) {
			if ( ! $include_key || MetTranslate_Settings::key_is_locked( $engine ) ) {
				$settings[ $meta['option'] ] = '';
			}
		}

		$payload = array(
			'plugin'   => 'mettranslate',
			'version'  => METTRANSLATE_VERSION,
			'exported' => gmdate( 'c' ),
			'settings' => $settings,
		);

		$json     = wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		$filename = 'mettranslate-settings-' . gmdate( 'Ymd-His' ) . '.json';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );
		header( 'Content-Length: ' . strlen( $json ) );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- raw JSON download.
		exit;
	}

	/**
	 * Import settings from an uploaded JSON file.
	 *
	 * @return void
	 */
	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'mettranslate' ) );
		}
		check_admin_referer( 'mettranslate_import' );

		$redirect = self::tab_url( 'import_export' );

		if ( empty( $_FILES['import_file']['tmp_name'] )
			|| ! isset( $_FILES['import_file']['error'] )
			|| UPLOAD_ERR_OK !== (int) $_FILES['import_file']['error']
			|| ! is_uploaded_file( $_FILES['import_file']['tmp_name'] ) ) {
			wp_safe_redirect( add_query_arg( 'mtwp_notice', 'import_nofile', $redirect ) );
			exit;
		}

		// Reject anything that isn't a small JSON file before reading it.
		$max_bytes = 256 * 1024;
		$filetype  = wp_check_filetype( isset( $_FILES['import_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['import_file']['name'] ) ) : '' );
		if ( (int) $_FILES['import_file']['size'] > $max_bytes || 'json' !== $filetype['ext'] ) {
			wp_safe_redirect( add_query_arg( 'mtwp_notice', 'import_invalid', $redirect ) );
			exit;
		}

		$raw  = file_get_contents( $_FILES['import_file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) || empty( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			wp_safe_redirect( add_query_arg( 'mtwp_notice', 'import_invalid', $redirect ) );
			exit;
		}

		// Run imported values through the same sanitiser as the forms.
		$clean = MetTranslate_Settings::sanitize( $data['settings'] );
		update_option( MetTranslate_Settings::OPTION_KEY, $clean );

		wp_safe_redirect( add_query_arg( 'mtwp_notice', 'import_ok', $redirect ) );
		exit;
	}

	/**
	 * AJAX: run one short live translation to prove the selected engine works.
	 *
	 * Uses the saved key for the active engine (the user saves first, then
	 * tests). Returns the English sample and its translation on success, or the
	 * error.
	 *
	 * @return void
	 */
	public function handle_test_connection() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'mettranslate' ) ), 403 );
		}
		check_ajax_referer( 'mettranslate_test_connection', 'nonce' );

		$engine = MetTranslate_Settings::get_engine();
		if ( ! MetTranslate_Settings::engine_has_key( $engine ) ) {
			wp_send_json_error(
				array(
					'code'    => 'no_api_key',
					'message' => __( 'Save an API key for the selected engine first, then test.', 'mettranslate' ),
				)
			);
		}

		$sample_en = 'Our team is here to help you get started.';
		$result    = MetTranslate_Engine::translate( $sample_en );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				)
			);
		}

		$model = MetTranslate_Settings::engine_model( $engine );
		wp_send_json_success(
			array(
				'model'     => trim( MetTranslate_Engine::label( $engine ) . ( $model && 'mock' !== $model ? ' · ' . $model : '' ) ),
				'sample_en' => $sample_en,
				'sample_bm' => $result,
			)
		);
	}
}
