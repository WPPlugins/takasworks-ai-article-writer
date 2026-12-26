<?php
/**
 * Featured image from Unsplash or Pexels.
 *
 * @package TWAW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Find a photo for the keywords. Unsplash first, Pexels as fallback.
 *
 * @param string $keywords English search words.
 * @return array|false array( url, credit_html, credit_text ) or false.
 */
function twaw_find_photo( $keywords ) {
	$keywords = trim( preg_replace( '/[^\p{L}\p{N}\s\-]+/u', ' ', (string) $keywords ) );
	if ( '' === $keywords ) {
		return false;
	}
	$unsplash = trim( (string) twaw_setting( 'unsplash_key' ) );
	$pexels   = trim( (string) twaw_setting( 'pexels_key' ) );

	if ( '' !== $unsplash ) {
		$response = wp_remote_get(
			add_query_arg(
				array(
					'query'          => rawurlencode( $keywords ),
					'orientation'    => 'landscape',
					'per_page'       => 10,
					'content_filter' => 'high',
				),
				'https://api.unsplash.com/search/photos'
			),
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization'  => 'Client-ID ' . $unsplash,
					'Accept-Version' => 'v1',
				),
			)
		);
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! empty( $data['results'] ) && is_array( $data['results'] ) ) {
				$photo = $data['results'][ wp_rand( 0, count( $data['results'] ) - 1 ) ];
				if ( ! empty( $photo['urls']['regular'] ) ) {
					// Unsplash API guidelines: trigger the download endpoint when a photo is used.
					if ( ! empty( $photo['links']['download_location'] ) ) {
						wp_remote_get(
							$photo['links']['download_location'],
							array(
								'timeout'  => 5,
								'blocking' => false,
								'headers'  => array( 'Authorization' => 'Client-ID ' . $unsplash ),
							)
						);
					}
					$name    = isset( $photo['user']['name'] ) ? $photo['user']['name'] : '';
					$profile = isset( $photo['user']['links']['html'] ) ? $photo['user']['links']['html'] : 'https://unsplash.com/';
					$ref     = '?utm_source=tw_ai_article_writer&utm_medium=referral';
					return array(
						'url'         => $photo['urls']['regular'],
						'alt'         => isset( $photo['alt_description'] ) ? (string) $photo['alt_description'] : '',
						'credit_html' => 'Photo by <a href="' . esc_url( $profile . $ref ) . '">' . esc_html( $name ) . '</a> on <a href="' . esc_url( 'https://unsplash.com/' . $ref ) . '">Unsplash</a>',
					);
				}
			}
		}
	}

	if ( '' !== $pexels ) {
		$response = wp_remote_get(
			add_query_arg(
				array(
					'query'       => rawurlencode( $keywords ),
					'orientation' => 'landscape',
					'per_page'    => 10,
				),
				'https://api.pexels.com/v1/search'
			),
			array(
				'timeout' => 15,
				'headers' => array( 'Authorization' => $pexels ),
			)
		);
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! empty( $data['photos'] ) && is_array( $data['photos'] ) ) {
				$photo = $data['photos'][ wp_rand( 0, count( $data['photos'] ) - 1 ) ];
				if ( ! empty( $photo['src']['large'] ) ) {
					$name = isset( $photo['photographer'] ) ? $photo['photographer'] : '';
					$link = isset( $photo['photographer_url'] ) ? $photo['photographer_url'] : 'https://www.pexels.com/';
					return array(
						'url'         => $photo['src']['large'],
						'alt'         => isset( $photo['alt'] ) ? (string) $photo['alt'] : '',
						'credit_html' => 'Photo by <a href="' . esc_url( $link ) . '">' . esc_html( $name ) . '</a> on <a href="https://www.pexels.com/">Pexels</a>',
					);
				}
			}
		}
	}
	return false;
}

/**
 * Download a photo into the Media Library and set it as the post's featured image.
 *
 * @param int    $post_id  Post ID.
 * @param string $keywords English search words.
 * @param string $alt      Alt text (article title).
 * @return int|false Attachment ID.
 */
function twaw_set_featured_image( $post_id, $keywords, $alt ) {
	$photo = twaw_find_photo( $keywords );
	if ( ! $photo ) {
		return false;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = download_url( $photo['url'], 30 );
	if ( is_wp_error( $tmp ) ) {
		return false;
	}
	if ( filesize( $tmp ) > 8 * MB_IN_BYTES ) {
		wp_delete_file( $tmp );
		return false;
	}

	$file = array(
		'name'     => sanitize_file_name( 'twaw-' . $post_id . '-' . time() . '.jpg' ),
		'tmp_name' => $tmp,
	);
	$id   = media_handle_sideload( $file, $post_id, $alt, array( 'post_excerpt' => $photo['credit_html'] ) );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return false;
	}

	update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
	set_post_thumbnail( $post_id, $id );
	return (int) $id;
}
