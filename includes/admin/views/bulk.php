<?php
/**
 * Bulk Translation page.
 *
 * Phase 3: the scaled run. One button at the top drives a chunked AJAX run with
 * a live progress bar and a completion notice. The button is disabled for the
 * duration by the runner script, and a run-lock on the server prevents overlap.
 * The review list (Phase 4) will sit below this control block.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$enabled  = 1 === (int) MetTranslate_Settings::get( 'enabled' );
$has_key  = MetTranslate_Settings::engine_has_key();
$tag_id   = MetTranslate_Bulk::get_malay_tag_id();
$tag_term = $tag_id ? get_term( $tag_id, 'post_tag' ) : null;
$tag_name = ( $tag_term && ! is_wp_error( $tag_term ) ) ? $tag_term->name : '';
$ready    = $enabled && $has_key && $tag_id;
?>
<div class="mtwp-panel">
	<h2 class="mtwp-panel-title"><?php esc_html_e( 'Bulk Translation', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc">
		<?php esc_html_e( 'Translate existing Malay posts into English. The new English post becomes the canonical version and the Malay post becomes its translation.', 'mettranslate' ); ?>
	</p>

	<?php if ( $ready ) : ?>
		<div class="mtwp-bulk-controls">
			<button type="button" id="mtwp-bulk-run" class="button button-primary mtwp-submit">
				<?php esc_html_e( 'Translate all Malay posts', 'mettranslate' ); ?>
			</button>
			<span id="mtwp-bulk-status" class="mtwp-bulk-status" aria-live="polite"></span>
		</div>

		<div id="mtwp-bulk-bar" class="mtwp-bulk-bar" hidden>
			<div id="mtwp-bulk-bar-fill" class="mtwp-bulk-bar-fill"></div>
		</div>

		<div id="mtwp-bulk-notice" class="notice inline" hidden></div>

		<p class="mtwp-help">
			<?php
			printf(
				/* translators: %s: tag name. */
				esc_html__( 'Scans published posts tagged "%s" that are not yet paired, in chunks. You can leave this page and come back; a run in progress resumes automatically.', 'mettranslate' ),
				esc_html( $tag_name )
			);
			?>
		</p>
	<?php else : ?>
		<div class="notice notice-warning inline">
			<p>
				<?php esc_html_e( 'Before running Bulk Translation, make sure all of these are set:', 'mettranslate' ); ?>
			</p>
			<ul class="mtwp-bulk-errors" style="color:inherit;list-style:disc;">
				<?php if ( ! $enabled ) : ?>
					<li><?php esc_html_e( 'Enable MetTranslate on the General tab.', 'mettranslate' ); ?></li>
				<?php endif; ?>
				<?php if ( ! $has_key ) : ?>
					<li><?php esc_html_e( 'Add a Gemini API key on the Gemini API tab.', 'mettranslate' ); ?></li>
				<?php endif; ?>
				<?php if ( ! $tag_id ) : ?>
					<li><?php esc_html_e( 'Choose a Malay tag on the General tab.', 'mettranslate' ); ?></li>
				<?php endif; ?>
			</ul>
		</div>
	<?php endif; ?>
</div>
