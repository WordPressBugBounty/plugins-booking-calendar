<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_ControllerCalendars {
	private $model;
	private $view;

	public function __construct() {
		require_once(WPDEVART_PLUGIN_DIR . "/admin/models/Calendars.php");
		$this->model = new wpdevart_bc_ModelCalendars();
		require_once(WPDEVART_PLUGIN_DIR . "/admin/views/Calendars.php");
		$this->view = new wpdevart_bc_ViewCalendars($this->model);
	}

	public function perform() {
		$task = wpdevart_bc_Library::get_value('task');
		$id = wpdevart_bc_Library::get_value('id', 0);
		/* a user who can not edit other users' calendars can only open and change their own */
		if (! wpdevart_bc_Library::can_edit_requested_items('wpdevart_calendars', 'calendar_page')) {
			wpdevart_bc_Library::deny_access();
		}
		$action = wpdevart_bc_Library::get_value('action');
		if (method_exists($this, $task)) {
			$this->$task($id);
		} else {
			$this->display_calendars();
		}
	}


	private function display_calendars() {
		$this->view->display_calendars();
	}

	private function add() {
		$this->view->edit_calendars();
	}

	private function edit($id, $current_date = "") {
		$current_date = wpdevart_bc_Library::get_value('current_date');
		$this->view->edit_calendars($id, $current_date);
	}

	private function save($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'save_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$theme_options = array();
		$calendar_days = $this->model->get_db_days($id);
		if ($id) {
			$ids = $this->model->get_ids($id);
			$theme_options = $this->model->get_setting_row($ids["theme_id"]);
		}
		$start_date = wpdevart_bc_Library::getData($_POST, 'start_date', 'text', '');
		$end_date = wpdevart_bc_Library::getData($_POST, 'end_date', 'text', '');
		$current_date = wpdevart_bc_Library::getData($_POST, 'current_date', 'text', '');

		$hours_enabled = ((isset($theme_options['hours_enabled']) && $theme_options['hours_enabled'] == 'on') ? 'on' : '');
		$hours_interval_enabled = ((isset($theme_options['hours_interval_enabled']) && $theme_options['hours_interval_enabled'] == 'on') ? 'on' : '');

		$title = wpdevart_bc_Library::getData($_POST, 'title', 'text', '');
		$theme_id = wpdevart_bc_Library::getData($_POST, 'theme_id', 'text', '');
		$form_id = wpdevart_bc_Library::getData($_POST, 'form_id', 'text', '');
		$extra_id = wpdevart_bc_Library::getData($_POST, 'extra_id', 'text', '');
		$user = get_current_user_id();

		if ($id != 0) {
			$save = $wpdb->update($wpdb->prefix . 'wpdevart_calendars', array(
				'title' => $title,
				'hours_enabled' => $hours_enabled,
				'hours_interval_enabled' => $hours_interval_enabled,
				'theme_id' => $theme_id,
				'form_id' => $form_id,
				'extra_id' => $extra_id
			), array('id' => intval($id)), array('%s', '%s', '%s', '%d', '%d', '%d'));
		} else {
			$save = $wpdb->insert($wpdb->prefix . 'wpdevart_calendars', array(
				'user_id' => $user,
				'title' => $title,
				'hours_enabled' => $hours_enabled,
				'hours_interval_enabled' => $hours_interval_enabled,
				'theme_id' => $theme_id,
				'form_id' => $form_id,
				'extra_id' => $extra_id
			), array(
				'%d',
				'%s',
				'%s',
				'%s',
				'%d',
				'%d',
				'%d'
			));
			$id = $wpdb->get_var('SELECT MAX(id) FROM ' . $wpdb->prefix . 'wpdevart_calendars');
		}

		$date_diff = abs($this->get_date_diff($start_date, $end_date));
		if ($date_diff > 0) {
			for ($i = 0; $i <= $date_diff; $i++) {
				$day = gmdate('Y-m-d', strtotime($start_date . " +" . $i . " day"));
				$week_name = strtolower(gmdate('l', strtotime($start_date . " +" . $i . " day")));
				$week_day = gmdate('w', strtotime($start_date . " +" . $i . " day"));

				/*day info*/
				$day_info = self::get_info($_POST, $hours_enabled, $hours_interval_enabled, $week_name);
				$day_info_jsone = $day_info["day_info_jsone"];
				$day_av = $day_info["day_av"];
				$number_availability = $day_info["number_availability"];

				/**/

				$exists = 0;
				foreach ($calendar_days as $calendar_day) {
					if (in_array($id . "_" . $day, $calendar_day)) {
						$exists = 1;
						break;
					}
				}
				if (!(isset($theme_options['unavailable_week_days']) && in_array($week_day, $theme_options['unavailable_week_days']))) {
					if ($exists) {
						if (isset($_POST['dalete_data'])) {
							$wpdb->query(
								$wpdb->prepare("DELETE FROM " . $wpdb->prefix . "wpdevart_dates WHERE unique_id = %s", $id . "_" . $day)
							);
						} else {
							$update_in_db = $wpdb->update($wpdb->prefix . 'wpdevart_dates', array(
								'calendar_id' => $id,
								'day' => $day,
								'data' => $day_info_jsone,
							), array('unique_id' => $id . "_" . $day), array('%d', '%s', '%s'), array('%s'));
						}
					} else {
						if (!($number_availability == 0 || ($hours_enabled == "on" && $day_av == 0))) {
							$save_in_db = $wpdb->insert($wpdb->prefix . 'wpdevart_dates', array(
								'unique_id' => $id . "_" . $day,
								'calendar_id' => $id,
								'day' => $day,
								'data' => $day_info_jsone,
							), array(
								'%s',
								'%d',
								'%s',
								'%s',
							));
						}
					}
				}
			}
		} elseif ($date_diff == 0 && $start_date) {
			$day = gmdate('Y-m-d', strtotime($start_date));
			$week_name = strtolower(gmdate('l', strtotime($start_date)));
			$week_day = gmdate('w', strtotime($start_date));


			/*day info*/
			$day_info = self::get_info($_POST, $hours_enabled, $hours_interval_enabled, $week_day);
			$day_info_jsone = $day_info["day_info_jsone"];
			$day_av = $day_info["day_av"];
			$number_availability = $day_info["number_availability"];
			/**/

			$exists = 0;
			foreach ($calendar_days as $calendar_day) {
				if (in_array($id . "_" . $day, $calendar_day)) {
					$exists = 1;
					break;
				}
			}
			if (!(isset($theme_options['unavailable_week_days']) && in_array($week_day, $theme_options['unavailable_week_days']))) {
				if ($exists) {
					if (isset($_POST['dalete_data'])) {
						$wpdb->query(
							$wpdb->prepare("DELETE FROM " . $wpdb->prefix . "wpdevart_dates WHERE unique_id = %s", $id . "_" . $day)
						);
					} else {
						$update_in_db = $wpdb->update($wpdb->prefix . 'wpdevart_dates', array(
							'calendar_id' => $id,
							'day' => $day,
							'data' => $day_info_jsone,
						), array('unique_id' => $id . "_" . $day), array('%d', '%s', '%s'));
					}
				} else {
					if (!($number_availability == 0 || ($hours_enabled == "on" && $day_av == 0))) {
						$save_in_db = $wpdb->insert($wpdb->prefix . 'wpdevart_dates', array(
							'unique_id' => $id . "_" . $day,
							'calendar_id' => $id,
							'day' => $day,
							'data' => $day_info_jsone,
						), array(
							'%s',
							'%d',
							'%s',
							'%s',
						));
					}
				}
			}
		}
		if (isset($_POST["save"])) {
			$this->display_calendars();
		} else {
			wpdevart_bc_Library::redirect(add_query_arg(array(
				'page' => 'wpdevart-calendars',
				'task' => 'edit',
				'current_date' => rawurlencode($current_date),
				'id' => intval($id)
			), admin_url('admin.php')));
		}
	}

	private static function get_info($data, $hours_enabled, $hours_interval_enabled, $week_day) {
		$type = wpdevart_bc_Library::getData($data, 'selection_type', 'text', 'overall');
		$day = ($type == 'overall' ? "" : "_" . $week_day);

		$days_availability = wpdevart_bc_Library::getData($data, 'days_availability' . $day, 'text', 'overall');
		$number_availability = isset($data['number_availability' . $day]) ? wpdevart_bc_Library::getData($data, 'number_availability' . $day, 'text', 1, ($data['number_availability' . $day] != "")) : 1;
		$price = wpdevart_bc_Library::getData($data, 'price' . $day, 'text', '');
		$marked_price = wpdevart_bc_Library::getData($data, 'marked_price' . $day, 'text', '');
		$info_users = wpdevart_bc_Library::getData($data, 'info_users' . $day, 'text', '');
		$info_admin = wpdevart_bc_Library::getData($data, 'info_admin' . $day, 'text', '');
		$hours = ((isset($data['day_hours' . $day])) ? $data['day_hours' . $day] : array());
		$hours_info = array();
		$day_av = 0;
		if (isset($hours['hour_value']) && count($hours['hour_value'])) {
			for ($i = 0; $i < count($hours['hour_value']); $i++) {
				if ($hours['hours_number_availability'][$i] == "") {
					$hours['hours_number_availability'][$i] = 1;
				}
				$hours_info[$hours['hour_value'][$i]] = array("status" => $hours['hours_availability'][$i], "available" => $hours['hours_number_availability'][$i], "info_users" => $hours['hour_info'][$i], "price" => $hours['hour_price'][$i], "marked_price" => $hours['hours_marked_price'][$i]);
				if ($hours['hours_availability'][$i] == "available") {
					$day_av += $hours['hours_number_availability'][$i];
				}
			}
		}

		if ($hours_enabled == "on") {
			$day_info = array("status" => $days_availability, "available" => $day_av, "info_users" => $info_users, "info_admin" => $info_admin, "price" => "hours_price", "marked_price" => "hours_marked_price", "hours_enabled" => "on",  "hours_interval_enabled" => $hours_interval_enabled, "hours" => $hours_info);
		} else {
			$day_info = array("status" => $days_availability, "available" => $number_availability, "info_users" => $info_users, "info_admin" => $info_admin, "price" => $price, "marked_price" => $marked_price);
		}
		$day_info_jsone = json_encode($day_info);
		//var_dump($day , $day_info); die;
		return array(
			"day_info_jsone" => $day_info_jsone,
			"number_availability" => $number_availability,
			"day_av" => $day_av
		);
	}

	private function get_date_diff($date1, $date2) {
		$start = strtotime($date1);
		$end = strtotime($date2);
		$datediff = $start - $end;
		return floor($datediff / (60 * 60 * 24));
	}

	private function delete($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'delete_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $id));
		$this->display_calendars();
	}

	private function delete_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'delete_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$check_for_action = ((isset($_POST['check_for_action']) && is_array($_POST['check_for_action'])) ? array_map('intval', wp_unslash($_POST['check_for_action'])) : '');
		foreach ($check_for_action as $check) {
			$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $check));
		}
		$this->display_calendars();
	}
}
