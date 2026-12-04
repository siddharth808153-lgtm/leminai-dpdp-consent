<?php
/**
 * Plugin Name:       LeminAi Cookie Consent
 * Description:       Opt-in cookie banner for LeminAi: bottom bar, Customise panel, Google Consent Mode v2, blocks Google Analytics / Meta Pixel / Google Ads until consent, and keeps a consent log.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Meta Tech Ventures Limited
 * License:           GPL-2.0-or-later
 * Text Domain:       leminai-cookie-consent
 */

defined( 'ABSPATH' ) || exit;

define( 'LCC_VERSION', '1.0.0' );
define( 'LCC_FILE', __FILE__ );
define( 'LCC_DIR', plugin_dir_path( __FILE__ ) );
define( 'LCC_URL', plugin_dir_url( __FILE__ ) );
define( 'LCC_COOKIE', 'lcc_consent' );

require_once LCC_DIR . 'includes/admin.php';

/* -------------------------------------------------------------------------
 * Options
 * ---------------------------------------------------------------------- */

function lcc_defaults() {
	return array(
		'company'            => 'LeminAi (Meta Tech Ventures Limited)',
		'ga4_id'             => '',
		'ads_id'             => '',
		'pixel_id'           => '',
		'cookie_policy_url'  => '/cookie-policy/',
		'privacy_url'        => '/privacy-policy/',
		'show_hindi'         => 1,
		'log_enabled'        => 1,
		'log_retention_years'=> 3,
		'behind_cloudflare'  => 0,
		'banner_version'     => 1,
	);
}

function lcc_options() {
	$saved = get_option( 'lcc_options', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), lcc_defaults() );
}

function lcc_opt( $key ) {
	$o = lcc_options();
	return isset( $o[ $key ] ) ? $o[ $key ] : null;
}

/** All visitor-facing text. Filter `lcc_strings` to change any of it. */
function lcc_strings() {
	$d = 'leminai-cookie-consent';
	$s = array(
		'title'         => __( 'We value your privacy', $d ),
		/* translators: %s: company name */
		'body'          => sprintf(
			__( '%s uses essential cookies to run this site. With your permission, we\'d also like to use analytics and advertising cookies (Google Analytics, Meta Pixel) to understand visits and show you relevant ads. You can change this any time via "Cookie Settings" in the footer.', $d ),
			lcc_opt( 'company' )
		),
		'hindi'         => 'हम कुकीज़ का उपयोग केवल आपकी अनुमति से करते हैं। सेटिंग कभी भी बदलें।',
		'cookie_policy' => __( 'Cookie Policy', $d ),
		'privacy'       => __( 'Privacy Notice', $d ),
		'reject'        => __( 'Reject all', $d ),
		'customise'     => __( 'Customise', $d ),
		'accept'        => __( 'Accept all', $d ),
		'panel_title'   => __( 'Cookie settings', $d ),
		'panel_intro'   => __( 'Choose which cookies we may use. You can change this at any time.', $d ),
		'save'          => __( 'Save my choices', $d ),
		'close'         => __( 'Close', $d ),
		'cat_essential' => __( 'Essential', $d ),
		'cat_analytics' => __( 'Analytics', $d ),
		'cat_marketing' => __( 'Marketing', $d ),
		'desc_essential'=> __( 'Needed for the site to work: security, load balancing, shopping cart, remembering your cookie choice.', $d ),
		'desc_analytics'=> __( 'Helps us count visits and see which pages are useful (Google Analytics).', $d ),
		'desc_marketing'=> __( 'Lets Meta and Google show you LeminAi ads and measure them (Meta Pixel, Google Ads).', $d ),
		'always_on'     => __( 'Always on', $d ),
		'settings_link' => __( 'Cookie Settings', $d ),
	);
	return apply_filters( 'lcc_strings', $s );
}

/** Cookie list shown by [leminai_cookie_table]. Replace with your scan output via `lcc_cookie_table`. */
function lcc_cookie_table() {
	$rows = array(
		array( 'wordpress_test_cookie, wp-settings-*', 'leminai.com', 'Essential', 'WordPress session', 'Session / 1 year' ),
		array( 'woocommerce_cart_hash, wp_woocommerce_session_*', 'leminai.com', 'Essential', 'Shopping cart', 'Session / 2 days' ),
		array( LCC_COOKIE, 'leminai.com', 'Essential', 'Stores your cookie choice', '12 months' ),
		array( '_ga, _ga_*', 'Google', 'Analytics', 'Visitor statistics', '13 months' ),
		array( '_fbp, fr', 'Meta', 'Marketing', 'Ad delivery and measurement', '3 months' ),
		array( 'Calendly cookies', 'Calendly', 'Essential (only on /meeting/)', 'Demo booking', 'Session' ),
	);
	return apply_filters( 'lcc_cookie_table', $rows );
}

/* -------------------------------------------------------------------------
 * Install / uninstall
 * ---------------------------------------------------------------------- */

function lcc_table() {
	global $wpdb;
	return $wpdb->prefix . 'lcc_consent_log';
}

function lcc_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = lcc_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  consent_id char(36) NOT NULL,
  created_at datetime NOT NULL,
  ip_anon varchar(45) NOT NULL DEFAULT '',
  action varchar(20) NOT NULL,
  analytics tinyint(1) NOT NULL DEFAULT 0,
  marketing tinyint(1) NOT NULL DEFAULT 0,
  banner_version int(10) unsigned NOT NULL DEFAULT 1,
  page_path varchar(255) NOT NULL DEFAULT '',
  user_agent varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY created_at (created_at),
  KEY consent_id (consent_id)
) {$charset};" );

	if ( false === get_option( 'lcc_options', false ) ) {
		add_option( 'lcc_options', lcc_defaults() );
	}
	if ( ! wp_next_scheduled( 'lcc_purge_log' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lcc_purge_log' );
	}
	update_option( 'lcc_db_version', LCC_VERSION );
}
register_activation_hook( __FILE__, 'lcc_install' );

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'lcc_purge_log' );
} );

/** Keep the schedule alive after updates / migrations. */
add_action( 'plugins_loaded', function () {
	if ( get_option( 'lcc_db_version' ) !== LCC_VERSION ) {
		lcc_install();
	}
} );

/** Daily auto-purge of old consent-log rows (spec: 3 years). */
add_action( 'lcc_purge_log', function () {
	global $wpdb;
	$years = max( 1, min( 10, (int) lcc_opt( 'log_retention_years' ) ) );
	$limit = gmdate( 'Y-m-d H:i:s', strtotime( "-{$years} years" ) );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . lcc_table() . ' WHERE created_at < %s', $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL
} );

/* -------------------------------------------------------------------------
 * Front end
 * ---------------------------------------------------------------------- */

function lcc_should_run() {
	if ( is_admin() || is_feed() || wp_doing_ajax() || is_customize_preview() ) {
		return false;
	}
	if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['et_fb'] ) || isset( $_GET['fl_builder'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	return (bool) apply_filters( 'lcc_should_run', true );
}

/** Google Consent Mode v2: everything denied until the visitor decides. */
add_action( 'wp_head', function () {
	if ( ! lcc_should_run() ) {
		return;
	}
	?>
<script id="lcc-consent-default">
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}
gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',functionality_storage:'granted',security_storage:'granted',wait_for_update:500});
</script>
	<?php
}, 0 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! lcc_should_run() ) {
		return;
	}
	wp_enqueue_style( 'lcc', LCC_URL . 'assets/banner.css', array(), LCC_VERSION );

	$args = version_compare( get_bloginfo( 'version' ), '6.3', '>=' )
		? array( 'in_footer' => false, 'strategy' => 'defer' )
		: true;
	wp_enqueue_script( 'lcc', LCC_URL . 'assets/banner.js', array(), LCC_VERSION, $args );

	$o   = lcc_options();
	$cfg = array(
		'cookie'  => LCC_COOKIE,
		'version' => (int) $o['banner_version'],
		'days'    => 365,
		'ga4'     => $o['ga4_id'],
		'ads'     => $o['ads_id'],
		'pixel'   => $o['pixel_id'],
		'log'     => $o['log_enabled'] ? esc_url_raw( rest_url( 'lcc/v1/log' ) ) : '',
	);
	wp_add_inline_script(
		'lcc',
		'window.LCC_CONFIG=' . wp_json_encode( $cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
		'before'
	);
} );

function lcc_url( $path ) {
	return esc_url( ( 0 === strpos( $path, 'http' ) ) ? $path : home_url( $path ) );
}

add_action( 'wp_footer', function () {
	if ( ! lcc_should_run() ) {
		return;
	}
	$s    = lcc_strings();
	$o    = lcc_options();
	$cats = array(
		'analytics' => array( $s['cat_analytics'], $s['desc_analytics'] ),
		'marketing' => array( $s['cat_marketing'], $s['desc_marketing'] ),
	);
	?>
<div id="lcc-banner" class="lcc-banner" role="region" aria-labelledby="lcc-title" hidden>
	<div class="lcc-inner">
		<div class="lcc-text">
			<p class="lcc-title" id="lcc-title"><?php echo esc_html( $s['title'] ); ?></p>
			<p class="lcc-body"><?php echo esc_html( $s['body'] ); ?>
				<span class="lcc-links"><a href="<?php echo lcc_url( $o['cookie_policy_url'] ); ?>"><?php echo esc_html( $s['cookie_policy'] ); ?></a> &middot; <a href="<?php echo lcc_url( $o['privacy_url'] ); ?>"><?php echo esc_html( $s['privacy'] ); ?></a></span>
			</p>
			<?php if ( $o['show_hindi'] ) : ?>
				<p class="lcc-hi" lang="hi"><?php echo esc_html( $s['hindi'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="lcc-actions">
			<button type="button" class="lcc-btn lcc-btn-solid" data-lcc="reject"><?php echo esc_html( $s['reject'] ); ?></button>
			<button type="button" class="lcc-btn lcc-btn-outline" data-lcc="customise"><?php echo esc_html( $s['customise'] ); ?></button>
			<button type="button" class="lcc-btn lcc-btn-solid" data-lcc="accept"><?php echo esc_html( $s['accept'] ); ?></button>
		</div>
	</div>
</div>

<div id="lcc-modal" class="lcc-modal" hidden>
	<div class="lcc-backdrop" data-lcc="close"></div>
	<div class="lcc-dialog" role="dialog" aria-modal="true" aria-labelledby="lcc-m-title" tabindex="-1">
		<div class="lcc-dhead">
			<h2 id="lcc-m-title"><?php echo esc_html( $s['panel_title'] ); ?></h2>
			<button type="button" class="lcc-x" data-lcc="close" aria-label="<?php echo esc_attr( $s['close'] ); ?>">&times;</button>
		</div>
		<p class="lcc-intro"><?php echo esc_html( $s['panel_intro'] ); ?></p>
		<div class="lcc-cats">
			<div class="lcc-cat">
				<div class="lcc-cat-text">
					<label for="lcc-c-essential"><?php echo esc_html( $s['cat_essential'] ); ?></label>
					<p id="lcc-d-essential"><?php echo esc_html( $s['desc_essential'] ); ?></p>
				</div>
				<div class="lcc-sw-wrap">
					<span class="lcc-always"><?php echo esc_html( $s['always_on'] ); ?></span>
					<span class="lcc-sw"><input type="checkbox" role="switch" id="lcc-c-essential" checked disabled aria-describedby="lcc-d-essential"><span class="lcc-knob"></span></span>
				</div>
			</div>
			<?php foreach ( $cats as $key => $c ) : ?>
			<div class="lcc-cat">
				<div class="lcc-cat-text">
					<label for="lcc-c-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $c[0] ); ?></label>
					<p id="lcc-d-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $c[1] ); ?></p>
				</div>
				<div class="lcc-sw-wrap">
					<span class="lcc-sw"><input type="checkbox" role="switch" id="lcc-c-<?php echo esc_attr( $key ); ?>" data-cat="<?php echo esc_attr( $key ); ?>" aria-describedby="lcc-d-<?php echo esc_attr( $key ); ?>"><span class="lcc-knob"></span></span>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
		<div class="lcc-dfoot">
			<button type="button" class="lcc-btn lcc-btn-outline" data-lcc="save"><?php echo esc_html( $s['save'] ); ?></button>
			<button type="button" class="lcc-btn lcc-btn-solid" data-lcc="accept"><?php echo esc_html( $s['accept'] ); ?></button>
		</div>
	</div>
</div>
	<?php
}, 50 );

/* -------------------------------------------------------------------------
 * Shortcodes
 * ---------------------------------------------------------------------- */

/** [leminai_cookie_settings text="Cookie Settings" style="link|button" class=""] */
add_shortcode( 'leminai_cookie_settings', function ( $atts ) {
	$a    = shortcode_atts(
		array(
			'text'  => lcc_strings()['settings_link'],
			'style' => 'link',
			'class' => '',
		),
		$atts,
		'leminai_cookie_settings'
	);
	$cls  = 'lcc-open-settings lcc-open-' . ( 'button' === $a['style'] ? 'button' : 'link' );
	$cls .= $a['class'] ? ' ' . $a['class'] : '';
	return '<button type="button" class="' . esc_attr( $cls ) . '">' . esc_html( $a['text'] ) . '</button>';
} );

/** [leminai_cookie_table] for the /cookie-policy/ page. */
add_shortcode( 'leminai_cookie_table', function () {
	$head = array( 'Cookie', 'Provider', 'Category', 'Purpose', 'Expiry' );
	$out  = '<div class="lcc-table-wrap"><table class="lcc-table"><thead><tr>';
	foreach ( $head as $h ) {
		$out .= '<th scope="col">' . esc_html( $h ) . '</th>';
	}
	$out .= '</tr></thead><tbody>';
	foreach ( lcc_cookie_table() as $row ) {
		$out .= '<tr>';
		foreach ( $row as $i => $cell ) {
			$out .= '<td data-label="' . esc_attr( $head[ $i ] ?? '' ) . '">' . esc_html( $cell ) . '</td>';
		}
		$out .= '</tr>';
	}
	return $out . '</tbody></table></div>';
} );

/* -------------------------------------------------------------------------
 * Consent log (REST)
 * ---------------------------------------------------------------------- */

function lcc_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
	if ( lcc_opt( 'behind_cloudflare' ) && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
		$ip = wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] );
	}
	$ip = apply_filters( 'lcc_client_ip', $ip );
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'lcc/v1', '/log', array(
		'methods'             => 'POST',
		'callback'            => 'lcc_rest_log',
		'permission_callback' => '__return_true',
		'args'                => array(
			'id'        => array( 'required' => true, 'validate_callback' => function ( $v ) { return is_string( $v ) && preg_match( '/^[a-f0-9-]{36}$/', $v ); } ),
			'action'    => array( 'required' => true, 'validate_callback' => function ( $v ) { return in_array( $v, array( 'accept_all', 'reject_all', 'custom' ), true ); } ),
			'analytics' => array( 'required' => true ),
			'marketing' => array( 'required' => true ),
			'version'   => array( 'required' => true ),
			'path'      => array( 'required' => false ),
		),
	) );
} );

function lcc_rest_log( WP_REST_Request $req ) {
	global $wpdb;
	if ( ! lcc_opt( 'log_enabled' ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
	$ip  = lcc_client_ip();
	$key = 'lcc_rl_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 20 ) {
		return new WP_Error( 'lcc_rate_limited', 'Too many requests.', array( 'status' => 429 ) );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$wpdb->insert(
		lcc_table(),
		array(
			'consent_id'     => $req->get_param( 'id' ),
			'created_at'     => current_time( 'mysql', true ),
			'ip_anon'        => $ip ? wp_privacy_anonymize_ip( $ip ) : '',
			'action'         => $req->get_param( 'action' ),
			'analytics'      => $req->get_param( 'analytics' ) ? 1 : 0,
			'marketing'      => $req->get_param( 'marketing' ) ? 1 : 0,
			'banner_version' => absint( $req->get_param( 'version' ) ),
			'page_path'      => substr( sanitize_text_field( (string) $req->get_param( 'path' ) ), 0, 255 ),
			'user_agent'     => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '',
		),
		array( '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s' )
	);
	return new WP_REST_Response( array( 'ok' => true ), 201 );
}
