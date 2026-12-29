<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevartCeck {
	
	private $theme;
	private $data;
	private $day_count;
	private $hour_count;
	private $hour = false;
	private $multiple = false;
	private $max_available = false;
	/* a booked day or hour is not open in the calendar (status other than 'available') */
	private $closed = false;
	/* the prices as they were counted here */
	public $counted = array('price' => 0, 'extras_price' => 0, 'total_price' => 0);

	public function __construct($theme, $data) {
		$this->theme = $theme;
		$this->data = $data;
	}

	public function check_price() {

		$data = $this->data;
		$price = 0;
		/* a calendar with hours is booked by hours */
		if (isset($this->theme['hours_enabled']) && $this->theme['hours_enabled'] == 'on' && (string) $data['start_hour'] === '') {
			return false;
		}
		/* a booking from the booking form: a range of hours has a last hour, or its minimum could not be checked */
		if (!empty($data['public']) && isset($this->theme['hours_enabled'], $this->theme['type_hours_selection']) && $this->theme['hours_enabled'] == 'on'
			&& $this->theme['type_hours_selection'] == 'multiple_hours' && (string) $data['end_hour'] === '') {
			return false;
		}
		/* a booking from the booking form: no date in the past, and the minimum and maximum stay of the form */
		if (!empty($data['public']) && !self::check_dates($this->theme, $data)) {
			return false;
		}
		$main_price = $this->get_main_price();
		/* a booking from the booking form: only days and hours that are open in the calendar */
		if (!empty($data['public']) && $this->closed) {
			return false;
		}

		/* the item count is always checked against the availability */
		$count_item = max(1, intval($data['count_item']));
		if (!isset($data['kept_price']) && $count_item > $this->max_available){
			return false;
		}
		/* a booking from the booking form: the minimum and maximum item count, as the form offers them */
		if (!empty($data['public']) && isset($this->theme['enable_number_items']) && $this->theme['enable_number_items'] == 'on') {
			$min_item = isset($this->theme['min_item']) ? intval($this->theme['min_item']) : 0;
			$max_item = isset($this->theme['max_item']) ? intval($this->theme['max_item']) : 0;
			if ($count_item < $min_item || ($max_item > 0 && $count_item > $max_item)) {
				return false;
			}
		}
		/* a booking from the booking form: the minimum and maximum number of hours of the form (for a range of hours) */
		if (!empty($data['public']) && $this->hour && $this->multiple) {
			$min_hour = (isset($this->theme['min_hours']) && $this->theme['min_hours'] != '') ? intval($this->theme['min_hours']) : 1;
			$max_hour = (isset($this->theme['max_hours']) && $this->theme['max_hours'] != '') ? intval($this->theme['max_hours']) : 1000;
			if ($this->hour_count < $min_hour || $this->hour_count > $max_hour) {
				return false;
			}
		}
		/* the price for the item count; the price by number of people of the Extended version is counted by its filter */
		$main_price = (float) apply_filters('wpdevart_booking_items_price', $main_price * $count_item, $main_price, $count_item, (int) $data['day_count'], $this->theme, $data['calendar_id']);
		if (isset($data['kept_price'])) {
			/* an edited booking with the same days, hours and item count keeps their price and needs no other places */
			$main_price = (float) $data['kept_price'];
		}
		$this->counted['price'] = $main_price;
		if(!empty($data['extras'])) {
			$extra_price = $this->get_extra_data($data['extras'], $main_price);
			if (!$this->equalByPointOne($extra_price, $data['extras_price'])){
				return false;
			}
			$price = $main_price + $extra_price;
			$this->counted['extras_price'] = $extra_price;
		}
		if($this->multiple) {
			$price = $this->get_discount_price($price);
			if ($price === false) {
				return false;
			}
		}
		$this->counted['total_price'] = $price;
		return $this->equalByPointOne($price, $this->data['total_price'] );
	}
		

	private function get_extra_data($extras, $price) {
		global $wpdb;
		$extra_price = 0;
		$data = $this->data;
		$calendar_id = $data["calendar_id"];
		$extra_id = $wpdb->get_var($wpdb->prepare('SELECT extra_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $calendar_id));
		$extra_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $extra_id));
		$extra_info = json_decode((string) $extra_info, true);
		$extras = (array) json_decode((string) $extras, true);
		$extra_info = wpdevart_bc_Extras::with_parts((array) $extra_info, $extras);
		if(isset($extra_info['apply']) || isset($extra_info['save']))	{
			array_shift($extra_info);
		}
		foreach($extras as $key=>$extra_value) { 
			if(isset($extra_info[$key])) {
				if($extra_value['price_type'] == "percent") {
					$tmp = (floatval($price) * floatval($extra_value['price_percent']))/100;
					$extra_price = $extra_value['operation'] == '+' ? $extra_price + $tmp : $extra_price - $tmp;
				} else {
					$tmp = floatval($extra_value['price_percent']);
					$extra_price = $extra_value['operation'] == '+' ? $extra_price + $tmp : $extra_price - $tmp;
				}
			}
		}
		return $extra_price;
	} 
	
	private function get_discount_price($price) { 
		$data = $this->data;
		if($data['sale_percent']){
			/* only a discount configured in the theme (sale conditions) can be applied */
			$conditions = wpdevart_bc_Library::discounts($this->theme, $this->hour ? 'hours_sale_conditions' : 'sale_conditions');
			$sale_type = ($data['sale_type'] == "price") ? "price" : "percent";
			/* the condition must be for this number of days/hours (as in the booking form) */
			$counts = array((int) $data['day_count'], (int) ($this->hour ? $this->hour_count : $this->day_count));
			$allowed = false;
			if (isset($conditions['percent']) && is_array($conditions['percent'])) {
				foreach ($conditions['percent'] as $i => $percent) {
					if (!is_numeric($percent)) {
						continue;
					}
					$cond_count = isset($conditions['count'][$i]) ? trim((string) $conditions['count'][$i]) : '';
					if ($cond_count === '' || !in_array((int) $cond_count, $counts, true)) {
						continue;
					}
					$type = (isset($conditions['type'][$i]) && $conditions['type'][$i] == "price") ? "price" : "percent";
					if ($type === $sale_type && abs(floatval($percent) - floatval($data['sale_percent'])) < 0.0001) {
						$allowed = true;
						break;
					}
				}
			}
			if (!$allowed) {
				return false;
			}
			if($data['sale_type'] == "price"){
				$price = $price - $data['sale_percent'];
			}else{
				$price = $price - ($price * $data['sale_percent'])/100;
			}
		}
		return $price;
	}
	
	private function get_main_price() { 
		$price = 0;
		$max_available = 0;
		$data = $this->data;
		if($data['single_day']) {
			$date = wpdevart_bc_Blocked_Days::day($data['calendar_id'], $data['single_day']);
			if ($date !== '') {
				$date_array = $this->without_own(json_decode((string) $date,true), $data['single_day']);
				if (!self::is_open($date_array) || $this->is_unavailable_week_day($data['single_day'])) {
					$this->closed = true;
				}
				if((string) $data['start_hour'] !== '') {
					$this->hour = true;
					if(isset($date_array['hours']) && isset($date_array['hours'][$data['start_hour']])) {
						/*Multiple hour*/
						if((string) $data['end_hour'] !== '') {
							$this->multiple = true;
							$count_hour = $this->get_hour_count($date_array['hours'], $data['start_hour'],$data['end_hour']);
							$price = $count_hour['price'];
							$max_available = $count_hour['max_available'];
						} else {
						/*Single hour*/
							$price = wpdevart_bc_Library::price_number($date_array['hours'][$data['start_hour']]["price"]);
							$max_available = wpdevart_bc_Library::places($date_array['hours'][$data['start_hour']]["available"]);
							if (!self::is_open($date_array['hours'][$data['start_hour']])) {
								$this->closed = true;
							}
						}
					}
				} else {
					/*Single day*/
					if($date_array['price']){
						$price = wpdevart_bc_Library::price_number($date_array['price']);
					}
					$max_available = wpdevart_bc_Library::places($date_array["available"]);
				}
			}
		} else {
			/*Multiple day*/
			$this->multiple = true;
			$dates = wpdevart_bc_Blocked_Days::rows($data['calendar_id'], $data['check_in'], $data['check_out']);
			$rows = array();
			foreach($dates as $value){
				$rows[$value['day']] = json_decode((string) $value['data'],true);
			}
			/* price for night: the day of departure is not booked, so it can be closed or not in the calendar */
			$days = wpdevart_bc_Library::booking_days($data, !empty($data['price_for_night']));
			if (!count($days)) {
				$days = array($data['check_in']);
			}
			$count = 0;
			foreach($days as $i => $day){
				/* as in the booking form: an unavailable day of the week inside a stay is not paid, but a stay can not start on it */
				if ($this->is_unavailable_week_day($day)) {
					if ($i == 0) {
						$this->closed = true;
					}
					continue;
				}
				/* every booked day must be in the calendar */
				if (!isset($rows[$day])) {
					$max_available = 0;
					$count += 1;
					continue;
				}
				$array = $this->without_own($rows[$day], $day);
				if (!self::is_open($array)) {
					$this->closed = true;
				}
				$available = isset($array['available']) ? wpdevart_bc_Library::places($array['available']) : 0;
				if ($count == 0 || $available < $max_available) {
					$max_available = $available;
				}
				if(!empty($array['price'])){
					$price += wpdevart_bc_Library::price_number($array['price']);
				}
				$count += 1;
			}
			$this->day_count = $count;
		}
		$this->max_available = $max_available;
		return floatval($price);
	}
	
	private function get_hour_count($hours, $start_hour, $end_hour) {
		$start = 0;
		$count = 0;	
		$price = 0;			
		$max_available = 0;			
		foreach($hours as $key => $hour) {
			$available = wpdevart_bc_Library::places($hour["available"]);
			if((string) $key === (string) $start_hour) {
				$start = 1;
				$max_available = $available;
			} 
			if($start == 1) {
				$price += wpdevart_bc_Library::price_number($hour["price"]);
				$max_available = min($max_available, $available);
				if (!self::is_open($hour)) {
					$this->closed = true;
				}
				$count += 1;
			}
			if((string) $key === (string) $end_hour) {
				$start = 0;
			}
		}
		$this->hour_count = $count;
		return array(
			'price' => $price,
			'count' => $count,
			'max_available' => $max_available
		);
	}
	
	/* The day as it would be without the approved reservation that is being edited. */
	private function without_own($day_data, $day) {
		if (empty($this->data['own']) || !is_array($day_data)) {
			return $day_data;
		}
		$own = $this->data['own'];
		if (!in_array($day, wpdevart_bc_Library::booking_days($own, !empty($this->data['price_for_night'])), true)) {
			return $day_data;
		}
		return wpdevart_bc_Library::change_day($day_data, intval($own['count_item']), $own['start_hour'], $own['end_hour']);
	}

	/* a day or an hour can be booked from the booking form only when its status is 'available' */
	private static function is_open($info) {
		return is_array($info) && isset($info['status']) && $info['status'] === 'available';
	}

	private function is_unavailable_week_day($day) {
		return isset($this->theme['unavailable_week_days']) && is_array($this->theme['unavailable_week_days'])
			&& in_array(gmdate('w', strtotime($day)), $this->theme['unavailable_week_days']);
	}

	/*
	 * The checks the booking form makes before it can be sent: the first day is today or later, and a stay
	 * (check in - check out) has the minimum and maximum number of days of the theme, counted as the form counts them.
	 * This needs no loop, so save_reserv() asks it for a visitor before the days of the stay are counted one by one.
	 */
	public static function check_dates($theme, $data) {
		$first = $data['single_day'] ? $data['single_day'] : $data['check_in'];
		if ($first == '' || strtotime($first) === false || $first < wpdevart_bc_Library::today()) {
			return false;
		}
		if (!$data['single_day']) {
			/* a stay has a first and a last day */
			if ($data['check_out'] == '' || strtotime($data['check_out']) === false || $data['check_out'] < $data['check_in']) {
				return false;
			}
			$days = (int) ceil(abs(strtotime($data['check_out']) - strtotime($data['check_in'])) / DAY_IN_SECONDS);
			$min = (isset($theme['min_days']) && $theme['min_days'] != '') ? intval($theme['min_days']) : 1;
			$max = self::max_days($theme);
			$nights = !empty($data['price_for_night']);
			if (($nights && $days < $min) || (!$nights && $days < ($min - 1)) || $days > ($max - 1)) {
				return false;
			}
		}
		return true;
	}

	/* The longest stay of the booking form in days: the setting of the theme, 1000 when it is empty. */
	public static function max_days($theme) {
		return (isset($theme['max_days']) && $theme['max_days'] != '') ? intval($theme['max_days']) : 1000;
	}

	function equalByPointOne($a, $b) {
		return abs((float) $a - (float) $b) < 0.1; /* numbers only: an empty value must not stop PHP 8 */
	}
	
}
?>
