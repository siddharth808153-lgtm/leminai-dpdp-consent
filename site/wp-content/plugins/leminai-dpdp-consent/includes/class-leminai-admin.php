<?php
/**
 * WordPress Admin UI for LeminAi DPDP Cookie & Consent.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LeminAi_DPDP_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_admin_actions' ) );
	}

	public static function register_menu() {
		add_menu_page(
			'LeminAi DPDP',
			'LeminAi DPDP',
			'manage_options',
			'leminai-dpdp',
			array( __CLASS__, 'render_settings_page' ),
			'dashicons-shield',
			58
		);

		add_submenu_page(
			'leminai-dpdp',
			'Cookie Consent Logs',
			'Consent Logs',
			'manage_options',
			'leminai-dpdp-logs',
			array( __CLASS__, 'render_consent_logs_page' )
		);

		add_submenu_page(
			'leminai-dpdp',
			'Form Consent Records',
			'Form Consent Records',
			'manage_options',
			'leminai-dpdp-forms',
			array( __CLASS__, 'render_forms_page' )
		);

		add_submenu_page(
			'leminai-dpdp',
			'Data Rights Requests',
			'Data Rights (DPR)',
			'manage_options',
			'leminai-dpdp-dpr',
			array( __CLASS__, 'render_dpr_page' )
		);
	}

	public static function handle_admin_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['leminai_save_settings'] ) && check_admin_referer( 'leminai_dpdp_save_settings' ) ) {
			$new_settings = array(
				'banner_version'     => sanitize_text_field( wp_unslash( $_POST['banner_version'] ?? '1.0' ) ),
				'policy_version'     => sanitize_text_field( wp_unslash( $_POST['policy_version'] ?? '2026-11-23' ) ),
				'reask_days'         => max( 1, (int) ( $_POST['reask_days'] ?? 365 ) ),
				'enable_consent_log' => ! empty( $_POST['enable_consent_log'] ) ? 1 : 0,
				'enable_hindi_line'  => ! empty( $_POST['enable_hindi_line'] ) ? 1 : 0,
				'ga4_id'             => sanitize_text_field( wp_unslash( $_POST['ga4_id'] ?? '' ) ),
				'meta_pixel_id'      => sanitize_text_field( wp_unslash( $_POST['meta_pixel_id'] ?? '' ) ),
				'enable_test_tags'   => ! empty( $_POST['enable_test_tags'] ) ? 1 : 0,
				'go_name'            => sanitize_text_field( wp_unslash( $_POST['go_name'] ?? '' ) ),
				'go_designation'     => sanitize_text_field( wp_unslash( $_POST['go_designation'] ?? '' ) ),
				'go_email'           => sanitize_email( wp_unslash( $_POST['go_email'] ?? 'grievance@leminai.com' ) ),
				'go_phone'           => sanitize_text_field( wp_unslash( $_POST['go_phone'] ?? '+91 9682828181' ) ),
				'dpb_portal_url'     => sanitize_text_field( wp_unslash( $_POST['dpb_portal_url'] ?? '[DPB PORTAL URL]' ) ),
			);
			update_option( LeminAi_DPDP_Consent::OPTION_KEY, $new_settings );
			add_settings_error( 'leminai_dpdp', 'saved', 'Settings saved.', 'updated' );
		}

		if ( isset( $_GET['leminai_export_csv'] ) && '1' === $_GET['leminai_export_csv'] && check_admin_referer( 'leminai_export_csv' ) ) {
			global $wpdb;
			$rows = $wpdb->get_results( 'SELECT * FROM ' . LeminAi_DPDP_DB::consent_table() . ' ORDER BY id DESC', ARRAY_A );
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="leminai-consent-logs-' . gmdate( 'Y-m-d' ) . '.csv"' );
			$out = fopen( 'php://output', 'w' );
			fputcsv( $out, array( 'ID', 'Consent ID', 'Timestamp', 'Anonymised IP', 'Action', 'Essential', 'Analytics', 'Marketing', 'Banner Version', 'Page URL' ) );
			foreach ( $rows as $row ) {
				fputcsv( $out, array( $row['id'], $row['consent_id'], $row['created_at'], $row['anonymised_ip'], $row['action_taken'], $row['essential'], $row['analytics'], $row['marketing'], $row['banner_version'], $row['page_url'] ) );
			}
			fclose( $out );
			exit;
		}

		if ( isset( $_POST['leminai_update_dpr_status'] ) && check_admin_referer( 'leminai_dpr_status_nonce' ) ) {
			global $wpdb;
			$id     = (int) ( $_POST['dpr_id'] ?? 0 );
			$status = sanitize_text_field( wp_unslash( $_POST['dpr_status'] ?? 'Received' ) );
			if ( $id > 0 ) {
				$wpdb->update(
					LeminAi_DPDP_DB::dpr_table(),
					array( 'status' => $status ),
					array( 'id' => $id ),
					array( '%s' ),
					array( '%d' )
				);
			}
		}
	}

	public static function render_settings_page() {
		$s = LeminAi_DPDP_Consent::get_settings();
		settings_errors( 'leminai_dpdp' );
		?>
		<div class="wrap">
			<h1>LeminAi DPDP Cookie &amp; Consent Settings</h1>
			<p>Configure the DPDP cookie banner, Google Consent Mode v2, Meta Pixel / GA4 script blocking, and Grievance Officer details. Bump <strong>Banner Version</strong> whenever your cookie list changes to automatically re-ask all visitors.</p>
			<form method="post">
				<?php wp_nonce_field( 'leminai_dpdp_save_settings' ); ?>
				<table class="form-table">
					<tr>
						<th>Banner Version</th>
						<td><input type="text" name="banner_version" value="<?php echo esc_attr( $s['banner_version'] ); ?>" class="regular-text" />
						<p class="description">Change (e.g. 1.0 &rarr; 1.1) to re-prompt visitors when cookies change.</p></td>
					</tr>
					<tr>
						<th>Privacy Policy Version</th>
						<td><input type="text" name="policy_version" value="<?php echo esc_attr( $s['policy_version'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th>Re-ask Interval (Days)</th>
						<td><input type="number" name="reask_days" value="<?php echo esc_attr( $s['reask_days'] ); ?>" min="1" max="3650" />
						<p class="description">Default: 365 days (12 months).</p></td>
					</tr>
					<tr>
						<th>Hindi Banner Line</th>
						<td><label><input type="checkbox" name="enable_hindi_line" value="1" <?php checked( ! empty( $s['enable_hindi_line'] ) ); ?> /> Show Hindi second line on cookie banner</label></td>
					</tr>
					<tr>
						<th>Consent Logging</th>
						<td><label><input type="checkbox" name="enable_consent_log" value="1" <?php checked( ! empty( $s['enable_consent_log'] ) ); ?> /> Log consent choices (timestamp, anonymised IP, choices, banner version)</label></td>
					</tr>
					<tr>
						<th>Enable Blocked GA4 &amp; Meta Pixel Tags</th>
						<td><label><input type="checkbox" name="enable_test_tags" value="1" <?php checked( ! empty( $s['enable_test_tags'] ) ); ?> /> Render GA4 &amp; Meta Pixel behind consent blocker (unblocked only after consent)</label></td>
					</tr>
					<tr>
						<th>GA4 Measurement ID</th>
						<td><input type="text" name="ga4_id" value="<?php echo esc_attr( $s['ga4_id'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th>Meta Pixel ID</th>
						<td><input type="text" name="meta_pixel_id" value="<?php echo esc_attr( $s['meta_pixel_id'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th>Grievance Officer Name</th>
						<td><input type="text" name="go_name" value="<?php echo esc_attr( $s['go_name'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th>Grievance Officer Designation</th>
						<td><input type="text" name="go_designation" value="<?php echo esc_attr( $s['go_designation'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th>Grievance Email</th>
						<td><input type="email" name="go_email" value="<?php echo esc_attr( $s['go_email'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th>Grievance Phone</th>
						<td><input type="text" name="go_phone" value="<?php echo esc_attr( $s['go_phone'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th>DPB Portal URL</th>
						<td><input type="text" name="dpb_portal_url" value="<?php echo esc_attr( $s['dpb_portal_url'] ); ?>" class="regular-text" /></td>
					</tr>
				</table>
				<?php submit_button( 'Save Settings', 'primary', 'leminai_save_settings' ); ?>
			</form>
		</div>
		<?php
	}

	public static function render_consent_logs_page() {
		global $wpdb;
		$rows       = $wpdb->get_results( 'SELECT * FROM ' . LeminAi_DPDP_DB::consent_table() . ' ORDER BY id DESC LIMIT 200', ARRAY_A );
		$export_url = wp_nonce_url( admin_url( 'admin.php?page=leminai-dpdp-logs&leminai_export_csv=1' ), 'leminai_export_csv' );
		?>
		<div class="wrap">
			<h1>Cookie Consent Logs</h1>
			<p>Retention: 3 years (proof of consent). <a class="button" href="<?php echo esc_url( $export_url ); ?>">Export CSV</a></p>
			<table class="widefat striped">
				<thead>
					<tr>
						<th>ID</th>
						<th>Timestamp</th>
						<th>Anonymised IP</th>
						<th>Action</th>
						<th>Essential</th>
						<th>Analytics</th>
						<th>Marketing</th>
						<th>Banner Version</th>
						<th>Page URL</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="9">No consent choices logged yet. Visit the site and click Reject all / Customise / Accept all.</td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $r ) : ?>
							<tr>
								<td><?php echo (int) $r['id']; ?></td>
								<td><?php echo esc_html( $r['created_at'] ); ?></td>
								<td><code><?php echo esc_html( $r['anonymised_ip'] ); ?></code></td>
								<td><?php echo esc_html( $r['action_taken'] ); ?></td>
								<td><?php echo $r['essential'] ? 'Yes' : 'No'; ?></td>
								<td><?php echo $r['analytics'] ? 'Granted' : 'Denied'; ?></td>
								<td><?php echo $r['marketing'] ? 'Granted' : 'Denied'; ?></td>
								<td><?php echo esc_html( $r['banner_version'] ); ?></td>
								<td><?php echo esc_html( $r['page_url'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function render_forms_page() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . LeminAi_DPDP_DB::forms_table() . ' ORDER BY id DESC LIMIT 200', ARRAY_A );
		?>
		<div class="wrap">
			<h1>Form Submissions &amp; Consent Records</h1>
			<p>Stores form name, policy version, timestamp, anonymised IP, notice shown, and exact checkbox states.</p>
			<table class="widefat striped">
				<thead>
					<tr>
						<th>ID</th>
						<th>Timestamp</th>
						<th>Form Name</th>
						<th>Policy Version</th>
						<th>Name / Email</th>
						<th>Required Consent</th>
						<th>Marketing Opt-In</th>
						<th>Channels</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="8">No form submissions recorded yet.</td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $r ) : ?>
							<tr>
								<td>#LMN-FRM-<?php echo (int) $r['id']; ?></td>
								<td><?php echo esc_html( $r['created_at'] ); ?></td>
								<td><code><?php echo esc_html( $r['form_name'] ); ?></code></td>
								<td><?php echo esc_html( $r['policy_version'] ); ?></td>
								<td><?php echo esc_html( $r['full_name'] . ' (' . $r['email'] . ')' ); ?></td>
								<td><?php echo $r['required_consent'] ? 'Checked' : 'Unchecked'; ?></td>
								<td><?php echo $r['marketing_consent'] ? 'Yes' : 'No'; ?></td>
								<td><?php echo esc_html( $r['marketing_channels'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function render_dpr_page() {
		global $wpdb;
		$rows     = $wpdb->get_results( 'SELECT * FROM ' . LeminAi_DPDP_DB::dpr_table() . ' ORDER BY id DESC LIMIT 200', ARRAY_A );
		$statuses = array( 'Received', 'Verified', 'Triaged', 'In Progress', 'Closed' );
		?>
		<div class="wrap">
			<h1>Data Rights &amp; Grievance Requests (Restricted Log)</h1>
			<p>30-day target SLA (90-day legal ceiling). Keep closed entries for 3 years.</p>
			<table class="widefat striped">
				<thead>
					<tr>
						<th>Ticket ID</th>
						<th>Received</th>
						<th>Due Date</th>
						<th>Requester</th>
						<th>Role</th>
						<th>Request Type</th>
						<th>OTP</th>
						<th>Status</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="8">No Data Rights requests submitted yet.</td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $r ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $r['ticket_number'] ); ?></strong></td>
								<td><?php echo esc_html( $r['created_at'] ); ?></td>
								<td><?php echo esc_html( substr( $r['due_date'], 0, 10 ) ); ?></td>
								<td><?php echo esc_html( $r['full_name'] ); ?><br><small><?php echo esc_html( $r['email'] . ' / ' . $r['mobile'] ); ?></small></td>
								<td><?php echo esc_html( $r['requester_role'] ); ?></td>
								<td><?php echo esc_html( $r['request_type'] ); ?></td>
								<td><code><?php echo esc_html( $r['otp_code'] ); ?></code></td>
								<td>
									<form method="post" style="display:flex;gap:4px;">
										<?php wp_nonce_field( 'leminai_dpr_status_nonce' ); ?>
										<input type="hidden" name="dpr_id" value="<?php echo (int) $r['id']; ?>" />
										<select name="dpr_status">
											<?php foreach ( $statuses as $st ) : ?>
												<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $r['status'], $st ); ?>><?php echo esc_html( $st ); ?></option>
											<?php endforeach; ?>
										</select>
										<button type="submit" name="leminai_update_dpr_status" class="button button-small">Update</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
