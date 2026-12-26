<?php
/**
 * Settings storage.
 *
 * @package TWAW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default settings.
 *
 * @return array
 */
function twaw_default_settings() {
	return array(
		'provider'     => 'gemini',
		'api_keys'     => array(),
		'models'       => array(),
		'unsplash_key' => '',
		'pexels_key'   => '',
		'site_label'   => '',
		'audience'     => '',
		'tone'         => '',
		'min_chars'    => 2000,
		'rules'        => '',
		'add_toc'      => 1,
		'add_image'    => 1,
		'seo_meta'     => 1,
		'en_slug'      => 1,
		'cat_auto'     => 0,
		'cat_exclude'  => array(),
		'cat_fallback' => 0,
	);
}

/**
 * All settings merged with defaults.
 *
 * @return array
 */
function twaw_settings() {
	$saved = get_option( 'twaw_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( twaw_default_settings(), $saved );
}

/**
 * One setting value.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function twaw_setting( $key ) {
	$settings = twaw_settings();
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

/**
 * Sanitize the settings array.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function twaw_sanitize_settings( $input ) {
	$old   = twaw_settings();
	$input = is_array( $input ) ? $input : array();
	$out   = twaw_default_settings();

	$providers            = twaw_providers();
	$out['provider']      = ( isset( $input['provider'] ) && isset( $providers[ $input['provider'] ] ) ) ? $input['provider'] : 'gemini';
	$out['api_keys']      = array();
	$out['models']        = array();
	$out['backup_models'] = array();
	foreach ( array_keys( $providers ) as $id ) {
		$value = isset( $input['api_keys'][ $id ] ) ? trim( sanitize_text_field( $input['api_keys'][ $id ] ) ) : '';
		if ( '' === $value && empty( $input['clear_keys'][ $id ] ) ) {
			$value = isset( $old['api_keys'][ $id ] ) ? (string) $old['api_keys'][ $id ] : '';
		}
		if ( '' !== $value ) {
			$out['api_keys'][ $id ] = $value;
		}
		$model   = isset( $input['models'][ $id ] ) ? preg_replace( '/^models\//', '', trim( sanitize_text_field( $input['models'][ $id ] ) ) ) : '';
		$pattern = 'wpai' === $id ? '/^[A-Za-z0-9][A-Za-z0-9._:\-, ]{0,300}$/' : '/^[A-Za-z0-9][A-Za-z0-9._:\-]{0,100}$/';
		if ( preg_match( $pattern, $model ) ) {
			$out['models'][ $id ] = $model;
		}
		$backup = isset( $input['backup_models'][ $id ] ) ? trim( sanitize_text_field( $input['backup_models'][ $id ] ) ) : ( isset( $old['backup_models'][ $id ] ) && ! isset( $input['backup_models'] ) ? (string) $old['backup_models'][ $id ] : '' );
		if ( '' === $backup || preg_match( '/^[A-Za-z0-9][A-Za-z0-9._:\-]{0,100}$/', $backup ) ) {
			$out['backup_models'][ $id ] = $backup;
		}
		delete_transient( 'twaw_models_' . $id );
	}

	foreach ( array( 'unsplash_key', 'pexels_key' ) as $key ) {
		$value = isset( $input[ $key ] ) ? trim( sanitize_text_field( $input[ $key ] ) ) : '';
		// An empty password field keeps the saved key; the "clear" box removes it.
		if ( '' === $value && empty( $input[ 'clear_' . $key ] ) ) {
			$value = $old[ $key ];
		}
		$out[ $key ] = $value;
	}

	foreach ( array( 'site_label', 'audience', 'tone' ) as $key ) {
		$out[ $key ] = isset( $input[ $key ] ) ? mb_substr( sanitize_text_field( $input[ $key ] ), 0, 200 ) : '';
	}
	$out['rules'] = isset( $input['rules'] ) ? mb_substr( sanitize_textarea_field( $input['rules'] ), 0, 2000 ) : '';

	$min              = isset( $input['min_chars'] ) ? absint( $input['min_chars'] ) : 2000;
	$out['min_chars'] = max( 300, min( 10000, $min ) );

	foreach ( array( 'add_toc', 'add_image', 'seo_meta', 'en_slug', 'cat_auto' ) as $key ) {
		$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
	}

	$out['cat_exclude']  = isset( $input['cat_exclude'] ) && is_array( $input['cat_exclude'] ) ? array_values( array_unique( array_filter( array_map( 'absint', $input['cat_exclude'] ) ) ) ) : array();
	$out['cat_fallback'] = isset( $input['cat_fallback'] ) ? absint( $input['cat_fallback'] ) : 0;

	return $out;
}

/**
 * Register the option.
 */
function twaw_register_settings() {
	register_setting(
		'twaw_settings_group',
		'twaw_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'twaw_sanitize_settings',
			'default'           => twaw_default_settings(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'twaw_register_settings' );

/**
 * Capability needed to generate articles. Filterable.
 *
 * @return string
 */
function twaw_generate_capability() {
	return apply_filters( 'twaw_generate_capability', 'publish_posts' );
}
