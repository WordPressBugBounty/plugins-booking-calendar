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
		if (in_array($task, array('add', 'edit', 'save', 'delete', 'delete_selected'), true)) {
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
		$post = wp_unslash($_POST);
		$text = array();
		foreach (array('title', 'theme_id', 'form_id', 'extra_id', 'start_date', 'end_date', 'current_date') as $key) {
			$text[$key] = wpdevart_bc_Library::getData($post, $key, 'text', '');
		}
		if (wpdevart_bc_Day_Form::is_broken($post)) {
			wp_die(esc_html__('The form did not arrive completely, so nothing was saved. Please go back and try again.', 'booking-calendar'), '', array('back_link' => true));
		}
		/* the days are saved like the form showed them: with the theme the calendar had */
		$ids = $id ? $this->model->get_ids($id) : array('theme_id' => $text['theme_id']);
		$theme = $this->model->get_setting_row($ids['theme_id']);
		$theme = is_array($theme) ? $theme : array();
		$has_hours = wpdevart_bc_Day_Form::has_hours($theme);
		$calendar = array(
			'title' => wpdevart_bc_Library::fit_column('wpdevart_calendars', 'title', $text['title']),
			'hours_enabled' => $has_hours ? 'on' : '',
			'hours_interval_enabled' => isset($theme['hours_interval_enabled']) && $theme['hours_interval_enabled'] == 'on' ? 'on' : '',
			'theme_id' => $text['theme_id'],
			'form_id' => $text['form_id'],
			'extra_id' => $text['extra_id'],
		);
		$formats = array('%s', '%s', '%s', '%d', '%d', '%d');
		if ($id != 0) {
			$wpdb->update($wpdb->prefix . 'wpdevart_calendars', $calendar, array('id' => intval($id)), $formats);
		} else {
			$calendar['user_id'] = get_current_user_id();
			$formats[] = '%d';
			if (!$wpdb->insert($wpdb->prefix . 'wpdevart_calendars', $calendar, $formats)) {
				$this->display_calendars();
				return;
			}
			$id = $wpdb->insert_id;
		}
		$id = intval($id);
		if ($text['start_date'] !== '') {
			$this->save_days($id, wpdevart_bc_Day_Form::days($text['start_date'], $text['end_date']), $post, $theme);
		}
		if (isset($_POST["save"])) {
			$this->display_calendars();
		} else {
			wpdevart_bc_Library::redirect(add_query_arg(array(
				'page' => 'wpdevart-calendars',
				'task' => 'edit',
				'current_date' => rawurlencode($text['current_date']),
				'id' => $id
			), admin_url('admin.php')));
		}
	}

	/* Saves or deletes the chosen days. Bookings wait until all days are saved, so no place gets lost. */
	private function save_days($id, $days, $post, $theme) {
		global $wpdb;
		$has_hours = wpdevart_bc_Day_Form::has_hours($theme);
		$read = array();
		wpdevart_bc_Library::lock('calendar' . $id, true);
		$saved = wpdevart_bc_Day_Form::saved($id, $days);
		foreach ($days as $day) {
			if (wpdevart_bc_Day_Form::is_closed($day, $theme)) {
				continue;
			}
			$unique_id = $id . '_' . $day;
			if (isset($post['dalete_data'])) {
				$wpdb->delete($wpdb->prefix . 'wpdevart_dates', array('unique_id' => $unique_id), array('%s'));
				continue;
			}
			$week_day = strtolower(gmdate('l', strtotime($day)));
			if (!array_key_exists($week_day, $read)) {
				$read[$week_day] = wpdevart_bc_Day_Form::read($post, $week_day);
			}
			if ($read[$week_day] === null) {
				continue; /* it was closed in the theme when the form was opened */
			}
			$data = wpdevart_bc_Day_Form::data($read[$week_day], isset($saved[$day]) ? $saved[$day] : array(), $has_hours, $theme);
			$row = array('calendar_id' => $id, 'day' => $day, 'data' => wp_json_encode($data));
			if (isset($saved[$day])) {
				$wpdb->update($wpdb->prefix . 'wpdevart_dates', $row, array('unique_id' => $unique_id), array('%d', '%s', '%s'), array('%s'));
			} elseif (wpdevart_bc_Library::places($data['available']) > 0) {
				/* a day without places does not need to be saved, it is closed anyway */
				$wpdb->insert($wpdb->prefix . 'wpdevart_dates', array('unique_id' => $unique_id) + $row, array('%s', '%d', '%s', '%s'));
			}
		}
		wpdevart_bc_Library::lock('calendar' . $id, false);
	}

	private function delete($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'delete_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $id));
		wpdevart_bc_Blocked_Days::forget_calendar($id);
		$this->display_calendars();
	}

	private function delete_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'delete_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$check_for_action = ((isset($_POST['check_for_action']) && is_array($_POST['check_for_action'])) ? array_map('intval', wp_unslash($_POST['check_for_action'])) : array());
		foreach ($check_for_action as $check) {
			$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $check));
			wpdevart_bc_Blocked_Days::forget_calendar($check);
		}
		$this->display_calendars();
	}
}
