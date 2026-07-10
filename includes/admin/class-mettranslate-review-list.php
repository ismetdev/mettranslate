<?php
/**
 * Review list table.
 *
 * Lists the English posts created by Bulk Translation that are still flagged for
 * review (META_NEEDS_REVIEW = 1). Built on the core WP_List_Table so it reuses
 * the familiar Posts-list look and is responsive out of the box. This is a
 * separate list of our own; the real Posts screen is never touched.
 *
 * The query is written around a language pair so more pairs can be added later;
 * for now every reviewable post is Malay -> English.
 *
 * @package MetTranslate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class MetTranslate_Review_List_Table
 */
class MetTranslate_Review_List_Table extends WP_List_Table {

	/**
	 * Rows per page.
	 */
	const PER_PAGE = 20;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'mtwp_review',
				'plural'   => 'mtwp_reviews',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Column definitions.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'title'         => __( 'Title', 'mettranslate' ),
			'language_pair' => __( 'Language pair', 'mettranslate' ),
			'author'        => __( 'Author', 'mettranslate' ),
			'date'          => __( 'Date', 'mettranslate' ),
			'view'          => __( 'Review', 'mettranslate' ),
		);
	}

	/**
	 * Run the query and set up pagination.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$per_page = self::PER_PAGE;
		$paged    = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only paging.

		$query = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => $per_page,
				'paged'          => $paged,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => $this->pair_meta_query( 'ms_en' ),
			)
		);

		$this->items = $query->posts;

		$this->set_pagination_args(
			array(
				'total_items' => (int) $query->found_posts,
				'per_page'    => $per_page,
				'total_pages' => (int) $query->max_num_pages,
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), array() );
	}

	/**
	 * Meta query selecting reviewable English posts for a given language pair.
	 *
	 * Kept as its own method so additional pairs can extend the mapping without
	 * touching prepare_items().
	 *
	 * @param string $pair Pair key (currently only 'ms_en').
	 * @return array
	 */
	private function pair_meta_query( $pair ) {
		// All reviewable posts are canonical English flagged for review. The pair
		// key is reserved for future direction filters.
		unset( $pair );

		return array(
			'relation' => 'AND',
			array(
				'key'     => MetTranslate_Settings::META_NEEDS_REVIEW,
				'value'   => 1,
				'compare' => '=',
			),
			array(
				'key'     => MetTranslate_Settings::META_IS_TRANSLATION,
				'compare' => 'NOT EXISTS',
			),
		);
	}

	/**
	 * Title column: links to the dedicated review page.
	 *
	 * @param WP_Post $item Post.
	 * @return string
	 */
	public function column_title( $item ) {
		$url   = MetTranslate_Admin::review_url( $item->ID );
		$title = get_the_title( $item ) ? get_the_title( $item ) : __( '(no title)', 'mettranslate' );

		$link = sprintf(
			'<strong><a class="row-title" href="%1$s">%2$s</a></strong>',
			esc_url( $url ),
			esc_html( $title )
		);

		$actions = array(
			'review' => sprintf( '<a href="%1$s">%2$s</a>', esc_url( $url ), esc_html__( 'Review', 'mettranslate' ) ),
			'unpair' => sprintf(
				'<a href="%1$s" class="mtwp-confirm submitdelete" data-confirm="%2$s">%3$s</a>',
				esc_url( MetTranslate_Admin::unpair_url( $item->ID ) ),
				esc_attr__( 'Move this English post to Trash and un-pair its Malay original so it can be translated again?', 'mettranslate' ),
				esc_html__( 'Delete & unpair', 'mettranslate' )
			),
		);

		return $link . $this->row_actions( $actions );
	}

	/**
	 * Language pair column.
	 *
	 * @param WP_Post $item Post.
	 * @return string
	 */
	public function column_language_pair( $item ) {
		$translation_id = (int) get_post_meta( $item->ID, MetTranslate_Settings::META_TRANSLATION_ID, true );
		$source_lang    = $translation_id ? (string) get_post_meta( $translation_id, MetTranslate_Settings::META_LANG, true ) : '';
		$source_lang    = '' !== $source_lang ? $source_lang : (string) MetTranslate_Settings::get( 'target_lang' );
		$target_lang    = (string) get_post_meta( $item->ID, MetTranslate_Settings::META_LANG, true );
		$target_lang    = '' !== $target_lang ? $target_lang : 'English';

		return esc_html( $source_lang . ' → ' . $target_lang );
	}

	/**
	 * Author column.
	 *
	 * @param WP_Post $item Post.
	 * @return string
	 */
	public function column_author( $item ) {
		$name = get_the_author_meta( 'display_name', $item->post_author );
		return esc_html( $name ? $name : '—' );
	}

	/**
	 * Date column.
	 *
	 * @param WP_Post $item Post.
	 * @return string
	 */
	public function column_date( $item ) {
		$stamp = mysql2date( get_option( 'date_format' ), $item->post_date );
		return esc_html( $stamp );
	}

	/**
	 * View column: button opening the review page.
	 *
	 * @param WP_Post $item Post.
	 * @return string
	 */
	public function column_view( $item ) {
		return sprintf(
			'<a class="button" href="%1$s">%2$s</a>',
			esc_url( MetTranslate_Admin::review_url( $item->ID ) ),
			esc_html__( 'View', 'mettranslate' )
		);
	}

	/**
	 * Fallback for any column without a dedicated method.
	 *
	 * @param WP_Post $item        Post.
	 * @param string  $column_name Column key.
	 * @return string
	 */
	public function column_default( $item, $column_name ) {
		return '';
	}

	/**
	 * Message shown when there is nothing to review.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No posts are waiting for review.', 'mettranslate' );
	}
}
