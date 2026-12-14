<?php
/**
 * Plugin Name: LeminAi DPDP Cookie & Consent
 * Description: DPDP Act 2023 & Rules 2025 compliant cookie consent banner, Google Consent Mode v2, automatic Meta Pixel / GA4 script blocking, consent logging, and Data Rights / form consent capture for LeminAi.
 * Version: 1.0.0
 * Author: Meta Tech Ventures Limited (LeminAi)
 * Text Domain: leminai-dpdp-consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LEMINAI_DPDP_VERSION', '1.0.0' );
define( 'LEMINAI_DPDP_DIR', plugin_dir_path( __FILE__ ) );
define( 'LEMINAI_DPDP_URL', plugin_dir_url( __FILE__ ) );

require_once LEMINAI_DPDP_DIR . 'includes/class-leminai-db.php';
require_once LEMINAI_DPDP_DIR . 'includes/class-leminai-shortcodes.php';
require_once LEMINAI_DPDP_DIR . 'includes/class-leminai-admin.php';

class LeminAi_DPDP_Consent {

	const OPTION_KEY = 'leminai_dpdp_settings';

	public static function default_settings() {
		return array(
			'banner_version'     => '1.0',
			'policy_version'     => '2026-11-23',
			'reask_days'         => 365,
			'enable_consent_log' => 1,
			'enable_hindi_line'  => 1,
			'ga4_id'             => 'G-LEMINAI001',
			'meta_pixel_id'      => '123456789012345',
			'enable_test_tags'   => 1,
			'go_name'            => '[GRIEVANCE OFFICER NAME]',
			'go_designation'     => '[DESIGNATION]',
			'go_email'           => 'grievance@leminai.com',
			'go_phone'           => '+91 9682828181',
			'dpb_portal_url'     => '[DPB PORTAL URL]',
		);
	}

	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::default_settings() );
	}

	public static function activate() {
		LeminAi_DPDP_DB::create_tables();
		if ( false === get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::default_settings() );
		}
	}

	public static function init() {
		if ( get_option( 'leminai_dpdp_db_version' ) !== LEMINAI_DPDP_VERSION ) {
			LeminAi_DPDP_DB::create_tables();
			update_option( 'leminai_dpdp_db_version', LEMINAI_DPDP_VERSION );
		}

		LeminAi_DPDP_Shortcodes::init();
		LeminAi_DPDP_Admin::init();

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_head', array( __CLASS__, 'render_consent_mode_head' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'render_blocked_tracking_scripts' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'render_banner_and_modal' ), 10 );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'block_third_party_scripts' ), 10, 3 );
	}

	/**
	 * Output Google Consent Mode v2 defaults at top of <head> BEFORE any tags.
	 */
	public static function render_consent_mode_head() {
		$settings = self::get_settings();
		$consent  = self::read_server_consent_cookie( $settings );

		$analytics = ! empty( $consent['analytics'] ) ? 'granted' : 'denied';
		$marketing = ! empty( $consent['marketing'] ) ? 'granted' : 'denied';
		?>
<script data-leminai-consent-mode="v2">
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('consent', 'default', {
	'analytics_storage': 'denied',
	'ad_storage': 'denied',
	'ad_user_data': 'denied',
	'ad_personalization': 'denied',
	'functionality_storage': 'granted',
	'security_storage': 'granted',
	'wait_for_update': 500
});
<?php if ( 'granted' === $analytics || 'granted' === $marketing ) : ?>
gtag('consent', 'update', {
	'analytics_storage': '<?php echo esc_js( $analytics ); ?>',
	'ad_storage': '<?php echo esc_js( $marketing ); ?>',
	'ad_user_data': '<?php echo esc_js( $marketing ); ?>',
	'ad_personalization': '<?php echo esc_js( $marketing ); ?>'
});
<?php endif; ?>
</script>
		<?php
	}

	/**
	 * Read and validate existing leminai-consent cookie on the server.
	 */
	public static function read_server_consent_cookie( $settings = null ) {
		if ( null === $settings ) {
			$settings = self::get_settings();
		}
		if ( empty( $_COOKIE['leminai-consent'] ) ) {
			return null;
		}
		$raw  = wp_unslash( $_COOKIE['leminai-consent'] );
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			return null;
		}
		if ( (string) ( $data['v'] ?? '' ) !== (string) $settings['banner_version'] ) {
			return null;
		}
		$ts       = (int) ( $data['ts'] ?? 0 );
		$max_age  = (int) $settings['reask_days'] * DAY_IN_SECONDS;
		if ( $ts <= 0 || ( time() - $ts ) > $max_age ) {
			return null;
		}
		return $data;
	}

	/**
	 * Automatically hold any third-party GA / Meta Pixel scripts enqueued via wp_enqueue_script
	 * until the visitor has granted consent for that category.
	 */
	public static function block_third_party_scripts( $tag, $handle, $src ) {
		$lower = strtolower( (string) $src . ' ' . (string) $handle );
		$cat   = '';

		if ( false !== strpos( $lower, 'facebook.net' ) || false !== strpos( $lower, 'fbevents' ) || false !== strpos( $lower, 'fbq' ) ) {
			$cat = 'marketing';
		} elseif ( false !== strpos( $lower, 'google-analytics.com' ) || false !== strpos( $lower, 'googletagmanager.com/gtag' ) ) {
			$cat = 'analytics';
		}

		if ( '' === $cat ) {
			return $tag;
		}

		$consent = self::read_server_consent_cookie();
		if ( is_array( $consent ) && ! empty( $consent[ $cat ] ) ) {
			return $tag;
		}

		$tag = preg_replace( '/\btype=["\'][^"\']*["\']/i', '', $tag );
		$tag = preg_replace( '/\bsrc=(["\'])([^"\']+)\1/i', 'data-consent-src=$1$2$1', $tag );
		$tag = str_replace( '<script', '<script type="text/plain" data-consent-category="' . esc_attr( $cat ) . '"', $tag );
		return $tag;
	}

	/**
	 * Render GA4 and Meta Pixel tags in blocked state (type="text/plain") until consent is granted.
	 * When user clicks Accept (or enables category), JS activates them so DevTools -> Network
	 * clearly shows zero facebook/google-analytics requests before Accept and live requests after Accept.
	 */
	public static function render_blocked_tracking_scripts() {
		$settings = self::get_settings();
		if ( empty( $settings['enable_test_tags'] ) ) {
			return;
		}

		$ga4_id   = trim( (string) $settings['ga4_id'] );
		$pixel_id = trim( (string) $settings['meta_pixel_id'] );
		$consent  = self::read_server_consent_cookie( $settings );

		$allow_analytics = is_array( $consent ) && ! empty( $consent['analytics'] );
		$allow_marketing = is_array( $consent ) && ! empty( $consent['marketing'] );

		if ( '' !== $ga4_id ) :
			$type_attr = $allow_analytics ? 'text/javascript' : 'text/plain';
			$src_attr  = $allow_analytics ? 'src' : 'data-consent-src';
			?>
<script type="<?php echo esc_attr( $type_attr ); ?>" data-consent-category="analytics" async <?php echo $src_attr; ?>="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $ga4_id ); ?>"></script>
<script type="<?php echo esc_attr( $type_attr ); ?>" data-consent-category="analytics">
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '<?php echo esc_js( $ga4_id ); ?>', { 'anonymize_ip': true });
</script>
			<?php
		endif;

		if ( '' !== $pixel_id ) :
			$type_attr = $allow_marketing ? 'text/javascript' : 'text/plain';
			?>
<script type="<?php echo esc_attr( $type_attr ); ?>" data-consent-category="marketing">
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '<?php echo esc_js( $pixel_id ); ?>');
fbq('track', 'PageView');
</script>
			<?php
		endif;
	}

	public static function enqueue_assets() {
		$settings = self::get_settings();

		wp_enqueue_style(
			'leminai-dpdp-consent',
			LEMINAI_DPDP_URL . 'assets/css/consent.css',
			array(),
			(string) filemtime( LEMINAI_DPDP_DIR . 'assets/css/consent.css' )
		);

		wp_enqueue_script(
			'leminai-dpdp-consent',
			LEMINAI_DPDP_URL . 'assets/js/consent.js',
			array(),
			(string) filemtime( LEMINAI_DPDP_DIR . 'assets/js/consent.js' ),
			true
		);

		wp_localize_script(
			'leminai-dpdp-consent',
			'leminaiConsentConfig',
			array(
				'cookieName'    => 'leminai-consent',
				'bannerVersion' => (string) $settings['banner_version'],
				'reaskDays'     => (int) $settings['reask_days'],
				'logEnabled'    => ! empty( $settings['enable_consent_log'] ),
				'restUrl'       => esc_url_raw( rest_url( 'leminai-dpdp/v1/consent' ) ),
				'nonce'         => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	/**
	 * Cookie inventory grouped by consent category for modal category dropdowns.
	 */
	private static function get_cookie_inventory() {
		return array(
			'essential' => array(
				array(
					'name'     => 'wordpress_test_cookie, wp-settings-*',
					'provider' => 'leminai.com',
					'purpose'  => 'WordPress session',
					'expiry'   => 'Session / 1 year',
				),
				array(
					'name'     => 'woocommerce_cart_hash, wp_woocommerce_session_*',
					'provider' => 'leminai.com',
					'purpose'  => 'Shopping cart',
					'expiry'   => 'Session / 2 days',
				),
				array(
					'name'     => 'leminai-consent',
					'provider' => 'leminai.com',
					'purpose'  => 'Stores your cookie choice',
					'expiry'   => '12 months',
				),
				array(
					'name'     => 'Calendly cookies',
					'provider' => 'Calendly',
					'purpose'  => 'Demo booking (only on /meeting/)',
					'expiry'   => 'Session',
				),
			),
			'analytics' => array(
				array(
					'name'     => '_ga, ga*',
					'provider' => 'Google',
					'purpose'  => 'Visitor statistics',
					'expiry'   => '13 months',
				),
			),
			'marketing' => array(
				array(
					'name'     => '_fbp, fr',
					'provider' => 'Meta',
					'purpose'  => 'Ad delivery and measurement',
					'expiry'   => '3 months',
				),
			),
		);
	}

	/**
	 * Render a compact cookie table inside a category dropdown.
	 */
	private static function render_cookie_table( $rows ) {
		?>
		<div class="leminai-cm-table-wrap">
			<table class="leminai-cm-table">
				<thead>
					<tr>
						<th>Cookie</th>
						<th>Provider</th>
						<th>Purpose</th>
						<th>Expiry</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><code><?php echo esc_html( $row['name'] ); ?></code></td>
						<td><?php echo esc_html( $row['provider'] ); ?></td>
						<td><?php echo esc_html( $row['purpose'] ); ?></td>
						<td><?php echo esc_html( $row['expiry'] ); ?></td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function render_banner_and_modal() {
		$settings    = self::get_settings();
		$cookie_url  = 'https://leminai.com/en-cookies-policy/';
		$privacy_url = 'https://leminai.com/en-privacy-policy/';
		$show_hindi  = ! empty( $settings['enable_hindi_line'] );
		$inventory   = self::get_cookie_inventory();
		?>
<div id="leminai-consent-banner" class="leminai-cb-bar" role="dialog" aria-modal="false" aria-labelledby="leminai-cb-title" hidden>
	<div class="leminai-cb-inner">
		<div class="leminai-cb-copy">
			<div id="leminai-cb-title" class="leminai-cb-title" role="heading" aria-level="2">We value your privacy</div>
			<div class="leminai-cb-text">
				We use essential cookies and, with your permission, analytics &amp; ad cookies.
				<a href="<?php echo esc_url( $cookie_url ); ?>" target="_blank" rel="noopener noreferrer">Cookie Policy</a> &middot;
				<a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer">Privacy Notice</a> &middot;
				<button type="button" class="leminai-cb-readmore" data-leminai-action="toggle-read-more" aria-expanded="false" aria-controls="leminai-cb-more">Read more</button>
			</div>
			<div id="leminai-cb-more" class="leminai-cb-more" hidden>
				<div class="leminai-cb-more-text">
					LeminAi (Meta Tech Ventures Limited) uses essential cookies to run this site. With your permission, we'd also like to use analytics and advertising cookies (Google Analytics, Meta Pixel) to understand visits and show you relevant ads. You can change this any time via "Cookie Settings" in the footer.
				</div>
				<?php if ( $show_hindi ) : ?>
				<div class="leminai-cb-hindi" lang="hi">हम कुकीज़ का उपयोग केवल आपकी अनुमति से करते हैं। सेटिंग कभी भी बदलें।</div>
				<?php endif; ?>
			</div>
		</div>
		<div class="leminai-cb-actions">
			<button type="button" class="leminai-cb-btn leminai-cb-btn-secondary leminai-cb-btn-equal" data-leminai-action="open-customise">Customise</button>
			<button type="button" class="leminai-cb-btn leminai-cb-btn-equal" data-leminai-action="reject-all">Reject All</button>
			<button type="button" class="leminai-cb-btn leminai-cb-btn-equal" data-leminai-action="accept-all">Accept All</button>
		</div>
	</div>
</div>

<div id="leminai-consent-modal" class="leminai-cm-backdrop" role="dialog" aria-modal="true" aria-labelledby="leminai-cm-title" data-lenis-prevent data-lenis-prevent-wheel data-lenis-prevent-touch hidden>
	<div class="leminai-cm-dialog">
		<div class="leminai-cm-header">
			<div>
				<h2 id="leminai-cm-title" class="leminai-cm-title">Customise cookie settings</h2>
				<p class="leminai-cm-subtitle">Choose which optional cookies LeminAi (Meta Tech Ventures Limited) may use. Non-essential cookies stay off until you opt in.</p>
			</div>
			<button type="button" class="leminai-cm-close" aria-label="Close cookie settings" data-leminai-action="close-customise">&times;</button>
		</div>

		<div class="leminai-cm-body" data-lenis-prevent data-lenis-prevent-wheel data-lenis-prevent-touch>
			<div class="leminai-cm-category leminai-cm-category-locked">
				<div class="leminai-cm-cat-head">
					<div>
						<strong>Essential</strong>
						<span class="leminai-cm-badge">Always on</span>
					</div>
					<label class="leminai-switch leminai-switch-locked" aria-label="Essential cookies always on">
						<input type="checkbox" checked disabled />
						<span class="leminai-slider"></span>
					</label>
				</div>
				<p class="leminai-cm-cat-desc">Needed for the site to work: security, load balancing, shopping cart, remembering your cookie choice.</p>
				<details class="leminai-cm-details">
					<summary>Show cookies (<?php echo count( $inventory['essential'] ); ?>)</summary>
					<div class="leminai-cm-details-body">
						<?php self::render_cookie_table( $inventory['essential'] ); ?>
					</div>
				</details>
			</div>

			<div class="leminai-cm-category">
				<div class="leminai-cm-cat-head">
					<div>
						<strong>Analytics</strong>
						<span class="leminai-cm-status" id="leminai-status-analytics">On</span>
					</div>
					<label class="leminai-switch" for="leminai-toggle-analytics">
						<input type="checkbox" id="leminai-toggle-analytics" checked />
						<span class="leminai-slider"></span>
					</label>
				</div>
				<p class="leminai-cm-cat-desc">Helps us count visits and see which pages are useful (Google Analytics).</p>
				<details class="leminai-cm-details">
					<summary>Show cookies (<?php echo count( $inventory['analytics'] ); ?>)</summary>
					<div class="leminai-cm-details-body">
						<?php self::render_cookie_table( $inventory['analytics'] ); ?>
					</div>
				</details>
			</div>

			<div class="leminai-cm-category">
				<div class="leminai-cm-cat-head">
					<div>
						<strong>Marketing</strong>
						<span class="leminai-cm-status" id="leminai-status-marketing">On</span>
					</div>
					<label class="leminai-switch" for="leminai-toggle-marketing">
						<input type="checkbox" id="leminai-toggle-marketing" checked />
						<span class="leminai-slider"></span>
					</label>
				</div>
				<p class="leminai-cm-cat-desc">Lets Meta and Google show you LeminAi ads and measure them (Meta Pixel, Google Ads).</p>
				<details class="leminai-cm-details">
					<summary>Show cookies (<?php echo count( $inventory['marketing'] ); ?>)</summary>
					<div class="leminai-cm-details-body">
						<?php self::render_cookie_table( $inventory['marketing'] ); ?>
					</div>
				</details>
			</div>
		</div>

		<div class="leminai-cm-footer">
			<button type="button" class="leminai-cb-btn leminai-cb-btn-secondary leminai-cb-btn-equal" data-leminai-action="save-choices">Save my choices</button>
			<button type="button" class="leminai-cb-btn leminai-cb-btn-equal" data-leminai-action="accept-all">Accept all</button>
		</div>
	</div>
</div>
		<?php
	}

	public static function register_rest_routes() {
		register_rest_route(
			'leminai-dpdp/v1',
			'/consent',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_consent_log_rest' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function handle_consent_log_rest( WP_REST_Request $request ) {
		$settings = self::get_settings();
		if ( empty( $settings['enable_consent_log'] ) ) {
			return rest_ensure_response( array( 'logged' => false ) );
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		LeminAi_DPDP_DB::insert_consent_log(
			array(
				'consent_id'     => $params['consent_id'] ?? wp_generate_uuid4(),
				'action_taken'   => $params['action'] ?? 'custom',
				'analytics'      => ! empty( $params['analytics'] ),
				'marketing'      => ! empty( $params['marketing'] ),
				'banner_version' => $params['banner_version'] ?? $settings['banner_version'],
				'page_url'       => $params['page_url'] ?? '',
			)
		);

		return rest_ensure_response( array( 'logged' => true ) );
	}
}

register_activation_hook( __FILE__, array( 'LeminAi_DPDP_Consent', 'activate' ) );
add_action( 'plugins_loaded', array( 'LeminAi_DPDP_Consent', 'init' ) );
