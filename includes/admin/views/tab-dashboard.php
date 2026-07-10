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

$engine       = MetTranslate_Settings::get_engine();
$engine_label = MetTranslate_Engine::label( $engine );
$enabled      = ! empty( $settings['enabled'] );
$has_key      = MetTranslate_Settings::engine_has_key( $engine );
$model        = MetTranslate_Settings::engine_model( $engine );
$model        = ( '' !== $model && 'mock' !== $model ) ? $model : '—';
$target       = ! empty( $settings['target_lang'] ) ? $settings['target_lang'] : '—';
$key_needed   = ( 'mock' !== $engine );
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
			<span class="mtwp-card-label"><?php esc_html_e( 'Engine', 'mettranslate' ); ?></span>
			<span class="mtwp-card-value"><?php echo esc_html( $engine_label ); ?></span>
		</div>

		<div class="mtwp-card">
			<span class="mtwp-card-label"><?php esc_html_e( 'API key', 'mettranslate' ); ?></span>
			<?php if ( ! $key_needed ) : ?>
				<span class="mtwp-badge is-good"><?php esc_html_e( 'Not required', 'mettranslate' ); ?></span>
			<?php else : ?>
				<span class="mtwp-badge <?php echo $has_key ? 'is-good' : 'is-bad'; ?>">
					<?php echo $has_key ? esc_html__( 'Set', 'mettranslate' ) : esc_html__( 'Not set', 'mettranslate' ); ?>
				</span>
			<?php endif; ?>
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

	<?php if ( $key_needed && ! $has_key ) : ?>
		<div class="mtwp-callout is-info">
			<?php
			printf(
				/* translators: %s: link to the Translation Engine tab. */
				esc_html__( 'No API key yet. Add one under %s to enable translation.', 'mettranslate' ),
				'<a href="' . esc_url( MetTranslate_Admin::tab_url( 'api' ) ) . '">' . esc_html__( 'Translation Engine', 'mettranslate' ) . '</a>'
			);
			?>
		</div>
	<?php endif; ?>
</div>
