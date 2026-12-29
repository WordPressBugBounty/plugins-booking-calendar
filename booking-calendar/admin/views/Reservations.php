<?php
class wpdevart_bc_ViewReservations {
	public $model_obj;
    	
    public function __construct( $model ) {
		$this->model_obj = $model;
    }

	/* The button of the timeline next to the other views. */
	private function timeline_button() {
		if (WPDEVART_PRO != "extended") : ?>
			<span id="view_timeline" class="pro-field"><span class="reservation-item-info"><?php esc_html_e('Timeline','booking-calendar'); ?><span class="pro_feature">(Extended Feature!)</span></span></span>
		<?php else : ?>
			<a id="view_timeline" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations', 'task' => 'timeline' ), admin_url('admin.php'))); ?>"><span class="reservation-item-info"><?php esc_html_e('Timeline','booking-calendar'); ?></span></a>
		<?php endif;
	}

	/* All calendars and their bookings side by side; the table itself comes from the Extended version. */
	public function timeline() { ?>
		<div id="wpdevart_reservations_container" class="wpdevart-list-container timeline-view">
			<div id="reservation_header" class="div-for-clear">
				<div class="div-for-clear">
					<span class="admin_logo"></span>
					<h1><?php esc_html_e('Timeline','booking-calendar'); ?> </h1>
				</div>
				<a id="view_list" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations' ), admin_url('admin.php'))); ?>"><span class="reservation-item-info"><?php esc_html_e('Reservation List View','booking-calendar'); ?></span></a>
				<a id="view_calendar" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations', 'task' => 'display_month_reservations' ), admin_url('admin.php'))); ?>"><span class="reservation-item-info"><?php esc_html_e('Reservation Month View','booking-calendar'); ?></span></a>
				<span id="view_timeline"><span class="reservation-item-info"><?php esc_html_e('Timeline','booking-calendar'); ?></span></span>
				<a id="add_reservation" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations', 'task' => 'add' ), admin_url('admin.php'))); ?>" class="add-reservation"><span class="plus">+</span><span class="reservation-item-info"><?php esc_html_e('Add Reservation','booking-calendar'); ?></span></a>
			</div>
			<?php do_action('wpdevart_booking_timeline', $this->model_obj->get_calendar_rows()); ?>
		</div>
	<?php
	}

    /*############  Reservations function ################*/
	
    public function display_reservations($id=0,$send_mails = array()) {
		$class = "";
		$calendar_id = absint(wpdevart_bc_Library::get_value("calendar_id", 0));
		$theme_options = $this->model_obj->get_theme_rows($calendar_id);
		$themes_options = $this->model_obj->get_themes_rows();
		$days_for_new = $themes_options;
		if(isset($theme_options["days_for_new"])){
			$days_for_new = $theme_options["days_for_new"];
		}
		$new_res = $this->model_obj->get_new_res($calendar_id,$days_for_new);
		$countries = wpdevart_bc_Library::get_countries();
		$rows = $this->model_obj->get_reservations_rows($id);
		$calendar_rows = $this->model_obj->get_calendar_rows();
		$items_nav = $this->model_obj->items_nav($id);
		$asc_desc = ((isset($_POST['asc_desc']) && $_POST['asc_desc'] == 'asc') ? 'asc' : 'desc'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only sort direction of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows() above.
		$res_order_by = (isset($_POST['order_by']) ? sanitize_sql_orderby(wp_unslash($_POST['order_by'])) :  'id'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only sort column of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows() above.
		$res_order_class = 'sorted ' . $asc_desc;
		$mail_error = array();
		$cur_pos = (isset($theme_options['currency_pos']) && $theme_options['currency_pos'] == "before") ? "before" : "after";
		if(count($send_mails)) {
			foreach($send_mails as $send_mail) {
				foreach($send_mail as $key=>$value) {
					if(isset($theme_options[$key."_error"]) && $theme_options[$key."_error"] == "on" && $value === false) {
						$mail_error[] = (isset($theme_options["for_".$key]) ? $theme_options["for_".$key] : "");
					}
				}		
			}
		}
		
		if(array_filter(array('pay_in_cash', 'bank_transfer', 'paypal', 'stripe'), function($method) use ($theme_options) { return isset($theme_options[$method]) && $theme_options[$method] == "on"; })){
			$class = "with_paymants";
		}
		?>
		<div id="wpdevart_reservations_container" class="wpdevart-list-container list-view <?php echo esc_attr($class); ?>">
			<form action="admin.php?page=wpdevart-reservations" method="get" id="reservations_form_cal">
				<input type="hidden" name="page" value="wpdevart-reservations">
				<div id="reservation_header" class="div-for-clear">
					<div class="div-for-clear">
						<span class="admin_logo"></span>
						<h1><?php esc_html_e('Reservations List View','booking-calendar'); ?> </h1>
					</div>
					<select name="calendar_id" onchange="this.form.submit()">
						<option value='0'><?php esc_html_e('Select Calendar','booking-calendar'); ?></option>
						<?php foreach($calendar_rows as $calendar_row) {
							echo "<option value='".esc_attr($calendar_row["id"])."' ".selected($calendar_id, $calendar_row["id"], false).">".esc_html($calendar_row["title"])."</option>";
						} ?>
					</select>
					<span id="view_list"><span class="reservation-item-info"><?php esc_html_e('Reservation List View','booking-calendar'); ?></span></span>
					<?php if (WPDEVART_PRO == "free") : ?>
						<span id="view_calendar" class="pro-field"><span class="reservation-item-info"><?php esc_html_e('Reservation Month View','booking-calendar'); ?><span class="pro_feature">(Pro Feature!)</span></span></span>
					<?php else : ?>
						<a id="view_calendar" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations', 'calendar_id' => esc_attr($calendar_id), 'task' => 'display_month_reservations' ), admin_url('admin.php'))); ?>"><span class="reservation-item-info"><?php esc_html_e('Reservation Month View','booking-calendar'); ?></span></a>
					<?php endif; ?>
					<?php $this->timeline_button(); ?>
					<a id="add_reservation" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations', 'calendar_id' => esc_attr($calendar_id),'task' => 'add' ), admin_url('admin.php'))); ?>" class="add-reservation"><span class="plus">+</span><span class="reservation-item-info"><?php esc_html_e('Add Reservation','booking-calendar'); ?></span></a>
				</div>
			</form>
			<form action="admin.php?page=wpdevart-reservations" method="post" id="reservations_form">
				<div id="action-buttons" class="div-for-clear">
				<div id="resrv_action_filters">
					<div class="reserv_actions_filters_tabs div-for-clear">
						<div id="wpdevart_tab_1" class="wpdevart_tab show">
							<span><?php esc_html_e('Statistics','booking-calendar'); ?></span>
						</div>
						<div id="wpdevart_tab_2" class="wpdevart_tab">
							<span><?php esc_html_e('Actions','booking-calendar'); ?></span>
						</div>
						<div id="wpdevart_tab_3" class="wpdevart_tab">
							<span><?php esc_html_e('Filters','booking-calendar'); ?></span>
						</div>
					</div>
					<div class="wpdevart_action_filters_container">
						<div id="wpdevart_tab_1_container" class="wpdevart_container show">
							<?php if(count(array_filter($new_res))) {
								if($calendar_id == 0){
									echo '<div class="new_reservation_info"><span class="form_info header_info"><span class="form_label">'.esc_html__("Calendar name",'booking-calendar').'</span> <span class="form_value">'.esc_html__("New reservations",'booking-calendar').'</span></span>';
									foreach($new_res as $res){
										if(is_array($res))
											echo '<span class="form_info"><span class="form_label">'.esc_html($res["title"]).'</span> <span class="form_value"><span>'.esc_html($res["countRes"]).'</span></span></span>';
									}
									echo '</div>';
								} else{
									echo '<div class="new_reservation_info">';
									foreach($new_res as $res){
										if(is_array($res))
											echo '<span class="form_info"><span class="form_label">'.esc_html__("New reservations",'booking-calendar').'</span> <span class="form_value"><span>'.esc_html($res["countRes"]).'</span></span></span>';
									}
									echo '</div>';
								}
							} else {
								echo '<p class="wpdevart-no-new">' . esc_html__('There are no new reservations.','booking-calendar') . '</p>';
							} ?>
						</div>
						<div id="wpdevart_tab_2_container" class="wpdevart_container">
							<a href="" onclick="wpdevart_set_value('task','approve_selected'); wpdevart_form_submit(event, 'reservations_form')" class="action-button approve-button"><?php esc_html_e('Approve','booking-calendar'); ?></a>
							<a href="" onclick="wpdevart_set_value('task','reject_selected');wpdevart_form_submit(event, 'reservations_form')" class="action-button reject-button"><?php esc_html_e('Reject','booking-calendar'); ?></a>
							<a href="" onclick="wpdevart_set_value('task','canceled_selected');wpdevart_form_submit(event, 'reservations_form')" class="action-button cancel-button"><?php esc_html_e('Cancel','booking-calendar'); ?></a>
							<a href="" onclick="wpdevart_set_value('task','delete_selected'); wpdevart_form_submit(event, 'reservations_form')" class="action-button delete-button"><?php esc_html_e('Delete','booking-calendar'); ?></a>
							<a href="" onclick="wpdevart_set_value('task','mark_read_selected'); wpdevart_form_submit(event, 'reservations_form')" class="action-button default-button"><?php esc_html_e('Mark as read','booking-calendar'); ?></a>
							<a  id="wpdevart_export" class="action-button default-button" style="cursor:pointer"><?php esc_html_e('Export as excel','booking-calendar'); ?></a>
							<input type="checkbox" name="all_pages" id="all_pages" value="on"><label for="all_pages" class="label_switch"><?php esc_html_e('All Pages','booking-calendar'); ?></label>
							<br>
							<a  id="show_all_details" class="action-button default-button" style="cursor:pointer; margin-top: 8px;"><?php esc_html_e('Show all details','booking-calendar'); ?></a>
						</div>
						<div id="wpdevart_tab_3_container" class="wpdevart_container div-for-clear">
						    <div class="filter_item status_filter_item">
								<label class="filter_item_label"><?php esc_html_e('Select Status','booking-calendar'); ?></label>
								<div class="filter_fild_item stylesh-checkbox">
									<input type="checkbox" name="reserv_status[]" id="res_approved" value="approved" <?php checked(isset($_POST["reserv_status"]) && in_array("approved",(array) $_POST["reserv_status"])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only: re-checks the status filter of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows(). ?>><label for="res_approved" class="label_switch"><?php esc_html_e('Approved','booking-calendar'); ?></label>
								</div>	
								<div class="filter_fild_item stylesh-checkbox">
									<input type="checkbox" name="reserv_status[]" id="res_canceled" value="canceled" <?php checked(isset($_POST["reserv_status"]) && in_array("canceled",(array) $_POST["reserv_status"])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only: re-checks the status filter of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows(). ?>><label for="res_canceled" class="label_switch"><?php esc_html_e('Canceled','booking-calendar'); ?></label>
								</div>
								<div class="filter_fild_item stylesh-checkbox">
									<input type="checkbox" name="reserv_status[]" id="res_rejected" value="rejected" <?php checked(isset($_POST["reserv_status"]) && in_array("rejected",(array) $_POST["reserv_status"])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only: re-checks the status filter of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows(). ?>><label for="res_rejected" class="label_switch"><?php esc_html_e('Rejected','booking-calendar'); ?></label>
								</div>	
								<div class="filter_fild_item stylesh-checkbox">
									<input type="checkbox" name="reserv_status[]" id="res_pending" value="pending" <?php checked(isset($_POST["reserv_status"]) && in_array("pending",(array) $_POST["reserv_status"])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only: re-checks the status filter of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows(). ?>><label for="res_pending" class="label_switch"><?php esc_html_e('Pending','booking-calendar'); ?></label>
								</div>	
							</div>
							<div class="filter_item period_filter_item">
								<label class="filter_item_label"><?php esc_html_e('Period','booking-calendar'); ?></label>
								<div class="filter_fild_item">
									<input type="text" name="reserv_period_start" value="<?php echo (isset($_POST["reserv_period_start"])? esc_attr(sanitize_text_field(wp_unslash($_POST["reserv_period_start"]))) : ""); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only: re-fills the period filter of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows(). ?>" class="admin_datepicker" placeholder="<?php esc_attr_e('Check in','booking-calendar'); ?>">
								</div>
								<div class="filter_fild_item">
									<input type="text" name="reserv_period_end" value="<?php echo (isset($_POST["reserv_period_end"])? esc_attr(sanitize_text_field(wp_unslash($_POST["reserv_period_end"]))) : ""); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only: re-fills the period filter of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows(). ?>" class="admin_datepicker" placeholder="<?php esc_attr_e('Check out','booking-calendar'); ?>">
								</div>
							</div>
							<div class="filter_item searchs_filter_item">
								<label class="filter_item_label"><?php esc_html_e('Search','booking-calendar'); ?></label>
								<div class="filter_fild_item">
									<input type="text" name="wpdevart_serch" value="<?php echo (isset($_POST["wpdevart_serch"])? esc_attr(sanitize_text_field(wp_unslash($_POST["wpdevart_serch"]))) : ""); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only: re-fills the search filter of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows(). ?>">
								</div>
							</div>
							
							<input name="apply_filter" type="submit" value="<?php esc_attr_e('Apply','booking-calendar'); ?>" class="action-link">
						</div>
					</div>
				</div>
			</div>
			<?php
			if(count($mail_error)) {
				$booking_calendar = '<div id="message" class="error_text_container div-for-clear email_error error notice is-dismissible"><p><span class="error_text">';
				foreach($mail_error as $error) {
					$booking_calendar .= esc_html($error). "</br>";
				}
				$booking_calendar .= '</span></p></div>';
				echo wp_kses($booking_calendar, array('div' => array('id' => array(), 'class' => array()), 'p' => array(), 'span' => array('class' => array()), 'br' => array()));
			}
			
			if($calendar_id != 0) {
				wpdevart_bc_Library::items_nav($items_nav['limit'],$items_nav['total'],'reservations_form');
			}	?>			
			<table class="wp-list-table widefat fixed pages wpdevart-table wpdevart-reservations-table"> 
				<thead>
					<tr>
						<th class="check-column"><input type="checkbox" name="check_all" onclick="check_all_checkboxes(this,'check_for_action');"></th>
						<th class="small-column <?php echo (($res_order_by == 'id')? esc_attr($res_order_class) : ""); ?>"><a onclick="wpdevart_set_value('order_by', 'id'); wpdevart_set_value('asc_desc', '<?php echo (($res_order_by == 'id' && $asc_desc == 'asc') ? 'desc' : 'asc'); ?>');wpdevart_form_submit(event, 'reservations_form')" href=""><span><?php esc_html_e('ID','booking-calendar'); ?></span><span class="sorting-indicator"></span></a></th>
						<th class="average-column <?php echo (($res_order_by == 'status')? esc_attr($res_order_class) : ""); ?>"><a onclick="wpdevart_set_value('order_by', 'status'); wpdevart_set_value('asc_desc', '<?php echo (($res_order_by == 'status' && $asc_desc == 'asc') ? 'desc' : 'asc'); ?>');wpdevart_form_submit(event, 'reservations_form')" href=""><span><?php esc_html_e('Status','booking-calendar'); ?></span><span class="sorting-indicator"></span></a></th>
						<th class="res_info"><?php esc_html_e('Reservation information','booking-calendar'); ?></th>
						<?php if(WPDEVART_PRO == "extended" && $class != "") : ?>
							<th class="pay_info"><?php esc_html_e('Payment information','booking-calendar'); ?></th>
						<?php endif; ?>
						<th class="medium-column"><?php esc_html_e('Reservation dates','booking-calendar'); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php
				if($calendar_id != 0) {
					foreach ( $rows as $row ) {
						$check_in = "";
						$check_out = "";
						$single_day = "";
						$hour_html = "";
						$sale_percent_html = "";
						$pay_info = array();
						$billing_data = array();
						$shipping_data = array();
						if(isset($row->pay_id)){
							$pay_info["payment_id"] = $row->pay_id;
							$pay_info["payment_price"] = $row->payment_price;
							$pay_info["tax"] = $row->tax;
							$pay_info["payment_address"] = $row->payment_address;
							$pay_info["payment_info"] = $row->payment_info;
							$pay_info["modified_date"] = $row->modified_date;
							$pay_info["ip"] = $row->ip;
						}
                        $form_data = $this->model_obj->get_form_data($row->form);
						if($row->address_billing){
							if(isset($theme_options["billing_address_form"]))
								$billing_data = $this->model_obj->get_form_data($row->address_billing,0,$theme_options["billing_address_form"],"billing_info_");
						}
						if($row->address_shipping){
							if(isset($theme_options["shipping_address_form"]))
								$shipping_data = $this->model_obj->get_form_data($row->address_shipping,0,$theme_options["shipping_address_form"],"shipping_info_");
						}
                        $extras_data = $this->model_obj->get_extra_data($row);
						if(isset($theme_options["date_format"]) && $theme_options["date_format"] != "") {
							$date_format = $theme_options["date_format"];
						} else {
							$date_format = "F d, Y";
						}
						if($row->check_in) {
							$check_in = wpdevart_bc_Library::date_text($date_format, $row->check_in);
							$check_out = wpdevart_bc_Library::date_text($date_format, $row->check_out);
						} else {
							$single_day = wpdevart_bc_Library::date_text($date_format, $row->single_day);
						}
						if(isset($single_day)) {
							$unique_id = $row->calendar_id."_".$row->single_day;
							$day_hours = $this->model_obj->get_date_data( $unique_id );
							$day_hours = json_decode((string) $day_hours, true);
						}
						if(isset($row->start_hour) && $row->start_hour != "") {
							$hour_html = $row->start_hour;
						}
						if(isset($row->end_hour) && $row->end_hour != "") {
							$hour_html = $hour_html." - ".$row->end_hour;
						}
						if(isset($row->sale_percent) && !empty($row->sale_percent)){
							$sale_percent = wpdevart_bc_Library::before_discount((array) $row);
							if($row->sale_type == "price"){
								$sale_percent_html = ($cur_pos == "before" ? $row->currency : '') . $sale_percent . ($cur_pos == "after" ? $row->currency : '') . " - " . ($cur_pos == "before" ? $row->currency : '') . $row->sale_percent . ($cur_pos == "after" ? $row->currency : '') ." = ";
							}else{
								$sale_percent_html = ($cur_pos == "before" ? $row->currency : '') . $sale_percent . ($cur_pos == "after" ? $row->currency : '') . " - " . $row->sale_percent . "% = ";
							}
							
						}
						$status = __('Pending','booking-calendar');
						if ($row->status == 'approved')
							$status = __('Approved','booking-calendar');
						elseif ($row->status == 'rejected')
							$status = __('Rejected','booking-calendar');
						elseif ($row->status == 'canceled')
							$status = __('Canceled','booking-calendar');
						?>
						
						<tr id="id_<?php echo esc_attr($row->id); ?>">
							<td><input type="checkbox" name="check_for_action[]" class="check_for_action" value="<?php echo esc_attr($row->id); ?>"></td>
							<td><?php echo esc_html($row->id); ?></td>
							<td><span class="reserv_status reserv_status_<?php echo esc_attr($row->status); ?>"><?php echo esc_html($status); ?></span></td>
							<td class="column-info">
							<div class="reserv-info div-for-clear">
								<div class='reserv-info-container'>
									<h5  class="reserv-info-open-title"><?php esc_html_e('Details','booking-calendar'); ?><span class="reserv-info-open"><i class="fa fa-chevron-down" aria-hidden="true"></i></span></h5>
									<span class='form_info'><span class='form_label'><?php esc_html_e('Item Count','booking-calendar'); ?></span> <span class='form_value'><?php echo esc_html($row->count_item); ?></span></span>
									<?php if(!isset($theme_options['hide_price'])) { ?>
									<span class='form_info'><span class='form_label'><?php esc_html_e('Price','booking-calendar'); ?></span> <span class='form_value'><?php echo ($cur_pos == "before" ? esc_html($row->currency) : '') . esc_html($row->price) . (($cur_pos == "after") ? esc_html($row->currency) : ''); ?></span></span>
									<span class='form_info'><span class='form_label'><?php esc_html_e('Total Price','booking-calendar'); ?></span> <span class='form_value'><?php echo esc_html($sale_percent_html) . ($cur_pos == "before" ? esc_html($row->currency) : '') . esc_html($row->total_price) . ($cur_pos == "after" ? esc_html($row->currency) : ''); ?></span></span>
									<?php }
									$payment_text = (WPDEVART_PRO != "extended" || $class == "") ? wpdevart_bc_Bookings::payment_text((array) $row) : '';
									if($payment_text != "") { ?>
									<span class='form_info'><span class='form_label'><?php esc_html_e('Payment','booking-calendar'); ?></span> <span class='form_value'><?php echo esc_html($payment_text); ?></span></span>
									<?php }
									$canceled_text = wpdevart_bc_Bookings::canceled_text((array) $row);
									if($canceled_text != "") { ?>
									<span class='form_info wpdevart-canceled-text'><?php echo esc_html($canceled_text); ?></span>
									<?php } ?>
								</div>
								
							</div>
							<div class="reserv-info-items div-for-clear">
								<?php
								
								/*Hours info*/
								if(isset($day_hours["hours"]) && count($day_hours["hours"])){ ?>
									<div class='reserv-info-container hours_info'>
										<h5><?php esc_html_e('Hours','booking-calendar'); ?></h5>
										<?php  $start = 0;
										$count = 0;
										foreach($day_hours["hours"] as $key => $hour) {
											if((string) $key === (string) $row->start_hour) {
												$start = 1;
											} 
											if($start == 1 && (!($row->end_hour == "" && $count == 1))) { ?>
												<span class='form_info'><span class='form_label'><?php echo esc_html($key); ?></span> <span class='form_value'><?php echo ($cur_pos == "before" ? esc_html($row->currency) : '').(isset($hour["price"]) ? esc_html($hour["price"]) : "").($cur_pos == "after" ? esc_html($row->currency) : ''); ?><span class="hour-info"><?php echo (isset($hour["info_users"])) ? esc_html($hour["info_users"]) : ""; ?></span></span></span>
											<?php $count += 1;
											}
											if((string) $key === (string) $row->end_hour){ 
												$start = 0;
											}
										} ?>
									</div>
								<?php } 
								
								$reserv_info = "<div class='div-for-clear'>";
								/*Form data*/
								if(count($form_data)) {
									$reserv_info .= "<div class='reserv-info-container'>";
									$reserv_info .= "<h5>" .esc_html__("Contact Information",'booking-calendar')."</h5>";
									foreach($form_data as $form_fild_data) {
										if($form_fild_data['type'] == 'countries' && trim($form_fild_data['value']) != "") {
											$reserv_info .= "<span class='form_info'><span class='form_label'>". esc_html(wpdevart_bc_Library::translated_text($form_fild_data["label"])) ."</span> <span class='form_value'>". esc_html(isset($countries[$form_fild_data["value"]]) ? $countries[$form_fild_data["value"]] : $form_fild_data["value"]) ."</span></span>";
										}else {
											$value = $form_fild_data["value"];
											if($form_fild_data["type"] == "upload" && trim($value) != "")
												$value = "<a href='" . esc_url($value) . "' target='_blank' rel='noopener'>" . esc_html__("File", 'booking-calendar') . "</a>";
											else
												$value = wpdevart_bc_Library::answer_html($value);
											$reserv_info .= "<span class='form_info'><span class='form_label'>". esc_html(wpdevart_bc_Library::translated_text($form_fild_data["label"])) ."</span> <span class='form_value'>". $value ."</span></span>";
										}
									}
									$reserv_info .= "</div>";
								}
								/*Extras data*/
								if(count($extras_data)) {
									$reserv_info .= "<div class='reserv-info-container'>";
									$reserv_info .= "<h5>" .esc_html__("Extra Information",'booking-calendar')."</h5>";
									foreach($extras_data as $extra_data) {
										if($extra_data["group_label"] !== "") {
											$reserv_info .= "<h6>".esc_html(wpdevart_bc_Library::translated_text($extra_data["group_label"]))."</h6>";
										}
										$reserv_info .= "<span class='form_info'><span class='form_label'>". esc_html(wpdevart_bc_Library::translated_text($extra_data["label"])) ."</span>"; 
										$reserv_info .= "<span class='form_value'>";
										if($extra_data["price_type"] == "percent") {
											$reserv_info .= "<span class='price-percent'>".esc_html($extra_data["operation"]).esc_html($extra_data["price_percent"])."%</span>";
											$reserv_info .= "<span class='price'>".esc_html($extra_data["operation"]) . (($cur_pos == "before" ? esc_html($row->currency) : '') . (isset($extra_data["price"]) ? esc_html($extra_data["price"]) : "") . (($cur_pos == "after") ? esc_html($row->currency) : ''))."</span></span></span>";
										} else {
											$reserv_info .= "<span class='price'>".esc_html($extra_data["operation"]) .(($cur_pos == "before" ? esc_html($row->currency) : '') . esc_html($extra_data["price"]) . ($cur_pos == "after" ? esc_html($row->currency) : ''))."</span></span></span>";
										}
										
									}
									$reserv_info .= "<h6>" .esc_html__("Price change",'booking-calendar')."</h6>";
									$reserv_info .= "<span class='form_info'><span class='form_label'></span><span class='form_value'>".(($row->extras_price<0)? "" : "+").($cur_pos == "before" ? esc_html($row->currency) : '') . esc_html($row->extras_price) . ($cur_pos == "after" ? esc_html($row->currency) : '')."</span>"; 
									$reserv_info .= "</div></div>";
								}
								/*Billing data*/
								if(isset($billing_data) && count($billing_data) && $row->address_billing != "[]") {
									$reserv_info .= "<div class='reserv-info-container'>";
									$reserv_info .= "<h5>" .esc_html__("Billing address",'booking-calendar')."</h5>";
									foreach($billing_data as $form_fild_data) {
										if($form_fild_data['type'] == 'countries' && trim($form_fild_data['value']) != "") {
											$reserv_info .= "<span class='form_info'><span class='form_label'>". esc_html(wpdevart_bc_Library::translated_text($form_fild_data["label"])) ."</span> <span class='form_value'>". esc_html(isset($countries[$form_fild_data["value"]]) ? $countries[$form_fild_data["value"]] : $form_fild_data["value"]) ."</span></span>";
										}else {
											$reserv_info .= "<span class='form_info'><span class='form_label'>". esc_html(wpdevart_bc_Library::translated_text($form_fild_data["label"])) ."</span> <span class='form_value'>". wpdevart_bc_Library::answer_html($form_fild_data["value"]) ."</span></span>";
										}
									}
									$reserv_info .= "</div>";
								}
								/*Shipping data*/
								if(isset($shipping_data) && count($shipping_data) && $row->address_shipping != "[]") {
									$reserv_info .= "<div class='reserv-info-container'>";
									$reserv_info .= "<h5>" .esc_html__("Shipping address",'booking-calendar')."</h5>";
									foreach($shipping_data as $form_fild_data) {
										if($form_fild_data['type'] == 'countries' && trim($form_fild_data['value']) != "") {
											$reserv_info .= "<span class='form_info'><span class='form_label'>". esc_html(wpdevart_bc_Library::translated_text($form_fild_data["label"])) ."</span> <span class='form_value'>". esc_html(isset($countries[$form_fild_data["value"]]) ? $countries[$form_fild_data["value"]] : $form_fild_data["value"]) ."</span></span>";
										}else {
											$reserv_info .= "<span class='form_info'><span class='form_label'>". esc_html(wpdevart_bc_Library::translated_text($form_fild_data["label"])) ."</span> <span class='form_value'>". wpdevart_bc_Library::answer_html($form_fild_data["value"]) ."</span></span>";
										}
									}
									$reserv_info .= "</div>";
								}
								echo wp_kses($reserv_info, array('div' => array('class' => array()), 'h5' => array(), 'h6' => array(), 'br' => array(), 'span' => array('class' => array()), 'a' => array('href' => array(), 'target' => array(), 'rel' => array())));	?> 		
							  </div>
							</td>
							<?php if(WPDEVART_PRO == "extended" && $class != "") : ?>
								<td class="column-pay">
								<?php
								$payment_column = apply_filters('wpdevart_booking_payment_column', '', $row, $theme_options);
								echo wp_kses($payment_column, array('div' => array('class' => array()), 'h5' => array('class' => array()), 'span' => array('class' => array()), 'br' => array(), 'i' => array('class' => array()), 'a' => array('href' => array(), 'class' => array(), 'target' => array(), 'rel' => array(), 'title' => array()), 'button' => array('type' => array(), 'class' => array(), 'data-id' => array(), 'data-amount' => array(), 'data-currency' => array())));
								if($payment_column == "" && isset($theme_options["paypal"]) && $theme_options["paypal"] == "on" && $row->payment_method == "paypal") : ?>
									<div class="reserv-info div-for-clear">
										<div class='reserv-info-container'>
											<h5  class="reserv-info-open-title"><?php esc_html_e('Payment method - Paypal','booking-calendar'); ?>
											<?php if(count($pay_info)) { ?>
												<span class="reserv-info-open"><i class="fa fa-chevron-down" aria-hidden="true"></i></span>
											<?php } ?>
											</h5>
											<span class='form_info'><span class='form_label'><?php esc_html_e('Payment Status','booking-calendar'); ?></span> <span class='form_value'><span class="payment_status paypal"><?php echo esc_html($row->pay_status); ?></span></span></span>
										</div>
									</div>
									<div class="reserv-info-items div-for-clear paymant_div">
										<?php									
										$pay = "<div class='div-for-clear'>";
										/*Form data*/
										if(count($pay_info)) {
											$pay .= "<div class='reserv-info-container'>";
											$pay .= "<h5>" .esc_html__("Paymant Information",'booking-calendar')."</h5>";
											foreach($pay_info as $key=>$value) {
												$cur = "";
												if($key == "payment_price")
													$cur = $row->currency;
												$pay .= "<span class='form_info'><span class='form_label'>".esc_html(str_replace("_"," ", ucfirst($key))) ."</span> <span class='form_value'>".((isset($theme_options['currency_pos']) && $theme_options['currency_pos'] == "before" && $cur != "") ? esc_html($cur) : ""). esc_html($value) .(((isset($theme_options['currency_pos']) && $theme_options['currency_pos'] == "after") || !isset($theme_options['currency_pos'])) ? esc_html($cur) : '').($key == "tax" ? "%" : "")."</span></span>";
											}
											$pay .= "</div>";
										}
										echo wp_kses($pay, array('div' => array('class' => array()), 'h5' => array(), 'span' => array('class' => array())));	?> 		
										</div>
									  </div>
								  <?php endif; ?>
								  <?php if($payment_column == "" && isset($theme_options["pay_in_cash"]) && $theme_options["pay_in_cash"] == "on"&& $row->payment_method == "pay_in_cash") : ?>
									<div class="reserv-info div-for-clear">
										<div class='reserv-info-container'>
											<h5  class="reserv-info-open-title"><?php esc_html_e('Payment method - Pay in cash','booking-calendar'); ?></h5>
											<span class='form_info'><span class='form_label'><?php esc_html_e('Payment Status','booking-calendar'); ?></span> <span class='form_value'><span class="payment_status pay_in_cash"><?php echo esc_html($row->payment_status); ?></span></span></span>
										</div>
									</div>
								  <?php endif;
								/* buttons for the payments (Extended) */
								echo wp_kses(apply_filters('wpdevart_booking_payment_actions', '', $row, $theme_options), array('div' => array('class' => array()), 'span' => array('class' => array()), 'button' => array('type' => array(), 'class' => array(), 'data-id' => array(), 'data-amount' => array(), 'data-currency' => array(), 'data-methods' => array())));
								?>
								</td>
							<?php endif; ?>
							<td class="column-dates">
							<?php
								if($check_in != "" && $check_out != "") {
									echo esc_html($check_in). "-" .esc_html($check_out);
								} else {
									echo esc_html($single_day);
								} 
								if($hour_html != "") {
									echo "<div>".esc_html__("Hour","booking-calendar")." ".esc_html($hour_html)."</div>";
								} 
								
								if(isset($row->is_new) && $row->is_new == 1){ ?>
									<a href=''  onclick="wpdevart_set_value('task','mark_read'); wpdevart_set_value('cur_id','<?php echo esc_attr($row->id); ?>'); wpdevart_form_submit(event, 'reservations_form')" title="<?php esc_attr_e("Mark as read","booking-calendar"); ?>"><span class='new_res'><?php esc_html_e("New","booking-calendar"); ?></span></a>
								<?php } ?>
						   </td>
						</tr>   
						<tr>   
							<td class="column-buttons" colspan="<?php echo (WPDEVART_PRO == "extended" && $class != "") ? "5" : "4"; ?>">
							<span class="buttons">
								<?php if($row->status == "pending" || $row->status == "canceled" || $row->status == "rejected") { ?>
									<a href="" onclick="wpdevart_set_value('task','approve'); wpdevart_set_value('cur_id','<?php echo esc_attr($row->id); ?>'); wpdevart_form_submit(event, 'reservations_form')"  class="action-button approve-button" ><?php esc_html_e('Approve','booking-calendar'); ?></a>
									<?php if($row->status == "pending") { ?>
										<a href="" onclick="wpdevart_set_value('task','reject'); wpdevart_set_value('cur_id','<?php echo esc_attr($row->id); ?>'); wpdevart_form_submit(event, 'reservations_form')" class="action-button reject-button" ><?php esc_html_e('Reject','booking-calendar'); ?></a>
									<?php  } ?>
								<?php } elseif($row->status == "approved") { ?>
									<a href="" onclick="wpdevart_set_value('task','canceled'); wpdevart_set_value('cur_id','<?php echo esc_attr($row->id); ?>'); wpdevart_form_submit(event, 'reservations_form')" class="action-button cancel-button" ><?php esc_html_e('Cancel','booking-calendar'); ?></a>
								<?php  } ?>
								<a href="" onclick="wpdevart_set_value('task','delete'); wpdevart_set_value('cur_id','<?php echo esc_attr($row->id); ?>'); wpdevart_form_submit(event, 'reservations_form')"  class="action-button delete-button"><?php esc_html_e('Delete','booking-calendar'); ?></a>
							</span>
							
							<span class="buttons">
								<a  <?php echo (WPDEVART_PRO == "extended" ) ? 'onclick="wpdevart_set_value(\'task\',\'edit\'); wpdevart_set_value(\'cur_id\',' . esc_attr($row->id) .'); wpdevart_form_submit(event, \'reservations_form\')"' : ""; ?>  class="action-button cal-edit-button wpdevart-button"><?php esc_html_e('Edit','booking-calendar'); ?>
								<?php if(WPDEVART_PRO != "extended" ) : ?>
									<span>(Extended)</span>
								<?php endif; ?>
								</a>	
							  <?php if(WPDEVART_PRO == "extended" && $class != "" && isset($row->payment_status) && $row->payment_status != "") : /* the status is shown in the payment column */ ?>
								<a  onclick="quick_edit(this,'<?php echo esc_attr($row->id); ?>');"  class="action-button quick-edit-button wpdevart-button"><?php esc_html_e('Payment Status Edit','booking-calendar'); ?></a>
							  <?php endif; ?>
								<a  onclick="cancel_edit(this,'<?php echo esc_attr($row->id); ?>');"  class="action-button cancel-edit-button wpdevart-button cancel_<?php echo esc_attr($row->id); ?>"><?php esc_html_e('Cancel','booking-calendar'); ?></a>
								<a  onclick="quick_update(this,'<?php echo esc_attr($row->id); ?>');"  class="action-button update-edit-button wpdevart-button"><?php esc_html_e('Update','booking-calendar'); ?></a>
								<span class="spinner"></span>
							</span>
							</td>
							<td colspan="1">
								<div class="created_date"><?php esc_html_e('Created:','booking-calendar'); ?> <?php echo esc_html(gmdate($date_format. " H:i", strtotime($row->date_created))); ?></div>
							</td>
						</tr>
				<?php	}
				 }
				 if($calendar_id == 0 || !count((array) $rows)) { ?>
						<tr class="no-items">
							<td class="colspanchange" colspan="<?php echo (WPDEVART_PRO == "extended" && $class != "") ? 6 : 5; ?>"><?php $calendar_id == 0 ? esc_html_e('Select a calendar to see its reservations.','booking-calendar') : esc_html_e('No reservations found.','booking-calendar'); ?></td>
						</tr>
				<?php } ?>
				</tbody>
			</table>
			
			<input type="hidden" name="task" id="task" value="">
			<input type="hidden" name="id" id="cur_id" value="">
			<input type="hidden" name="calendar_id" value="<?php echo esc_attr($calendar_id); ?>">
			<input type="hidden" name="order_by" id="order_by" value="<?php echo (isset($_POST['order_by']))? esc_attr(sanitize_text_field(wp_unslash($_POST['order_by']))) : ""; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only: keeps the current sort column of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows(). ?>"/>
			<input type="hidden" name="asc_desc" id="asc_desc" value="<?php echo (isset($_POST['asc_desc']))? esc_attr(sanitize_text_field(wp_unslash($_POST['asc_desc']))) : ""; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only: keeps the current sort direction of the capability-restricted Reservations list; the filter submit is nonce-checked in wpdevart_bc_ModelReservations::get_reservations_rows(). ?>"/>
			<?php wp_nonce_field( 'action_item', '_wpdevart_bc_nonce' ); ?>
			<?php if($calendar_id != 0) {
				wpdevart_bc_Library::items_nav($items_nav['limit'],$items_nav['total'],'reservations_form');
			}	?>	
		</form>
	</div>
<?php
	}  
	
    public function display_month_reservations() {
		$calendar_id = absint(wpdevart_bc_Library::get_value("calendar_id", 0));
		$calendar_rows = $this->model_obj->get_calendar_rows();  ?>
		<div id="wpdevart_reservations_container" class="wpdevart-list-container month-view">
		<form action="admin.php?page=wpdevart-reservations" method="get" id="reservations_form">
			<div id="action-buttons" class="div-for-clear">
				<div id="reservation_header" class="div-for-clear">
					<div class="div-for-clear">
						<span class="admin_logo"></span>
						<h1><?php esc_html_e('Reservations Month View','booking-calendar'); ?> </h1>
					</div>
					<select name="calendar_id" onchange="wpdevart_set_value('task','display_month_reservations');this.form.submit()">
						<option value='0'><?php esc_html_e('Select Calendar','booking-calendar'); ?></option>
						<?php foreach($calendar_rows as $calendar_row) {
							echo "<option value='".esc_attr($calendar_row["id"])."' ".selected($calendar_id, $calendar_row["id"],false).">".esc_html($calendar_row["title"])."</option>";
						} ?>
					</select>
					<a id="view_list" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations', 'calendar_id' => esc_attr($calendar_id),'task' => 'display_reservations' ), admin_url('admin.php'))); ?>"><span class="reservation-item-info"><?php esc_html_e('Reservation List View','booking-calendar'); ?></span></a>
					<span id="view_calendar"><span class="reservation-item-info"><?php esc_html_e('Reservation Month View','booking-calendar'); ?></span></span>
					<?php $this->timeline_button(); ?>
					<a id="add_reservation" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations', 'calendar_id' => esc_attr($calendar_id),'task' => 'add' ), admin_url('admin.php'))); ?>" class="add-reservation"><span class="plus">+</span><span class="reservation-item-info"><?php esc_html_e('Add Reservation','booking-calendar'); ?></span></a>
				</div>
				
			</div>
			<div class="wpdevart_res_month_view">
				<?php
				if($calendar_id != 0) {
					$booking_obg = new wpdevart_bc_calendar();
					$result = $booking_obg->wpdevart_booking_calendar_res($calendar_id);			
					echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wpdevart_booking_calendar_res() prints the calendar itself (escaped where built in includes/main_class.php, includes/booking_class.php) and returns nothing, so this prints an empty value.
				} ?>
			</div>
			<input type="hidden" name="task" id="task" value="">
			<input type="hidden" name="page" id="page" value="wpdevart-reservations">
		</form>
	</div>
<?php
	}  
	
	public function add() {
		$calendar_id = absint(wpdevart_bc_Library::get_value("calendar_id", 0));
		
		$calendar_rows = $this->model_obj->get_calendar_rows(); ?>
		<div id="wpdevart_add_reservations_container"  class="wpdevart-list-container">
			<form action="admin.php?page=wpdevart-reservations" method="get" id="reservations_form">
				<div id="action-buttons" class="div-for-clear">
					<div id="reservation_header" class="div-for-clear">
						<div class="div-for-clear">
							<span class="admin_logo"></span>
							<h1><?php esc_html_e('Add Reservation','booking-calendar'); ?> </h1>
						</div>
						<select name="calendar_id" onchange="wpdevart_set_value('task','add');this.form.submit()">
							<option value='0'><?php esc_html_e('Select Calendar','booking-calendar'); ?></option>
							<?php foreach($calendar_rows as $calendar_row) {
								echo "<option value='".esc_attr($calendar_row["id"])."' ".selected($calendar_id, $calendar_row["id"],false).">".esc_html($calendar_row["title"])."</option>";
							} ?>
						</select>
						<a id="view_list" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations', 'calendar_id' => esc_attr($calendar_id),'task' => 'display_reservations' ), admin_url('admin.php'))); ?>"><span class="reservation-item-info"><?php esc_html_e('Reservation List View','booking-calendar'); ?></span></a>
						<?php if (WPDEVART_PRO == "free") : ?>
							<span id="view_calendar" class="pro-field"><span class="reservation-item-info"><?php esc_html_e('Reservation Month View','booking-calendar'); ?><span class="pro_feature">(Pro Feature!)</span></span></span>
						<?php else : ?>
							<a id="view_calendar" href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-reservations', 'calendar_id' => esc_attr($calendar_id),'task' => 'display_month_reservations' ), admin_url('admin.php'))); ?>"><span class="reservation-item-info"><?php esc_html_e('Reservation Month View','booking-calendar'); ?></span></a>
						<?php endif; ?>
						<?php $this->timeline_button(); ?>
						<span id="add_reservation" class="add-reservation"><span class="plus">+</span><span class="reservation-item-info"><?php esc_html_e('Add Reservation','booking-calendar'); ?></span></span>
					</div>
					<input type="hidden" name="task" id="task" value="add">
					<input type="hidden" name="page" id="page" value="wpdevart-reservations">
				</div>
			</form>
			<div class="wpdevart_add_res">
				<?php
				if($calendar_id != 0) {
					$booking_obg = new wpdevart_bc_calendar();
					$result = $booking_obg->wpdevart_booking_calendar($calendar_id);
					echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar/booking-form HTML from wpdevart_Main (includes/main_class.php, includes/booking_class.php), which escape every dynamic value where the markup is built; it holds <form>, <input>, <script> and data-* markup that wp_kses would strip.
				} ?>
			</div>
				
		</div>
	<?php	
	}
	
	public function edit( $id ) {
		$calendar_id = absint(wpdevart_bc_Library::get_value("calendar_id", 0));  ?>
		<div id="wpdevart_add_reservations_container"  class="wpdevart-list-container">
			<div class="div-for-clear">
				<span class="admin_logo"></span>
				<h1><?php esc_html_e('Edit Reservation','booking-calendar'); ?> </h1>
			</div>
			<div id="wpdevart_update_res" class="wpdevart_add_res">
				<?php
				if($calendar_id != 0) {
					$booking_obg = new wpdevart_bc_calendar();
					$result = $booking_obg->wpdevart_booking_calendar($calendar_id, $id);
					echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar/booking-form HTML from wpdevart_Main (includes/main_class.php, includes/booking_class.php), which escape every dynamic value where the markup is built; it holds <form>, <input>, <script> and data-* markup that wp_kses would strip.
				} ?>
			</div>
		</div>
	<?php	
	}

	private function get_date_diff($date1, $date2) {
		$start = strtotime($date1);
		$end = strtotime($date2);
		$datediff = $start - $end;
		return floor($datediff/(60*60*24));
	}
 
  
}

?>