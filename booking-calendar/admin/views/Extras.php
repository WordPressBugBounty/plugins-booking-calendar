<?php
class wpdevart_bc_ViewExtras {
	public $model_obj;
    	
    public function __construct( $model ) {
		$this->model_obj = $model;
    }	
    public function display_extras($error_msg="",$delete=true) {
		$rows = $this->model_obj->get_extras_rows();
		$current_user = get_current_user_id();
		$current_user_info = get_userdata( $current_user ); 
		$current_user_info = $current_user_info->roles; 
		$role = isset($current_user_info[0]) ? $current_user_info[0] : "";
		$items_nav = $this->model_obj->items_nav();
		$asc_desc = ((isset($_POST['asc_desc']) && $_POST['asc_desc'] == 'asc') ? 'asc' : 'desc'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only sort direction of the capability-restricted Extras admin list; only compared with the literal 'asc', nothing is saved or changed.
		$res_order_by = (isset($_POST['order_by']) ? sanitize_sql_orderby(wp_unslash($_POST['order_by'])) :  'id'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only sort column of the capability-restricted Extras admin list (the list query whitelists it in the model); nothing is saved or changed.
		$res_order_class = 'sorted ' . $asc_desc; ?>
		<div id="wpdevart_extras_container" class="wpdevart-list-container">
			<div id="action-buttons" class="div-for-clear">
				<div class="div-for-clear">
					<span class="admin_logo"></span>
					<h1><?php esc_html_e('Extras','booking-calendar'); ?> </h1>
				</div>
				<a href="" onclick="wpdevart_set_value('task','add'); wpdevart_form_submit(event, 'extras_form')" class="action-link"><?php esc_html_e('Add Extra','booking-calendar'); ?></a>
				<a href="" onclick="wpdevart_set_value('task','delete_selected'); wpdevart_form_submit(event, 'extras_form')" class="action-link delete-link"><?php esc_html_e('Delete','booking-calendar'); ?></a>
			</div>
			<?php if(isset($error_msg) && $error_msg != "") {
				$class = "error";
				if($delete === true) {
					$class = "updated";
				} ?>
				<div id="message" class="<?php echo esc_attr($class); ?> notice is-dismissible"><p><?php echo esc_html($error_msg); ?></p></div>
			<?php } ?>
			<form action="admin.php?page=wpdevart-extras" method="post" id="extras_form">
			<?php wpdevart_bc_Library::items_nav($items_nav['limit'],$items_nav['total'],'extras_form'); ?>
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
								<td><input type="checkbox" name="check_for_action[]" class="check_for_action" value="<?php echo esc_attr($row->id); ?>"></td>
								<td><?php echo esc_html($row->id); ?></td>
								<td class="column-title"><a href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-extras', 'task' => 'edit', 'id' => esc_attr($row->id) ), admin_url('admin.php'))); ?>"><?php echo esc_html($row->title); ?></a></td>
								<?php if($role == "administrator"){
                                     $user = $row->user_id;
									 $user_info = get_userdata( $user ); ?>
									<td class="column-user"><a href="<?php echo esc_url(get_edit_user_link( $user )); ?>"><?php echo ($user_info)? esc_html($user_info->user_login) : ""; ?></a></td>
								<?php } ?>	
								<td><a href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-extras', 'task' => 'duplicate', 'id' => esc_attr($row->id),'_wpdevart_bc_nonce' => wp_create_nonce( 'duplicate_item' ) ), admin_url('admin.php'))); ?>"><?php esc_html_e('Duplicate','booking-calendar'); ?></a></td>
								<td><a href="<?php echo esc_url(add_query_arg(array( 'page' => 'wpdevart-extras', 'task' => 'edit', 'id' => esc_attr($row->id) ), admin_url('admin.php'))); ?>"><?php esc_html_e('Edit','booking-calendar'); ?></a></td>
								<td><a href="" onclick="wpdevart_set_value('task','delete'); wpdevart_set_value('cur_id','<?php echo esc_attr($row->id); ?>'); wpdevart_form_submit(event, 'extras_form')" ><?php esc_html_e('Delete','booking-calendar'); ?></a></td>
							</tr>
					<?php	}
					?>
					</tbody>
				</table>
				<input type="hidden" name="task" id="task" value="">
				<input type="hidden" name="id" id="cur_id" value="">
				<?php wp_nonce_field( 'delete_item', '_wpdevart_bc_nonce' ); ?>
				<?php wpdevart_bc_Library::items_nav($items_nav['limit'],$items_nav['total'],'extras_form'); ?>
			</form>
		</div>
    <?php }

    /*############  Edit Extra function ################*/
	
    public function edit_extra( $id = 0 ) { 
	    
		$wpdevart_extras = array(
			'extra_field1' => array(
				'name'   => 'extra_field1',
				'label' => 'Adults',
				'type' => 'extras_field',
				'items' => array(
					'field_item1' => array('name'=>'field_item1',
					                    'label' => '1',
										'operation' => '+',
										'price_type' => 'price',
										'price_percent' => '0',
										'order' => '1'
									),
					'field_item2' => array('name'=>'field_item2',
					                    'label' => '2',
										'operation' => '+',
										'price_type' => 'price',
										'price_percent' => '0',
										'order' => '2'
									),
					'field_item3' => array('name'=>'field_item3',
					                    'label' => '3',
										'operation' => '+',
										'price_type' => 'price',
										'price_percent' => '0',
										'order' => '3'
									),
					'field_item4' => array('name'=>'field_item4',
					                    'label' => '4',
										'operation' => '+',
										'price_type' => 'price',
										'price_percent' => '0',
										'order' => '4'
									)
				),
				'default' => ''
			),
			'extra_field2' => array(
				'name'   => 'extra_field2',
				'label' => 'Children ',
				'type' => 'extras_field',
				'items' => array(
					'field_item1' => array('name'=>'field_item1',
					                    'label' => '1',
										'operation' => '+',
										'price_type' => 'price',
										'price_percent' => '0',
										'order' => '1'
									),
					'field_item2' => array('name'=>'field_item2',
					                    'label' => '2',
										'operation' => '+',
										'price_type' => 'price',
										'price_percent' => '0',
										'order' => '2'
									),
					'field_item3' => array('name'=>'field_item3',
					                    'label' => '3',
										'operation' => '+',
										'price_type' => 'price',
										'price_percent' => '0',
										'order' => '3'
									),
					'field_item4' => array('name'=>'field_item4',
					                    'label' => '4',
										'operation' => '+',
										'price_type' => 'price',
										'price_percent' => '0',
										'order' => '4'
									)
				),
				'default' => ''
			)
		);
		if($id != 0){
			$extra_rows = $this->model_obj->get_extra_rows( $id );
			if(is_null( $extra_rows )){
				die('Sorry, you are not allowed to access this page.');
			}
			$value = json_decode( $extra_rows->data, true );
			$wpdevart_extras = $value;
			if(!is_array($wpdevart_extras)){
				$wpdevart_extras = array();
			}
			$max_id = wpdevart_bc_Library::max_field_number($wpdevart_extras, 'extra_field');
		} 
		else {
			$max_id = 2;
		}
	
		?>
		<div id="wpdevart_extras" class="wpdevart-item-container wpdevart-main-item-container">
			<div class="div-for-clear">
				<span class="admin_logo"></span>
				<h1>
					<?php if($id != 0){
						esc_html_e('Edit Extra','booking-calendar');
					} else {
						esc_html_e('Add Extra','booking-calendar');
					}  ?>
				</h1>
				<?php wpdevart_bc_Library::multi_lng();	?>
			</div>
			<form action="?page=wpdevart-extras" method="post">
				<div id="wpdevart_wpdevart-item_title">
					<span><?php esc_html_e('Extra Name','booking-calendar'); ?></span> <input type="text" name="title" value="<?php if(isset($extra_rows->title)) echo esc_attr($extra_rows->title); ?>">
					<input type="submit" value="<?php esc_attr_e('Save','booking-calendar'); ?>" class="action-link wpda-input" name="save">
					<input type="submit" value="<?php esc_attr_e('Apply','booking-calendar'); ?>" class="action-link wpda-input" name="apply">
					<div id="add_field_container">
						<div id="add_extra_field" class="action-link" data-max="<?php echo esc_attr($max_id); ?>"><?php esc_html_e('Add extra field','booking-calendar'); ?></div>
					</div>
				</div>
				<?php
				   ?>
					<div class="wpdevart-item-section"> 
						<h3><?php esc_html_e('Extras fields','booking-calendar'); ?></h3>
						<div class="wpdevart-item-section-cont">
							<?php
							foreach( $wpdevart_extras as $key => $wpdevart_extra ) {
								$sett_value = $wpdevart_extras[$key];
								wpdevart_bc_Library::wpdevart_extras_field($wpdevart_extra, $sett_value);
							} ?>
							<div id="new_extra_fields">
							</div>	
						</div>	
					</div>	
				<input type="hidden" name="task" value="save">
				<input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">
				<?php wp_nonce_field( 'save_item', '_wpdevart_bc_nonce' ); ?>
			</form>
		</div>
	<?php	
	}  
}

?>