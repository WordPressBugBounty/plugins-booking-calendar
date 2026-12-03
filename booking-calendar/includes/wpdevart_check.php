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
		$main_price = $this->get_main_price();
		
		/* the item count is always checked against the availability */
		$count_item = max(1, intval($data['count_item']));
		if ($count_item > $this->max_available){
			return false;
		}
		$main_price = $main_price * $count_item;
		if(!empty($data['extras'])) {
			$extra_price = $this->get_extra_data($data['extras'], $main_price);
			if (!$this->equalByPointOne($extra_price, $data['extras_price'])){
				return false;
			}
			$price = $main_price + $extra_price;
		}
		if($this->multiple) {
			$price = $this->get_discount_price($price);
			if ($price === false) {
				return false;
			}
		}
		return $this->equalByPointOne($price, $this->data['total_price'] );
	}
		

	private function get_extra_data($extras, $price) {
		global $wpdb;
		$extra_price = 0;
		$data = $this->data;
		$calendar_id = $data["calendar_id"];
		$extra_id = $wpdb->get_var($wpdb->prepare('SELECT extra_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $calendar_id));
		$extra_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $extra_id));
		$extra_info = json_decode($extra_info, true);
		$extras = json_decode($extras, true);
		if(isset($extra_info['apply']) || isset($extra_info['save']))	{
			array_shift($extra_info);
		}
		foreach($extras as $key=>$extra_value) { 
			if(isset($extra_info[$key])) {
				if($extra_value['price_type'] == "percent") {
					$tmp = (floatval($price) * $extra_value['price_percent'])/100;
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
			$key = $this->hour ? 'hours_sale_conditions' : 'sale_conditions';
			$conditions = (isset($this->theme[$key]) && is_array($this->theme[$key])) ? $this->theme[$key] : array();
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
		global $wpdb;
		$price = 0;
		$max_available = 0;
		$data = $this->data;
		if($data['single_day']) {
			$date = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_dates WHERE calendar_id=%d and day=%s', $data['calendar_id'], $data['single_day']),ARRAY_A);
			if ($date) {
				$date_array = json_decode($date['data'],true);
				if($data['start_hour']) {
					$this->hour = true;
					if(isset($date_array['hours']) && isset($date_array['hours'][$data['start_hour']])) {
						/*Multiple hour*/
						if($data['end_hour']) {
							$this->multiple = true;
							$count_hour = $this->get_hour_count($date_array['hours'], $data['start_hour'],$data['end_hour']);
							$price = $count_hour['price'];
							$max_available = $count_hour['max_available'];
						} else {
						/*Single hour*/
							$price = $date_array['hours'][$data['start_hour']]["price"];
							$max_available = $date_array['hours'][$data['start_hour']]["available"];
						}
					}
				} else {
					/*Single day*/
					if($date_array['price']){
						$price = $date_array['price'];			
					}		
					$max_available = $date_array["available"];	
				}
			}
		} else {
			/*Multiple day*/
			$this->multiple = true;
			$dates = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_dates WHERE calendar_id=%d and day BETWEEN %s AND %s', $data['calendar_id'], $data['check_in'], $data['check_out']),ARRAY_A);
			$count = 0;
			if ($dates) {
				foreach($dates as $key => $value){
					if ($count == (count($dates) - 1) && count($dates) >= 2 && $data['price_for_night']) {
						break;
					}
					$array = json_decode($value['data'],true);
					if ($count == 0 || $array["available"] < $max_available) {
						$max_available = $array["available"];
					}
					if($array['price']){
						$price += floatval($array['price']);			
					}	
					
					$count += 1;
				}
			}
			/* every booked day must be open in the calendar */
			if (count((array) $dates) < (int) $data['day_count']) {
				$max_available = 0;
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
			if($key == $start_hour) {
				$start = 1;
				$max_available = $hour["available"];
			} 
			if($start == 1) {
				$price += floatval($hour["price"]);
				if($hour["available"] < $max_available) {
					$max_available = $hour["available"];
				}
				$count += 1;
			}
			if($key == $end_hour) {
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
	
	function equalByPointOne($a, $b) {
		return abs((float) $a - (float) $b) < 0.1; /* numbers only: an empty value must not stop PHP 8 */
	}
	
}
?>
