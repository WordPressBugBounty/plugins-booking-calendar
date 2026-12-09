<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_ControllerReservations {
	private $model;
	private $view;

	public function __construct() {
		require_once(WPDEVART_PLUGIN_DIR . "/admin/models/Reservations.php");
		$this->model = new wpdevart_bc_ModelReservations();
		require_once(WPDEVART_PLUGIN_DIR . "/admin/views/Reservations.php");
		$this->view = new wpdevart_bc_ViewReservations($this->model);
	}

	public function perform() {
		$task = wpdevart_bc_Library::get_value('task');
		$id = wpdevart_bc_Library::get_value('id', 0);
		$action = wpdevart_bc_Library::get_value('action');
		/* a user who can not edit other users' calendars can only work with the reservations of their own calendars ('id' of the save task is the form number, not a reservation) */
		if (! self::can_access_requested_reservations($task === 'save' ? 0 : $id)) {
			wpdevart_bc_Library::deny_access();
		}
		if (method_exists($this, $task)) {
			$this->$task($id);
		} else {
			$this->display_reservations();
		}
	}

	/* True if the current user may work with the requested calendar, the reservation $res_id and the selected reservations. */
	public static function can_access_requested_reservations($res_id = 0) {
		if (! wpdevart_bc_Library::can_edit_item('wpdevart_calendars', wpdevart_bc_Library::get_value('calendar_id', 0), 'calendar_page') || ! wpdevart_bc_Library::can_edit_reservation($res_id)) {
			return false;
		}
		$selected = (isset($_POST['check_for_action']) && is_array($_POST['check_for_action'])) ? array_map('intval', wp_unslash($_POST['check_for_action'])) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the selected ids to check them; the task itself verifies its nonce.
		foreach ($selected as $selected_id) {
			if (! wpdevart_bc_Library::can_edit_reservation($selected_id)) {
				return false;
			}
		}
		return true;
	}

	private function display_reservations($id = 0, $send_mail = array()) {
		$this->view->display_reservations($id, $send_mail);
	}

	private function display_month_reservations() {
		$this->view->display_month_reservations();
	}

	private function edit($id) {
		$this->view->edit($id);
	}

	private function delete($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$send_mail = array();
		$res_status = $this->model->get_reservation_row($id);
		$delete_res = $wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $id));
		if ($delete_res) {
			if ($res_status["status"] == "approved") {
				$this->change_date_avail_count($id, false, $res_status);
			}
			if ($res_status["status"] != 'rejected') {
				$send_mail = $this->send_mail($id, "deleted", $res_status);
			}
		}
		$this->display_reservations(0, $send_mail);
	}

	private function add() {
		$this->view->add();
	}

	private function save($id) {
		$calendar_id = wpdevart_bc_Library::get_value("calendar_id", 0);
		if (isset($_POST["wpdevart-submit" . $id])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only tests whether the public booking form (no nonce by design, see includes/main_class.php) was submitted; no value is read and wpdevart_booking_calendar() is called without form data, so no reservation is saved here.
			$booking_obg = new wpdevart_bc_calendar();
			$result = $booking_obg->wpdevart_booking_calendar($calendar_id);
			echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar/booking-form HTML from wpdevart_Main (includes/main_class.php, includes/booking_class.php), which escape every dynamic value where the markup is built; it holds <form>, <input>, <script> and data-* markup that wp_kses would strip.
		}
		$this->display_reservations();
	}

	private function delete_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$send_mail = array();
		$check_for_action = (isset($_POST['check_for_action']) ? array_map('intval', (array) wp_unslash($_POST['check_for_action'])) : '');
		foreach ($check_for_action as $check) {
			$res_status = $this->model->get_reservation_row($check);
			$delete_res = $wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $check));
			if ($delete_res) {
				if ($res_status["status"] == "approved") {
					$this->change_date_avail_count($check, false, $res_status);
				}
				if ($res_status["status"] != 'rejected') {
					$send_mail = $this->send_mail($check, "deleted", $res_status);
				}
			}
		}
		$this->display_reservations(0, $send_mail);
	}

	private function approve_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$send_mail = array();
		$check_for_action = (isset($_POST['check_for_action']) ? array_map('intval', (array) wp_unslash($_POST['check_for_action'])) : '');
		foreach ($check_for_action as $check) {
			$update_res = $wpdb->update(
				$wpdb->prefix . 'wpdevart_reservations',
				array(
					'status' => "approved",
					'is_new' => 0
				),
				array('id' => $check),
				array('%s', '%d'),
				array('%d')
			);
			if ($update_res) {
				$this->change_date_avail_count($check, true);
				$send_mail = $this->send_mail($check, "approved");
			}
		}

		$this->display_reservations(0, $send_mail);
	}

	private function canceled_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$send_mail = array();
		$check_for_action = (isset($_POST['check_for_action']) ? array_map('intval', (array) wp_unslash($_POST['check_for_action'])) : '');
		foreach ($check_for_action as $check) {
			$res_status = $this->model->get_reservation_row($check);
			$update_res = $wpdb->update(
				$wpdb->prefix . 'wpdevart_reservations',
				array(
					'status' => "canceled",
					'is_new' => 0
				),
				array('id' => $check),
				array('%s', '%d'),
				array('%d')
			);
			if ($update_res) {
				if ($res_status["status"] == "approved") {
					$this->change_date_avail_count($check, false);
				}
				$send_mail = $this->send_mail($check, "canceled");
			}
		}
		$this->display_reservations(0, $send_mail);
	}

	private function reject_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$send_mail = array();
		$check_for_action = (isset($_POST['check_for_action']) ? array_map('intval', (array) wp_unslash($_POST['check_for_action'])) : '');
		foreach ($check_for_action as $check) {
			$res_status = $this->model->get_reservation_row($check);
			$update_res = $wpdb->update(
				$wpdb->prefix . 'wpdevart_reservations',
				array(
					'status' => "rejected",
					'is_new' => 0
				),
				array('id' => $check),
				array('%s', '%d'),
				array('%d')
			);
			if ($update_res) {
				if ($res_status["status"] == "approved") {
					$this->change_date_avail_count($check, false);
				}
				$send_mail = $this->send_mail($check, "rejected");
			}
		}
		$this->display_reservations(0, $send_mail);
	}


	private function approve($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$send_mail = array();
		$update_res = $wpdb->update(
			$wpdb->prefix . 'wpdevart_reservations',
			array(
				'status' => "approved",
				'is_new' => 0
			),
			array('id' => (int) $id),
			array('%s', '%d'),
			array('%d')
		);
		if ($update_res) {
			$this->change_date_avail_count($id, true);
			$send_mail = $this->send_mail($id, "approved");
		}

		$this->display_reservations(0, $send_mail);
	}

	private function canceled($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$send_mail = array();
		$res_status = $this->model->get_reservation_row($id);
		$update_res = $wpdb->update(
			$wpdb->prefix . 'wpdevart_reservations',
			array(
				'status' => "canceled",
				'is_new' => 0
			),
			array('id' => (int) $id),
			array('%s', '%d'),
			array('%d')
		);
		if ($update_res) {
			if ($res_status["status"] == "approved") {
				$this->change_date_avail_count($id, false);
			}
			$send_mail = $this->send_mail($id, "canceled");
		}
		$this->display_reservations(0, $send_mail);
	}
	private function reject($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$send_mail =  array();
		$res_status = $this->model->get_reservation_row($id);
		$update_res = $wpdb->update(
			$wpdb->prefix . 'wpdevart_reservations',
			array(
				'status' => "rejected",
				'is_new' => 0
			),
			array('id' => (int) $id),
			array('%s', '%d'),
			array('%d')
		);
		if ($update_res) {
			if ($res_status["status"] == "approved") {
				$this->change_date_avail_count($id, false);
			}
			$send_mail = $this->send_mail($id, "rejected");
		}
		$this->display_reservations(0, $send_mail);
	}
	private function mark_read($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$update_res = $wpdb->update(
			$wpdb->prefix . 'wpdevart_reservations',
			array('is_new' => 0),
			array('id' => (int) $id),
			array('%d'),
			array('%d')
		);
		$this->display_reservations(0, array());
	}
	private function mark_read_selected($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		if (isset($_POST['check_for_action'])) {
			$check_for_action = (isset($_POST['check_for_action']) ? array_map('intval', (array) wp_unslash($_POST['check_for_action'])) : '');
			$update_res = $wpdb->query($wpdb->prepare('UPDATE ' . $wpdb->prefix . 'wpdevart_reservations SET is_new=0 WHERE id IN (' . implode(',', array_fill(0, count($check_for_action), '%d')) . ')', $check_for_action));
		}
		$this->display_reservations(0, array());
	}
	public function export_as_csv() {
		global $wpdb;
		if (! self::can_access_requested_reservations()) {
			wpdevart_bc_Library::deny_access();
		}
		$calendar_id = wpdevart_bc_Library::get_value("calendar_id", 0);
		$reservations = $this->model->get_reservations_for_export();

		$form_id = $wpdb->get_var($wpdb->prepare('SELECT form_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $calendar_id));
		$form_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $form_id));
		$extra_id = $wpdb->get_var($wpdb->prepare('SELECT extra_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $calendar_id));
		$extra_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $extra_id));
		$theme_value = $this->model->get_theme_rows();
		$currency = (is_array($theme_value) && isset($theme_value['currency'])) ? $theme_value['currency'] : 'USD';
		$currency = wpdevart_bc_get_currency($currency);

		if (!empty($reservations)) {
			$title = $this->model->get_calendar_title();
			$reservations = $this->model->get_form_data_new($reservations, $form_info);
			$reservations = $this->model->get_extra_data_new($reservations, $extra_info, $currency);

			$form_lables = $this->model->get_labels($form_info);
			$extra_lables = $this->model->get_labels($extra_info);
			$col_names = array_merge(array(
				"id" => "ID",
				"calendar_id" => "Calendar ID",
				"single_day" => "Single Day",
				"check_in" => "Check In",
				"check_out" => "Check Out",
				"start_hour" => "Start Hour",
				"end_hour" => "End Hour",
				"count_item" => "Count Item",
				"price" => "Price",
				"total_price" => "Total Price",
				"extras_price" =>  "Extras Price",
				"status" => "Status",
				"payment_method" => "Payment Method",
				"payment_status" => "Payment Status",
				"date_created" => "Created Date"
			), $form_lables, $extra_lables);

			/* the CSV is built in memory (no temporary file in the uploads folder) */
			$output = fopen('php://temp', 'w+'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in-memory php://temp stream for fputcsv(), no file is written to disk (WP_Filesystem has no stream API).

			foreach ($col_names as $i => $name) {
				$col_names[$i] = ltrim($name, '=+-@');
			}
			fputcsv($output, $col_names, ",");

			foreach ($reservations as $index => $record) {
				foreach ($record as $i => $rec) {
					$record[$i] = ltrim($rec, '=+-@');
				}
				fputcsv($output, $record, ",");
			}

			rewind($output);
			$txtfilecontent = stream_get_contents($output);
			fclose($output); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes the in-memory php://temp stream opened above.
			$filename = str_replace(array('"', "\r", "\n", '/', chr(92)), '', $title) . "_" . gmdate('Ymd') . ".csv";
			header('Content-Encoding: UTF-8');
			header('content-type: application/csv; charset=UTF-8');
			header("Content-Disposition: attachment; filename=\"$filename\"");
			echo "\xEF\xBB\xBF";
			echo $txtfilecontent; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- body of a CSV file download (Content-Disposition: attachment), not HTML; built with fputcsv() above with formula prefixes stripped, HTML escaping would corrupt the data.
		}
	}

	public function change_date_avail_count($id, $approve, $reserv_info_del = "") {
		global $wpdb;
		$theme_rows = $this->model->get_theme_rows();
		if ($reserv_info_del == "") {
			$reserv_info = $this->model->get_reservation_row($id);
		} else {
			$reserv_info = $reserv_info_del;
		}
		$cal_id = $reserv_info["calendar_id"];
		if (isset($reserv_info["count_item"])) {
			$count_item = $reserv_info["count_item"];
		} else {
			$count_item = 1;
		}
		if ($reserv_info["single_day"] == "") {
			$start_date = $reserv_info["check_in"];
			$date_diff = abs($this->get_date_diff($reserv_info["check_in"], $reserv_info["check_out"]));
			for ($i = 0; $i <= $date_diff; $i++) {
				if (isset($theme_rows["price_for_night"]) && $theme_rows["price_for_night"] == "on"  && $i == $date_diff) {
					continue;
				}
				$day = gmdate('Y-m-d', strtotime($start_date . " +" . $i . " day"));
				$unique_id = $cal_id . "_" . $day;
				$day_data = json_decode($this->model->get_date_data($unique_id), true);
				if ($approve === true) {
					$day_data["available"] = $day_data["available"] - $count_item;
					if ($day_data["available"] == 0) {
						$day_data["status"] = "booked";
					}
				} else {
					$day_data["available"] = $day_data["available"] + $count_item;
					$day_data["status"] = "available";
				}
				$day_info_jsone = json_encode($day_data);
				$update_in_db = $wpdb->update(
					$wpdb->prefix . 'wpdevart_dates',
					array(
						'calendar_id' => $cal_id,
						'day' => $day,
						'data' => $day_info_jsone,
					),
					array('unique_id' => $unique_id),
					array('%d', '%s', '%s'),
					array('%s')
				);
			}
		} else {
			$unique_id = $cal_id . "_" . $reserv_info["single_day"];
			$day_data = json_decode($this->model->get_date_data($unique_id), true);
			if ($approve === true) {
				if ($reserv_info["end_hour"] == "" && $reserv_info["start_hour"] == "") {
					$day_data["available"] = $day_data["available"] - $count_item;
				} else {
					if (isset($day_data["hours"])) {
						if ($reserv_info["end_hour"] == "") {
							$day_data["hours"][$reserv_info["start_hour"]]["available"] =  $day_data["hours"][$reserv_info["start_hour"]]["available"] - $count_item;
							if ($day_data["hours"][$reserv_info["start_hour"]]["available"] == 0) {
								$day_data["hours"][$reserv_info["start_hour"]]["status"] = "booked";
							}
							$count = 1;
						} else {
							/*multihour here*/
							if (count($day_data["hours"])) {
								$start = 0;
								$count = 0;
								foreach ($day_data["hours"] as $key => $hour) {
									if ($key == $reserv_info["start_hour"]) {
										$start = 1;
									}
									if ($start == 1) {
										$day_data["hours"][$key]["available"] =  $day_data["hours"][$key]["available"] - $count_item;
										$count += 1;
									}
									if ($key == $reserv_info["end_hour"]) {
										$start = 0;
									}
									if ($day_data["hours"][$key]["available"] == 0) {
										$day_data["hours"][$key]["status"] = "booked";
									}
								}
							}
						}
						$day_data["available"] = $day_data["available"] - ($count_item * $count);
					}
				}
				if ($day_data["available"] == 0) {
					$day_data["status"] = "booked";
				}
			} else {
				if ($reserv_info["end_hour"] == "" && $reserv_info["start_hour"] == "") {
					$day_data["available"] = $day_data["available"] + $count_item;
				} else {
					if ($reserv_info["end_hour"] == "") {
						$day_data["hours"][$reserv_info["start_hour"]]["available"] =  $day_data["hours"][$reserv_info["start_hour"]]["available"] + $count_item;
						$day_data["hours"][$reserv_info["start_hour"]]["status"] = "available";
						$count = 1;
					} else {
						/*multihour here*/
						if (count($day_data["hours"])) {
							$start = 0;
							$count = 0;
							foreach ($day_data["hours"] as $key => $hour) {
								if ($key == $reserv_info["start_hour"]) {
									$start = 1;
								}
								if ($start == 1) {
									$day_data["hours"][$key]["available"] =  $day_data["hours"][$key]["available"] + $count_item;
									$count += 1;
									if ($day_data["hours"][$key]["available"] != 0) {
										$day_data["hours"][$key]["status"] = "available";
									}
								}
								if ($key == $reserv_info["end_hour"]) {
									$start = 0;
								}
							}
						}
					}
					$day_data["available"] = $day_data["available"] + ($count_item * $count);
				}
				$day_data["status"] = "available";
			}
			$day_info_jsone = json_encode($day_data);
			$update_in_db = $wpdb->update(
				$wpdb->prefix . 'wpdevart_dates',
				array(
					'calendar_id' => $cal_id,
					'day' => $reserv_info["single_day"],
					'data' => $day_info_jsone,
				),
				array('unique_id' => $unique_id),
				array('%d', '%s', '%s'),
				array('%s')
			);
		}
	}

	private function send_mail($res_id, $type, $reserv_info_del = "") {
		if ($reserv_info_del == "") {
			$data = $this->model->get_reservation_row($res_id);
		} else {
			$data = $reserv_info_del;
		}
		$theme_rows = $this->model->get_theme_rows($data["calendar_id"]);
		$lib = new wpdevart_bc_Library();
		return $lib->send_mail($data, 'reservation', $theme_rows, $type);
	}


	private function get_date_diff($date1, $date2) {
		$start = strtotime($date1);
		$end = strtotime($date2);
		$datediff = $start - $end;
		return floor($datediff / (60 * 60 * 24));
	}
}
