<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_ControllerThemes {
	private $model;	
	private $view;	
	  
	public function __construct() {
		require_once(WPDEVART_PLUGIN_DIR . "/admin/models/Themes.php");
		$this->model = new wpdevart_bc_ModelThemes();
		require_once(WPDEVART_PLUGIN_DIR . "/admin/views/Themes.php");
		$this->view = new wpdevart_bc_ViewThemes($this->model);
	}  	
		
	public function perform() {
		$task = wpdevart_bc_Library::get_value('task');
		$id = wpdevart_bc_Library::get_value('id', 0);
		/* a user who can not edit other users' themes can only open and change their own */
		if (! wpdevart_bc_Library::can_edit_requested_items('wpdevart_themes', 'theme_page')) {
			wpdevart_bc_Library::deny_access();
		}
		if (in_array($task, array('add', 'edit', 'save', 'duplicate', 'delete', 'delete_selected'), true)) {
		  $this->$task($id);
		}
		else {
		  $this->display_themes();
		}
	}
	  
	  
	private function display_themes($error_msg="",$delete=true){
		$this->view->display_themes($error_msg,$delete);
	}  
	  
	private function add(){
		$this->view->edit_setting();
	}
	  
	private function edit( $id ){
		$this->view->edit_setting( $id );
	}
	  
	private function save( $id ){
		if ( ! isset( $_POST['_wpdevart_bc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpdevart_bc_nonce'] ) ), 'save_item' ) ) {
		   die('Sorry, your nonce did not verify.');
		}
		global $wpdb; 
		$textareas = array('custom_css','pay_in_cash_text','bank_transfer_text','balance_text','notify_admin_on_book_content','notify_admin_on_approved_content','notify_admin_paypal_content','notify_user_on_book_content','notify_user_on_approved_content','notify_user_canceled_content','notify_user_deleted_content','notify_user_paypal_content','notify_user_paypal_failed_content');
		
		$saved_parametrs = wpdevart_bc_Library::sanitizeAllPost($_POST,$textareas);
		/* prices and discounts typed with a comma */
		foreach (array('sale_conditions' => array('percent'), 'hours_sale_conditions' => array('percent'), 'hours' => array('hour_price', 'hours_marked_price')) as $name => $columns) {
			foreach ($columns as $column) {
				if (isset($saved_parametrs[$name][$column]) && is_array($saved_parametrs[$name][$column])) {
					$saved_parametrs[$name][$column] = array_map(array('wpdevart_bc_Library', 'number'), $saved_parametrs[$name][$column]);
				}
			}
		}
		$user = get_current_user_id();
		
		$old = $id != 0 ? json_decode((string) $wpdb->get_var($wpdb->prepare('SELECT value FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d', $id)), true) : array();
		$saved_parametrs = wpdevart_bc_Library::keep_secrets($saved_parametrs, is_array($old) ? $old : array());
		$saved_parametrs = wpdevart_bc_Designs::keep_css_choice($saved_parametrs);
		$data_json = json_encode($saved_parametrs);
		$title = wpdevart_bc_Library::fit_column('wpdevart_themes', 'title', wpdevart_bc_Library::getData(wp_unslash($_POST), 'title', 'text', ''));
		if ($id != 0) {
		  $save = $wpdb->update($wpdb->prefix . 'wpdevart_themes', array(
			'title' => $title,
			'value' => $data_json,
		  ), array('id' => $id), array('%s', '%s'), array('%d'));
		}
		else {
		  $save = $wpdb->insert($wpdb->prefix . 'wpdevart_themes', array(
			'title' => $title,                       
			'value' => $data_json,         
			'user_id' => $user,         
		  ), array(
			'%s',
			'%s',
			'%d',
		  ));
		  $id = $wpdb->insert_id;
		}
		wpdevart_bc_Designs::refresh();
		if(isset($_POST["button_action"]) && $_POST["button_action"] == "apply") {
			wpdevart_bc_Library::redirect( add_query_arg(array(
			  'page' => 'wpdevart-themes',
			  'task' => 'edit',
			  'id' => intval($id)
			), admin_url('admin.php')) );
		}
		else {
			$this->display_themes();
		}
		
	}
	
	private function duplicate( $id ){
		if ( ! isset( $_GET['_wpdevart_bc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpdevart_bc_nonce'] ) ), 'duplicate_item' ) ) {
		   die('Sorry, your nonce did not verify.');
		}
		global $wpdb; 
		$theme = $this->model->get_setting_rows( $id );
		if($theme){
			$title = wpdevart_bc_Library::fit_column('wpdevart_themes', 'title', $theme->title . ' - Copy');
			$data_json = $theme->value;
			$user = $theme->user_id;
			$save = $wpdb->insert($wpdb->prefix . 'wpdevart_themes', array(
				'title' => $title,                       
				'value' => $data_json,         
				'user_id' => $user,         
			), array(
				'%s',
				'%s',
				'%d',
			));
			wpdevart_bc_Designs::refresh();
		}
		$this->display_themes();
	}
	  
	private function delete( $id ){
		if ( ! isset( $_POST['_wpdevart_bc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpdevart_bc_nonce'] ) ), 'delete_item' ) ) {
		   die('Sorry, your nonce did not verify.');
		}
		global $wpdb; 
		$error_msg = "";
		$delete = true;
		$exists = $this->model->check_exists( $id );
		if($exists === false) {
			$del_query = $wpdb->query($wpdb->prepare( 'DELETE FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d',$id ));
			if($del_query) {
				$error_msg = __('Item deleted.', 'booking-calendar');
			}
		} else {
			$error_msg = __('This item is used in a calendar, so it can not be deleted.', 'booking-calendar');
			$delete = false;
		}
		wpdevart_bc_Designs::refresh();
		$this->display_themes($error_msg,$delete);
	}
	  
	private function delete_selected(){
		if ( ! isset( $_POST['_wpdevart_bc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpdevart_bc_nonce'] ) ), 'delete_item' ) ) {
		   die('Sorry, your nonce did not verify.');
		}
		global $wpdb; 
		$error_msg = "";
		$delete = true;
		$check_for_action = ((isset($_POST['check_for_action']) && is_array($_POST['check_for_action'])) ? array_map( 'intval', wp_unslash( $_POST['check_for_action'] ) ) : array());
		foreach($check_for_action as $check){
			$exists = $this->model->check_exists( $check );
			if($exists === false) {
				$del_query = $wpdb->query($wpdb->prepare( 'DELETE FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d',$check ));
				if($del_query) {
					$error_msg = __('Items deleted.', 'booking-calendar');
				}
			} else {
				$error_msg = __('Items that are used in a calendar can not be deleted.', 'booking-calendar');
				$delete = false;
			}
		}
		wpdevart_bc_Designs::refresh();
		$this->display_themes($error_msg,$delete);
	}
 
 
  
}

?>
