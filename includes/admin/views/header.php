<?php
/**
 * Admin header partial.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<header class="mtwp-header">
	<div class="mtwp-header-inner">
		<div class="mtwp-brand">
			<span class="mtwp-brand-mark dashicons dashicons-translation"></span>
			<div class="mtwp-brand-text">
				<h1 class="mtwp-brand-title"><?php esc_html_e( 'MetTranslate WP', 'mettranslate' ); ?></h1>
				<p class="mtwp-brand-sub"><?php esc_html_e( 'English to Bahasa Melayu, saved as a linked SEO post.', 'mettranslate' ); ?></p>
			</div>
		</div>
		<div class="mtwp-header-meta">
			<span class="mtwp-version">v<?php echo esc_html( METTRANSLATE_VERSION ); ?></span>
		</div>
	</div>
</header>
