<?php
class wpdevart_bc_ControllerMaillog {
	private $model;
	private $view;

	public function __construct() {
		require_once(WPDEVART_PLUGIN_DIR . "/admin/models/Maillog.php");
		$this->model = new wpdevart_bc_ModelMaillog();
		require_once(WPDEVART_PLUGIN_DIR . "/admin/views/Maillog.php");
		$this->view = new wpdevart_bc_ViewMaillog($this->model);
	}

	public function perform() {
		$task = wpdevart_bc_Library::get_value('task');
		if ($task === 'send_test') {
			$this->send_test();
		} elseif ($task === 'delete_all') {
			$this->delete_all();
		} else {
			$this->view->display();
		}
	}

	private function send_test() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'mail_log')) {
			die('Sorry, your nonce did not verify.');
		}
		$to = isset($_POST['test_to']) ? sanitize_email(wp_unslash($_POST['test_to'])) : '';
		$theme = $this->model->get_theme(isset($_POST['test_theme']) ? absint($_POST['test_theme']) : 0);
		if (!is_email($to)) {
			$this->view->display(array('error' => __('Enter the valid email address.', 'booking-calendar')));
			return;
		}
		$lib = new wpdevart_bc_Library();
		list($sent, $error) = $lib->send_test_mail($to, $theme);
		if ($sent) {
			/* translators: %s: e-mail address. */
			$this->view->display(array('updated' => sprintf(__('The test e-mail to %s was accepted for sending. If it does not arrive in a few minutes, check the spam folder first. If it is not there either, your server cannot deliver e-mails; an SMTP plugin usually solves this.', 'booking-calendar'), $to)));
		} else {
			/* translators: %s: error message of the mail server. */
			$this->view->display(array('error' => sprintf(__('The test e-mail could not be sent: %s', 'booking-calendar'), $error)));
		}
	}

	private function delete_all() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'mail_log')) {
			die('Sorry, your nonce did not verify.');
		}
		$this->model->delete_all();
		$this->view->display(array('updated' => __('Items deleted.', 'booking-calendar')));
	}
}
