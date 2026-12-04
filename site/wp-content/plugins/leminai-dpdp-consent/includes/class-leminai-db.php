<?php
/**
 * Database layer for LeminAi DPDP Cookie & Consent plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LeminAi_DPDP_DB {

	public static function consent_table() {
		global $wpdb;
		return $wpdb->prefix . 'leminai_consent_logs';
	}

	public static function forms_table() {
		global $wpdb;
		return $wpdb->prefix . 'leminai_form_submissions';
	}

	public static function dpr_table() {
		global $wpdb;
		return $wpdb->prefix . 'leminai_dpr_requests';
	}

	/**
	 * Create plugin tables on activation (compatible with MySQL & WordPress SQLite).
	 */
	public static function create_tables() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$consent_sql = "CREATE TABLE " . self::consent_table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			consent_id varchar(64) NOT NULL,
			created_at datetime NOT NULL,
			anonymised_ip varchar(64) NOT NULL,
			action_taken varchar(32) NOT NULL,
			essential tinyint(1) NOT NULL DEFAULT 1,
			analytics tinyint(1) NOT NULL DEFAULT 0,
			marketing tinyint(1) NOT NULL DEFAULT 0,
			banner_version varchar(32) NOT NULL,
			page_url varchar(255) NOT NULL DEFAULT '',
			user_agent varchar(255) NOT NULL DEFAULT '',
			PRIMARY KEY  (id)
		) $charset_collate;";

		$forms_sql = "CREATE TABLE " . self::forms_table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			form_name varchar(64) NOT NULL,
			policy_version varchar(32) NOT NULL,
			anonymised_ip varchar(64) NOT NULL,
			full_name varchar(190) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			mobile varchar(64) NOT NULL DEFAULT '',
			company varchar(190) NOT NULL DEFAULT '',
			message_text text,
			notice_shown text NOT NULL,
			required_consent tinyint(1) NOT NULL DEFAULT 0,
			marketing_consent tinyint(1) NOT NULL DEFAULT 0,
			marketing_channels varchar(128) NOT NULL DEFAULT '',
			extra_json text,
			PRIMARY KEY  (id)
		) $charset_collate;";

		$dpr_sql = "CREATE TABLE " . self::dpr_table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ticket_number varchar(40) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			anonymised_ip varchar(64) NOT NULL,
			full_name varchar(190) NOT NULL,
			email varchar(190) NOT NULL,
			mobile varchar(64) NOT NULL,
			requester_role varchar(100) NOT NULL,
			request_type varchar(100) NOT NULL,
			details text NOT NULL,
			client_business_name varchar(190) NOT NULL DEFAULT '',
			nominee_details varchar(255) NOT NULL DEFAULT '',
			attachment_path varchar(255) NOT NULL DEFAULT '',
			declaration_accepted tinyint(1) NOT NULL DEFAULT 0,
			otp_code varchar(12) NOT NULL DEFAULT '',
			status varchar(32) NOT NULL DEFAULT 'Received',
			due_date datetime NOT NULL,
			notes text,
			PRIMARY KEY  (id)
		) $charset_collate;";

		dbDelta( $consent_sql );
		dbDelta( $forms_sql );
		dbDelta( $dpr_sql );
	}

	/**
	 * Anonymise IPv4 (zero last octet) or IPv6 (zero last 80 bits).
	 */
	public static function get_anonymised_ip() {
		$ip = '';
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$parts = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			$ip    = trim( $parts[0] );
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$octets    = explode( '.', $ip );
			$octets[3] = '0';
			return implode( '.', $octets );
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$packed = inet_pton( $ip );
			if ( false !== $packed ) {
				$masked = substr( $packed, 0, 6 ) . str_repeat( "\0", 10 );
				$res    = inet_ntop( $masked );
				if ( false !== $res ) {
					return $res;
				}
			}
		}
		return '0.0.0.0';
	}

	public static function insert_consent_log( $data ) {
		global $wpdb;
		return $wpdb->insert(
			self::consent_table(),
			array(
				'consent_id'     => sanitize_text_field( $data['consent_id'] ?? wp_generate_uuid4() ),
				'created_at'     => current_time( 'mysql' ),
				'anonymised_ip'  => self::get_anonymised_ip(),
				'action_taken'   => sanitize_text_field( $data['action_taken'] ?? 'custom' ),
				'essential'      => 1,
				'analytics'      => ! empty( $data['analytics'] ) ? 1 : 0,
				'marketing'      => ! empty( $data['marketing'] ) ? 1 : 0,
				'banner_version' => sanitize_text_field( $data['banner_version'] ?? '1.0' ),
				'page_url'       => esc_url_raw( substr( (string) ( $data['page_url'] ?? '' ), 0, 250 ) ),
				'user_agent'     => sanitize_text_field( substr( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 250 ) ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s' )
		);
	}

	public static function insert_form_submission( $data ) {
		global $wpdb;
		$inserted = $wpdb->insert(
			self::forms_table(),
			array(
				'created_at'         => current_time( 'mysql' ),
				'form_name'          => sanitize_text_field( $data['form_name'] ?? '' ),
				'policy_version'     => sanitize_text_field( $data['policy_version'] ?? '2026-11-23' ),
				'anonymised_ip'      => self::get_anonymised_ip(),
				'full_name'          => sanitize_text_field( $data['full_name'] ?? '' ),
				'email'              => sanitize_email( $data['email'] ?? '' ),
				'mobile'             => sanitize_text_field( $data['mobile'] ?? '' ),
				'company'            => sanitize_text_field( $data['company'] ?? '' ),
				'message_text'       => sanitize_textarea_field( $data['message_text'] ?? '' ),
				'notice_shown'       => wp_kses_post( $data['notice_shown'] ?? '' ),
				'required_consent'   => ! empty( $data['required_consent'] ) ? 1 : 0,
				'marketing_consent'  => ! empty( $data['marketing_consent'] ) ? 1 : 0,
				'marketing_channels' => sanitize_text_field( $data['marketing_channels'] ?? '' ),
				'extra_json'         => wp_json_encode( $data['extra'] ?? array() ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);
		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	public static function insert_dpr_request( $data ) {
		global $wpdb;
		$otp      = str_pad( (string) wp_rand( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		$due_date = gmdate( 'Y-m-d H:i:s', time() + ( 30 * DAY_IN_SECONDS ) );

		$ok = $wpdb->insert(
			self::dpr_table(),
			array(
				'ticket_number'        => '',
				'created_at'           => current_time( 'mysql' ),
				'anonymised_ip'        => self::get_anonymised_ip(),
				'full_name'            => sanitize_text_field( $data['full_name'] ?? '' ),
				'email'                => sanitize_email( $data['email'] ?? '' ),
				'mobile'               => sanitize_text_field( $data['mobile'] ?? '' ),
				'requester_role'       => sanitize_text_field( $data['requester_role'] ?? '' ),
				'request_type'         => sanitize_text_field( $data['request_type'] ?? '' ),
				'details'              => sanitize_textarea_field( $data['details'] ?? '' ),
				'client_business_name' => sanitize_text_field( $data['client_business_name'] ?? '' ),
				'nominee_details'      => sanitize_text_field( $data['nominee_details'] ?? '' ),
				'attachment_path'      => esc_url_raw( $data['attachment_path'] ?? '' ),
				'declaration_accepted' => ! empty( $data['declaration_accepted'] ) ? 1 : 0,
				'otp_code'             => $otp,
				'status'               => 'Received',
				'due_date'             => $due_date,
				'notes'                => '',
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
		);

		if ( ! $ok ) {
			return false;
		}

		$id     = (int) $wpdb->insert_id;
		$ticket = 'LMN-DPR-' . str_pad( (string) $id, 4, '0', STR_PAD_LEFT );
		$wpdb->update(
			self::dpr_table(),
			array( 'ticket_number' => $ticket ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		return array(
			'id'            => $id,
			'ticket_number' => $ticket,
			'otp'           => $otp,
			'due_date'      => $due_date,
		);
	}
}
