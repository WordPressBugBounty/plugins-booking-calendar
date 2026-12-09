<?php /* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_Library {
	
	public function __construct() {
		
	}
	
	/* True if the current user can open the Reservations page (manage reservations). */
	public static function can_manage_reservations() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$capability = self::get_capability( 'reservation_page' );
		if ( empty( $capability ) ) {
			$capability = 'publish_pages';
		}
		return current_user_can( $capability );
	}

	/*
	 * True if the current user may only work with their own items of $page ('calendar_page', 'form_page',
	 * 'extra_page', 'theme_page'): a logged-in user who is not an administrator and does not have the
	 * "Can edit other users ..." permission of that page (User Permissions page).
	 */
	public static function is_restricted_user( $page ) {
		if ( ! is_user_logged_in() || current_user_can( 'manage_options' ) ) {
			return false;
		}
		$user = wp_get_current_user();
		if ( in_array( 'administrator', (array) $user->roles, true ) ) {
			return false;
		}
		return ! self::page_access( $page );
	}

	/* True if the current user may open or change the item $id of the plugin table $table (wpdevart_calendars, wpdevart_forms, wpdevart_extras, wpdevart_themes). */
	public static function can_edit_item( $table, $id, $page ) {
		$id = (int) $id;
		if ( $id <= 0 || ! self::is_restricted_user( $page ) ) {
			return true;
		}
		global $wpdb;
		switch ( $table ) {
			case 'wpdevart_calendars':
				$owner = $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $id ) );
				break;
			case 'wpdevart_forms':
				$owner = $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $id ) );
				break;
			case 'wpdevart_extras':
				$owner = $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $id ) );
				break;
			case 'wpdevart_themes':
				$owner = $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d', $id ) );
				break;
			default:
				return false;
		}
		return null === $owner || (int) $owner === get_current_user_id();
	}

	/* True if the current user may open or change the item 'id' and the selected items 'check_for_action' of the current request. */
	public static function can_edit_requested_items( $table, $page ) {
		if ( ! self::can_edit_item( $table, self::get_value( 'id', 0 ), $page ) ) {
			return false;
		}
		$selected = ( isset( $_POST['check_for_action'] ) && is_array( $_POST['check_for_action'] ) ) ? array_map( 'intval', wp_unslash( $_POST['check_for_action'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the selected ids to check them; the task itself verifies its nonce.
		foreach ( $selected as $item_id ) {
			if ( ! self::can_edit_item( $table, $item_id, $page ) ) {
				return false;
			}
		}
		return true;
	}

	/* Ids of the calendars of the current user. */
	public static function own_calendar_ids() {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE user_id=%d', get_current_user_id() ) ) );
	}

	/* True if the current user may open or change the reservation $res_id (a reservation belongs to the owner of its calendar). */
	public static function can_edit_reservation( $res_id ) {
		$res_id = (int) $res_id;
		if ( $res_id <= 0 || ! self::is_restricted_user( 'calendar_page' ) ) {
			return true;
		}
		global $wpdb;
		$calendar_id = $wpdb->get_var( $wpdb->prepare( 'SELECT calendar_id FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $res_id ) );
		return null === $calendar_id || self::can_edit_item( 'wpdevart_calendars', (int) $calendar_id, 'calendar_page' );
	}

	/* SQL condition that limits reservations to the calendars of the current user, '' if the user is not restricted. Only contains integer ids. */
	public static function own_reservations_condition() {
		if ( ! self::is_restricted_user( 'calendar_page' ) ) {
			return '';
		}
		$ids = self::own_calendar_ids();
		return ' calendar_id IN (' . ( count( $ids ) ? implode( ',', $ids ) : '0' ) . ')';
	}

	public static function deny_access() {
		wp_die( esc_html__( 'Sorry, you are not allowed to access this item.', 'booking-calendar' ), '', array( 'response' => 403 ) );
	}

	public static function get_capability( $page ) {
		$capability = 'publish_pages';
		if ( get_option( 'wpdevart_permissions' ) !== false ) {
			$permissions = get_option( 'wpdevart_permissions' );
			$permissions = json_decode($permissions,true);
			if (is_array($permissions) && isset($permissions['form_page'])) {
				$capability = $permissions[$page];
			}
		}
		return $capability;
	}

	public static function wpdevart_header($args = array()) { ?>
		<div class="wpdevart_plugins_header div-for-clear">
			<?php if (WPDEVART_PRO != 'extended') {  ?>
				<div class="wpdevart_plugins_get_pro div-for-clear">
					<div class="wpdevart_plugins_get_pro_info">
						<h3><?php  echo esc_html($args['title']); ?></h3>
						<p><?php  echo esc_html($args['desc']); ?></p>
					</div>
					<a target="blank" href="<?php echo esc_url(WPDEVART_PLUGIN_URL); ?>" class="wpdevart_upgrade">Upgrade</a>
				</div>
			<?php } ?>
			<a target="blank" href="<?php echo esc_url(wpdevart_booking_support_url); ?>" class="wpdevart_support">Have any Questions? Get quick support!</a>
		</div>
	<?php
	}
	public static function timezone_from_offset($offset) {	
		$timezones = array(
			'-12'=>'Pacific/Kwajalein',
			'-11:30'=>'Pacific/Samoa',
			'-11'=>'Pacific/Samoa',
			'-10:30'=>'Pacific/Honolulu',
			'-10'=>'Pacific/Honolulu',
			'-9:30'=>'Pacific/Marquesas',
			'-9'=>'America/Juneau',
			'-8:30'=>'Pacific/Pitcairn',
			'-8'=>'America/Los_Angeles',
			'-7:30'=>'America/Denver',
			'-7'=>'America/Denver',
			'-6:30'=>'America/Mexico_City',
			'-6'=>'America/Mexico_City',
			'-5:30'=>'America/New_York',
			'-5'=>'America/New_York',
			'-4:30'=>'America/Caracas',
			'-4'=>'America/Manaus',
			'-3:30'=>'America/St_Johns',
			'-3'=>'America/Argentina/Buenos_Aires',
			'-2:30'=>'America/St_Johns',
			'-2'=>'Brazil/DeNoronha',
			'-1:30'=>'Atlantic/Azores',
			'-1'=>'Atlantic/Azores',
			'-0:30'=>'Europe/London',
			'0'=>'Europe/London',
			'0:30'=>'Europe/London',
			'1:30'=>'Africa/Johannesburg',
			'1'=>'Europe/Paris',
			'2'=>'Europe/Helsinki',
			'2:30'=>'Europe/Moscow',
			'3'=>'Europe/Moscow',
			'3:30'=>'Asia/Tehran',
			'4'=>'Asia/Baku',
			'4:30'=>'Asia/Kabul',
			'5'=>'Asia/Karachi',
			'5:30'=>'Asia/Calcutta',
			'5:45'=>'Asia/Katmandu',
			'6'=>'Asia/Colombo',
			'6:30'=>'Asia/Rangoon',
			'7'=>'Asia/Bangkok',
			'7:30'=>'Asia/Singapore',
			'8'=>'Asia/Singapore',
			'8:30' => 'Asia/Harbin',
			'8:45' => 'Australia/Eucla',
			'9'=>'Asia/Tokyo',
			'9:30'=>'Australia/Darwin',
			'10'=>'Pacific/Guam',
			'10:30' => 'Australia/Lord_Howe',
			'11'=>'Australia/Sydney',
			'11:30'=>'Pacific/Norfolk',
			'12'=>'Asia/Kamchatka',
			'12:45' => 'Pacific/Chatham',
			'13'=>'Pacific/Enderbury',
			'13:45' => 'Pacific/Chatham',
			'14'=>'Pacific/Kiritimati'
			 );
		$intoffset = intval($offset);
		$stroffset = strval($intoffset);
		if (isset($timezones[$stroffset])) 
			return ($timezones[$stroffset]);
		else 
			return false;
	}
	
	public static function page_access($page){
		if ( get_option( 'wpdevart_permissions' ) !== false ) {
			$permissions = get_option( 'wpdevart_permissions' );
			$permissions = json_decode($permissions,true);
		}	
		if(isset($permissions[$page . '_accs']) && $permissions[$page . '_accs'] == 'on') {
			return true;
		}
		return false;
	}
	public static function multi_lng(){
		?>
		<div id="multi_lng_button" class="button"><?php esc_html_e('Multilingual fields?','booking-calendar'); ?></div>
		<div id="multi_lng_popup">
			<div id="multi_lng_popup_container">
				<div><?php echo  esc_html__('If you use multilingual Form, Extra, Notifications, then you need to type translation words instantly from here(not from translation files). Just find the language prefix(code) and add words as it shown in example.','booking-calendar') . '<br>[en]First Name[/en][fr]Prénom[/fr][es]Nombre de pila[/es]'; ?></div>
				<div><label for='wpdevart_lang'><?php esc_html_e('Get prefixes for your languages','booking-calendar'); ?></label><br>
				<?php wp_dropdown_languages( array('id' => 'wpdevart_lang') ); ?>
				<span id="lang_prefix">en</span>
				</div>
				<i class="fa fa-close"></i>
			</div>
		</div>
        <?php		
	}
	
	public static function translated_text($text, $lang = ""){
		$translated_text = $text;
		$lng = strpos(get_locale(), "_") !== false ? substr( get_locale(), 0, strpos(get_locale(), "_")) : get_locale(); 
		if ($lang != ""){
			$lng = $lang;
		}
		$fPos = strpos($text, "[$lng]") !== false ? strpos($text, "[$lng]") + strlen("[$lng]") : false;
		$lPos = strpos($text, "[/$lng]");
		if ($fPos !== false && $lPos !== false) {
			$length = $lPos - $fPos;
			$translated_text = substr($text, $fPos, $length);
		}
		
		return $translated_text;										
	}
	
	
	public static function print_field_pro_message($args){
		$msg = ""; 
		if (isset($args["pro"]) &&  WPDEVART_PRO != "extended") {
			if (WPDEVART_PRO == "free") {
				$msg = "<span class='pro_feature' data-pro='" . esc_attr($args["pro"])  . "'>(" . esc_html(ucfirst($args["pro"])) . ")</span>";
			} 
			elseif (WPDEVART_PRO == "pro" && $args["pro"] == "extended") {
				$msg = "<span class='pro_feature' data-pro='" . esc_attr($args["pro"])  . "'>(" . esc_html(ucfirst($args["pro"])) . ")</span>";
			}
		}
		
		return $msg;										
	}
	
	public static function is_pro($args){
		$pro = false; 
		if (isset($args["pro"]) &&  WPDEVART_PRO != "extended") {
			if (WPDEVART_PRO == "free") {
				$pro = true; 
			} 
			elseif (WPDEVART_PRO == "pro" && $args["pro"] == "extended") {
				$pro = true; 
			}
		}
		
		return $pro;										
	}
	
	public static function redirect( $url ) {
		$url = esc_url_raw( html_entity_decode( $url ) ); ?>
		<script>
		  window.location = <?php echo wp_json_encode( $url ); ?>;
		</script>
		<?php exit();
    }
	
	public static function get_value($key, $default_value=""){
		if (isset($_GET[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing value (page/task/id/action/calendar_id/current_date); every state-changing task verifies its nonce in the admin controller before acting.
		  $value = sanitize_text_field(wp_unslash($_GET[$key])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing value; state-changing tasks verify their nonce in the admin controller.
		}
		elseif (isset($_POST[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only routing value (page/task/id/action/calendar_id/current_date); every state-changing task verifies its nonce in the admin controller before acting.
		  $value = sanitize_text_field(wp_unslash($_POST[$key])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only routing value; state-changing tasks verify their nonce in the admin controller.
		}
		else {
		  $value = '';
		}
		if (!$value) {
		  $value = $default_value;
		}
		return $value;
	}
	
	public static function getData($data, $key, $type = "text", $default_value = "", $cond = null ){
		switch($type){
			case "text":
				$sanitize = "sanitize_text_field";
				break;
			case "float":
				$sanitize = "floatval";
				break;
		}
        if (isset($data[$key])) {
		  if(!is_null($cond)){	
			  if($cond){	
				$value = $sanitize($data[$key]);
			  }else  {
				  $value = $default_value;
			  }
		  } else {
			  $value = $sanitize($data[$key]);
		  }
		}
		else  {
		  $value = $default_value;
		}
		return $value;
	}
	
	public static function sanitizeAllPost($post, $textareas = array() ){
		$allowed_tags = wp_kses_allowed_html( 'post' );
		$saved_parametrs = array();
		foreach($post as $post_mein_key => $post_mein_value){
			if(!is_array($post_mein_value)){
                if(in_array($post_mein_key,$textareas))	{			
					$saved_parametrs[sanitize_key($post_mein_key)] = wp_kses(stripslashes($post_mein_value),$allowed_tags);
				} else{
					$saved_parametrs[sanitize_key($post_mein_key)] = sanitize_text_field(stripslashes($post_mein_value));
				}
			} else{
				foreach($post_mein_value as $post_items_key => $post_items_value){
					if(!is_array($post_items_value)){
						if(in_array($post_mein_key,$textareas))	{			
							$saved_parametrs[sanitize_key($post_mein_key)][sanitize_key($post_items_key)]= wp_kses(stripslashes($post_items_value),$allowed_tags);
						} else{						
							$saved_parametrs[sanitize_key($post_mein_key)][sanitize_key($post_items_key)]=sanitize_text_field(stripslashes($post_items_value));	
						}
					} else{
						foreach($post_items_value as $key => $value){
							if(in_array($post_mein_key,$textareas))	{			
								$saved_parametrs[sanitize_key($post_mein_key)][sanitize_key($post_items_key)][sanitize_key($key)]= wp_kses(stripslashes($value),$allowed_tags);
							} else{	
								if(!is_array($value)){
									$saved_parametrs[sanitize_key($post_mein_key)][sanitize_key($post_items_key)][sanitize_key($key)]=sanitize_text_field(stripslashes($value));
								} else{
									foreach($value as $k=>$v){
									$saved_parametrs[sanitize_key($post_mein_key)][sanitize_key($post_items_key)][sanitize_key($key)][$k]=sanitize_text_field(stripslashes($v));
									}
								}
							}							
						}	
					}						
				}	
			}			
		}
		return $saved_parametrs;
	}
	 
    public static function wpdevart_callback_empty($args,$value) {
	  ?>
	  <div class="wpdevart-item-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
			  </div>
		  </div>
	  </div>
	  <?php
	}
	 
    public static function wpdevart_callback_info($args,$value) {
	  ?>
	  <div class="wpdevart-item-container <?php echo isset($args['class']) ? esc_attr($args['class']) : ""; ?> div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
			  </div>
			  <div class="wpdevart-item-elem-container element-info" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
				<?php echo wp_kses_post($args['description']); ?>
			  </div>
		  </div>
	  </div>
	  <?php
	}
	
	 
    public static function wpdevart_callback_button($args,$value) {
	  ?>
	  <div class="wpdevart-item-container <?php echo isset($args['class']) ? esc_attr($args['class']) : ""; ?> div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
			  </div>
			  <div class="wpdevart-item-elem-container element-info" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
				<a href="<?php echo esc_url($args['link']); ?>" class="button"><?php echo esc_html($args['button']); ?></a>
			  </div>
		  </div>
	  </div>
	  <?php
	}
	
	public static function wpdevart_callback_color($args,$value) {
		if(!is_array($value))
			$value=esc_html($value);
	  ?>
	  <div class="wpdevart-item-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
				 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
				 <?php if(isset($args['description']) && $args['description'] != "") { ?>
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
				 <?php } ?>
			  </div>
			  <div class="wpdevart-item-elem-container element-color" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
			    <?php if (self::is_pro($args)) : ?>
					<div class="pro-field  overlay"></div>
				<?php endif; ?>
				<input type="text" id="<?php echo esc_attr($args['id']); ?>" name="<?php echo esc_attr($args['id']); ?>" value="<?php if(!is_array($value)) echo esc_attr($value); ?>" <?php echo ((isset($args['disabled']) && $args['disabled']==true))? "disabled='disabled'" : ""; ?> class="color <?php echo self::is_pro($args)? "pro-field" : ""; ?>" <?php echo self::is_pro($args) ? "readonly" : ""; ?>>
			  </div>
		  </div>
		  <script  type="text/javascript">
			 jQuery(document).ready(function() {
			   jQuery('.color').wpColorPicker();
			 });
		  </script>
	  </div>
	  <?php
	}
	
	public static function wpdevart_callback_upload($args,$value) {
		if(!is_array($value))
			$value=esc_url($value);
	  ?>
	  <div class="wpdevart-item-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
				 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
				 <?php if(isset($args['description']) && $args['description'] != "") { ?>
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
				 <?php } ?>
			  </div>
			  <div class="wpdevart-item-elem-container element-color" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
			    <input type="text" class="wp-media-input <?php echo self::is_pro($args) ? "pro-field" : ""; ?>" name="<?php echo esc_attr($args['id']); ?>" id="<?php echo esc_attr($args['id']); ?>_input" value="<?php if(!is_array($value)) echo esc_attr($value); ?>"/>
			    <input type="button" class="button wp-media-buttons-icon <?php echo self::is_pro($args) ? "pro-field" : ""; ?>" name="<?php echo esc_attr($args['id']); ?>_button" id="<?php echo esc_attr($args['id']); ?>" value="<?php esc_attr_e("Add Image","booking-calendar"); ?>"/>
				
			  </div>
		  </div>
		  <script  type="text/javascript">
			 jQuery(document).ready(function() {
			   jQuery('#<?php echo esc_js($args['id']); ?>').click(function(e) {
					var imageUrl = "";
					media_uploader = wp.media({
						frame:    "post", 
						state:    "insert", 
						multiple: false 
					});

					media_uploader.on("insert", function(){
						var uploaded_image = media_uploader.state().get('selection').first().attributes.url;
						jQuery('#<?php echo esc_js($args['id']); ?>_input').val(uploaded_image);
					});	
					media_uploader.open();
				});
			 });
		  </script>
	  </div>
	  
	  <?php
	}
    public static function wpdevart_callback_select($args,$value) {
		
	  ?>
	  <div class="wpdevart-item-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
				 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
				 <?php if(isset($args['description']) && $args['description'] != "") { ?>
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
				 <?php } ?>
			  </div>
			  <div class="wpdevart-item-elem-container element-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
			    <div class="stylesh-select">
				<?php if(isset($args['currency']) && $args['currency'] === true) { ?>
					<select id="<?php echo esc_attr($args['id']); ?>" name="<?php echo esc_attr($args['id']); ?>" <?php echo (isset($args['onchange'])? 'onchange="'.esc_attr($args['onchange']).'"' : '' ); ?> <?php echo self::is_pro($args) ? "class='pro-field'" : ""; ?>>
					<?php
					foreach ($args['valid_options'] as $valid_option) { ?>
						<option value='<?php echo esc_attr($valid_option['code']); ?>' <?php echo selected($value,$valid_option['code']); ?>><?php echo esc_html($valid_option['name']. ' - ' .$valid_option['simbol']); ?></option>
					<?php  } ?>
					</select>
				<?php } else { ?>
					<select id="<?php echo esc_attr($args['id']); ?>" name="<?php echo esc_attr($args['id']); ?>" <?php echo (isset($args['onchange'])? 'onchange="'.esc_attr($args['onchange']).'"' : '' ); ?> <?php echo self::is_pro($args) ? "class='pro-field'" : ""; ?>>
					<?php
					foreach ($args['valid_options'] as $key => $valid_option) { ?>
						<option value='<?php echo esc_attr($key); ?>' <?php echo selected($value,$key); ?>><?php echo esc_html($valid_option); ?></option>
					<?php  } ?>
					</select>	
				<?php } ?>
			    </div>
				<?php if($args['id'] == "theme_id" && count($args['valid_options']) == 0){ ?>
					<p style="color: #e20404;margin: 0;font-weight: bold;"><?php esc_html_e('Add Theme','booking-calendar'); ?></p>
				<?php } ?>
			  </div>
		  </div>
	  </div>
	  <?php
	}


    public static function wpdevart_callback_checkbox($args,$value) {
	  ?>
	   <div class="wpdevart-item-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
				 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
				 <?php if(isset($args['description']) && $args['description'] != "") { ?>
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
				 <?php } ?>
			  </div>
			  <div class="wpdevart-item-elem-container element-checkbox stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
				<?php
				if (isset($args['valid_options']) && $args['valid_options']!='') {
					foreach ($args['valid_options'] as $key => $valid_option) { ?>
						<input type='checkbox' id='checkbox_<?php echo esc_attr($key); ?>' value='<?php echo esc_attr($key); ?>' name='<?php echo esc_attr($args['id'].'[]'); ?>' <?php echo checked(in_array($key,$value)); ?> class='multi-checkbox  <?php echo self::is_pro($args) ? "pro-field" : ""; ?>'><label for='checkbox_<?php echo esc_attr($key); ?>'><?php echo esc_html($valid_option); ?></label>
					<?php }  
				 } else {  ?>
					<input type='checkbox' id='<?php echo esc_attr($args['id']); ?>' name='<?php echo esc_attr($args['id']); ?>' <?php echo checked($value,'on'); ?> <?php echo self::is_pro($args) ? "class='pro-field'" : ""; ?>>
					<label for='<?php echo esc_attr($args['id']); ?>' class="label_switch"></label>
				<?php } ?>
			  </div>
		  </div>
	  </div>
	  <?php
	}

    public static function wpdevart_callback_radio($args,$value) {
	  ?>
	<div class="wpdevart-item-container div-for-clear">
	    <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
				 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
				 <?php if(isset($args['description']) && $args['description'] != "") { ?>
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
				 <?php } ?>
			  </div>
			  <div class="wpdevart-item-elem-container element-radio" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
				<?php
				if (isset($args['valid_options']) && $args['valid_options']!='') {
					foreach ($args['valid_options'] as $key => $valid_option) { ?>
						<input type='radio' id='radio_<?php echo esc_attr($key); ?>' value='<?php echo esc_attr($key); ?>' name='<?php echo esc_attr($args['id']); ?>' <?php checked($value,$key); ?> <?php echo self::is_pro($args) ? "class='pro-field'" : ""; ?>><label for='radio_<?php echo esc_attr($key); ?>'><?php echo esc_html($valid_option); ?></label>
					<?php }  
				}  ?>
			  </div>
		</div>
	</div>
	  <?php
	}


    public static function wpdevart_callback_text($args,$value) {
			
		if(!is_array($value))
			$value=esc_html($value);
	  ?>
	  <div class="wpdevart-item-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title" id="label_<?php echo esc_attr($args['id']); ?>" >
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
				 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
				 <?php if(isset($args['description']) && $args['description'] != "") { ?>
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
				 <?php } ?>
			  </div>
			  <div class="wpdevart-item-elem-container element-radio div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
				<input type="text" id="<?php echo esc_attr($args['id']); ?>" name="<?php echo esc_attr($args['id']); ?>" value="<?php if(!is_array($value) && $value != "0") echo esc_attr(htmlspecialchars(stripslashes($value))); ?>" <?php echo ((isset($args['readonly']) && $args['readonly']==true))? "readonly" : ""; ?> <?php echo (isset($args['width']) && $args['width'])? 'style="width:'.esc_attr($args['width']).'px"': ""; ?> <?php echo self::is_pro($args) ? "class='pro-field' readonly" : ""; ?>>
			  </div>
		  </div>
	  </div>
	  <?php
	}


    public static function wpdevart_callback_textarea($args,$value) {
	  ?>
	   <div class="wpdevart-item-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="wpdevart-title"><?php echo esc_html($args['title']); ?>
				 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
				 <?php if(isset($args['required']) && $args['required'] == "on"){ ?>
				    <span class="wpdevart-required">*</span> 
				 <?php } ?>
				 </span>
				 <?php if(isset($args['description']) && $args['description'] != "") { ?>
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
				 <?php } ?>
			  </div>
			  <div class="wpdevart-item-elem-container element-radio" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
			    <?php if(isset($args['wp_editor']) && $args['wp_editor'] && user_can_richedit()) {
					wp_editor(((!is_array($value))? $value : ""), $args['id'], array('teeny' => FALSE, 'textarea_name' => $args['id'], 'media_buttons' => FALSE, 'textarea_rows' => 5));
				} else { ?>
					<textarea id="<?php echo esc_attr($args['id']); ?>" name="<?php echo esc_attr($args['id']); ?>" <?php echo self::is_pro($args) ? "class='pro-field' readonly" : ""; ?>><?php if(!is_array($value) && $value != "") echo esc_html($value); ?></textarea>
				<?php } ?>
			  </div>
		  </div>
	  </div>
	  <?php
	}


    public static function wpdevart_callback_checkbox_enable($args,$value) {
	  ?>
	  <div class="wpdevart-item-container div-for-clear">
	    <div class="wpdevart-fild-item-container"> 
	      <div class="section-title">
		     <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
			 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
			 <?php if(isset($args['description']) && $args['description'] != "") { ?>
				<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
			 <?php } ?>
		  </div>
		  <div class="wpdevart-item-elem-container element-checkbox-enable stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
			  <input type="checkbox" class="checkbox <?php echo self::is_pro($args) ? 'pro-field' : ""; ?>" name="<?php echo esc_attr($args['id']); ?>" id="<?php echo esc_attr($args['id']) ?>" <?php checked($value,'on'); ?>>
			  <label for='<?php echo esc_attr($args['id']); ?>' class="label_switch"></label>
		  </div>
		</div>
	  </div>
		  <script>
		  jQuery(document).ready(function () {

			var wpdevart_element_<?php echo esc_js($args["id"]); ?> = {
			  id : "<?php echo esc_js($args["id"]); ?>",
			  enable : [
				<?php
				foreach ($args['enable'] as $enable) :
				echo "'". esc_js($enable) ."', ";
				endforeach; 
				?>        
				],
			  disable : "<?php echo (isset($args["enable_type"]) && $args["enable_type"] == 0) ? 1 : 0; ?>"
			};
			wpdevart_elements.checkbox_enable(wpdevart_element_<?php echo esc_js($args["id"]); ?>);
			jQuery('#<?php echo esc_js($args["id"]); ?>').on( "click", function() {
			  wpdevart_elements.checkbox_enable(wpdevart_element_<?php echo esc_js($args["id"]); ?>);
			});

		  });
		  </script>
	  <?php
	}

    public static function wpdevart_callback_radio_enable($args,$value) {
	  ?>
	  <div class="wpdevart-item-container div-for-clear">
	    <div class="wpdevart-fild-item-container">
	      <div class="section-title">
		     <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
			 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
			 <?php if(isset($args['description']) && $args['description'] != "") { ?>
				<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
			 <?php } ?>
		  </div>
		  <div class="wpdevart-item-elem-container element-radio-enable" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
			<?php
			if (isset($args['valid_options']) && $args['valid_options']!='') {
				foreach ($args['valid_options'] as $key => $valid_option) { ?>
					<input type='radio' id='radio_<?php echo esc_attr($key); ?>' value='<?php echo esc_attr($key); ?>' name='<?php echo esc_attr($args['id']); ?>' <?php echo checked($value,$key); ?> <?php echo self::is_pro($args) ? "class='pro-field'" : ""; ?>><label for='radio_<?php echo esc_attr($key); ?>'><?php echo esc_html($valid_option); ?></label>
				<?php }  
			}
			?>
		  </div>
		</div>
	  </div>
		  <script>
		  jQuery(document).ready(function () {

			var wpdevart_element_<?php echo esc_js($args["id"]); ?> = {
			  id : "<?php echo esc_js($args["id"]); ?>",
			  enable : [
				<?php
				foreach ($args['enable'] as $key => $value) {
					echo "{key: '" . esc_js($key) ."', val: [" ; 
					if(is_array($value)) {
						foreach ($value as $item){
							echo "'".esc_js($item)."',";
						} 
					} else {
						echo "'".esc_js($value)."',";
					}
					echo "]},";
				}  
				?>        
				]
			};
			
			wpdevart_elements.radio_enable(wpdevart_element_<?php echo esc_js($args["id"]); ?>);
			jQuery('input[type=radio][name="<?php echo esc_js($args['id']); ?>"]').on( "change", function() {
			  wpdevart_elements.radio_enable(wpdevart_element_<?php echo esc_js($args["id"]); ?>);
			});

		  });
		  </script>
	  <?php
	}

    public static function wpdevart_callback_hidden($args,$value) {
	  ?>
	  <input type="hidden" name="<?php echo esc_attr($args["id"]); ?>" id="<?php echo esc_attr($args["id"]); ?>" value="<?php echo esc_html($args["default"]); ?>">
	  <?php
	}
	

    public static function wpdevart_callback_conditions($args,$value) {
		$placeholder = (isset($args['day']) && $args['day'] == true) ? __("Day Count","booking-calendar") : __("Hour Count","booking-calendar");
	  ?>
	  <div class="wpdevart-item-container div-for-clear">
	    <div class="wpdevart-fild-item-container">
	      <div class="section-title">
		     <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
			 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
			 <?php if(isset($args['description']) && $args['description'] != "") { ?>
				<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
			 <?php } ?>
		  </div>
		  <div class="wpdevart-item-elem-container element-sale-conditions" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
			<span class="add_hour <?php echo self::is_pro($args) ? "pro-field" : ""; ?>"  onclick="add_conditions(this,'<?php echo esc_js($args['id']); ?>','<?php echo esc_js($placeholder); ?>','<?php echo esc_js(__("Percent","booking-calendar")); ?>');"><?php esc_html_e("Add Conditions","booking-calendar"); ?></span> 
			<?php
			if (isset($value['count']) && count($value['count'])) {
				for($i=0; $i<count($value['count']); $i++) { ?>
				    <div class="conditions_element div-for-clear">
						<input type='text' class='short_input' value='<?php echo isset($value['count'][$i]) ? esc_html($value['count'][$i]) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[count][]' placeholder="<?php echo esc_attr($placeholder); ?>">
						<select name="<?php echo esc_attr($args['id']); ?>[type][]">
							<option value="percent" <?php selected(isset($value['type'][$i]) && $value['type'][$i] == "percent"); ?>>Percent</option>
							<option value="price" <?php selected(isset($value['type'][$i]) && $value['type'][$i] == "price"); ?>>Price</option>
						</select>
						<input type='text' class='short_input' value='<?php echo isset($value['percent'][$i]) ? esc_html($value['percent'][$i]) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[percent][]' placeholder="<?php esc_attr_e("Percent","booking-calendar"); ?>">
						<span class="delete_hour_item"><i class="fa fa-close"></i></span>
					</div>
				<?php }  
			} else { ?>
				    <div class="conditions_element div-for-clear">
						<input type='text' class='short_input' value='' name='<?php echo esc_attr($args['id']); ?>[count][]' placeholder="<?php echo esc_attr($placeholder); ?>">
						<select name="<?php echo esc_attr($args['id']); ?>[type][]">
							<option value="percent" selected="selected">Percent</option>
							<option value="price">Price</option>
						</select>
						<input type='text' class='short_input' value='' name='<?php echo esc_attr($args['id']); ?>[percent][]' placeholder="<?php esc_attr_e("Percent","booking-calendar"); ?>">
						<span class="delete_hour_item"><i class="fa fa-close"></i></span>
					</div>
				<?php
			}
			?>
		  </div>
		</div>
	  </div>
	  <?php
	}
	
	
    public static function wpdevart_callback_hours_element($args,$value) {
	  ?>
	  <div class="wpdevart-item-container div-for-clear">
	    <div class="wpdevart-fild-item-container">
	      <div class="section-title">
		     <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
			 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
			 <?php if(isset($args['description']) && $args['description'] != "") { ?>
				<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
			 <?php } ?>
		  </div>
		  <div class="wpdevart-item-elem-container element-radio-enable" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
			<span class="add_hour <?php echo self::is_pro($args) ? "pro-field" : ""; ?>" onclick="add_hour(this,'<?php echo esc_js($args['id']); ?>');"><?php esc_html_e("Add Hour","booking-calendar"); ?></span> 
		    <span class="add_default" onclick="add_default(this,'<?php echo esc_js($args['id']); ?>');"><?php esc_html_e("Add Default","booking-calendar"); ?></span> 
			<?php
			if (isset($value['hour_value']) && count($value['hour_value'])) {
				for($i=0; $i<count($value['hour_value']); $i++) { ?>
				    <div class="hour_element div-for-clear">
						<input type='text' class='hour_value short_input' value='<?php echo isset($value['hour_value'][$i]) ? esc_html($value['hour_value'][$i]) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[hour_value][]' placeholder="<?php esc_attr_e("Hour","booking-calendar"); ?>">
						<input type='text' class='hour_price short_input' value='<?php echo isset($value['hour_price'][$i]) ? esc_html($value['hour_price'][$i]) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[hour_price][]' placeholder="<?php esc_attr_e("Price","booking-calendar"); ?>">
						<input type='text' class='hours_marked_price short_input' value='<?php echo isset($value['hours_marked_price'][$i]) ? esc_html($value['hours_marked_price'][$i]) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[hours_marked_price][]' placeholder="<?php esc_attr_e("Marked Price","booking-calendar"); ?>">
						<select name='<?php echo esc_attr($args['id']); ?>[hours_availability][]' class="half_input">
						   <option value="available" <?php selected(isset($value['hour_price'][$i]) && $value['hour_price'][$i] == "available"); ?>><?php esc_html_e("Available","booking-calendar"); ?></option>
						   <option value="booked" <?php selected(isset($value['hour_price'][$i]) && $value['hour_price'][$i] == "booked"); ?>><?php esc_html_e("Booked","booking-calendar"); ?></option>
						   <option value="unavailable" <?php selected(isset($value['hour_price'][$i]) && $value['hour_price'][$i] == "unavailable"); ?>><?php esc_html_e("Unavailable","booking-calendar"); ?></option>
						</select>
						<input type='text' class='hours_number_availability half_input' value='<?php echo isset($value['hours_number_availability'][$i]) ? esc_html($value['hours_number_availability'][$i]) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[hours_number_availability][]' placeholder="<?php esc_attr_e("Number Availabile","booking-calendar"); ?>">
						<input type='text' class='hour_info full_input' value='<?php echo isset($value['hour_info'][$i]) ? esc_html($value['hour_info'][$i]) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[hour_info][]' placeholder="<?php esc_attr_e("Hour Information","booking-calendar"); ?>">
						<span class="delete_hour_item"><i class="fa fa-close"></i></span>
					</div>
				<?php }  
			} else { ?>
				    <div class="hour_element div-for-clear">
						<input type='text' class='hour_value short_input' value='' name='<?php echo esc_attr($args['id']); ?>[hour_value][]' placeholder="<?php esc_attr_e("Hour","booking-calendar"); ?>">
						<input type='text' class='hour_price short_input' value='' name='<?php echo esc_attr($args['id']); ?>[hour_price][]' placeholder="<?php esc_attr_e("Price","booking-calendar"); ?>">
						<input type='text' class='hours_marked_price short_input' value='' name='<?php echo esc_attr($args['id']); ?>[hours_marked_price][]' placeholder="<?php esc_attr_e("Marked Price","booking-calendar"); ?>">
						<select name='<?php echo esc_attr($args['id']); ?>[hours_availability][]' class="half_input">
						   <option value="available"><?php esc_html_e("Available","booking-calendar"); ?></option>
						   <option value="booked"><?php esc_html_e("Booked","booking-calendar"); ?></option>
						   <option value="unavailable"><?php esc_html_e("Unavailable","booking-calendar"); ?></option>
						</select>
						<input type='text' class='hours_number_availability half_input' value='' name='<?php echo esc_attr($args['id']); ?>[hours_number_availability][]' placeholder="<?php esc_attr_e("Number Availabile","booking-calendar"); ?>">
						<input type='text' class='hour_info full_input' value='' name='<?php echo esc_attr($args['id']); ?>[hour_info][]' placeholder="<?php esc_attr_e("Hour Information","booking-calendar"); ?>">
						<span class="delete_hour_item"><i class="fa fa-close"></i></span>
					</div>
				<?php
			}
			?>
		  </div>
		</div>
		<?php /*<input type='hidden' id='hour_value_element' value='<?php echo $value; ?>' name='<?php echo $args['id']; ?>'> */ ?>
	  </div>
	  <?php
	}
	
	
	
	/*
	*FORM
	*/
     
	 
    public static function wpdevart_form_select($args,$value) {
	  ?>
	  <div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="section-title-txt"><?php echo esc_html($args['label']); ?></span><span class="wpdevart-required"><?php if(isset($value['required']) && $value['required'] == 'on') echo "*"; ?></span>
			  </div>
			  <div class="wpdevart-item-elem-container element-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
				<select id="<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>" disabled="disabled">
				<?php foreach ($args['valid_options'] as $key => $valid_option) { ?>
					<option value='<?php echo esc_attr($key); ?>' <?php echo selected($value,$key); ?>><?php echo esc_html($valid_option); ?></option>
				<?php  } ?>
				</select>
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i>
				</div>
				<div class="delete-form-fild"><i class="fa fa-close"></i>
				</div>
				<div class="open-form-fild-options"><i class="fa fa-chevron-down" aria-hidden="true"></i>
				</div>
			  </div>
		  </div>
		  <div class="form-fild-options">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[type]' value="<?php echo esc_html($args['type']); ?>">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[name]' value="<?php echo esc_html($args['name']); ?>">
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Label",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type="text" id="label_<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>[label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>" class="form_label">
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Required",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php echo checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
					<label for='required_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Multiple select",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='form_multi_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[multi]' <?php echo checked(isset($value['multi']) && $value['multi'] == 'on'); ?> >
					<label for='form_multi_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Options",'booking-calendar'); ?>
				<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php esc_html_e('Add one per line','booking-calendar'); ?></span></span>
				</div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<textarea id='form_opt_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[options]'><?php if(isset($value['options'])) echo esc_html(sanitize_textarea_field($value['options'])); ?></textarea>
				</div>
			</div>
		  </div>
	  </div>
	  <?php
	}
	
	 public static function wpdevart_form_countries($args,$value) {
	  ?>
	  <div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="section-title-txt"><?php echo esc_html($args['label']); ?></span><span class="wpdevart-required"><?php if(isset($value['required']) && $value['required'] == 'on') echo "*"; ?></span>
			  </div>
			  <div class="wpdevart-item-elem-container element-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
				<select id="<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>" disabled="disabled">
				<?php foreach ($args['valid_options'] as $key => $valid_option) { ?>
					<option value='<?php echo esc_attr($key); ?>' <?php echo selected($value,$key); ?>><?php echo esc_html($valid_option); ?></option>
				<?php  } ?>
				</select>
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i>
				</div>
				<div class="delete-form-fild"><i class="fa fa-close"></i>
				</div>
				<div class="open-form-fild-options"><i class="fa fa-chevron-down" aria-hidden="true"></i>
				</div>
			  </div>
		  </div>
		  <div class="form-fild-options">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[type]' value="<?php echo esc_html($args['type']); ?>">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[name]' value="<?php echo esc_html($args['name']); ?>">
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Label",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type="text" id="label_<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>[label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>" class="form_label">
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Required",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php echo checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
					<label for='required_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
		  </div>
	  </div>
	  <?php
	}


    public static function wpdevart_form_checkbox($args,$value) {
	  ?>
	   <div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="section-title-txt"><?php echo esc_html($args['label']); ?></span><span class="wpdevart-required"><?php if(isset($value['required']) && $value['required'] == 'on') echo "*"; ?></span>
			  </div>
			  <div class="wpdevart-item-elem-container element-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
				<?php
				if (isset($args['options']) && $args['options']!='') {
					foreach ($args['options'] as $key => $valid_option) { ?>
						<input type='checkbox' id='checkbox_<?php echo esc_attr($key); ?>' value='<?php echo esc_attr($key); ?>' name='<?php echo esc_attr($args['name']).'[]'; ?>' disabled='disabled'><label for='checkbox_<?php echo esc_attr($key); ?>'><?php echo esc_html($valid_option); ?></label>
					<?php }  
				 } else {  ?>
					<input type='checkbox' id='<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>'  disabled='disabled'>
				<?php } ?>
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i>
				</div>
				<div class="delete-form-fild"><i class="fa fa-close"></i>
				</div>
				<div class="open-form-fild-options"><i class="fa fa-chevron-down" aria-hidden="true"></i>
				</div>
			  </div>
		  </div>
			<div class="form-fild-options">
				<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[type]' value="<?php echo esc_html($args['type']); ?>">
				<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[name]' value="<?php echo esc_html($args['name']); ?>">
			    <div class="wpdevart-item-container div-for-clear">
					<div class="section-title"> <?php echo esc_html__("Label",'booking-calendar'); ?> </div>
					<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type="text" id="label_<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>[label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>" class="form_label">
					</div>
				</div>
			    <div class="wpdevart-item-container div-for-clear">
					<div class="section-title"> <?php echo esc_html__("Required",'booking-calendar'); ?> </div>
					<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php echo checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
					   <label for='required_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
					</div>
				</div>
		    </div>
	  </div>
	  <?php
	}

    public static function wpdevart_form_radio($args,$value) {
	  ?>
	<div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	    <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="section-title-txt"><?php echo esc_html($args['label']); ?></span><span class="wpdevart-required"><?php if(isset($value['required']) && $value['required'] == 'on') echo "*"; ?></span>
			  </div>
			  <div class="wpdevart-item-elem-container element-radio" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
				<?php
				if (isset($args['options']) && $args['options']!='') {
					foreach ($args['options'] as $key => $valid_option) { ?>
						<input type='radio' id='radio_<?php echo esc_attr($key); ?>' value='<?php echo esc_attr($key); ?>' name='<?php echo esc_attr($args['name']); ?>' disabled='disabled'><label for='radio_<?php echo esc_attr($key); ?>'><?php echo esc_html($valid_option); ?></label>
					<?php }  
				} ?>
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i>
				</div>
				<div class="delete-form-fild"><i class="fa fa-close"></i>
				</div>
				<div class="open-form-fild-options"><i class="fa fa-chevron-down" aria-hidden="true"></i>
				</div>
			  </div>
		</div>
		<div class="form-fild-options">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[type]' value="<?php echo esc_html($args['type']); ?>">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[name]' value="<?php echo esc_html($args['name']); ?>">
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Label",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type="text" id="label_<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>[label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>" class="form_label">
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Required",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php echo checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
					   <label for='required_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
		</div>
	</div>
	  <?php
	}


    public static function wpdevart_form_text($args,$value) {
	  ?>
	  <div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title" id="label_<?php echo esc_attr($args['name']); ?>" >
				 <span class="section-title-txt"><?php echo esc_html($args['label']); ?></span><span class="wpdevart-required"><?php if(isset($value['required']) && $value['required'] == 'on') echo "*"; ?></span>
			  </div>
			  <div class="wpdevart-item-elem-container element-radio div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
				<input type="text" id="<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>"  disabled='disabled'>
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i>
				</div>
				<div class="delete-form-fild"><i class="fa fa-close"></i>
				</div>
				<div class="open-form-fild-options"><i class="fa fa-chevron-down" aria-hidden="true"></i>
				</div>
			  </div>
		  </div>
			<div class="form-fild-options">
				<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[type]' value="<?php echo esc_html($args['type']); ?>">
				<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[name]' value="<?php echo esc_html($args['name']); ?>">
			    <div class="wpdevart-item-container div-for-clear">
					<div class="section-title"> <?php echo esc_html__("Label",'booking-calendar'); ?> </div>
					<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type="text" id="label_<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>[label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>"  class="form_label">
					</div>
				</div>
			    <div class="wpdevart-item-container div-for-clear">
					<div class="section-title"> <?php echo esc_html__("Required",'booking-calendar'); ?> </div>
					<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name="<?php echo esc_attr($args['name']); ?>[required]" <?php echo checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
					   <label for='required_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
					</div>
				</div>
			    <div class="wpdevart-item-container div-for-clear red-section">
					<div class="section-title"> <?php echo esc_html__("Is Email",'booking-calendar'); ?> 
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo esc_html__("Use only for Email field",'booking-calendar'); ?></span></span></div>
					<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type='checkbox' id='form_isemail_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[isemail]' <?php echo checked(isset($value['isemail']) && $value['isemail'] == 'on'); ?> >
					   <label for='form_isemail_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
					</div>
				</div>
			    <div class="wpdevart-item-container div-for-clear red-section">
					<div class="section-title"> <?php echo esc_html__("Confirm Email",'booking-calendar'); ?></div>
					<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type='checkbox' id='form_confirm_email_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[confirm_email]' <?php echo checked(isset($value['confirm_email']) && $value['confirm_email'] == 'on'); ?> >
					   <label for='form_confirm_email_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
					</div>
				</div>
			    <div class="wpdevart-item-container div-for-clear">
					<div class="section-title"> <?php echo esc_html__("Is Name",'booking-calendar'); ?></div>
					<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type='checkbox' id='form_isname_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[isname]' <?php echo checked(isset($value['isname']) && $value['isname'] == 'on'); ?> >
					   <label for='form_isname_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
					</div>
				</div>
		    </div>
		  <script>
		  jQuery(document).ready(function () {
				var id = "#form_isemail_<?php echo esc_attr($args["name"]); ?>";
				var enable = "#form_confirm_email_<?php echo esc_attr($args["name"]); ?>";
				if (jQuery(id).prop('checked')) {
					jQuery(enable).closest('.wpdevart-item-container.red-section').slideDown();
				}
				else{
					jQuery(enable).closest('.wpdevart-item-container.red-section').slideUp();
				}
				jQuery(id).on( "click", function() {
				  if (jQuery(id).prop('checked')) {
						jQuery(enable).closest('.wpdevart-item-container.red-section').slideDown();
					}
					else{
						jQuery(enable).closest('.wpdevart-item-container.red-section').slideUp();
					}
				});
		  });
		  </script>
	  </div>
	  <?php
	}

    public static function wpdevart_form_textarea($args,$value) {
	  ?>
	   <div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="section-title-txt"><?php echo esc_html($args['label']); ?></span><span class="wpdevart-required"><?php if(isset($value['required']) && $value['required'] == 'on') echo "*"; ?></span>
			  </div>
			  <div class="wpdevart-item-elem-container element-radio" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
				<textarea id="<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>" disabled='disabled'></textarea>
				
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i>
				</div>
				<div class="delete-form-fild"><i class="fa fa-close"></i>
				</div>
				<div class="open-form-fild-options"><i class="fa fa-chevron-down" aria-hidden="true"></i>
				</div>
			  </div>
		  </div>
		  <div class="form-fild-options">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[type]' value="<?php echo esc_html($args['type']); ?>">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[name]' value="<?php echo esc_html($args['name']); ?>">
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Label",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type="text" id="label_<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>[label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>" class="form_label">
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Required",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php echo checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
					<label for='required_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
		  </div>
	  </div>
	  <?php
	}

    public static function wpdevart_form_recapthcha($args,$value) {
	  ?>
	   <div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="section-title-txt"><?php echo esc_html($args['label']); ?></span><span class="wpdevart-required">*</span>
			  </div>
			  <div class="wpdevart-item-elem-container element-radio" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i>
				</div>
				<div class="delete-form-fild"><i class="fa fa-close"></i>
				</div>
				<div class="open-form-fild-options"><i class="fa fa-chevron-down" aria-hidden="true"></i>
				</div>
			  </div>
		  </div>
		  <div class="form-fild-options">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[type]' value="<?php echo esc_html($args['type']); ?>">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[name]' value="<?php echo esc_html($args['name']); ?>">
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Label",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type="text" id="label_<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>[label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>" class="form_label">
				</div>
			</div>
		  </div>
	  </div>
	  <?php
	}
	
	public static function wpdevart_form_upload($args,$value) {
	  ?>
	   <div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="section-title-txt"><?php echo esc_html($args['label']); ?></span><span class="wpdevart-required"><?php if(isset($value['required']) && $value['required'] == 'on') echo "*"; ?></span>
			  </div>
			  <div class="wpdevart-item-elem-container element-radio" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
				<input type="file" id="<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>" disabled='disabled'>
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i>
				</div>
				<div class="delete-form-fild"><i class="fa fa-close"></i>
				</div>
				<div class="open-form-fild-options"><i class="fa fa-chevron-down" aria-hidden="true"></i>
				</div>
			  </div>
		  </div>
		  <div class="form-fild-options">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[type]' value="<?php echo esc_html($args['type']); ?>">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[name]' value="<?php echo esc_html($args['name']); ?>">
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Label",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type="text" id="label_<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>[label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>" class="form_label">
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Required",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php echo checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
					<label for='required_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php esc_html_e("Allowed File Types",'booking-calendar'); ?> 
				<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo esc_html__("Choose the file types that you want to allow users for submitting in form.",'booking-calendar'); ?></span></span>
				</div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<textarea id='form_opt_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[extensions]'><?php echo (isset($value['extensions']))? esc_html($value['extensions']) : "png,jpg,jpeg,gif,doc,xls,xlsx"; ?></textarea>
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php esc_html_e("Allowed maximum size(KB)",'booking-calendar'); ?>
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo esc_html__("Type the allowed maximum size for uploading files(KB).",'booking-calendar'); ?></span></span>
				</div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='text' id='max_size_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[max_size]' value="<?php echo (isset($value['max_size']))? esc_html($value['max_size']) : 20000; ?>">
				</div>
			</div>
		  </div>
	  </div>
	  <?php
	}
	
    public static function wpdevart_extras_field($args,$value = "") {
       if(isset($value["items"]) && is_array($value["items"])) {
		   $last_element = end($value["items"]);
		   $max_id = str_replace('field_item', '', $last_element['name']);
	   } else {
		   $max_id = 3;
	   }	 
	   
	  ?>
	   <div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="section-title-txt"><?php if(isset($args['label'])) echo esc_html($args['label']); ?>
			  </div>
			  <div class="wpdevart-item-elem-container element-radio" id="wpdevart_wrap_<?php if(isset($args['name'])) echo esc_attr($args['name']); ?>">
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i>
				</div>
				<div class="delete-form-fild"><i class="fa fa-close"></i>
				</div>
				<div class="open-form-fild-options"><i class="fa fa-chevron-down" aria-hidden="true"></i>
				</div>
			  </div>
		  </div>
		  <div class="form-fild-options">
			<input type="hidden" name='<?php echo esc_attr($args['name']); ?>[name]' value="<?php echo esc_html($args['name']); ?>">
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Label",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type="text" id="label_<?php echo esc_attr($args['name']); ?>" name="<?php echo esc_attr($args['name']); ?>[label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>" class="form_label">
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Regardless of counting days",'booking-calendar'); ?> 
				<?php echo WPDEVART_PRO == "free" ? "<span class='pro_feature' data-pro='" . esc_attr(WPDEVART_PRO)  . "'>(Pro)</span>" : ""; ?>
				</div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='independent_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[independent]' <?php echo checked(isset($value['independent']) && $value['independent'] == 'on'); ?> <?php echo WPDEVART_PRO == "free" ? "class='pro-field'" : ""; ?>>
			        <label for='independent_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Regardless of Item count",'booking-calendar'); ?> 
				<?php echo WPDEVART_PRO == "free" ? "<span class='pro_feature' data-pro='" . esc_attr(WPDEVART_PRO)  . "'>(Pro)</span>" : ""; ?>
				</div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='independent_counts_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[independent_counts]' <?php echo checked(isset($value['independent_counts']) && $value['independent_counts'] == 'on'); ?> <?php echo WPDEVART_PRO == "free" ? "class='pro-field'" : ""; ?>>
			        <label for='independent_counts_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title div-for-clear"><span class="extra-items"> <?php echo esc_html__("Items",'booking-calendar'); ?></span>
					<div class="add_extra_field_item" data-max="<?php echo esc_attr($max_id); ?>" data-field="<?php echo esc_attr($args['name']); ?>"></div>
				</div>
				<div class="wpdevart-item-elem-container div-for-clear" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					
					<div class="wpdevart-extra-items-container">
						<ul class="extra-items-labels div-for-clear">
							<li>Label</li>
							<li>Operation</li>
							<li>Price type</li>
							<li>Price/Percent</li>
						</ul>
						<?php if(isset($args["items"]) && count($args["items"])) { ?>
							<ul class="wpdevart-extra-item-container div-for-clear">
							<?php foreach($args["items"] as $key=>$item) {
								if(isset($value['items'][''.$key.''])) {
									$val = $value['items'][''.$key.''];
								} else {
									$val = 0;
								}
								self::wpdevart_extras_field_item($args['name'],$item,$val);
							 } ?>
							</ul> 
						<?php } ?>
						<?php if(WPDEVART_PRO == "free") : ?>
						<ul class="pro-feature extra-items-labels div-for-clear">
							<li></li>
							<li><span class="pro_feature">(Pro)</span></li>
							<li><span class="pro_feature">(Pro)</span></li>
							<li><span class="pro_feature"></span></li>
						</ul>
						<?php endif; ?>
					</div>
				</div>
			</div>
		  </div>
	  </div>
	  <?php
	}
	
	public static function wpdevart_redirect($url){
		$url = esc_url_raw( html_entity_decode( $url ) ); ?>
			<script>
				window.location = <?php echo wp_json_encode( $url ); ?>;
			</script>	
		<?php exit();
	}
	
		
    public static function wpdevart_extras_field_item($name,$args,$value=0) {
	  ?>
		<li> 
			<div class="wpdevart-extra-item  div-for-clear">
				<input type="hidden" name="<?php echo esc_attr($name); ?>[items][<?php echo esc_attr($args["name"]); ?>][name]" value="<?php echo (isset($args["name"]))? esc_html($args["name"]) : ""; ?>">
				<input type="text" name="<?php echo esc_attr($name); ?>[items][<?php echo esc_attr($args["name"]); ?>][label]" value="<?php if(isset($value['label'])) echo esc_html($value['label']); ?>">
				<select name="<?php echo esc_attr($name); ?>[items][<?php echo esc_attr($args["name"]); ?>][operation]" <?php echo WPDEVART_PRO == "free" ? "class='pro-field'" : ""; ?>>
					<option value="+" <?php selected(isset($value["operation"]) && $value["operation"]=="+"); ?>>+</option>
					<option value="-" <?php selected(isset($value["operation"]) && $value["operation"]=="-"); ?>>-</option>
				</select>
				<select name="<?php echo esc_attr($name); ?>[items][<?php echo esc_attr($args["name"]); ?>][price_type]" <?php echo WPDEVART_PRO == "free" ? "class='pro-field'" : ""; ?>>
					<option value="price" <?php selected(isset($value["price_type"]) && $value["price_type"]=="price"); ?>>Price</option>
					<option value="percent" <?php selected(isset($value["price_type"]) && $value["price_type"]=="percent"); ?>>Percent</option>
				</select>
				<input type="text" name="<?php echo esc_attr($name); ?>[items][<?php echo esc_attr($args["name"]); ?>][price_percent]" value="<?php if(isset($value['price_percent'])) echo esc_html($value['price_percent']); ?>">
				<div class="drag-form-fild"><i class="fa fa-arrows-v" ></i></div>
				<div class="delete-extra-fild"><i class="fa fa-close"></i></div>
			</div>
		</li>
	  <?php
	}
	
	public static function items_nav($wpdevart_page,$items_count,$form_id){ ?>   
        <script type="text/javascript">
			function get_page(x,y) {
				var items_county=<?php if($items_count){ if($items_count%20){ echo (int) (($items_count-$items_count%20)/20+1);} else echo (int) (($items_count-$items_count%20)/20);} else echo 1;?>;
				switch(y) {
					case 1:
						if(x >= items_county) {
							jQuery(".wpdevart_page").val(items_county);
						} else {
							jQuery(".wpdevart_page").val(x+1);
						}
					    break;
					case 2:
						jQuery(".wpdevart_page").val(items_county);
						break;
					case -1:
						if(x == 1) {
							jQuery(".wpdevart_page").val(1);
						} else {
							jQuery(".wpdevart_page").val(x-1);
						}
					    break;
					case -2:
					    jQuery(".wpdevart_page").val(1);
					    break;
					default:
					    jQuery(".wpdevart_page").val(1);
				}	
				jQuery("#<?php echo esc_js($form_id); ?>").submit();	
			 }
		</script>
		<div class="tablenav top">
			<div class="tablenav-pages">
				<span class="displaying-num"><?php echo esc_html($items_count); ?> items</span>
				<?php 
				if($items_count > 20) {
					$first = "first-page tablenav-pages-navspan button";
					$prev = "prev-page tablenav-pages-navspan button";
					$next = "next-page tablenav-pages-navspan button";
					$last = "last-page tablenav-pages-navspan button";
					if($wpdevart_page==1) {
						$first = "tablenav-pages-navspan button first-page disabled";
						$prev = "tablenav-pages-navspan button prev-page disabled";
						$next = "tablenav-pages-navspan button next-page";
						$last = "tablenav-pages-navspan button last-page"; 
					}
					if($wpdevart_page>=(1+($items_count-$items_count%20)/20) ) {
						$first = "tablenav-pages-navspan button first-page ";
						$prev = "tablenav-pages-navspan button prev-page";
						$next = "tablenav-pages-navspan button next-page disabled";
						$last = "tablenav-pages-navspan button last-page disabled"; 
					} ?>     
					<span class="pagination-links">
						<a class="<?php echo esc_attr($first); ?>" href="javascript:get_page(<?php echo (int) $wpdevart_page; ?>,-2);">«</a>
						<a class="<?php echo esc_attr($prev); ?>" href="javascript:get_page(<?php echo (int) $wpdevart_page; ?>,-1);">‹</a>
						<span class="paging-input">
						<span class="total-pages"><?php echo (int) $wpdevart_page; ?></span>
						of <span class="total-pages">
						<?php echo (int) (($items_count-$items_count%20)/20+1); ?>
						</span>
						</span>
						<a class="<?php echo esc_attr($next); ?>" href="javascript:get_page(<?php echo (int) $wpdevart_page; ?>,1);">›</a>
						<a class="<?php echo esc_attr($last); ?>" href="javascript:get_page(<?php echo (int) $wpdevart_page; ?>,2);">»</a>
					</span>
				<?php } ?>
			</div>
	    </div >
		<input type="hidden" class="wpdevart_page" name="wpdevart_page" value="<?php echo (isset($_POST['wpdevart_page']))? esc_attr(sanitize_text_field(wp_unslash($_POST['wpdevart_page']))): 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only: only echoes back the current list page number for the pagination form; no state change. ?>"  />
		<?php
	
	}
	
	private function text_for_tr($options) {
		$for_tr = array(
			"for_available" => "available",
			"for_booked" => "Booked",
			"for_unavailable" => "Unavailable",
			"for_check_in" => "Check in",
			"for_check_out" => "Check out",
			"for_night_count" => "Number of nights",
			"for_date" => "Date",
			"for_no_hour" => "No hour available.",
			"for_start_hour" => "Start hour",
			"for_end_hour" => "End hour",
			"for_hour" => "Hour",
			"for_item_count" => "Item count",
			"for_termscond" => "I accept to agree to the Terms & Conditions.",
			"for_reservation" => "Reservation",
			"for_select_days" => "Please select the days from calendar.",
			"for_price" => "Price",
			"for_total" => "Total",
			"for_submit_button" => "Book Now",
			"for_request_successfully_sent" => "Your request has been successfully sent. Please wait for approval.",
			"for_request_successfully_received" => "Your request has been successfully received. We are waiting you!",
			"for_error_single" => "There are no services available for this day.",
			"for_night" => "You must select at least two days",
			"for_min" => "You must select at least [min] days",
			"for_max" => "You must select  more than [max] days",
			"for_min_hour" => "You must select at least [min] hour",
			"for_max_hour" => "You must select  more than [max] hour",
			"for_capcha" => "Was not verified by recaptcha",
			"for_error_multi" => "There are no services available for the period you selected.",
			"for_notify_admin_on_book" => "Email on book to administrator doesn't send",
			"for_notify_admin_on_approved" => "Email on approved to administrator doesn't send",
			"for_notify_user_on_book" => "Email on book to user doesn't send",
			"for_notify_user_on_approved" => "Email on approved to user doesn't send",
			"for_notify_user_canceled" => "Email on canceled to user doesn't send",
			"for_notify_user_deleted" => "Email on delete to user doesn't send",
			"for_pay_in_cash" => "Pay in cash",
			"for_paypal" => "Pay with PayPal",
			"for_shipping_info" => "Same as billing info"
		);
		
		foreach($for_tr as $key => $for) {
			if(isset($options['use_mo']) && $options['use_mo'] == "on") {
				$for_trarray[$key] = __($for,'booking-calendar'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- $for is one of the fixed default texts listed above; each literal is registered for translation in includes/textfortr.php.
			} elseif(isset($options[$key])){
				$for_trarray[$key] = self::translated_text($options[$key]);
			} else {
				$for_trarray[$key] = __($for,'booking-calendar'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- $for is one of the fixed default texts listed above; each literal is registered for translation in includes/textfortr.php.
			}
		}
		
		return $for_trarray;
	}

	public function send_mail($data, $from, $options, $type = '') {
		if(file_exists(ABSPATH . WPINC . '/PHPMailer/PHPMailer.php')){
			require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
			require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
		}else{
			require_once ABSPATH . WPINC . '/class-phpmailer.php';
		}
		$for_trarray = $this->text_for_tr($options);
		$sale_percent_html = "";
		$hour_html = "";
		$admin_email_types = array();
		$user_email_types = array();
		$admin_error_types = array();
		$user_error_types = array();
		$countries = self::get_countries();
		$site_url = site_url();
		$moderate_link = admin_url() . "admin.php?page=wpdevart-reservations";
		$form_data = $this->get_form_data($data['form'], $data['calendar_id']);
        $extras_data = $this->get_extra_data($data['extras'], $data['calendar_id'], $data['price']);
		$cur_pos = (isset($options['currency_pos']) && $options['currency_pos'] == "before") ? "before" : "after";
		$currency = $data['currency'];
		/* numbers only: values stored by older versions may not be numeric */
		$data['sale_percent'] = isset($data['sale_percent']) && is_numeric($data['sale_percent']) ? $data['sale_percent'] : '';
		if(!empty($data['sale_percent'])){
			if($data['sale_type'] == "percent"){
				$sale_percent_value = (floatval($data['sale_percent']) != 100) ? ((floatval($data['total_price']) * 100) / (100 - floatval($data['sale_percent']))) : $data['price'];
				$sale_percent_html = (($cur_pos == "before" ? $currency : '') . $sale_percent_value . ($cur_pos == "after" ? $currency : '')) . " - " . $data['sale_percent'] . "% = ";
			} else {
				$sale_percent_value = floatval($data['total_price']) + floatval($data['sale_percent']);
				$sale_percent_html = (($cur_pos == "before" ? $currency : '') . $sale_percent_value . ($cur_pos == "after"  ? $currency : '')) . " - " . ($cur_pos == "before" ? $currency : '') . $data['sale_percent'] . ($cur_pos == "after" ? $currency : '') ." = ";
			}
		}
		if($data['check_in']) {
			$check_in = gmdate($options["date_format"], strtotime($data['check_in']));
			$check_out = gmdate($options["date_format"], strtotime($data['check_out']));
			$res_day = $check_in. "-" .$check_out;
		} else {
			$res_day = gmdate($options["date_format"], strtotime($data['single_day']));
		}
		$hide_price = (isset($options['hide_price']) && $options['hide_price'] == "on") ? true : false;
		if(isset($data['start_hour']) && $data['start_hour'] != ""){
			$hour_html = $data['start_hour'];
		}
		if(isset($data['end_hour']) && $data['end_hour'] != ""){
			$hour_html = $hour_html." - ".$data['end_hour'];
		}
		if($hour_html != ""){
			$hour_html = "<tr><td style='padding: 4px 7px;'>".$for_trarray["for_hour"]."</td> <td  style='padding: 4px 7px;'>".$hour_html.'</td></tr>';
		}
		$res_info = "<table border='1' style='border-collapse:collapse;min-width: 360px;border-color: #c6c6c6;'>
						<caption style='text-align:left;'>".__('Details','booking-calendar')."</caption>
						<tr><td style='padding: 4px 7px;'>".__('Reservation dates','booking-calendar')."</td><td style='padding: 4px 7px;'>".$res_day."</td></tr>".$hour_html."
						<tr><td style='padding: 4px 7px;'>".$for_trarray["for_item_count"]."</td><td style='padding: 4px 7px;'>".$data['count_item']."</td></tr>";
		if($data['price'] != "NaN" && !$hide_price){				
			$res_info .= "<tr><td style='padding: 4px 7px;'>".$for_trarray["for_price"]."</td> <td style='padding: 4px 7px;'>".($cur_pos == "before" ? esc_html($currency) : '') . $data['price'] . ($cur_pos == "after" ? esc_html($currency) : '')."</td></tr>";
		}
		if($data['total_price'] != "NaN" && !$hide_price){
			$res_info .= "<tr><td style='padding: 4px 7px;'>".$for_trarray["for_total"]."</td> <td style='padding: 4px 7px;'>".$sale_percent_html . ($cur_pos == "before" ? esc_html($currency) : '') . $data['total_price'] . ($cur_pos == "after" ? esc_html($currency) : '')."</td></tr>";
		}
		$res_info .= "</table>";
		$form = "";
		$extras = "";		
		if(count($form_data)) {
			$form .= "<table border='1' style='border-collapse:collapse;min-width: 360px;border-color: #c6c6c6;'>";
			$form .= "<caption style='text-align:left;'>".__('Contact Information','booking-calendar')."</caption>";
			foreach($form_data as $form_fild_data) {
				if($form_fild_data['type'] == 'countries' && trim($form_fild_data['value']) != "") {
					$form .= "<tr><td style='padding: 4px 7px;'>". self::translated_text($form_fild_data["label"],$data['lang']) ."</td> <td style='padding: 4px 7px;'>". esc_html( isset( $countries[$form_fild_data["value"]] ) ? $countries[$form_fild_data["value"]] : '' ) ."</td></tr>";
				}else {
					$form .= "<tr><td style='padding: 4px 7px;'>". self::translated_text($form_fild_data["label"],$data['lang']) ."</td> <td style='padding: 4px 7px;'>". esc_html( $form_fild_data["value"] ) ."</td></tr>";
				}
			}
			$form .= "</table>";
		}	
		if(count($extras_data)) {
			$extras .= "<table border='1' style='border-collapse:collapse;min-width: 360px;border-color: #c6c6c6;'>";
			$extras .= "<caption style='text-align:left;'>".__('Extra Information','booking-calendar')."</caption>";
			foreach($extras_data as $extra_data) {
				$extras .= "<tr><td colspan='2' style='padding: 4px 7px;'>".self::translated_text($extra_data["group_label"],$data['lang'])."</td></tr>";
				$extras .= "<tr><td style='padding: 4px 7px;'>". self::translated_text($extra_data["label"],$data['lang']) ."</td>"; 
				$extras .= "<td style='padding: 4px 7px;'>";
				if($extra_data["price_type"] == "percent") {
					$extras .= "<span class='price-percent'>".$extra_data["operation"].$extra_data["price_percent"]."%</span>";
					$extras .= "<span class='price'>".$extra_data["operation"] . ($cur_pos == "before" ? esc_html($currency) : '') . $extra_data["price"] . ($cur_pos == "after" ? esc_html($currency) : '')."</span></td></tr>";
				} else {
					$extras .= "<span class='price'>".$extra_data["operation"] .($cur_pos == "before" ? esc_html($currency) : '') . $extra_data["price"] . ($cur_pos == "after" ? esc_html($currency) : '')."</span></td></tr>";
				}
				
			}
			$extras .= "<tr><td style='padding: 4px 7px;'>" . __('Price change','booking-calendar')."</td><td style='padding: 4px 7px;'>".(($data['extras_price'] < 0)? "" : "+").($cur_pos == "before" ? esc_html($currency) : '') . $data['extras_price'] . ($cur_pos == "after" ? esc_html($currency) : '')."</td></tr>";
			$extras .= "</table>";
		}
		if ($from == 'book') {
			if(isset($options['notify_admin_on_book']) && $options['notify_admin_on_book'] == "on") {
				$admin_email_types[] = 'notify_admin_on_book';
			}
			if(isset($options['notify_user_on_book']) && $options['notify_user_on_book'] == "on") {
				$user_email_types[] = 'notify_user_on_book';
			}
			if(isset($options['enable_instant_approval']) && $options['enable_instant_approval'] == "on") {
				if(isset($options['notify_admin_on_approved']) && $options['notify_admin_on_approved'] == "on") {
					$admin_email_types[] = 'notify_admin_on_approved';
				}
				if(isset($options['notify_user_on_approved']) && $options['notify_user_on_approved'] == "on") {
					$user_email_types[] = 'notify_user_on_approved';
				}
			}	
		} elseif ($from == 'reservation') {
			if(isset($options['notify_admin_on_book']) && $options['notify_admin_on_book'] == "on" && $type == "book") {
				$admin_email_types[] = 'notify_admin_on_book';
			}
			if(isset($options['notify_admin_on_approved']) && $options['notify_admin_on_approved'] == "on" && $type == "approved") {
				$admin_email_types[] = 'notify_admin_on_approved';
			}		
			
			if(isset($options['notify_user_on_book']) && $options['notify_user_on_book'] == "on" && $type == "book") {
				$user_email_types[] = 'notify_user_on_book';
			}
			if(isset($options['notify_user_on_approved']) && $options['notify_user_on_approved'] == "on" && $type == "approved") {
				$user_email_types[] = 'notify_user_on_approved';
			}
			if(isset($options['notify_user_canceled']) && $options['notify_user_canceled'] == "on" && $type == "canceled") {
				$user_email_types[] = 'notify_user_canceled';
			}
			if(isset($options['notify_user_deleted']) && $options['notify_user_deleted'] == "on" && ($type == "deleted" ||  $type == "rejected")) {
				$user_email_types[] = 'notify_user_deleted';
			}
		} elseif ($from == 'payment') {
			if(isset($options['notify_admin_paypal']) && $options['notify_admin_paypal'] == "on" && $type == "completed") {
				$admin_email_types[] = 'notify_admin_paypal';
			}
			if(isset($options['notify_user_paypal']) && $options['notify_user_paypal'] == "on" && $type == "completed") {
				$user_email_types[] = 'notify_user_paypal';
			}
			if(isset($options['notify_user_paypal_failed']) && $options['notify_user_paypal_failed'] == "on" && $type == "failed") {
				$user_email_types[] = 'notify_user_paypal_failed';
			}
		}
		
		
		/*Attachment*/
		$attachments = ($from == 'book') ? $data['files'] : array();
		
		/*Email to admin*/
		if(count($admin_email_types)) {	
			foreach($admin_email_types as $admin_email_type) {
				$to = "";
				$from = "";
				$fromname = "";
				$subject = "";
				$content = "";
				if(isset($options[$admin_email_type.'_to']) && $options[$admin_email_type.'_to'] != "") {
					$to = stripslashes($options[$admin_email_type.'_to']);
				}
				if(isset($options[$admin_email_type.'_fromname']) && $options[$admin_email_type.'_fromname'] != "") {
					$fromname = stripslashes(self::translated_text($options[$admin_email_type.'_fromname'],$data['lang']));
				}
				if(isset($options[$admin_email_type.'_subject']) && $options[$admin_email_type.'_subject'] != "") {
					$subject = self::translated_text($options[$admin_email_type.'_subject'],$data['lang']);
				}
				if(isset($options[$admin_email_type.'_content']) && $options[$admin_email_type.'_content'] != "") {
					$content = stripslashes(self::translated_text($options[$admin_email_type.'_content'],$data['lang']));
					$content = str_replace("[calendartitle]", $this->get_calendar_title($data['calendar_id']), $content);
					$content = str_replace("[details]", $res_info, $content);
					$content = str_replace("[siteurl]", $site_url, $content);
					$content = str_replace("[moderatelink]", $moderate_link, $content);
					$content = str_replace("[form]", $form, $content);
					$content = str_replace("[extras]", $extras, $content);
					$content = str_replace("[totalprice]", $data['total_price'], $content);
					$content = str_replace("[ID]", $data["id"], $content);
					$mail_content = "<div class='wpdevart_email' style='text-align: center;color:".((isset($options['mail_color']) && $options['mail_color'] != "") ? $options['mail_color'] : "#5A5A5A")." !important;background-color:".((isset($options['mail_bg']) && $options['mail_bg'] != "") ? $options['mail_bg'] : "#e8e8f7")." !important;line-height: 1.5;font-size: 15px;'>";
					if(isset($options['mail_header_img']) && $options['mail_header_img'] != ""){
						$mail_content .= "<img src='".esc_url($options['mail_header_img'])."' style='max-width:670px;margin:20px auto 0;'>";
					}
					$mail_content .= "<div style='width: 670px;margin: 0 auto;padding: 15px;background-color:" .((isset($options['mail_content_bg']) && $options['mail_content_bg'] != "") ? $options['mail_content_bg'] : "#e8e8f7")." !important;'>".$content."</div>";
					if(isset($options['mail_footer_text']) && $options['mail_footer_text'] != ""){
						$mail_content .= "<p style='color:" .((isset($options['mail_footer_text_color']) && $options['mail_footer_text_color'] != "") ? $options['mail_footer_text_color'] : "#a7a7a7")." !important;padding: 10px 0; font-size: 13px;'>".$options['mail_footer_text']."</p>";
					}
					$mail_content .= "</div>";
				}
				
				if(isset($options[$admin_email_type.'_from']) && $options[$admin_email_type.'_from'] != "") {
					if(isset($options['use_phpmailer']) && $options['use_phpmailer'] == "on"){
						if(trim($options[$admin_email_type.'_from']) == "[useremail]") {
							$from = $data['email'];
						} else {
							$from = $options[$admin_email_type.'_from'];
						}
					} else {
						if(trim($options[$admin_email_type.'_from']) == "[useremail]") {
							$from = "From: '" . $fromname . "' <" . $data['email'] . ">" . "\r\n";
						} else {
							$from = "From: '" . $fromname . "' <" . stripslashes($options[$admin_email_type.'_from']) . ">" . "\r\n";
						}
					}
				}
				
				
				if(isset($options['use_phpmailer']) && $options['use_phpmailer'] == "on"){
					if(file_exists(ABSPATH . WPINC . '/PHPMailer/PHPMailer.php')){
						$mail_to_send = new \PHPMailer\PHPMailer\PHPMailer();
					}else{
						$mail_to_send = new PHPMailer();
					}
					$mail_to_send->CharSet  = get_option('blog_charset');
					$mail_to_send->FromName = $fromname;
					$mail_to_send->From     = $from;
					$mail_to_send->Subject  = wp_strip_all_tags($subject );
					$mail_to_send->Body 	= $mail_content ;
					if(!$mail_to_send->Body) {	
						$mail_to_send->Body = $mail_to_send->FromName ." sent you this email";
					}
					if(count($attachments)){
						foreach($attachments as $attachment){
							$mail_to_send->AddAttachment($attachment);
						}
					}
					$mail_to_send->AltBody = wp_strip_all_tags($content);
					$mail_to_send->IsHTML(true);
					$to_arr = explode(",", $to);
					foreach($to_arr as $mail){
						$mail_to_send->AddAddress($mail);
					}
					if ($mail_to_send->Send() ) {
						$admin_error_types[$admin_email_type] = true;
					} else {
						$admin_error_types[$admin_email_type] = false;
					}
				} else {
					$headers = "MIME-Version: 1.0\n" . $from . " Content-Type: text/html; charset=\"" . get_option('blog_charset') . "\"\n";
					$admin_error_types[$admin_email_type] = wp_mail($to, $subject, $mail_content, $headers, $attachments);
				}
			}	
		}	
			/*Email to user*/
		if(count($user_email_types)) {	
			foreach($user_email_types as $user_email_type) {	
				$from = "";
				$fromname = "";
				$subject = "";
				$content = "";
				$to = $data['email'];
				if(isset($options[$user_email_type.'_subject']) && $options[$user_email_type.'_subject'] != "") {
					$subject = self::translated_text($options[$user_email_type.'_subject'],$data['lang']);
				}
				if(isset($options[$user_email_type.'_fromname']) && $options[$user_email_type.'_fromname'] != "") {
					$fromname = stripslashes(self::translated_text($options[$user_email_type.'_fromname'],$data['lang']));
				}
				if(isset($options[$user_email_type.'_content']) && $options[$user_email_type.'_content'] != "") {
					$content = stripslashes(self::translated_text($options[$user_email_type.'_content'],$data['lang']));
					$content = str_replace("[calendartitle]", $this->get_calendar_title($data['calendar_id']), $content);
					$content = str_replace("[details]", $res_info, $content);
					$content = str_replace("[siteurl]", $site_url, $content);
					$content = str_replace("[form]", $form, $content);
					$content = str_replace("[extras]", $extras, $content);
					$content = str_replace("[totalprice]", $data['total_price'], $content);
					$content = str_replace("[ID]", $data["id"], $content);
					$mail_content = "<div class='wpdevart_email' style='text-align: center;color:".((isset($options['mail_color']) && $options['mail_color'] != "") ? $options['mail_color'] : "#5A5A5A")." !important;background-color:".((isset($options['mail_bg']) && $options['mail_bg'] != "") ? $options['mail_bg'] : "#e8e8f7")." !important;line-height: 1.5;font-size: 15px;'>";
					if(isset($options['mail_header_img']) && $options['mail_header_img'] != ""){
						$mail_content .= "<img src='".esc_url($options['mail_header_img'])."' style='max-width:670px;margin:20px auto 0;'>";
					}
					$mail_content .= "<div style='width: 670px;margin: 0 auto;padding: 15px;background-color:" .((isset($options['mail_content_bg']) && $options['mail_content_bg'] != "") ? $options['mail_content_bg'] : "#e8e8f7")." !important;'>".$content."</div>";
					if(isset($options['mail_footer_text']) && $options['mail_footer_text'] != ""){
						$mail_content .= "<p style='color:" .((isset($options['mail_footer_text_color']) && $options['mail_footer_text_color'] != "") ? $options['mail_footer_text_color'] : "#a7a7a7")." !important;padding: 10px 0; font-size: 13px;'>".$options['mail_footer_text']."</p>";
					}
					$mail_content .= "</div>";
				}
				if(isset($options[$user_email_type.'_from']) && $options[$user_email_type.'_from'] != "") {
					if(isset($options['use_phpmailer']) && $options['use_phpmailer'] == "on"){
						$from = $options[$user_email_type.'_from'];
					} else {
						$from = "From: '" . $fromname . "' <" . stripslashes($options[$user_email_type.'_from']) . ">" . "\r\n";
					}
				}
				if(isset($options['use_phpmailer']) && $options['use_phpmailer'] == "on"){
					if(file_exists(ABSPATH . WPINC . '/PHPMailer/PHPMailer.php')){
						$mail_to_send = new \PHPMailer\PHPMailer\PHPMailer();
					}else{
						$mail_to_send = new PHPMailer();
					}
					$mail_to_send->CharSet = 'UTF-8';
					$mail_to_send->FromName = $fromname;
					$mail_to_send->From     = $from;
					$mail_to_send->Subject  = wp_strip_all_tags($subject );
					$mail_to_send->Body 	= $mail_content;
					if(!$mail_to_send->Body) {	
						$mail_to_send->Body = $mail_to_send->FromName ." sent you this email";
					}
					if(count($attachments)){
						foreach($attachments as $attachment){
							$mail_to_send->AddAttachment($attachment);
						}
					}
					$mail_to_send->AltBody = wp_strip_all_tags($content);
					$mail_to_send->IsHTML(true);
					$to_arr = explode(",", $to);
					foreach($to_arr as $mail){
						$mail_to_send->AddAddress($mail);
					}
					if ($mail_to_send->Send() ) {
						$user_error_types[$user_email_type] = true;
					} else {
						$user_error_types[$user_email_type] = false;
					}
				} else {
					$headers = "MIME-Version: 1.0\n" . $from . " Content-Type: text/html; charset=\"" . get_option('blog_charset') . "\"\n";
					$user_error_types[$user_email_type] = wp_mail($to, $subject, $mail_content, $headers, $attachments);
				}
			}
		}	
		$result = array($admin_error_types,$user_error_types);
		return 	$result;
	}
	
	private function get_calendar_title($cal_id) {
		global $wpdb;
		$title = $wpdb->get_var($wpdb->prepare('SELECT title FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
	   
		return $title;
	}
	
	private function get_form_data($form, $cal_id) {
		global $wpdb;
		if($form) {
			$form_value = json_decode($form, true);
			$form_id = $wpdb->get_var($wpdb->prepare('SELECT form_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
			$form_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $form_id));
			$form_info = json_decode($form_info, true);
			if(isset($form_info['apply']) || isset($form_info['save']))	{
				array_shift($form_info);
			}
			foreach($form_info as $key=>$form_fild_info) { 
				if(isset($form_value["wpdevart_".$key])) {
					$form_info[$key]["value"] = $form_value["wpdevart_".$key];
				}
				else {
					$form_info[$key]["value"] = "";
				}
			}
		} else {
			$form_info = array();
		}
		return $form_info;
	} 
	
	private function get_extra_data($extra, $cal_id, $price = false) {
		global $wpdb;
		if($price !== false) {
			$price = $price;
			$extra = $extra;
		} else  {
			$price = $extra["price"];
			$extra = $extra["extras"];
		}
		if($extra) {
			$extras_value = json_decode($extra, true);
			$extra_id = $wpdb->get_var($wpdb->prepare('SELECT extra_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
			$extra_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $extra_id));
			$extra_info = $extra_info?json_decode($extra_info, true):array();
			
			if(isset($extra_info['apply']) || isset($extra_info['save']))	{
				array_shift($extra_info);
			}
			foreach($extras_value as $key=>$extra_value) { 
				if(isset($extra_info[$key])) {
					$extras_value[$key]["group_label"] = $extra_info[$key]["label"];
					if($extra_value['price_type'] == "percent") {
						$extras_value[$key]["price"] = ($price*$extra_value['price_percent'])/100;
					} else {
						$extras_value[$key]["price"] = $extra_value['price_percent'];
					}
				}
				else {
					$extras_value[$key]["group_label"] = "";
				}
			}
		} else {
			$extras_value = array();
		}
		return $extras_value;
	} 
	
 
 public static function get_countries(){
		$countries = array('' => __('Select Country','booking-calendar'),	'AF' => 'Afghanistan',	'AX' => 'Aland Islands',	'AL' => 'Albania',	'DZ' => 'Algeria',	'AS' => 'American Samoa',	'AD' => 'Andorra',	'AO' => 'Angola',	'AI' => 'Anguilla',	'AQ' => 'Antarctica',	'AG' => 'Antigua And Barbuda',	'AR' => 'Argentina',	'AM' => 'Armenia',	'AW' => 'Aruba',	'AU' => 'Australia',	'AT' => 'Austria',	'AZ' => 'Azerbaijan',	'BS' => 'Bahamas',	'BH' => 'Bahrain',	'BD' => 'Bangladesh',	'BB' => 'Barbados',	'BY' => 'Belarus',	'BE' => 'Belgium',	'BZ' => 'Belize',	'BJ' => 'Benin',	'BM' => 'Bermuda',	'BT' => 'Bhutan',	'BO' => 'Bolivia',	'BA' => 'Bosnia And Herzegovina',	'BW' => 'Botswana',	'BV' => 'Bouvet Island',	'BR' => 'Brazil',	'IO' => 'British Indian Ocean Territory',	'BN' => 'Brunei Darussalam',	'BG' => 'Bulgaria',	'BF' => 'Burkina Faso',	'BI' => 'Burundi',	'KH' => 'Cambodia',	'CM' => 'Cameroon',	'CA' => 'Canada',	'CV' => 'Cape Verde',	'KY' => 'Cayman Islands',	'CF' => 'Central African Republic',	'TD' => 'Chad',	'CL' => 'Chile',	'CN' => 'China',	'CX' => 'Christmas Island',	'CC' => 'Cocos (Keeling) Islands',	'CO' => 'Colombia',	'KM' => 'Comoros',	'CG' => 'Congo',	'CD' => 'Congo, Democratic Republic',	'CK' => 'Cook Islands',	'CR' => 'Costa Rica',	'CI' => 'Cote D\'Ivoire',	'HR' => 'Croatia',	'CU' => 'Cuba',	'CY' => 'Cyprus',	'CZ' => 'Czech Republic',	'DK' => 'Denmark',	'DJ' => 'Djibouti',	'DM' => 'Dominica',	'DO' => 'Dominican Republic',	'EC' => 'Ecuador',	'EG' => 'Egypt',	'SV' => 'El Salvador',	'GQ' => 'Equatorial Guinea',	'ER' => 'Eritrea',	'EE' => 'Estonia',	'ET' => 'Ethiopia',	'FK' => 'Falkland Islands (Malvinas)',	'FO' => 'Faroe Islands',	'FJ' => 'Fiji',	'FI' => 'Finland',	'FR' => 'France',	'GF' => 'French Guiana',	'PF' => 'French Polynesia',	'TF' => 'French Southern Territories',	'GA' => 'Gabon',	'GM' => 'Gambia',	'GE' => 'Georgia',	'DE' => 'Germany',	'GH' => 'Ghana',	'GI' => 'Gibraltar',	'GR' => 'Greece',	'GL' => 'Greenland',	'GD' => 'Grenada',	'GP' => 'Guadeloupe',	'GU' => 'Guam',	'GT' => 'Guatemala',	'GG' => 'Guernsey',	'GN' => 'Guinea',	'GW' => 'Guinea-Bissau',	'GY' => 'Guyana',	'HT' => 'Haiti',	'HM' => 'Heard Island & Mcdonald Islands',	'VA' => 'Holy See (Vatican City State)',	'HN' => 'Honduras',	'HK' => 'Hong Kong',	'HU' => 'Hungary',	'IS' => 'Iceland',	'IN' => 'India',	'ID' => 'Indonesia',	'IR' => 'Iran, Islamic Republic Of',	'IQ' => 'Iraq',	'IE' => 'Ireland',	'IM' => 'Isle Of Man',	'IL' => 'Israel',	'IT' => 'Italy',	'JM' => 'Jamaica',	'JP' => 'Japan',	'JE' => 'Jersey',	'JO' => 'Jordan',	'KZ' => 'Kazakhstan',	'KE' => 'Kenya',	'KI' => 'Kiribati',	'KR' => 'Korea',	'KW' => 'Kuwait',	'KG' => 'Kyrgyzstan',	'LA' => 'Lao People\'s Democratic Republic',	'LV' => 'Latvia',	'LB' => 'Lebanon',	'LS' => 'Lesotho',	'LR' => 'Liberia',	'LY' => 'Libyan Arab Jamahiriya',	'LI' => 'Liechtenstein',	'LT' => 'Lithuania',	'LU' => 'Luxembourg',	'MO' => 'Macao',	'MK' => 'Macedonia',	'MG' => 'Madagascar',	'MW' => 'Malawi',	'MY' => 'Malaysia',	'MV' => 'Maldives',	'ML' => 'Mali',	'MT' => 'Malta',	'MH' => 'Marshall Islands',	'MQ' => 'Martinique',	'MR' => 'Mauritania',	'MU' => 'Mauritius',	'YT' => 'Mayotte',	'MX' => 'Mexico',	'FM' => 'Micronesia, Federated States Of',	'MD' => 'Moldova',	'MC' => 'Monaco',	'MN' => 'Mongolia',	'ME' => 'Montenegro',	'MS' => 'Montserrat',	'MA' => 'Morocco',	'MZ' => 'Mozambique',	'MM' => 'Myanmar',	'NA' => 'Namibia',	'NR' => 'Nauru',	'NP' => 'Nepal',	'NL' => 'Netherlands',	'AN' => 'Netherlands Antilles',	'NC' => 'New Caledonia',	'NZ' => 'New Zealand',	'NI' => 'Nicaragua',	'NE' => 'Niger',	'NG' => 'Nigeria',	'NU' => 'Niue',	'NF' => 'Norfolk Island',	'MP' => 'Northern Mariana Islands',	'NO' => 'Norway',	'OM' => 'Oman',	'PK' => 'Pakistan',	'PW' => 'Palau',	'PS' => 'Palestinian Territory, Occupied',	'PA' => 'Panama',	'PG' => 'Papua New Guinea',	'PY' => 'Paraguay',	'PE' => 'Peru',	'PH' => 'Philippines',	'PN' => 'Pitcairn',	'PL' => 'Poland',	'PT' => 'Portugal',	'PR' => 'Puerto Rico',	'QA' => 'Qatar',	'RE' => 'Reunion',	'RO' => 'Romania',	'RU' => 'Russian Federation',	'RW' => 'Rwanda',	'BL' => 'Saint Barthelemy',	'SH' => 'Saint Helena',	'KN' => 'Saint Kitts And Nevis',	'LC' => 'Saint Lucia',	'MF' => 'Saint Martin',	'PM' => 'Saint Pierre And Miquelon',	'VC' => 'Saint Vincent And Grenadines',	'WS' => 'Samoa',	'SM' => 'San Marino',	'ST' => 'Sao Tome And Principe',	'SA' => 'Saudi Arabia',	'SN' => 'Senegal',	'RS' => 'Serbia',	'SC' => 'Seychelles',	'SL' => 'Sierra Leone',	'SG' => 'Singapore',	'SK' => 'Slovakia',	'SI' => 'Slovenia',	'SB' => 'Solomon Islands',	'SO' => 'Somalia',	'ZA' => 'South Africa',	'GS' => 'South Georgia And Sandwich Isl.',	'ES' => 'Spain',	'LK' => 'Sri Lanka',	'SD' => 'Sudan',	'SR' => 'Suriname',	'SJ' => 'Svalbard And Jan Mayen',	'SZ' => 'Swaziland',	'SE' => 'Sweden',	'CH' => 'Switzerland',	'SY' => 'Syrian Arab Republic',	'TW' => 'Taiwan',	'TJ' => 'Tajikistan',	'TZ' => 'Tanzania',	'TH' => 'Thailand',	'TL' => 'Timor-Leste',	'TG' => 'Togo',	'TK' => 'Tokelau',	'TO' => 'Tonga',	'TT' => 'Trinidad And Tobago',	'TN' => 'Tunisia',	'TR' => 'Turkey',	'TM' => 'Turkmenistan',	'TC' => 'Turks And Caicos Islands',	'TV' => 'Tuvalu',	'UG' => 'Uganda',	'UA' => 'Ukraine',	'AE' => 'United Arab Emirates',	'GB' => 'United Kingdom',	'US' => 'United States',	'UM' => 'United States Outlying Islands',	'UY' => 'Uruguay',	'UZ' => 'Uzbekistan',	'VU' => 'Vanuatu',	'VE' => 'Venezuela',	'VN' => 'Viet Nam',	'VG' => 'Virgin Islands, British',	'VI' => 'Virgin Islands, U.S.',	'WF' => 'Wallis And Futuna',	'EH' => 'Western Sahara',	'YE' => 'Yemen',	'ZM' => 'Zambia',	'ZW' => 'Zimbabwe',);
		return $countries;
	}
}
?>
