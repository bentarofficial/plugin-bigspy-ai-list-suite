<?php
/** Settings page: modules and data retention. */
defined( 'ABSPATH' ) || exit;


add_action( 'admin_menu', function () {
	add_menu_page(
		__( 'BIGSPY AI List Suite', 'bigspy-ai-list-suite' ),
		__( 'AI List Suite', 'bigspy-ai-list-suite' ),
		'manage_options',
		BSL_PAGE,
		'bsl_settings_page',
		'dashicons-list-view',
		58
	);
} );

add_filter( 'plugin_action_links_' . plugin_basename( BSL_FILE ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . BSL_PAGE ) ) . '">' . esc_html__( 'Settings', 'bigspy-ai-list-suite' ) . '</a>' );
	return $links;
} );

function bsl_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s       = bsl_settings();
	$saved   = ! empty( $_GET['bsl_saved'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'BIGSPY AI List Suite', 'bigspy-ai-list-suite' ); ?> <small style="font-size:13px;color:#646970">v<?php echo esc_html( BSL_VERSION ); ?></small></h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'bigspy-ai-list-suite' ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'Listings are WooCommerce products. Install and activate WooCommerce to use listing analytics.', 'bigspy-ai-list-suite' ); ?></p></div>
		<?php endif; ?>
		<?php do_action( 'bsl_settings_top' ); ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bsl_save_settings">
			<?php wp_nonce_field( 'bsl_save_settings' ); ?>

			<h2><?php esc_html_e( 'Modules', 'bigspy-ai-list-suite' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php foreach ( bsl_modules() as $id => $module ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $module['label'] ); ?></th>
						<td>
							<label><input type="checkbox" name="bsl[modules][<?php echo esc_attr( $id ); ?>]" value="1" <?php checked( ! empty( $s['modules'][ $id ] ) ); ?>> <?php esc_html_e( 'On', 'bigspy-ai-list-suite' ); ?></label>
							<p class="description"><?php echo esc_html( $module['description'] ); ?></p>
							<?php if ( bsl_legacy_loaded( $id ) ) : ?>
								<p class="description" style="color:#b32d2e"><?php esc_html_e( 'The old plugin for this module is still active, so this module is paused. Deactivate the old plugin.', 'bigspy-ai-list-suite' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>

			<?php do_action( 'bsl_settings_sections', $s ); ?>
			<h2><?php esc_html_e( 'Data', 'bigspy-ai-list-suite' ); ?></h2>
			<p><label><input type="checkbox" name="bsl[delete_data]" value="1" <?php checked( ! empty( $s['delete_data'] ) ); ?>> <?php esc_html_e( 'Delete all suite data when the plugin is deleted (website insights, click statistics, settings). Listings and posts are never deleted.', 'bigspy-ai-list-suite' ); ?></label></p>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_bsl_save_settings', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'bigspy-ai-list-suite' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'bsl_save_settings' );
	$in  = isset( $_POST['bsl'] ) && is_array( $_POST['bsl'] ) ? wp_unslash( $_POST['bsl'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is sanitized below.
	$old = bsl_settings();
	$s   = $old;

	foreach ( array_keys( bsl_module_ids() ) as $id ) {
		$s['modules'][ $id ] = empty( $in['modules'][ $id ] ) ? 0 : 1;
	}
	$s['delete_data'] = empty( $in['delete_data'] ) ? 0 : 1;
	$s = apply_filters( 'bsl_sanitize_settings', $s, $in, $old );
	bsl_update_settings( $s );

	foreach ( array_keys( bsl_module_ids() ) as $id ) {
		if ( ! empty( $old['modules'][ $id ] ) && empty( $s['modules'][ $id ] ) ) {
			bsl_module_disabled( $id );
		}
	}
	wp_safe_redirect( admin_url( 'admin.php?page=' . BSL_PAGE . '&bsl_saved=1' ) );
	exit;
} );

/* Overview at the top of the settings page. */
function bsl_overview() {
	global $wpdb;
	$out = array();
	if ( post_type_exists( 'product' ) ) {
		$counts            = wp_count_posts( 'product' );
		$out['listings']   = (int) ( $counts->publish ?? 0 );
		$out['drafts']     = (int) ( $counts->draft ?? 0 );
	}
	if ( class_exists( 'BSI_Store' ) ) {
		$checks = BSI_Store::checks_table();
		$c      = BSI_Store::counts();
		$out['sites']         = (int) $c['sites'];
		$out['sites_no_data'] = (int) $c['sites'] - (int) $c['fetched'];
		// Websites whose latest uptime check failed.
		$out['sites_down'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$checks} c JOIN (SELECT domain, MAX(checked_at) t FROM {$checks} GROUP BY domain) l ON l.domain = c.domain AND l.t = c.checked_at WHERE c.ok = 0" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table names, no input.
	}
	return $out;
}

add_action( 'bsl_settings_top', function () {
	$o = bsl_overview();
	if ( ! $o ) {
		return;
	}
	$labels = array(
		'listings'      => array( __( 'Published listings', 'bigspy-ai-list-suite' ), admin_url( 'edit.php?post_type=product' ) ),
		'drafts'        => array( __( 'Listing drafts', 'bigspy-ai-list-suite' ), admin_url( 'edit.php?post_type=product&post_status=draft' ) ),
		'sites_no_data' => array( __( 'Websites without data yet', 'bigspy-ai-list-suite' ), '' ),
		'sites_down'    => array( __( 'Websites down at last check', 'bigspy-ai-list-suite' ), '' ),

	);
	echo '<div style="display:flex;flex-wrap:wrap;gap:12px;margin:16px 0">';
	foreach ( $labels as $key => $label ) {
		if ( ! isset( $o[ $key ] ) ) {
			continue;
		}
		$alert = in_array( $key, array( 'sites_down' ), true ) && $o[ $key ] > 0;
		echo '<div style="min-width:150px;padding:12px 16px;background:#fff;border:1px solid ' . ( $alert ? '#d63638' : '#dcdcde' ) . ';border-radius:6px">';
		echo '<div style="font-size:24px;font-weight:600;color:' . ( $alert ? '#d63638' : '#1d2327' ) . '">' . esc_html( number_format_i18n( $o[ $key ] ) ) . '</div>';
		echo $label[1] ? '<a href="' . esc_url( $label[1] ) . '">' . esc_html( $label[0] ) . '</a>' : '<span>' . esc_html( $label[0] ) . '</span>';
		echo '</div>';
	}
	echo '</div>';
} );

// Check the same ranked query used by the theme, only on the suite settings screen.
add_action( 'bsl_settings_top', function () {
	if ( ! post_type_exists( 'product' ) ) {
		return;
	}
	if ( ! bsl_module_enabled( 'analytics' ) ) {
		$message = __( 'Enable Listing analytics to rank Popular listings.', 'bigspy-ai-list-suite' );
	} elseif ( ! function_exists( 'bigspy_popular_query_args' ) || bsl_legacy_loaded( 'analytics' ) ) {
		return;
	} else {
		$source = function_exists( 'bst_popular_source_default' ) ? bst_popular_source_default() : 'blend';
		$ids = get_posts( bigspy_popular_query_args( array(
			'post_type'             => 'product',
			'post_status'           => 'publish',
			'posts_per_page'        => 1,
			'fields'                => 'ids',
			'suppress_filters'      => false,
			'bigspy_popular_source' => $source,
		) ) );
		if ( $ids ) {
			return;
		}
		$message = __( 'Popular has no ranked listings for the default source.', 'bigspy-ai-list-suite' );
		if ( 'traffic' !== $source ) {
			$message .= ' ' . __( 'Clicks on Visit Website count for visitors other than administrators.', 'bigspy-ai-list-suite' );
		}
		if ( 'clicks' !== $source ) {
			$message .= ' ' . ( class_exists( 'BSI_Traffic' )
				? __( 'Check whether Site Insights has traffic estimates and has synced them.', 'bigspy-ai-list-suite' )
				: __( 'Enable Site Insights for traffic estimates.', 'bigspy-ai-list-suite' ) );
		}
	}
	echo '<div class="notice notice-info inline"><p>' . esc_html( $message ) . '</p></div>';
} );
