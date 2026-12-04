<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'plugin_action_links_' . plugin_basename( LCC_FILE ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=lcc-settings' ) ) . '">Settings</a>' );
	return $links;
} );

add_action( 'admin_menu', function () {
	add_options_page( 'LeminAi Cookie Consent', 'Cookie Consent', 'manage_options', 'lcc-settings', 'lcc_settings_page' );
	add_submenu_page( 'options-general.php', 'Cookie Consent Log', 'Cookie Consent Log', 'manage_options', 'lcc-log', 'lcc_log_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'lcc_group', 'lcc_options', array( 'sanitize_callback' => 'lcc_sanitize' ) );
} );

function lcc_sanitize( $in ) {
	$old = lcc_options();
	$in  = is_array( $in ) ? $in : array();
	$out = $old;

	$out['company']           = sanitize_text_field( $in['company'] ?? $old['company'] );
	$out['cookie_policy_url'] = sanitize_text_field( $in['cookie_policy_url'] ?? $old['cookie_policy_url'] );
	$out['privacy_url']       = sanitize_text_field( $in['privacy_url'] ?? $old['privacy_url'] );
	$out['show_hindi']        = empty( $in['show_hindi'] ) ? 0 : 1;
	$out['log_enabled']       = empty( $in['log_enabled'] ) ? 0 : 1;
	$out['behind_cloudflare'] = empty( $in['behind_cloudflare'] ) ? 0 : 1;
	$out['log_retention_years'] = max( 1, min( 10, (int) ( $in['log_retention_years'] ?? 3 ) ) );

	$checks = array(
		'ga4_id'   => array( '/^G-[A-Z0-9]{4,}$/', 'Google Analytics ID must look like G-XXXXXXXXXX.' ),
		'ads_id'   => array( '/^AW-[0-9]{5,}$/', 'Google Ads ID must look like AW-1234567890.' ),
		'pixel_id' => array( '/^[0-9]{8,20}$/', 'Meta Pixel ID must be digits only.' ),
	);
	foreach ( $checks as $k => $c ) {
		$v = strtoupper( trim( (string) ( $in[ $k ] ?? '' ) ) );
		if ( '' === $v || preg_match( $c[0], $v ) ) {
			$out[ $k ] = $v;
		} else {
			$out[ $k ] = $old[ $k ];
			add_settings_error( 'lcc_options', 'lcc_' . $k, $c[1] );
		}
	}

	// Bumping the version makes every visitor see the banner again (use when the cookie list changes).
	$out['banner_version'] = (int) $old['banner_version'] + ( empty( $in['bump'] ) ? 0 : 1 );
	return $out;
}

function lcc_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o = lcc_options();
	$n = 'lcc_options';
	?>
	<div class="wrap">
		<h1>LeminAi Cookie Consent</h1>
		<?php settings_errors( 'lcc_options' ); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'lcc_group' ); ?>
			<h2 class="title">Trackers (loaded only after consent)</h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="ga4">Google Analytics 4 ID</label></th>
					<td><input id="ga4" class="regular-text" name="<?php echo $n; ?>[ga4_id]" value="<?php echo esc_attr( $o['ga4_id'] ); ?>" placeholder="G-XXXXXXXXXX">
					<p class="description">Loaded after the visitor accepts Analytics. Remove any other GA code (theme, Site Kit, header plugins) so it cannot load early.</p></td></tr>
				<tr><th><label for="pixel">Meta Pixel ID</label></th>
					<td><input id="pixel" class="regular-text" name="<?php echo $n; ?>[pixel_id]" value="<?php echo esc_attr( $o['pixel_id'] ); ?>" placeholder="1234567890123456">
					<p class="description">Loaded after the visitor accepts Marketing. Remove the hard-coded Pixel from header.php / Insert Headers and Footers first.</p></td></tr>
				<tr><th><label for="ads">Google Ads ID (optional)</label></th>
					<td><input id="ads" class="regular-text" name="<?php echo $n; ?>[ads_id]" value="<?php echo esc_attr( $o['ads_id'] ); ?>" placeholder="AW-1234567890"></td></tr>
			</table>

			<h2 class="title">Banner</h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="co">Company name in banner</label></th>
					<td><input id="co" class="regular-text" name="<?php echo $n; ?>[company]" value="<?php echo esc_attr( $o['company'] ); ?>"></td></tr>
				<tr><th><label for="cp">Cookie Policy URL</label></th>
					<td><input id="cp" class="regular-text" name="<?php echo $n; ?>[cookie_policy_url]" value="<?php echo esc_attr( $o['cookie_policy_url'] ); ?>"></td></tr>
				<tr><th><label for="pn">Privacy Notice URL</label></th>
					<td><input id="pn" class="regular-text" name="<?php echo $n; ?>[privacy_url]" value="<?php echo esc_attr( $o['privacy_url'] ); ?>"></td></tr>
				<tr><th>Hindi line</th>
					<td><label><input type="checkbox" name="<?php echo $n; ?>[show_hindi]" value="1" <?php checked( $o['show_hindi'] ); ?>> Show the Hindi line under the banner text</label></td></tr>
				<tr><th>Banner version</th>
					<td><strong><?php echo (int) $o['banner_version']; ?></strong>
					<p><label><input type="checkbox" name="<?php echo $n; ?>[bump]" value="1"> Ask every visitor again (tick when the cookie list or purposes change)</label></p>
					<p class="description">Consent also expires on its own after 12 months.</p></td></tr>
			</table>

			<h2 class="title">Consent log</h2>
			<table class="form-table" role="presentation">
				<tr><th>Log choices</th>
					<td><label><input type="checkbox" name="<?php echo $n; ?>[log_enabled]" value="1" <?php checked( $o['log_enabled'] ); ?>> Store timestamp, anonymised IP, choices and banner version</label></td></tr>
				<tr><th><label for="ret">Keep logs for (years)</label></th>
					<td><input id="ret" type="number" min="1" max="10" name="<?php echo $n; ?>[log_retention_years]" value="<?php echo (int) $o['log_retention_years']; ?>" class="small-text"> <span class="description">Older rows are deleted automatically every day. Retention schedule says 3 years.</span></td></tr>
				<tr><th>Behind Cloudflare</th>
					<td><label><input type="checkbox" name="<?php echo $n; ?>[behind_cloudflare]" value="1" <?php checked( $o['behind_cloudflare'] ); ?>> Read visitor IP from the CF-Connecting-IP header</label></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2 class="title">How to use</h2>
		<ul style="list-style:disc;margin-left:20px">
			<li>Footer / menu link: add a Custom Link with URL <code>#cookie-settings</code>, or use the shortcode <code>[leminai_cookie_settings]</code>.</li>
			<li>Cookie Policy page: <code>[leminai_cookie_settings style="button" text="Change cookie settings"]</code> then <code>[leminai_cookie_table]</code>.</li>
			<li>Block any other script until consent: <code>&lt;script type="text/plain" data-lcc-category="analytics"&gt;…&lt;/script&gt;</code> (or <code>marketing</code>). Iframes: <code>&lt;iframe data-lcc-category="marketing" data-src="https://…"&gt;</code>.</li>
		</ul>
	</div>
	<?php
}

/* ---- Log viewer + CSV export ---- */

function lcc_log_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wpdb;
	$table = lcc_table();
	$per   = 50;
	$page  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d OFFSET %d", $per, ( $page - 1 ) * $per ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$pages = max( 1, (int) ceil( $total / $per ) );
	$export = wp_nonce_url( admin_url( 'admin-post.php?action=lcc_export' ), 'lcc_export' );
	?>
	<div class="wrap">
		<h1>Cookie Consent Log</h1>
		<p><?php echo (int) $total; ?> records (times in UTC). <a class="button" href="<?php echo esc_url( $export ); ?>">Export CSV</a></p>
		<table class="widefat striped">
			<thead><tr><th>ID</th><th>Time (UTC)</th><th>Consent ID</th><th>Action</th><th>Analytics</th><th>Marketing</th><th>Version</th><th>IP (anonymised)</th><th>Page</th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="9">No records yet.</td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><?php echo (int) $r->id; ?></td>
					<td><?php echo esc_html( $r->created_at ); ?></td>
					<td><code><?php echo esc_html( $r->consent_id ); ?></code></td>
					<td><?php echo esc_html( $r->action ); ?></td>
					<td><?php echo $r->analytics ? 'Yes' : 'No'; ?></td>
					<td><?php echo $r->marketing ? 'Yes' : 'No'; ?></td>
					<td><?php echo (int) $r->banner_version; ?></td>
					<td><?php echo esc_html( $r->ip_anon ); ?></td>
					<td><?php echo esc_html( $r->page_path ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		echo wp_kses_post( paginate_links( array(
			'base'    => add_query_arg( 'paged', '%#%' ),
			'format'  => '',
			'current' => $page,
			'total'   => $pages,
		) ) );
		?>
	</div>
	<?php
}

add_action( 'admin_post_lcc_export', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'lcc_export' );
	global $wpdb;
	$rows = $wpdb->get_results( 'SELECT * FROM ' . lcc_table() . ' ORDER BY id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=cookie-consent-log-' . gmdate( 'Y-m-d' ) . '.csv' );
	$fh = fopen( 'php://output', 'w' );
	fputcsv( $fh, array( 'id', 'created_at_utc', 'consent_id', 'ip_anon', 'action', 'analytics', 'marketing', 'banner_version', 'page_path', 'user_agent' ) );
	foreach ( $rows as $r ) {
		$line = array( $r['id'], $r['created_at'], $r['consent_id'], $r['ip_anon'], $r['action'], $r['analytics'], $r['marketing'], $r['banner_version'], $r['page_path'], $r['user_agent'] );
		foreach ( $line as &$cell ) { // Neutralise spreadsheet formula injection.
			if ( is_string( $cell ) && preg_match( '/^[=+\-@\t\r]/', $cell ) ) {
				$cell = "'" . $cell;
			}
		}
		unset( $cell );
		fputcsv( $fh, $line );
	}
	fclose( $fh );
	exit;
} );
