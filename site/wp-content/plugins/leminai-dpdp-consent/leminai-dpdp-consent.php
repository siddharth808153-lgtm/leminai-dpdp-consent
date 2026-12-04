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
	 * Cookie inventory grouped by consent category for popup dropdowns and policy view.
	 */
	private static function get_cookie_inventory() {
		return array(
			'essential' => array(
				array(
					'name'     => 'wordpress_test_cookie, wp-settings-*',
					'provider' => 'leminai.com',
					'category' => 'Essential',
					'purpose'  => 'WordPress session',
					'expiry'   => 'Session / 1 year',
				),
				array(
					'name'     => 'woocommerce_cart_hash, wp_woocommerce_session_*',
					'provider' => 'leminai.com',
					'category' => 'Essential',
					'purpose'  => 'Shopping cart',
					'expiry'   => 'Session / 2 days',
				),
				array(
					'name'     => 'leminai-consent',
					'provider' => 'leminai.com',
					'category' => 'Essential',
					'purpose'  => 'Stores your cookie choice',
					'expiry'   => '12 months',
				),
				array(
					'name'     => 'Calendly cookies',
					'provider' => 'Calendly',
					'category' => 'Essential (only on /meeting/)',
					'purpose'  => 'Demo booking',
					'expiry'   => 'Session',
				),
			),
			'analytics' => array(
				array(
					'name'     => '_ga, ga*',
					'provider' => 'Google',
					'category' => 'Analytics',
					'purpose'  => 'Visitor statistics',
					'expiry'   => '13 months',
				),
			),
			'marketing' => array(
				array(
					'name'     => '_fbp, fr',
					'provider' => 'Meta',
					'category' => 'Marketing',
					'purpose'  => 'Ad delivery and measurement',
					'expiry'   => '3 months',
				),
			),
		);
	}

	/**
	 * Render a compact cookie table inside a popup dropdown.
	 */
	private static function render_cookie_table( $rows, $show_category = false ) {
		?>
		<div class="leminai-cm-table-wrap">
			<table class="leminai-cm-table">
				<thead>
					<tr>
						<th>Cookie</th>
						<th>Provider</th>
						<?php if ( $show_category ) : ?><th>Category</th><?php endif; ?>
						<th>Purpose</th>
						<th>Expiry</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><code><?php echo esc_html( $row['name'] ); ?></code></td>
						<td><?php echo esc_html( $row['provider'] ); ?></td>
						<?php if ( $show_category ) : ?><td><?php echo esc_html( $row['category'] ); ?></td><?php endif; ?>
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
		$settings       = self::get_settings();
		$cookie_url     = home_url( '/cookie-policy/' );
		$privacy_url    = home_url( '/privacy-policy/' );
		$show_hindi     = ! empty( $settings['enable_hindi_line'] );
		$inventory      = self::get_cookie_inventory();
		$all_cookies    = array_merge( $inventory['essential'], $inventory['analytics'], $inventory['marketing'] );
		$retention_rows = array(
			array( 'Enquiry / contact form entries (not converted)', 'WordPress forms, CRM', '12 months', 'Last contact', 'Delete', 'Policy' ),
			array( 'Demo bookings (not converted)', 'Calendly, CRM', '12 months', 'Meeting date', 'Delete', 'Policy' ),
			array( 'Marketing consent + opt-in record', 'CRM, consent log', 'Until withdrawn; re-confirm after 24 months of no engagement', 'Consent date', 'Delete contact; keep consent proof 3 years', 'Proof of consent, DPDP s.6(10)' ),
			array( 'Opt-out / STOP list', 'Suppression list', 'As long as we message anyone', 'Opt-out date', 'Keep number only (hashed) to block future sends', 'Needed to honour opt-out' ),
			array( 'Cookie consent log', 'Consent plugin', '3 years', 'Choice date', 'Auto-purge', 'Proof of consent' ),
			array( 'Analytics data', 'Google Analytics 4', '14 months', 'Event date', 'Auto-expire', 'Policy' ),
			array( 'Shop orders and GST invoices', 'WooCommerce, accounting', '8 years', 'End of financial year', 'Anonymise customer fields', 'Companies Act, GST' ),
			array( 'Partner applications (rejected)', 'Forms, email', '6 months', 'Decision date', 'Delete', 'Policy' ),
			array( 'Partner records (active)', 'CRM, accounting', 'Agreement term + 8 years', 'Termination', 'Delete non-financial data at term + 1 year', 'Tax, contract' ),
			array( 'Platform account and business KYC', 'app., rbm., webpush. databases', 'Account life + 1 year', 'Account closure', 'Delete; invoices kept 8 years', 'Contract, Meta/Google KYC' ),
			array( 'Inactive platform accounts', 'Same', '3 years of no login', 'Last login', '48-hour warning email, then delete', 'Policy (mirrors Rule 8 Third Schedule)' ),
			array( 'Client end-user message content (processor)', 'Messaging platforms', '90 days, or as client contract says', 'Send date', 'Delete', 'Client instruction' ),
			array( 'Delivery reports, traffic data, system and access logs', 'Platforms, servers', '1 year', 'Processing date', 'Delete (unless an incident is open)', 'DPDP Rule 8(3)' ),
			array( 'Data-rights and grievance log', 'Restricted sheet', '3 years', 'Closure', 'Delete', 'Proof of compliance' ),
			array( 'Backups', 'Cloud backups', '35 days rolling', 'Backup date', 'Overwrite', 'Policy' ),
			array( 'Email inboxes (admin@, sales@)', 'Google Workspace / Zoho', '3 years', 'Message date', 'Auto-delete via retention rule', 'Policy' ),
		);
		$timeline_rows = array(
			array( '1. Receive', 'Log request with ID LMN-DPR-###', 'Grievance Officer', 'Same day' ),
			array( '2. Acknowledge', 'Auto-reply with ID & OTP verification', 'System / GO', '48 hours' ),
			array( '3. Verify', 'Match OTP or registered email/phone', 'GO', '7 days' ),
			array( '4. Triage', 'Forward processor requests to client if applicable', 'GO', '3 working days' ),
			array( '5. Locate', 'Search forms, CRM, Calendly, WooCommerce, platforms', 'Tech lead', '10 days' ),
			array( '6. Act', 'Access, correct, erase, withdraw, or nominate', 'Tech lead + GO', '20 days' ),
			array( '7. Respond', 'Written reply with action & Board escalation route', 'GO', '30 days (max 90)' ),
			array( '8. Close & record', 'Mark closed; retain log entry 3 years', 'GO', 'On reply' ),
		);
		?>
<div id="leminai-consent-banner" class="leminai-cb-bar" role="dialog" aria-modal="false" aria-labelledby="leminai-cb-title" hidden>
	<div class="leminai-cb-inner">
		<div class="leminai-cb-copy">
			<h2 id="leminai-cb-title" class="leminai-cb-title">We value your privacy</h2>
			<p class="leminai-cb-text">
				LeminAi (Meta Tech Ventures Limited) uses essential cookies to run this site. With your permission, we'd also like to use analytics and advertising cookies (Google Analytics, Meta Pixel) to understand visits and show you relevant ads. You can change this any time via "Cookie Settings" in the footer.
				<a href="<?php echo esc_url( $cookie_url ); ?>" data-leminai-open-dropdown="leminai-dd-cookie-policy">Cookie Policy</a> &middot;
				<a href="<?php echo esc_url( $privacy_url ); ?>" data-leminai-open-dropdown="leminai-dd-privacy-notice">Privacy Notice</a>
			</p>
			<?php if ( $show_hindi ) : ?>
			<p class="leminai-cb-hindi" lang="hi">हम कुकीज़ का उपयोग केवल आपकी अनुमति से करते हैं। सेटिंग कभी भी बदलें।</p>
			<?php endif; ?>
		</div>
		<div class="leminai-cb-actions">
			<button type="button" class="leminai-cb-btn leminai-cb-btn-secondary leminai-cb-btn-equal" data-leminai-action="open-customise">Customise</button>
			<button type="button" class="leminai-cb-btn leminai-cb-btn-equal" data-leminai-action="reject-all">Reject All</button>
			<button type="button" class="leminai-cb-btn leminai-cb-btn-equal" data-leminai-action="accept-all">Accept All</button>
		</div>
	</div>
</div>

<div id="leminai-consent-modal" class="leminai-cm-backdrop" role="dialog" aria-modal="true" aria-labelledby="leminai-cm-title" hidden>
	<div class="leminai-cm-dialog">
		<div class="leminai-cm-header">
			<div>
				<h2 id="leminai-cm-title" class="leminai-cm-title">Customise cookie settings</h2>
				<p class="leminai-cm-subtitle">Choose which optional cookies LeminAi (Meta Tech Ventures Limited) may use. Non-essential cookies stay off until you opt in.</p>
			</div>
			<button type="button" class="leminai-cm-close" aria-label="Close cookie settings" data-leminai-action="close-customise">&times;</button>
		</div>

		<div class="leminai-cm-body">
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
						<span class="leminai-cm-status" id="leminai-status-analytics">Off by default</span>
					</div>
					<label class="leminai-switch" for="leminai-toggle-analytics">
						<input type="checkbox" id="leminai-toggle-analytics" />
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
						<span class="leminai-cm-status" id="leminai-status-marketing">Off by default</span>
					</div>
					<label class="leminai-switch" for="leminai-toggle-marketing">
						<input type="checkbox" id="leminai-toggle-marketing" />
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

			<div class="leminai-cm-extra-section">
				<p class="leminai-cm-section-label">Policies, Retention &amp; Data Rights</p>

				<details class="leminai-cm-dropdown" id="leminai-dd-cookie-policy">
					<summary>Cookie Policy &amp; Consent Rules</summary>
					<div class="leminai-cm-dropdown-body">
						<p>Non-essential scripts (Google Analytics and Meta Pixel) stay blocked until you opt in. Google Consent Mode v2 starts with <code>analytics_storage</code>, <code>ad_storage</code>, <code>ad_user_data</code>, and <code>ad_personalization</code> set to <code>denied</code>. We re-ask every <strong><?php echo (int) $settings['reask_days']; ?> days</strong> (12 months) or whenever this cookie list changes, and keep consent logs for 3 years.</p>
						<?php self::render_cookie_table( $all_cookies, true ); ?>
					</div>
				</details>

				<details class="leminai-cm-dropdown" id="leminai-dd-privacy-notice">
					<summary>Privacy Notice &amp; Data Retention Schedule</summary>
					<div class="leminai-cm-dropdown-body">
						<p><strong>Meta Tech Ventures Limited (LeminAi)</strong> processes personal data in accordance with the <strong>Digital Personal Data Protection Act, 2023 (DPDP Act)</strong> and <strong>DPDP Rules, 2025</strong> (Policy version <code><?php echo esc_html( $settings['policy_version'] ); ?></code>).</p>
						<div class="leminai-cm-table-wrap">
							<table class="leminai-cm-table">
								<thead>
									<tr>
										<th>Data set</th>
										<th>System</th>
										<th>Keep for</th>
										<th>Starts from</th>
										<th>Then</th>
										<th>Basis</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $retention_rows as $r ) : ?>
									<tr>
										<td><?php echo esc_html( $r[0] ); ?></td>
										<td><?php echo esc_html( $r[1] ); ?></td>
										<td><?php echo esc_html( $r[2] ); ?></td>
										<td><?php echo esc_html( $r[3] ); ?></td>
										<td><?php echo esc_html( $r[4] ); ?></td>
										<td><?php echo esc_html( $r[5] ); ?></td>
									</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				</details>

				<details class="leminai-cm-dropdown" id="leminai-dd-grievance">
					<summary>Your Data Rights &amp; Grievance Officer</summary>
					<div class="leminai-cm-dropdown-body">
						<div class="leminai-cm-go-box">
							<strong>Grievance Officer — Data Protection:</strong>
							<?php echo esc_html( $settings['go_name'] ); ?>, <?php echo esc_html( $settings['go_designation'] ); ?><br>
							Meta Tech Ventures Limited (LeminAi), D63/6B-61, Shivaji Nagar Colony, Mahmoorganj, Varanasi, Uttar Pradesh 221010<br>
							Email: <a href="mailto:<?php echo esc_attr( $settings['go_email'] ); ?>"><?php echo esc_html( $settings['go_email'] ); ?></a> &middot;
							Phone: <?php echo esc_html( $settings['go_phone'] ); ?> (Mon–Fri, 10:00–18:00 IST)<br>
							<strong>Commitment:</strong> Acknowledgement within 48 hours; resolution within 30 days (never later than 90 days). Unresolved complaints may be escalated to the Data Protection Board of India at <?php echo esc_html( $settings['dpb_portal_url'] ); ?>.
						</div>

						<div class="leminai-cm-table-wrap">
							<table class="leminai-cm-table">
								<thead>
									<tr>
										<th>Step</th>
										<th>Action</th>
										<th>Owner</th>
										<th>Deadline</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $timeline_rows as $t ) : ?>
									<tr>
										<td><?php echo esc_html( $t[0] ); ?></td>
										<td><?php echo esc_html( $t[1] ); ?></td>
										<td><?php echo esc_html( $t[2] ); ?></td>
										<td><?php echo esc_html( $t[3] ); ?></td>
									</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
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
