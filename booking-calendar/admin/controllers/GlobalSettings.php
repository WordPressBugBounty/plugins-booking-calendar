<?php
class wpdevart_bc_ControllerGlobalsettings {
	private $model;
	private $view;

	/* These keys decide who gets the money of all calendars: only an administrator changes them, also when other users may open this page. */
	public static $payment_keys = array('paypal_client_id', 'paypal_secret', 'paypal_sandbox_client_id', 'paypal_sandbox_secret', 'stripe_secret_key', 'stripe_test_secret_key');

	public function __construct() {
		require_once(WPDEVART_PLUGIN_DIR . "/admin/models/GlobalSettings.php");
		$this->model = new wpdevart_bc_ModelGlobalsettings();
		require_once(WPDEVART_PLUGIN_DIR . "/admin/views/GlobalSettings.php");
		$this->view = new wpdevart_bc_ViewGlobalsettings($this->model);
	}

	public function perform() {
		$task = wpdevart_bc_Library::get_value('task');
		if ($task === 'save') {
			$this->$task();
		} else {
			$this->display_setting();
		}
	}


	private function display_setting($error_msg = "", $delete = true) {
		$this->view->display_setting($error_msg, $delete);
	}

	private function save() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'save_item')) {
			die('Sorry, your nonce did not verify.');
		}
		$old = $this->model->get_setting_rows();
		$saved_parametrs = wpdevart_bc_Library::keep_secrets(wpdevart_bc_Library::sanitizeAllPost($_POST), $old);
		if (! current_user_can('manage_options')) {
			$keys = array_flip(self::$payment_keys);
			$saved_parametrs = array_intersect_key($old, $keys) + array_diff_key($saved_parametrs, $keys);
		}
		$data_json = json_encode($saved_parametrs);
		if (get_option("wpdevartec_settings") === false) {
			add_option("wpdevartec_settings", $data_json);
		} else {
			update_option("wpdevartec_settings", $data_json);
		}
		$this->display_setting();
	}
}
