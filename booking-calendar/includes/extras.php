<?php
defined('ABSPATH') || die('Access Denied');

/*
 * The extras of the booking form. An extra is shown as a drop down list, as + and - buttons or as checkboxes (Extended).
 * The item of a list is saved with the booking as "extra_field1", a ticked checkbox as "extra_field1__field_item2".
 */
class wpdevart_bc_Extras {

	const PART = '__';

	/*
	 * How the extra is shown: '' (drop down list), 'buttons' or 'checkbox'.
	 * 'choose': checkboxes in a version without them; a list that starts with nothing chosen, so nobody pays for an item by accident.
	 */
	public static function view($field) {
		$view = isset($field['view']) && is_string($field['view']) ? $field['view'] : '';
		if ($view === 'checkbox') {
			return apply_filters('wpdevart_booking_extra_view', 'choose', $field);
		}
		return $view === 'buttons' ? $view : '';
	}

	/* "extra_field1__field_item2" => array("extra_field1", "field_item2") */
	public static function split($key) {
		$parts = explode(self::PART, (string) $key, 2);
		return array($parts[0], isset($parts[1]) ? $parts[1] : '');
	}

	/* The items of one extra that are saved with a booking: array(name of the item => saved item). */
	public static function saved($field_name, $extras) {
		$items = array();
		foreach ((array) $extras as $key => $item) {
			list($name, $part) = self::split($key);
			if ($name === (string) $field_name && is_array($item)) {
				$items[$part !== '' ? $part : (isset($item['name']) ? $item['name'] : '')] = $item;
			}
		}
		return $items;
	}

	/* Has the booking ticked items of this extra? */
	public static function has_parts($field_name, $extras) {
		foreach (array_keys((array) $extras) as $key) {
			if (strpos((string) $key, $field_name . self::PART) === 0) {
				return true;
			}
		}
		return false;
	}

	/*
	 * The chosen items of a sent form: array(key in the booking => array(name of the extra, name of the item)).
	 * Several items of one extra are taken only from checkboxes, or when a booking that has them is edited.
	 */
	public static function chosen($posted, $fields, $can_manage = false) {
		$chosen = array();
		foreach ((array) $posted as $key => $value) {
			list($name, $item) = self::split(str_replace('wpdevart_', '', $key));
			if (!isset($fields[$name]) || !is_array($fields[$name])) {
				continue;
			}
			$checkboxes = self::view($fields[$name]) === 'checkbox';
			if ($item === '') {
				$item = (string) $value;
			} elseif ($value !== 'on' || (!$checkboxes && !$can_manage)) {
				continue;
			} else {
				$checkboxes = true;
			}
			if (isset($fields[$name]['items'][$item])) {
				$chosen[$checkboxes ? $name . self::PART . $item : $name] = array($name, $item);
			}
		}
		return $chosen;
	}

	/*
	 * True if nothing is chosen in a list (or + and - buttons) in which every item has a price. The booking form always sends one of them,
	 * so a request without it would only pay less. A list with a free item loses nothing, and checkboxes may stay empty.
	 */
	public static function is_left_out($chosen, $fields) {
		$found = array();
		foreach ($chosen as $names) {
			$found[$names[0]] = true;
		}
		foreach ($fields as $name => $field) {
			if (isset($found[$name]) || !is_array($field) || empty($field['items']) || !is_array($field['items'])) {
				continue;
			}
			$view = self::view($field);
			if ($view === 'checkbox' || ($view === 'choose' && !isset($field['required']))) {
				continue;
			}
			$free = false;
			foreach ($field['items'] as $item) {
				if (!isset($item['operation'], $item['price_percent']) || $item['operation'] !== '+' || wpdevart_bc_Library::price_number($item['price_percent']) <= 0) {
					$free = true;
					break;
				}
			}
			if (!$free) {
				return true;
			}
		}
		return false;
	}

	/* The chosen items as they are saved with the booking. $days: number of days or hours, $count: item count. */
	public static function data($chosen, $fields, $days, $count) {
		$data = array();
		foreach ($chosen as $key => $names) {
			$field = $fields[$names[0]];
			$item = $field['items'][$names[1]];
			$item['price_percent'] = wpdevart_bc_Library::number($item['price_percent']);
			if ($item['price_type'] == 'price') {
				$item['price_percent'] = floatval($item['price_percent']) * (isset($field['independent']) ? 1 : $days) * (isset($field['independent_counts']) ? 1 : $count);
			}
			$data[$key] = $item;
		}
		return $data;
	}

	/* The price (or percent) of a saved item for one place; the booking form multiplies it when the item count changes. */
	public static function unit_price($item, $field, $count) {
		$price = floatval($item['price_percent']);
		if ($item['price_type'] == 'percent' || isset($field['independent_counts'])) {
			return $price;
		}
		return $price / max(1, intval($count));
	}

	/*
	 * The extras of the settings for the extras of a booking: the ticked items are found under their own keys too,
	 * so the lists of extras and the emails show them like other extras. An extra that was deleted after the booking has no name.
	 */
	public static function with_parts($fields, $extras) {
		$fields = (array) $fields;
		$titles = array();
		foreach (array_keys((array) $extras) as $key) {
			list($name, $part) = self::split($key);
			if (!isset($fields[$name])) {
				$fields[$key] = array('label' => '');
			} elseif ($part !== '' && !isset($fields[$key])) {
				$fields[$key] = $fields[$name];
				/* the name of the extra is shown once */
				if (isset($titles[$name])) {
					$fields[$key]['label'] = '';
				}
				$titles[$name] = true;
			}
		}
		return $fields;
	}

	/* True if an edited booking has the same days, hours and item count as before. */
	public static function is_same_stay($own, $check) {
		foreach (array('single_day', 'check_in', 'check_out', 'start_hour', 'end_hour') as $key) {
			if ((string) $own[$key] !== (string) $check[$key]) {
				return false;
			}
		}
		return max(1, intval($own['count_item'])) === max(1, intval($check['count_item']));
	}

	/* The new extras of a booking with the same days and item count: what is still chosen, and extras that were deleted in the settings, stay as they were booked. */
	public static function kept($data, $own, $fields) {
		$data = (array) $data;
		$keys = array();
		foreach ($data as $key => $item) {
			list($name) = self::split($key);
			$keys[$name . self::PART . (isset($item['name']) ? $item['name'] : '')] = $key;
		}
		foreach ((array) json_decode((string) $own['extras'], true) as $key => $item) {
			list($name, $part) = self::split($key);
			$part = $part !== '' ? $part : (isset($item['name']) ? $item['name'] : '');
			if (isset($keys[$name . self::PART . $part])) {
				$data[$keys[$name . self::PART . $part]] = $item;
			} elseif (!isset($fields[$name]['items'][$part]) && !isset($data[$key])) {
				$data[$key] = $item;
			}
		}
		return $data;
	}

	/*
	 * An edited booking with the same days, item count and extras keeps its price,
	 * also when the prices or the extras were changed after the booking.
	 */
	public static function is_same_booking($own, $check, $chosen, $fields) {
		if (!self::is_same_stay($own, $check)
			|| abs(floatval($own['total_price']) - floatval($check['total_price'])) >= 0.01
			|| abs(floatval($own['extras_price']) - floatval($check['extras_price'])) >= 0.01) {
			return false;
		}
		$now = $before = array();
		foreach ($chosen as $names) {
			$now[] = $names[0] . self::PART . $names[1];
		}
		foreach ((array) json_decode((string) $own['extras'], true) as $key => $item) {
			list($name, $part) = self::split($key);
			$part = $part !== '' ? $part : (isset($item['name']) ? $item['name'] : '');
			/* a deleted extra is not in the form any more */
			if (isset($fields[$name]['items'][$part])) {
				$before[] = $name . self::PART . $part;
			}
		}
		sort($now);
		sort($before);
		return $now === $before;
	}
}
