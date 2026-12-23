<?php
/**
 * Copies settings from the old plugins into `bsl_settings` once.
 *
 * Old options are kept so the old plugins still work if the suite is removed.
 * Options that hold data rather than settings (bigspy_internal_link_history,
 * bigspy_popular_*_version/updated_at, bsi_db_version, bsi_purged_forbidden) keep their names.
 */
defined( 'ABSPATH' ) || exit;

const BSL_MIGRATED = 'bsl_migrated';

function bsl_migrate() {
	if ( get_option( BSL_MIGRATED ) ) {
		return;
	}
	$saved = get_option( BSL_OPTION, array() );
	$s     = is_array( $saved ) ? $saved : array();

	$analytics = array(
		'bigspy_popular_window_days'    => 'popular_window_days',
		'bigspy_popular_retention_days' => 'popular_retention',
	);
	$g = (array) ( $s['analytics'] ?? $s['generator'] ?? array() );
	foreach ( $analytics as $old => $new ) {
		$value = get_option( $old, null );
		if ( null !== $value && ! isset( $g[ $new ] ) ) {
			$g[ $new ] = absint( $value );
		}
	}
	if ( $g ) {
		$s['analytics'] = $g;
	}

	$bsi = get_option( 'bsi_settings', null );
	if ( is_array( $bsi ) && ! isset( $s['insights'] ) ) {
		$s['insights'] = array_intersect_key( $bsi, bsl_settings_defaults()['insights'] );
	}

	bsl_update_settings( $s );
	update_option( BSL_MIGRATED, BSL_VERSION, false );
}

// Also runs for sites that update by replacing files without reactivating.
add_action( 'admin_init', 'bsl_migrate', 5 );
