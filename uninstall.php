<?php
/**
 * Remove plugin settings. Generated posts and images stay.
 *
 * @package TWAW
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'twaw_settings' );
delete_option( 'twaw_migrated_gaa' );
delete_option( 'twaw_backup_v2' );
delete_option( 'twaw_model_switched' );
delete_post_meta_by_key( '_twaw_category_suggestion' );
foreach ( array( 'gemini', 'openai', 'claude' ) as $twaw_provider ) {
	delete_transient( 'twaw_models_' . $twaw_provider );
}
