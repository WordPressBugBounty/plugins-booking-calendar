<?php
/* The page "Calendar Sync". The Extended version answers it completely; the other versions show the settings and the dates that are still blocked. */
class wpdevart_bc_ControllerSync {
	private $view;

	public function __construct() {
		require_once(WPDEVART_PLUGIN_DIR . "/admin/views/Sync.php");
		$this->view = new wpdevart_bc_ViewSync();
	}

	public function perform() {
		if (has_action('wpdevart_booking_sync_page')) {
			do_action('wpdevart_booking_sync_page', $this->view);
			return;
		}
		$messages = array();
		if (wpdevart_bc_Library::get_value('task') === 'free_dates') {
			$this->free_dates();
			$messages['updated'] = __('The dates are free again.', 'booking-calendar');
		}
		$this->view->locked($messages);
	}

	private function free_dates() {
		if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'calendar_sync')) {
			die('Sorry, your nonce did not verify.');
		}
		$id = isset($_POST['id']) ? absint($_POST['id']) : 0;
		foreach (wpdevart_bc_Blocked_Days::imported() as $row) {
			if ((int) $row['id'] === $id) {
				wpdevart_bc_Blocked_Days::free_dates($id);
			}
		}
	}
}
