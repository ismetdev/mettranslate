<?php
/**
 * Language Switch tab.
 *
 * Left: a live preview of the floating switch. Right: the controls, which are
 * the real settings form. switch-admin.js mirrors the control values into the
 * preview as they change, and handles Reset to default. Nothing reaches the
 * front end until the form is saved.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$option    = MetTranslate_Settings::OPTION_KEY;
$position  = isset( $settings['switch_position'] ) ? $settings['switch_position'] : 'bottom-right';
$enabled   = ! empty( $settings['switch_enabled'] );
$show_flag = ! empty( $settings['switch_show_flag'] );
$show_name = ! empty( $settings['switch_show_name'] );

$positions = array(
	'top-left'     => __( 'Top left', 'mettranslate' ),
	'top-right'    => __( 'Top right', 'mettranslate' ),
	'bottom-left'  => __( 'Bottom left', 'mettranslate' ),
	'bottom-right' => __( 'Bottom right', 'mettranslate' ),
);

$labels = array(
	'switch_label_en_on_en' => isset( $settings['switch_label_en_on_en'] ) ? $settings['switch_label_en_on_en'] : 'English',
	'switch_label_ms_on_en' => isset( $settings['switch_label_ms_on_en'] ) ? $settings['switch_label_ms_on_en'] : 'Malay',
	'switch_label_en_on_ms' => isset( $settings['switch_label_en_on_ms'] ) ? $settings['switch_label_en_on_ms'] : 'Bahasa Inggeris',
	'switch_label_ms_on_ms' => isset( $settings['switch_label_ms_on_ms'] ) ? $settings['switch_label_ms_on_ms'] : 'Bahasa Melayu',
);
?>
<div class="mtwp-panel">
	<h2 class="mtwp-panel-title"><?php esc_html_e( 'Language Switch', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc"><?php esc_html_e( 'Shape the floating switch that lets readers move between the English post and its Malay translation. The preview is live. Save to apply it on the site.', 'mettranslate' ); ?></p>

	<div class="mtwp-switch-layout">

		<div class="mtwp-switch-preview-col">
			<div class="mtwp-switch-stage" id="mtwp-sw-stage">
				<div class="mtwp-switch-stage-bar">
					<span class="mtwp-switch-stage-dot"></span>
					<span class="mtwp-switch-stage-dot"></span>
					<span class="mtwp-switch-stage-dot"></span>
				</div>
				<div class="mtwp-switch-stage-body">
					<p class="mtwp-switch-stage-hint"><?php esc_html_e( 'Preview. Hover the switch to see the reveal.', 'mettranslate' ); ?></p>
					<div id="mtwp-sw-mount"></div>
				</div>
			</div>

			<div class="mtwp-switch-preview-lang">
				<span class="mtwp-label"><?php esc_html_e( 'Preview page language', 'mettranslate' ); ?></span>
				<label><input type="radio" name="mtwp_sw_preview_lang" value="en" checked /> <?php esc_html_e( 'English page', 'mettranslate' ); ?></label>
				<label><input type="radio" name="mtwp_sw_preview_lang" value="ms" /> <?php esc_html_e( 'Malay page', 'mettranslate' ); ?></label>
			</div>
		</div>

		<div class="mtwp-switch-controls-col">
			<form method="post" action="options.php" id="mtwp-sw-form">
				<?php settings_fields( MetTranslate_Settings::OPTION_GROUP ); ?>
				<input type="hidden" name="<?php echo esc_attr( $option ); ?>[_switch_submitted]" value="1" />

				<div class="mtwp-field">
					<label class="mtwp-switch-toggle">
						<input type="checkbox" id="mtwp-sw-enabled"
							name="<?php echo esc_attr( $option ); ?>[switch_enabled]" value="1" <?php checked( $enabled ); ?> />
						<span class="mtwp-switch-slider"></span>
						<span class="mtwp-switch-text"><?php esc_html_e( 'Show the floating switch', 'mettranslate' ); ?></span>
					</label>
				</div>

				<div class="mtwp-field">
					<span class="mtwp-label"><?php esc_html_e( 'Position', 'mettranslate' ); ?></span>
					<div class="mtwp-sw-positions">
						<?php foreach ( $positions as $value => $label ) : ?>
							<label class="mtwp-sw-pos">
								<input type="radio" name="<?php echo esc_attr( $option ); ?>[switch_position]"
									value="<?php echo esc_attr( $value ); ?>" <?php checked( $position, $value ); ?> />
								<span><?php echo esc_html( $label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="mtwp-field">
					<label class="mtwp-switch-toggle">
						<input type="checkbox" id="mtwp-sw-flag"
							name="<?php echo esc_attr( $option ); ?>[switch_show_flag]" value="1" <?php checked( $show_flag ); ?> />
						<span class="mtwp-switch-slider"></span>
						<span class="mtwp-switch-text"><?php esc_html_e( 'Show the flag', 'mettranslate' ); ?></span>
					</label>
				</div>

				<div class="mtwp-field">
					<label class="mtwp-switch-toggle">
						<input type="checkbox" id="mtwp-sw-name"
							name="<?php echo esc_attr( $option ); ?>[switch_show_name]" value="1" <?php checked( $show_name ); ?> />
						<span class="mtwp-switch-slider"></span>
						<span class="mtwp-switch-text"><?php esc_html_e( 'Show the language name', 'mettranslate' ); ?></span>
					</label>
				</div>

				<div class="mtwp-field">
					<span class="mtwp-label"><?php esc_html_e( 'Labels on English pages', 'mettranslate' ); ?></span>
					<div class="mtwp-sw-labels">
						<label>
							<span class="mtwp-help"><?php esc_html_e( 'English name', 'mettranslate' ); ?></span>
							<input type="text" class="mtwp-input" id="mtwp-sw-label-en-on-en"
								name="<?php echo esc_attr( $option ); ?>[switch_label_en_on_en]"
								value="<?php echo esc_attr( $labels['switch_label_en_on_en'] ); ?>" />
						</label>
						<label>
							<span class="mtwp-help"><?php esc_html_e( 'Malay name', 'mettranslate' ); ?></span>
							<input type="text" class="mtwp-input" id="mtwp-sw-label-ms-on-en"
								name="<?php echo esc_attr( $option ); ?>[switch_label_ms_on_en]"
								value="<?php echo esc_attr( $labels['switch_label_ms_on_en'] ); ?>" />
						</label>
					</div>
				</div>

				<div class="mtwp-field">
					<span class="mtwp-label"><?php esc_html_e( 'Labels on Malay pages', 'mettranslate' ); ?></span>
					<div class="mtwp-sw-labels">
						<label>
							<span class="mtwp-help"><?php esc_html_e( 'English name', 'mettranslate' ); ?></span>
							<input type="text" class="mtwp-input" id="mtwp-sw-label-en-on-ms"
								name="<?php echo esc_attr( $option ); ?>[switch_label_en_on_ms]"
								value="<?php echo esc_attr( $labels['switch_label_en_on_ms'] ); ?>" />
						</label>
						<label>
							<span class="mtwp-help"><?php esc_html_e( 'Malay name', 'mettranslate' ); ?></span>
							<input type="text" class="mtwp-input" id="mtwp-sw-label-ms-on-ms"
								name="<?php echo esc_attr( $option ); ?>[switch_label_ms_on_ms]"
								value="<?php echo esc_attr( $labels['switch_label_ms_on_ms'] ); ?>" />
						</label>
					</div>
				</div>

				<hr class="mtwp-divider" />

				<div class="mtwp-field">
					<span class="mtwp-label"><?php esc_html_e( 'Search engine hreflang codes', 'mettranslate' ); ?></span>
					<div class="mtwp-sw-labels">
						<label>
							<span class="mtwp-help"><?php esc_html_e( 'English original', 'mettranslate' ); ?></span>
							<input type="text" class="mtwp-input mtwp-input-mono"
								name="<?php echo esc_attr( $option ); ?>[hreflang_source]"
								value="<?php echo esc_attr( isset( $settings['hreflang_source'] ) ? $settings['hreflang_source'] : 'en' ); ?>" />
						</label>
						<label>
							<span class="mtwp-help"><?php esc_html_e( 'Malay translation', 'mettranslate' ); ?></span>
							<input type="text" class="mtwp-input mtwp-input-mono"
								name="<?php echo esc_attr( $option ); ?>[hreflang_target]"
								value="<?php echo esc_attr( isset( $settings['hreflang_target'] ) ? $settings['hreflang_target'] : 'ms-MY' ); ?>" />
						</label>
					</div>
					<p class="mtwp-help"><?php esc_html_e( 'Used in the alternate link tags for search engines. Defaults en and ms-MY.', 'mettranslate' ); ?></p>
				</div>

				<div class="mtwp-sw-actions">
					<?php submit_button( __( 'Save changes', 'mettranslate' ), 'primary mtwp-submit', 'submit', false ); ?>
					<button type="button" class="button" id="mtwp-sw-reset"><?php esc_html_e( 'Reset to default', 'mettranslate' ); ?></button>
				</div>
			</form>
		</div>

	</div>
</div>
