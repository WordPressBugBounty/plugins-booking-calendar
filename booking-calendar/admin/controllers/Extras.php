<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_ControllerExtras {
	private $model;
	private $view;

	public function __construct() {
		require_once(WPDEVART_PLUGIN_DIR . "/admin/models/Extras.php");
		$this->model = new wpdevart_bc_ModelExtras();
		require_once(WPDEVART_PLUGIN_DIR . "/admin/views/Extras.php");
		$this->view = new wpdevart_bc_ViewExtras($this->model);
	}

	public function perform() {
		$task = wpdevart_bc_Library::get_value('task');
		$id = wpdevart_bc_Library::get_value('id', 0);
		/* a user who can not edit other users' extras can only open and change their own */
		if (! wpdevart_bc_Library::can_edit_requested_items('wpdevart_extras', 'extra_page')) {
			wpdevart_bc_Library::deny_access();
		}
		if (in_array($task, array('add', 'edit', 'save', 'duplicate', 'delete', 'delete_selected'), true)) {
			$this->$task($id);
		} else {
			$this->display_extras();
		}
	}

	private function display_extras($error_msg = "", $delete = true) {
		$this->view->display_extras($error_msg, $delete);
	}

	private function add() {
		$this->view->edit_extra();
	}

	private function edit($id) {
		$this->view->edit_extra($id);
	}

	private function save($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'save_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$saved_parametrs = wpdevart_bc_Library::sanitizeAllPost(array_slice($_POST, 2, -4));
		/* prices typed with a comma */
		foreach ($saved_parametrs as $name => $extra) {
			foreach (isset($extra['items']) && is_array($extra['items']) ? $extra['items'] : array() as $key => $item) {
				if (isset($item['price_percent'])) {
					$saved_parametrs[$name]['items'][$key]['price_percent'] = wpdevart_bc_Library::number($item['price_percent']);
				}
			}
		}
		$data_json = json_encode($saved_parametrs);
		$user = get_current_user_id();
		$title = wpdevart_bc_Library::fit_column('wpdevart_extras', 'title', wpdevart_bc_Library::getData(wp_unslash($_POST), 'title', 'text', ''));
		if ($id != 0) {
			$save = $wpdb->update($wpdb->prefix . 'wpdevart_extras', array(
				'title' => $title,
				'data' => $data_json,
			), array('id' => $id), array('%s', '%s'));
		} else {
			$save = $wpdb->insert($wpdb->prefix . 'wpdevart_extras', array(
				'title' => $title,
				'data' => $data_json,
				'user_id' => $user,
			), array(
				'%s',
				'%s',
				'%d',
			));
			$id = $wpdb->insert_id;
		}
		if (isset($_POST["save"])) {
			$this->display_extras();
		} else {
			wpdevart_bc_Library::redirect(add_query_arg(array(
				'page' => 'wpdevart-extras',
				'task' => 'edit',
				'id' => intval($id)
			), admin_url('admin.php')));
		}
	}

	private function duplicate($id) {
		if (! isset($_GET['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpdevart_bc_nonce'])), 'duplicate_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$theme = $this->model->get_extra_rows($id);
		if ($theme) {
			$title = wpdevart_bc_Library::fit_column('wpdevart_extras', 'title', $theme->title . ' - Copy');
			$data_json = $theme->data;
			$user = $theme->user_id;
			$save = $wpdb->insert($wpdb->prefix . 'wpdevart_extras', array(
				'title' => $title,
				'data' => $data_json,
				'user_id' => $user,
			), array(
				'%s',
				'%s',
				'%d',
			));
		}
		$this->display_extras();
	}

	private function delete($id) {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'delete_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$error_msg = "";
		$delete = true;
		$exists = $this->model->check_exists($id);
		if ($exists === false) {
			$del_query = $wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $id));
			if ($del_query) {
				$error_msg = __('Item deleted.', 'booking-calendar');
			}
		} else {
			$error_msg = __('This item is used in a calendar, so it can not be deleted.', 'booking-calendar');
			$delete = false;
		}
		$this->display_extras($error_msg, $delete);
	}

	private function delete_selected() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'delete_item')) {
			die('Sorry, your nonce did not verify.');
		}
		global $wpdb;
		$error_msg = "";
		$delete = true;
		$check_for_action = ((isset($_POST['check_for_action']) && is_array($_POST['check_for_action'])) ? array_map('intval', wp_unslash($_POST['check_for_action'])) : array());
		foreach ($check_for_action as $check) {
			$exists = $this->model->check_exists($check);
			if ($exists === false) {
				$del_query = $wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $check));
				if ($del_query) {
					$error_msg = __('Items deleted.', 'booking-calendar');
				}
			} else {
				$error_msg = __('Items that are used in a calendar can not be deleted.', 'booking-calendar');
				$delete = false;
			}
		}
		$this->display_extras($error_msg, $delete);
	}
}
