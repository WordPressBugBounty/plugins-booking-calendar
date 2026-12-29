<?php
class wpdevart_bc_ViewCalendars {
	public $model_obj;
    	
    public function __construct( $model ) {
		$this->model_obj = $model;
    }	
	
    /*############  Display calendars function ################*/	
	
    public function display_calendars() {
		$rows = $this->model_obj->get_calendars_rows();
		$current_user = get_current_user_id();
		$current_user_info = get_userdata( $current_user ); 
		$current_user_info = $current_user_info->roles; 
		$role = isset($current_user_info[0]) ? $current_user_info[0] : "";
		$items_nav = $this->model_obj->items_nav();
		$asc_desc = ((isset($_POST['asc_desc']) && $_POST['asc_desc'] == 'asc') ? 'asc' : 'desc'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only sort direction of the capability-restricted Calendars admin list; only compared with the literal 'asc', nothing is saved or changed.
		$res_order_by = (isset($_POST['order_by']) ? sanitize_sql_orderby(wp_unslash($_POST['order_by'])) :  'id'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only sort column of the capability-restricted Calendars admin list (the list query whitelists it in the model); nothing is saved or changed.
		$res_order_class = 'sorted ' . $asc_desc; ?>
		<div id="wpdevart_calendars_container" class="wpdevart-list-container">
			<div id="action-buttons" class="div-for-clear">
				<div class="div-for-clear">
					<span class="admin_logo"></span>
					<h1><?php esc_html_e('Calendars','booking-calendar'); ?></h1>
				</div>
				<a href="" onclick="wpdevart_set_value('task','add'); wpdevart_form_submit(event, 'calendars_form')" class="action-link"><?php esc_html_e('Add Calendar','booking-calendar'); ?></a>
				<a href="" onclick="wpdevart_set_value('task','delete_selected'); wpdevart_form_submit(event, 'calendars_form')" class="action-link delete-link"><?php esc_html_e('Delete','booking-calendar'); ?></a>
			</div>	
			<form action="admin.php?page=wpdevart-calendars" method="post" id="calendars_form">
			<?php wpdevart_bc_Library::items_nav($items_nav['limit'],$items_nav['total'],'calendars_form'); ?>
				<table class="wp-list-table widefat fixed pages wpdevart-table"> 
					<thead>
						<tr>
							<th class="check-column"><input type="checkbox" name="check_all" onclick="check_all_checkboxes(this,'check_for_action');"></th>
							<th class="small-column"><?php esc_html_e('ID','booking-calendar'); ?></th>
							<th><?php esc_html_e('Title','booking-calendar'); ?></th>
							<th><?php esc_html_e('Shortcode','booking-calendar'); ?></th>
							<?php if($role == "administrator"){ ?>
								<th><?php esc_html_e('User','booking-calendar'); ?></th>
							<?php } ?>	
							<th class="action-column"><?php esc_html_e('Edit','booking-calendar'); ?></th>
							<th class="action-column"><?php esc_html_e('Delete','booking-calendar'); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php
						foreach ( $rows as $row ) { 
							$user = $row->user_id;
							$user_info = get_userdata( $user );?>
							<tr>
								<td><input type="checkbox" name="check_for_action[]" class="check_for_action" value="<?php echo esc_attr($row->id); ?>"></td>
								<td><?php echo esc_html($row->id); ?></td>
								<td class="column-title"><a href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-calendars', 'task' => 'edit', 'id' => esc_attr($row->id) ), admin_url('admin.php'))); ?>"><?php echo esc_html($row->title); ?></a></td>
								<td class="column-shortcode"><input type="text" class="wpdevart-shortcode-input" value="[wpdevart_booking_calendar id=&quot;<?php echo esc_attr($row->id); ?>&quot;]" onclick="this.focus();this.select();" readonly="readonly" size="32"></td>
								<?php if($role == "administrator"){
                                      ?>
									<td class="column-user"><a href="<?php echo esc_url(get_edit_user_link( $user )) ?>"><?php echo ($user_info)? esc_html($user_info->user_login) : ""; ?></a></td>
								<?php } ?>	
								<td><a href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-calendars', 'task' => 'edit', 'id' => esc_attr($row->id) ), admin_url('admin.php'))); ?>"><?php esc_html_e('Edit','booking-calendar'); ?></a></td>
								<td><a href="" onclick="wpdevart_set_value('task','delete'); wpdevart_set_value('cur_id','<?php echo esc_attr($row->id); ?>'); wpdevart_form_submit(event, 'calendars_form')" ><?php esc_html_e('Delete','booking-calendar'); ?></a></td>
							</tr>
					<?php	}
					?>
					</tbody>
				</table>
				<input type="hidden" name="task" id="task" value="">
				<input type="hidden" name="id" id="cur_id" value="">
				<?php wp_nonce_field( 'delete_item', '_wpdevart_bc_nonce' ); ?>
				<?php wpdevart_bc_Library::items_nav($items_nav['limit'],$items_nav['total'],'calendars_form'); ?>
			</form>
		</div>
    <?php }
	
    public function edit_calendars( $id = 0, $current_date = "" ) { 
	    $themes = array();
	    $forms = array("0" => __('None','booking-calendar'));
	    $extras = array("0" => __('None','booking-calendar'));
	    $themes_arr = $this->model_obj->get_setting_rows();
	    $forms_arr = $this->model_obj->get_form_rows();
	    $extras_arr = $this->model_obj->get_extra_rows();
		foreach ($themes_arr as $theme) {
			$themes[$theme['id']] = $theme['title'];
		}
		foreach ($forms_arr as $form) {
			$forms[$form['id']] = $form['title'];
		}
		foreach ($extras_arr as $extra) {
			$extras[$extra['id']] = $extra['title'];
		}
		if($id != 0){
			$calendar_rows = $this->model_obj->get_calendar_rows( $id );
			if(is_null( $calendar_rows )){
				die('Sorry, you are not allowed to access this page.');
			}
			$theme_id = $calendar_rows['theme_id'];
			/* what the calendar uses is always in the lists, also when it belongs to another user: saving must not change it */
			$used = $this->model_obj->get_used($id);
			$themes += isset($used['theme_id']) ? array($used['theme_id'][0] => $used['theme_id'][1]) : array();
			$forms += isset($used['form_id']) ? array($used['form_id'][0] => $used['form_id'][1]) : array();
			$extras += isset($used['extra_id']) ? array($used['extra_id'][0] => $used['extra_id'][1]) : array();
		} else {
			$theme_id = $themes ? key($themes) : 0;
		}
		$theme_info = $this->model_obj->get_setting_row($theme_id);
		$theme_info = is_array($theme_info) ? $theme_info : array();
		$wpdevart_calendars = array(
			'general' => array(
				'title' => __('General','booking-calendar'),
				'value' => array(
					'title' => array(
						'id'   => 'title',
						'title' => __('Calendar Title','booking-calendar'),
						'description' => '',
						'type' => 'text',
						'default' => ''
					),
					'theme_id' => array(
						'id'   => 'theme_id',
						'title' => __('Theme','booking-calendar'),
						'description' => '',
						'valid_options' => $themes,
						'onchange' => "submit_form('apply')",
						'type' => 'select',
						'default' => ''
					),
					'form_id' => array(
						'id'   => 'form_id',
						'title' => __('Form','booking-calendar'),
						'description' => '',
						'valid_options' => $forms,
						'type' => 'select',
						'default' => ''
					),
					'extra_id' => array(
						'id'   => 'extra_id',
						'title' => __('Extra','booking-calendar'),
						'description' =>  '',
						'valid_options' => $extras,
						'type' => 'select',
						'default' => ''
					)
				)	
			)
		);
		
		$wpdevart_calendar_form = $this->day_form($theme_info); ?>
		<div id="wpdevart_calendars" class="wpdevart-item-container wpdevart-main-item-container">
			<div class="div-for-clear">
				<span class="admin_logo"></span>
				<h1>
			        <?php if($id != 0){
						esc_html_e('Edit Calendar','booking-calendar');
					} else {
						esc_html_e('Add Calendar','booking-calendar');
				    }  ?>
				</h1>
			</div>
			<form action="?page=wpdevart-calendars" method="post" id="add_edit_form">
				<input type="submit" value="<?php esc_attr_e('Save','booking-calendar'); ?>" class="action-link wpda-input" name="save" onclick="if(!jQuery('#theme_id option').length){alert('Add Theme'); return false;}">
				<input type="submit" value="<?php esc_attr_e('Apply','booking-calendar'); ?>" class="action-link wpda-input" name="apply" id="apply"  onclick="if(!jQuery('#theme_id option').length){alert('Add Theme'); return false;}">
				<input type="hidden" name="task" value="save">
				<input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">
				<input type="hidden" name="current_date" value="<?php echo esc_attr($current_date); ?>">
				<?php wp_nonce_field( 'save_item', '_wpdevart_bc_nonce' ); ?>
				<?php
				  foreach( $wpdevart_calendars as $wpdevart_calendar ) { ?>
					<div class="wpdevart-item-section"> 
					    <h3><?php echo esc_html($wpdevart_calendar['title']); ?></h3>
						<div class="wpdevart-item-section-cont">
							<?php foreach( $wpdevart_calendar['value'] as $key => $wpdevart_calendars_value ) {
								if ( !isset($calendar_rows) ) {
									$sett_value = $wpdevart_calendars_value['default'];
								} else {
									if(isset($calendar_rows[$key]))
										$sett_value = $calendar_rows[$key];
									else
										$sett_value = "";
								}
								$function_name = "wpdevart_callback_" . $wpdevart_calendars_value['type'];
								wpdevart_bc_Library::$function_name($wpdevart_calendars_value, $sett_value);
							} ?>
						</div>	
					</div>	
				<?php  }
				$booking_obg = new wpdevart_bc_calendar();
				$result = $booking_obg->wpdevart_booking_calendar($id, 0, $current_date); ?>
				<p class="wpdevart-days-help"><?php esc_html_e('Click the first and the last day to set their price and availability. For one day, click it twice.','booking-calendar'); ?></p>
				<div class="admin-calendar div-for-clear">
					<?php echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar/booking-form HTML from wpdevart_Main (includes/main_class.php, includes/booking_class.php), which escape every dynamic value where the markup is built; it holds <form>, <input>, <script> and data-* markup that wp_kses would strip. ?>
					<div class="wpdevart-day-form">
					<?php foreach( $wpdevart_calendar_form as $form_item ) {
						$sett_value_cal = 0;			?>
						<div class="wpdevart-item-section form-section"> 
							<h3><?php echo esc_html($form_item['title']); ?></h3>
							<div class="wpdevart-item-section-cont">
								<?php foreach( $form_item['value'] as $key => $value ) {
									$sett_value_cal = $value['default'];
									$function_name = "wpdevart_callback_" . $value['type'];
									wpdevart_bc_Library::$function_name($value, $sett_value_cal);
								} ?>
							</div>	
						</div>	
					<?php  } ?>
					</div>
				</div>	
				<input type="submit" value="<?php esc_attr_e('Save','booking-calendar'); ?>" class="action-link wpda-input" name="save" onclick="if(!jQuery('#theme_id option').length){alert('Add Theme'); return false;}">
				<input type="submit" value="<?php esc_attr_e('Apply','booking-calendar'); ?>" class="action-link wpda-input" name="apply" onclick="if(!jQuery('#theme_id option').length){alert('Add Theme'); return false;}">
				<input type="submit" value="<?php esc_attr_e('Delete day data','booking-calendar'); ?>" class="action-link wpda-input" name="dalete_data" id="dalete_data" style="display:none">
			</form>
		</div>
	<?php	
	}
  
	/* The form of the chosen days: the dates, the fields for all days and (Extended) the fields for every day of the week. */
	private function day_form($theme_info) {
		$has_hours = wpdevart_bc_Day_Form::has_hours($theme_info);
		$week = array(
			'monday' => __('Monday','booking-calendar'),
			'tuesday' => __('Tuesday','booking-calendar'),
			'wednesday' => __('Wednesday','booking-calendar'),
			'thursday' => __('Thursday','booking-calendar'),
			'friday' => __('Friday','booking-calendar'),
			'saturday' => __('Saturday','booking-calendar'),
			'sunday' => __('Sunday','booking-calendar'),
		);
		$days = $this->day_fields($has_hours) + ($has_hours ? $this->hour_fields($theme_info) : array());
		$show = array('overall' => array_keys($days), 'custom' => array());
		$sections = array('days' => array_diff_key($days, array('day_hours' => 1)), 'hours' => array_intersect_key($days, array('day_hours' => 1)));
		foreach (WPDEVART_PRO == 'extended' ? $week : array() as $key => $name) {
			$title = array('title' => $name, 'description' => '', 'type' => 'info', 'class' => 'week_days', 'default' => '');
			$fields = array($key . '_info' => array('id' => $key . '_info') + $title) + $this->day_fields($has_hours, '_' . $key);
			$hours = $has_hours ? array($key . '_hour_info' => array('id' => $key . '_hour_info') + $title) + $this->hour_fields($theme_info, '_' . $key) : array();
			$show['custom'] = array_merge($show['custom'], array_keys($fields), array_keys($hours));
			$sections['days'] += $fields;
			$sections['hours'] += $hours;
		}
		$dates = array();
		foreach (array('start_date' => __('Start Date','booking-calendar'), 'end_date' => __('End Date','booking-calendar')) as $key => $name) {
			$dates[$key] = array('id' => $key, 'title' => $name, 'description' => '', 'type' => 'text', 'readonly' => true, 'default' => '');
		}
		$dates['selection_type'] = array(
			'id'   => 'selection_type',
			'title' => __('Different values for different days of week','booking-calendar'),
			'description' => '',
			'valid_options' => array('overall' => __('Disable','booking-calendar'), 'custom' => __('Enable','booking-calendar')),
			'type' => 'radio_enable',
			'pro' => 'extended',
			'enable' => $show,
			'default' => 'overall'
		);
		$form = array('set_days_availability' => array('title' => __('Set days availability','booking-calendar'), 'value' => $dates + $sections['days']));
		if ($has_hours) {
			$form['set_hours_availability'] = array('title' => __('Set hours availability','booking-calendar'), 'value' => $sections['hours']);
		}
		return $form;
	}

	/* $end: '' for all chosen days, '_monday' for the Mondays. The names are also in includes/day_form.php. */
	private function day_fields($has_hours, $end = '') {
		$fields = array(
			'days_availability' => array(
				'title' => __('Set days availability','booking-calendar'),
				'description' => '',
				'type' => 'select',
				'valid_options' => array('available' => __('Available','booking-calendar'), 'booked' => __('Booked','booking-calendar'), 'unavailable' => __('Unavailable','booking-calendar')),
				'default' => ''
			),
			'number_availability' => array(
				'title' => __('Number Availabile','booking-calendar'),
				'description' => __('How many places are free. Approved bookings are already taken off.','booking-calendar'),
				'type' => 'text',
				'zero' => true,
				'default' => '1'
			),
			'price' => array('title' => __('Price','booking-calendar'), 'description' => '', 'type' => 'text', 'default' => ''),
			'marked_price' => array('title' => __('Marked Price','booking-calendar'), 'description' => '', 'type' => 'text', 'pro' => 'pro', 'default' => ''),
			'info_users' => array('title' => __('Information for users','booking-calendar'), 'description' => '', 'type' => 'textarea', 'pro' => 'pro', 'default' => ''),
			'info_admin' => array('title' => __('Information for administrators','booking-calendar'), 'description' => '', 'type' => 'textarea', 'pro' => 'pro', 'default' => ''),
		);
		if ($has_hours) {
			unset($fields['number_availability'], $fields['price'], $fields['marked_price']);
		}
		return $this->with_ids($fields, $end);
	}

	private function hour_fields($theme_info, $end = '') {
		return $this->with_ids(array('day_hours' => array(
			'title' => __('Days hours','booking-calendar'),
			'description' => __('The hours of these days, used instead of the default hours of the theme. For example 09:00 or 09:00-10:30, in the 24 hour format.','booking-calendar'),
			'type' => 'hours_element',
			'default' => isset($theme_info['hours']) ? $theme_info['hours'] : array()
		)), $end);
	}

	private function with_ids($fields, $end) {
		$named = array();
		foreach ($fields as $key => $field) {
			$named[$key . $end] = array('id' => $key . $end) + $field;
		}
		return $named;
	}
}

?>