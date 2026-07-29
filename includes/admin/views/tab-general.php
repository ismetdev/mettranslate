<?php
/**
 * General tab.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$enabled      = ! empty( $settings['enabled'] );
$hide_loops   = ! empty( $settings['hide_translations_in_loops'] );
$target       = ! empty( $settings['target_lang'] ) ? $settings['target_lang'] : '';
$malay_tag_id = isset( $settings['malay_tag_id'] ) ? (int) $settings['malay_tag_id'] : 0;
$tag_count    = (int) wp_count_terms(
	array(
		'taxonomy'   => 'post_tag',
		'hide_empty' => false,
	)
);
?>
<div class="mtwp-panel">
	<h2 class="mtwp-panel-title"><?php esc_html_e( 'General', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc"><?php esc_html_e( 'Core plugin behaviour.', 'mettranslate' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( MetTranslate_Settings::OPTION_GROUP ); ?>
		<input type="hidden" name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[_general_submitted]" value="1" />

		<div class="mtwp-field">
			<label class="mtwp-switch">
				<input type="checkbox"
					name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[enabled]"
					value="1" <?php checked( $enabled ); ?> />
				<span class="mtwp-switch-slider"></span>
				<span class="mtwp-switch-text"><?php esc_html_e( 'Enable MetTranslate', 'mettranslate' ); ?></span>
			</label>
			<p class="mtwp-help"><?php esc_html_e( 'Turn the translation features on or off site-wide.', 'mettranslate' ); ?></p>
		</div>

		<div class="mtwp-field">
			<label class="mtwp-switch">
				<input type="checkbox"
					name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[hide_translations_in_loops]"
					value="1" <?php checked( $hide_loops ); ?> />
				<span class="mtwp-switch-slider"></span>
				<span class="mtwp-switch-text"><?php esc_html_e( 'Hide duplicate translations from listings', 'mettranslate' ); ?></span>
			</label>
			<p class="mtwp-help"><?php esc_html_e( 'On the home/blog page, archives, search results, and feeds, show only the canonical post of each pair. The hidden translation stays reachable by its own URL, the language switch, and hreflang.', 'mettranslate' ); ?></p>
		</div>

		<div class="mtwp-field">
			<label class="mtwp-label" for="mtwp-target-lang"><?php esc_html_e( 'Target language', 'mettranslate' ); ?></label>
			<input type="text" id="mtwp-target-lang" class="mtwp-input"
				name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[target_lang]"
				value="<?php echo esc_attr( $target ); ?>" />
			<p class="mtwp-help"><?php esc_html_e( 'The language the plugin translates posts into.', 'mettranslate' ); ?></p>
		</div>

		<div class="mtwp-field">
			<label class="mtwp-label" for="mtwp-malay-tag"><?php esc_html_e( 'Malay tag', 'mettranslate' ); ?></label>
			<?php if ( $tag_count > 0 ) : ?>
				<?php
				wp_dropdown_categories(
					array(
						'taxonomy'          => 'post_tag',
						'name'              => MetTranslate_Settings::OPTION_KEY . '[malay_tag_id]',
						'id'                => 'mtwp-malay-tag',
						'class'             => 'mtwp-input',
						'selected'          => $malay_tag_id,
						'show_option_none'  => __( '— Select a tag —', 'mettranslate' ),
						'option_none_value' => 0,
						'orderby'           => 'name',
						'hide_empty'        => false,
						'hierarchical'      => false,
						'value_field'       => 'term_id',
					)
				);
				?>
				<p class="mtwp-help"><?php esc_html_e( 'The tag that marks a post as Malay. Bulk Translation scans for posts with this tag. The tag ID is stored, so renaming the tag never breaks detection.', 'mettranslate' ); ?></p>
			<?php else : ?>
				<input type="hidden"
					name="<?php echo esc_attr( MetTranslate_Settings::OPTION_KEY ); ?>[malay_tag_id]"
					value="<?php echo esc_attr( $malay_tag_id ); ?>" />
				<p class="mtwp-help"><?php esc_html_e( 'No tags exist yet. Create a tag on your posts first, then choose it here.', 'mettranslate' ); ?></p>
			<?php endif; ?>
		</div>

		<?php submit_button( __( 'Save changes', 'mettranslate' ), 'primary mtwp-submit' ); ?>
	</form>
</div>
