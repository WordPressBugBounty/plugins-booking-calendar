<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
defined('ABSPATH') || die('Access Denied');

/*
 * The form next to the calendar on the Calendars page: price, places and hours of the chosen days.
 *
 * When days are chosen, the form gets their saved values (load). What the user does not change stays as it is on every day,
 * so days with different values, and places that were booked in the meantime, are not overwritten (data).
 */
class wpdevart_bc_Day_Form {

	/* field of the form => key of the saved day, value of a day that was never saved */
	private static $fields = array(
		'days_availability' => array('status', 'available'),
		'number_availability' => array('available', '1'),
		'price' => array('price', ''),
		'marked_price' => array('marked_price', ''),
		'info_users' => array('info_users', ''),
		'info_admin' => array('info_admin', ''),
	);
	/* the same for one hour */
	private static $hour_fields = array(
		'hour_price' => array('price', ''),
		'hours_marked_price' => array('marked_price', ''),
		'hours_availability' => array('status', 'available'),
		'hours_number_availability' => array('available', '1'),
		'hour_info' => array('info_users', ''),
	);

	/* The days from the first to the last one, like 2026-12-31. */
	public static function days($from, $to) {
		$first = strtotime((string) $from);
		$last = strtotime((string) $to);
		if ($first === false) {
			return array();
		}
		$last = $last === false ? $first : $last;
		$start = min($first, $last);
		$days = array();
		for ($i = 0; $i <= min(3700, round(abs($last - $first) / DAY_IN_SECONDS)); $i++) {
			$days[] = gmdate('Y-m-d', $start + $i * DAY_IN_SECONDS);
		}
		return $days;
	}

	/* The saved data of the days: day => data. Without the dates blocked by other sites, they are not the values of the owner. */
	public static function saved($calendar_id, $days) {
		$saved = array();
		if ($days) {
			foreach (wpdevart_bc_Blocked_Days::saved($calendar_id, reset($days), end($days)) as $row) {
				$data = json_decode((string) $row['data'], true);
				$saved[$row['day']] = is_array($data) ? $data : array();
			}
		}
		return $saved;
	}

	/* True if the days of this week day are closed in the theme (Unavailable week days). */
	public static function is_closed($day, $theme) {
		return isset($theme['unavailable_week_days']) && in_array(gmdate('w', strtotime($day)), (array) $theme['unavailable_week_days']);
	}

	public static function has_hours($theme) {
		return isset($theme['hours_enabled']) && $theme['hours_enabled'] == 'on';
	}

	/* The default hours of the theme, like the hours of a saved day. */
	private static function theme_hours($theme) {
		$list = isset($theme['hours']) && is_array($theme['hours']) ? $theme['hours'] : array();
		$hours = array();
		foreach (isset($list['hour_value']) ? (array) $list['hour_value'] : array() as $i => $hour) {
			$hour = wpdevart_bc_Library::hour_name($hour);
			if ($hour === '') {
				continue;
			}
			foreach (self::$hour_fields as $name => $field) {
				$value = isset($list[$name][$i]) ? (string) $list[$name][$i] : '';
				$hours[$hour][$field[0]] = $value === '' ? $field[1] : $value;
			}
		}
		return $hours;
	}

	/* One value of a saved day or hour, as text. */
	private static function value($saved, $field) {
		return isset($saved[$field[0]]) && is_scalar($saved[$field[0]]) && (string) $saved[$field[0]] !== '' ? stripslashes((string) $saved[$field[0]]) : $field[1];
	}

	/* One value of a day. A day saved without hours has other prices and places than a calendar with hours, and the other way round. */
	private static function day_value($saved, $name, $hours) {
		$other = !$hours && !empty($saved['hours_enabled']) && $saved['hours_enabled'] == 'on';
		return self::value($other && in_array($name, array('number_availability', 'price', 'marked_price'), true) ? array() : $saved, self::$fields[$name]);
	}

	/* The hours of a day. The hours of the theme are only for days that were saved without hours, not for a day whose hours were all deleted. */
	private static function day_hours($saved, $theme_hours) {
		$has_hours = isset($saved['hours']) && is_array($saved['hours']) && ($saved['hours'] || (isset($saved['hours_enabled']) && $saved['hours_enabled'] == 'on'));
		return $has_hours ? $saved['hours'] : $theme_hours;
	}

	/*
	 * The values of the chosen days for the form: for all days ('') and for every day of the week ('_monday'...).
	 * 'mixed' names the fields with different values, 'mixed_hours' is true if the days do not have the same hours.
	 */
	public static function load($calendar_id, $from, $to) {
		$theme = wpdevart_bc_Bookings::theme($calendar_id);
		$days = self::days($from, $to);
		$saved = self::saved($calendar_id, $days);
		$groups = array('' => array());
		$closed = array();
		foreach ($days as $day) {
			if (self::is_closed($day, $theme)) {
				$closed[date_i18n('l', strtotime($day))] = true;
				continue;
			}
			$data = isset($saved[$day]) ? $saved[$day] : array();
			$groups[''][] = $data;
			$groups['_' . strtolower(gmdate('l', strtotime($day)))][] = $data;
		}
		$answer = array('groups' => array(), 'notes' => array(), 'saved' => count($saved));
		foreach ($groups as $end => $group) {
			$answer['groups'][$end] = self::common($group ? $group : array(array()), self::has_hours($theme), self::theme_hours($theme));
		}
		if ($closed) {
			/* translators: %s: days of the week, for example "Saturday, Sunday". */
			$answer['notes'][] = sprintf(__('Closed in the theme ("Unavailable week days") and not changed: %s.', 'booking-calendar'), implode(', ', array_keys($closed)));
		}
		$blocked = array();
		$events = wpdevart_bc_Blocked_Days::by_day($calendar_id);
		foreach ($days as $day) {
			if (isset($events[$day])) {
				$blocked[] = date_i18n(get_option('date_format'), strtotime($day));
			}
		}
		if ($blocked) {
			/* translators: %s: dates. */
			$answer['notes'][] = sprintf(__('Blocked by a connected calendar (Calendar Sync): %s. Here you see your own values. They are used again when the date is free there.', 'booking-calendar'), implode(', ', array_slice($blocked, 0, 6)) . (count($blocked) > 6 ? '...' : ''));
		}
		return $answer;
	}

	private static function common($days, $has_hours, $theme_hours) {
		$answer = array('values' => array(), 'mixed' => array(), 'hours' => array(), 'mixed_hours' => false);
		foreach (self::$fields as $name => $field) {
			$found = array();
			foreach ($days as $data) {
				$found[] = self::day_value($data, $name, $has_hours);
			}
			$found = array_values(array_unique($found, SORT_STRING));
			$answer['values'][$name] = count($found) === 1 ? $found[0] : '';
			if (count($found) > 1) {
				$answer['mixed'][] = $name;
			}
		}
		if ($has_hours) {
			$lists = array();
			$first = null;
			foreach ($days as $data) {
				$list = self::day_hours($data, $theme_hours);
				$lists[] = $list;
				if ($first === null && !empty($data['hours'])) {
					$first = $list;
				}
			}
			$first = $first === null ? $lists[0] : $first;
			$names = self::hour_names($first);
			foreach ($lists as $list) {
				$answer['mixed_hours'] = $answer['mixed_hours'] || self::hour_names($list) !== $names;
			}
			foreach (array_keys($first) as $hour) {
				$row = array('hour' => (string) $hour, 'values' => array(), 'mixed' => array());
				foreach (self::$hour_fields as $name => $field) {
					$found = array();
					foreach ($answer['mixed_hours'] ? array($first) : $lists as $list) {
						$found[] = self::value($list[$hour], $field);
					}
					$found = array_values(array_unique($found, SORT_STRING));
					$row['values'][$name] = count($found) === 1 ? $found[0] : '';
					if (count($found) > 1) {
						$row['mixed'][] = $name;
					}
				}
				$answer['hours'][] = $row;
			}
		}
		return $answer;
	}

	private static function hour_names($hours) {
		$names = array_map('strval', array_keys($hours));
		sort($names, SORT_STRING);
		return $names;
	}

	/*
	 * What the form sends, for one day of the week if they have different values: 'values' (typed), 'keep' (not changed),
	 * 'hours' (lines with 'hour', 'from', 'values', 'keep') and 'keep_hours' (every day keeps its hours). Null: this day of the
	 * week was not in the form.
	 * The script of the page sends all of it as one text, because PHP drops the end of a form with more than 1000 fields.
	 */
	public static function read($post, $week_day) {
		$text = isset($post['day_form']) && is_string($post['day_form']) ? json_decode($post['day_form'], true) : null;
		$read = array('values' => array(), 'keep' => array(), 'hours' => array(), 'keep_hours' => false);
		if (is_array($text)) {
			$end = isset($text['type']) && $text['type'] === 'custom' ? '_' . $week_day : '';
			if (!isset($text['groups'][$end]) || !is_array($text['groups'][$end])) {
				return null;
			}
			$group = $text['groups'][$end];
			foreach (array('values', 'keep', 'hours') as $part) {
				$read[$part] = isset($group[$part]) && is_array($group[$part]) ? $group[$part] : array();
			}
			$read['keep_hours'] = !isset($group['hours']) || !empty($group['keep_hours']);
			return $read;
		}
		$end = wpdevart_bc_Library::getData($post, 'selection_type', 'text', 'overall') == 'overall' ? '' : '_' . $week_day;
		foreach (array_keys(self::$fields) as $name) {
			if (isset($post[$name . $end])) {
				$read['values'][$name] = $post[$name . $end];
			}
		}
		$lines = isset($post['day_hours' . $end]) && is_array($post['day_hours' . $end]) ? $post['day_hours' . $end] : array();
		$read['keep_hours'] = !$lines;
		foreach (isset($lines['hour_value']) ? (array) $lines['hour_value'] : array() as $i => $hour) {
			$values = array();
			foreach (array_keys(self::$hour_fields) as $name) {
				$values[$name] = isset($lines[$name][$i]) ? $lines[$name][$i] : '';
			}
			$read['hours'][] = array('hour' => $hour, 'from' => '', 'values' => $values, 'keep' => array());
		}
		return $read;
	}

	/* True if the text with the form did not arrive completely. */
	public static function is_broken($post) {
		return isset($post['day_form']) && (!is_string($post['day_form']) || !is_array(json_decode($post['day_form'], true)));
	}

	/* A typed value, ready to save. */
	private static function clean($name, $value) {
		$value = is_scalar($value) ? (string) $value : '';
		switch ($name) {
			case 'days_availability':
			case 'hours_availability':
				return in_array($value, array('available', 'booked', 'unavailable'), true) ? $value : 'available';
			case 'number_availability':
			case 'hours_number_availability':
				$value = trim($value);
				return $value === '' ? '1' : (string) max(0, wpdevart_bc_Library::places($value));
			case 'hour_info':
				return trim(wp_kses_post($value));
			case 'price':
			case 'marked_price':
			case 'hour_price':
			case 'hours_marked_price':
				return wpdevart_bc_Library::number(sanitize_text_field($value));
		}
		return sanitize_text_field($value);
	}

	/* Without a free place it is booked. New places open a day or an hour that was booked up; what the owner closed stays closed. */
	private static function status($status, $kept, $old_places, $places) {
		if ($status === 'available' && wpdevart_bc_Library::places($places) <= 0) {
			return 'booked';
		}
		return self::open_again($status, $kept, $old_places, $places);
	}

	private static function open_again($status, $kept, $old_places, $places) {
		return $kept && $status === 'booked' && wpdevart_bc_Library::places($old_places) <= 0 && wpdevart_bc_Library::places($places) > 0 ? 'available' : $status;
	}

	/* "Available" was chosen for a day or an hour that is booked up, and the places were not changed: it gets one place. */
	private static function places($places, $places_kept, $status, $status_kept) {
		return $places_kept && !$status_kept && $status === 'available' && wpdevart_bc_Library::places($places) <= 0 ? '1' : $places;
	}

	/* The data of one day to save. $read: see read(), $old: the saved data of the day (an empty array if it has none). */
	public static function data($read, $old, $has_hours, $theme) {
		$values = array();
		foreach (array_keys(self::$fields) as $name) {
			$typed = isset($read['values'][$name]) && !in_array($name, $read['keep'], true);
			$values[$name] = $typed ? self::clean($name, $read['values'][$name]) : self::day_value($old, $name, $has_hours);
		}
		$status_kept = !isset($read['values']['days_availability']) || in_array('days_availability', $read['keep'], true);
		if (!$has_hours) {
			$places_kept = !isset($read['values']['number_availability']) || in_array('number_availability', $read['keep'], true);
			$values['number_availability'] = self::places($values['number_availability'], $places_kept, $values['days_availability'], $status_kept);
			return array(
				'status' => self::status($values['days_availability'], $status_kept, self::day_value($old, 'number_availability', false), $values['number_availability']),
				'available' => $values['number_availability'],
				'info_users' => $values['info_users'],
				'info_admin' => $values['info_admin'],
				'price' => $values['price'],
				'marked_price' => $values['marked_price'],
			);
		}
		$old_hours = self::day_hours($old, self::theme_hours($theme));
		$hours = $read['keep_hours'] ? $old_hours : array();
		foreach ($read['keep_hours'] ? array() : $read['hours'] as $line) {
			$name = isset($line['hour']) ? wpdevart_bc_Library::hour_name($line['hour']) : '';
			if ($name === '') {
				continue;
			}
			$from = isset($line['from']) && is_scalar($line['from']) ? (string) $line['from'] : '';
			$was = $from !== '' && isset($old_hours[$from]) && is_array($old_hours[$from]) ? $old_hours[$from] : array();
			$keep = isset($line['keep']) && is_array($line['keep']) ? $line['keep'] : array();
			$hour = array();
			foreach (self::$hour_fields as $field_name => $field) {
				$typed = isset($line['values'][$field_name]) && !in_array($field_name, $keep, true);
				$hour[$field_name] = $typed ? self::clean($field_name, $line['values'][$field_name]) : self::value($was, $field);
			}
			$status_is_kept = in_array('hours_availability', $keep, true);
			$hour['hours_number_availability'] = self::places($hour['hours_number_availability'], in_array('hours_number_availability', $keep, true), $hour['hours_availability'], $status_is_kept);
			$hours[$name] = array(
				'status' => self::status($hour['hours_availability'], $status_is_kept, self::value($was, self::$hour_fields['hours_number_availability']), $hour['hours_number_availability']),
				'available' => $hour['hours_number_availability'],
				'info_users' => $hour['hour_info'],
				'price' => $hour['hour_price'],
				'marked_price' => $hour['hours_marked_price'],
			);
		}
		$places = 0;
		foreach ($hours as $hour) {
			$places += isset($hour['status'], $hour['available']) && $hour['status'] == 'available' ? wpdevart_bc_Library::places($hour['available']) : 0;
		}
		return array(
			'status' => self::open_again($values['days_availability'], $status_kept, isset($old['available']) ? $old['available'] : 1, $places),
			'available' => $places,
			'info_users' => $values['info_users'],
			'info_admin' => $values['info_admin'],
			'price' => 'hours_price',
			'marked_price' => 'hours_marked_price',
			'hours_enabled' => 'on',
			'hours_interval_enabled' => isset($theme['hours_interval_enabled']) && $theme['hours_interval_enabled'] == 'on' ? 'on' : '',
			'hours' => $hours,
		);
	}
}
