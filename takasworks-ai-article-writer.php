<?php
/**
 * Plugin Name:       Takasworks AI Article Writer
 * Description:       Write blog post drafts with Gemini, ChatGPT or Claude from a topic: title, headings, table of contents, featured image and SEO description in one click.
 * Version:           1.2.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            takasworks
 * Author URI:        https://twcore.jp/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       takasworks-ai-article-writer
 *
 * @package TWAW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TWAW_VERSION', '1.2.0' );
define( 'TWAW_FILE', __FILE__ );
define( 'TWAW_PATH', plugin_dir_path( __FILE__ ) );
define( 'TWAW_URL', plugin_dir_url( __FILE__ ) );

require_once TWAW_PATH . 'includes/settings.php';
require_once TWAW_PATH . 'includes/ai.php';
require_once TWAW_PATH . 'includes/toc.php';
require_once TWAW_PATH . 'includes/images.php';
require_once TWAW_PATH . 'includes/seo.php';
require_once TWAW_PATH . 'includes/category.php';
require_once TWAW_PATH . 'includes/generator.php';

if ( is_admin() ) {
	require_once TWAW_PATH . 'includes/category-admin.php';
	require_once TWAW_PATH . 'includes/admin-page.php';
}

register_activation_hook( __FILE__, 'twaw_migrate_old' );
add_action( 'admin_init', 'twaw_migrate_old', 20 );

/**
 * 1.0.9: the old default Gemini backup model (gemini-flash-lite-latest) wrote noticeably weaker articles.
 * Sites still on that untouched default move to gemini-pro-latest, once. A later choice of flash-lite is kept.
 */
function twaw_update_backup_default() {
	if ( get_option( 'twaw_backup_v2' ) ) {
		return;
	}
	$settings = get_option( 'twaw_settings' );
	if ( is_array( $settings ) && isset( $settings['backup_models']['gemini'] ) && 'gemini-flash-lite-latest' === $settings['backup_models']['gemini'] ) {
		$settings['backup_models']['gemini'] = 'gemini-pro-latest';
		update_option( 'twaw_settings', $settings );
	}
	update_option( 'twaw_backup_v2', 1, false );
}
add_action( 'admin_init', 'twaw_update_backup_default', 21 );

/**
 * Copy API keys from the old private "Gemini AI Autoblog" plugin (gaa_* options) into empty fields.
 * Runs once on activation and on admin screens, so it also works when settings were saved before.
 */
function twaw_migrate_old() {
	if ( get_option( 'twaw_migrated_gaa' ) ) {
		return;
	}
	$saved    = get_option( 'twaw_settings', array() );
	$settings = array_merge( twaw_default_settings(), is_array( $saved ) ? $saved : array() );
	$changed  = false;

	$gemini = get_option( 'gaa_api_key', '' );
	if ( is_string( $gemini ) && '' !== trim( $gemini ) && empty( $settings['api_keys']['gemini'] ) ) {
		$settings['api_keys']           = (array) $settings['api_keys'];
		$settings['api_keys']['gemini'] = sanitize_text_field( trim( $gemini ) );
		$changed                        = true;
	}
	$model = get_option( 'gaa_model', '' );
	if ( is_string( $model ) && preg_match( '/^gemini[A-Za-z0-9._\-]*$/', $model ) && empty( $settings['models']['gemini'] ) ) {
		$settings['models']           = (array) $settings['models'];
		$settings['models']['gemini'] = $model;
		$changed                      = true;
	}
	$map = array(
		'gaa_unsplash_api_key' => 'unsplash_key',
		'gaa_pexels_api_key'   => 'pexels_key',
	);
	foreach ( $map as $old => $new ) {
		$value = get_option( $old, '' );
		if ( is_string( $value ) && '' !== trim( $value ) && '' === (string) $settings[ $new ] ) {
			$settings[ $new ] = sanitize_text_field( trim( $value ) );
			$changed          = true;
		}
	}

	if ( $changed ) {
		update_option( 'twaw_settings', $settings, false );
	}
	update_option( 'twaw_migrated_gaa', 1, false );
}

/**
 * Settings link on the Plugins screen.
 *
 * @param array $links Action links.
 * @return array
 */
function twaw_action_links( $links ) {
	$url = admin_url( 'admin.php?page=twaw-settings' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'takasworks-ai-article-writer' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'twaw_action_links' );
