<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_BookingCalendar {
	
	private $res;
	private $global_settings;
	private $res_dates = array();
	private $theme_option;
	private $calendar_data;
	private $form_data;
	private $extra_field;
	private $id;
	private $selected;
	private $ajax;
	private $use_mo = true;
	private $booking_id;
	private $currency = "$";
	private $for_tr = array();
	private $months = array(
		"January",
		"February",
		"March",
		"April",
		"May",
		"June",
		"July",
		"August",
		"September",
		"October",
		"November",
		"December",
	);
	private $week_days = array(
		"Sunday",
		"Monday",
		"Tuesday",
		"Wednesday",
		"Thursday",
		"Friday",
		"Saturday"
	);
	private $abbr_week_days = array(
		"Sun",
		"Mon",
		"Tue",
		"Wed",
		"Thu",
		"Fri",
		"Sat"
	);
	private $short_week_days = array(
		"Su",
		"Mo",
		"Tu",
		"We",
		"Th",
		"Fr",
		"Sa"
	);
	public $year, $month, $day, $month_days_count, $month_start, $month_name, $prev_month, $next_month,$bookings = array();
	/* first and last month (year * 12 + month - 1) a visitor can open, null = no limit */
	private $min_month = null, $max_month = null;
	public static $list_of_animations=array('bounce','flash','pulse','rubberBand','shake','swing','tada','wobble','bounceIn','bounceInDown','bounceInLeft','bounceInRight','bounceInUp','fadeIn','fadeInDown','fadeInDownBig','fadeInLeft','fadeInLeftBig','fadeInRight','fadeInRightBig','fadeInUp','fadeInUpBig','flip','flipInX','flipInY','lightSpeedIn','rotateIn','rotateInDownLeft','rotateInDownRight','rotateInUpLeft','rotateInUpRight','rollIn','zoomIn','zoomInDown','zoomInLeft','zoomInRight','zoomInUp');
	
	public function __construct($date, $res, $id, $theme_option, $calendar_data, $form_option, $extra_field, $selected = array(),$ajax = false,$widget=false,$text_for=array()) {
		$this->global_settings = get_option("wpdevartec_settings") === false ? array() :  json_decode(get_option("wpdevartec_settings"), true);
        $this->theme_option = $theme_option;
        $this->res = $res;
        $this->calendar_data = $calendar_data;
        $this->form_data = $form_option;
        $this->extra_field = $extra_field;
        $this->id = $id;
        $this->ajax = $ajax;
        $this->selected = $selected;
		$this->for_tr = $text_for;
		if($widget == true) {
			$this->booking_id = wpdevart_bc_calendar::$booking_count + 1000 + wpdevart_bc_calendar::$widget_count;
		} else {
			$this->booking_id = wpdevart_bc_calendar::$booking_count;
		}
		if(isset($this->theme_option['currency'])) {
			$this->currency = wpdevart_bc_get_currency($this->theme_option['currency']);
		}
		if(isset($this->theme_option['use_mo']) && $this->theme_option['use_mo'] == "on") {
			$this->use_mo = true;
		}
		
		
		if(!is_null($this->res) && is_array($this->res)){
			if($this->res["check_in"]) {
				$check_in = $this->res["check_in"];
				$check_out = $this->res["check_out"];
			} else {
				$single_day = $this->res["single_day"];
			}
			if(isset($check_in)){
				$date_diff = abs($this->get_date_diff($check_in,$check_out));
				for($i=0; $i <= $date_diff; $i++) {
					$this->res_dates[] = gmdate( 'Y-m-d', strtotime($check_in. " +" . $i . " day" ));
				}
			} elseif(isset($single_day)) {
				$this->res_dates[] = $single_day;
			}	
		}
		
		/*Edit reserrvation*/
		if (isset($this->res["check_in"]) && $this->res["check_in"])
			$date = $this->res["check_in"];
		elseif (isset($this->res["single_day"]) && $this->res["single_day"])
			$date = $this->res["single_day"];			
		/* only a real date (YYYY-MM or YYYY-MM-DD) is used, anything else shows the current month */
		$date = self::valid_calendar_date($date);
		if($date == "")
			$date = wpdevart_bc_Library::today();
		$date_array = explode( '-', $date );
		$year      = $date_array[0];
		$month     = $date_array[1];
		$day       = $date_array[2];
		if (isset( $_REQUEST['year'] ) && $_REQUEST['year'] != '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only selects the displayed month, cast to int below.
			$request_year = intval( $_REQUEST['year'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only selects the displayed month.
			if ( $request_year >= 1 && $request_year <= 9999 ) {
				$year = $request_year;
			}
		}
		if (isset( $_REQUEST['month'] ) && $_REQUEST['month'] != '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only selects the displayed month, cast to int below.
			$request_month = intval( $_REQUEST['month'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only selects the displayed month.
			if ( $request_month >= 1 && $request_month <= 12 ) {
				$month = $request_month;
			}
		}
		if (isset( $_REQUEST['day'] ) && $_REQUEST['day'] != '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only selects the displayed month, cast to int below.
			$request_day = intval( $_REQUEST['day'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only selects the displayed month.
			if ( $request_day >= 1 && $request_day <= 31 ) {
				$day = $request_day;
			}
		}
		$this->month = (int) $month;
		$this->year  = (int) $year;
		$this->day   = (int) $day;
		/* visitors can only open the months around the calendar's dates (see set_visitor_month_range) */
		$this->set_visitor_month_range();
		if ( null !== $this->min_month ) {
			$current_month = $this->year * 12 + $this->month - 1;
			$allowed_month = max( $this->min_month, min( $this->max_month, $current_month ) );
			if ( $allowed_month !== $current_month ) {
				$this->year  = (int) floor( $allowed_month / 12 );
				$this->month = $allowed_month % 12 + 1;
				$this->day   = 1;
			}
		}
		$this->month_days_count =  $this->month == 2 ? ($this->year % 4 ? 28 : ($this->year % 100 ? 29 : ($this->year %400 ? 28 : 29))) : (($this->month - 1) % 7 % 2 ? 30 : 31);

		$this->month_start = gmdate('N', strtotime($this->year."-".$this->month."-01"));
		$this->month_name =__(gmdate('F', strtotime($this->year."-".$this->month."-".$this->day)), 'booking-calendar' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.

	}

	/* Returns the date as YYYY-MM-DD if it is a real date written as YYYY-MM or YYYY-MM-DD, otherwise ''. */
	public static function valid_calendar_date( $date ) {
		if ( ! is_string( $date ) || ! preg_match( '/^(\d{4})-(\d{1,2})(?:-(\d{1,2}))?$/', trim( $date ), $parts ) ) {
			return '';
		}
		$year  = (int) $parts[1];
		$month = (int) $parts[2];
		$day   = isset( $parts[3] ) ? (int) $parts[3] : 1;
		if ( $year < 1 || ! checkdate( $month, $day, $year ) ) {
			return '';
		}
		return sprintf( '%04d-%02d-%02d', $year, $month, $day );
	}

	/* YYYY-MM for a month number (year * 12 + month - 1). */
	private static function month_string( $month_number ) {
		return sprintf( '%04d-%02d', (int) floor( $month_number / 12 ), $month_number % 12 + 1 );
	}

	/* Users who manage calendars or reservations can open any month (they add availability to empty months). */
	private static function can_manage_calendar() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$capability = wpdevart_bc_Library::get_capability( 'calendar_page' );
		return ( ! empty( $capability ) && current_user_can( $capability ) ) || wpdevart_bc_Library::can_manage_reservations();
	}

	/*
	 * Months a visitor can open, so that the month and year links do not lead bots through endless
	 * past and future months: from 12 months before the earliest of today and the first set date, to
	 * 24 months after the latest of today and the last set date (the theme's default year is included).
	 * Days without set dates can not be booked, so nothing bookable is hidden.
	 * Filter 'wpdevart_booking_calendar_month_range': array( 'min' => 'YYYY-MM', 'max' => 'YYYY-MM' ), calendar id. Return false for no limit.
	 */
	private function set_visitor_month_range() {
		if ( self::can_manage_calendar() ) {
			return;
		}
		$today = (int) current_time( 'Y' ) * 12 + (int) current_time( 'n' ) - 1;
		$first = $today;
		$last  = $today;
		if ( is_array( $this->calendar_data ) ) {
			foreach ( $this->calendar_data as $day_data ) {
				if ( is_array( $day_data ) && isset( $day_data['day'] ) && preg_match( '/^(\d{4})-(\d{2})-\d{2}$/', $day_data['day'], $parts ) ) {
					$month_number = (int) $parts[1] * 12 + (int) $parts[2] - 1;
					$first = min( $first, $month_number );
					$last  = max( $last, $month_number );
				}
			}
		}
		if ( ! empty( $this->theme_option['default_year'] ) && (int) $this->theme_option['default_year'] > 0 ) {
			$default_year = (int) $this->theme_option['default_year'];
			$first = min( $first, $default_year * 12 );
			$last  = max( $last, $default_year * 12 + 11 );
		}
		$min_month = max( 12, $first - 12 );
		$max_month = $last + 24;
		$range = apply_filters( 'wpdevart_booking_calendar_month_range', array( 'min' => self::month_string( $min_month ), 'max' => self::month_string( $max_month ) ), (int) $this->id );
		if ( false === $range ) {
			return;
		}
		if ( is_array( $range ) ) {
			$filtered_min = isset( $range['min'] ) ? self::valid_calendar_date( (string) $range['min'] ) : '';
			$filtered_max = isset( $range['max'] ) ? self::valid_calendar_date( (string) $range['max'] ) : '';
			if ( '' !== $filtered_min && '' !== $filtered_max && $filtered_min <= $filtered_max ) {
				$min_month = (int) substr( $filtered_min, 0, 4 ) * 12 + (int) substr( $filtered_min, 5, 2 ) - 1;
				$max_month = (int) substr( $filtered_max, 0, 4 ) * 12 + (int) substr( $filtered_max, 5, 2 ) - 1;
			}
		}
		$this->min_month = $min_month;
		$this->max_month = $max_month;
	}

	/* Month/year link of the calendar head; a link outside the visitor range is shown as a hidden, inactive placeholder. */
	private static function head_link( $date_info, $class, $inner_html, $active ) {
		if ( $active ) {
			return '<a href="?date=' . $date_info . '" rel="nofollow noindex" class="' . $class . '">' . $inner_html . '</a>';
		}
		return '<span class="wpda-nav-disabled" aria-hidden="true" style="visibility:hidden">' . $inner_html . '</span>';
	}

    /*############  Reservations function ################*/	
	
	public function booking_calendar($reservation = "") {
		$prev_year      = $this->calculate_date( $this->year . '-' . $this->month, '-1', 'year' );
		$prev_year_info = $prev_year['year'] . '-' . $prev_year['month'];
		
		$prev      = $this->calculate_date( $this->year . '-' . $this->month, '-1', 'month' );
		$prev_date_info = $prev['year'] . '-' . $prev['month'] . '-01';
		
		$prev_date = '';
		$this->prev_month = $this->get_month_name($prev['year'] . '-' . $prev['month'],0);
		$prev_html = '<span><</span><span class="wpda-month-name"> ' . esc_html__($this->prev_month, 'booking-calendar') . ' ' . $prev_date . '</span>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.
		
		$next      = $this->calculate_date( $this->year . '-' . $this->month . '-1', '+ 1', 'month' );
		$next_date = '';
		$next_date_info = $next['year'] . '-' . $next['month'] . '-' . $next['day'];
		$this->next_month = $this->get_month_name($next['year'] . '-' . $next['month'],0);
		
		$next_year      = $this->calculate_date( $this->year . '-' . $this->month . '-1', '+ 1', 'year' );
		$next_year_info = $next_year['year'] . '-' . $next_year['month'] . '-' . $next_year['day'];
		
		$next_html = '<span class="wpda-month-name">' . $next_date . ' ' . esc_html__( $this->next_month, 'booking-calendar' ) . ' </span><span>></span>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.

		/* visitor range: no links beyond the first/last month, year links stop at the first/last month */
		$prev_month_active = $next_month_active = $prev_year_active = $next_year_active = true;
		$current_month = $this->year * 12 + $this->month - 1;
		if ( null !== $this->min_month ) {
			$prev_month_active = ( $current_month - 1 >= $this->min_month );
			$next_month_active = ( $current_month + 1 <= $this->max_month );
			if ( $current_month - 12 < $this->min_month ) {
				$prev_year_active = ( $current_month > $this->min_month );
				$prev_year_info   = self::month_string( $this->min_month );
			}
			if ( $current_month + 12 > $this->max_month ) {
				$next_year_active = ( $current_month < $this->max_month );
				$next_year_info   = self::month_string( $this->max_month ) . '-01';
			}
		}

		$booking_calendar = '';
		$booking_calendar .= '<div class="wpda-booking-calendar-head '.esc_attr($reservation).'">';
		// previous month link
		$booking_calendar .= '<div class="wpda-previous">' . self::head_link( $prev_date_info, 'wpdevart_link', $prev_html, $prev_month_active ) . '</div>';
		//current date info
		$booking_calendar .= '<div class="current-date-info">' . self::head_link( $prev_year_info, 'wpdevart_link prev_year_info', '<', $prev_year_active ) . '<span class="wpda-current-year">' . $this->year . '</span>' . self::head_link( $next_year_info, 'wpdevart_link next_year_info', '>', $next_year_active ) . '&nbsp;';

		if(isset($this->theme_option['month_select']) && $this->theme_option['month_select'] == "on") {
			$booking_calendar .= '<select class="wpda-current-month">';
			for ($i=0; $i<count($this->months); $i++) {
				$option_month = $this->year * 12 + $i;
				$option_disabled = ( null !== $this->min_month && ( $option_month < $this->min_month || $option_month > $this->max_month ) ) ? ' disabled="disabled"' : '';
				$booking_calendar .= '<option ' . (($i == $this->month - 1) ? "selected='selected'" : "") . $option_disabled . ' value="?date=' . gmdate( "Y-m-d", strtotime($this->year . '-' . ($i + 1) . '-1') ) . '">'.esc_html__($this->months[ $i ], 'booking-calendar' ).'</option>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.
			}
			$booking_calendar .= '</select>';
		} else {
			$booking_calendar .= '<span class="wpda-current-month">' . esc_html__( $this->month_name, 'booking-calendar' ) . '</span>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.
		}
		
		$booking_calendar .= '</div>';
		
        // next month link
		$booking_calendar .= '<div class="wpda-next">' . self::head_link( $next_date_info, 'wpdevart_link', $next_html, $next_month_active ) . '</div>';
		$booking_calendar .= '</div>';
        // booking calendar container
		if( $reservation == "") {
			$booking_calendar .= '<div class="wpdevart-calendar-container div-for-clear">';
		} else {
			$booking_calendar .= '<table class="wpdevart-calendar-container" data-id="' . intval( $this->id ) . '">';
		}
		if (isset($this->theme_option['week_days']) && $this->theme_option['week_days'] == 0) {
			$week_days = $this->week_days;
		} else if (isset($this->theme_option['week_days']) && $this->theme_option['week_days'] == 1) {
			$week_days = $this->abbr_week_days;
		} else {
			$week_days = $this->short_week_days;
		}
		if (isset($this->theme_option['week_days_mob']) && $this->theme_option['week_days_mob'] == 0) {
			$week_days_mob = $this->week_days;
		} else if (isset($this->theme_option['week_days_mob']) && $this->theme_option['week_days_mob'] == 1) {
			$week_days_mob = $this->abbr_week_days;
		} else {
			$week_days_mob = $this->short_week_days;
		}
		$day_start = (isset($this->theme_option["day_start"])? $this->theme_option["day_start"] : 0);
		/* the new designs use the shortest names when the others do not fit (js/booking.js) */
		$shortest = wpdevart_bc_Designs::current((array) $this->theme_option) !== '' && $week_days_mob !== $this->short_week_days;
		for ($i = 0; $i < count( $week_days ); $i ++) {
			$di      = ( $i + $day_start ) % 7;
			$week_day = '<span class="week-day-mobile">' . esc_html__($week_days_mob[ $di ], 'booking-calendar' ) . '</span><span class="week-day-screen">' . esc_html__($week_days[ $di ], 'booking-calendar' ) . '</span>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- week day names are translated at runtime, the literals are in includes/textfortr.php.
			if ($shortest) {
				$week_day .= '<span class="week-day-short">' . esc_html__($this->short_week_days[ $di ], 'booking-calendar' ) . '</span>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- week day names are translated at runtime, the literals are in includes/textfortr.php.
			}
			if ($i == 0) {
				$cell_class = 'week-day-name week-start';
			} else {
				$cell_class = 'week-day-name';
			}
			$booking_calendar .= $this->booking_calendar_cell( wp_kses_post( __( $week_day, 'booking-calendar' ) ), $cell_class ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- kept runtime translation of the week day cell markup built above.
		}
        /* previous month cells */
		$empty_cells = 0;
		$count_in_row = 7;

        /* week start days */
		$week_start_days = $this->month_start - $day_start;
		if ($week_start_days < 0) {
			$week_start_days = $week_start_days + $count_in_row;
		}
		
		$r = 0;
		for ($i = $week_start_days; $i > 0; $i--) {
			if ( $i == 0 ) {
				$cell_class = 'past-month-day week-start';
			}
			else {
				$cell_class = 'past-month-day';
			}
			$day_count = ($i==1) ? "day" : "days";
			$day = gmdate("j",strtotime("".($this->year . '-' . ($this->month) . '-1')." -".$i." ".$day_count.""));
			if($this->month == 1) {
				$month = 13;
			} else {
				$month = $this->month;
			}
			if($month == 13) {
				$date = ($this->year - 1) . '-' . ($month-1) . '-' . $day;
			} else {
				$date = $this->year . '-' . ($month-1) . '-' . $day;
			}
			if($r == 0  && $reservation == "reservation"){
				$booking_calendar .= "<tr>";
			}
			if( $reservation == "reservation") {
				$booking_calendar .= $this->reserv_calendar_cell(esc_html__( $this->prev_month, 'booking-calendar' ) . " " . $day, $cell_class,$date); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.
			} else {
				$booking_calendar .= $this->booking_calendar_cell(esc_html__( $this->prev_month, 'booking-calendar' ) . " " . $day, $cell_class,$date); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.
			}
			if((($r%7 == 0 && $r != 0) || ($r == 6 && $i == 1) ) && $reservation == "reservation"){
				$booking_calendar .= "</tr><tr>";
			}
			$r++;
			$empty_cells ++;
		}

		/* days */
		$row_count    = $empty_cells;

		for ($j = 1; $j <= $this->month_days_count; $j ++) {

			$date = $this->year . '-' . $this->month . '-' . $j;
			$row_count ++;
			if($r == 0 && $j == 1 && $reservation == "reservation"){
				$booking_calendar .= "<tr>";
			}
			if( $reservation == "reservation") {
				$booking_calendar .= $this->reserv_calendar_cell($j, 'current-month-day', $date);
			} else {
				$booking_calendar .= $this->booking_calendar_cell($j, 'current-month-day', $date);
			}
			if((($r + $j)%7 == 0 ) && $reservation == "reservation"){
				$booking_calendar .= "</tr><tr>";
			}
			if ($row_count % $count_in_row == 0) {
				$row_count = 0;
			}
		}

		/* next month cells */
		$cells_left_count = $count_in_row - $row_count;
		if ($cells_left_count != $count_in_row) {
			for ($k = 1; $k <= $cells_left_count; $k ++) {
				$day_count = ($k==1) ? "day" : "days";
				$day = gmdate("j",strtotime("".($this->year . '-' . ($this->month) . '-'.$this->month_days_count.'')." +".$k." ".$day_count.""));
				if($this->month == 12) {
					$month = 0;
				} else {
					$month = $this->month;
				}
				if($month == 0) {
					$date = ($this->year + 1) . '-' . ($month+1) . '-' . $day;
				} else {
					$date = $this->year . '-' . ($month+1) . '-' . $day;
				}
				
				if( $reservation == "reservation") {
					$booking_calendar .= $this->reserv_calendar_cell(esc_html__( $this->next_month, 'booking-calendar' ) . " " . $k, 'next-month-day',$date); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.
				} else {
					$booking_calendar .= $this->booking_calendar_cell(esc_html__( $this->next_month, 'booking-calendar' ) . " " . $k, 'next-month-day',$date); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.
				}
				if(($k%7 == 0) && $reservation == "reservation" && $k != $count_in_row){
					$booking_calendar .= "</tr><tr>";
				} elseif(($k%7 == 0) && $reservation == "reservation" && $k == $count_in_row) {
					$booking_calendar .= "</tr>";
				}
				$empty_cells ++;
			}
		}
		if( $reservation == "") {
			$style = (!is_null($this->res) && isset($this->theme_option["hours_enabled"]) && $this->theme_option["hours_enabled"] == "on") ? "style='display:block'" : "";	
			$booking_calendar .= '</div><div class="wpdevart-hours-container" ' . $style . ' ><div class="wpdevart-hours-overlay"><div class="wpdevart-load-image"><i class="fa fa-spinner fa-spin"></i></div></div><div class="wpdevart-hours">';
			if(!is_null($this->res)){
				$booking_calendar .= $this->booking_calendar_hours($this->res["single_day"]);
			}
			$booking_calendar .= '</div></div>';
		} else {
			$booking_calendar .= '</table>';
		}
		if($reservation != "reservation") {
			if (isset($this->theme_option['legend_enable']) && $this->theme_option['legend_enable'] == "on") {
				$booking_calendar .= '<div class="wpdevart-booking-legends div-for-clear">';
					if (isset($this->theme_option['legend_available_enable']) && $this->theme_option['legend_available_enable'] == "on") {
						$booking_calendar .= '<div class="wpdevart-legends-available"><div class="legend-text"><span class="legend-div"></span>'.((!isset($this->theme_option['use_mo']) && isset($this->theme_option['legend_available'])) ? esc_html(wpdevart_bc_Library::translated_text($this->theme_option['legend_available'])) : esc_html( $this->for_tr["for_available"] )).'</div>';
						$booking_calendar .= '</div>';
					}
					if (isset($this->theme_option['legend_booked_enable']) && $this->theme_option['legend_booked_enable'] == "on") {
						$booking_calendar .= '<div class="wpdevart-legends-pending"><div class="legend-text"><span class="legend-div"></span>'.((!isset($this->theme_option['use_mo']) && isset($this->theme_option['legend_booked'])) ? esc_html(wpdevart_bc_Library::translated_text($this->theme_option['legend_booked'])) : esc_html( $this->for_tr["for_booked"] )).'</div>';
						$booking_calendar .= '</div>';
					}
					if (isset($this->theme_option['legend_unavailable_enable']) && $this->theme_option['legend_unavailable_enable'] == "on") {
						$booking_calendar .= '<div class="wpdevart-legends-unavailable"><div class="legend-text"><span class="legend-div"></span>'.((!isset($this->theme_option['use_mo']) && isset($this->theme_option['legend_unavailable'])) ? esc_html(wpdevart_bc_Library::translated_text($this->theme_option['legend_unavailable'])) : esc_html( $this->for_tr["for_unavailable"] )).'</div>';
						$booking_calendar .= '</div>';
					}
				$booking_calendar .= '</div>';
			}	
		} else {
			$booking_calendar .= '<div class="wpdevart-booking-legends div-for-clear">';
			$booking_calendar .= '<div class="wpdevart-legends-approved"><div class="legend-text"><span class="legend-div"></span>'.esc_html__('Approved','booking-calendar').'</div>';
			$booking_calendar .= '</div>';
			$booking_calendar .= '<div class="wpdevart-legends-pending"><div class="legend-text"><span class="legend-div"></span>'.esc_html__('Pending','booking-calendar').'</div>';
			$booking_calendar .= '</div>';
			$booking_calendar .= '<div class="wpdevart-legends-canceled"><div class="legend-text"><span class="legend-div"></span>'.esc_html__('Canceled','booking-calendar').'</div>';
			$booking_calendar .= '</div>';
			$booking_calendar .= '<div class="wpdevart-legends-rejected"><div class="legend-text"><span class="legend-div"></span>'.esc_html__('Rejected','booking-calendar').'</div>';
			$booking_calendar .= '</div>';
			$booking_calendar .= '</div>';
		}

		if(isset($this->theme_option['cal_animation_type']) && $this->theme_option['cal_animation_type']!='none' && !is_admin()){
			$booking_calendar.='<script>	
			jQuery(document).ready(function(){
				calendar_animat("'.self::get_animations_type_array($this->theme_option['cal_animation_type']).'","booking_calendar_main_container_'.$this->booking_id.'");
				jQuery(window).scroll(function(){
					calendar_animat("'.self::get_animations_type_array($this->theme_option['cal_animation_type']).'","booking_calendar_main_container_'.$this->booking_id.'");
				});
			});</script>';
		}
		return $booking_calendar;
	}

    /*############  hours booking function ################*/	
	
	public function booking_calendar_hours($day) {
		$hours = "<div class='wpdevart-hours'>";
		$unique_id = $this->id."_".$day;
		$day_info = json_decode($this->get_date_data( $unique_id ),true);
		if (isset($day_info["hours"]) && count($day_info["hours"])) {
			/*for selected multihour here*/
			$start = 0;
			$count = 0;	
			$i = 0;		
			$pos = 0;			
			$res_start = isset($this->res["start_hour"]) ? (string) $this->res["start_hour"] : "";
			$res_end = isset($this->res["end_hour"]) ? (string) $this->res["end_hour"] : "";
			foreach($day_info["hours"] as $key => $hour) {
				if((string) $key === $res_start) {
					$start = 1;
				} 
				if($start == 1) {
					$count += 1;
				}
				if((string) $key === $res_end) {
					$start = 0;
				}
			}
			
			
			foreach($day_info["hours"] as $key => $hour) {
				$i++;
				$hour_price = "";
				$hour_info = 'data-date="' . esc_attr( $key ) . '" data-dateformat="' . esc_attr( $key ) . '" data-currency="' . $this->currency . '"';
				if (isset($hour["price"]) && $hour["price"] != "" && isset($hour["status"]) && $hour["status"] != "unavailable") {
					$hour_price.= ' data-price="' . esc_attr( wpdevart_bc_Library::number( $hour["price"] ) ) . '"';
				}
				
				$hour_price.= ' data-currency="' . $this->currency . '"';
				if (isset($hour["status"]) && $hour["status"] == "available") {
					$hour_info .= ' data-available="' . wpdevart_bc_Library::places( $hour["available"] ) . '"';
				}else if(isset($hour["status"]) && $hour["status"] == "unavailable"){
					$hour_info .= ' data-available="0"';
				}
				$class_list = ' wpdevart-hour-' . esc_attr( $hour['status'] );
				/*for edit selected $this->res*/
				if((string) $key === $res_start){
					$pos = $i;
				}
				if($res_end === "") {
					if((string) $key === $res_start)
						$class_list .= " hour_selected";
				}
				else{
					if($pos && $i < ($pos + $count))
						$class_list .= " hour_selected";
				}
				
				if (self::hour_passed($day, $key, $day_info["hours"])) {
					$class_list .= " past_hour";
				}
				
				$hours .= "<div ".$hour_info." class='wpdevart-hour-item ".$class_list."'>
				  <div class='wpdevart-hour'><span>".esc_html( $key )."</span></div>";
				if (isset($hour["status"]) && $hour["status"] == "available") {
					if (!(isset($this->theme_option["hide_count_available"]) && $this->theme_option["hide_count_available"] == "on")) {
						$available = esc_html( $hour["available"] );
					}else {
						$available = "";
					}
					$hours .= '<div class="day-availability">' . $available . ' <span class="hour-av">'.esc_html( $this->for_tr["for_available"] ).'</span></div>';
					
				} elseif (isset($hour["status"]) && $hour["status"] == "booked") {
					$hours .= '<div class="day-availability">' .esc_html( $this->for_tr["for_booked"] ). '</div>';
				} elseif (isset($hour["status"]) && $hour["status"] == "unavailable") {
					$hours .= '<div class="day-availability">' .esc_html( $this->for_tr["for_unavailable"] ). '</div>';
				}
				if(isset($hour["info_users"]) && $hour["info_users"] != "") {  
				    $hours .= "<div class='wpdevart-hour-info'>".wp_kses_post( stripslashes( $hour["info_users"] ) )."</div>";
				} 
				if(((isset($hour["price"]) && $hour["price"] != "") || (isset($hour["marked_price"]) && $hour["marked_price"] != "")) && (isset($hour["status"]) && $hour["status"] != "unavailable")) {
				    $hours .= "<div class='wpdevart-hour-price'>";
					if(isset($hour["price"]) && $hour["price"] != "") {
						$hours .= "<span ".$hour_price." class='hour-price new-price'>".((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? $this->currency : "").esc_html($hour["price"]).(((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? $this->currency : "")." </span>";
					}
					if(isset($hour["marked_price"]) && $hour["marked_price"] != "") {
						$hours .= "<span class='hour-marked-price old-price'>".((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? $this->currency : "").esc_html($hour["marked_price"]).(((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? $this->currency : "")."</span>";
					}
					$hours .= "</div>";
				}
				$hours .= "</div>";
			}
			
		}else {
			$hours .= esc_html( $this->for_tr["for_no_hour"] );
		}
		$hours .= "</div>";
		return $hours;
	}

	public function booking_calendar_day_hours($day) {
		$hours = "";
		$unique_id = $this->id."_".$day;
		$day_info = json_decode($this->get_date_data( $unique_id ),true);
		
		if (isset($day_info["hours"]) && count($day_info["hours"])) {
			foreach($day_info["hours"] as $key => $hour) {
				$hour_price = "";
				if (isset($hour["price"]) && $hour["price"] != "" && isset($hour["status"]) && $hour["status"] != "unavailable") {
					$hour_price.= ' data-price="' . esc_attr( wpdevart_bc_Library::number( $hour["price"] ) ) . '"';
				}
				
				$hour_price.= ' data-currency="' . $this->currency . '"';
				$class_list = ' wpdevart-hour-' . esc_attr( $hour['status'] );
				
				if (self::hour_passed($day, $key, $day_info["hours"])) {
					$class_list .= " past_hour";
				}
				$hours .= "<div class='wpdevart-day-hour-item ".$class_list."'>
				  <div class='wpdevart-hour'><span>".esc_html( $key )."</span></div>";
				if (isset($hour["status"]) && $hour["status"] == "available") {
					if (!(isset($this->theme_option["hide_count_available"]) && $this->theme_option["hide_count_available"] == "on")) {
						$available = esc_html( $hour["available"] );
					}else {
						$available = "";
					}
					$hours .= '<div class="day-availability">' . $available . ' <span class="hour-av">'.esc_html( $this->for_tr["for_available"] ).'</span></div>';
					
				} elseif (isset($hour["status"]) && $hour["status"] == "booked") {
					$hours .= '<div class="day-availability">' .esc_html( $this->for_tr["for_booked"] ). '</div>';
				} elseif (isset($hour["status"]) && $hour["status"] == "unavailable") {
					$hours .= '<div class="day-availability">' .esc_html( $this->for_tr["for_unavailable"] ) . '</div>';
				}
				if(((isset($hour["price"]) && $hour["price"] != "") || (isset($hour["marked_price"]) && $hour["marked_price"] != "")) && (isset($hour["status"]) && $hour["status"] != "unavailable")) {
				    $hours .= "<div class='wpdevart-hour-price'>";
					if(isset($hour["price"]) && $hour["price"] != "") {
						$hours .= "<span ".$hour_price." class='hour-price new-price'>".((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? $this->currency : "").esc_attr($hour["price"]).(((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? $this->currency : "")." </span>";
					}
					if(isset($hour["marked_price"]) && $hour["marked_price"] != "") {
						$hours .= "<span class='hour-marked-price old-price'>".((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? $this->currency : "").esc_attr($hour["marked_price"]).(((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? $this->currency : "")."</span>";
					}
					$hours .= "</div>";
				}
				if(isset($hour["info_users"]) && $hour["info_users"] != "") {  
				    $hours .= "<div class='wpdevart-hour-info'>".wp_kses_post( stripslashes( $hour["info_users"] ) )."</div>";
				}
				$hours .= "</div>";
			}
			
		}else {
			$hours .= esc_html( $this->for_tr["for_no_hour"] );
		}
		return $hours;
	}

    /*############  Cell function ################*/
	
	private function booking_calendar_cell( $day, $class, $date = '' ) {
		$info_users = '';
		$class_list = '';
		$data_info = '';
		$data_available = '';
		$day_info = '';
		$hours = array();
		$hours_enabled = false;
		$av_count = 0;
		$date_format = gmdate('m/d/Y',strtotime($date));
		if(isset($this->theme_option['date_format'])) {
			if($this->theme_option['date_format'] == 'Y M j'){
				$date_format = gmdate('Y ',strtotime($date)) . __(gmdate('M',strtotime($date)),"booking-calendar") . gmdate(' j',strtotime($date)); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.
			} else{
				if($this->theme_option['date_format'] == 'F j, Y'){
					$date_format = __(gmdate('F',strtotime($date)),"booking-calendar"); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- month names are translated at runtime, the literals are in includes/textfortr.php.
					$date_format .= gmdate(' j, Y',strtotime($date));
				} else{
					$date_format = gmdate($this->theme_option['date_format'],strtotime($date));
				}
			}
		}
		
		if($date != "") {
			$date = gmdate("Y-m-d",strtotime($date));
		}
		if (strpos( $class, 'week-day-name') === false ) {
			$class_list .= ' wpdevart-day';
		}
		
		$data_info = 'data-date="' . esc_attr( $date ) . '" data-dateformat="' . esc_attr( $date_format ) . '" data-currency="' . $this->currency . '"';
		foreach($this->calendar_data as $day_data) {
			if($day_data['day'] == $date) {
				$day_info = json_decode((string) $day_data['data'], true);
			}
		}
		$week_day = gmdate('w', strtotime( $date ));

		if (isset($day_info["status"]) && $day_info["status"] == "available") {
			if(!(!isset($this->theme_option['hours_enabled']) && isset($day_info['hours']) && trim($day_info['hours'] != ""))){
			$data_available = ' data-available="' . wpdevart_bc_Library::places( $day_info["available"] ) . '"';
			}
		}
		if(isset($this->theme_option['unavailable_week_days']) && in_array($week_day,$this->theme_option['unavailable_week_days'])){
			$data_available = ' data-available="0"';
		}
		if(isset($day_info['status']) && $day_info['status'] != ''){
			if(isset($this->theme_option['unavailable_week_days']) && in_array($week_day,$this->theme_option['unavailable_week_days'])){
				$day_info['status']='unavailable';
			}
			
			if($day_info['status'] == 'available') {
				if(!(!isset($this->theme_option['hours_enabled']) && isset($day_info['hours']) && trim($day_info['hours'] != ""))){
					$class_list .= ' wpdevart-available';
				}
			} else {
				$class_list .= ' wpdevart-' . esc_attr( $day_info['status'] );
			}
		}
		
		if ($day != '') {
			$date_diff = $this->get_date_diff($date,wpdevart_bc_Library::today());
			if (strpos( $class, 'week-day-name') === false ) {
				if ($date_diff<0 && ($date != '' || strpos( $class, 'past-month-day') !== false )) {
					$class_list .= ' past-day';
				}
				if ($date == wpdevart_bc_Library::today()) {
					$class_list .= ' current-day';
				}
				if (in_array($this->get_day( $date ), array('Saturday', 'Sunday'))) {
					$class_list .= ' weekend';
				}
				$day_start = (isset($this->theme_option["day_start"])? $this->theme_option["day_start"] : 0);
				if ($this->get_day( $date, 0 ) == $day_start) {
					$class_list .= ' week-start';
				}
				if (isset($this->theme_option['unavailable_week_days']) && in_array($week_day,$this->theme_option['unavailable_week_days'])) {
					$class_list .= ' wpdevart-unavailable'; // day with bookings
				} else if (strpos( $class, 'week-day-name' ) === false) {
					$class_list .= ' available-day'; // no bookings
				}
				if (isset($day_info["hours_enabled"]) && $day_info["hours_enabled"] == "on") {
					$hours_enabled = true;
					$class_list .= ' hour-enable'; // hour enable
					if (isset($day_info["hours"]) && $day_info["hours"] != "") {
						$all_hours = $day_info["hours"];
						foreach($all_hours as $key => $hour) {
							if (self::hour_passed($date, $key, $all_hours)) {
								unset($day_info["hours"][$key]);
								continue;
							}
							if($hour["status"] == "available") {
								$av_count += wpdevart_bc_Library::places($hour["available"]);
							}
						}
					}
				}
				if ((isset($this->selected["date"]) && $this->selected["date"] == $date && $this->selected["date"] != "") || (count($this->res_dates) && in_array( $date, $this->res_dates))) {
					$class_list .= ' selected';
				}
			}
			$bookings = '<div ' . $data_info . ' ' . $data_available . ' class="' . $class . $class_list . '">';
			$bookings.= '<div class="wpda-day-header"><div class="div-for-clear"><div class="wpda-day-number">' . $day . '</div>';
			if (isset($day_info["info_admin"]) && $day_info["info_admin"] != "" && is_admin() && !$this->ajax) {
				$bookings .= '<div class="day-user-info-container">a<div class="day-user-info">' . esc_html(stripslashes($day_info["info_admin"])) . '</div></div>';
			}
			if (isset($day_info["info_users"]) && $day_info["info_users"] != "") {
				$info_users = esc_html(stripslashes($day_info["info_users"]));
			}
			$status = isset($this->theme_option["wich_status"])? $this->theme_option["wich_status"] : array();
			$show_users = isset($this->theme_option["show_user_info"]) && $this->theme_option["show_user_info"] == "on" && is_array($status) && count($status);
			$reservations = $show_users ? $this->get_reservation_row_calid($this->id,$date,$status) : array();
			if ($reservations) {
				if (isset($this->theme_option["show_user_info"]) && $this->theme_option["show_user_info"] == "on") {
				
					$info_users .= '<div class="user_info">';
					$i = 0; 
					foreach($reservations as $reservation) {
						$i++;
						$info_users .= '<div class="reserv_user_info"><span>' . $i . '.</span>';
						if (isset($this->theme_option["show_user_name"]) && $this->theme_option["show_user_name"] == "on" && $reservation['name']) {
							$info_users .= '<span class="user_name">' . esc_html( $reservation['name'] ) . '</span>';
						}
						if (isset($this->theme_option["show_user_email"]) && $this->theme_option["show_user_email"] == "on" && $reservation['email']) {
							$info_users .= '<span class="user_email">' . esc_html( $reservation['email'] ) . '</span>';
						}
						if (isset($this->theme_option["show_user_status"]) && $this->theme_option["show_user_status"] == "on" && $reservation['status']) {
							$info_users .= '<span class="user_status">' . esc_html( $reservation['status'] ) . '</span>';
						}
						$info_users .= '</div>';
					}
					$info_users .= '</div>';
				}
			} 
			if ((isset($day_info["info_users"]) && $day_info["info_users"] != "") || (isset($this->theme_option["show_user_info"]) && $this->theme_option["show_user_info"] == "on" && $info_users && $date)) {
				$bookings .= '<div class="day-user-info-container">i<div class="day-user-info animated fadeInDownShort">' . $info_users . '</div></div>';
			}
			
			$bookings.= '</div></div>';
			if(strpos( $class, 'week-day-name') === false){
				if (isset($day_info["status"]) && $day_info["status"] == "available") {
					if (!(isset($this->theme_option["hide_count_available"]) && $this->theme_option["hide_count_available"] == "on")) {
						$available = esc_html( $day_info["available"] );
						if($hours_enabled){
							$available = $av_count;
						}
					} else {
						$available = "";
					}
					if(!(!isset($this->theme_option['hours_enabled']) && isset($day_info['hours']) && trim($day_info['hours'] != ""))){
						$bookings .= '<div class="day-availability">' . $available . ' <span class="day-av">'.esc_html( $this->for_tr["for_available"] ).'</span></div>';
					}
					
				} elseif (isset($day_info["status"]) && $day_info["status"] == "booked") {
					$bookings .= '<div class="day-availability">' .esc_html( $this->for_tr["for_booked"] ). '</div>';
				} elseif ((isset($day_info["status"]) && $day_info["status"] == "unavailable") || (isset($this->theme_option['unavailable_week_days']) && in_array($week_day,$this->theme_option['unavailable_week_days']))) {
					$bookings .= '<div class="day-availability">' .esc_html( $this->for_tr["for_unavailable"] ) . '</div>';
				}
				if (isset($day_info["price"]) && $day_info["price"] != "" && !(isset($this->theme_option['unavailable_week_days']) && in_array($week_day,$this->theme_option['unavailable_week_days']))) {
					if(!$hours_enabled){
						$bookings .= '<div class="day-price"><span class="new-price" data-price="' . esc_attr(wpdevart_bc_Library::number($day_info["price"])) . '" data-currency="' . $this->currency . '">' .   ((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? esc_html($this->currency) : '') . esc_attr($day_info["price"]) . (((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? esc_html($this->currency) : '') . '</span>';
						if (isset($day_info["marked_price"]) && $day_info["marked_price"] != "") {
							$bookings .= '<span class="old-price">' . ((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? esc_html($this->currency) : '') . esc_attr($day_info["marked_price"]) . (((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? esc_html($this->currency) : '') . '</span>';
						}
						$bookings .= '</div>';
					}
				}
				if((isset($this->theme_option['hours_enabled']) && $this->theme_option['hours_enabled'] == "on") && (isset($this->theme_option['show_hours_info']) && $this->theme_option['show_hours_info'] == "on") && isset($day_info["status"]) && $day_info["status"] == "available"){
					$bookings .= '<div class="wpdevart-day-hours animated fadeInUpShort">';
					$bookings .= $this->booking_calendar_day_hours(gmdate("Y-m-d",strtotime($date)));
					
					$bookings .= '</div>';
				}
			}
			$bookings .= '</div>';

			return $bookings;
		}
    }

    /*############  calendar cells function ################*/
	
	private function reserv_calendar_cell( $day, $class, $date = '' ) {
		$countries = wpdevart_bc_Library::get_countries();
		$date = gmdate("Y-m-d",strtotime($date));	
		$class = "";	
		$link_content = "";	
		$hide_price = (isset($this->theme_option['hide_price']) && $this->theme_option['hide_price'] == "on") ? true : false;
		$reservations = $this->get_reservation_row_calid($this->id,$date);
		if ($day != '') {
			$bookings = '<td class="' . $class . '">';
			$bookings.= '<div class="wpda-day-header div-for-clear"><div class="wpda-day-number">' . $day . '</div></div>';
				if($reservations) {
					foreach($reservations as $reservation) {
						$hour_html = "";
						$unique_id = $reservation["calendar_id"]."_".$reservation["single_day"];
						$day_hours = $this->get_date_data( $unique_id );
						$day_hours = json_decode((string) $day_hours, true);
						$form_data = $this->get_form_data($reservation["form"]);
						$extras_data = $this->get_extra_data($reservation);
						$class = "";
						if($reservation["check_in"] == $date) {
							/* "more": the text can go over the next days of the same reservation */
							$class = ($reservation["check_out"] > $date) ? "start more" : "start";
						} elseif($reservation["check_out"] == $date) {
							$class = "end";
						}
						$bookings .= '<div class="reservation-month reservation-month-'.intval( $reservation["id"] ).' '.esc_attr( $reservation["status"] ).' '.esc_attr( $class ).'">';
						if(($reservation["check_in"] == $date && $reservation["email"] == "") || ($reservation["single_day"] == $date && $reservation["email"] == "")) {
							$link_content = intval( $reservation["id"] );
						} elseif(($reservation["check_in"] == $date && $reservation["email"] != "") || ($reservation["single_day"] == $date && $reservation["email"] != "")) {
							$link_content = $reservation["email"];
						}elseif($reservation["check_in"] != $date) {
							$link_content = "";
						}
						if(isset($reservation["start_hour"]) && $reservation["start_hour"] != ""){
							$hour_html = esc_html( $reservation["start_hour"] );
						}
						if(isset($reservation["end_hour"]) && $reservation["end_hour"] != ""){
							$hour_html = $hour_html." - ".esc_html( $reservation["end_hour"] );
						}
						if($hour_html != ""){
							$hour_html = '<span class="form_info"><span class="form_label">'.esc_html__('Hour','booking-calendar').'</span> <span class="form_value">'.$hour_html.'</span></span>';
						}
						
						$content = '<div class="month-view-content"><div class="reserv-info-container">
									<h5>Details<span class="month_view_id">#'.intval( $reservation["id"] ).'</span></h5>
									'.$hour_html.'<span class="form_info"><span class="form_label">'.esc_html__('Item Count','booking-calendar').'</span> <span class="form_value">'.esc_html( $reservation["count_item"] ).'</span></span>';
							if(!$hide_price)	{	
									$content .= '<span class="form_info"><span class="form_label">'.esc_html__('Price','booking-calendar').'</span> <span class="form_value">'.((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? esc_html($reservation["currency"]) : '') . esc_html($reservation["price"]) . (((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? esc_html($reservation["currency"]) : '').'</span></span>
									<span class="form_info"><span class="form_label">'.esc_html__('Total Price','booking-calendar').'</span> <span class="form_value">'.((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? esc_html($reservation["currency"]) : '') . esc_html($reservation["total_price"]) . (((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? esc_html($reservation["currency"]) : '').'</span></span>';
							}
							$content .= '</div><div class="reserv-info-items div-for-clear">';
						/*Hours info*/
						
						if(isset($day_hours["hours"]) && count($day_hours["hours"])){
							$content .= "<div class='reserv-info-container hours_info'>
								<h5>".esc_html__('Hours','booking-calendar')."</h5>";
								$start = 0;
								$count = 0;
								foreach($day_hours["hours"] as $key => $hour) {
									if((string) $key === (string) $reservation["start_hour"]) {
										$start = 1;
									} 
									if($start == 1 && (!($reservation["end_hour"] == "" && $count == 1))) {
										$content .= "<span class='form_info'><span class='form_label'>".esc_html( $key )."</span> <span class='form_value'>".((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? esc_html( $reservation["currency"] ) : '').esc_html( $hour["price"] ).(((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? esc_html( $reservation["currency"] ) : '')."<span class='hour-info'>".wp_kses_post( stripslashes( $hour["info_users"] ) )."</span></span></span>";
									    $count += 1;
									}
									if((string) $key === (string) $reservation["end_hour"]){ 
										$start = 0;
									}
								}
							$content .= "</div>";
						} 		
						if(count($form_data)) {
							$content .= "<div class='reserv-info-container'>";
							$content .= "<h5>".esc_html__('Contact Information','booking-calendar')."</h5>";
							foreach($form_data as $form_fild_data) {
								if($form_fild_data['type'] == 'countries' && trim($form_fild_data['value']) != "") {
									$content .= "<span class='form_info'><span class='form_label'>". esc_html( wpdevart_bc_Library::translated_text($form_fild_data["label"]) ) ."</span> <span class='form_value'>". esc_html( isset( $countries[$form_fild_data["value"]] ) ? $countries[$form_fild_data["value"]] : '' ) ."</span></span>";
								} else {
									$content .= "<span class='form_info'><span class='form_label'>". esc_html( wpdevart_bc_Library::translated_text($form_fild_data["label"]) ) ."</span> <span class='form_value'>". wpdevart_bc_Library::answer_html($form_fild_data["value"]) ."</span></span>";
								}
							}
							$content .= "</div>";
						}
						if(count($extras_data)) {
							$content .= "<div class='reserv-info-container'>";
							$content .= "<h5>".esc_html__('Extra Information','booking-calendar')."</h5>";
							foreach($extras_data as $extra_data) {
								if($extra_data["group_label"] !== "") {
									$content .= "<h6>".esc_html( wpdevart_bc_Library::translated_text($extra_data["group_label"]) )."</h6>";
								}
								$content .= "<span class='form_info'><span class='form_label'>". esc_html( wpdevart_bc_Library::translated_text($extra_data["label"]) ) ."</span>"; 
								$content .= "<span class='form_value'>";
								if($extra_data["price_type"] == "percent") {
									$content .= "<span class='price-percent'>".esc_html( $extra_data["operation"] ).esc_html( $extra_data["price_percent"] )."%</span>";
									if(isset($extra_data["price"])) {
										$content .= "<span class='price'>".esc_html( $extra_data["operation"] ) .((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? esc_html($reservation["currency"]) : '') . esc_html( $extra_data["price"] ) . (((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? esc_html($reservation["currency"]) : '') ."</span>";
									}
								}else {
									if(isset($extra_data["price"])) {
										$content .= "<span class='price'>".esc_html( $extra_data["operation"] ) .((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? esc_html($reservation["currency"]) : '') . esc_html( $extra_data["price"] ) . (((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? esc_html($reservation["currency"]) : '') ."</span>";
									}
								}
								$content .= "</span></span>";
							}
							$content .= "<h6>".esc_html__('Price change','booking-calendar')."</h6>";
							$content .= "<span class='form_info'><span class='form_label'></span><span class='form_value'>".(($reservation["extras_price"]<0)? "" : "+").((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before") ? esc_html($reservation["currency"]) : '') . esc_html( $reservation["extras_price"] ) . (((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after") || !isset($this->theme_option['currency_pos'])) ? esc_html($reservation["currency"]) : '')."</span>"; 
							$content .= "</div>";
						}		
						$content .= '</div></div>';
						$bookings .= '<a href="" onclick="wpdevart_set_value(\'cur_id\',\''.intval( $reservation["id"] ).'\');wpdevart_set_value(\'task\',\'display_reservations\'); wpdevart_form_submit(event, \'reservations_form\')" class="month-view-link">'.esc_html( $link_content ).'</a>';
						$bookings .= $content.'</div>';
					}
				}
			$bookings .= '</td>';
			return $bookings;
		}
    }

	
	public function booking_form($class) {
		
		$input_atribute = '';
		$form_html = '';		
		$forms = '';		
		$style = !is_null($this->res) ? "style='display:block'" : "";
		$form_html .= '<div class="wpdevart-booking-form-container '.$class.'" id="wpdevart_booking_form_'.$this->booking_id.'" '.$style.'>';
		if (!isset($this->theme_option["auto_fill"])) {
			$input_atribute = "autocomplete='off'";
		}
		$form_html .= '<div class="wpdevart-booking-form"><form method="post" class="div-for-clear" enctype="multipart/form-data"><div class="wpdevart-check-section">';
		/* the theme is empty if the calendar was deleted */
		$type_days = isset($this->theme_option["type_days_selection"]) ? $this->theme_option["type_days_selection"] : "";
		if (isset($this->theme_option["enable_checkinout"]) && $this->theme_option["enable_checkinout"] == "on" && $type_days == "multiple_days" && !(isset($this->theme_option["hours_enabled"]) && $this->theme_option["hours_enabled"] == "on")) {
			$form_html .= '<div class="wpdevart-fild-item-container ">
				  '.$this->form_field_text(array('name'=>'form_checkin'.$this->booking_id,'class'=>'wpdevart_form_checkin','label'=>$this->for_tr["for_check_in"], 'readonly' => 'true',"value"=>(isset($this->res["check_in"]) ? $this->res["check_in"] : "") )).'</div>
				  <div class="wpdevart-fild-item-container ">'.$this->form_field_text(array('name'=>'form_checkout'.$this->booking_id,'class'=>'wpdevart_form_checkout','label'=>$this->for_tr["for_check_out"], 'readonly' => 'true',"value"=>(isset($this->res["check_out"]) ? $this->res["check_out"] : "") )).'</div>';
		} elseif (!isset($this->theme_option["enable_checkinout"]) && $type_days == "multiple_days" && !(isset($this->theme_option["hours_enabled"]) && $this->theme_option["hours_enabled"] == "on")) {
			$form_html .= '<input type="hidden" id="wpdevart_form_checkin'.$this->booking_id.'" name="wpdevart_form_checkin'.$this->booking_id.'" '.(isset($this->res["check_in"])? "value='".esc_attr( $this->res["check_in"] )."'" : "").'><label class="wpdevart_form_checkin wpdevart_none">'.esc_html( $this->for_tr["for_check_in"] ).'</label><input type="hidden" id="wpdevart_form_checkout'.$this->booking_id.'" name="wpdevart_form_checkout'.$this->booking_id.'" '.(isset($this->res["check_out"])? "value='".esc_attr( $this->res["check_out"] )."'" : "").'><label class="wpdevart_form_checkout wpdevart_none">'.esc_html( $this->for_tr["for_check_out"] ).'</label>';
		}  elseif ($type_days == "single_day" || (isset($this->theme_option["hours_enabled"]) && $this->theme_option["hours_enabled"] == "on")) {
			$form_html .= '<input type="hidden" id="wpdevart_single_day'.$this->booking_id.'" name="wpdevart_single_day'.$this->booking_id.'" '.(isset($this->res["single_day"])? "value='".esc_attr( $this->res["single_day"] )."'" : "").'>';
			if(isset($this->theme_option["hours_enabled"]) && $this->theme_option["hours_enabled"] == "on" && (isset($this->theme_option["type_hours_selection"]) && $this->theme_option["type_hours_selection"] == "multiple_hours")) {
				$form_html .= '<input type="hidden" id="wpdevart_start_hour'.$this->booking_id.'" name="wpdevart_start_hour'.$this->booking_id.'" '.(isset($this->res["start_hour"])? "value='".esc_attr( $this->res["start_hour"] )."'" : "").'><label class="wpdevart_form_checkin wpdevart_none">'.esc_html( $this->for_tr["for_start_hour"] ).'</label><input type="hidden" id="wpdevart_end_hour'.$this->booking_id.'" name="wpdevart_end_hour'.$this->booking_id.'" '.(isset($this->res["end_hour"])? "value='".esc_attr( $this->res["end_hour"] )."'" : "").'><label class="wpdevart_form_checkout wpdevart_none">'.esc_html( $this->for_tr["for_end_hour"] ).'</label>';
			} elseif(isset($this->theme_option["hours_enabled"]) && $this->theme_option["hours_enabled"] == "on" && (isset($this->theme_option["type_hours_selection"]) && $this->theme_option["type_hours_selection"] == "single_hour")) {
				$form_html .= '<input type="hidden" id="wpdevart_form_hour'.$this->booking_id.'" name="wpdevart_form_hour'.$this->booking_id.'" '.(isset($this->res["start_hour"])? "value='".esc_attr( $this->res["start_hour"] )."'" : "").'>';
			}
		}
		if (isset($this->theme_option["enable_night_count"]) && $this->theme_option["enable_night_count"] == "on" && !(isset($this->theme_option["hours_enabled"]) && $this->theme_option["hours_enabled"] == "on") ) {
			if($type_days == "multiple_days"){
			$nights = (!empty($this->res["check_in"]) && !empty($this->res["check_out"])) ? (string) abs($this->get_date_diff($this->res["check_in"],$this->res["check_out"])) : "";
			$form_html .= '<div class="wpdevart-fild-item-container ">
				  '.$this->form_field_text(array('name'=>'form_night_count'.$this->booking_id,'class'=>'wpdevart_form_night_count','label'=>$this->for_tr["for_night_count"], 'readonly' => 'true',"value"=>$nights )).'</div>'; 
			}
		}
		if (isset($this->theme_option["enable_number_items"]) && $this->theme_option["enable_number_items"] == "on") {
			$count_avab = array();
			$count = 0;
			if(!is_null($this->res)){
				if(isset($this->theme_option["hours_enabled"]) && $this->theme_option["hours_enabled"] == "on"){
					$count_avab = $this->get_hours_count($this->res["single_day"],$this->res["start_hour"],$this->res["end_hour"]);
				} else {
					$count_avab = $this->get_interval_dates(($this->res["check_in"] == ""? $this->res["single_day"] : $this->res["check_in"]),$this->res["check_out"]);
				}
				$count = $count_avab["min"];
			}
			$form_html .= $this->form_field_select(array('options'=>'','name'=>'count_item'.$this->booking_id,'class'=>'wpdevart_count_item','label'=>$this->for_tr["for_item_count"],"onchange"=>"change_count(this,".$this->booking_id.",'".((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before")? "before" : "after")."','".($this->currency)."')", "value"=>(isset($this->res["count_item"])? $this->res["count_item"] : 0),"count" =>$count,"view" => (isset($this->theme_option["count_item_view"]) && !is_admin()) ? $this->theme_option["count_item_view"] : ""));
		}
		if(isset($this->extra_field)) {
			$extra_fields = json_decode( $this->extra_field->data, true );
			$extra_title = $this->extra_field->title;
			$form_html .= '<div class="wpdevart-extras">';
			if (isset($this->theme_option["enable_extras_title"]) && $this->theme_option["enable_extras_title"] == "on") {
				$form_html .= '<h4 class="form_title">'.wpdevart_bc_Library::translated_text(esc_html($extra_title)).'</h4>';
			}
			$saved_extras = is_null($this->res) ? array() : json_decode( (string) $this->res["extras"], true );
			foreach($extra_fields as $key=>$extra_field) {
				if(empty($extra_field['items'])) {
					$extra_field['items'] = array();
				}
				$form_html .= $this->extra_field($extra_field, array_keys(wpdevart_bc_Extras::saved($key, $saved_extras)), $this->extra_view($key, $extra_field, $saved_extras));
			}
			$form_html .= '</div>';	
		}
		$form_html .= '</div>';
		/*FORM SECTION*/
		if(isset($this->form_data)) {
			$form_data = json_decode( $this->form_data->data, true );
			$form_title = wpdevart_bc_Library::translated_text($this->form_data->title);
			$form_html .= '<div class="wpdevart-form-section"><div class="wpdevart-reserv-info"><h4 class="form_title">'.esc_html( $this->for_tr["for_reservation"] ).'</h4>';
			if(isset($this->res)){
				$form_html .= '<div id="check-info-'.$this->booking_id.'" class="check-info " data-content="'.esc_attr( $this->for_tr["for_select_days"] ).'">';
				if(isset($this->res["check_in"]) && $this->res["check_in"] != ""){
					$form_html .= '<div class="reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_check_in"] ).'</span><span class="reserv_info_cell_value">'.esc_html( wpdevart_bc_Library::date_text($this->theme_option["date_format"], $this->res["check_in"]) ).'</span></div><div class="reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_check_out"] ).'</span><span class="reserv_info_cell_value">'.esc_html( wpdevart_bc_Library::date_text($this->theme_option["date_format"], $this->res["check_out"]) ).'</span></div>';
				} elseif(isset($this->res["single_day"])) {
					$form_html .= '<div class="reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_date"] ).'</span><span class="reserv_info_cell_value">'.esc_html( wpdevart_bc_Library::date_text($this->theme_option["date_format"], $this->res["single_day"]) ).'</span></div>';
				}
				if(isset($this->res["start_hour"]) && $this->res["start_hour"] != "" && isset($this->res["end_hour"]) && $this->res["end_hour"] != ""){
					$form_html .= '<div class="reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_start_hour"] ).'</span><span class="reserv_info_cell_value">'.esc_html( $this->res["start_hour"] ).'</span></div><div class="reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_end_hour"] ).'</span><span class="reserv_info_cell_value">'.esc_html( $this->res["end_hour"] ).'</span></div>';
				} elseif(isset($this->res["start_hour"]) && $this->res["start_hour"] != "") {
					$form_html .= '<div class="reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_hour"] ).'</span><span class="reserv_info_cell_value">'.esc_html( $this->res["start_hour"] ).'</span></div>';
				}
				if(isset($this->res["count_item"]) && isset($this->theme_option['enable_number_items'])){
					$form_html .= '<div class="reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_item_count"] ).'</span><span class="reserv_info_cell_value count_item">'.esc_html( $this->res["count_item"] ).'</span></div>';
				}
				if(isset($this->res["price"])){
					if(isset($this->theme_option["hours_enabled"]) && $this->theme_option["hours_enabled"] == "on"){
						$price = $this->get_hours_count($this->res["single_day"],$this->res["start_hour"],$this->res["end_hour"]);
					} else {
						$price = $this->get_interval_dates(($this->res["check_in"] == ""? $this->res["single_day"] : $this->res["check_in"]),$this->res["check_out"]);
					}
					$price = $price["price"];
					$form_html .= '<div class="reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_price"] ).'</span><span class="reserv_info_cell_value price" data-price="'.esc_attr( $price ).'"><span>'.esc_html( $this->res["price"] ).'</span>'.$this->currency.'</span></div>';
				}
				if(isset($this->res["extras"]) && $this->res["extras"] != ""){
					$saved_extras = json_decode($this->res["extras"], true);
					$i = 0;
					foreach(isset($extra_fields) ? $extra_fields : array() as $key => $extra_field) {
						if(empty($extra_field['items'])) {
							continue;
						}
						$saved_items = wpdevart_bc_Extras::saved($key, $saved_extras);
						/* a list has one row; checkboxes have a row for every item, the rows of the other items are hidden */
						$rows = array($key => count($saved_items) ? reset($saved_items) : null);
						if($this->extra_view($key, $extra_field, $saved_extras) === 'checkbox') {
							$rows = array();
							foreach($extra_field['items'] as $item_name => $item) {
								$rows[$key.wpdevart_bc_Extras::PART.$item_name] = null;
							}
							foreach($saved_items as $item_name => $item) {
								$rows[$key.wpdevart_bc_Extras::PART.$item_name] = $item;
							}
						}
						foreach($rows as $row_key => $item) {
							$form_html .= $this->extra_info_row($item ? $i++ : $i + 1, $row_key, $extra_field, $item);
						}
					}
					/* extras that were deleted after the booking */
					foreach((array) $saved_extras as $key => $item) {
						list($name) = wpdevart_bc_Extras::split($key);
						if(!isset($extra_fields[$name]) && is_array($item)) {
							$form_html .= $this->extra_info_row($i++, $key, array('label' => ''), $item);
						}
					}
				}
				if(isset($this->res["total_price"])){
					if(isset($this->res["sale_percent"]) && !empty($this->res["sale_percent"])){
						if(isset($this->res["sale_type"]) && $this->res["sale_type"] == "percent"){
							$sale_percent = wpdevart_bc_Library::before_discount($this->res);
							$form_html .= '<div class="wpdevart-total-price reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_total"] ).'</span><span class="reserv_info_cell_value total_price"><span class="start_total_price"><span>'.esc_html( $sale_percent ).'</span>'.$this->currency.'</span><span class="sale_total_price"><span class="sale_percent">-' . esc_html( $this->res["sale_percent"] ) . '%</span><span><span>' . esc_html( $this->res["total_price"] ) . '</span>'.$this->currency.'</span></span></span></div>';
						} else {
							$form_html .= '<div class="wpdevart-total-price reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_total"] ).'</span><span class="reserv_info_cell_value total_price"><span class="start_total_price"><span>'.esc_html( wpdevart_bc_Library::before_discount($this->res) ).'</span>'.$this->currency.'</span><span class="sale_total_price"><span class="sale_percent">-' . esc_html( $this->res["sale_percent"] ) .$this->currency.'</span><span><span>' . esc_html( $this->res["total_price"] ) . '</span>'.$this->currency.'</span></span></span></div>';
						}
						
					} else {
						$form_html .= '<div class="wpdevart-total-price reserv_info_row"><span class="reserv_info_cell">'.esc_html( $this->for_tr["for_total"] ).'</span><span class="reserv_info_cell_value total_price"><span class="start_total_price"><span>'.esc_html( $this->res["total_price"] ).'</span>'.$this->currency.'</span><span class="sale_total_price"></span></span></div>';
					}
				}
				$form_html .= '</div>';
			} else {
				$form_html .= '<div id="check-info-'.$this->booking_id.'" class="check-info " data-content="'.esc_attr( $this->for_tr["for_select_days"] ).'">'.esc_html( $this->for_tr["for_select_days"] ).'</div>';
			}
			$form_html .= '</div>';
			if (isset($this->theme_option["enable_form_title"]) && $this->theme_option["enable_form_title"] == "on") {
				$form_html .= '<h4 class="form_title">'.esc_html($form_title).'</h4>';
			}
			if(!is_null($this->res)){
				$forms = json_decode( $this->res["form"], true );
			}
			foreach($form_data as $form_field) {
				if(isset($form_field['type'])) {
					unset( $form_field['onchange'] );
					if($forms && isset($forms["wpdevart_".$form_field['name']])){
						$form_field['value'] = $forms["wpdevart_".$form_field['name']];
					}
					$func_name = "form_field_" . $form_field['type'];
					if(!($form_field['type'] == "recapthcha" && is_admin()) && method_exists($this,$func_name)) {
						$form_html .= $this->$func_name($form_field,$input_atribute);
					}
				}
			}
			if (isset($this->theme_option["enable_terms_cond"]) && $this->theme_option["enable_terms_cond"] == "on") {		  
				$form_html .= $this->form_field_checkbox(array('required'=>'on','name'=>'terms_cond'.$this->booking_id,'label'=>$this->for_tr["for_termscond"]),"","",$this->theme_option["terms_cond_link"]);
			}
			if(is_null($this->res)){
				$form_html .= '<button type="submit" class="wpdevart-submit"  id="wpdevart-submit'.$this->booking_id.'" name="wpdevart-submit'.$this->booking_id.'">'.esc_html( $this->for_tr["for_submit_button"] ).'<i class="fa fa-spinner fa-spin"></i></button></div>';
			}
		}
		$form_html .= '<input type="hidden" class="wpdevart_extra_price_value" id="wpdevart_extra_price_value'.$this->booking_id.'" name="wpdevart_extra_price_value'.$this->booking_id.'" value="'.((!is_null($this->res) && $this->res["extras_price"] != "") ? esc_attr( $this->res["extras_price"] ) : "").'">';
		$form_html .= '<input type="hidden" class="wpdevart_total_price_value" id="wpdevart_total_price_value'.$this->booking_id.'" name="wpdevart_total_price_value'.$this->booking_id.'" value="'.((!is_null($this->res) && $this->res["total_price"] != "") ? esc_attr( $this->res["total_price"] ) : "").'">';
		$form_html .= '<input type="hidden" class="wpdevart_price_value" id="wpdevart_price_value'.$this->booking_id.'" name="wpdevart_price_value'.$this->booking_id.'" value="'.((!is_null($this->res) && $this->res["price"] != "") ? esc_attr( $this->res["price"] ) : "").'">';
		$form_html .= '<input type="hidden" class="wpdevart_sale_type" id="wpdevart_sale_type'.$this->booking_id.'" name="wpdevart_sale_type'.$this->booking_id.'" value="'.((!is_null($this->res) && $this->res["sale_type"] != "") ? esc_attr( $this->res["sale_type"] ) : "").'">';
		$form_html .= '<input type="hidden" name="id" value="'.$this->booking_id.'">';
		$form_html .= '<input type="hidden" name="task" value="save">';
		$payment_infos = array("billing","shipping");
		foreach($payment_infos as $payment_info){
			if(!is_null($this->res) && isset($this->res["address_".$payment_info]) && $this->res["address_".$payment_info] != "" && $this->res["address_".$payment_info] != "[]") {
				$address = $this->get_form_data_rows(isset($this->theme_option[$payment_info."_address_form"]) ? $this->theme_option[$payment_info."_address_form"] : 0);
				if(!$address) {
					continue; /* the form of the address was deleted */
				}
				$form_data = json_decode( $address->data, true );
				$form_title = $address->title;
				if (isset($this->theme_option["enable_form_title"]) && $this->theme_option["enable_form_title"] == "on") {
					$form_html .= '<h4 class="form_title">'.esc_html($form_title).'</h4>';
				}
				if(!is_null($this->res)){
					$forms = json_decode( $this->res["address_".$payment_info], true );
				}
				foreach($form_data as $form_field) {
					if(isset($form_field['type'])) {
						unset( $form_field['onchange'] );
						if($forms && isset($forms["wpdevart_".$payment_info."_info_".$form_field['name']])){
							$form_field['value'] = $forms["wpdevart_".$payment_info."_info_".$form_field['name']];
						}
						
						$func_name = "form_field_" . $form_field['type'];
						if(!($form_field['type'] == "recapthcha" && is_admin()) && method_exists($this,$func_name)) {
							$form_html .= $this->$func_name($form_field,$input_atribute,$payment_info."_info_");
						}
					}
				}
			}
		}
		if(!is_null($this->res)){
			$form_html .= '<input type="hidden" name="reserv_id" value="'.intval( $this->res["id"] ).'">';
			$form_html .= '<input type="hidden" name="reserv_status" value="'.esc_attr( $this->res["status"] ).'">';
			$form_html .= '<input type="hidden" name="task" value="update_reservations">';
			$form_html .= '<button type="submit" class="wpdevart-submit wpdevart-submit-update"  id="wpdevart-submit'.$this->booking_id.'" name="wpdevart-update'.$this->booking_id.'">'.esc_html( $this->for_tr["for_submit_button"] ).'<i class="fa fa-spinner fa-spin"></i></button></div>';
		}
		$form_html .= '</form></div></div>';
		return $form_html;
	}
	
	private function form_field_text($form_field,$input_atribute='',$payment_info = ""){
		$form_field = self::esc_field_def( $form_field );
		$input_class = array();
		$readonly = '';
		$required = '';
		if(isset($form_field['required'])) {
			$required .= '<span class="wpdevart-required">*</span>';
			$input_class[] = 'wpdevart-required';
		}		
		if(isset($form_field['confirm_email']) && $form_field['confirm_email'] == "on" ) {
			$input_class[] = 'confirm_email';
		}		
		elseif(isset($form_field['isemail']) && $form_field['isemail'] == "on" ) {
			$input_class[] = 'wpdevart-email';
		}			
		if(isset($form_field['class']) && $form_field['class'] != "" ) {
			$input_class[] = $form_field['class'];
		}		
		if(isset($form_field['readonly']) && $form_field['readonly'] == "true" ) {
			$readonly = "readonly";
		} elseif(in_array('wpdevart-email', $input_class, true) || in_array('confirm_email', $input_class, true)) {
			$readonly = 'inputmode="email" autocapitalize="off" spellcheck="false"';
		}	
		if(count($input_class)) {
			$input_class = implode(" ",$input_class);
			$class = "class='".$input_class."'";
		} else {
			$class = "";
		}
		$field_html = '<div class="wpdevart-fild-item-container">
							<label for="wpdevart_'.$form_field['name'].'" '.$class.'>'.wpdevart_bc_Library::translated_text(esc_html($form_field['label'])).$required. '</label>';
		$field_html .= '<div class="wpdevart-elem-container div-for-clear" id="wpdevart_wrap_'.$form_field['name'].'">
				  <input type="text" id="wpdevart_'.$form_field['name'].'" name="wpdevart_'.$payment_info.$form_field['name'].'" '.$input_atribute.' '.$class.' ' .$readonly. ' '.(isset($form_field['value'])? "value='".esc_attr( $form_field['value'] )."'" : "").'>
			    </div>
		     </div>';
		return $field_html;
	}
	
	private function form_field_textarea($form_field,$input_atribute='',$payment_info = ""){
		$form_field = self::esc_field_def( $form_field );
		$input_class = '';
		$field_html = '<div class="wpdevart-fild-item-container">
							<label for="wpdevart_'.$form_field['name'].'">'.wpdevart_bc_Library::translated_text(esc_html($form_field['label'])).'</label>';
		if(isset($form_field['required'])) {
			$field_html .= '<span class="wpdevart-required">*</span>';
			$input_class = 'class="wpdevart-required"';
		}		
		$field_html .= '<div class="wpdevart-elem-container div-for-clear" id="wpdevart_wrap_'.$form_field['name'].'">
				  <textarea id="wpdevart_'.$form_field['name'].'" name="wpdevart_'.$payment_info.$form_field['name'].'" '.$input_class.'>'.(isset($form_field['value'])? esc_html( $form_field['value'] ) : "").'</textarea>
			    </div>
		     </div>';
		return $field_html;
	}
	
	private function form_field_select($form_field,$input_atribute='',$payment_info = ""){
		$form_field = self::esc_field_def( $form_field );
		$select_options = array();
		$multi_options = array();
		if((isset($form_field["count"]) && $form_field["count"] != 0) || (!is_null($this->res) && isset($form_field["count"]))){
			if(is_null($this->res)){
				for($i=1; $i<=$form_field["count"];$i++) {
					$select_options[] = $i;
				}
			} else {
				/* the number of the edited booking is always there; the places of an approved booking are in "count" (see wpdevart_bc_Blocked_Days::edit) */
				$count = max((int) $form_field["count"], (int) $this->res["count_item"]);
				for($i=1; $i<= $count; $i++) { 
					$select_options[] = $i;
				}
			}
		} else {
			$select_options = wpdevart_bc_Library::option_lines($form_field['options']);
		}
		
		$input_class = '';
		$field_html = '';
		if(count($select_options)){
			$field_html .= '<div class="wpdevart-fild-item-container">
								<label for="wpdevart_'.$form_field['name'].'">'.wpdevart_bc_Library::translated_text(esc_html($form_field['label'])).'</label>';
			if(isset($form_field['required'])) {
				$field_html .= '<span class="wpdevart-required">*</span>';
				$input_class = 'wpdevart-required ';
			}	
			if(isset($form_field['class']) && $form_field['class'] != "" ) {
				$input_class .= $form_field['class'];
			}			
			$field_html .= '<div class="wpdevart-elem-container div-for-clear" id="wpdevart_wrap_'.$form_field['name'].'"><select id="wpdevart_'.$form_field['name'].'" name="wpdevart_'.$payment_info.$form_field['name'].'"';
			if(isset($form_field['multi'])) {
				$field_html .= 'multiple="multiple"';
				if(isset($form_field["value"]) && $form_field["value"]){
					$multi_options = explode("|wpdev|",$form_field["value"]);
				}
			}
			if(isset($form_field['view']) && $form_field['view'] == 'buttons') {
				$field_html .= ' data-view="buttons" ';
			}
			if(isset($form_field['onchange'])) {
				$field_html .= 'onchange="'.$form_field['onchange'].'"'; /* only set by the plugin (item count), never from saved field definitions */
			}
			$field_html .= ' class="'.$input_class.'">';
			foreach($select_options as $select_option) {
				if(trim($select_option) != '') {
					$field_html .= '<option value="'.wpdevart_bc_Library::translated_text(esc_html($select_option)).'" '.(((isset($form_field["value"]) && $form_field["value"] == $select_option) || in_array($select_option,$multi_options))? "selected='selected'" : "").'>'.wpdevart_bc_Library::translated_text(esc_html($select_option)).'</option>';
				}
			}		  
			$field_html .= '</select>
					</div>
				 </div>';
		}
		else {
			$field_html .= esc_html__('No options','booking-calendar');
		}		
		return $field_html;
	}
	
	private function form_field_countries($form_field,$input_atribute='',$payment_info = ""){
		$form_field = self::esc_field_def( $form_field );
		$select_options = wpdevart_bc_Library::get_countries();
		$input_class = '';
		$field_html = '<div class="wpdevart-fild-item-container">
							<label for="wpdevart_'.$form_field['name'].'">'.wpdevart_bc_Library::translated_text(esc_html($form_field['label'])).'</label>';
		if(isset($form_field['required'])) {
			$field_html .= '<span class="wpdevart-required">*</span>';
			$input_class = 'wpdevart-required ';
		}	
		if(isset($form_field['class']) && $form_field['class'] != "" ) {
			$input_class .= $form_field['class'];
		}			
		$field_html .= '<div class="wpdevart-elem-container div-for-clear" id="wpdevart_wrap_'.$form_field['name'].'"><select id="wpdevart_'.$form_field['name'].'" name="wpdevart_'.$payment_info.$form_field['name'].'"';
		$field_html .= ' class="'.$input_class.'">';
		foreach($select_options as $code => $select_option) {
			$field_html .= '<option value="'.esc_html($code).'" '.((isset($form_field["value"]) && $form_field["value"] == $code)? "selected='selected'" : "").'>'.esc_html($select_option).'</option>';
		}		  
		$field_html .= '</select>
				</div>
			 </div>';		
		return $field_html;
	}
	
	private function form_field_recapthcha($form_field,$input_atribute='',$payment_info = ""){
		$form_field = self::esc_field_def( $form_field );
		wp_enqueue_script( 'wpdevart-recaptcha' ); /* Google reCAPTCHA is loaded only where a reCAPTCHA field is shown */
		$site_key = isset($this->global_settings["recaptcha_public_key"]) ? $this->global_settings["recaptcha_public_key"] : "";
		$input_class = '';
		$field_html = '<div class="wpdevart-fild-item-container">
							<label for="wpdevart_'.$form_field['name'].'">'.wpdevart_bc_Library::translated_text(esc_html($form_field['label'])).'</label>';
		if(isset($form_field['required'])) {
			$field_html .= '<span class="wpdevart-required">*</span>';
			$input_class = 'wpdevart-required ';
		}	
		if(isset($form_field['class']) && $form_field['class'] != "" ) {
			$input_class .= $form_field['class'];
		}			
		$field_html .= '<div class="wpdevart-elem-container div-for-clear" id="wpdevart_wrap_'.$form_field['name'].'">';
		$field_html .= '<div id="recaptcha' . $this->booking_id . '" class="g-recaptcha" data-sitekey="' . esc_attr( $site_key ) . '"></div>
				</div>
			 </div>';		
		return $field_html;
	}
	
	private function form_field_upload($form_field,$input_atribute='',$payment_info = ""){
		$form_field = self::esc_field_def( $form_field );
		$input_class = array("wpdevart-file");
		$required = '';
		/* the file of an edited booking */
		$saved_file = (isset($form_field['value']) && is_string($form_field['value'])) ? trim($form_field['value']) : '';
		if(isset($form_field['required'])) {
			$required = '<span class="wpdevart-required">*</span>';
			if($saved_file === '') {
				$input_class[] = 'wpdevart-required';
			}
		}				
		if(isset($form_field['class']) && $form_field['class'] != "" ) {
			$input_class[] = $form_field['class'];
		}	
		if(count($input_class)) {
			$input_class = implode(" ",$input_class);
			$class = "class='".$input_class."'";
		} else {
			$class = "";
		}
		$type = !empty($form_field['extensions']) ? $form_field['extensions'] : "";
		$max_size = !empty($form_field['max_size']) ? $form_field['max_size'] : "";
		$field_html = '<div class="wpdevart-fild-item-container">
							<label for="wpdevart_'.$form_field['name'].'" '.$class.'>'.wpdevart_bc_Library::translated_text(esc_html($form_field['label'])).$required. '</label>';
		$field_html .= '<div class="wpdevart-elem-container div-for-clear" id="wpdevart_wrap_'.$form_field['name'].'">
				  <input type="file" id="wpdevart_'.$form_field['name'].'" name="wpdevart_'.$payment_info.$form_field['name'].'" '.$input_atribute.' '.$class.' data-type="'. esc_html($type) . '" data-size="'. esc_html($max_size) . '">'
				  . (($saved_file !== '' && is_admin()) ? '<p class="wpdevart-saved-file"><a href="'.esc_url($saved_file).'" target="_blank" rel="noopener">'.esc_html(wp_basename($saved_file)).'</a>. '.esc_html__('Choose another file to replace it.','booking-calendar').'</p>' : '') . '
			    </div>
		     </div>';
		return $field_html;
	}
	
	/* How an extra is shown in this form. A booking with ticked items is edited with checkboxes, also in a version without them. */
	private function extra_view($key, $extra_field, $saved_extras){
		if(wpdevart_bc_Extras::has_parts($key, $saved_extras)) {
			return 'checkbox';
		}
		$view = wpdevart_bc_Extras::view($extra_field);
		/* the admin form has lists instead of buttons, and nothing is chosen when the booking has no item of this extra */
		if(is_admin() && $view !== 'checkbox') {
			$chosen = array_intersect_key(wpdevart_bc_Extras::saved($key, $saved_extras), $extra_field['items']);
			$view = ((!is_null($this->res) && !count($chosen)) || $view === 'choose') ? 'choose' : '';
		}
		return $view;
	}

	/* The row of an extra in the information of an edited booking. $item: the saved item, null when it was not chosen. */
	private function extra_info_row($i, $key, $extra_field, $item){
		$before = isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before";
		$price = 0;
		$percent = false;
		$op = "+";
		if($item) {
			$percent = $item["price_type"] == "percent";
			$price = $percent ? (floatval($this->res["price"]) * floatval($item["price_percent"])) / 100 : floatval($item["price_percent"]);
			$op = (isset($item["operation"]) && $item["operation"] == "-") ? "-" : "+";
		}
		return '<div class="wpdevart-extra-info wpdevart-extra-'.intval( $i ).' reserv_info_row wpdevart_'.esc_attr( $key ).($item ? '' : ' wpdevart_none').'" data-id="wpdevart_'.esc_attr( $key ).'"><span class="reserv_info_cell">'.esc_html( wpdevart_bc_Library::translated_text($extra_field["label"]) ).'</span><span class="reserv_info_cell_value"><span class="option_label">'.($item ? esc_html( wpdevart_bc_Library::translated_text($item["label"]) ) : '').'</span><span class="extra_percent" style="'.($percent ? "" : "display:none;").'">'.($percent ? esc_html( $item["price_percent"] ).'%' : '').'</span><span class="extra_price" data-extraprice="'.esc_attr( $item ? wpdevart_bc_Extras::unit_price($item, $extra_field, $this->res["count_item"]) : 0 ).'" data-extraop="'.$op.'" style="'.($price != 0 ? "display:inline-block;" : "display:none;").'"><span class="extra_price_value">'.($price != 0 ? $op.($before ? $this->currency : '').esc_html( round($price, 2) ).($before ? '' : $this->currency) : "").'</span></span><input type="hidden" class="extra_price_value" value="'.($price != 0 ? $op.esc_attr( $price ) : "").'"></span></div>';
	}

	/* $chosen: names of the chosen items, $view: see wpdevart_bc_Extras::view() */
	private function extra_field($extra_field, $chosen = array(), $view = ""){
		$select_options = $extra_field['items'];
		$input_class = '';
		$field_html = '';
		if(count($select_options)){
			$extra_field['name'] = esc_attr( $extra_field['name'] );
			$label = wpdevart_bc_Library::translated_text(esc_html($extra_field['label']));
			if(isset($extra_field['required']) && $view !== 'checkbox') {
				$input_class = "wpdevart-required";
			}		
			if(isset($extra_field['independent']) && $extra_field['independent'] == "on") {
				$input_class .= " wpdevart-independent";
			}	
			if(isset($extra_field['independent_counts']) && $extra_field['independent_counts'] == "on") {
				$input_class .= " wpdevart-independent_counts";
			}
			$on_change = 'onchange="change_extra(this,\''.((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before")? "before" : "after").'\',\''.($this->currency).'\')" class="wpdevart_extras '.$input_class.'"';
			if($view === 'checkbox') {
				$field_html .= '<div class="wpdevart-fild-item-container wpdevart-extra-checks">
								<label>'.$label.'</label>
								<div class="wpdevart-elem-container div-for-clear" id="wpdevart_wrap_'.$extra_field['name'].'" role="group" aria-label="'.esc_attr( wpdevart_bc_Library::translated_text($extra_field['label']) ).'">';
				foreach($select_options as $select_option) {
					$name = 'wpdevart_'.$extra_field['name'].wpdevart_bc_Extras::PART.esc_attr( $select_option["name"] );
					$field_html .= '<label class="wpdevart-extra-check"><input type="checkbox" '.$on_change.' id="'.$name.'" name="'.$name.'" '.$this->extra_item_data($select_option).(in_array((string) $select_option["name"], array_map('strval', $chosen), true) ? ' checked="checked"' : '').'> <span>'.$this->extra_item_text($select_option).'</span></label>';
				}
				return $field_html.'</div>
							 </div>';
			}
			$field_html .= '<div class="wpdevart-fild-item-container">
								<label for="wpdevart_'.$extra_field['name'].'">'.$label.'</label>';
			$field_html .= '<div class="wpdevart-elem-container div-for-clear" id="wpdevart_wrap_'.$extra_field['name'].'"><select '.($view === 'buttons' ? 'data-view="buttons" ' : '').$on_change.' id="wpdevart_'.$extra_field['name'].'" name="wpdevart_'.$extra_field['name'].'">';
			if($view === 'choose') {
				$field_html .= '<option value="" data-operation="+" data-type="price" data-price="0" data-label="">&mdash;</option>';
			}
			foreach($select_options as $select_option) {
				$field_html .= '<option value="'.esc_attr( $select_option["name"] ).'" '.$this->extra_item_data($select_option).' '.(in_array((string) $select_option["name"], array_map('strval', $chosen), true) ? "selected='selected'" : "").'>'.$this->extra_item_text($select_option).'</option>';
			}		  
			$field_html .= '</select>
					</div>
				 </div>';
		}
		else {
			$field_html .= esc_html__('No options','booking-calendar');
		}		
		return $field_html;
	}
	/* The price of an item for the script of the form. */
	private function extra_item_data($item){
		$op = ( isset( $item["operation"] ) && $item["operation"] == "-" ) ? "-" : "+";
		return 'data-operation="'.$op.'" data-type="'.esc_attr( $item["price_type"] ).'" data-price="'.esc_attr( wpdevart_bc_Library::number( $item["price_percent"] ) ).'" data-label="'.esc_attr( wpdevart_bc_Library::translated_text($item["label"]) ).'"';
	}
	/* The name of an item with its price. */
	private function extra_item_text($item){
		$op = ( isset( $item["operation"] ) && $item["operation"] == "-" ) ? "-" : "+";
		return esc_html( wpdevart_bc_Library::translated_text($item["label"]) ).' '.(($item["price_percent"])? '('.$op.(((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "before" && $item["price_type"] == "price") ? $this->currency : '') . esc_html( $item["price_percent"] ) . (((isset($this->theme_option['currency_pos']) && $this->theme_option['currency_pos'] == "after" && $item["price_type"] == "price") || !isset($this->theme_option['currency_pos'])) ? $this->currency : '')).(($item["price_type"] == "price")? "" : "%").')' : '');
	}
	
	private function form_field_checkbox($form_field,$input_atribute='',$payment_info="", $link=''){
		$form_field = self::esc_field_def( $form_field );
		$input_class = '';
		$field_html = '';
		$field_html .= '<div class="wpdevart-fild-item-container">';
		if($link != "") {
			$field_html .= '<label for="wpdevart_'.$form_field['name'].'"><a href="'.esc_url($link).'" target="_blank">'.wpdevart_bc_Library::translated_text(esc_html($form_field['label']));
			if(isset($form_field['required'])) {
				$field_html .= '<span class="wpdevart-required">*</span>';
			}
			
			$field_html .= '</a>';
		} else {
			$field_html .= '<label for="wpdevart_'.$form_field['name'].'">'.wpdevart_bc_Library::translated_text(esc_html($form_field['label']));
			
			if(isset($form_field['required'])) {
				$field_html .= '<span class="wpdevart-required">*</span>';
			}
		}
		if(isset($form_field['required'])) {
			$input_class = 'class="wpdevart-required"';
		}		
		$field_html .= '</label>';
		$field_html .= '<div class="wpdevart-elem-container div-for-clear" id="wpdevart_wrap_'.$form_field['name'].'">
				  <input type="checkbox" id="wpdevart_'.$form_field['name'].'" name="wpdevart_'.$payment_info.$form_field['name'].'" '.$input_class.'  '.((isset($form_field["value"]) && $form_field["value"] == "on")? "checked='checked'" : "").'>
			    </div>
		     </div>';
		return $field_html;
	}
	
			
	private function get_day($date, $type = 1) {
		$date      = gmdate('l', strtotime( $date ));
		return $date;
	}
	
	private function get_date_diff($date1, $date2) {
		$start = strtotime($date1);
		$end = strtotime($date2);
		$datediff = $start - $end;
		return floor($datediff/(60*60*24));
	}

	private function search_in_array($needle, $haystack) {
		$array_iterator = new RecursiveArrayIterator( $haystack );
		$iterator       = new RecursiveIteratorIterator( $array_iterator );
		while ($iterator->valid()) {
			if (( $iterator->current() == $needle )) {
				return $array_iterator->key();
			}
			$iterator->next();
		}
		return false;
	}
	
	
	private function calculate_date( $start_date, $action, $type ) {
		$date    = gmdate("Y-m-d", strtotime( gmdate( "Y-m-d", strtotime( $start_date ) ) . " " . $action . " " . $type ));
		$date    = explode('-', $date);
		$new_date = array(
			'year'  => $date[0],
			'month' => $date[1],
			'day'   => $date[2]
		);
		return $new_date;
	}

	private function get_month_name( $date, $type = 1 ) {
		$name       = gmdate('M', strtotime( $date ));
		return $name ;
	}

	/* Extensions a booking form upload field can accept (SVG and RAW are not allowed). */
	private static $upload_safe_exts = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff', 'psd', 'mpg', 'mpeg', 'mp3', 'pdf', 'doc', 'docx', 'xls', 'xlsx' );

	/* Allowed ext => mime map for one upload field: the field's extensions limited to the safe list. */
	private function get_upload_mimes( $field ) {
		$allowed = self::$upload_safe_exts;
		if ( isset( $field['extensions'] ) && is_string( $field['extensions'] ) && trim( $field['extensions'] ) !== '' ) {
			$admin_exts = preg_split( '/[\s,;|]+/', strtolower( $field['extensions'] ), -1, PREG_SPLIT_NO_EMPTY );
			foreach ( $admin_exts as $i => $admin_ext ) {
				$admin_exts[ $i ] = ltrim( $admin_ext, '.' );
			}
			$allowed = array_values( array_intersect( self::$upload_safe_exts, $admin_exts ) );
		}
		$mimes = array();
		foreach ( wp_get_mime_types() as $exts => $mime ) {
			foreach ( $allowed as $ext ) {
				if ( in_array( $ext, explode( '|', $exts ), true ) ) {
					$mimes[ $ext ] = $mime;
				}
			}
		}
		return $mimes;
	}

	/* Booking uploads stay in uploads/booking_calendar (same folder and URL as before). */
	public function booking_upload_dir( $dirs ) {
		$dirs['subdir'] = '/booking_calendar';
		$dirs['path']   = $dirs['basedir'] . '/booking_calendar';
		$dirs['url']    = $dirs['baseurl'] . '/booking_calendar';
		return $dirs;
	}

	/* Old .doc/.xls (OLE) and .psd files are reported with mime aliases WordPress does not list. */
	public function booking_filetype_aliases( $data, $file, $filename, $mimes, $real_mime = false ) {
		if ( ! empty( $data['ext'] ) && ! empty( $data['type'] ) ) {
			return $data;
		}
		$aliases = array(
			'doc' => array( 'application/vnd.ms-office', 'application/CDFV2', 'application/x-ole-storage' ),
			'xls' => array( 'application/vnd.ms-office', 'application/CDFV2', 'application/x-ole-storage' ),
			'psd' => array( 'image/vnd.adobe.photoshop', 'image/x-photoshop' ),
		);
		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( is_array( $mimes ) && isset( $aliases[ $ext ], $mimes[ $ext ] ) && in_array( $real_mime, $aliases[ $ext ], true ) ) {
			return array( 'ext' => $ext, 'type' => $mimes[ $ext ], 'proper_filename' => false );
		}
		return $data;
	}

	/*
	 * Saves the files of the upload fields of this calendar's form. A file is accepted only for a real
	 * upload field, only with an extension the field allows, only if its content matches the extension,
	 * and only within the field's size limit. Files get unguessable names.
	 * Sets $form['wpdevart_<field>'] to the file URL (same format as before) and returns the file paths.
	 */
	private function upload_form_files( $form_datas, &$form ) {
		$files = array();
		if ( empty( $_FILES ) || ! is_array( $form_datas ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reached from save_reserv() via the wpdevart_form_ajax request, whose nonce is checked by check_ajax_referer() in wpdevart_bc_calendar::wpdevart_form_ajax().
			return $files;
		}
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		add_filter( 'upload_dir', array( $this, 'booking_upload_dir' ) );
		add_filter( 'wp_check_filetype_and_ext', array( $this, 'booking_filetype_aliases' ), 10, 5 );
		foreach ( $form_datas as $field_key => $field ) {
			if ( ! is_array( $field ) || ! isset( $field['type'] ) || $field['type'] !== 'upload' ) {
				continue;
			}
			$input = 'wpdevart_' . $field_key;
			if ( ! isset( $_FILES[ $input ] ) || ! is_array( $_FILES[ $input ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by check_ajax_referer() in wpdevart_bc_calendar::wpdevart_form_ajax() (see above).
				continue;
			}
			$file = $_FILES[ $input ]; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked by check_ajax_referer() in wpdevart_bc_calendar::wpdevart_form_ajax(); the file array is validated below, renamed and handled by wp_check_filetype_and_ext() / wp_handle_upload().
			if ( ! isset( $file['name'], $file['tmp_name'], $file['error'], $file['size'] )
				|| ! is_string( $file['name'] ) || ! is_string( $file['tmp_name'] )
				|| (int) $file['error'] !== UPLOAD_ERR_OK || ! is_uploaded_file( $file['tmp_name'] ) ) {
				continue;
			}
			$max_size = isset( $field['max_size'] ) ? trim( (string) $field['max_size'] ) : '';
			if ( is_numeric( $max_size ) && (float) $max_size > 0 && (int) $file['size'] > (float) $max_size * 1024 ) {
				continue;
			}
			$mimes = $this->get_upload_mimes( $field );
			if ( empty( $mimes ) ) {
				continue;
			}
			$ext  = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
			$base = sanitize_file_name( pathinfo( $file['name'], PATHINFO_FILENAME ) );
			$base = substr( str_replace( '.', '-', $base ), 0, 50 );
			$file['name'] = ( $base !== '' ? $base . '-' : '' ) . wp_generate_password( 16, false, false ) . '.' . $ext;
			$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $mimes );
			if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
				continue;
			}
			if ( ! empty( $check['proper_filename'] ) ) {
				$file['name'] = $check['proper_filename'];
			}
			$result = wp_handle_upload( $file, array( 'test_form' => false, 'mimes' => $mimes ) );
			if ( is_array( $result ) && empty( $result['error'] ) && ! empty( $result['file'] ) && ! empty( $result['url'] ) ) {
				$form[ $input ] = esc_url_raw( $result['url'] );
				$files[]        = $result['file'];
			}
		}
		remove_filter( 'wp_check_filetype_and_ext', array( $this, 'booking_filetype_aliases' ), 10 );
		remove_filter( 'upload_dir', array( $this, 'booking_upload_dir' ) );
		if ( count( $files ) ) {
			self::protect_upload_dir();
		}
		return $files;
	}

	/* Creates uploads/booking_calendar if needed and blocks directory listing with an empty index file. */
	public static function protect_upload_dir() {
		if ( ! is_dir( WPDEVART_UPLOADS ) ) {
			wp_mkdir_p( WPDEVART_UPLOADS );
		}
		if ( is_dir( WPDEVART_UPLOADS ) && ! file_exists( WPDEVART_UPLOADS . 'index.html' ) ) {
			@file_put_contents( WPDEVART_UPLOADS . 'index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged
		}
	}

	/* The price that was counted here, with two decimals as the form shows it. A booking without a price has none. */
	private static function counted_price( $sent, $counted ) {
		return $sent === '' && ! $counted ? '' : wpdevart_bc_Library::price_text( $counted );
	}

	/*
	 * True if an hour of a day has begun. The name of an hour is a text of the owner: "09:00 AM - 10:00 AM", "9-10", "9 Uhr".
	 * An hour without a time ("Morning") is over with its day. $hours: all hours of the day, they show if "1:00" is in the afternoon.
	 */
	private static function hour_passed( $day, $hour, $hours ) {
		static $lists = array();
		$now   = self::get_now();
		$today = substr( $now, 0, 10 );
		if ( $day !== $today ) {
			return $day < $today;
		}
		$names = array_keys( (array) $hours );
		$list  = implode( "\n", $names );
		if ( ! isset( $lists[ $list ] ) ) {
			$lists[ $list ] = wpdevart_bc_Blocked_Days::hour_times( $names );
		}
		$hour = (string) $hour;
		if ( ! empty( $lists[ $list ][ $hour ] ) ) {
			$start = strtotime( $day ) + $lists[ $list ][ $hour ][0] * MINUTE_IN_SECONDS;
		} else {
			/* the first time in another text ("9:00 + 14:00"), or what PHP understands, for example "noon"; for PHP the letter "A" is a time zone */
			$text  = strpos( $hour, '-' ) !== false ? substr( $hour, 0, strpos( $hour, '-' ) ) : $hour;
			$text  = preg_match( '/(?<!\d)\d{1,2}:\d{2}(?!\d)\s*(?:[ap]m\b)?/i', $hour, $time ) ? $time[0] : $text;
			$start = preg_match( '/\d|noon|midnight/i', $text ) ? strtotime( $day . ' ' . $text ) : false;
			$start = $start === false ? strtotime( $day ) + DAY_IN_SECONDS : $start;
		}
		return $start < strtotime( $now );
	}

	/* If the form has a reCAPTCHA field, the posted answer must have been verified by wpdevart_captcha. */
	private static function check_recaptcha( $form_datas, $data ) {
		$has_recaptcha = false;
		foreach ( (array) $form_datas as $field ) {
			if ( is_array( $field ) && isset( $field['type'] ) && $field['type'] == 'recapthcha' ) {
				$has_recaptcha = true;
				break;
			}
		}
		if ( ! $has_recaptcha ) {
			return true;
		}
		$token = ( isset( $data['g-recaptcha-response'] ) && is_string( $data['g-recaptcha-response'] ) ) ? sanitize_text_field( $data['g-recaptcha-response'] ) : '';
		if ( $token === '' ) {
			return false;
		}
		$key = 'wpdevart_rc_' . md5( $token );
		/* delete_transient() succeeds for one request only, so an answer can be used once */
		if ( ! get_transient( $key ) || ! delete_transient( $key ) ) {
			return false;
		}
		return true;
	}

	public function save_reserv($data,$submit,$type = ""){
		global $wpdb;
		$item_count = 0;
		$save = false;
		$reserv_info = array();
		$send_mail = array();
		$emails = "";
		$name = "";
		$email_array = array();
		$name_array = array();
		$billing_form = array();
		$shipping_form = array();
		$resid = absint(wpdevart_bc_Library::getData($data, 'reserv_id', 'text', 0));
		$can_manage = wpdevart_bc_Library::can_manage_reservations() && wpdevart_bc_Library::can_edit_item('wpdevart_calendars', $this->id, 'calendar_page');
		/* Only users who can manage reservations of this calendar may update an existing reservation or set its status. */
		if(!$can_manage) {
			if($type == "update") {
				return 'wrong_data';
			}
			$resid = 0;
		} elseif(!wpdevart_bc_Library::can_edit_reservation($resid)) {
			return 'wrong_data';
		}
		if(isset($this->theme_option['enable_instant_approval']) && $this->theme_option['enable_instant_approval'] == "on") {
			$status = "approved";
		} else {
			$status = "pending";
		}
		/* an edited reservation keeps the status it has in the database */
		$own = $resid > 0 ? $wpdb->get_row($wpdb->prepare('SELECT calendar_id, single_day, check_in, check_out, start_hour, end_hour, count_item, status, price, total_price, extras, extras_price, sale_percent, sale_type, form, lang FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $resid),ARRAY_A) : null;
		if($own) {
			$own = wpdevart_bc_Bookings::exact_price($own, $resid);
			$status = $own['status'];
		}

		$form = array();
		$extras = array();
		$extra_data = array();
		
		
		foreach($data as $key=>$item) {
			if(strrpos($key,"form_field") !== false) {
				$form[$key] = sanitize_text_field($item);		
			}
			if(strrpos($key,"extra_field") !== false) {
				$extras[$key] = sanitize_text_field($item);		
			}
		}
		foreach($data as $key=>$item) {
			if(strrpos($key,"billing_info_form_field") !== false) {
				$billing_form[$key] = sanitize_text_field($item);		
			}
			if(strrpos($key,"shipping_info_form_field") !== false) {
				$shipping_form[$key] = sanitize_text_field($item);		
			}
		}
		
		
		/*FILE UPLOAD: files are saved after the price check, only for real upload fields (see upload_form_files)*/
		$files = array();
		$form_datas = isset($this->form_data->data) ? json_decode($this->form_data->data,true) : array();
		if(!is_array($form_datas)) {
			$form_datas = array();
		}
		foreach($form_datas as $field_key => $field_def) {
			$field_type = is_array($field_def) && isset($field_def['type']) ? $field_def['type'] : '';
			if($field_type == 'upload') {
				/* an upload field can only hold the URL of a file saved by the server */
				unset($form["wpdevart_".$field_key]);
			} elseif($field_type == 'textarea' && isset($form["wpdevart_".$field_key]) && is_string($data["wpdevart_".$field_key])) {
				/* a long text keeps its lines */
				$form["wpdevart_".$field_key] = sanitize_textarea_field($data["wpdevart_".$field_key]);
			}
		}
		

		$billing_form = json_encode($billing_form);
		$shipping_form = json_encode($shipping_form);
		$currency = (isset($this->currency) ? $this->currency : '');
		$check_in = wpdevart_bc_Library::getData($data, 'wpdevart_form_checkin'.$submit, 'text', '');
		$check_out = wpdevart_bc_Library::getData($data, 'wpdevart_form_checkout'.$submit, 'text', '');
		/* the dates of a visitor: only real days, written as the booking form sends them */
		if($check_in)
			$check_in = $can_manage ? gmdate("Y-m-d", strtotime($check_in)) : wpdevart_bc_Library::form_date($check_in);
		if($check_out)
			$check_out = $can_manage ? gmdate("Y-m-d",strtotime($check_out)) : wpdevart_bc_Library::form_date($check_out);
		
		$single_day = wpdevart_bc_Library::getData($data, 'wpdevart_single_day'.$submit, 'text', '');
		if($single_day)
			$single_day = $can_manage ? gmdate("Y-m-d",strtotime($single_day)) : wpdevart_bc_Library::form_date($single_day);
		/*Start hour or hour*/
		$start_hour = (isset($data['wpdevart_start_hour'.$submit]) ? sanitize_text_field(stripslashes( $data['wpdevart_start_hour'.$submit])) : (isset($data['wpdevart_form_hour'.$submit]) ? sanitize_text_field(stripslashes( $data['wpdevart_form_hour'.$submit])) : ""));
		$end_hour = wpdevart_bc_Library::getData($data, 'wpdevart_end_hour'.$submit, 'text', '');
		/* only the fields that belong to this calendar: hours of a day, one day or a stay */
		if(isset($this->theme_option['hours_enabled']) && $this->theme_option['hours_enabled'] == "on") {
			$check_in = "";
			$check_out = "";
			if(isset($this->theme_option['type_hours_selection']) && $this->theme_option['type_hours_selection'] == "single_hour") {
				$end_hour = "";
			}
		} else {
			$start_hour = "";
			$end_hour = "";
			if(isset($this->theme_option['type_days_selection']) && $this->theme_option['type_days_selection'] == "single_day") {
				$check_in = "";
				$check_out = "";
			} elseif((isset($this->theme_option['type_days_selection']) && $this->theme_option['type_days_selection'] == "multiple_days") || $check_in) {
				$single_day = "";
			}
		}
		/* the limits come first: below, the days of a stay are counted one by one, and a visitor could ask for millions of them */
		if($check_in && $check_out && abs(strtotime($check_out) - strtotime($check_in)) > 3500 * DAY_IN_SECONDS) {
			return 'wrong_data';
		}
		if(!$can_manage && !wpdevartCeck::check_dates($this->theme_option, array('single_day' => $single_day, 'check_in' => $check_in, 'check_out' => $check_out, 'price_for_night' => (isset($this->theme_option['price_for_night']) && $this->theme_option['price_for_night'] == "on")))) {
			return 'wrong_data';
		}
		$count_item = max(1, intval(wpdevart_bc_Library::getData($data, 'wpdevart_count_item'.$submit, 'text', 1)));
		$total_price = wpdevart_bc_Library::getData($data, 'wpdevart_total_price_value'.$submit, 'text', '');
		$sale_percent_value = wpdevart_bc_Library::getData($data, 'sale_percent_value'.$submit, 'text', '');
		$sale_type = (isset($data['wpdevart_sale_type'.$submit]) ? esc_html(stripslashes( $data['wpdevart_sale_type'.$submit])) : '');
		$price = wpdevart_bc_Library::getData($data, 'wpdevart_price_value'.$submit, 'text', '');
		$extras_price = wpdevart_bc_Library::getData($data, 'wpdevart_extra_price_value'.$submit, 'text', '');
		if(!is_numeric($sale_percent_value)) {
			$sale_percent_value = '';
		}
		if(!in_array($sale_type, array('percent', 'price', ''), true)) {
			$sale_type = '';
		}
		
		foreach($form_datas as $key => $form_data) {
			if(isset($form_data["isemail"]) && $form_data["isemail"]) {
				/* only a valid address can become a mail recipient */
				if(isset($form["wpdevart_".$key]) && $form["wpdevart_".$key] != "" && is_email($form["wpdevart_".$key])) {
					$email_array[] = sanitize_email($form["wpdevart_".$key]);
				}
			}
			if(isset($form_data["isname"]) && $form_data["isname"]) {
				if(isset($form["wpdevart_".$key]) && $form["wpdevart_".$key] != "") {
					$name_array[] = $form["wpdevart_".$key];
				}
			}
		}
        if(count($email_array)) {
			$emails = implode(",",$email_array);
		}
        if(count($name_array)) {
			$name = wpdevart_bc_Library::fit_column('wpdevart_reservations', 'name', implode(" ",$name_array));
		}
		
		/*day count: without the unavailable days of the week and, with a price for night, without the day of departure*/
		if($check_in) {
			$nights = isset($this->theme_option['price_for_night']) && $this->theme_option['price_for_night'] == "on";
			foreach(wpdevart_bc_Library::booking_days(array('check_in' => $check_in, 'check_out' => $check_out), $nights) as $stay_day) {
				if(!(isset($this->theme_option['unavailable_week_days']) && in_array(gmdate('w', strtotime($stay_day)),$this->theme_option['unavailable_week_days']))) {
					$item_count++;
				}
			}
		} else {
			$item_count = 1;
		}
	
		
		
		if(isset($single_day) && $single_day != "") {
			$unique_id = $this->id."_".$single_day;
			$day_hours = $this->get_date_data( $unique_id );
			$day_hours = json_decode((string) $day_hours, true);
		}
		$hour_count = 0;		
		if(isset($day_hours["hours"]) && count($day_hours["hours"])){
			$start = 0;
			foreach($day_hours["hours"] as $key => $hour) {
				if((string) $key === $start_hour) {
					$start = 1;
				} 
				if($start == 1 && (!($end_hour == "" && $hour_count == 1))) { 
					$hour_count += 1;
				}
				if((string) $key === $end_hour){ 
					$start = 0;
				}
			}
		}
		if($hour_count) {
			$item_count = $hour_count;
		}
		
		
		$extra_fields = isset($this->extra_field) ? (array) json_decode( $this->extra_field->data, true ) : array();
		$chosen_extras = wpdevart_bc_Extras::chosen($extras, $extra_fields, $can_manage);
		if(!$can_manage && wpdevart_bc_Extras::is_left_out($chosen_extras, $extra_fields)) {
			return 'wrong_data';
		}
		$extra_data = wpdevart_bc_Extras::data($chosen_extras, $extra_fields, $item_count, $count_item);
		$extra_data = json_encode($extra_data);
		$lng = strpos(get_locale(), "_") !== false ? substr( get_locale(), 0, strpos(get_locale(), "_")) : get_locale();
		if($own && (string) $own['lang'] !== '') {
			$lng = $own['lang']; /* the language of the guest, not of the user who edits the booking */
		}
		
		
		/*
		* Check price
		*/
		$check_data = array(
			'calendar_id' => $this->id,
			'check_in' => $check_in,
			'check_out' => $check_out,
			'single_day' => $single_day,
			'start_hour' => $start_hour,
			'end_hour' => $end_hour,
			'count_item' => $count_item,
			'total_price' => $total_price,
			'sale_percent' => $sale_percent_value,
			'sale_type' => $sale_type,
			'price' => $price,
			'extras_price' => $extras_price,
			'extras' => $extra_data,
			'day_count' => $item_count,
			'price_for_night' => (isset($this->theme_option['price_for_night']) && $this->theme_option['price_for_night'] == "on"),
			/* a booking from the booking form gets the checks of the form (open days and hours, no past dates, min/max stay); users who manage reservations may still book any day */
			'public' => !$can_manage,
		);
		/* an approved reservation that is edited may keep the places it already has */
		if($own && $own['status'] == 'approved' && $own['calendar_id'] == $this->id) {
			$check_data['own'] = $own;
		}
		/* a guest wants to book: the last moment to look at the calendars of other sites */
		if (!$can_manage) {
			do_action('wpdevart_booking_before_check', $this->id, $check_data);
		}
		/* an approved booking takes its places at once: nobody else may take them between the check and the saving */
		$lock = $status == "approved" ? 'calendar' . intval($this->id) : '';
		if($lock) {
			wpdevart_bc_Library::lock($lock, true);
		}
		if ($own && $own['calendar_id'] == $this->id && wpdevart_bc_Extras::is_same_booking($own, $check_data, $chosen_extras, $extra_fields)) {
			/* only the form was edited: the price stays, also when the prices of the calendar were changed after the booking */
			$check = true;
			$price = $own['price'];
			$total_price = $own['total_price'];
			$extra_data = $own['extras'];
			$extras_price = $own['extras_price'];
			$sale_percent_value = $own['sale_percent'];
			$sale_type = $own['sale_type'];
		} else {
			$tries = array(array());
			if ($own && $own['calendar_id'] == $this->id && wpdevart_bc_Extras::is_same_stay($own, $check_data)) {
				/* only the extras were changed: the days and the other extras keep the price they were booked for */
				$tries[] = array('extras' => json_encode(wpdevart_bc_Extras::kept(json_decode($extra_data, true), $own, $extra_fields)), 'kept_price' => $own['price']);
			}
			$check = false;
			$difference = 0;
			foreach ($tries as $try) {
				$counter = new wpdevartCeck($this->theme_option, $try + $check_data);
				if (!$counter->check_price()) {
					continue;
				}
				/* both ways can be right, with some cents between them: the one that the form shows */
				$new_difference = abs($counter->counted['total_price'] - (float) $total_price);
				if (!$check || $new_difference < $difference) {
					$check = true;
					$check_price = $counter;
					$difference = $new_difference;
					$extra_data = isset($try['extras']) ? $try['extras'] : $check_data['extras'];
				}
			}
			if ($check) {
				/* the prices of the form are saved only as they were counted here */
				$price = self::counted_price($price, $check_price->counted['price']);
				$extras_price = self::counted_price($extras_price, $check_price->counted['extras_price']);
				$total_price = self::counted_price($total_price, $check_price->counted['total_price']);
			}
		}
		/* reCAPTCHA: the answer must have been verified by the server (wpdevart_captcha) */
		if (!$check || (!$can_manage && !self::check_recaptcha($form_datas, $data))) {
			if($lock) {
				wpdevart_bc_Library::lock($lock, false);
			}
			return 'wrong_data';
		}
		$files = $this->upload_form_files($form_datas, $form);
		if($own) {
			/* a file that was not replaced stays */
			$own_form = json_decode((string) $own['form'], true);
			foreach($form_datas as $field_key => $field_def) {
				if(is_array($field_def) && isset($field_def['type'], $own_form['wpdevart_'.$field_key]) && $field_def['type'] == 'upload' && !isset($form['wpdevart_'.$field_key])) {
					$form['wpdevart_'.$field_key] = $own_form['wpdevart_'.$field_key];
				}
			}
		}
		$form = json_encode($form);
		
		
		
		if($resid > 0){	
			$old_reserv = wpdevart_bc_Bookings::get($resid);
			/* the addresses are only in the form when the booking has them */
			$addresses = array_filter(array('address_billing' => $billing_form, 'address_shipping' => $shipping_form), function($address) { return $address !== '[]'; });
			$save_in_db = $wpdb->update($wpdb->prefix . 'wpdevart_reservations', $addresses + array(    
			    'single_day' => $single_day,                       
				'check_in' => $check_in,         
				'check_out' => $check_out,         
				'start_hour' => $start_hour,         
				'end_hour' => $end_hour,         
				'count_item' => $count_item,         
				'price' => $price,         
				'total_price' => $total_price,         
				'extras' => $extra_data,         
				'extras_price' => $extras_price,         
				'form' => $form,         
				'email' => $emails,        
				'name' => $name,        
				'is_new' => 0,                  
				'sale_percent' => $sale_percent_value,     
			    'sale_type' => $sale_type,    
			    'lang' => $lng    
			  ), array('id' => $resid));
		} else {
			$save_in_db = $wpdb->insert($wpdb->prefix . 'wpdevart_reservations', array(
			'calendar_id' => $this->id,                       
			'single_day' => $single_day,                       
			'check_in' => $check_in,         
			'check_out' => $check_out,         
			'start_hour' => $start_hour,         
			'end_hour' => $end_hour,         
			'currency' => $currency,         
			'count_item' => $count_item,         
			'price' => $price,         
			'total_price' => $total_price,         
			'extras' => $extra_data,         
			'extras_price' => $extras_price,         
			'form' => $form,         
			'address_billing' => '',         
			'address_shipping' => '',         
			'email' => $emails,         
			'name' => $name,         
			'status' => $status,         
			'payment_method' => '',         
			'payment_status' => '',         
			'date_created' => gmdate('Y-m-d H:i',time()),        
			'is_new' => 1,        
			'sale_percent' => $sale_percent_value,     
			'sale_type' => $sale_type,     
			'lang' => $lng     
		  ), array(
			'%d', /*calendar_id*/
			'%s', /*single_day*/
			'%s', /*check_in*/
			'%s', /*check_out*/
			'%s', /*start_hour*/
			'%s', /*end_hour*/
			'%s', /*currency*/
			'%d', /*count_item*/
			'%s', /*price*/
			'%s', /*total_price*/
			'%s', /*extras*/
			'%s', /*extras_price*/
			'%s', /*form*/
			'%s', /*address_billing*/
			'%s', /*address_shipping*/
			'%s', /*email*/
			'%s', /*name*/
			'%s', /*status*/
			'%s', /*payment_method*/
			'%s', /*payment_status*/
			'%s', /*date_created*/
			'%d', /*is_new*/
			'%s', /*sale_value*/
			'%s', /*sale_type*/
			'%s' /*lang*/
		  ));
		}  
		
		 if(!$save_in_db && count($files)) {
			foreach($files as $uploaded_file) {
				wp_delete_file($uploaded_file);
			}
			$files = array();
		 }
		 if($save_in_db === 0) {
			$save = true; /* an edited reservation was sent without a change */
		 } elseif($save_in_db) {
			$save = true;
			if($resid > 0){
				$id = $resid;
			} else {
				$id = $wpdb->insert_id;
			}
			if($status == "approved") {
				if($resid > 0){
					$this->change_date_avail_count($id,true,"update",$old_reserv);
				} else{
					$this->change_date_avail_count($id,true,"insert",array());
				}
			}
			if($lock) {
				wpdevart_bc_Library::lock($lock, false);
				$lock = '';
			}
			$reserv_info = array(
			    'id' => $id,
				'calendar_id' => $this->id,                       
				'single_day' => $single_day,                       
				'check_in' => $check_in,         
				'check_out' => $check_out,         
				'start_hour' => $start_hour,         
				'end_hour' => $end_hour,         
				'currency' => $currency,         
				'count_item' => $count_item,         
				'price' => $price,         
				'total_price' => $total_price,         
				'extras' => $extra_data,         
				'extras_price' => $extras_price,         
				'form' => $form,         
				'email' => $emails,
                'sale_percent' => $sale_percent_value,
				'files' => $files,
                'sale_type' => $sale_type,				
                'lang' => $lng				
				);
				
			/*Send mails*/	
			$lib = new wpdevart_bc_Library();
		    $send_mail = $lib->send_mail( $reserv_info, 'book', $this->theme_option );
			if($resid > 0){
				wpdevart_bc_Bookings::event('updated', wpdevart_bc_Bookings::get($id), $old_reserv);
			} else {
				wpdevart_bc_Bookings::created($id);
			}
		 } 
		if($lock) {
			wpdevart_bc_Library::lock($lock, false);
		}
		$result = array($save, $send_mail, $reserv_info); 
		return $result;
	}
	
	public function get_styles(){
		if(isset($this->theme_option)){
			extract($this->theme_option);
		}
		
		$booking_colors_styles = "<style>";
		$has_design = !is_admin() && wpdevart_bc_Designs::current((array) $this->theme_option) !== '';
		if($has_design) {
			/* a design has its own colors */
			if(function_exists('wpdevart_bc_design_styles')) {
				$booking_colors_styles .= wpdevart_bc_design_styles($this->booking_id, $this->theme_option);
			}
		} elseif(function_exists('wpdevart_bc_color_styles')) {
			$booking_colors_styles .= wpdevart_bc_color_styles($this->booking_id, $this->theme_option);
		}
		if(isset($layout) && $layout == "form_right"){
			$booking_colors_styles .= 
			"#booking_calendar_container_".$this->booking_id." {
				width: ".(isset($calendar_width) ? esc_html($calendar_width) : '')."%;
			}
			#wpdevart_booking_form_".$this->booking_id."  {
				width: ".(isset($form_width) ? esc_html($form_width) : '')."%;
			}";
		}    
		if(isset($custom_css_enabled) && $custom_css_enabled == "on" && (!$has_design || wpdevart_bc_Designs::uses_css((array) $this->theme_option))){
			$booking_colors_styles .= $custom_css;
		}   
		   
		$booking_colors_styles .= "</style>";
		return $booking_colors_styles;
	}
	
	private function change_date_avail_count( $id,$approve,$type = "",$old_reserv = array() ){
		global $wpdb; 	
		$reserv_info = $wpdb->get_row($wpdb->prepare('SELECT calendar_id, single_day, check_in, check_out, start_hour, 	end_hour, count_item, status FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $id),ARRAY_A);
		if(!$reserv_info) {
			return;
		}
		$nights = isset($this->theme_option["price_for_night"]) && $this->theme_option["price_for_night"] == "on";
		/* an edited reservation first gives back the places it had */
		if($type == "update" && $approve === true && $old_reserv) {
			wpdevart_bc_Library::change_availability($reserv_info["calendar_id"], $old_reserv, false, $nights);
		}
		wpdevart_bc_Library::change_availability($reserv_info["calendar_id"], $reserv_info, $approve === true, $nights);
	}
	private function get_date_data( $unique_id ) {
		$parts = explode('_', $unique_id, 2);
		return wpdevart_bc_Blocked_Days::day((int) $parts[0], isset($parts[1]) ? $parts[1] : '');
	}
	
	private function get_reservation_row_calid( $id, $date, $status = array() ) {
		global $wpdb;
		$status_cond = '';
		$args = array();
		if (is_array($status) && count($status)) {
			// Only known statuses are used, each one bound through a placeholder.
			$status = array_values(array_intersect($status, array('approved', 'pending', 'canceled', 'rejected')));
			if (!count($status)) {
				return array();
			}
			$status_cond = " status IN (" . implode(',', array_fill(0, count($status), '%s')) . ") AND ";
			$args = $status;
		}
		$args = array_merge($args, array($id, $date, $date, $date));
		$rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE ' . $status_cond . ' calendar_id=%d and ((check_in <= %s and check_out >= %s) or single_day = %s)', $args),ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $status_cond holds only %s placeholders (array_fill), all values are passed in $args.
		return $rows;
	}
	private function get_form_data($form) {
		global $wpdb;
		if($form) {
			$form_value = json_decode((string) $form, true);
			$cal_id = $this->id;
			$form_id = $wpdb->get_var($wpdb->prepare('SELECT form_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
			$form_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $form_id));
			$form_info = json_decode((string) $form_info, true);
			if(isset($form_info['apply']) || isset($form_info['save']))	{
				array_shift($form_info);
			}
			foreach($form_info as $key=>$form_fild_info) { 
				if(isset($form_value["wpdevart_".$key])) {
					$form_info[$key]["value"] = $form_value["wpdevart_".$key];
				}
				else {
					$form_info[$key]["value"] = "";
				}
			}
		} else {
			$form_info = array();
		}
		return $form_info;
	} 
	
	private function get_extra_data($extra,$price = false) {
		global $wpdb;
		if($price !== false) {
			$price = $price;
			$extra = $extra;
		} else  {
			$price = $extra["price"];
			$extra = $extra["extras"];
		}
		if($extra) {
			$extras_value = json_decode((string) $extra, true);
			$cal_id = $this->id;
			$extra_id = $wpdb->get_var($wpdb->prepare('SELECT extra_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
			$extra_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $extra_id));
			$extra_info = $extra_info?json_decode((string) $extra_info, true):array();
			
			if(isset($extra_info['apply']) || isset($extra_info['save']))	{
				array_shift($extra_info);
			}
			$extra_info = wpdevart_bc_Extras::with_parts($extra_info, $extras_value);
			foreach($extras_value as $key=>$extra_value) { 
				if(isset($extra_info[$key])) {
					$extras_value[$key]["group_label"] = $extra_info[$key]["label"];
					if($extra_value['price_type'] == "percent") {
						$extras_value[$key]["price"] = wpdevart_bc_Library::price_text((floatval($price)*floatval($extra_value['price_percent']))/100);
					} else {
						$extras_value[$key]["price"] = wpdevart_bc_Library::price_text($extra_value['price_percent']);
					}
				}
				else {
					$extras_value[$key]["group_label"] = "";
				}
			}
		} else {
			$extras_value = array();
		}
		return $extras_value;
	} 
	
	private function  get_hours_count($single_day,$start_hour,$end_hour){
		$count_av = array();
		$price = 0;
		$day_data = json_decode(wpdevart_bc_Blocked_Days::day($this->id, $single_day),true);
		if(isset($day_data["hours"])){
			if($end_hour == "") {
				if(!isset($day_data["hours"][$start_hour])) {
					return array("min" => 0,"price" => 0);
				}
				$count_av[] = wpdevart_bc_Library::places($day_data["hours"][$start_hour]["available"]);
				$price += wpdevart_bc_Library::price_number($day_data["hours"][$start_hour]['price']);
			} else {
				/*multihour here*/
				if(count($day_data["hours"])) {
					$start = 0;					
					foreach($day_data["hours"] as $key => $hour) {
						if((string) $key === (string) $start_hour) {
							$start = 1;
						} 
						if($start == 1) {
							$count_av[] = wpdevart_bc_Library::places($day_data["hours"][$key]["available"]);
							$price += wpdevart_bc_Library::price_number($day_data["hours"][$key]['price']);
						}
						if((string) $key === (string) $end_hour) {
							$start = 0;
						}
					}
				}
			}
		}
		return array("min" => count($count_av) ? (int) min($count_av) : 0,"price" => $price);
	}
	
	private function  get_interval_dates($start_date,$end_date = ""){
		$id = 0;
		$selected_count = array(); // main genereted days
		$avaible_days_array = array();
		$result = array();
		$price = 0;
		$get_cur_call_all_dates = wpdevart_bc_Blocked_Days::rows($this->id);
		
		foreach($get_cur_call_all_dates as $key => $value){
			$avaible_days_array[$key] = $value['day'];		
		}
		if($end_date != ""){
			$date_diff = abs($this->get_date_diff($start_date,$end_date));
			if($date_diff > 3500){
				return array("min" => 0,"price" => 0);
			}
			for($i=0; $i <= $date_diff; $i++) {
				if(isset($this->theme_option['price_for_night']) && $this->theme_option['price_for_night'] == "on" && $i == $date_diff) {
					continue;
				}
				$day = gmdate( 'Y-m-d', strtotime($start_date. " +" . $i . " day" ));
				$week_day = gmdate('w', strtotime($start_date. " +" . $i . " day" ));
				if(!(isset($this->theme_option['unavailable_week_days']) && in_array($week_day,$this->theme_option['unavailable_week_days']))) {
					if(false !== $key = array_search($day,$avaible_days_array)){
						$data = json_decode((string) $get_cur_call_all_dates[$key]['data'],true);
						$selected_count[] = wpdevart_bc_Library::places($data['available']);
						$price += wpdevart_bc_Library::price_number($data['price']);
					}
				}
			}
		} else {
			if(isset($this->theme_option['hours_enabled']) && $this->theme_option['hours_enabled'] == "on") {
				$day = gmdate( 'Y-m-d', strtotime($start_date));
				$week_day = gmdate('w', strtotime($start_date));
				if(!(isset($this->theme_option['unavailable_week_days']) && in_array($week_day,$this->theme_option['unavailable_week_days']))) {
					if(false !== $key = array_search($day,$avaible_days_array)){
						$data = json_decode((string) $get_cur_call_all_dates[$key]['data'],true);
						if(isset($data['hours'])){
							foreach($data['hours'] as $hour){
								$selected_count[] = wpdevart_bc_Library::places($hour['available']);
								$price += wpdevart_bc_Library::price_number($hour['price']);
							}
						}
					}
				}
			} else{
				$day = gmdate( 'Y-m-d', strtotime($start_date));
				$week_day = gmdate('w', strtotime($start_date));
				if(!(isset($this->theme_option['unavailable_week_days']) && in_array($week_day,$this->theme_option['unavailable_week_days']))) {
					if(false !== $key = array_search($day,$avaible_days_array)){
						$data = json_decode((string) $get_cur_call_all_dates[$key]['data'],true);
						$selected_count[] = wpdevart_bc_Library::places($data['available']);
						$price += wpdevart_bc_Library::price_number($data['price']);
					}
				}	
			}
		}
		$result["min"] = 0;
		if(count($selected_count))
			$result["min"] = min($selected_count);
		$result["price"] = $price;
		return $result;
	}
	
	public function get_form_data_rows( $id ) {
		global $wpdb;
		$row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $id));
	   
		return $row;
	}  
	
	public static function get_animations_type_array($animation=''){
		if($animation=='' || $animation=='none')
			return '';
		if($animation=='random'){	
			return self::$list_of_animations[array_rand(self::$list_of_animations,1)];
		}
		return in_array($animation, self::$list_of_animations, true) ? $animation : '';
	}

	/* Escapes the admin-defined parts of a form field definition that are printed inside HTML attributes. */
	private static function esc_field_def( $form_field ) {
		if ( isset( $form_field['name'] ) ) {
			$form_field['name'] = esc_attr( $form_field['name'] );
		}
		if ( isset( $form_field['class'] ) ) {
			$form_field['class'] = esc_attr( $form_field['class'] );
		}
		return $form_field;
	}
	
	/* Now on the clock of the site. */
	public static function get_now(){
		return current_time( 'mysql' );
	}

}
