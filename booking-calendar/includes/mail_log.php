<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
defined('ABSPATH') || die('Access Denied');

/* The log of the e-mails sent by the plugin: who, when, which e-mail and the result. The text of an e-mail is not saved. */
class wpdevart_bc_Mail_Log {

	/* How many days an entry is kept (General Settings), 0 = no log. */
	public static function days() {
		$settings = json_decode((string) get_option('wpdevartec_settings', ''), true);
		return isset($settings['mail_log_days']) && is_numeric($settings['mail_log_days']) ? max(0, (int) $settings['mail_log_days']) : 30;
	}

	/* The table exists after the database update. */
	public static function has_table() {
		return (int) get_option('wpdevart_booking_schema') >= 1 && !get_option('wpdevart_booking_uninstalled');
	}

	public static function add($mail, $sent, $error) {
		global $wpdb;
		if (!self::days() || !self::has_table()) {
			return;
		}
		$wpdb->insert($wpdb->prefix . 'wpdevart_mail_log', array(
			'created' => gmdate('Y-m-d H:i:s'),
			'res_id' => isset($mail['res_id']) ? (int) $mail['res_id'] : 0,
			'type' => self::cut($mail['type'], 64),
			'recipient' => self::cut($mail['to'], 255),
			'subject' => self::cut($mail['subject'], 255),
			'sent' => $sent ? 1 : 0,
			'error' => $sent ? '' : self::cut($error, 500),
		), array('%s', '%d', '%s', '%s', '%s', '%d', '%s'));
		self::clean();
	}

	private static function cut($text, $length) {
		/* a wrong character is replaced; wp_check_invalid_utf8() of older WordPress versions would drop the whole text */
		$text = function_exists('mb_convert_encoding') ? mb_convert_encoding((string) $text, 'UTF-8', 'UTF-8') : wp_check_invalid_utf8((string) $text, true);
		$text = trim(wp_strip_all_tags($text));
		return function_exists('mb_substr') ? mb_substr($text, 0, $length, 'UTF-8') : wp_check_invalid_utf8(substr($text, 0, $length), true);
	}

	/* Deletes the old entries, once a day. */
	private static function clean() {
		global $wpdb;
		if (get_transient('wpdevart_mail_log_clean')) {
			return;
		}
		set_transient('wpdevart_mail_log_clean', 1, DAY_IN_SECONDS);
		$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_mail_log WHERE created < %s', gmdate('Y-m-d H:i:s', time() - self::days() * DAY_IN_SECONDS)));
	}

	/* The names of the e-mails, the same as in Themes > Notifications. */
	public static function type_name($type) {
		$names = array(
			'notify_admin_on_book' => __('New booking, to administrator', 'booking-calendar'),
			'notify_admin_on_approved' => __('Booking approved, to administrator', 'booking-calendar'),
			'notify_admin_paypal' => __('Payment received, to administrator', 'booking-calendar'),
			'notify_user_on_book' => __('New booking, to user', 'booking-calendar'),
			'notify_user_on_approved' => __('Booking approved, to user', 'booking-calendar'),
			'notify_user_canceled' => __('Booking canceled, to user', 'booking-calendar'),
			'notify_user_deleted' => __('Booking rejected or deleted, to user', 'booking-calendar'),
			'notify_user_paypal' => __('Payment received, to user', 'booking-calendar'),
			'notify_user_paypal_failed' => __('Payment failed, to user', 'booking-calendar'),
			'payment_instructions' => __('Payment instructions, to user', 'booking-calendar'),
			'test' => __('Test e-mail', 'booking-calendar'),
		);
		$names = apply_filters('wpdevart_booking_mail_names', $names);
		return isset($names[$type]) ? $names[$type] : $type;
	}
}
