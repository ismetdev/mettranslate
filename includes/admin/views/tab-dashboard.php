<?php
/**
 * Dashboard tab.
 *
 * Read-only status overview. $settings is provided by the controller.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$has_key   = ! empty( $settings['api_key'] );
$enabled   = ! empty( $settings['enabled'] );
$model     = ! empty( $settings['model'] ) ? $settings['model'] : '—';
$target    = ! empty( $settings['target_lang'] ) ? $settings['target_lang'] : '—';
?>
<div class="mtwp-panel">
	<h2 class="mtwp-panel-title"><?php esc_html_e( 'Overview', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc"><?php esc_html_e( 'Current plugin status at a glance.', 'mettranslate' ); ?></p>

	<div class="mtwp-cards">
		<div class="mtwp-card">
			<span class="mtwp-card-label"><?php esc_html_e( 'Plugin', 'mettranslate' ); ?></span>
			<span class="mtwp-badge <?php echo $enabled ? 'is-good' : 'is-warn'; ?>">
				<?php echo $enabled ? esc_html__( 'Enabled', 'mettranslate' ) : esc_html__( 'Disabled', 'mettranslate' ); ?>
			</span>
		</div>

		<div class="mtwp-card">
			<span class="mtwp-card-label"><?php esc_html_e( 'Gemini API key', 'mettranslate' ); ?></span>
			<span class="mtwp-badge <?php echo $has_key ? 'is-good' : 'is-bad'; ?>">
				<?php echo $has_key ? esc_html__( 'Set', 'mettranslate' ) : esc_html__( 'Not set', 'mettranslate' ); ?>
			</span>
		</div>

		<div class="mtwp-card">
			<span class="mtwp-card-label"><?php esc_html_e( 'Model', 'mettranslate' ); ?></span>
			<span class="mtwp-card-value"><?php echo esc_html( $model ); ?></span>
		</div>

		<div class="mtwp-card">
			<span class="mtwp-card-label"><?php esc_html_e( 'Target language', 'mettranslate' ); ?></span>
			<span class="mtwp-card-value"><?php echo esc_html( $target ); ?></span>
		</div>
	</div>

	<?php if ( ! $has_key ) : ?>
		<div class="mtwp-callout is-info">
			<?php
			printf(
				/* translators: %s: link to the Gemini API tab. */
				esc_html__( 'No API key yet. Add one under %s to enable translation.', 'mettranslate' ),
				'<a href="' . esc_url( MetTranslate_Admin::tab_url( 'api' ) ) . '">' . esc_html__( 'Gemini API', 'mettranslate' ) . '</a>'
			);
			?>
		</div>
	<?php endif; ?>
</div>
