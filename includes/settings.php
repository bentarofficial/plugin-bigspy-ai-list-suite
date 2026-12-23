<?php
/** One option, `bsl_settings`, holds every setting of the suite. */
defined( 'ABSPATH' ) || exit;

const BSL_OPTION = 'bsl_settings';

function bsl_settings_defaults() {
	return array(
		'modules'    => array( 'analytics' => 1, 'insights' => 1, 'badge' => 1 ),
		// Delete tables, listing data and settings when the plugin is deleted.
		'delete_data' => 0,
		'analytics' => array(
			'popular_window_days'  => 30,
			'popular_retention'    => 90,
			'facts_stale_days'     => 90,
		),
		'badge'      => array(
			'heading' => 'Display your featured badge',
			'label'   => 'Featured on',
		),
		'insights'   => array(
			'post_types'       => 'product',
			'url_meta_keys'    => '_product_url, _bigspy_website_url, _website_url, website_url, _website, website, _url',
			'auto_insert'      => 1,
			'refresh_days'     => 7,
			'monitor_minutes'  => 60,
			'google_api_key'   => '',
			'openpagerank_key' => '',
		),
	);
}

/** All settings merged over the defaults, one level deep for the groups. */
function bsl_settings() {
	$saved = get_option( BSL_OPTION, array() );
	$saved = is_array( $saved ) ? $saved : array();
	// Preserve the analytics preferences and opt-out from the former combined module.
	if ( isset( $saved['modules']['generator'] ) && ! isset( $saved['modules']['analytics'] ) ) {
		$saved['modules']['analytics'] = $saved['modules']['generator'];
	}
	$saved['analytics'] = $saved['analytics'] ?? $saved['generator'] ?? array();
	$out = bsl_settings_defaults();
	foreach ( $out as $key => $default ) {
		if ( ! array_key_exists( $key, $saved ) ) {
			continue;
		}
		$out[ $key ] = is_array( $default ) ? array_replace( $default, array_intersect_key( (array) $saved[ $key ], $default ) ) : $saved[ $key ];
	}
	return $out;
}

/** Reads `group.key` or `key`. */
function bsl_get( $path, $fallback = null ) {
	$value = bsl_settings();
	foreach ( explode( '.', $path ) as $part ) {
		if ( ! is_array( $value ) || ! array_key_exists( $part, $value ) ) {
			return $fallback;
		}
		$value = $value[ $part ];
	}
	return $value;
}

function bsl_update_settings( array $settings ) {
	update_option( BSL_OPTION, $settings, false );
}

/** Masked form for display, e.g. sk-…3f9a. */
function bsl_mask_key( $key ) {
	$key = (string) $key;
	if ( '' === $key ) {
		return '';
	}
	return strlen( $key ) > 8 ? substr( $key, 0, 3 ) . '…' . substr( $key, -4 ) : '••••';
}
