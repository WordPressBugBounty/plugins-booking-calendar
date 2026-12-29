<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
defined('ABSPATH') || die('Access Denied');

/*
 * Dates blocked by the calendars of other sites (Airbnb, Booking.com, Google...). The Extended version reads those
 * calendars; every version respects the dates that were read, so a change of the version can not cause a double booking.
 * The days of the calendar (table wpdevart_dates) are never changed: the blocked dates are laid over them when they are read.
 *
 * Developer hook:
 *   wpdevart_booking_days ($rows, $calendar_id, $from, $to)  the days of a calendar as a guest can book them; every row has 'day' and 'data' (JSON).
 *   $from and $to are empty when all days are read.
 */
class wpdevart_bc_Blocked_Days {

	private static $events = array();
	private static $edited = null;

	/* The tables exist after the database update. */
	public static function has_table() {
		return (int) get_option('wpdevart_booking_schema') >= 3 && !get_option('wpdevart_booking_uninstalled');
	}

	/*
	 * The saved days of a calendar (all, or from - to), without the blocked dates. The only key of the table is unique_id = "calendar_day":
	 * a search by calendar_id and day reads the whole table, that is slow on a site with years of days and with one search for every day of a month.
	 */
	public static function saved($calendar_id, $from = '', $to = '') {
		global $wpdb;
		$calendar_id = (int) $calendar_id;
		if ($from !== '') {
			return (array) $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_dates WHERE unique_id BETWEEN %s AND %s AND calendar_id=%d ORDER BY unique_id', $calendar_id . '_' . $from, $calendar_id . '_' . $to, $calendar_id), ARRAY_A);
		}
		return (array) $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_dates WHERE calendar_id=%d', $calendar_id), ARRAY_A);
	}

	/* The days of a calendar (all, or from - to) with the blocked dates. */
	public static function rows($calendar_id, $from = '', $to = '') {
		return self::apply(self::without_edited(self::saved($calendar_id, $from, $to), $calendar_id), $calendar_id, 0, $from, $to);
	}

	/* The owner edits an approved booking: its own places are free, so its days can be chosen again, for example with one day more. */
	public static function edit($booking) {
		self::$edited = null;
		if (is_array($booking) && $booking['status'] === 'approved') {
			$theme = wpdevart_bc_Bookings::theme($booking['calendar_id']);
			$booking['days'] = wpdevart_bc_Library::booking_days($booking, isset($theme['price_for_night']) && $theme['price_for_night'] == 'on');
			self::$edited = $booking;
		}
	}

	private static function without_edited($rows, $calendar_id) {
		$booking = self::$edited;
		if ($booking && (int) $booking['calendar_id'] === (int) $calendar_id) {
			foreach ((array) $rows as $key => $row) {
				$data = in_array($row['day'], $booking['days'], true) ? json_decode((string) $row['data'], true) : null;
				if (is_array($data)) {
					$rows[$key]['data'] = wp_json_encode(wpdevart_bc_Library::change_day($data, max(1, (int) $booking['count_item']), $booking['start_hour'], $booking['end_hour']));
				}
			}
		}
		return $rows;
	}

	/* The data (JSON) of one day, '' if the day is not in the calendar. */
	public static function day($calendar_id, $day) {
		$rows = $day ? self::rows($calendar_id, $day, $day) : array();
		$row = reset($rows);
		return $row ? $row['data'] : '';
	}

	/* Lays the blocked dates over the days. $skip_feed: without the dates of this connection. */
	public static function apply($rows, $calendar_id, $skip_feed = 0, $from = '', $to = '') {
		$rows = is_array($rows) ? $rows : array();
		$events = $rows ? self::by_day($calendar_id) : array();
		if ($events) {
			$show_source = is_admin() && wpdevart_bc_Library::can_manage_reservations();
			foreach ($rows as $key => $row) {
				if (!isset($events[$row['day']])) {
					continue;
				}
				$data = json_decode((string) $row['data'], true);
				if (!is_array($data)) {
					continue;
				}
				foreach ($events[$row['day']] as $event) {
					if ((int) $event['feed_id'] === (int) $skip_feed) {
						continue;
					}
					$data = self::block($data, $row['day'], $event);
					if ($show_source) {
						$source = $event['name'] . ($event['summary'] !== '' ? ': ' . $event['summary'] : '');
						$data['info_admin'] = isset($data['info_admin']) && $data['info_admin'] !== '' ? $data['info_admin'] . ' | ' . $source : $source;
					}
				}
				$rows[$key]['data'] = wp_json_encode($data);
			}
		}
		return (array) apply_filters('wpdevart_booking_days', $rows, $calendar_id, $from, $to);
	}

	/* The blocked dates of a calendar: day => events that touch it. */
	public static function by_day($calendar_id) {
		global $wpdb;
		$calendar_id = (int) $calendar_id;
		if (isset(self::$events[$calendar_id])) {
			return self::$events[$calendar_id];
		}
		$days = array();
		$rows = self::has_table() ? $wpdb->get_results($wpdb->prepare('SELECT e.*, f.name, f.places FROM ' . $wpdb->prefix . 'wpdevart_ical_events e INNER JOIN ' . $wpdb->prefix . 'wpdevart_ical_feeds f ON f.id=e.feed_id WHERE e.calendar_id=%d AND e.ends > %s ORDER BY e.starts', $calendar_id, gmdate('Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS)), ARRAY_A) : array();
		$nights = null;
		foreach ((array) $rows as $event) {
			if ($nights === null) {
				$theme = wpdevart_bc_Bookings::theme($calendar_id);
				$nights = isset($theme['price_for_night']) && $theme['price_for_night'] == 'on';
			}
			foreach (self::event_days($event, $nights) as $day) {
				$days[$day][] = $event;
			}
		}
		self::$events[$calendar_id] = $days;
		return $days;
	}

	/*
	 * The days an event uses. The end of an all-day event is the first free day. An event with hours also uses its last day,
	 * except when the calendar is booked by nights: then it is the day of departure.
	 */
	public static function event_days($event, $nights) {
		$first = strtotime(substr($event['starts'], 0, 10));
		$last = strtotime(substr($event['ends'], 0, 10));
		if ($first === false || $last === false) {
			return array();
		}
		if ($last > $first && ((int) $event['all_day'] || $nights || substr($event['ends'], 11, 5) === '00:00')) {
			$last -= DAY_IN_SECONDS;
		}
		$days = array();
		for ($time = $first; $time <= $last && count($days) < 1500; $time += DAY_IN_SECONDS) {
			$days[] = gmdate('Y-m-d', $time);
		}
		return $days;
	}

	/* The data of a day after an event took its place. Only what is open can be blocked. */
	private static function block($data, $day, $event) {
		if (!isset($data['status']) || $data['status'] !== 'available') {
			return $data;
		}
		if (empty($data['hours_enabled']) || $data['hours_enabled'] !== 'on' || empty($data['hours']) || !is_array($data['hours'])) {
			return wpdevart_bc_Library::change_day($data, -self::places($data, $event));
		}
		$midnight = strtotime($day);
		$from = (strtotime($event['starts']) - $midnight) / 60;
		$to = (strtotime($event['ends']) - $midnight) / 60;
		$times = self::hour_times(array_keys($data['hours']));
		foreach ($data['hours'] as $key => $hour) {
			if ((string) $key === '' || !isset($hour['status']) || $hour['status'] !== 'available') {
				continue;
			}
			/* an hour that can not be read as a time is blocked too: better than a double booking */
			if ((int) $event['all_day'] || !$times[$key] || ($times[$key][0] < $to && $times[$key][1] > $from)) {
				$data = wpdevart_bc_Library::change_day($data, -self::places($hour, $event), $key);
			}
		}
		return $data;
	}

	/* How many places an event takes: one, or all that are left. */
	private static function places($item, $event) {
		return $event['places'] === 'all' && isset($item['available']) ? max(1, wpdevart_bc_Library::places($item['available'])) : 1;
	}

	/*
	 * The hours of a day as array(first minute, last minute), null for a text that is not a time. Hours are written by the
	 * owner: "10:00-11:00", "10:00", "9 am - 10 am", "11 - 1 pm", "10:00-11:00 Uhr", "10:30 Yoga". An hour without an end lasts
	 * until the next one, the last one 60 minutes. The order of the names counts: "1:00" after "12:00" is in the afternoon.
	 */
	public static function hour_times($names) {
		$read = array();
		foreach ($names as $name) {
			$read[$name] = self::read_hour((string) $name);
		}
		$without_pm = self::is_without_pm($read);
		$times = array();
		$open = null;
		$noon = false;
		$end = 0;
		foreach ($read as $name => $m) {
			$times[$name] = null;
			if (!$m) {
				continue;
			}
			$from = self::minutes($m[1], $m[2], $m[3] !== '' ? $m[3] : $m[6]);
			if ($m[4] !== '' && $m[3] === '' && $m[6] !== '' && $from >= self::minutes($m[4], $m[5], $m[6])) {
				/* "11:00 - 1:00 pm" starts in the morning, "10 - 2 am" in the evening */
				$from = ($from + 720) % 1440;
			}
			if ($without_pm && $noon && ($from < 420 || ($from < 720 && $from + 720 >= $end && $from + 720 <= $end + 120))) {
				/* "1:00" is 13:00, and "7:00" after "5:00-6:00" is 19:00 */
				$from += 720;
			}
			if ($open !== null && $from > $times[$open][0]) {
				$times[$open][1] = $from;
			}
			$open = null;
			if ($m[4] === '') {
				$end = $from + 60;
				$open = $name;
			} else {
				$end = self::minutes($m[4], $m[5], $m[6]);
				while ($end <= $from) {
					$end += $without_pm ? 720 : 1440;
				}
			}
			$times[$name] = array($from, $end);
			$noon = $noon || $from >= 660 || $end >= 720;
		}
		return $times;
	}

	/* The parts of the name of an hour: array(1 => hour, minute, am or pm, and the same for the end), null if it is not a time. */
	private static function read_hour($name) {
		$time = '(\d{1,2})(?:[:.h](\d{2})?)?\s*(am|pm)?';
		$to = '\s*(?:-|\x{2013}|\x{2014}|to|till?|until|bis|tot|do|al?|\x{e0}s?|\x{434}\x{43e})\s*';
		/* "a.m." is am. "Uhr" says nothing, "hours" only after the minutes: "2 hours" is not a time, but how long it lasts. */
		$text = (string) preg_replace(array('/\b([ap])\s?\.\s?m\b\.?/iu', '/(?<=\d|\s)uhr\b\.?/iu', '/(?<=[:.h]\d{2})\s?(?:hr?s?|hours?)\b\.?/iu'), array('$1m', ' ', ' '), $name);
		if (!preg_match('/^\s*' . $time . '\s*$/iu', $text, $m) && !preg_match('/^\s*' . $time . $to . $time . '\s*$/iu', $text, $m)) {
			/* inside another text: "10:30 Yoga", "Morning tour 10:00-12:00" */
			$time = '(?<!\d)(\d{1,2})[:.h](\d{2})(?!\d)\s*(am\b|pm\b)?';
			$count = preg_match_all('/' . $time . '/iu', $text);
			if (!in_array($count, array(1, 2), true) || !preg_match('/' . $time . ($count === 2 ? $to . $time : '') . '/iu', $text, $m)) {
				return null;
			}
			/* "Yoga 10.50" can be a price, and nobody knows if "Afternoon 1:00" is in the night */
			$is_price = strpos($m[0], '.') !== false && stripos($name, 'uhr') === false && strpos(ltrim($text), $m[0]) !== 0;
			if ($count === 1 && ($is_price || ($m[1][0] !== '0' && (int) $m[1] < 7 && empty($m[3])))) {
				return null;
			}
		}
		$m += array_fill(0, 7, '');
		if ((int) $m[1] > 24 || (int) $m[4] > 24 || (int) $m[2] > 59 || (int) $m[5] > 59) {
			return null;
		}
		/* "14h" is a time in France, "2h" and "1h30" are how long it lasts */
		return $m[4] === '' && (int) $m[1] < 6 && preg_match('/\dh/i', $m[0]) ? null : $m;
	}

	/*
	 * True if the hours of the afternoon are written without pm: "11:00-12:00", "12:00-1:00", "1:00-2:00". A name with am or pm,
	 * with an hour after 12 or with a zero in front ("09:00") shows that the times are complete.
	 */
	private static function is_without_pm($read) {
		$noon = false;
		$without_pm = false;
		foreach (array_filter($read) as $m) {
			foreach (array(1, 4) as $i) {
				if ($m[$i] !== '' && ($m[$i + 2] !== '' || (int) $m[$i] > 12 || $m[$i][0] === '0')) {
					return false;
				}
			}
			$over_noon = $m[4] !== '' && (int) $m[4] < (int) $m[1];
			$without_pm = $without_pm || $over_noon || ($noon && (int) $m[1] < 7);
			$noon = $noon || $over_noon || (int) $m[1] >= 11 || (int) $m[4] === 12;
		}
		return $without_pm;
	}

	/* The names of all hours of a day. */
	public static function hour_names($calendar_id, $day) {
		global $wpdb;
		$data = json_decode((string) $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_dates WHERE unique_id=%s', (int) $calendar_id . '_' . $day)), true);
		return isset($data['hours']) && is_array($data['hours']) ? array_map('strval', array_keys($data['hours'])) : array();
	}

	private static function minutes($hour, $minute, $half) {
		$hour = (int) $hour;
		if ($half !== '') {
			$hour = $hour % 12 + (strtolower($half) === 'pm' ? 12 : 0);
		}
		return $hour * 60 + (int) $minute;
	}

	/* After the blocked dates were changed. */
	public static function flush() {
		self::$events = array();
	}

	/* A deleted calendar has no connections. */
	public static function forget_calendar($calendar_id) {
		global $wpdb;
		if (self::has_table()) {
			$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_ical_events WHERE calendar_id=%d', $calendar_id));
			$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_ical_feeds WHERE calendar_id=%d', $calendar_id));
			self::flush();
		}
	}

	/* The connections that still block dates: name, calendar, number of dates and the time they were read (for the versions without sync). */
	public static function imported() {
		global $wpdb;
		if (!self::has_table()) {
			return array();
		}
		$rows = $wpdb->get_results($wpdb->prepare('SELECT f.id, f.name, f.calendar_id, f.last_ok, c.title, COUNT(e.id) AS total FROM ' . $wpdb->prefix . 'wpdevart_ical_feeds f INNER JOIN ' . $wpdb->prefix . 'wpdevart_ical_events e ON e.feed_id=f.id LEFT JOIN ' . $wpdb->prefix . 'wpdevart_calendars c ON c.id=f.calendar_id WHERE e.ends > %s GROUP BY f.id, f.name, f.calendar_id, f.last_ok, c.title ORDER BY f.calendar_id, f.id', gmdate('Y-m-d H:i:s', time() - DAY_IN_SECONDS)), ARRAY_A);
		return array_values(array_filter((array) $rows, array(__CLASS__, 'can_edit')));
	}

	/* True if the user may change the calendar of this connection. */
	public static function can_edit($row) {
		return wpdevart_bc_Library::can_edit_item('wpdevart_calendars', (int) $row['calendar_id'], 'calendar_page');
	}

	/* Frees the dates of a connection. The connection itself stays. */
	public static function free_dates($feed_id) {
		global $wpdb;
		$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_ical_events WHERE feed_id=%d', $feed_id));
		self::flush();
	}
}
