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
		/* only the tasks of the page: the other methods do not check a nonce */
		$tasks = array('display_reservations', 'timeline', 'display_month_reservations', 'edit', 'delete', 'add', 'save', 'delete_selected', 'approve_selected', 'canceled_selected', 'reject_selected', 'approve', 'canceled', 'reject', 'mark_read', 'mark_read_selected');
		if (in_array($task, $tasks, true)) {
			$this->$task($id);
		} else {
			$this->display_reservations();
		}
	}

	/* True if the current user may work with the requested calendar, the reservation $res_id and the selected reservations. */
	public static function can_access_requested_reservations($res_id = 0) {
		$calendar_id = (int) wpdevart_bc_Library::get_value('calendar_id', 0);
		if (($calendar_id !== 0 && ! wpdevart_bc_Library::can_edit_reservations_of($calendar_id)) || ! wpdevart_bc_Library::can_edit_reservation($res_id)) {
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

	/* all calendars side by side (Extended) */
	private function timeline() {
		if (WPDEVART_PRO != 'extended') {
			$this->display_reservations();
			return;
		}
		$this->view->timeline();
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
		$send_mail = wpdevart_bc_Bookings::delete((int) $id);
		$this->display_reservations(0, $send_mail ? $send_mail : array());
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
		$send_mail = array();
		foreach (self::selected_ids() as $check) {
			$sent = wpdevart_bc_Bookings::delete($check);
			if ($sent) {
				$send_mail = $sent;
			}
		}
		$this->display_reservations(0, $send_mail);
	}

	private function approve_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		$this->change_status_selected("approved");
	}

	private function canceled_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		$this->change_status_selected("canceled");
	}

	private function reject_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		$this->change_status_selected("rejected");
	}

	private function approve($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		$this->display_reservations(0, $this->change_status($id, "approved"));
	}

	private function canceled($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		$this->display_reservations(0, $this->change_status($id, "canceled"));
	}

	private function reject($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
			die('Sorry, your nonce did not verify.');
		}
		$this->display_reservations(0, $this->change_status($id, "rejected"));
	}

	/* The reservations selected in the list; the nonce is checked by the calling task. */
	private static function selected_ids() {
		return (isset($_POST['check_for_action']) && is_array($_POST['check_for_action'])) ? array_map('intval', wp_unslash($_POST['check_for_action'])) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- every task that uses it verifies its nonce first.
	}

	private function change_status_selected($status) {
		$send_mail = array();
		foreach (self::selected_ids() as $check) {
			$sent = $this->change_status($check, $status);
			if ($sent) {
				$send_mail = $sent;
			}
		}
		$this->display_reservations(0, $send_mail);
	}

	/* Sets the status of a reservation. If it already has this status, it is only marked as read. */
	private function change_status($id, $status) {
		global $wpdb;
		$sent = wpdevart_bc_Bookings::set_status((int) $id, $status);
		if ($sent === false) {
			$wpdb->update($wpdb->prefix . 'wpdevart_reservations', array('is_new' => 0), array('id' => (int) $id), array('%d'), array('%d'));
			return array();
		}
		return $sent;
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
		$check_for_action = self::selected_ids();
		if (count($check_for_action)) {
			$update_res = $wpdb->query($wpdb->prepare('UPDATE ' . $wpdb->prefix . 'wpdevart_reservations SET is_new=0 WHERE id IN (' . implode(',', array_fill(0, count($check_for_action), '%d')) . ')', $check_for_action));
		}
		$this->display_reservations(0, array());
	}

	/* One line of the export. fputcsv() does not double a quote after a backslash, so a text could leave its cell; a spreadsheet knows only doubled quotes. */
	private static function csv_line($values) {
		$cells = array();
		foreach ($values as $value) {
			$cells[] = preg_match('/[",\\\\\s]/', $value) ? '"' . str_replace('"', '""', $value) . '"' : $value;
		}
		return implode(',', $cells) . "\n";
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

		if (is_array($reservations)) {
			$title = $calendar_id ? (string) $this->model->get_calendar_title() : 'reservations';
			if ($calendar_id && $form_info) {
				$form_lables = $this->model->get_labels($form_info);
				$reservations = $this->model->get_form_data_new($reservations, $form_info);
			} else {
				/* all calendars: every calendar has its own form, so its fields are written as text into one column */
				$form_lables = array("form" => "Form");
				foreach ($reservations as $index => $reservation) {
					$reservations[$index]["form"] = $this->model->form_as_text($reservation["form"], $reservation["calendar_id"]);
				}
			}
			if ($calendar_id && $extra_info) {
				$extra_lables = $this->model->get_labels($extra_info);
				$reservations = $this->model->get_extra_data_new($reservations, $extra_info, $currency);
			} else {
				$extra_lables = array("extras" => "Extras");
				foreach ($reservations as $index => $reservation) {
					$reservations[$index]["extras"] = $this->model->extras_as_text($reservation);
				}
			}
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
				$col_names[$i] = ltrim((string) $name, '=+-@');
			}
			fwrite($output, self::csv_line($col_names)); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- in-memory php://temp stream, see above.

			foreach ($reservations as $record) {
				/* every value goes under its own column name; a text can not start like a spreadsheet formula, a number keeps its sign */
				$line = array();
				foreach ($col_names as $i => $name) {
					$value = isset($record[$i]) ? (string) $record[$i] : '';
					/* a phone number like "+374 10 123456" keeps its plus sign, a spreadsheet can not count with it */
					$value = is_numeric($value) || preg_match('/^\+\d[\d ().]*$/', $value) ? $value : ltrim($value, "=+-@\t\r");
					/* in many countries a spreadsheet starts a new cell at every ";", also inside a text */
					$line[] = preg_replace('/([;\t\r\n]\s*)([=+\-@])/', "$1'$2", $value);
				}
				fwrite($output, self::csv_line($line)); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- in-memory php://temp stream, see above.
			}

			rewind($output);
			$txtfilecontent = stream_get_contents($output);
			fclose($output); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes the in-memory php://temp stream opened above.
			$filename = str_replace(array('"', "\r", "\n", '/', chr(92)), '', $title) . "_" . gmdate('Ymd') . ".csv";
			header('Content-Type: text/csv; charset=UTF-8');
			header("Content-Disposition: attachment; filename=\"$filename\"");
			echo "\xEF\xBB\xBF";
			echo $txtfilecontent; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- body of a CSV file download (Content-Disposition: attachment), not HTML; built with csv_line() above with formula prefixes stripped, HTML escaping would corrupt the data.
		}
	}


}
