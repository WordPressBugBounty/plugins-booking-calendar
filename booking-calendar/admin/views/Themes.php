<?php
class wpdevart_bc_ViewThemes {
	public $model_obj;
    	
    public function __construct( $model ) {
		$this->model_obj = $model;
    }	
    public function display_themes($error_msg="",$delete=true) {
		$rows = $this->model_obj->get_themes_rows();
		$current_user = get_current_user_id();
		$current_user_info = get_userdata( $current_user ); 
		$current_user_info = $current_user_info->roles; 
		$role = isset($current_user_info[0]) ? $current_user_info[0] : "";
		$items_nav = $this->model_obj->items_nav();
		$asc_desc = ((isset($_POST['asc_desc']) && $_POST['asc_desc'] == 'asc') ? 'asc' : 'desc'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only sort direction of the capability-restricted Themes admin list; only compared with the literal 'asc', nothing is saved or changed.
		$res_order_by = (isset($_POST['order_by']) ? sanitize_sql_orderby(wp_unslash($_POST['order_by'])) :  'id'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only sort column of the capability-restricted Themes admin list (the list query whitelists it in the model); nothing is saved or changed.
		$res_order_class = 'sorted ' . $asc_desc; ?>
		<div id="wpdevart_themes_container" class="wpdevart-list-container">
			<div id="action-buttons" class="div-for-clear">
				<div class="div-for-clear">
					<span class="admin_logo"></span>
					<h1><?php esc_html_e('Themes','booking-calendar'); ?> </h1>
				</div>
				<a href="" onclick="wpdevart_set_value('task','add'); wpdevart_form_submit(event, 'themes_form')" class="action-link"><?php esc_html_e('Add Theme','booking-calendar'); ?></a>
				<a href="" onclick="wpdevart_set_value('task','delete_selected'); wpdevart_form_submit(event, 'themes_form')" class="action-link delete-link"><?php esc_html_e('Delete','booking-calendar'); ?></a>
			</div>
			<?php if(isset($error_msg) && $error_msg != "") {
				$class = "error";
				if($delete === true) {
					$class = "updated";
				} ?>
				<div id="message" class="<?php echo esc_attr($class); ?> notice is-dismissible"><p><?php echo esc_html($error_msg); ?></p></div>
			<?php } ?>
			<form action="admin.php?page=wpdevart-themes" method="post" id="themes_form">
			<?php wpdevart_bc_Library::items_nav($items_nav['limit'],$items_nav['total'],'themes_form'); ?>
				<table class="wp-list-table widefat fixed pages wpdevart-table"> 
					<thead>
						<tr>
							<th class="check-column"><input type="checkbox" name="check_all" onclick="check_all_checkboxes(this,'check_for_action');"></th>
							<th class="small-column"><?php esc_html_e('ID','booking-calendar'); ?></th>
							<th><?php esc_html_e('Title','booking-calendar'); ?></th>
							<?php if($role == "administrator"){ ?>
								<th><?php esc_html_e('User','booking-calendar'); ?></th>
							<?php } ?>	
							<th class="action-column action-column-duplicate"><?php esc_html_e('Duplicate','booking-calendar'); ?></th>
							<th class="action-column"><?php esc_html_e('Edit','booking-calendar'); ?></th>
							<th class="action-column"><?php esc_html_e('Delete','booking-calendar'); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php
						foreach ( $rows as $row ) { ?>
							<tr>
								<td><input type="checkbox" name="check_for_action[]" class="check_for_action" value="<?php echo intval($row->id); ?>"></td>
								<td><?php echo intval($row->id); ?></td>
								<td class="column-title"><a href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-themes', 'task' => 'edit', 'id' => intval($row->id) ), admin_url('admin.php'))); ?>"><?php echo esc_html($row->title); ?></a></td>
								<?php if($role == "administrator"){
                                     $user = $row->user_id;
									 $user_info = get_userdata( $user ); ?>
									<td class="column-user"><a href="<?php echo esc_url(get_edit_user_link( $user )); ?>"><?php echo ($user_info)? esc_html($user_info->user_login) : ""; ?></a></td>
								<?php } ?>	
								<td><a href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-themes', 'task' => 'duplicate', 'id' => intval($row->id), '_wpdevart_bc_nonce' => wp_create_nonce( 'duplicate_item' ) ), admin_url('admin.php'))); ?>"><?php esc_html_e('Duplicate','booking-calendar'); ?></a></td>
								<td><a href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-themes', 'task' => 'edit', 'id' => intval($row->id) ), admin_url('admin.php'))); ?>"><?php esc_html_e('Edit','booking-calendar'); ?></a></td>
								<td><a href="" onclick="wpdevart_set_value('task','delete'); wpdevart_set_value('cur_id','<?php echo intval($row->id); ?>'); wpdevart_form_submit(event, 'themes_form')" ><?php esc_html_e('Delete','booking-calendar'); ?></a></td>
							</tr>
					<?php	}
					?>
					</tbody>
				</table>
				<input type="hidden" name="task" id="task" value="">
				<input type="hidden" name="id" id="cur_id" value="">
				<?php wp_nonce_field( 'delete_item', '_wpdevart_bc_nonce' ); ?>
				<?php wpdevart_bc_Library::items_nav($items_nav['limit'],$items_nav['total'],'themes_form'); ?>
			</form>
		</div>
    <?php }
	
    public function edit_setting( $id = 0 ) { 
	    $form_rows = $this->model_obj->get_form_rows();
		$wpdevart_themes = array(
	
			/* General Themes */
			'general' => array(
				'title' => __('General','booking-calendar'),
				'sections' => array(
				    'general' => array(
						'date_format' => array(
							'id'   => 'date_format',
							'title' => __('Date format','booking-calendar'),
							'description' =>__('Select date format for emails and the reservation table','booking-calendar'),
							'valid_options' => array(
							  'F j, Y' => gmdate('F j, Y'),
							  'd.m.Y' => gmdate('d.m.Y'),
							  'd-m-Y' => gmdate('d-m-Y'),
							  'm/d/Y' => gmdate('m/d/Y')
							),
							'type' => 'select',
							'default' => ''
						),
						'week_days' => array(
							'id'   => 'week_days',
							'title' => __('Week days format','booking-calendar'),
							'description' => __('Select week days format','booking-calendar' ),
							'valid_options' => array(
							  '0' => __('Sunday','booking-calendar'),
							  '1' => __('Sun','booking-calendar'),
							  '2' => __('Su','booking-calendar')
							),
							'type' => 'select',
							'default' => ''
						),
						'week_days_mob' => array(
							'id'   => 'week_days_mob',
							'title' => __('Week days format on mobile','booking-calendar'),
							'description' => __('Select week days format','booking-calendar' ),
							'valid_options' => array(
							  '0' => __('Sunday','booking-calendar'),
							  '1' => __('Sun','booking-calendar'),
							  '2' => __('Su','booking-calendar')
							),
							'type' => 'select',
							'default' => '1'
						),
						/*'tyme_type' => array(
							'id'   => 'tyme_type',
							'title' => __( 'Tyme type', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'default' => ''
						),
						'month_number' => array(
							'id'   => 'month_number',
							'title' => __( 'Number of months', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'default' => 1
						),*/
						'day_start' => array(
							'id'   => 'day_start',
							'title' => __('Start day of the week','booking-calendar'),
							'description' => __('Select start day of the week for calendar','booking-calendar'),
							'valid_options' => array(
							  '0' => __('Sunday','booking-calendar'),
							  '1' => __('Monday','booking-calendar'),
							  '2' => __('Tuesday','booking-calendar'),
							  '3' => __('Wednesday','booking-calendar'),
							  '4' => __('Thursday','booking-calendar'),
							  '5' => __('Friday','booking-calendar'),
							  '6' => __('Saturday','booking-calendar')
							),
							'type' => 'select',
							'default' => '1'
						),
						'default_year' => array(
							'id'   => 'default_year',
							'title' => __('Default year','booking-calendar'),
							'description' => __('Type here default year(for example 2018)','booking-calendar' ),
							'type' => 'text',
							'pro' => 'pro',
							'default' => ''
						),
						'default_month' => array(
							'id'   => 'default_month',
							'title' => __('Default month','booking-calendar'),
							'description' => __('Select default month for calendar','booking-calendar' ),
							'valid_options' => $this->get_month(),
							'type' => 'select',
							'pro' => 'pro',
							'default' => '0'
						),
						'month_select' => array(
							'id'   => 'month_select',
							'title' =>__('Change month with select','booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'default' => ''
						),	
						'cal_animation_type' => array(
							'id'   => 'cal_animation_type',
							'title' => __('Calendar animation type','booking-calendar'),
							'description' => __('Select calendar animation type','booking-calendar' ),
							'valid_options' => $this->cal_animation_type(),
							'type' => 'select',
							'pro' => 'pro',
							'default' => 'none'
						),
						'scroll_offset' => array(
							'id'   => 'scroll_offset',
							'title' => __('Scroll offset','booking-calendar' ),
							'description' => __('After selecting date or hour on calendar you will be scroll down to the form, so correct the scrolling distance using this option, type only numbers(also you can type reverse numbers, for example -150)','booking-calendar' ),
							'type' => 'text',
							'default' => ''
						),
						'show_form' => array(
							'id'   => 'show_form',
							'title' =>__('Show form before select the days','booking-calendar'),
							'description' => __('Use this option if you need to display form before users select date or hour on the calendar','booking-calendar' ),
							'type' => 'checkbox',
							'pro' => 'pro',
							'default' => 'on'
						),	
						'hide_price' => array(
							'id'   => 'hide_price',
							'title' =>__('Hide price in form','booking-calendar'),
							'description' => __('Hide price in form','booking-calendar' ),
							'type' => 'checkbox',
							'default' => ''
						),						
						'unavailable_week_days' => array(
							'id'   => 'unavailable_week_days',
							'title' => __('Unavailable week days','booking-calendar'),
							'description' => __('Select unavailable week days for calendar','booking-calendar' ),
							'valid_options' => array(
							  '0' => __('Sunday','booking-calendar'),
							  '1' => __( 'Monday','booking-calendar'),
							  '2' => __('Tuesday','booking-calendar'),
							  '3' => __( 'Wednesday','booking-calendar'),
							  '4' => __('Thursday','booking-calendar'),
							  '5' => __('Friday','booking-calendar'),
							  '6' => __('Saturday','booking-calendar')
							),
							'type' => 'checkbox',
							'default' => array()
						),
						'type_days_selection' => array(
							'id'   => 'type_days_selection',
							'title' => __('Type of days selection in calendar','booking-calendar'),
							'description' => __('Select the type of days selection in calendar','booking-calendar' ),
							'type' => 'radio_enable',
							'valid_options' => array("multiple_days"=>__("Multiple days",'booking-calendar'),"single_day"=>__("Single day",'booking-calendar')),
							'enable' => array('multiple_days'=>array('price_for_night','min_days','max_days','sale_conditions')),
							'default' => 'multiple_days'
						),
						'sale_conditions' => array(
							'id'   => 'sale_conditions',
							'title' => __('Discount depending on the days','booking-calendar' ),
							'description' => '',
							'type' => 'conditions',
							'day' => true,
							'pro' => 'extended',
							'default' => ''
						),
						'min_days' => array(
							'id'   => 'min_days',
							'title' => __('Minumum booking day','booking-calendar' ),
							'description' => __('Select the minimum booking day, if you left this field empty then it will automatically set minimum booking day equals one','booking-calendar' ),
							'type' => 'text',
							'pro' => 'extended',
							'default' => ''
						),
						'max_days' => array(
							'id'   => 'max_days',
							'title' => __('Maximum booking days','booking-calendar' ),
							'description' => __('Select the maximum booking days, if you left this field empty then users can book unlimited days','booking-calendar' ),
							'type' => 'text',
							'pro' => 'extended',
							'default' => ''
						),
						'price_for_night' => array(
							'id'   => 'price_for_night',
							'title' => __('Calculate price for night','booking-calendar'),
							'description' => __('Calculate price for night','booking-calendar'),
							'type' => 'checkbox',
							'default' => ''
						),
						'enable_checkinout' => array(
							'id'   => 'enable_checkinout',
							'title' => __('Enable check in/check out','booking-calendar'),
							'description' => __('Show check in/check out text in form','booking-calendar'),
							'type' => 'checkbox',
							'default' => 'on'
						),
						'enable_night_count' => array(
							'id'   => 'enable_night_count',
							'title' => __('Enable number of night','booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'default' => ''
						),
						'enable_number_items' => array(
							'id'   => 'enable_number_items',
							'title' => __('Show items count in form','booking-calendar'),
							'description' => __('Use this option if you need show the number of items in form','booking-calendar'),
							'type' => 'checkbox',
							'default' => 'on'
						),
						'max_item' => array(
							'id'   => 'max_item',
							'title' => __('Maximum item count','booking-calendar'),
							'description' => __('Type the maximum item count that users can choose per one booking request.','booking-calendar'),
							'type' => 'text',
							'default' => ''
						),
						'min_item' => array(
							'id'   => 'min_item',
							'title' => __('Minimum item count','booking-calendar'),
							'description' => __('Type the minimum item count that users can choose per one booking request.','booking-calendar'),
							'type' => 'text',
							'default' => ''
						),
						'count_item_view' => array(
							'id'   => 'count_item_view',
							'title' => __('Item count field','booking-calendar'),
							'description' => __('How visitors choose the item count in the booking form. You can rename the field in "Default texts", for example to "People".','booking-calendar'),
							'type' => 'select',
							'valid_options' => array(
								'list' => __('Drop down list','booking-calendar'),
								'buttons' => __('+ and − buttons','booking-calendar')
							),
							'default' => 'list'
						),
						'people_price' => array(
							'id'   => 'people_price',
							'title' => __('Price by number of people','booking-calendar'),
							'description' => __('A price list for the item count of the form, for example 1 person $5, 2 people $8, 3 people $10. The prices are for one day (night, hour). A day without a price counts as 0: then "Instead" and "Added" give the same sum.','booking-calendar'),
							'type' => 'select',
							'pro' => 'extended',
							'valid_options' => array(
								'off' => __('Off','booking-calendar'),
								'replace' => __('Instead of the price of the day','booking-calendar'),
								'add' => __('Added to the price of the day','booking-calendar')
							),
							'default' => 'off'
						),
						'people_price_for' => array(
							'id'   => 'people_price_for',
							'title' => __('The prices in the list are','booking-calendar'),
							'description' => __('For example a line "2 people, $18": for all people together two people pay $18, for each person they pay $36.','booking-calendar'),
							'type' => 'select',
							'pro' => 'extended',
							'valid_options' => array(
								'group' => __('For all people together','booking-calendar'),
								'person' => __('For each person','booking-calendar')
							),
							'default' => 'group'
						),
						'people_prices' => array(
							'id'   => 'people_prices',
							'title' => __('Price list','booking-calendar'),
							'description' => __('A line is used from its number of people up to the next line. "Instead of the price of the day": below the first line the usual price is used, the price of the day multiplied by the item count. "Added to the price of the day": the price of the day is counted once, not for every person.','booking-calendar'),
							'type' => 'pairs',
							'columns' => array('count' => __('People, from','booking-calendar'), 'price' => __('Price','booking-calendar')),
							'pro' => 'extended',
							'default' => ''
						),
						'hide_count_available' => array(
							'id'   => 'hide_count_available',
							'title' => __('Hide number of available events','booking-calendar'),
							'description' => __("Select this option if you don't need to display the number of available events on calendar in front-end",'booking-calendar'),
							'type' => 'checkbox',
							'default' => ''
						),
						'show_user_info' => array(
							'id'   => 'show_user_info',
							'title' => __('Show users information on the calendar(front-end)','booking-calendar'),
							'description' => __("This option allows to display users information on the calendar",'booking-calendar'),
							'type' => 'checkbox_enable',
							'enable' => array('wich_status','show_user_name', 'show_user_status','show_user_item_count'),
							'default' => ''
						),
						'wich_status' => array(
							'id'   => 'wich_status',
							'title' => __('Which status to display?','booking-calendar'),
							'description' => __("Check the status that will be displayed",'booking-calendar'),
							'type' => 'checkbox',
							'extra_div'=> true,
							'valid_options' => array(
							  'approved' => __('Approved','booking-calendar'),
							  'pending' => __( 'Pending','booking-calendar')
							),
							'default' => array('approved')
						),
						'show_user_name' => array(
							'id'   => 'show_user_name',
							'title' => __('Show users names','booking-calendar'),
							'description' => __("This option will display users names on the calendar.",'booking-calendar'),
							'type' => 'checkbox',
							'default' => ''
						),
						'show_user_email' => array(
							'id'   => 'show_user_email',
							'title' => __('Show users emails','booking-calendar'),
							'description' => __("This option will display users emails on the calendar.",'booking-calendar'),
							'type' => 'checkbox',
							'default' => ''
						),
						'show_user_status' => array(
							'id'   => 'show_user_status',
							'title' => __('Show reservation status','booking-calendar'),
							'description' => __("This option will display reservation status on the calendar.",'booking-calendar'),
							'type' => 'checkbox',
							'extra_div_end'=> true,
							'default' => ''
						),
						/*'show_user_item_count' => array(
							'id'   => 'show_user_item_count',
							'title' => __('Show user item count???','booking-calendar'),
							'description' => __("Show user name in information tooltip???",'booking-calendar'),
							'type' => 'checkbox',
							'default' => ''
						),*/
						'enable_terms_cond' => array(
							'id'   => 'enable_terms_cond',
							'title' => __('Enable terms & conditions','booking-calendar'),
							'description' => __('Enable terms & conditions option','booking-calendar'),
							'enable' => array('terms_cond_link'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'terms_cond_link' => array(
							'id'   => 'terms_cond_link',
							'title' => __('Terms & conditions link','booking-calendar'),
							'description' =>__('Insert here the url for terms & conditions text','booking-calendar'),
							'type' => 'text',
							'extra_div'=> true,
							'extra_div_end'=> true,
							'default' => ''
						),
						'enable_form_title' => array(
							'id'   => 'enable_form_title',
							'title' =>__( 'Show title of form','booking-calendar'),
							'description' => __('Show or hide the title of form','booking-calendar' ),
							'type' => 'checkbox',
							'default' => 'on'
						),
						'enable_extras_title' => array(
							'id'   => 'enable_extras_title',
							'title' => __('Show title of extra','booking-calendar'),
							'description' => __('Show or hide the title of extra','booking-calendar' ),
							'type' => 'checkbox',
							'default' => 'on'
						),
						'layout' => array(
							'id'   => 'layout',
							'title' => __('Booking layout','booking-calendar'),
							'description' => '',
							'type' => 'radio_enable',
							'valid_options' => array("form_below"=>__("Form below calendar",'booking-calendar'),"form_right"=>__("Form in the right side",'booking-calendar')),
							'enable' => array('form_right'=>array('calendar_width','form_width')),
							'default' => 'form_below'
						),
						'calendar_width' => array(
							'id'   => 'calendar_width',
							'title' => __('Calendar width in percent','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '55'
						),
						'form_width' => array(
							'id'   => 'form_width',
							'title' => __('Form width in percent','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '43'
						),
						'form_layout' => array(
							'id'   => 'form_layout',
							'title' => __('Form layout','booking-calendar'),
							'description' => '',
							'type' => 'radio',
							'valid_options' => array("one_col"=>__("One column",'booking-calendar'),"two_col"=>__("Two columns",'booking-calendar')),
							'default' => 'two_col'
						),
						'legend_enable' => array(
							'id'   => 'legend_enable',
							'title' => __('Display days status texts below calendare','booking-calendar'),
							'description' =>__('Display days status texts below calendar(Available, Booked, Unavailable)','booking-calendar'),
							'enable' => array('legend_available_enable','legend_available','legend_booked_enable','legend_booked','legend_unavailable_enable','legend_unavailable'),
							'type' => 'checkbox_enable',
							'default' => 'on'
						),
						'legend_available_enable' => array(
							'id'   => 'legend_available_enable',
							'title' => __('Available','booking-calendar'),
							'description' => '',
							'enable' => array('legend_available'),
							'type' => 'checkbox_enable',
							'extra_div'=> true,
							'default' => 'on'
						),
						'legend_available' => array(
							'id'   => 'legend_available',
							'title' => '',
							'description' => '',
							'type' => 'text',
							'default' => 'Available'
						),
						'legend_booked_enable' => array(
							'id'   => 'legend_booked_enable',
							'title' => __('Booked','booking-calendar'),
							'description' => '',
							'enable' => array('legend_booked'),
							'type' => 'checkbox_enable',
							'default' => 'on'
						),
						'legend_booked' => array(
							'id'   => 'legend_booked',
							'title' => '',
							'description' => '',
							'type' => 'text',
							'default' => 'Booked'
						),
						'legend_unavailable_enable' => array(
							'id'   => 'legend_unavailable_enable',
							'title' =>__('Unavailable','booking-calendar'),
							'description' => '',
							'enable' => array('legend_unavailable'),
							'type' => 'checkbox_enable',
							'default' => 'on'
						),
						'legend_unavailable' => array(
							'id'   => 'legend_unavailable',
							'title' => '',
							'description' => '',
							'type' => 'text',
							'extra_div_end'=> true,
							'default' => 'Unavailable'
						),
						'action_after_submit' => array(
							'id'   => 'action_after_submit',
							'title' => __('Action after submition','booking-calendar'),
							'description' => __('Selct the action after users submit the booking form','booking-calendar' ),
							'valid_options' => array(
								'stay_on_calendar' => __('Stay on Calendar','booking-calendar'),
								'redirect' => __('Redirect visitor to a new page','booking-calendar')
							),
							'enable' => array('stay_on_calendar'=>array('message_text'),'redirect' =>array( 'redirect_url')),
							'type' => 'radio_enable',
							'pro' => 'pro',
							'default' => 'stay_on_calendar'
						),
						'message_text' => array(
							'id'   => 'message_text',
							'title' => __('Message after submition','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Thanks :)'
						),
						/*'time_of_message' => array(
							'id'   => 'time_of_message',
							'title' => __( 'Time of message showing', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'default' => '30'
						),*/
						'redirect_url' => array(
							'id'   => 'redirect_url',
							'title' => __('URL','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => ''
						),
						'messages_pos' => array(
							'id'   => 'messages_pos',
							'title' => __('Messages position','booking-calendar'),
							'description' => __('Success and error messages position','booking-calendar' ),
							'valid_options' => array(
								'top' => __('Top','booking-calendar'),
								'bottom' => __('Bottom','booking-calendar')
							),
							'type' => 'radio',
							'default' => 'top'
						),
						'custom_css_enabled' => array(
							'id'   => 'custom_css_enabled',
							'title' => 'Enable custom css',
							'description' => "",
							'enable' => array('custom_css'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'custom_css' => array(
							'id'   => 'custom_css',
							'title' => 'Custom css',
							'description' => "",
							'extra_div' => true,
							'extra_div_end' => true,
							'type' => 'textarea',
							'default' => ''
						),
						'design_css_note' => array(
							'id'   => 'design_css_note',
							'title' => '',
							'type' => 'design_css_note',
							'default' => ''
						),
					),
					'currency_settings' => array(
						'currency' => array(
							'id'   => 'currency',
							'title' => __('Currency','booking-calendar'),
							'description' => __('Select the default currency for calendar','booking-calendar' ),
							'valid_options' => wpdevart_bc_currency_list(),
							'currency' => true,
							'type' => 'select',
							'default' => 'USD'
						),
						'currency_pos' => array(
							'id'   => 'currency_pos',
							'title' => __( 'Currency position', 'booking-calendar' ),
							'description' => __('Select the currency position(after or before price)','booking-calendar' ),
							'valid_options' => array("after" => "After","before" => "Before"),
							'type' => 'radio',
							'pro' => 'pro',
							'default' => 'after'
						)
					),
					'hours_settings' => array(
						'hours_enabled' => array(
							'id'   => 'hours_enabled',
							'title' => 'Enable hours',
							'description' => __('Enable this option if you need to create hour booking calendar','booking-calendar' ),
							'enable' => array('type_hours_selection','hours'),
							'type' => 'checkbox_enable',
							'pro' => 'pro',
							'default' => ''
						),/*
						'hours_interval_enabled' => array(
							'id'   => 'hours_interval_enabled',
							'title' => __( 'Hours Interval Enabled', 'booking-calendar' ),
							'description' => '',
							'extra_div' => true,
							'type' => 'checkbox',
							'default' => ''
						),*/
						'type_hours_selection' => array(
							'id'   => 'type_hours_selection',
							'title' => 'Type of hours selection in calendar',
							'description' => __('Choose the type of hours selection in calendar','booking-calendar' ),
							'type' => 'radio_enable',
							'enable' => array('multiple_hours'=>array('hours_sale_conditions','min_hours','max_hours')),
							'extra_div' => true,
							'valid_options' => array("multiple_hours"=>"Multiple hours","single_hour"=>"Single hour"),
							'pro' => 'pro',
							'default' => 'multiple_hours'
						),
						'hours_sale_conditions' => array(
							'id'   => 'hours_sale_conditions',
							'title' => __('Discount depending on the hours','booking-calendar' ),
							'description' => '',
							'type' => 'conditions',
							'pro' => 'extended',
							'default' => ''
						),
						'min_hours' => array(
							'id'   => 'min_hours',
							'title' => __('Minimum hours count','booking-calendar' ),
							'description' => __('1 if empty','booking-calendar' ),
							'type' => 'text',
							'pro' => 'extended',
							'default' => ''
						),
						'max_hours' => array(
							'id'   => 'max_hours',
							'title' => __('Maximm hours count','booking-calendar' ),
							'description' => __('Unlimited if empty','booking-calendar' ),
							'type' => 'text',
							'pro' => 'extended',
							'default' => ''
						),
						'show_hours_info' => array(
							'id'   => 'show_hours_info',
							'title' => 'Show hours availability info on hover',
							'description' => __('Display hours availability info when users mouse over on calendar days','booking-calendar' ),
							'type' => 'checkbox',
							'pro' => 'pro',
							'default' => 'on'
						),
						'hours' => array(
							'id'   => 'hours',
							'title' => 'Hours',
							'description' => __( 'Add a simple hour field(hh:mm) using "Add Hour" button or use our default hours button "Add Default", that will add 24 fields with 1 hour inteval for all day. Use 24 hour format.','booking-calendar' ),
							'extra_div_end' => true,
							'type' => 'hours_element',
							'pro' => 'pro',
							'default' => ''
						),
					),
					'widget_settings' => array(
						'show_day_info_on_hover' => array(
							'id'   => 'show_day_info_on_hover',
							'title' => __('Show day info on hover','booking-calendar'),
							'description' => __('Select this option if you need to display days info on hover(only for widget calendar)','booking-calendar' ),
							'type' => 'checkbox',
							'default' => 'on'
						)
					),
					'admin_settings' => array(
						'delete_prev_date' => array(
							'id'   => 'delete_prev_date',
							'title' => __('Delete previous dates','booking-calendar'),
							'description' =>  __('Use this option if you need to clear the information for previous dates on calendar','booking-calendar' ),
							'type' => 'checkbox',
							'pro' => 'pro',
							'default' => ''
						),
						'enable_instant_approval' => array(
							'id'   => 'enable_instant_approval',
							'title' => __('Enable instant approval','booking-calendar'),
							'description' => __('Select this if you need approve the booking requests instantly, without moderation','booking-calendar'),
							'type' => 'checkbox',
							'default' => ''
						),
						'enable_psuccess_approval' => array(
							'id'   => 'enable_psuccess_approval',
							'title' => __('Enable instant approve for success payment','booking-calendar'),
							'description' => __('Select this if you need approve the booking requests after payment success','booking-calendar'),
							'type' => 'checkbox',
							'default' => ''
						),
						'days_for_new' => array(
							'id'   => 'days_for_new',
							'title' => __('After how many days mark reservations as read','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '30'
						)
					)
                )					
			),
			"styles_and_colors" => array(
				'title' => __('Styles and Colors','booking-calendar'),
				'pro' => 'pro',
				'sections' => array(
					'styles' => array(
						/*Calendar styles*/
						'calendar_max_width' => array(
							'id'   => 'calendar_max_width',
							'title' => __('Container maximum width','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '680'
						),
						'calendar_header_font_weight' => array(
							'id'   => 'calendar_header_font_weight',
							'title' => __('Calendar header font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'calendar_header_font_style' => array(
							'id'   => 'calendar_header_font_style',
							'title' => __('Calendar header font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'calendar_header_padding' => array(
							'id'   => 'calendar_header_padding',
							'title' => __('Calendar header padding','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '10'
						),
						'next_prev_month_size' => array(
							'id'   => 'next_prev_month_size',
							'title' => __('Next prev month font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '15'
						),
						'current_month_size' => array(
							'id'   => 'current_month_size',
							'title' => __('Current month font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '19'
						),
						'current_year_size' => array(
							'id'   => 'current_year_size',
							'title' => __('Current year font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '19'
						),
						'week_days_font_weight' => array(
							'id'   => 'week_days_font_weight',
							'title' => __('Week days font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'week_days_font_style' => array(
							'id'   => 'week_days_font_style',
							'title' => __('Week days font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'week_days_size' => array(
							'id'   => 'week_days_size',
							'title' => __('Week days font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '13'
						),
						'day_number_font_weight' => array(
							'id'   => 'day_number_font_weight',
							'title' => __('Day number font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'day_number_font_style' => array(
							'id'   => 'day_number_font_style',
							'title' => __('Day number font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'day_number_size' => array(
							'id'   => 'day_number_size',
							'title' => __('Day number font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '13'
						),
						'day_availability_font_weight' => array(
							'id'   => 'day_availability_font_weight',
							'title' => __('Day availability font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'day_availability_font_style' => array(
							'id'   => 'day_availability_font_style',
							'title' => __('Day availability font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'day_availability_size' => array(
							'id'   => 'day_availability_size',
							'title' => __('Day availability font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '13'
						),
						'day_price_font_weight' => array(
							'id'   => 'day_price_font_weight',
							'title' => __('Day price font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'day_price_font_style' => array(
							'id'   => 'day_price_font_style',
							'title' =>__( 'Day price font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'day_price_size' => array(
							'id'   => 'day_price_size',
							'title' => __('Day price font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '12'
						),
						'days_min_height' => array(
							'id'   => 'days_min_height',
							'title' => __('Days height','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '65'
						),
						'hours_width' => array(
							'id'   => 'hours_width',
							'title' => __('Hours width','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '95'
						),
						'hours_height' => array(
							'id'   => 'hours_height',
							'title' => __('Hours height','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '125'
						),
						'info_font_weight' => array(
							'id'   => 'info_font_weight',
							'title' => __('Info font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'info_font_style' => array(
							'id'   => 'info_font_style',
							'title' => __('Info font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'info_size' => array(
							'id'   => 'info_size',
							'title' => __('Info font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '13'
						),
						'info_border_radius' => array(
							'id'   => 'info_border_radius',
							'title' => __('Info border radius','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '0'
						),
						/*Form styles*/
						'form_title_weight' => array(
							'id'   => 'form_title_weight',
							'title' =>__('Form/extra title font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'form_title_style' => array(
							'id'   => 'form_title_style',
							'title' => __('Form/extra title font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'italic'
						),
						'form_title_size' => array(
							'id'   => 'form_title_size',
							'title' => __('Form/extra title font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '21'
						),
						'form_labels_weight' => array(
							'id'   => 'form_labels_weight',
							'title' => __('Form/extra labels font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'form_labels_style' => array(
							'id'   => 'form_labels_style',
							'title' => __('Form/extra labels font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'italic'
						),
						'form_labels_size' => array(
							'id'   => 'form_labels_size',
							'title' => __('Form/extra labels font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '15'
						),
						'form_fields_weight' => array(
							'id'   => 'form_fields_weight',
							'title' => __('Form/extra fields font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'form_fields_style' => array(
							'id'   => 'form_fields_style',
							'title' => __('Form/extra fields font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'form_fields_size' => array(
							'id'   => 'form_fields_size',
							'title' => __('Form/extra fields font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '15'
						),
						'form_submit_weight' => array(
							'id'   => 'form_submit_weight',
							'title' => __('Form submit font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'form_style_style' => array(
							'id'   => 'form_style_style',
							'title' => __('Form submit font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'reserv_info_weight' => array(
							'id'   => 'reserv_info_weight',
							'title' => __('Reservation info font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'reserv_info_style' => array(
							'id'   => 'reserv_info_style',
							'title' => __('Reservation info font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'reserv_info_size' => array(
							'id'   => 'reserv_info_size',
							'title' => __('Reservation info font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '14'
						),
						'widget_day_info_weight' => array(
							'id'   => 'widget_day_info_weight',
							'title' => __('Widget day info font weight','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_weight(),
							'default' => 'normal'
						),
						'widget_day_info_style' => array(
							'id'   => 'widget_day_info_style',
							'title' => __('Widget day info font style','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $this->font_style(),
							'default' => 'normal'
						),
						'widget_day_info_size' => array(
							'id'   => 'widget_day_info_size',
							'title' => __('Widget day info font size','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => '14'
						)
					),
					"colors" => array(	
						/*Calendar colors*/
						'load_spinner_color' => array(
							'id'   => 'load_spinner_color',
							'title' => __('Load spinner color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#464646'
						),
						'calendar_header_bg' => array(
							'id'   => 'calendar_header_bg',
							'title' => __('Calendar header background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'next_prev_month' => array(
							'id'   => 'next_prev_month',
							'title' => __('Next preview month color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#636363'
						),
						'current_month' => array(
							'id'   => 'current_month',
							'title' => __('Current month color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#636363'
						),
						'current_year' => array(
							'id'   => 'current_year',
							'title' => __('Current year color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#636363'
						),
						'week_days_bg' => array(
							'id'   => 'week_days_bg',
							'title' => __('Week days background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#ECECEC'
						),
						'week_days_color' => array(
							'id'   => 'week_days_color',
							'title' => __('Week days color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#656565'
						),
						'calendar_bg' => array(
							'id'   => 'calendar_bg',
							'title' => __('Calendar background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'calendar_border' => array(
							'id'   => 'calendar_border',
							'title' => __('Calendar border color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#ddd'
						),
						'day_bg' => array(
							'id'   => 'day_bg',
							'title' => __('Day background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'day_number_bg' => array(
							'id'   => 'day_number_bg',
							'title' => __('Day number background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#ECECEC'
						),
						'day_color' => array(
							'id'   => 'day_color',
							'title' => __('Day number color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#464646'
						),
						'day_availability_color' => array(
							'id'   => 'day_availability_color',
							'title' => __('Day availability color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#848484'
						),
						'day_price_color' => array(
							'id'   => 'day_price_color',
							'title' =>__( 'Day price color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#848484'
						),
						'available_day_bg' => array(
							'id'   => 'available_day_bg',
							'title' =>__( 'Available day background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'available_day_number_bg' => array(
							'id'   => 'available_day_number_bg',
							'title' => __('Available day number background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#85B70B'
						),
						'available_day_color' => array(
							'id'   => 'available_day_color',
							'title' => __('Available day number color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'selected_day_bg' => array(
							'id'   => 'selected_day_bg',
							'title' => __('Selected day background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'selected_day_number_bg' => array(
							'id'   => 'selected_day_number_bg',
							'title' => __('Selected day number background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#373740'
						),
						'selected_day_color' => array(
							'id'   => 'selected_day_color',
							'title' => __('Selected day number color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'selected_day_availability_color' => array(
							'id'   => 'selected_day_availability_color',
							'title' => __('Selected day availability color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#848484'
						),
						'selected_day_price_color' => array(
							'id'   => 'selected_day_price_color',
							'title' => __('Selected day price color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#848484'
						),
						'unavailable_day_bg' => array(
							'id'   => 'unavailable_day_bg',
							'title' => __('Unavailable day background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'unavailable_day_number_bg' => array(
							'id'   => 'unavailable_day_number_bg',
							'title' => __('Unavailable day number background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#464646'
						),
						'unavailable_day_color' => array(
							'id'   => 'unavailable_day_color',
							'title' => __('Unavailable day number color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#ECECEC'
						),
						'unavailable_day_availability_color' => array(
							'id'   => 'unavailable_day_availability_color',
							'title' => __('Unavailable day availability color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#848484'
						),
						'booked_day_bg' => array(
							'id'   => 'booked_day_bg',
							'title' => __('Booked day background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'booked_day_number_bg' => array(
							'id'   => 'booked_day_number_bg',
							'title' => __('Booked day number background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FD7C93'
						),
						'booked_day_color' => array(
							'id'   => 'booked_day_color',
							'title' => __('Booked day number color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'booked_day_availability_color' => array(
							'id'   => 'booked_day_availability_color',
							'title' => __('Booked day availability color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#848484'
						),
						'info_icon_color' => array(
							'id'   => 'info_icon_color',
							'title' => __('Info icon color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'info_bg' => array(
							'id'   => 'info_bg',
							'title' => __('Info background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'info_color' => array(
							'id'   => 'info_color',
							'title' => __('Info color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#4E4E4E'
						),
						/*Form colors*/
						'form_bg' => array(
							'id'   => 'form_bg',
							'title' => __('Form background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FDFDFD'
						),
						'form_border' => array(
							'id'   => 'form_border',
							'title' => __('Form border color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#ddd'
						),
						'form_title_color' => array(
							'id'   => 'form_title_color',
							'title' => __('Form/extra title color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#636363'
						),
						'form_title_bg' => array(
							'id'   => 'form_title_bg',
							'title' => __('Form/extra title background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FDFDFD'
						),
						'form_labels_color' => array(
							'id'   => 'form_labels_color',
							'title' => __('Form/extra labels color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#636363'
						),
						'form_fields_color' => array(
							'id'   => 'form_fields_color',
							'title' => __('Form/extra fields color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#636363'
						),
						'reserv_info_color' => array(
							'id'   => 'reserv_info_color',
							'title' => __('Reservation info color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#545454'
						),
						'total_bg' => array(
							'id'   => 'total_bg',
							'title' => __('Total price background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#545454'
						),
						'total_color' => array(
							'id'   => 'total_color',
							'title' => __('Total price color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#F7F7F7'
						),
						'required_star_color' => array(
							'id'   => 'required_star_color',
							'title' => __('Required star color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FD7C93'
						),
						'submit_button_bg' => array(
							'id'   => 'submit_button_bg',
							'title' => __('Submit button background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FD7C93'
						),
						'submit_button_color' => array(
							'id'   => 'submit_button_color',
							'title' => __('Submit button color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'error_info_bg' => array(
							'id'   => 'error_info_bg',
							'title' => __('Error info background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'error_info_color' => array(
							'id'   => 'error_info_color',
							'title' => __('Error info color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#C11212'
						),
						'error_info_border' => array(
							'id'   => 'error_info_border',
							'title' => __('Error info border color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#C11212'
						),
						'error_info_close_bg' => array(
							'id'   => 'error_info_close_bg',
							'title' => __('Error info close background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#C11212'
						),
						'error_info_close_color' => array(
							'id'   => 'error_info_close_color',
							'title' => __('Error info close color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'successfully_info_bg' => array(
							'id'   => 'successfully_info_bg',
							'title' => __('Successfully info background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'successfully_info_color' => array(
							'id'   => 'successfully_info_color',
							'title' => __('Successfully info color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#7FAD16'
						),
						'successfully_info_border' => array(
							'id'   => 'successfully_info_border',
							'title' => __('Successfully info border color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#7FAD16'
						),
						'successfully_info_close_bg' => array(
							'id'   => 'successfully_info_close_bg',
							'title' => __('Successfully info close background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#7FAD16'
						),
						'successfully_info_close_color' => array(
							'id'   => 'successfully_info_close_color',
							'title' => __('Successfully info close color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'widget_day_info_bg' => array(
							'id'   => 'widget_day_info_bg',
							'title' => __('Widget day info background','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'widget_day_info_color' => array(
							'id'   => 'widget_day_info_color',
							'title' => __('Widget day info color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#6B6B6B'
						),
						'widget_day_info_border_color' => array(
							'id'   => 'widget_day_info_border_color',
							'title' => __('Widget day info border color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#C7C7C7'
						)
					)				
			    )			
			),
			"notifications" => array(
				'title' => __('Notifications','booking-calendar'),
				'sections' => array(
					'general' => array(
					    'use_phpmailer' => array(
							'id'   => 'use_phpmailer',
							'title' => __('Use PHPMailer','booking-calendar'),
							'description' => 'Use PHPMailer',
							'type' => 'checkbox',
							'default' => 'on'
						),
						'mail_bg' => array(
						    'id'   => 'mail_bg',
							'title' => __('Mail background color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#f3f3f3'
						),
						'mail_content_bg' => array(
						    'id'   => 'mail_content_bg',
							'title' => __('Mail content background color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#FFFFFF'
						),
						'mail_color' => array(
						    'id'   => 'mail_color',
							'title' => __('Mail font color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#5A5A5A'
						),
						'mail_header_img' => array(
						    'id'   => 'mail_header_img',
							'title' => __('Mail header image','booking-calendar'),
							'description' => '',
							'type' => 'upload',
							'default' => ''
						),
						'mail_footer_text' => array(
						    'id'   => 'mail_footer_text',
							'title' => __('Mail footer text','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Copyright© 2016'
						),
						'mail_footer_text_color' => array(
						    'id'   => 'mail_footer_text_color',
							'title' => __('Mail footer text font color','booking-calendar'),
							'description' => '',
							'type' => 'color',
							'default' => '#a7a7a7'
						)
					),
					'email_to_administrator' => array(
						'admin_mail_info' => array(
							'id'   => 'admin_mail_info',
							'title' => __('You can use these shortcodes in content of admin templates','booking-calendar'),
							'description' => '<span>[calendartitle]</span> - inserting title of calendar,<br><span>[totalprice]</span> - inserting total price,<br><span>[details]</span> - inserting details about the reservation,<br><span>[siteurl]</span> - inserting your site URL ,<br><span>[moderatelink]</span> - inserting moderate link of new reservation,<br><span>[form]</span> - inserting form information,<br><span>[extras]</span> - inserting extras information, ',
							'type' => 'info',
							'default' => ''
						),
						'admin_mail_info2' => array(
							'id'   => 'admin_mail_info2',
							'title' => __('You can use this shortcodes in Email From: field','booking-calendar'),
							'description' => '<span>[useremail]</span> - inserting user email, ',
							'type' => 'info',
							'default' => ''
						),
						'notify_admin_on_book' => array(
							'id'   => 'notify_admin_on_book',
							'title' => __('Notify on book request','booking-calendar'),
							'description' => '',
							'enable' => array('notify_admin_on_book_to','notify_admin_on_book_from','notify_admin_on_book_subject','notify_admin_on_book_content'),
							'type' => 'checkbox_enable',
							'default' => 'on'
						),
						'notify_admin_on_book_to' => array(
							'id'   => 'notify_admin_on_book_to',
							'title' => __('To:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'extra_div' => true,
							'default' => get_option("admin_email")
						),
						'notify_admin_on_book_from' => array(
							'id'   => 'notify_admin_on_book_from',
							'title' => __('Email from:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => '[useremail]'
						),
						'notify_admin_on_book_fromname' => array(
							'id'   => 'notify_admin_on_book_fromname',
							'title' => __('From name:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => ''
						),
						'notify_admin_on_book_subject' => array(
							'id'   => 'notify_admin_on_book_subject',
							'title' => __('Subject:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => 'You received a booking request.'
						),
						'notify_admin_on_book_content' => array(
							'id'   => 'notify_admin_on_book_content',
							'title' => __('Content:','booking-calendar'),
							'description' => '',
							'type' => 'textarea',
							'wp_editor' => true,
							'required' => "on",
							'default' => 'You received a payment. For more details, visit: [moderatelink]'
						),
						'notify_admin_on_book_error' => array(
							'id'   => 'notify_admin_on_book_error',
							'title' => __("Enable notification when email doesn't send",'booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'width' => 340,
							'extra_div_end' => true,
							'default' => ''
						),
						'notify_admin_on_approved' => array(
							'id'   => 'notify_admin_on_approved',
							'title' => __('Notify on approved book request','booking-calendar'),
							'description' => '',
							'enable' => array('notify_admin_on_approved_to','notify_admin_on_approved_from','notify_admin_on_approved_subject','notify_admin_on_approved_content'),
							'type' => 'checkbox_enable',
							'default' => 'on'
						),
						'notify_admin_on_approved_to' => array(
							'id'   => 'notify_admin_on_approved_to',
							'title' => __('To:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'extra_div' => true,
							'default' => get_option("admin_email")
						),
						'notify_admin_on_approved_from' => array(
							'id'   => 'notify_admin_on_approved_from',
							'title' => __('Email from:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => '[useremail]'
						),
						'notify_admin_on_approved_fromname' => array(
							'id'   => 'notify_admin_on_approved_fromname',
							'title' => __('From name:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => ''
						),
						'notify_admin_on_approved_subject' => array(
							'id'   => 'notify_admin_on_approved_subject',
							'title' => __('Subject:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => 'Booking request has been approved.'
						),
						'notify_admin_on_approved_content' => array(
							'id'   => 'notify_admin_on_approved_content',
							'title' => __('Content:','booking-calendar'),
							'description' => '',
							'type' => 'textarea',
							'wp_editor' => true,
							'required' => "on",
							'default' => 'Booking request has been approved. For more details, visit: [moderatelink]'
						),
						'notify_admin_on_approved_error' => array(
							'id'   => 'notify_admin_on_approved_error',
							'title' => __("Enable notification when email doesn't send",'booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'width' => 340,
							'extra_div_end' => true,
							'default' => ''
						),
						/*Paypal*/
						'notify_admin_paypal' => array(
							'id'   => 'notify_admin_paypal',
							'title' => __( 'PayPal notification', 'booking-calendar' ),
							'description' => '',
							'enable' => array('notify_admin_paypal_to','notify_admin_paypal_from','notify_admin_paypal_fromname','notify_admin_paypal_subject','notify_admin_paypal_content'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'notify_admin_paypal_to' => array(
							'id'   => 'notify_admin_paypal_to',
							'title' => __( 'To:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'extra_div' => true,
							'default' => get_option("admin_email")
						),
						'notify_admin_paypal_from' => array(
							'id'   => 'notify_admin_paypal_from',
							'title' => __( 'Email from:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => '[useremail]'
						),
						'notify_admin_paypal_fromname' => array(
							'id'   => 'notify_admin_paypal_fromname',
							'title' => __( 'From name:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => ''
						),
						'notify_admin_paypal_subject' => array(
							'id'   => 'notify_admin_paypal_subject',
							'title' => __( 'Subject:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => 'You received a booking request.'
						),
						'notify_admin_paypal_content' => array(
							'id'   => 'notify_admin_paypal_content',
							'title' => __( 'Content:', 'booking-calendar' ),
							'description' => '',
							'type' => 'textarea',
							'wp_editor' => true,
							'required' => "on",
							'extra_div_end' => true,
							'default' => 'You received a payment. For more details, visit: [moderatelink]'
						)
					),
					'email_to_user' => array(
						'user_mail_info' => array(
							'id'   => 'user_mail_info',
							'title' => __('You can use these shortcodes in content of user templates','booking-calendar'),
							'description' => '<span>[calendartitle]</span> - inserting title of calendar,<br><span>[totalprice]</span> - inserting total price,<br><span>[details]</span> - inserting details about the reservation,<br><span>[siteurl]</span> - inserting your site URL ,<br><span>[form]</span> - inserting form information,<br><span>[extras]</span> - inserting extras information,<br><span>[bookinglink]</span> - inserting the private link to the page of the booking (Extended),<br><span>[paid]</span>, <span>[rest]</span> - inserting what is paid and what is still to pay (Extended)',
							'type' => 'info',
							'default' => ''
						),
						'notify_user_on_book' => array(
							'id'   => 'notify_user_on_book',
							'title' =>__('Notify on book request','booking-calendar'),
							'description' => '',
							'enable' => array('notify_user_on_book_from','notify_user_on_book_subject','notify_user_on_book_content'),
							'type' => 'checkbox_enable',
							'default' => 'on'
						),
						'notify_user_on_book_from' => array(
							'id'   => 'notify_user_on_book_from',
							'title' => __('Email from:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'extra_div' => true,
							'default' => get_option("admin_email")
						),
						'notify_user_on_book_fromname' => array(
							'id'   => 'notify_user_on_book_fromname',
							'title' => __('From name:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => ""
						),
						'notify_user_on_book_subject' => array(
							'id'   => 'notify_user_on_book_subject',
							'title' => __('Subject:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => 'Your booking request has been sent.'
						),
						'notify_user_on_book_content' => array(
							'id'   => 'notify_user_on_book_content',
							'title' => __('Content:','booking-calendar'),
							'description' => '',
							'type' => 'textarea',
							'wp_editor' => true,
							'required' => "on",
							'default' => 'Your booking request has been sent.'
						),
						'notify_user_on_book_error' => array(
							'id'   => 'notify_user_on_book_error',
							'title' => __("Enable notification when email doesn't send",'booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'width' => 340,
							'extra_div_end' => true,
							'default' => ''
						),
						'notify_user_on_approved' => array(
							'id'   => 'notify_user_on_approved',
							'title' =>__( 'Notify when reservation is approved','booking-calendar'),
							'description' => '',
							'enable' => array('notify_user_on_approved_from','notify_user_on_approved_subject','notify_user_on_approved_content'),
							'type' => 'checkbox_enable',
							'default' => 'on'
						),
						'notify_user_on_approved_from' => array(
							'id'   => 'notify_user_on_approved_from',
							'title' => __('Email from:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'extra_div' => true,
							'default' => get_option("admin_email")
						),
						'notify_user_on_approved_fromname' => array(
							'id'   => 'notify_user_on_approved_fromname',
							'title' => __('From name:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => ""
						),
						'notify_user_on_approved_subject' => array(
							'id'   => 'notify_user_on_approved_subject',
							'title' => __('Subject:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => 'Your booking request has been approved'
						),
						'notify_user_on_approved_content' => array(
							'id'   => 'notify_user_on_approved_content',
							'title' => __('Content:','booking-calendar'),
							'description' => '',
							'type' => 'textarea',
							'wp_editor' => true,
							'required' => "on",
							'default' => 'Your booking request has been approved'
						),
						'notify_user_on_approved_error' => array(
							'id'   => 'notify_user_on_approved_error',
							'title' => __("Enable notification when email doesn't send",'booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'width' => 340,
							'extra_div_end' => true,
							'default' => ''
						),
						'notify_user_canceled' => array(
							'id'   => 'notify_user_canceled',
							'title' => __('Notify when reservation is canceled','booking-calendar'),
							'description' => '',
							'enable' => array('notify_user_canceled_from','notify_user_canceled_subject','notify_user_canceled_content'),
							'type' => 'checkbox_enable',
							'default' => 'on'
						),
						'notify_user_canceled_from' => array(
							'id'   => 'notify_user_canceled_from',
							'title' => __('Email from:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'extra_div' => true,
							'default' => get_option("admin_email")
						),
						'notify_user_canceled_fromname' => array(
							'id'   => 'notify_user_canceled_fromname',
							'title' => __('From name:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => ""
						),
						'notify_user_canceled_subject' => array(
							'id'   => 'notify_user_canceled_subject',
							'title' => __('Subject:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => 'Your booking request has been canceled'
						),
						'notify_user_canceled_content' => array(
							'id'   => 'notify_user_canceled_content',
							'title' => __('Content:','booking-calendar'),
							'description' => '',
							'type' => 'textarea',
							'wp_editor' => true,
							'required' => "on",
							'default' => 'Your booking request has been canceled'
						),
						'notify_user_canceled_error' => array(
							'id'   => 'notify_user_canceled_error',
							'title' => __("Enable notification when email doesn't send",'booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'width' => 340,
							'extra_div_end' => true,
							'default' => ''
						),
						'notify_user_deleted' => array(
							'id'   => 'notify_user_deleted',
							'title' => __('Notify when reservation is deleted (rejected)','booking-calendar'),
							'description' => '',
							'enable' => array('notify_user_deleted_from','notify_user_deleted_subject','notify_user_deleted_content'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'notify_user_deleted_from' => array(
							'id'   => 'notify_user_deleted_from',
							'title' => __('Email from:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'extra_div' => true,
							'default' => get_option("admin_email")
						),
						'notify_user_deleted_fromname' => array(
							'id'   => 'notify_user_deleted_fromname',
							'title' => __('From name:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => ""
						),
						'notify_user_deleted_subject' => array(
							'id'   => 'notify_user_deleted_subject',
							'title' => __('Subject:','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'default' => 'Your booking request has been rejected'
						),
						'notify_user_deleted_content' => array(
							'id'   => 'notify_user_deleted_content',
							'title' => __('Content:','booking-calendar'),
							'description' => '',
							'type' => 'textarea',
							'required' => "on",
							'wp_editor' => true,
							'default' => ''
						),
						'notify_user_deleted_error' => array(
							'id'   => 'notify_user_deleted_error',
							'title' => __("Enable notification when email doesn't send",'booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'width' => 340,
							'extra_div_end' => true,
							'default' => ''
						),
						/*paypal user*/
						'notify_user_paypal' => array(
							'id'   => 'notify_user_paypal',
							'title' => __( 'PayPal notification', 'booking-calendar' ),
							'description' => '',
							'enable' => array('notify_user_paypal_from','notify_user_paypal_fromname','notify_user_paypal_subject','notify_user_paypal_content'),
							'pro' => 'extended',
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'notify_user_paypal_from' => array(
							'id'   => 'notify_user_paypal_from',
							'title' => __( 'Email from:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'extra_div' => true,
							'pro' => 'extended',
							'default' => get_option("admin_email")
						),
						'notify_user_paypal_fromname' => array(
							'id'   => 'notify_user_paypal_fromname',
							'title' => __( 'From name:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'pro' => 'extended',
							'width' => 340,
							'default' => ""
						),
						'notify_user_paypal_subject' => array(
							'id'   => 'notify_user_paypal_subject',
							'title' => __( 'Subject:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'pro' => 'extended',
							'width' => 340,
							'default' => 'Thank you for your purchase'
						),
						'notify_user_paypal_content' => array(
							'id'   => 'notify_user_paypal_content',
							'title' => __( 'Content:', 'booking-calendar' ),
							'description' => '',
							'type' => 'textarea',
							'wp_editor' => true,
							'required' => "on",
							'pro' => 'extended',
							'extra_div_end' => true,
							'default' => 'Your order has been received. Thank you for your purchase! You will receive an order confirmation by email.'
						),
						'notify_user_paypal_failed' => array(
							'id'   => 'notify_user_paypal_failed',
							'title' => __( 'PayPal notification - Payment failed', 'booking-calendar' ),
							'description' => '',
							'enable' => array('notify_user_paypal_failed_from','notify_user_paypal_failed_fromname','notify_user_paypal_failed_subject','notify_user_paypal_failed_content'),
							'type' => 'checkbox_enable',
							'pro' => 'extended',
							'default' => ''
						),
						'notify_user_paypal_failed_from' => array(
							'id'   => 'notify_user_paypal_failed_from',
							'title' => __( 'Email from:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'pro' => 'extended',
							'extra_div' => true,
							'default' => get_option("admin_email")
						),
						'notify_user_paypal_failed_fromname' => array(
							'id'   => 'notify_user_paypal_failed_fromname',
							'title' => __( 'From name:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'pro' => 'extended',
							'default' => ""
						),
						'notify_user_paypal_failed_subject' => array(
							'id'   => 'notify_user_paypal_failed_subject',
							'title' => __( 'Subject:', 'booking-calendar' ),
							'description' => '',
							'type' => 'text',
							'width' => 340,
							'pro' => 'extended',
							'default' => 'Payment failed'
						),
						'notify_user_paypal_failed_content' => array(
							'id'   => 'notify_user_paypal_failed_content',
							'title' => __( 'Content:', 'booking-calendar' ),
							'description' => '',
							'type' => 'textarea',
							'wp_editor' => true,
							'required' => "on",
							'pro' => 'extended',
							'extra_div_end' => true,
							'default' => 'Your payment failed.'
						)
					)
				)
			),
			"default_texts" => array(
				'title' => __('Default Texts','booking-calendar'),
				'sections' => array(
					'default_texts' => array(
						'use_mo' => array(
							'id'   => 'use_mo',
							'title' => __('Use mo','booking-calendar'),
							'description' => 'Use .mo file',
							'enable' => array('for_available','for_booked','for_unavailable','for_check_in','for_check_out','for_night_count','for_date','for_no_hour','for_start_hour','for_end_hour','for_hour','for_item_count','for_termscond','for_reservation','for_select_days','for_price','for_total','for_submit_button','for_request_successfully_sent','for_request_successfully_received','for_error_single','for_error_multi','for_night','for_min','for_max','for_min_hour','for_max_hour','for_capcha','for_pay_in_cash','for_paypal','for_stripe','for_bank_transfer','for_shipping_info','for_notify_admin_on_book','for_notify_admin_on_approved','for_notify_user_on_book','for_notify_user_on_approved','for_notify_user_canceled','for_notify_user_deleted'),
							'type' => 'checkbox_enable',
							'enable_type' => 0,
							'default' => ''
						),
						'for_available' => array(
							'id'   => 'for_available',
							'title' => __('Text for available','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'available'
						),
						'for_booked' => array(
							'id'   => 'for_booked',
							'title' => __('Text for booked','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Booked'
						),
						'for_unavailable' => array(
							'id'   => 'for_unavailable',
							'title' => __('Text for unavailable','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Unavailable'
						),
						'for_check_in' => array(
							'id'   => 'for_check_in',
							'title' => __('Text for check in','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Check in'
						),
						'for_check_out' => array(
							'id'   => 'for_check_out',
							'title' => __('Text for check out','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Check out'
						),
						'for_night_count' => array(
							'id'   => 'for_night_count',
							'title' => __('Text for number of nights','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Number of nights'
						),
						'for_date' => array(
							'id'   => 'for_date',
							'title' => __('Text for date','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Date'
						),
						'for_no_hour' => array(
							'id'   => 'for_no_hour',
							'title' => __('Text for no hour available.','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'No hour available.'
						),
						'for_start_hour' => array(
							'id'   => 'for_start_hour',
							'title' => __('Text for start hour','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Start hour'
						),
						'for_end_hour' => array(
							'id'   => 'for_end_hour',
							'title' => __('Text for end hour','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'End hour'
						),
						'for_hour' => array(
							'id'   => 'for_hour',
							'title' => __('Text for hour','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Hour'
						),
						'for_item_count' => array(
							'id'   => 'for_item_count',
							'title' => __('Text for item count','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Item count'
						),
						'for_termscond' => array(
							'id'   => 'for_termscond',
							'title' => __('Text for terms & conditions','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'I agree to the Terms & Conditions.'
						),
						'for_reservation' => array(
							'id'   => 'for_reservation',
							'title' => __('Text for reservation','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Reservation'
						),
						'for_select_days' => array(
							'id'   => 'for_select_days',
							'title' => __('Text for select days','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Please select the days from calendar.'
						),
						'for_price' => array(
							'id'   => 'for_price',
							'title' => __('Text for price','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Price'
						),
						'for_total' => array(
							'id'   => 'for_total',
							'title' => __('Text for total','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Total'
						),
						'for_submit_button' => array(
							'id'   => 'for_submit_button',
							'title' => __('Text for submit button','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Book Now'
						),
						'for_request_successfully_sent' => array(
							'id'   => 'for_request_successfully_sent',
							'title' => __('Text for request successfully sent','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Your request has been successfully sent. Please wait for approval.'
						),
						'for_request_successfully_received' => array(
							'id'   => 'for_request_successfully_received',
							'title' => __('Text for request successfully received','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Your request has been successfully received. We are waiting for you!'
						),
						'for_error_single' => array(
							'id'   => 'for_error_single',
							'title' => __('Text for no services available(single days)','booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => 'There are no services available for this day.'
						),
						'for_error_multi' => array(
							'id'   => 'for_error_multi',
							'title' => __('Text for no services available(multiple days)','booking-calendar'),
							'description' =>"",
							'type' => 'text',
							'default' => 'There are no services available for the period you selected.'
						),
						'for_night' => array(
							'id'   => 'for_night',
							'title' => __('Text for one night error','booking-calendar'),
							'description' =>"",
							'type' => 'text',
							'default' => 'You must select at least two days'
						),
						'for_min' => array(
							'id'   => 'for_min',
							'title' => __('Minumum booking day error message','booking-calendar'),
							'description' =>__("You must select at least [min] days",'booking-calendar'),
							'type' => 'text',
							'default' => 'You must select at least [min] days'
						),
						'for_max' => array(
							'id'   => 'for_max',
							'title' => __('Maximum booking days error message','booking-calendar'),
							'description' =>__("You must select  less than [max] days",'booking-calendar'),
							'type' => 'text',
							'default' => 'You can select up to [max] days'
						),
						'for_min_hour' => array(
							'id'   => 'for_min_hour',
							'title' => __('Minumum booking hour error message','booking-calendar'),
							'description' =>__("You must select at least [min] hour",'booking-calendar'),
							'type' => 'text',
							'default' => 'You must select at least [min] hours'
						),
						'for_max_hour' => array(
							'id'   => 'for_max_hour',
							'title' => __('Maximum booking hours error message','booking-calendar'),
							'description' =>__("You must select  less than [max] hours",'booking-calendar'),
							'type' => 'text',
							'default' => 'You can select up to [max] hours'
						),
						'for_capcha' => array(
							'id'   => 'for_capcha',
							'title' => __("Text if recaptcha wasn't verified",'booking-calendar'),
							'description' => __("Wasn't verified by recaptcha, try again",'booking-calendar'),
							'type' => 'text',
							'default' => 'Was not verified by recaptcha'
						),
						'for_pay_in_cash' => array(
							'id'   => 'for_pay_in_cash',
							'title' => __("Text for pay in cash",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => "Pay in cash"
						),
						'for_paypal' => array(
							'id'   => 'for_paypal',
							'title' => __("Text for pay with PayPal",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => "Pay with PayPal"
						),
						'for_stripe' => array(
							'id'   => 'for_stripe',
							'title' => __("Text for pay by card (Stripe)",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'pro' => 'extended',
							'default' => "Pay by card"
						),
						'for_bank_transfer' => array(
							'id'   => 'for_bank_transfer',
							'title' => __("Text for bank transfer",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'pro' => 'extended',
							'default' => "Bank transfer"
						),
						'for_shipping_info' => array(
							'id'   => 'for_shipping_info',
							'title' => __("Text for same as billing info",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => "Same as billing info"
						),
						'for_notify_admin_on_book' => array(
							'id'   => 'for_notify_admin_on_book',
							'title' => __("To administrator after book request",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => "The booking email to the administrator could not be sent"
						),
						'for_notify_admin_on_approved' => array(
							'id'   => 'for_notify_admin_on_approved',
							'title' => __("To administrator after book request approved",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => "The approval email to the administrator could not be sent"
						),
						'for_notify_user_on_book' => array(
							'id'   => 'for_notify_user_on_book',
							'title' => __("To user after book request",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => "The booking email to the user could not be sent"
						),
						'for_notify_user_on_approved' => array(
							'id'   => 'for_notify_user_on_approved',
							'title' => __("To user after book request approved",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => "The approval email to the user could not be sent"
						),
						'for_notify_user_canceled' => array(
							'id'   => 'for_notify_user_canceled',
							'title' => __("To user after book request canceled",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => "The cancellation email to the user could not be sent"
						),
						'for_notify_user_deleted' => array(
							'id'   => 'for_notify_user_deleted',
							'title' => __("To user after book request deleted",'booking-calendar'),
							'description' => "",
							'type' => 'text',
							'default' => "The rejection email to the user could not be sent"
						)
					)
				)
			),
			"payments" => array(
				'title' => __('Payments','booking-calendar'),
				'pro' => 'extended',
				'sections' => array(
					'payments_general_settings' => array(
						'payment_mode' => array(
							'id'   => 'payment_mode',
							'title' => __('Payment mode','booking-calendar'),
							'description' => __('Sandbox: test payments of PayPal and Stripe, no real money. Live: real payments.','booking-calendar'),
							'type' => 'select',
							'valid_options' => array("live" => "Live", "sandbox" => "Sandbox"),
							'default' => 'sandbox'
						),
						'show_booking_info' => array(
							'id'   => 'show_booking_info',
							'title' => __('Show booking details in payment form','booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'default' => ''
						),
						'enable_billing_address' => array(
							'id'   => 'enable_billing_address',
							'title' => __('Enable Billing address','booking-calendar'),
							'description' => '',
							'enable' => array('billing_address_form'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'billing_address_form' => array(
							'id'   => 'billing_address_form',
							'title' => __('Select form for billing address','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $form_rows,
							'default' => ''
						),
						'enable_shipping_address' => array(
							'id'   => 'enable_shipping_address',
							'title' => __('Enable Shipping address','booking-calendar'),
							'description' => '',
							'enable' => array('shipping_address_form'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'shipping_address_form' => array(
							'id'   => 'shipping_address_form',
							'title' => __('Select form for shipping address','booking-calendar'),
							'description' => '',
							'type' => 'select',
							'valid_options' => $form_rows,
							'default' => ''
						),
						'redirect_url_successful' => array(
							'id'   => 'redirect_url_successful',
							'title' => __('Redirect after payment','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => ''
						),
						/*'redirect_url_failed' => array(
							'id'   => 'redirect_url_failed',
							'title' => __('Redirect URL after Failed order','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => ''
						),*/
						'tax' => array(
							'id'   => 'tax',
							'title' => __('Tax','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => ''
						),
					),
					'deposit' => array(
						'deposit' => array(
							'id'   => 'deposit',
							'title' => __('Take a deposit','booking-calendar'),
							'description' => __('The visitor pays only a part now, with PayPal Checkout or Stripe, and the rest later on the page of the booking. The old PayPal method always takes the whole price.','booking-calendar'),
							'type' => 'select',
							'valid_options' => array("off" => __('No','booking-calendar'), "percent" => __('Percent of the price','booking-calendar'), "fixed" => __('Fixed amount','booking-calendar')),
							'default' => 'off'
						),
						'deposit_value' => array(
							'id'   => 'deposit_value',
							'title' => __('Deposit, percent or amount','booking-calendar'),
							'description' => __('For example 30','booking-calendar'),
							'type' => 'text',
							'default' => ''
						),
						'deposit_full' => array(
							'id'   => 'deposit_full',
							'title' => __('The visitor can also pay the whole price at once','booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'default' => ''
						),
						'balance_days' => array(
							'id'   => 'balance_days',
							'zero' => true,
							'title' => __('Ask for the rest by e-mail, days before the start','booking-calendar'),
							'description' => __('For example 14: two weeks before the start the visitor gets an e-mail with a payment link. If a booking starts sooner than that, the whole price is paid at once. If it is empty, no e-mail is sent by itself; you can send it from the Reservations page.','booking-calendar'),
							'type' => 'text',
							'default' => ''
						),
						'balance_subject' => array(
							'id'   => 'balance_subject',
							'title' => __('Subject of this e-mail','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => 'Please pay the rest for your booking [ID]'
						),
						'balance_text' => array(
							'id'   => 'balance_text',
							'title' => __('Text of this e-mail','booking-calendar'),
							'description' => __('You can use [ID], [calendartitle], [totalprice], [paid] and [rest]. The payment link is added below the text.','booking-calendar'),
							'type' => 'textarea',
							'default' => 'Thank you for your deposit. Please pay the rest of [rest] for your booking [ID].'
						),
					),
					'pay_in_cash' => array(
						'pay_in_cash' => array(
							'id'   => 'pay_in_cash',
							'title' => __('Enable Pay in Cash','booking-calendar'),
							'description' => '',
							'enable' => array('pay_in_cash_text'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'pay_in_cash_text' => array(
							'id'   => 'pay_in_cash_text',
							'title' => __('Text for the visitor after choosing cash','booking-calendar'),
							'description' => __('For example: when and where to pay. You can use [ID], [totalprice], [deposit], [rest] and [calendartitle]. If it is empty, the visitor goes to the page of "Redirect after payment".','booking-calendar'),
							'type' => 'textarea',
							'default' => ''
						),
					),
					'bank_transfer' => array(
						'bank_transfer' => array(
							'id'   => 'bank_transfer',
							'title' => __('Enable Bank Transfer','booking-calendar'),
							'description' => '',
							'enable' => array('bank_transfer_text'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'bank_transfer_text' => array(
							'id'   => 'bank_transfer_text',
							'title' => __('Bank details for the visitor','booking-calendar'),
							'description' => __('Your bank account and what to write as the reference. You can use [ID], [totalprice], [deposit], [rest] and [calendartitle].','booking-calendar'),
							'type' => 'textarea',
							'default' => ''
						),
					),
					'payment_instructions' => array(
						'offline_mail' => array(
							'id'   => 'offline_mail',
							'title' => __('Also send these texts to the visitor by e-mail','booking-calendar'),
							'description' => __('For cash and bank transfer','booking-calendar'),
							'type' => 'select',
							'valid_options' => array("on" => __('Yes','booking-calendar'), "off" => __('No','booking-calendar')),
							'default' => 'on'
						),
					),
					'paypal' => array(
						'paypal' => array(
							'id'   => 'paypal',
							'title' => __('Enable PayPal','booking-calendar'),
							'description' => '',
							'enable' => array('go_paypal','paypal_new_info','paypal_email','paypal_image'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'go_paypal' => array(
							'id'   => 'go_paypal',
							'title' => __('Redirect to PayPal after submitting the Booking form','booking-calendar'),
							'description' => '',
							'enable' => array('payment_mode','transaction_type'),
							'extra_div'=> true,
							'type' => 'checkbox',
							'default' => ''
						),
						'paypal_new_info' => array(
							'id'   => 'paypal_new_info',
							'title' => __('PayPal Checkout','booking-calendar'),
							'description' => __('Enter the PayPal keys in Global Settings to use PayPal Checkout. Without the keys, the old PayPal method with the e-mail address below is used; PayPal may stop it at any time after 1 January 2027.','booking-calendar'),
							'type' => 'info',
							'default' => ''
						),
						/*'transaction_type' => array(
							'id'   => 'transaction_type',
							'title' => __('Transaction type','booking-calendar'),
							'description' => __('Transaction type','booking-calendar'),
							'type' => 'select',
							'valid_options' => array("sale" => "Sale", "authorization" => "Authorization"),
							'default' => '1'
						),*/
						'paypal_email' => array(
							'id'   => 'paypal_email',
							'title' => __('PayPal email','booking-calendar'),
							'description' => __('Only for the old PayPal method','booking-calendar'),
							'type' => 'text',
							'default' => ''
						),
						'paypal_image' => array(
							'id'   => 'paypal_image',
							'title' => __('PayPal button image','booking-calendar'),
							'description' => '',
							'type' => 'upload',
							'extra_div_end'=> true,
							'default' => WPDEVART_URL.'css/images/paynow.png'
						),
						/*'paypal_username' => array(
							'id'   => 'paypal_username',
							'title' => __('PayPal API user name','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => ''
						),
						'paypal_password' => array(
							'id'   => 'paypal_password',
							'title' => __('PayPal API password','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => ''
						),
						'paypal_signature' => array(
							'id'   => 'paypal_signature',
							'title' => __('PayPal API signature','booking-calendar'),
							'description' => '',
							'type' => 'text',
							'default' => ''
						),*/
						
					),
					'stripe' => array(
						'stripe' => array(
							'id'   => 'stripe',
							'title' => __('Enable Stripe','booking-calendar'),
							'description' => __('Cards, Apple Pay, Google Pay and more. Enter the Stripe key in Global Settings first.','booking-calendar'),
							'enable' => array('go_stripe'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'go_stripe' => array(
							'id'   => 'go_stripe',
							'title' => __('Redirect to Stripe after submitting the Booking form','booking-calendar'),
							'description' => '',
							'type' => 'checkbox',
							'default' => ''
						),
					),
					'other_accounts' => array(
						'own_accounts' => array(
							'id'   => 'own_accounts',
							'title' => __('Use other PayPal and Stripe accounts for this theme','booking-calendar'),
							'description' => __('Turn it on if the calendars with this theme are paid to another account than the one in Global Settings. An empty key means: the key from Global Settings.','booking-calendar'),
							'enable' => array('own_paypal_client_id','own_paypal_secret','own_stripe_secret_key'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'own_paypal_client_id' => array(
							'id'   => 'own_paypal_client_id',
							'title' => __('PayPal Client ID','booking-calendar'),
							'description' => __('For the payment mode selected above','booking-calendar'),
							'type' => 'text',
							'default' => ''
						),
						'own_paypal_secret' => array(
							'id'   => 'own_paypal_secret',
							'title' => __('PayPal Secret','booking-calendar'),
							'description' => __('For the payment mode selected above','booking-calendar'),
							'type' => 'secret',
							'default' => ''
						),
						'own_stripe_secret_key' => array(
							'id'   => 'own_stripe_secret_key',
							'title' => __('Stripe secret key','booking-calendar'),
							'description' => __('For the payment mode selected above','booking-calendar'),
							'type' => 'secret',
							'default' => ''
						),
					),
					'page_of_the_booking' => array(
						'guest_page' => array(
							'id'   => 'guest_page',
							'title' => __('Add a link to the page of the booking to the e-mails for the visitor','booking-calendar'),
							'description' => __('On this private page the visitor sees the booking, pays and, if you allow it below, cancels it. No account is needed. Put the shortcode [wpdevart_my_bookings] on any page of your site: there visitors can ask for a link to all their bookings.','booking-calendar'),
							'type' => 'checkbox',
							'default' => ''
						),
					),
					'cancellation_by_the_visitor' => array(
						'guest_cancel' => array(
							'id'   => 'guest_cancel',
							'title' => __('Visitors can cancel their bookings','booking-calendar'),
							'description' => __('On the page of the booking. The days are free again, and you get an e-mail.','booking-calendar'),
							'enable' => array('cancel_until','cancel_rules','cancel_refund'),
							'type' => 'checkbox_enable',
							'default' => ''
						),
						'cancel_until' => array(
							'id'   => 'cancel_until',
							'zero' => true,
							'title' => __('Until how many days before the start','booking-calendar'),
							'description' => __('0: also on the day of the start','booking-calendar'),
							'type' => 'text',
							'default' => '1'
						),
						'cancel_rules' => array(
							'id'   => 'cancel_rules',
							'title' => __('Money back','booking-calendar'),
							'description' => __('How much of the paid money the visitor gets back. For example 7 and 100, 1 and 50: all of it up to 7 days before the start, a half up to 1 day before. Without a line for the day, nothing is given back.','booking-calendar'),
							'type' => 'pairs',
							'columns' => array('days' => __('Days before','booking-calendar'), 'percent' => __('Percent','booking-calendar')),
							'default' => ''
						),
						'cancel_refund' => array(
							'id'   => 'cancel_refund',
							'title' => __('Give the money back','booking-calendar'),
							'description' => __('By itself: only money paid with PayPal Checkout or Stripe. For cash, bank transfer and the old PayPal method you get an e-mail with the amount.','booking-calendar'),
							'type' => 'select',
							'valid_options' => array("auto" => __('By itself','booking-calendar'), "manual" => __('I do it myself','booking-calendar')),
							'default' => 'auto'
						),
					),
				)
			)	
		);
		if($id != 0){
			$setting_rows = $this->model_obj->get_setting_rows( $id );
			if(is_null( $setting_rows )){
				die('Sorry, you are not allowed to access this page.');
			}
			$value = json_decode( $setting_rows->value, true );
		}
		$design = array('title' => __('Design','booking-calendar'), 'with_design' => array('colors', 'stay_picker'), 'sections' => wpdevart_bc_Designs::fields(isset($value) && is_array($value) ? $value : array()));
		$wpdevart_themes = array_slice($wpdevart_themes, 0, 1, true) + array('design' => $design) + $wpdevart_themes;
		?>
		<div id="wpdevart_themes" class="wpdevart-item-container wpdevart-main-item-container">
			<div class="div-for-clear">
				<span class="admin_logo"></span>
				<h1>
				<?php if($id != 0){ 
						esc_html_e('Edit Theme','booking-calendar');
					} else { 
						esc_html_e('Add Theme','booking-calendar');
					}  ?>
				</h1>
				<?php wpdevart_bc_Library::multi_lng();	?>
			</div>
			<form action="?page=wpdevart-themes" method="post" class="div-for-clear">
				<div id="wpdevart_wpdevart-item_title">
					<span><?php esc_html_e('Theme Name','booking-calendar'); ?></span> <input type="text" name="title" value="<?php if(isset($setting_rows->title)) echo esc_attr($setting_rows->title); ?>">
					<input type="button" value="<?php esc_attr_e('Save','booking-calendar'); ?>" class="action-link wpda-input" name="save" onclick="content_required('save',this)">
					<input type="button" value="<?php esc_attr_e('Apply','booking-calendar'); ?>" class="action-link wpda-input" name="apply" onclick="content_required('apply',this)">
				</div>
				<div id="wpdevart-tabs-container" class="div-for-clear">
					<div id="wpdevart_theme-tabs" class="div-for-clear">
						<?php foreach($wpdevart_themes as $key=>$wpdevart_theme) { ?>
							<div id="wpdevart_theme-tab-<?php echo esc_attr($key); ?>" class="wpdevart_tab <?php echo ($key == "general")? "show" : ""; ?>"><?php echo esc_html($wpdevart_theme["title"]);
							if(isset($wpdevart_theme["pro"]) &&  WPDEVART_PRO != "extended") {
								if (WPDEVART_PRO == "free") {
									echo "<span class='pro_feature'> (" . esc_html(ucfirst($wpdevart_theme["pro"])) . " Feature!)</span>";
								} 
								elseif (WPDEVART_PRO == "pro" && $wpdevart_theme["pro"] == "extended") {
									echo "<span class='pro_feature'> (" . esc_html(ucfirst($wpdevart_theme["pro"])) . " Feature!)</span>";
								}
							}	
							?>
							</div>
						<?php } ?>
					</div>
					<div id="wpdevart-tabs-item-container" class="div-for-clear">
						<?php foreach( $wpdevart_themes as $key=>$wpdevart_setting ) { ?>
							<div id="wpdevart_theme-tab-<?php echo esc_attr($key); ?>_container" class="wpdevart_container wpdevart-item-section <?php echo ($key == "general")? "show" : ""; ?>"> 
							<?php if($key == "styles_and_colors") { ?>
								<p class="wpdevart-design-note wpdevart-with-design"><?php esc_html_e('This theme uses a ready-made design (tab "Design"), so your visitors do not see the colors and fonts below. Only "Container maximum width" is used. To use them all, choose the design "Classic".','booking-calendar'); ?></p>
							<?php } ?>
							<?php foreach( $wpdevart_setting['sections'] as $value_key=>$value_setting ) { ?>
								<div class="wpdevart-item-section-cont<?php echo (isset($wpdevart_setting['with_design']) && in_array($value_key, $wpdevart_setting['with_design'], true))? " wpdevart-with-design" : ""; ?>">
									<h3><?php echo esc_html($value_key == 'paypal' ? 'PayPal' : str_replace("_"," ",$value_key)); ?></h3>
									<div>
										<?php
										foreach( $value_setting as $key => $wpdevart_setting_value ) {
											if(isset($wpdevart_setting['pro'])) {
												$wpdevart_setting_value['pro'] = $wpdevart_setting['pro'];
											}
											if(isset($wpdevart_setting_value["extra_div"]) && $wpdevart_setting_value["extra_div"]){
												echo "<div class='items_open'>";
											}
											
											if( isset($value[$key]) ) {
												$sett_value = $value[$key];
											} else if(isset($value) && ($wpdevart_setting_value["type"] == "checkbox" || $wpdevart_setting_value["type"] == "checkbox_enable")){
												if(isset($wpdevart_setting_value["valid_options"])) {
													$sett_value = array();
												} else {
													$sett_value = "";
												}
											} else {
												$sett_value = $wpdevart_setting_value['default'];
											}

											$function_name = "wpdevart_callback_" . $wpdevart_setting_value['type'];
											wpdevart_bc_Library::$function_name($wpdevart_setting_value, $sett_value);
											if(isset($wpdevart_setting_value["extra_div_end"]) && $wpdevart_setting_value["extra_div_end"]){
												echo "</div>";
											}
										}
									?>
									</div>	
								</div>	
							<?php } ?>	
							</div>	
						<?php  } ?>
						<input type="hidden" id="button_action" name="button_action" value="">
						<input type="hidden" name="task" value="save">
						<input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">
						<?php wp_nonce_field( 'save_item', '_wpdevart_bc_nonce' ); ?>
				    </div>
				</div>
			</form>
		</div>
	<?php	
	}
  
    private function font_weight() {
		$font_weight = array(
		     "normal" => "Normal",
		     "bold"   => "Bold",
		     "light"  => "Light"
		);
		return $font_weight;
	}
  
    private function font_style() {
		$font_style = array(
		     "normal" => "Normal",
		     "italic" => "Italic",
		);
		return $font_style;
	}
	
	private function get_month() {
		$month = array(
		    '0'  => __('Current','booking-calendar'),
		    '01' => __('January','booking-calendar'),
			'02' => __('February','booking-calendar'),
			'03' => __('March','booking-calendar'),
			'04' => __('April','booking-calendar'),
			'05' => __('May','booking-calendar'),
			'06' => __('June','booking-calendar'),
			'07' => __('July','booking-calendar'),
			'08' => __('August','booking-calendar'),
			'09' => __('September','booking-calendar'),
			'10' => __('October','booking-calendar'),
			'11' => __('November','booking-calendar'),
			'12' => __('December','booking-calendar')
		);
		return $month;
	}
	
    private function cal_animation_type() {
		$cal_animation_type = array(
		     "none" => "None",
		     "random" => "Random",
		     "bounce" => "Bounce",
		     "flash" => "Flash",
		     "pulse" => "Pulse",
		     "rubberBand" => "RubberBand",
		     "shake" => "Shake",
		     "swing" => "Swing",
		     "tada" => "Tada",
		     "wobble" => "Wobble",
		     "bounceIn" => "BounceIn",
		     "bounceInDown" => "BounceInDown",
		     "bounceInLeft" => "BounceInLeft",
		     "bounceInRight" => "BounceInRight",
		     "bounceInUp" => "BounceInUp",
		     "fadeIn" => "FadeIn",
		     "fadeInDown" => "FadeInDown",
		     "fadeInDownBig" => "FadeInDownBig",
		     "fadeInLeft" => "FadeInLeft",
		     "fadeInLeftBig" => "FadeInLeftBig",
		     "fadeInRight" => "FadeInRight",
		     "fadeInRightBig" => "FadeInRightBig",
		     "fadeInUp" => "FadeInUp",
		     "fadeInUpBig" => "FadeInUpBig",
		     "flip" => "Flip",
		     "flipInX" => "FlipInX",
		     "flipInY" => "FlipInY",
		     "lightSpeedIn" => "LightSpeedIn",
		     "rotateIn" => "RotateIn",
		     "rotateInDownLeft" => "RotateInDownLeft",
		     "rotateInDownRight" => "RotateInDownRight",
		     "rotateInUpLeft" => "RotateInUpLeft",
		     "rotateInUpRight" => "RotateInUpRight",
		     "rollIn" => "RollIn",
		     "zoomIn" => "ZoomIn",
		     "zoomInDown" => "ZoomInDown",
		     "zoomInLeft" => "ZoomInLeft",
		     "zoomInRight" => "ZoomInRight",
		     "zoomInUp" => "ZoomInUp",
		);
		return $cal_animation_type;
	}

}

?>