<?php
/**
 * Shortcodes and DPDP-compliant forms for LeminAi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LeminAi_DPDP_Shortcodes {

	public static function init() {
		add_shortcode( 'leminai_cookie_settings', array( __CLASS__, 'cookie_settings_button' ) );
		add_shortcode( 'leminai_contact_form', array( __CLASS__, 'contact_form' ) );
		add_shortcode( 'leminai_partner_form', array( __CLASS__, 'partner_form' ) );
		add_shortcode( 'leminai_newsletter_form', array( __CLASS__, 'newsletter_form' ) );
		add_shortcode( 'leminai_data_request_form', array( __CLASS__, 'data_request_form' ) );
		add_shortcode( 'leminai_grievance_block', array( __CLASS__, 'grievance_block' ) );
		add_shortcode( 'leminai_demo_notice', array( __CLASS__, 'demo_notice' ) );
	}

	public static function cookie_settings_button( $atts ) {
		$atts = shortcode_atts(
			array(
				'label' => 'Change cookie settings',
				'style' => 'button',
			),
			$atts,
			'leminai_cookie_settings'
		);

		if ( 'link' === $atts['style'] ) {
			return '<a href="#cookie-settings" class="leminai-open-cookie-settings">' . esc_html( $atts['label'] ) . '</a>';
		}
		return '<button type="button" class="leminai-cb-btn leminai-open-cookie-settings">' . esc_html( $atts['label'] ) . '</button>';
	}

	public static function grievance_block( $atts ) {
		$atts     = shortcode_atts( array( 'compact' => '0' ), $atts, 'leminai_grievance_block' );
		$settings = LeminAi_DPDP_Consent::get_settings();
		$dr_url   = home_url( '/data-request/' );

		ob_start();
		if ( '1' === $atts['compact'] ) :
			?>
			<div class="leminai-grievance-compact">
				<strong>Grievance Officer (DPDP):</strong>
				<?php echo esc_html( $settings['go_name'] ); ?>, <?php echo esc_html( $settings['go_designation'] ); ?> &middot;
				Meta Tech Ventures Limited (LeminAi), D63/6B-61, Shivaji Nagar Colony, Mahmoorganj, Varanasi 221010 &middot;
				<a href="mailto:<?php echo esc_attr( $settings['go_email'] ); ?>"><?php echo esc_html( $settings['go_email'] ); ?></a> &middot;
				<?php echo esc_html( $settings['go_phone'] ); ?> &middot;
				<a href="<?php echo esc_url( $dr_url ); ?>">Your Data Rights</a>
			</div>
			<?php
		else :
			?>
			<div class="leminai-card leminai-grievance-card">
				<h3>Grievance Officer — Data Protection</h3>
				<p><strong><?php echo esc_html( $settings['go_name'] ); ?></strong>, <?php echo esc_html( $settings['go_designation'] ); ?><br>
				Meta Tech Ventures Limited (LeminAi)<br>
				D63/6B-61, Shivaji Nagar Colony, Mahmoorganj, Varanasi, Uttar Pradesh 221010<br>
				Email: <a href="mailto:<?php echo esc_attr( $settings['go_email'] ); ?>"><?php echo esc_html( $settings['go_email'] ); ?></a> &middot;
				Phone: <?php echo esc_html( $settings['go_phone'] ); ?> (Mon–Fri, 10:00–18:00 IST)<br>
				Online: <a href="<?php echo esc_url( $dr_url ); ?>">Your Data Rights form</a></p>
				<p><strong>Our commitment:</strong> acknowledgement within 48 hours; resolution within 30 days; in no case later than 90 days. If you are not satisfied, you may complain to the Data Protection Board of India at <?php echo esc_html( $settings['dpb_portal_url'] ); ?>.</p>
			</div>
			<?php
		endif;
		return ob_get_clean();
	}

	public static function contact_form() {
		$settings       = LeminAi_DPDP_Consent::get_settings();
		$privacy_url    = home_url( '/privacy-policy/' );
		$data_req_url   = home_url( '/data-request/' );
		$notice_text    = 'We\'ll use your name, email, mobile and message only to reply to this enquiry. Meta Tech Ventures Limited (LeminAi) keeps enquiry data for 12 months, then deletes it. You can withdraw consent or ask for deletion any time at Your Data Rights.';
		$error          = '';
		$success        = '';

		if ( isset( $_POST['leminai_form_action'] ) && 'contact' === $_POST['leminai_form_action'] ) {
			if ( ! isset( $_POST['leminai_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['leminai_contact_nonce'] ) ), 'leminai_contact_submit' ) ) {
				$error = 'Security verification failed. Please reload and try again.';
			} else {
				$full_name = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
				$email     = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
				$mobile    = sanitize_text_field( wp_unslash( $_POST['mobile'] ?? '' ) );
				$company   = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
				$message   = sanitize_textarea_field( wp_unslash( $_POST['message_text'] ?? '' ) );
				$req_box   = ! empty( $_POST['required_consent'] );
				$mkt_box   = ! empty( $_POST['marketing_consent'] );
				$channels  = isset( $_POST['marketing_channels'] ) && is_array( $_POST['marketing_channels'] )
					? array_map( 'sanitize_text_field', wp_unslash( $_POST['marketing_channels'] ) )
					: array();

				if ( '' === $full_name || '' === $email || '' === $mobile || '' === $message ) {
					$error = 'Please fill in all required fields marked with *.';
				} elseif ( ! is_email( $email ) ) {
					$error = 'Please enter a valid business email address.';
				} elseif ( ! $req_box ) {
					$error = 'Please tick the required enquiry consent checkbox to submit.';
				} else {
					$entry_id = LeminAi_DPDP_DB::insert_form_submission(
						array(
							'form_name'          => sanitize_text_field( wp_unslash( $_POST['form_name'] ?? 'contact_get_in_touch' ) ),
							'policy_version'     => sanitize_text_field( wp_unslash( $_POST['policy_version'] ?? $settings['policy_version'] ) ),
							'full_name'          => $full_name,
							'email'              => $email,
							'mobile'             => $mobile,
							'company'            => $company,
							'message_text'       => $message,
							'notice_shown'       => $notice_text,
							'required_consent'   => 1,
							'marketing_consent'  => $mkt_box ? 1 : 0,
							'marketing_channels' => implode( ', ', $channels ),
							'extra'              => array( 'page_url' => home_url( add_query_arg( array() ) ) ),
						)
					);
					$success = 'Thank you, ' . esc_html( $full_name ) . '. Your enquiry and consent preference (#LMN-FRM-' . (int) $entry_id . ') have been recorded.';
				}
			}
		}

		ob_start();
		?>
		<form method="post" class="leminai-form leminai-card" id="leminai-contact-form">
			<?php wp_nonce_field( 'leminai_contact_submit', 'leminai_contact_nonce' ); ?>
			<input type="hidden" name="leminai_form_action" value="contact" />
			<input type="hidden" name="form_name" value="contact_get_in_touch" />
			<input type="hidden" name="policy_version" value="<?php echo esc_attr( $settings['policy_version'] ); ?>" />

			<h3>Get In Touch!</h3>
			<?php if ( $error ) : ?>
				<div class="leminai-alert leminai-alert-error"><?php echo esc_html( $error ); ?></div>
			<?php endif; ?>
			<?php if ( $success ) : ?>
				<div class="leminai-alert leminai-alert-success"><?php echo esc_html( $success ); ?></div>
			<?php endif; ?>

			<div class="leminai-field-grid">
				<div class="leminai-field">
					<label for="lmn-c-name">Name *</label>
					<input type="text" id="lmn-c-name" name="full_name" required />
				</div>
				<div class="leminai-field">
					<label for="lmn-c-email">Business email *</label>
					<input type="email" id="lmn-c-email" name="email" required />
				</div>
				<div class="leminai-field">
					<label for="lmn-c-mobile">Mobile *</label>
					<input type="tel" id="lmn-c-mobile" name="mobile" required />
				</div>
				<div class="leminai-field">
					<label for="lmn-c-company">Company</label>
					<input type="text" id="lmn-c-company" name="company" />
				</div>
			</div>
			<div class="leminai-field">
				<label for="lmn-c-msg">Message *</label>
				<textarea id="lmn-c-msg" name="message_text" rows="4" required></textarea>
			</div>

			<p class="leminai-form-notice">
				We'll use your name, email, mobile and message only to reply to this enquiry. Meta Tech Ventures Limited (LeminAi) keeps enquiry data for 12 months, then deletes it. You can withdraw consent or ask for deletion any time at
				<a href="<?php echo esc_url( $data_req_url ); ?>">Your Data Rights</a>.
				<a href="<?php echo esc_url( $privacy_url ); ?>">Privacy Notice</a>
			</p>

			<label class="leminai-checkbox">
				<input type="checkbox" name="required_consent" value="1" required />
				<span><strong>(Required)</strong> I agree that LeminAi may use the details above to respond to my enquiry.</span>
			</label>

			<div class="leminai-marketing-group">
				<label class="leminai-checkbox">
					<input type="checkbox" name="marketing_consent" value="1" class="leminai-mkt-parent" />
					<span><strong>(Optional)</strong> Send me product updates and offers on:</span>
				</label>
				<div class="leminai-channel-row">
					<label><input type="checkbox" name="marketing_channels[]" value="WhatsApp" /> WhatsApp</label>
					<label><input type="checkbox" name="marketing_channels[]" value="RCS" /> RCS</label>
					<label><input type="checkbox" name="marketing_channels[]" value="SMS" /> SMS</label>
					<label><input type="checkbox" name="marketing_channels[]" value="Email" /> Email</label>
				</div>
				<small class="leminai-hint">I can reply STOP or unsubscribe any time.</small>
			</div>

			<button type="submit" class="leminai-cb-btn leminai-submit-btn">Submit Enquiry</button>
		</form>
		<?php
		return ob_get_clean();
	}

	public static function demo_notice() {
		$privacy_url = home_url( '/privacy-policy/' );
		ob_start();
		?>
		<div class="leminai-card">
			<p class="leminai-form-notice">
				Booking a demo shares your name, email and phone with LeminAi and our scheduling provider Calendly, only to arrange and hold the demo. We delete demo records 12 months after the meeting if you don't become a client.
				<a href="<?php echo esc_url( $privacy_url ); ?>">Privacy Notice</a>
			</p>
			<div class="leminai-field">
				<label class="leminai-checkbox">
					<input type="checkbox" required />
					<span><strong>(Required)</strong> I agree to LeminAi using these details to schedule my demo.</span>
				</label>
				<div class="leminai-marketing-group">
					<label class="leminai-checkbox">
						<input type="checkbox" />
						<span><strong>(Optional)</strong> Send me product updates and offers on:</span>
					</label>
					<div class="leminai-channel-row">
						<label><input type="checkbox" /> WhatsApp</label>
						<label><input type="checkbox" /> RCS</label>
						<label><input type="checkbox" /> SMS</label>
						<label><input type="checkbox" /> Email</label>
					</div>
					<small class="leminai-hint">I can reply STOP or unsubscribe any time.</small>
				</div>
			</div>
			<p><em>Local preview placeholder for the Calendly embed. On production, configure the required &amp; optional checkboxes under Calendly &rarr; Event &rarr; Invitee Questions.</em></p>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function partner_form() {
		$settings    = LeminAi_DPDP_Consent::get_settings();
		$privacy_url = home_url( '/privacy-policy/' );
		$notice_text = 'We\'ll use these details to evaluate your application and, if approved, to onboard you and pay commissions. If not approved, we delete your application within 6 months.';
		$error       = '';
		$success     = '';

		if ( isset( $_POST['leminai_form_action'] ) && 'partner' === $_POST['leminai_form_action'] ) {
			if ( ! isset( $_POST['leminai_partner_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['leminai_partner_nonce'] ) ), 'leminai_partner_submit' ) ) {
				$error = 'Security verification failed.';
			} else {
				$full_name = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
				$email     = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
				$mobile    = sanitize_text_field( wp_unslash( $_POST['mobile'] ?? '' ) );
				$company   = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
				$req_box   = ! empty( $_POST['required_consent'] );
				$mkt_box   = ! empty( $_POST['marketing_consent'] );

				if ( '' === $full_name || '' === $email || '' === $mobile || '' === $company ) {
					$error = 'Please fill in all required fields.';
				} elseif ( ! $req_box ) {
					$error = 'Please tick the required consent checkbox.';
				} else {
					$entry_id = LeminAi_DPDP_DB::insert_form_submission(
						array(
							'form_name'          => 'partner_application',
							'policy_version'     => $settings['policy_version'],
							'full_name'          => $full_name,
							'email'              => $email,
							'mobile'             => $mobile,
							'company'            => $company,
							'message_text'       => sanitize_textarea_field( wp_unslash( $_POST['message_text'] ?? '' ) ),
							'notice_shown'       => $notice_text,
							'required_consent'   => 1,
							'marketing_consent'  => $mkt_box ? 1 : 0,
							'marketing_channels' => $mkt_box ? 'WhatsApp, Email' : '',
						)
					);
					$success = 'Partner application received (#LMN-FRM-' . (int) $entry_id . '). PAN, GSTIN and bank details are collected only after approval.';
				}
			}
		}

		ob_start();
		?>
		<form method="post" class="leminai-form leminai-card">
			<?php wp_nonce_field( 'leminai_partner_submit', 'leminai_partner_nonce' ); ?>
			<input type="hidden" name="leminai_form_action" value="partner" />
			<input type="hidden" name="form_name" value="partner_application" />
			<input type="hidden" name="policy_version" value="<?php echo esc_attr( $settings['policy_version'] ); ?>" />

			<h3>Partner Application</h3>
			<?php if ( $error ) : ?>
				<div class="leminai-alert leminai-alert-error"><?php echo esc_html( $error ); ?></div>
			<?php endif; ?>
			<?php if ( $success ) : ?>
				<div class="leminai-alert leminai-alert-success"><?php echo esc_html( $success ); ?></div>
			<?php endif; ?>

			<div class="leminai-field-grid">
				<div class="leminai-field"><label>Full Name *</label><input type="text" name="full_name" required /></div>
				<div class="leminai-field"><label>Business Email *</label><input type="email" name="email" required /></div>
				<div class="leminai-field"><label>Mobile *</label><input type="tel" name="mobile" required /></div>
				<div class="leminai-field"><label>Company / Agency *</label><input type="text" name="company" required /></div>
			</div>
			<div class="leminai-field"><label>Tell us about your business</label><textarea name="message_text" rows="3"></textarea></div>
			<p class="leminai-hint">Note: PAN, GSTIN and bank details are requested only after approval, never on this public form.</p>

			<p class="leminai-form-notice">
				<?php echo esc_html( $notice_text ); ?>
				<a href="<?php echo esc_url( $privacy_url ); ?>">Privacy Notice</a>
			</p>

			<label class="leminai-checkbox">
				<input type="checkbox" name="required_consent" value="1" required />
				<span><strong>(Required)</strong> I agree that LeminAi may process my details to assess my partner application.</span>
			</label>
			<label class="leminai-checkbox">
				<input type="checkbox" name="marketing_consent" value="1" />
				<span><strong>(Optional)</strong> Send me partner programme news on WhatsApp / Email.</span>
			</label>

			<button type="submit" class="leminai-cb-btn leminai-submit-btn">Submit Application</button>
		</form>
		<?php
		return ob_get_clean();
	}

	public static function newsletter_form() {
		$settings    = LeminAi_DPDP_Consent::get_settings();
		$privacy_url = home_url( '/privacy-policy/' );
		$notice_text = 'Subscribe to get LeminAi articles by email. Unsubscribe in one click from any email.';
		$message     = '';

		if ( isset( $_POST['leminai_form_action'] ) && 'newsletter' === $_POST['leminai_form_action'] ) {
			if ( isset( $_POST['leminai_nl_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['leminai_nl_nonce'] ) ), 'leminai_nl_submit' ) ) {
				$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
				$optin = ! empty( $_POST['marketing_consent'] );
				if ( is_email( $email ) && $optin ) {
					LeminAi_DPDP_DB::insert_form_submission(
						array(
							'form_name'          => 'newsletter_subscribe',
							'policy_version'     => $settings['policy_version'],
							'email'              => $email,
							'notice_shown'       => $notice_text,
							'required_consent'   => 1,
							'marketing_consent'  => 1,
							'marketing_channels' => 'Email',
						)
					);
					$message = '<div class="leminai-alert leminai-alert-success">Subscribed! You can unsubscribe in one click from any email.</div>';
				} else {
					$message = '<div class="leminai-alert leminai-alert-error">Please enter a valid email and tick the newsletter consent box.</div>';
				}
			}
		}

		ob_start();
		?>
		<form method="post" class="leminai-form leminai-card">
			<?php wp_nonce_field( 'leminai_nl_submit', 'leminai_nl_nonce' ); ?>
			<input type="hidden" name="leminai_form_action" value="newsletter" />
			<h3>LeminAi Newsletter</h3>
			<?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="leminai-field">
				<label for="lmn-nl-email">Email *</label>
				<input type="email" id="lmn-nl-email" name="email" required />
			</div>
			<p class="leminai-form-notice">
				<?php echo esc_html( $notice_text ); ?>
				<a href="<?php echo esc_url( $privacy_url ); ?>">Privacy Notice</a>
			</p>
			<label class="leminai-checkbox">
				<input type="checkbox" name="marketing_consent" value="1" required />
				<span>I want to receive the LeminAi newsletter by email.</span>
			</label>
			<button type="submit" class="leminai-cb-btn leminai-submit-btn">Subscribe</button>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * Validate, store, and notify for a Data Rights Request (used by shortcode & popup REST endpoint).
	 *
	 * @param array      $fields Raw input fields.
	 * @param array|null $file   Optional uploaded file entry from $_FILES.
	 * @return array{error: string, result: array|null}
	 */
	public static function process_dpr_submission( $fields, $file = null ) {
		$settings    = LeminAi_DPDP_Consent::get_settings();
		$full_name   = sanitize_text_field( wp_unslash( $fields['full_name'] ?? '' ) );
		$email       = sanitize_email( wp_unslash( $fields['email'] ?? '' ) );
		$mobile      = sanitize_text_field( wp_unslash( $fields['mobile'] ?? '' ) );
		$role        = sanitize_text_field( wp_unslash( $fields['requester_role'] ?? '' ) );
		$req_type    = sanitize_text_field( wp_unslash( $fields['request_type'] ?? '' ) );
		$details     = sanitize_textarea_field( wp_unslash( $fields['details'] ?? '' ) );
		$biz_name    = sanitize_text_field( wp_unslash( $fields['client_business_name'] ?? '' ) );
		$nominee     = sanitize_text_field( wp_unslash( $fields['nominee_details'] ?? '' ) );
		$declaration = ! empty( $fields['declaration_accepted'] );
		$upload_url  = '';
		$error       = '';

		if ( '' === $full_name || ! is_email( $email ) || '' === $mobile || '' === $role || '' === $req_type || '' === $details ) {
			$error = 'Please complete all required fields.';
		} elseif ( 'Nominate a person' === $req_type && '' === $nominee ) {
			$error = 'Please enter nominee name, relationship, and email.';
		} elseif ( ! $declaration ) {
			$error = 'Please tick the declaration checkbox before submitting.';
		} elseif ( is_array( $file ) && ! empty( $file['name'] ) ) {
			if ( (int) $file['size'] > 5 * 1024 * 1024 ) {
				$error = 'Supporting file must be 5 MB or smaller.';
			} else {
				$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
				if ( ! in_array( $ext, array( 'pdf', 'jpg', 'jpeg' ), true ) ) {
					$error = 'Only PDF or JPG files are allowed.';
				} else {
					require_once ABSPATH . 'wp-admin/includes/file.php';
					$move = wp_handle_upload( $file, array( 'test_form' => false ) );
					if ( ! empty( $move['error'] ) ) {
						$error = 'File upload failed: ' . $move['error'];
					} else {
						$upload_url = $move['url'];
					}
				}
			}
		}

		if ( '' !== $error ) {
			return array(
				'error'  => $error,
				'result' => null,
			);
		}

		$result = LeminAi_DPDP_DB::insert_dpr_request(
			array(
				'full_name'            => $full_name,
				'email'                => $email,
				'mobile'               => $mobile,
				'requester_role'       => $role,
				'request_type'         => $req_type,
				'details'              => $details,
				'client_business_name' => $biz_name,
				'nominee_details'      => $nominee,
				'attachment_path'      => $upload_url,
				'declaration_accepted' => 1,
			)
		);

		if ( ! is_array( $result ) ) {
			return array(
				'error'  => 'Unable to save request right now. Please try again.',
				'result' => null,
			);
		}

		$ticket   = $result['ticket_number'];
		$otp      = $result['otp'];
		$due_disp = gmdate( 'd M Y', strtotime( $result['due_date'] ) );
		$go_email = $settings['go_email'];

		$subject_user = "We received your data request {$ticket}";
		$body_user    = "Dear {$full_name},\n\nWe've received your {$req_type} request on " . current_time( 'd M Y' ) . ".\n"
			. "To protect your data, please confirm your identity by entering the code {$otp} at " . home_url( '/data-request/' ) . " or replying to this email.\n"
			. "We'll respond by {$due_disp}.\n"
			. "If you are not satisfied with our reply, you may contact the Data Protection Board of India at {$settings['dpb_portal_url']}.\n\n"
			. "{$settings['go_name']}, Grievance Officer, Meta Tech Ventures Limited (LeminAi), D63/6B-61, Shivaji Nagar Colony, Mahmoorganj, Varanasi 221010 · {$go_email}";

		@wp_mail( $email, $subject_user, $body_user );
		@wp_mail( $go_email, "[{$ticket}] New Data Rights Request ({$req_type})", "Ticket: {$ticket}\nName: {$full_name}\nEmail: {$email}\nMobile: {$mobile}\nRole: {$role}\nType: {$req_type}\nDetails:\n{$details}" );

		return array(
			'error'  => '',
			'result' => $result,
		);
	}

	public static function data_request_form() {
		$settings = LeminAi_DPDP_Consent::get_settings();
		$error    = '';
		$result   = null;

		if ( isset( $_POST['leminai_form_action'] ) && 'dpr' === $_POST['leminai_form_action'] ) {
			if ( ! isset( $_POST['leminai_dpr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['leminai_dpr_nonce'] ) ), 'leminai_dpr_submit' ) ) {
				$error = 'Security verification failed. Please reload and try again.';
			} else {
				$processed = self::process_dpr_submission( $_POST, $_FILES['supporting_file'] ?? null );
				$error     = $processed['error'];
				$result    = $processed['result'];
			}
		}

		ob_start();
		?>
		<div class="leminai-dpr-wrap">
			<p class="leminai-intro">
				Use this form to see, correct or delete the personal data LeminAi (Meta Tech Ventures Limited) holds about you, withdraw consent, nominate someone, or raise a grievance. We'll confirm receipt within 48 hours and respond within 30 days (never later than 90 days). If you received a message from a business that uses LeminAi, please contact that business first; we'll help them respond.
			</p>

			<?php if ( $error ) : ?>
				<div class="leminai-alert leminai-alert-error"><?php echo esc_html( $error ); ?></div>
			<?php endif; ?>

			<?php if ( is_array( $result ) ) : ?>
				<div class="leminai-alert leminai-alert-success">
					<strong>Thank you. Your request number is <?php echo esc_html( $result['ticket_number'] ); ?>.</strong><br>
					We've sent a one-time code to your email to verify it's you. Please reply within 7 days. Questions: <a href="mailto:<?php echo esc_attr( $settings['go_email'] ); ?>"><?php echo esc_html( $settings['go_email'] ); ?></a>.
					<br><small>(Local dev verification code preview: <code><?php echo esc_html( $result['otp'] ); ?></code>)</small>
				</div>
			<?php endif; ?>

			<form method="post" enctype="multipart/form-data" class="leminai-form leminai-card" id="leminai-dpr-form">
				<?php wp_nonce_field( 'leminai_dpr_submit', 'leminai_dpr_nonce' ); ?>
				<input type="hidden" name="leminai_form_action" value="dpr" />

				<div class="leminai-field-grid">
					<div class="leminai-field">
						<label for="lmn-dpr-name">Full name *</label>
						<input type="text" id="lmn-dpr-name" name="full_name" required />
					</div>
					<div class="leminai-field">
						<label for="lmn-dpr-email">Email used with LeminAi *</label>
						<input type="email" id="lmn-dpr-email" name="email" required />
					</div>
					<div class="leminai-field">
						<label for="lmn-dpr-mobile">Mobile used with LeminAi *</label>
						<input type="tel" id="lmn-dpr-mobile" name="mobile" required />
					</div>
					<div class="leminai-field">
						<label for="lmn-dpr-role">I am a *</label>
						<select id="lmn-dpr-role" name="requester_role" required>
							<option value="">-- Select --</option>
							<option value="Website visitor">Website visitor</option>
							<option value="Lead or demo contact">Lead or demo contact</option>
							<option value="Shop customer">Shop customer</option>
							<option value="Partner">Partner</option>
							<option value="Platform account holder">Platform account holder</option>
							<option value="Received a message from a LeminAi client">Received a message from a LeminAi client</option>
							<option value="Other">Other</option>
						</select>
					</div>
				</div>

				<div class="leminai-field">
					<label for="lmn-dpr-type">Request type *</label>
					<select id="lmn-dpr-type" name="request_type" required>
						<option value="">-- Select --</option>
						<option value="Access my data">Access my data</option>
						<option value="Correct or update">Correct or update</option>
						<option value="Erase my data">Erase my data</option>
						<option value="Withdraw consent">Withdraw consent</option>
						<option value="Stop marketing messages">Stop marketing messages</option>
						<option value="Nominate a person">Nominate a person</option>
						<option value="Grievance or complaint">Grievance or complaint</option>
					</select>
				</div>

				<div class="leminai-field" id="lmn-dpr-biz-wrap">
					<label for="lmn-dpr-biz">Business name (if you got a message from a LeminAi client)</label>
					<input type="text" id="lmn-dpr-biz" name="client_business_name" />
				</div>

				<div class="leminai-field" id="lmn-dpr-nominee-wrap" style="display:none;">
					<label for="lmn-dpr-nominee">Nominee name, relationship, email (if nominating) *</label>
					<input type="text" id="lmn-dpr-nominee" name="nominee_details" placeholder="e.g. Priya Sharma, Spouse, priya@example.com" />
				</div>

				<div class="leminai-field">
					<label for="lmn-dpr-details">Details: what data, which channel, what is wrong *</label>
					<textarea id="lmn-dpr-details" name="details" rows="4" required></textarea>
				</div>

				<div class="leminai-field">
					<label for="lmn-dpr-file">Supporting file (PDF/JPG, max 5 MB) — optional (do not upload Aadhaar)</label>
					<input type="file" id="lmn-dpr-file" name="supporting_file" accept=".pdf,.jpg,.jpeg" />
				</div>

				<label class="leminai-checkbox">
					<input type="checkbox" name="declaration_accepted" value="1" required />
					<span>The information is true and I am the person named, or authorised by them.</span>
				</label>

				<button type="submit" class="leminai-cb-btn leminai-submit-btn">Submit Data Rights Request</button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}
}
