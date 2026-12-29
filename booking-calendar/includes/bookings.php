<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
defined('ABSPATH') || die('Access Denied');

/*
 * Changes of bookings. The Reservations page, the booking form and the payments all use this class, so the
 * calendar, the mails and the developer hooks follow every change in the same way.
 *
 * Developer hooks (the booking is the row of the reservations table as an array):
 *   wpdevart_booking_created         ($id, $booking)
 *   wpdevart_booking_updated         ($id, $booking, $old_booking)
 *   wpdevart_booking_approved        ($id, $booking, $old_status)
 *   wpdevart_booking_canceled        ($id, $booking, $old_status)
 *   wpdevart_booking_rejected        ($id, $booking, $old_status)
 *   wpdevart_booking_status_changed  ($id, $booking, $old_status)
 *   wpdevart_booking_deleted         ($id, $booking)
 *   wpdevart_booking_paid            ($id, $booking, $payment)
 *   wpdevart_booking_payment_status  ($id, $booking, $old_payment_status), selected on the Reservations page
 *   wpdevart_booking_payment_failed  ($id, $booking, $payment)
 *   wpdevart_booking_refunded        ($id, $booking, $payment)
 */
class wpdevart_bc_Bookings {

	/* The row of a booking, null if it does not exist. */
	public static function get($id) {
		global $wpdb;
		return self::exact_price($wpdb->get_row($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $id), ARRAY_A), $id);
	}

	/* The database shows only six digits of a price (12345.67 is read as 12345.7): reads the big prices of a booking with all digits. */
	public static function exact_price($row, $id) {
		global $wpdb;
		$keys = array('price', 'total_price', 'extras_price');
		$big = false;
		foreach ($keys as $key) {
			$value = is_array($row) ? (isset($row[$key]) ? $row[$key] : 0) : (isset($row->$key) ? $row->$key : 0);
			$big = $big || abs((float) $value) > 9999;
		}
		$exact = $big ? $wpdb->get_row($wpdb->prepare('SELECT CAST(price AS DECIMAL(20,4)) AS price, CAST(total_price AS DECIMAL(20,4)) AS total_price, CAST(extras_price AS DECIMAL(20,4)) AS extras_price FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $id), ARRAY_A) : null;
		foreach ($exact ? $keys : array() as $key) {
			if (abs((float) $exact[$key]) <= 9999) {
				continue;
			}
			$value = (string) round((float) $exact[$key], 2);
			if (is_array($row)) {
				$row[$key] = $value;
			} else {
				$row->$key = $value;
			}
		}
		return $row;
	}

	/* A note about a booking (column meta), null if there is none: 'link_mailed' (time of the e-mail with the payment link), 'canceled' (array: by, time, back, by_hand). */
	public static function meta($booking, $key) {
		$meta = isset($booking['meta']) ? json_decode((string) $booking['meta'], true) : null;
		return is_array($meta) && isset($meta[$key]) ? $meta[$key] : null;
	}

	public static function set_meta($id, $key, $value) {
		global $wpdb;
		$booking = (int) get_option('wpdevart_booking_schema') >= 4 ? self::get($id) : null;
		if ($booking) {
			$meta = isset($booking['meta']) ? json_decode((string) $booking['meta'], true) : null;
			$meta = array($key => $value) + (is_array($meta) ? $meta : array());
			$wpdb->update($wpdb->prefix . 'wpdevart_reservations', array('meta' => wp_json_encode($meta)), array('id' => $id));
		}
	}

	/* The state of the payment. Older versions wrote a PayPal payment only into the table of the payments. */
	public static function payment_status($booking) {
		global $wpdb;
		$status = isset($booking['payment_status']) ? strtolower((string) $booking['payment_status']) : '';
		if (($status === '' || $status === 'pending') && !empty($booking['id'])) {
			$paid = strtolower((string) $wpdb->get_var($wpdb->prepare('SELECT pay_status FROM ' . $wpdb->prefix . 'wpdevart_payments WHERE res_id=%d ORDER BY pay_id DESC LIMIT 1', $booking['id'])));
			if ($paid === 'completed' || $paid === 'refunded') {
				return $paid;
			}
		}
		return $status;
	}

	/*
	 * The payment of a booking in a few words, '' if there is none. The payments themselves are only in the Extended version,
	 * but every version shows what was paid.
	 */
	public static function payment_text($booking) {
		global $wpdb;
		$status = self::payment_status($booking);
		if ($status === '') {
			return '';
		}
		$names = array(
			'pending' => __('Not paid', 'booking-calendar'),
			'completed' => __('Paid', 'booking-calendar'),
			'partially' => __('Part paid', 'booking-calendar'),
			'refunded' => __('Refunded', 'booking-calendar'),
			'failed' => __('Failed', 'booking-calendar'),
			'canceled' => __('Canceled', 'booking-calendar'),
		);
		$text = isset($names[$status]) ? $names[$status] : ucfirst($status);
		$sums = (int) get_option('wpdevart_booking_schema') >= 2 ? $wpdb->get_results($wpdb->prepare('SELECT currency, SUM(amount) AS paid, SUM(refunded) AS refunded FROM ' . $wpdb->prefix . "wpdevart_transactions WHERE res_id=%d AND status IN ('completed', 'partially', 'refunded') GROUP BY currency", $booking['id']), ARRAY_A) : array();
		foreach ($sums as $sum) {
			$text .= ', ' . (float) $sum['paid'] . ' ' . $sum['currency'];
			if ($sum['refunded'] > 0) {
				/* translators: %s: amount of money. */
				$text .= ' (' . sprintf(__('refunded: %s', 'booking-calendar'), (float) $sum['refunded'] . ' ' . $sum['currency']) . ')';
			}
		}
		return $text;
	}

	/* "Canceled by the guest" with the date, '' if the guest did not cancel. */
	public static function canceled_text($booking) {
		$canceled = self::meta($booking, 'canceled');
		if (!is_array($canceled) || !isset($canceled['by'], $canceled['time']) || $canceled['by'] !== 'guest' || $booking['status'] !== 'canceled') {
			return '';
		}
		/* translators: %s: date. */
		return sprintf(__('Canceled by the guest on %s', 'booking-calendar'), get_date_from_gmt($canceled['time'], get_option('date_format') . ' ' . get_option('time_format')));
	}

	/* Developer hook: the settings (theme) of a calendar before they are used. */
	public static function theme_options($theme, $calendar_id) {
		return (array) apply_filters('wpdevart_booking_theme_options', is_array($theme) ? $theme : array(), (int) $calendar_id);
	}

	/* The theme options of a calendar. */
	public static function theme($calendar_id) {
		global $wpdb;
		$value = $wpdb->get_var($wpdb->prepare('SELECT t.value FROM ' . $wpdb->prefix . 'wpdevart_themes t INNER JOIN ' . $wpdb->prefix . 'wpdevart_calendars c ON c.theme_id=t.id WHERE c.id=%d', $calendar_id));
		$theme = $value ? json_decode((string) $value, true) : array();
		return self::theme_options($theme, $calendar_id);
	}

	public static function event($event, $booking, $extra = null) {
		do_action('wpdevart_booking_' . $event, (int) $booking['id'], $booking, $extra);
	}

	private static function status_events($booking, $old_status) {
		self::event($booking['status'], $booking, $old_status);
		self::event('status_changed', $booking, $old_status);
	}

	/* Takes the places of a booking out of the calendar or gives them back. */
	public static function places($booking, $take) {
		$theme = self::theme($booking['calendar_id']);
		$nights = isset($theme['price_for_night']) && $theme['price_for_night'] == 'on';
		wpdevart_bc_Library::change_availability($booking['calendar_id'], $booking, $take, $nights);
	}

	/* True while a waiting booking can still get its places. */
	public static function has_places($booking, $theme) {
		if ($booking['status'] == 'approved') {
			return true;
		}
		$need = max(1, (int) $booking['count_item']);
		foreach (wpdevart_bc_Library::booking_days($booking, isset($theme['price_for_night']) && $theme['price_for_night'] == 'on') as $day) {
			$data = json_decode(wpdevart_bc_Blocked_Days::day((int) $booking['calendar_id'], $day), true);
			if (!is_array($data)) {
				continue;
			}
			$places = array($data);
			if ((string) $booking['start_hour'] !== '' && !empty($data['hours'])) {
				$places = array();
				$inside = false;
				foreach ($data['hours'] as $hour => $info) {
					$inside = $inside || (string) $hour === (string) $booking['start_hour'];
					if ($inside) {
						$places[] = $info;
					}
					if ((string) $booking['end_hour'] === '' || (string) $hour === (string) $booking['end_hour']) {
						$inside = false;
					}
				}
			}
			foreach ($places as $place) {
				if (isset($place['available']) && $place['available'] !== '' && wpdevart_bc_Library::places($place['available']) < $need) {
					return false;
				}
			}
		}
		return true;
	}

	private static function mail($booking, $from, $type) {
		$lib = new wpdevart_bc_Library();
		return $lib->send_mail($booking, $from, self::theme($booking['calendar_id']), $type);
	}

	/*
	 * A new booking was saved. The form has already taken the places and sent the mails.
	 */
	public static function created($id) {
		$booking = self::get($id);
		if (!$booking) {
			return;
		}
		self::event('created', $booking);
		if ($booking['status'] == 'approved') {
			self::status_events($booking, '');
		}
	}

	/*
	 * Sets the status. The calendar, the mails and the hooks follow only when the status really changes, so a second
	 * click or a second message of a payment service does not book the same places again.
	 * $from: only a booking with one of these statuses; $read: also marks it as read.
	 * Returns the results of the mails, or false if nothing was changed.
	 */
	public static function set_status($id, $status, $from = array(), $read = true) {
		$old = self::write_status($id, $status, $from, $read);
		if (!$old) {
			return false;
		}
		$booking = self::get($id);
		$sent = self::mail($booking, 'reservation', $status);
		self::status_events($booking, $old['status']);
		return $sent;
	}

	/* Writes the status and changes the calendar. Returns the old row, or false if nothing was changed. */
	private static function write_status($id, $status, $from, $read) {
		global $wpdb;
		$old = self::get($id);
		if (!$old || $old['status'] === $status || ($from && !in_array($old['status'], $from, true))) {
			return false;
		}
		if ($read) {
			$changed = $wpdb->query($wpdb->prepare('UPDATE ' . $wpdb->prefix . 'wpdevart_reservations SET status=%s, is_new=0 WHERE id=%d AND status=%s', $status, $id, $old['status']));
		} else {
			$changed = $wpdb->query($wpdb->prepare('UPDATE ' . $wpdb->prefix . 'wpdevart_reservations SET status=%s WHERE id=%d AND status=%s', $status, $id, $old['status']));
		}
		if (!$changed) {
			return false;
		}
		if ($status == 'approved') {
			self::places($old, true);
		} elseif ($old['status'] == 'approved') {
			self::places($old, false);
		}
		return $old;
	}

	/* Deletes a booking. Returns the results of the mails, or false if there is no such booking. */
	public static function delete($id) {
		global $wpdb;
		$booking = self::get($id);
		if (!$booking || !$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $id))) {
			return false;
		}
		if ($booking['status'] == 'approved') {
			self::places($booking, false);
		}
		$sent = $booking['status'] != 'rejected' ? self::mail($booking, 'reservation', 'deleted') : array();
		self::event('deleted', $booking);
		return $sent;
	}

	/* Approves a paid booking if its places are still free; if not, the owner gets an e-mail. Returns the old row or false. */
	private static function approve_paid($booking, $theme) {
		$old = false;
		$lock = 'calendar' . (int) $booking['calendar_id'];
		wpdevart_bc_Library::lock($lock, true);
		$free = self::has_places($booking, $theme);
		if ($free) {
			$old = self::write_status($booking['id'], 'approved', array('pending'), false);
		}
		wpdevart_bc_Library::lock($lock, false);
		if (!$free) {
			$lib = new wpdevart_bc_Library();
			/* translators: [ID] is replaced by the number of the booking. */
			$lib->send_owner_mail('paid_no_places', $booking, $theme, __('Booking [ID] is paid, but its days are full', 'booking-calendar'), '<p>' . esc_html__('A guest has paid for a booking, but in the meantime somebody else has booked the last free places. The booking was not approved. Please contact the guest.', 'booking-calendar') . '</p>');
		}
		return $old;
	}

	/*
	 * A payment was received and saved. Approves a pending booking if the theme says so, then sends the mails.
	 * $payment: method, status (pending or completed), amount, currency, transaction.
	 */
	public static function payment_success($id, $payment) {
		$booking = self::get($id);
		if (!$booking) {
			return;
		}
		$theme = self::theme($booking['calendar_id']);
		$old = false;
		if (isset($theme['enable_psuccess_approval']) && $theme['enable_psuccess_approval'] == 'on' && $booking['status'] == 'pending') {
			$old = self::approve_paid($booking, $theme);
		}
		$booking = self::get($id);
		self::mail($booking, 'payment', 'completed');
		if ($old) {
			self::mail($booking, 'reservation', 'approved');
		}
		/* a payment can stay pending for days; the hook waits for the money */
		if ($payment['status'] !== 'pending') {
			self::event('paid', $booking, $payment);
		}
		if ($old) {
			self::status_events($booking, $old['status']);
		}
	}

	/* A payment failed or was given back. */
	public static function payment_failed($id, $payment) {
		$booking = self::get($id);
		if (!$booking) {
			return;
		}
		self::mail($booking, 'payment', 'failed');
		self::event('payment_failed', $booking, $payment);
	}
}
