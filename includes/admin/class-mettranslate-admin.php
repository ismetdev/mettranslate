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
	 * Admin page slug.
	 */
	const PAGE_SLUG = 'mettranslate';

	/**
	 * Hook suffix returned by add_menu_page, used to scope asset loading.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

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
	}

	/**
	 * Register the top-level admin menu.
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
	}

	/**
	 * Enqueue CSS/JS only on our settings page.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'mettranslate-admin',
			METTRANSLATE_URL . 'assets/css/admin.css',
			array(),
			METTRANSLATE_VERSION
		);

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

		if ( ! $include_key ) {
			$settings['api_key'] = '';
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

		if ( empty( $_FILES['import_file']['tmp_name'] ) ) {
			wp_safe_redirect( add_query_arg( 'mtwp_notice', 'import_nofile', $redirect ) );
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
	 * AJAX: run one short live translation to prove the Gemini connection.
	 *
	 * Uses the saved API key (the user saves first, then tests). Returns the
	 * English sample and its Malay translation on success, or the error.
	 *
	 * @return void
	 */
	public function handle_test_connection() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'mettranslate' ) ), 403 );
		}
		check_ajax_referer( 'mettranslate_test_connection', 'nonce' );

		$api_key = trim( (string) MetTranslate_Settings::get( 'api_key' ) );
		if ( '' === $api_key ) {
			wp_send_json_error(
				array(
					'code'    => 'no_api_key',
					'message' => __( 'Save an API key first, then test.', 'mettranslate' ),
				)
			);
		}

		$sample_en = 'Our team is here to help you get started.';
		$result    = MetTranslate_Gemini::translate( $sample_en );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				)
			);
		}

		wp_send_json_success(
			array(
				'model'     => MetTranslate_Settings::get( 'model' ),
				'sample_en' => $sample_en,
				'sample_bm' => $result,
			)
		);
	}
}
