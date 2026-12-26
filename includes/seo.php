<?php
/**
 * SEO description: saved for the active SEO plugin, or printed by this plugin.
 *
 * @package TWAW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which SEO plugin is active.
 *
 * @return string yoast|rankmath|seopress|aioseo|none
 */
function twaw_seo_plugin() {
	if ( defined( 'WPSEO_VERSION' ) ) {
		return 'yoast';
	}
	if ( defined( 'RANK_MATH_VERSION' ) ) {
		return 'rankmath';
	}
	if ( defined( 'SEOPRESS_VERSION' ) ) {
		return 'seopress';
	}
	if ( defined( 'AIOSEO_VERSION' ) ) {
		return 'aioseo';
	}
	return 'none';
}

/**
 * Save the description and focus keyword for the post.
 *
 * @param int    $post_id     Post ID.
 * @param string $description Meta description.
 * @param string $keyword     Focus keyword.
 */
function twaw_save_seo( $post_id, $description, $keyword ) {
	$description = sanitize_text_field( $description );
	$keyword     = sanitize_text_field( $keyword );

	update_post_meta( $post_id, '_twaw_description', $description );

	switch ( twaw_seo_plugin() ) {
		case 'yoast':
			update_post_meta( $post_id, '_yoast_wpseo_metadesc', $description );
			if ( '' !== $keyword ) {
				update_post_meta( $post_id, '_yoast_wpseo_focuskw', $keyword );
			}
			break;
		case 'rankmath':
			update_post_meta( $post_id, 'rank_math_description', $description );
			if ( '' !== $keyword ) {
				update_post_meta( $post_id, 'rank_math_focus_keyword', $keyword );
			}
			break;
		case 'seopress':
			update_post_meta( $post_id, '_seopress_titles_desc', $description );
			if ( '' !== $keyword ) {
				update_post_meta( $post_id, '_seopress_analysis_target_kw', $keyword );
			}
			break;
	}

	// Always fill the excerpt so themes and SEO plugins without our support can use it.
	if ( '' === get_post_field( 'post_excerpt', $post_id ) ) {
		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_excerpt' => $description,
			)
		);
	}
}

/**
 * Print the meta description on single posts when no SEO plugin handles it.
 */
function twaw_print_meta_description() {
	if ( ! is_singular() || 'none' !== twaw_seo_plugin() || ! twaw_setting( 'seo_meta' ) ) {
		return;
	}
	$description = get_post_meta( get_queried_object_id(), '_twaw_description', true );
	if ( is_string( $description ) && '' !== $description ) {
		echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
	}
}
add_action( 'wp_head', 'twaw_print_meta_description', 1 );
