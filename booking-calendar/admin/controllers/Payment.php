<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_ControllerPayments {
	private $model;
	private $theme_option = array();

	/* IPN fields used by the plugin. */
	private static $ipn_keys = array( 'payment_status', 'txn_id', 'parent_txn_id', 'receiver_email', 'business', 'mc_currency', 'mc_gross', 'tax', 'address_country', 'address_state', 'address_city', 'address_street', 'address_zip', 'address_status', 'address_name', 'payer_status', 'payer_email', 'first_name', 'last_name', 'payment_type', 'pending_reason' );

	public function __construct() {
		require_once(WPDEVART_PLUGIN_DIR . "/admin/models/Payment.php");
		$this->model = new wpdevart_bc_ModelPayments();
		/* The settings are loaded from the reservation's calendar in each task, never from the request. */
	}

	public function perform() {
		$task = isset($_GET['task']) ? sanitize_key(wp_unslash($_GET['task'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PayPal IPN/return, see paypal_notify() and paypal_cancel().
		if ($task === 'paypal_notify') {
			$this->paypal_notify();
		} elseif ($task === 'paypal_cancel') {
			$this->paypal_cancel();
		}
	}

	/*
	 * PayPal IPN. The message is accepted only if it is for this reservation's PayPal account and currency,
	 * pays at least the reservation total (plus the tax rate sent to PayPal), uses a transaction that does not
	 * belong to another reservation, and PayPal itself confirms it (VERIFIED).
	 */
	private function paypal_notify() {
		global $wpdb;
		$res_id = isset($_GET['res_id']) ? absint($_GET['res_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PayPal IPN (server-to-server), verified with PayPal below.
		$reservation = $res_id ? $this->model->get_reservation_row($res_id) : null;
		if (empty($reservation)) {
			return;
		}
		$this->theme_option = $this->model->get_calendar_theme_option((int) $reservation['calendar_id']);
		$ipn = array();
		foreach (self::$ipn_keys as $key) {
			if (isset($_POST[$key]) && is_string($_POST[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- PayPal IPN (server-to-server), verified with PayPal below.
				$ipn[$key] = sanitize_text_field(wp_unslash($_POST[$key])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- PayPal IPN (server-to-server), verified with PayPal below.
			}
		}

		$payment_status = isset($ipn['payment_status']) ? $ipn['payment_status'] : '';
		$txn_id = isset($ipn['txn_id']) ? $ipn['txn_id'] : '';
		$parent_txn = isset($ipn['parent_txn_id']) ? $ipn['parent_txn_id'] : '';
		if ($payment_status === '' || $txn_id === '') {
			return;
		}
		/* only authorized, no money was sent: our link never asks for this, somebody has added "paymentaction" to the address of PayPal */
		if ($payment_status === 'Pending' && isset($ipn['pending_reason']) && in_array(strtolower($ipn['pending_reason']), array('authorization', 'order'), true)) {
			return;
		}
		$is_success = in_array($payment_status, array('Completed', 'Pending'), true);

		/* The money must go to this calendar's PayPal account, in this calendar's currency. */
		$merchant = isset($this->theme_option['paypal_email']) ? strtolower(trim($this->theme_option['paypal_email'])) : '';
		$receivers = array();
		foreach (array('receiver_email', 'business') as $key) {
			if (isset($ipn[$key])) {
				$receivers[] = strtolower(trim($ipn[$key]));
			}
		}
		if ($merchant === '' || !in_array($merchant, $receivers, true)) {
			return;
		}
		$currency = (isset($this->theme_option['currency']) && $this->theme_option['currency'] != '') ? strtoupper(trim($this->theme_option['currency'])) : 'USD';
		if (!isset($ipn['mc_currency']) || strtoupper(trim($ipn['mc_currency'])) !== $currency) {
			return;
		}
		if ($is_success) {
			/* Amount: reservation total (full precision) plus the tax rate the plugin sends to PayPal (tax_rate_1). */
			$total = round((float) $wpdb->get_var($wpdb->prepare('SELECT CAST(total_price AS DECIMAL(20,6)) FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id = %d', $res_id)), 2);
			$tax_rate = isset($this->theme_option['tax']) ? wpdevart_bc_Library::price_number($this->theme_option['tax']) : 0;
			$expected = $total + round($total * $tax_rate / 100, 2);
			$paid = (isset($ipn['mc_gross']) && is_numeric($ipn['mc_gross'])) ? (float) $ipn['mc_gross'] : 0;
			$tolerance = in_array($currency, array('HUF', 'JPY', 'TWD'), true) ? 1 : 0.01;
			if ($total <= 0 || ($paid + $tolerance) < $expected) {
				return;
			}
		}
		if (!$this->ipn_transaction_allowed($res_id, $txn_id, $parent_txn, $payment_status, $is_success)) {
			return;
		}

		/* Ask PayPal to confirm the message (raw body, as received). */
		$sandbox = !(isset($this->theme_option["payment_mode"]) && $this->theme_option["payment_mode"] == 'live');
		$verify_url = $sandbox ? 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr' : 'https://ipnpb.paypal.com/cgi-bin/webscr';
		$raw_body = file_get_contents('php://input');
		if (!is_string($raw_body) || $raw_body === '') {
			return;
		}
		$verify = wp_remote_post($verify_url, array(
			'timeout'     => 30,
			'httpversion' => '1.1',
			'headers'     => array('Connection' => 'close', 'Content-Type' => 'application/x-www-form-urlencoded'),
			'body'        => 'cmd=_notify-validate&' . $raw_body,
		));
		if (is_wp_error($verify) || (int) wp_remote_retrieve_response_code($verify) !== 200) {
			wp_die('', '', array('response' => 503)); /* PayPal retries later */
		}
		$response = trim(wp_remote_retrieve_body($verify));
		if ($response !== 'VERIFIED') {
			return;
		}

		/* One IPN at a time: the transaction checks are repeated under the lock, then the payment is written. */
		$lock = 'wpdevart_ipn_' . $wpdb->prefix;
		if (!$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 20)', $lock))) {
			wp_die('', '', array('response' => 503)); /* PayPal retries later */
		}
		if (!$this->ipn_transaction_allowed($res_id, $txn_id, $parent_txn, $payment_status, $is_success)) {
			$wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
			return;
		}

		$date = self::get_now();
		$ip = isset($_SERVER['REMOTE_ADDR']) ? substr(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])), 0, 32) : '';
		$total = isset($ipn['mc_gross']) ? esc_attr($ipn['mc_gross']) : "";
		$tax_value = isset($ipn['tax']) ? esc_attr($ipn['tax']) : "";

		$payment_address = isset($ipn['address_country']) ? "Country: " . esc_attr($ipn['address_country']) . "<br>" : "";
		$payment_address .= isset($ipn['address_state']) ? "State: " . esc_attr($ipn['address_state']) . "<br>" : '';
		$payment_address .= isset($ipn['address_city']) ? "City: " . esc_attr($ipn['address_city']) . "<br>" : '';
		$payment_address .= isset($ipn['address_street']) ? "Street: " . esc_attr($ipn['address_street']) . "<br>" : '';
		$payment_address .= isset($ipn['address_zip']) ? "Zip Code: " . esc_attr($ipn['address_zip']) . "<br>" : '';
		$payment_address .= isset($ipn['address_status']) ? "Address Status: " . esc_attr($ipn['address_status']) . "<br>" : '';
		$payment_address .= isset($ipn['address_name']) ? "Name: " . esc_attr($ipn['address_name']) . "<br>" : '';
		$payment_address = function_exists('mb_substr') ? mb_substr($payment_address, 0, 350) : substr($payment_address, 0, 350); /* column size */
		$paypal_info = "";
		$paypal_info .= isset($ipn['payer_status']) ? "Payer Status - " . esc_attr($ipn['payer_status']) . "<br>" : '';
		$paypal_info .= isset($ipn['payer_email']) ? "Payer Email - " . esc_attr($ipn['payer_email']) . "<br>" : '';
		$paypal_info .= isset($ipn['first_name']) ? "Payer Name - " . esc_attr($ipn['first_name']) : '';
		$paypal_info .= isset($ipn['last_name']) ? " " . esc_attr($ipn['last_name']) . "<br>" : '';
		$paypal_info .= "Transaction - " . esc_attr($txn_id) . "<br>";
		/* keep the original transaction recorded, so it can not be used again after a refund */
		$paypal_info .= ($parent_txn !== '') ? "Parent Transaction - " . esc_attr($parent_txn) . "<br>" : '';
		$paypal_info .= isset($ipn['payment_type']) ? "Payment Type - " . esc_attr($ipn['payment_type']) . "<br>" : '';
		$last = $wpdb->get_row($wpdb->prepare('SELECT pay_id, payment_price FROM ' . $wpdb->prefix . 'wpdevart_payments WHERE res_id=%d', $res_id), ARRAY_A);
		$part = $payment_status == 'Refunded' && isset($ipn['mc_gross']) && $this->is_part($res_id, $txn_id, abs((float) $ipn['mc_gross']), $last ? (float) $last['payment_price'] : 0);

		if ($last) {
			$save_db = $wpdb->update($wpdb->prefix . 'wpdevart_payments', array(
				'payment_price' => $total,
				'tax' => $tax_value,
				'pay_status' => esc_html($payment_status),
				'ip' => $ip,
				'ipn' => $response,
				'payment_address' => $payment_address,
				'payment_info' => $paypal_info,
				'modified_date' => $date
			), array('res_id' => $res_id), array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'));
		} else {
			$save_db = $wpdb->insert($wpdb->prefix . 'wpdevart_payments', array(
				'res_id' => $res_id,
				'payment_price' => $total,
				'tax' => $tax_value,
				'pay_status' => esc_html($payment_status),
				'ip' => $ip,
				'ipn' => $response,
				'payment_address' => $payment_address,
				'payment_info' => $paypal_info,
				'modified_date' => $date
			), array(
				'%d',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s'
			));
		}
		$wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));

		if ($save_db) {
			/* the state of the booking itself: a part that was given back does not change it */
			$states = array('Completed' => 'completed', 'Pending' => 'pending', 'Refunded' => 'refunded', 'Reversed' => 'refunded', 'Canceled_Reversal' => 'completed', 'Failed' => 'failed', 'Denied' => 'failed', 'Expired' => 'failed', 'Voided' => 'failed');
			if (isset($states[$payment_status]) && !$part) {
				$wpdb->update($wpdb->prefix . 'wpdevart_reservations', array('payment_status' => $states[$payment_status]), array('id' => $res_id));
			}
			$payment = array('method' => 'paypal', 'status' => strtolower($payment_status), 'amount' => isset($ipn['mc_gross']) ? (float) $ipn['mc_gross'] : 0, 'currency' => $currency, 'transaction' => $txn_id);
			if ($is_success) {
				/* approves a reservation that is still pending (if the theme says so) and sends the mails */
				wpdevart_bc_Bookings::payment_success($res_id, $payment);
			} else if ($payment_status == 'Failed' || $payment_status == 'Denied' || $payment_status == 'Expired' || $payment_status == 'Voided' || $payment_status == 'Refunded' || $payment_status == 'Processed') {
				wpdevart_bc_Bookings::payment_failed($res_id, $payment);
			}
		}
	}

	/*
	 * Transaction rules of an IPN: a payment transaction pays one reservation once (a pending payment may later
	 * become completed); refunds, reversals, failures... are accepted only for a transaction already recorded
	 * for this reservation.
	 */
	private function ipn_transaction_allowed($res_id, $txn_id, $parent_txn, $payment_status, $is_success) {
		global $wpdb;
		$txn_like = function ($txn) use ($wpdb) {
			return '%' . $wpdb->esc_like('Transaction - ' . esc_attr($txn) . '<br>') . '%';
		};
		$last = $wpdb->get_row($wpdb->prepare('SELECT pay_status, payment_info FROM ' . $wpdb->prefix . 'wpdevart_payments WHERE res_id = %d ORDER BY pay_id DESC LIMIT 1', $res_id), ARRAY_A);
		if ($is_success) {
			$known_here = is_array($last) && strpos((string) $last['payment_info'], 'Transaction - ' . esc_attr($txn_id) . '<br>') !== false;
			if ($known_here) {
				return ($last['pay_status'] === 'Pending' && $payment_status === 'Completed');
			}
			$used = $wpdb->get_var($wpdb->prepare('SELECT pay_id FROM ' . $wpdb->prefix . 'wpdevart_payments WHERE payment_info LIKE %s LIMIT 1', $txn_like($txn_id)));
			return !$used;
		}
		$known = $wpdb->get_var($wpdb->prepare('SELECT pay_id FROM ' . $wpdb->prefix . 'wpdevart_payments WHERE res_id = %d AND (payment_info LIKE %s OR payment_info LIKE %s) LIMIT 1', $res_id, $txn_like($txn_id), $txn_like($parent_txn !== '' ? $parent_txn : $txn_id)));
		if (!$known) {
			return false;
		}
		$refunds = $payment_status === 'Refunded' ? wpdevart_bc_Bookings::meta(wpdevart_bc_Bookings::get($res_id), 'paypal_refunds') : null;
		if (is_array($refunds)) {
			/* the money can be given back in parts, each has its own number */
			return !isset($refunds['parts'][$txn_id]);
		}
		return !(is_array($last) && $last['pay_status'] === $payment_status);
	}

	/*
	 * True if a refund gives back only a part of the money. The table of the payments has only the last message of PayPal, so the
	 * paid sum and all parts are noted in the booking. $paid: what the table had before this message.
	 */
	private function is_part($res_id, $txn_id, $amount, $paid) {
		global $wpdb;
		$refunds = wpdevart_bc_Bookings::meta(wpdevart_bc_Bookings::get($res_id), 'paypal_refunds');
		if (!is_array($refunds)) {
			if ($paid <= 0) {
				$price = (float) $wpdb->get_var($wpdb->prepare('SELECT CAST(total_price AS DECIMAL(20,6)) FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id = %d', $res_id));
				$tax_rate = isset($this->theme_option['tax']) ? wpdevart_bc_Library::price_number($this->theme_option['tax']) : 0;
				$paid = round($price, 2) + round($price * $tax_rate / 100, 2);
			}
			$refunds = array('paid' => $paid, 'parts' => array());
		}
		$refunds['parts'][$txn_id] = $amount;
		wpdevart_bc_Bookings::set_meta($res_id, 'paypal_refunds', $refunds);
		return array_sum($refunds['parts']) < $refunds['paid'] - 0.01;
	}

	/* Return from PayPal after a cancelled payment. The link is signed (see WpdevartPayments::cancel_token()). */
	private function paypal_cancel() {
		global $wpdb;
		$res_id = isset($_GET['res_id']) ? absint($_GET['res_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PayPal return link, verified by the HMAC signature below.
		$sig = isset($_GET['wpdevart_sig']) ? sanitize_text_field(wp_unslash($_GET['wpdevart_sig'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PayPal return link, verified by the HMAC signature below.
		if ($res_id && $sig !== '' && hash_equals(WpdevartPayments::cancel_token($res_id), $sig)) {
			$existing = $wpdb->get_var($wpdb->prepare('SELECT pay_status FROM ' . $wpdb->prefix . 'wpdevart_payments WHERE res_id = %d ORDER BY pay_id DESC LIMIT 1', $res_id));
			if ($existing === null) {
				$wpdb->insert($wpdb->prefix . 'wpdevart_payments', array(
					'res_id' => $res_id,
					'payment_price' => 0,
					'tax' => 0,
					'pay_status' => "cancelled",
					'ip' => '',
					'ipn' => '',
					'payment_address' => '',
					'payment_info' => '',
					'modified_date' => self::get_now()
				), array('%d', '%f', '%f', '%s', '%s', '%s', '%s', '%s', '%s'));
			} elseif (!in_array($existing, array('Completed', 'Pending'), true)) {
				$wpdb->update($wpdb->prefix . 'wpdevart_payments', array('pay_status' => "cancelled"), array('res_id' => $res_id), array('%s'), array('%d'));
			}
		}
		wp_safe_redirect(home_url('/'));
		exit;
	}

	private static function get_now() {
		$now = gmdate('Y-m-d H:i:s');
		$tz_string     = get_option('timezone_string');
		if ($tz_string) {
			try {
				$tz = new DateTimeZone($tz_string);
			} catch (Exception $e) {
				$tz = '';
			}

			if ($tz) {
				$now = new DateTime('now', $tz);
				$now = $now->format('Y-m-d H:i:s');
			}
		}
		return $now;
	}
}
