<?php
/**
 * Dedicated review page.
 *
 * A responsive two-column workspace to review one bulk-created translation. Not
 * the core editor. Left: the Malay original, read-only, as reference. Right: the
 * English translation, editable (title, wp_editor content, excerpt). Save keeps
 * the review flag; Publish clears it. Both actions are nonce + capability
 * protected by the admin-post handler.
 *
 * Expects: $english (WP_Post), $malay (WP_Post|null).
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$saved = isset( $_GET['mtwp_saved'] ) ? '1' === $_GET['mtwp_saved'] : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice.
?>
<div class="mtwp-panel mtwp-review">
	<p class="mtwp-review-back">
		<a href="<?php echo esc_url( MetTranslate_Admin::bulk_list_url() ); ?>">
			<?php esc_html_e( '← Back to Bulk Translation', 'mettranslate' ); ?>
		</a>
	</p>

	<h2 class="mtwp-panel-title"><?php esc_html_e( 'Review translation', 'mettranslate' ); ?></h2>
	<p class="mtwp-panel-desc">
		<?php esc_html_e( 'The Malay original is on the left for reference. Edit the English version on the right, then Save to keep reviewing or Publish to mark it finished.', 'mettranslate' ); ?>
	</p>

	<?php if ( $saved ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Changes saved. Still flagged for review.', 'mettranslate' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mettranslate_review_save" />
		<input type="hidden" name="post_id" value="<?php echo esc_attr( $english->ID ); ?>" />
		<?php wp_nonce_field( MetTranslate_Admin::REVIEW_NONCE . '_' . $english->ID ); ?>

		<div class="mtwp-review-grid">

			<!-- Left: Malay original, read-only. -->
			<section class="mtwp-review-col mtwp-review-source" aria-label="<?php esc_attr_e( 'Malay original', 'mettranslate' ); ?>">
				<h3 class="mtwp-review-col-title"><?php esc_html_e( 'Malay original', 'mettranslate' ); ?></h3>
				<?php if ( $malay ) : ?>
					<label class="mtwp-label"><?php esc_html_e( 'Title', 'mettranslate' ); ?></label>
					<div class="mtwp-review-ro"><?php echo esc_html( get_the_title( $malay ) ); ?></div>

					<label class="mtwp-label"><?php esc_html_e( 'Content', 'mettranslate' ); ?></label>
					<div class="mtwp-review-ro mtwp-review-content">
						<?php echo wp_kses_post( wpautop( $malay->post_content ) ); ?>
					</div>

					<label class="mtwp-label"><?php esc_html_e( 'Excerpt', 'mettranslate' ); ?></label>
					<div class="mtwp-review-ro"><?php echo esc_html( $malay->post_excerpt ); ?></div>

					<p class="mtwp-help">
						<a href="<?php echo esc_url( get_permalink( $malay ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View Malay post', 'mettranslate' ); ?></a>
					</p>
				<?php else : ?>
					<p><em><?php esc_html_e( 'No linked Malay post was found for this translation.', 'mettranslate' ); ?></em></p>
				<?php endif; ?>
			</section>

			<!-- Right: English translation, editable. -->
			<section class="mtwp-review-col mtwp-review-target" aria-label="<?php esc_attr_e( 'English translation', 'mettranslate' ); ?>">
				<h3 class="mtwp-review-col-title"><?php esc_html_e( 'English translation', 'mettranslate' ); ?></h3>

				<label class="mtwp-label" for="mtwp-review-title"><?php esc_html_e( 'Title', 'mettranslate' ); ?></label>
				<input type="text" id="mtwp-review-title" class="mtwp-input" name="mtwp_title"
					value="<?php echo esc_attr( $english->post_title ); ?>" />

				<label class="mtwp-label" for="mtwp_content"><?php esc_html_e( 'Content', 'mettranslate' ); ?></label>
				<?php
				wp_editor(
					$english->post_content,
					'mtwp_content',
					array(
						'textarea_name' => 'mtwp_content',
						'textarea_rows' => 18,
						'media_buttons' => true,
						'teeny'         => false,
					)
				);
				?>

				<label class="mtwp-label" for="mtwp-review-excerpt"><?php esc_html_e( 'Excerpt', 'mettranslate' ); ?></label>
				<textarea id="mtwp-review-excerpt" class="mtwp-textarea" name="mtwp_excerpt" rows="4"><?php echo esc_textarea( $english->post_excerpt ); ?></textarea>

				<p class="mtwp-help">
					<a href="<?php echo esc_url( get_permalink( $english ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View English post', 'mettranslate' ); ?></a>
				</p>
			</section>

		</div>

		<div class="mtwp-review-actions">
			<button type="submit" name="save" value="1" class="button button-secondary">
				<?php esc_html_e( 'Save', 'mettranslate' ); ?>
			</button>
			<button type="submit" name="publish" value="1" class="button button-primary">
				<?php esc_html_e( 'Publish (mark reviewed)', 'mettranslate' ); ?>
			</button>
		</div>
	</form>
</div>
