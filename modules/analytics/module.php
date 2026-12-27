<?php
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/popular-analytics.php';
require_once __DIR__ . '/listing-tools.php';
bigspy_popular_maybe_install();

add_action( 'bsl_settings_sections', function ( $settings ) {
	$g = $settings['analytics'];
	?>
	<h2><?php esc_html_e( 'Listing analytics', 'bigspy-ai-list-suite' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Popular ranking', 'bigspy-ai-list-suite' ); ?></th>
			<td><label><?php esc_html_e( 'Period (days)', 'bigspy-ai-list-suite' ); ?> <input type="number" min="1" max="365" name="bsl[analytics][popular_window_days]" value="<?php echo esc_attr( $g['popular_window_days'] ); ?>" style="width:80px"></label>
			<label style="margin-left:16px"><?php esc_html_e( 'Keep click data (days)', 'bigspy-ai-list-suite' ); ?> <input type="number" min="1" max="3650" name="bsl[analytics][popular_retention]" value="<?php echo esc_attr( $g['popular_retention'] ); ?>" style="width:80px"></label></td>
		</tr>
		<tr>
			<th scope="row"><label for="bsl-facts-stale"><?php esc_html_e( 'Re-check listing facts after (days)', 'bigspy-ai-list-suite' ); ?></label></th>
			<td><input id="bsl-facts-stale" type="number" min="7" max="365" name="bsl[analytics][facts_stale_days]" value="<?php echo esc_attr( $g['facts_stale_days'] ?? 90 ); ?>">
			<p class="description"><?php esc_html_e( 'The "Facts checked" column on Products turns red after this many days.', 'bigspy-ai-list-suite' ); ?></p></td>
		</tr>
	</table>
	<?php
} );

add_filter( 'bsl_sanitize_settings', function ( $s, $in, $old ) {
	$g = (array) ( $in['analytics'] ?? array() );
	if ( ! $g ) {
		return $s;
	}
	$window                  = max( 1, min( 365, absint( $g['popular_window_days'] ?? 30 ) ) );
	$s['analytics']          = array_merge( $s['analytics'], array(
		'popular_window_days'  => $window,
		'popular_retention'    => max( $window, min( 3650, absint( $g['popular_retention'] ?? 90 ) ) ),
		'facts_stale_days'     => max( 7, min( 365, absint( $g['facts_stale_days'] ?? 90 ) ) ),
	) );
	if ( $old['analytics']['popular_window_days'] !== $window ) {
		add_action( 'shutdown', 'bigspy_popular_rebuild_scores' );
	}
	return $s;
}, 10, 3 );
