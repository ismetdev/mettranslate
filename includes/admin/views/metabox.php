<?php
/**
 * MetTranslate editor meta box view.
 *
 * Variables provided by MetTranslate_Metabox::render_box():
 *   WP_Post      $post
 *   bool         $is_translation
 *   WP_Post|null $source_post
 *   WP_Post|null $translation_post
 *   bool         $settings_enabled
 *   bool         $has_key
 *   string       $settings_url
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="mtwp-box">
<?php if ( $is_translation ) : ?>

	<p class="mtwp-badge is-good"><?php esc_html_e( 'Malay translation', 'mettranslate' ); ?></p>
	<?php if ( $source_post ) : ?>
		<p>
			<?php esc_html_e( 'Translated from:', 'mettranslate' ); ?><br />
			<a href="<?php echo esc_url( get_edit_post_link( $source_post->ID ) ); ?>">
				<?php echo esc_html( get_the_title( $source_post ) ); ?>
			</a>
		</p>
	<?php else : ?>
		<p class="mtwp-box-note"><?php esc_html_e( 'The original post was not found.', 'mettranslate' ); ?></p>
	<?php endif; ?>

<?php elseif ( ! $settings_enabled ) : ?>

	<p class="mtwp-box-note">
		<?php esc_html_e( 'Translation is turned off in MetTranslate settings.', 'mettranslate' ); ?>
		<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Open settings', 'mettranslate' ); ?></a>
	</p>

<?php elseif ( ! $has_key ) : ?>

	<p class="mtwp-box-note">
		<?php esc_html_e( 'Add an API key for your translation engine to start translating.', 'mettranslate' ); ?>
		<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Open settings', 'mettranslate' ); ?></a>
	</p>

<?php else : ?>

	<div class="mtwp-box-result" id="mtwp-box-result">
	<?php if ( $translation_post ) : ?>
		<p class="mtwp-badge is-good"><?php esc_html_e( 'Malay draft linked', 'mettranslate' ); ?></p>
		<p>
			<a href="<?php echo esc_url( get_edit_post_link( $translation_post->ID ) ); ?>" id="mtwp-box-link">
				<?php echo esc_html( get_the_title( $translation_post ) ); ?>
			</a><br />
			<span class="mtwp-box-sub">
				<?php
				/* translators: %s: post status such as draft or publish. */
				printf( esc_html__( 'Status: %s', 'mettranslate' ), esc_html( $translation_post->post_status ) );
				?>
			</span>
		</p>
	<?php endif; ?>
	</div>

	<button type="button" class="button button-primary" id="mtwp-box-translate"
		data-post="<?php echo esc_attr( $post->ID ); ?>"
		data-mode="<?php echo $translation_post ? 'update' : 'create'; ?>">
		<?php
		echo $translation_post
			? esc_html__( 'Update Malay draft', 'mettranslate' )
			: esc_html__( 'Create Malay draft', 'mettranslate' );
		?>
	</button>

	<p class="mtwp-box-hint">
		<?php esc_html_e( 'Save your latest changes first so they are included. Then fill the four Yoast SEO fields on the Malay post by hand.', 'mettranslate' ); ?>
	</p>

<?php endif; ?>
</div>
