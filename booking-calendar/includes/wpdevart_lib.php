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
		if ( 0 === $id || ! self::is_restricted_user( $page ) ) {
			return true;
		}
		if ( $id < 0 ) {
			return false; /* no item has such a number, but another part of the code could read it without the sign */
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

	private static $locks = array();

	/*
	 * One request at a time works on the same thing (for example on the places of a calendar): takes the lock $name or gives it back.
	 * Returns false if another request still has it after $wait seconds, null if this database has no locks.
	 */
	public static function lock( $name, $take, $wait = 10 ) {
		global $wpdb;
		$name = 'wpdevart_' . md5( $wpdb->prefix . DB_NAME . $name );
		if ( ! $take ) {
			if ( isset( self::$locks[ $name ] ) && --self::$locks[ $name ] < 1 ) {
				unset( self::$locks[ $name ] );
				$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
			}
			return true;
		}
		if ( isset( self::$locks[ $name ] ) ) {
			self::$locks[ $name ]++;
			return true;
		}
		if ( self::$locks ) {
			/* an old database has one lock at a time: the second one would open the first */
			$version = (string) $wpdb->get_var( 'SELECT VERSION()' );
			if ( version_compare( $version, stripos( $version, 'mariadb' ) !== false ? '10.0.2' : '5.7.5', '<' ) ) {
				return null;
			}
		}
		$got = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $name, $wait ) );
		if ( '1' === (string) $got ) {
			self::$locks[ $name ] = 1;
			return true;
		}
		/* "0": another request has it. Everything else is no answer of MySQL, for example of the SQLite plugin for WordPress. */
		return '0' === (string) $got ? false : null;
	}

	/* Ids of the calendars of the current user. */
	public static function own_calendar_ids() {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE user_id=%d', get_current_user_id() ) ) );
	}

	/* True if the current user may open or change the reservation $res_id (a reservation belongs to the owner of its calendar). */
	public static function can_edit_reservation( $res_id ) {
		$res_id = (int) $res_id;
		if ( 0 === $res_id || ! self::is_restricted_user( 'calendar_page' ) ) {
			return true;
		}
		if ( $res_id < 0 ) {
			return false;
		}
		global $wpdb;
		$calendar_id = $wpdb->get_var( $wpdb->prepare( 'SELECT calendar_id FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $res_id ) );
		return null === $calendar_id || self::can_edit_reservations_of( (int) $calendar_id );
	}

	/* True if the current user may work with the reservations of a calendar. If the calendar was deleted, they belong to nobody: only users who may work with all calendars open them. */
	public static function can_edit_reservations_of( $calendar_id ) {
		return ! self::is_restricted_user( 'calendar_page' ) || in_array( (int) $calendar_id, self::own_calendar_ids(), true );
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
		/* Global Settings and the E-mail log are for administrators, until another role is chosen on the page User Permissions */
		$capability = $page === 'global_settings_page' ? 'manage_options' : 'publish_pages';
		if ( get_option( 'wpdevart_permissions' ) !== false ) {
			$permissions = get_option( 'wpdevart_permissions' );
			$permissions = json_decode((string) $permissions,true);
			if (is_array($permissions) && !empty($permissions[$page])) {
				$capability = $permissions[$page];
			}
		}
		/* a page can be given to a role of the site (for example a shop manager): administrators still open it */
		if (!in_array($capability, array('manage_options', 'publish_pages', 'publish_posts', 'edit_posts', 'read'), true) && current_user_can('manage_options')) {
			$capability = 'manage_options';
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
					<a target="_blank" rel="noopener" href="<?php echo esc_url(WPDEVART_PLUGIN_URL); ?>" class="wpdevart_upgrade">Upgrade</a>
				</div>
			<?php } ?>
			<a target="_blank" rel="noopener" href="<?php echo esc_url(wpdevart_booking_support_url); ?>" class="wpdevart_support">Have any Questions? Get quick support!</a>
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
			$permissions = json_decode((string) $permissions,true);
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
									$saved_parametrs[sanitize_key($post_mein_key)][sanitize_key($post_items_key)][sanitize_key($key)][sanitize_key($k)]=is_scalar($v) ? sanitize_text_field(stripslashes((string) $v)) : '';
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
						<option value='<?php echo esc_attr($valid_option['code']); ?>' <?php selected($value,$valid_option['code']); ?>><?php echo esc_html($valid_option['name']. ' - ' .$valid_option['simbol']); ?></option>
					<?php  } ?>
					</select>
				<?php } else { ?>
					<select id="<?php echo esc_attr($args['id']); ?>" name="<?php echo esc_attr($args['id']); ?>" <?php echo (isset($args['onchange'])? 'onchange="'.esc_attr($args['onchange']).'"' : '' ); ?> <?php echo self::is_pro($args) ? "class='pro-field'" : ""; ?>>
					<?php
					foreach ($args['valid_options'] as $key => $valid_option) { ?>
						<option value='<?php echo esc_attr($key); ?>' <?php selected($value,$key); ?>><?php echo esc_html($valid_option); ?></option>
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
						<input type='checkbox' id='checkbox_<?php echo esc_attr($key); ?>' value='<?php echo esc_attr($key); ?>' name='<?php echo esc_attr($args['id'].'[]'); ?>' <?php checked(in_array($key,(array) $value)); ?> class='multi-checkbox  <?php echo self::is_pro($args) ? "pro-field" : ""; ?>'><label for='checkbox_<?php echo esc_attr($key); ?>'><?php echo esc_html($valid_option); ?></label>
					<?php }  
				 } else {  ?>
					<input type='checkbox' id='<?php echo esc_attr($args['id']); ?>' name='<?php echo esc_attr($args['id']); ?>' <?php checked($value,'on'); ?> <?php echo self::is_pro($args) ? "class='pro-field'" : ""; ?>>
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
				<input type="text" id="<?php echo esc_attr($args['id']); ?>" name="<?php echo esc_attr($args['id']); ?>" value="<?php if(!is_array($value) && ($value || $value === '0' || !empty($args['zero']))) echo esc_attr(stripslashes((string) $value)); ?>" <?php echo ((isset($args['readonly']) && $args['readonly']==true))? "readonly" : ""; ?> <?php echo (isset($args['width']) && $args['width'])? 'style="width:'.esc_attr($args['width']).'px"': ""; ?> <?php echo self::is_pro($args) ? "class='pro-field' readonly" : ""; ?>>
			  </div>
		  </div>
	  </div>
	  <?php
	}


	/*
	 * A secret key. The saved key never leaves the server: the field shows only its last characters, and an empty field
	 * keeps the saved key (see keep_secrets()).
	 */
	public static function wpdevart_callback_secret($args,$value) {
	  $saved = is_string($value) ? trim($value) : ''; ?>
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
				<input type="password" autocomplete="new-password" id="<?php echo esc_attr($args['id']); ?>" name="<?php echo esc_attr($args['id']); ?>" value="" placeholder="<?php echo esc_attr($saved != '' ? '••••••••' . (strlen($saved) > 12 ? substr($saved, -4) : '') : ''); ?>" <?php echo self::is_pro($args) ? "class='pro-field' readonly" : ""; ?>>
				<?php if($saved != '' && !self::is_pro($args)) { ?>
					<label class="wpdevart-remove-key"><input type="checkbox" name="<?php echo esc_attr($args['id']); ?>_remove" value="1"> <?php esc_html_e('Delete the saved key','booking-calendar'); ?></label>
				<?php } ?>
			  </div>
		  </div>
	  </div>
	  <?php
	}

	/* The settings with secret keys. */
	private static $secrets = array('paypal_secret', 'paypal_sandbox_secret', 'stripe_secret_key', 'stripe_test_secret_key', 'own_paypal_secret', 'own_stripe_secret_key');

	/* An empty field of a secret key keeps the key saved before; the check box next to it deletes the key. */
	public static function keep_secrets($new, $old) {
		foreach(self::$secrets as $key) {
			if(!empty($new[$key . '_remove'])) {
				$new[$key] = '';
			} elseif((!isset($new[$key]) || trim($new[$key]) === '') && !empty($old[$key])) {
				$new[$key] = $old[$key];
			}
			unset($new[$key . '_remove']);
			if(isset($new[$key])) {
				$new[$key] = trim($new[$key]);
			}
		}
		return $new;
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
					<input type='radio' id='radio_<?php echo esc_attr($key); ?>' value='<?php echo esc_attr($key); ?>' name='<?php echo esc_attr($args['id']); ?>' <?php checked($value,$key); ?> <?php echo self::is_pro($args) ? "class='pro-field'" : ""; ?>><label for='radio_<?php echo esc_attr($key); ?>'><?php echo esc_html($valid_option); ?></label>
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

	public static function wpdevart_callback_design($args,$value) {
		wpdevart_bc_Designs::gallery($args,$value);
	}

	public static function wpdevart_callback_design_css($args,$value) {
		wpdevart_bc_Designs::css_field($args,$value);
	}

	public static function wpdevart_callback_design_css_note($args,$value) {
		wpdevart_bc_Designs::css_note();
	}

	public static function wpdevart_callback_site_colors($args,$value) {
		wpdevart_bc_Designs::site_fields($args,$value);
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
	
	
	/* The lines of the price by number of people: number of people and price. */
	/* A list of lines with two numbers, for example "people, from" and "price". $args['columns']: name => label. */
	public static function wpdevart_callback_pairs($args,$value) {
		$names = array_keys($args['columns']);
		$lines = (isset($value[$names[0]]) && is_array($value[$names[0]]) && count($value[$names[0]])) ? $value[$names[0]] : array('', '');
		$class = 'short_input'.(self::is_pro($args) ? ' pro-field' : ''); ?>
	  <div class="wpdevart-item-container div-for-clear">
	    <div class="wpdevart-fild-item-container">
	      <div class="section-title">
		     <span class="wpdevart-title"><?php echo esc_html($args['title']); ?></span>
			 <?php  echo wp_kses_post(self::print_field_pro_message($args)); ?>
			 <span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo wp_kses_post($args['description']); ?></span></span>
		  </div>
		  <div class="wpdevart-item-elem-container" id="wpdevart_wrap_<?php echo esc_attr($args['id']); ?>">
			<div class="wpdevart-pair-head" aria-hidden="true">
				<?php foreach($args['columns'] as $label) { ?>
					<span><?php echo esc_html($label); ?></span>
				<?php } ?>
			</div>
			<?php foreach(array_keys($lines) as $i) { ?>
				<div class="wpdevart-pair-line">
					<?php foreach($args['columns'] as $name => $label) { ?>
						<input type="text" class="<?php echo esc_attr($class); ?>" name="<?php echo esc_attr($args['id'].'['.$name.'][]'); ?>" value="<?php echo esc_attr(isset($value[$name][$i]) ? $value[$name][$i] : ''); ?>" aria-label="<?php echo esc_attr($label); ?>"<?php echo self::is_pro($args) ? ' readonly' : ''; ?>>
					<?php } ?>
					<span class="wpdevart-pair-delete<?php echo self::is_pro($args) ? ' pro-field' : ''; ?>" role="button" tabindex="0" aria-label="<?php esc_attr_e('Delete','booking-calendar'); ?>"><i class="fa fa-close"></i></span>
				</div>
			<?php } ?>
			<span class="add_hour wpdevart-pair-add<?php echo self::is_pro($args) ? ' pro-field' : ''; ?>" role="button" tabindex="0"><?php esc_html_e('Add line','booking-calendar'); ?></span>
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
						<input type='text' class='hour_value short_input' value='<?php echo isset($value['hour_value'][$i]) ? esc_attr(self::hour_name($value['hour_value'][$i])) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[hour_value][]' placeholder="<?php esc_attr_e("Hour","booking-calendar"); ?>">
						<input type='text' class='hour_price short_input' value='<?php echo isset($value['hour_price'][$i]) ? esc_html($value['hour_price'][$i]) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[hour_price][]' placeholder="<?php esc_attr_e("Price","booking-calendar"); ?>">
						<input type='text' class='hours_marked_price short_input' value='<?php echo isset($value['hours_marked_price'][$i]) ? esc_html($value['hours_marked_price'][$i]) : ""; ?>' name='<?php echo esc_attr($args['id']); ?>[hours_marked_price][]' placeholder="<?php esc_attr_e("Marked Price","booking-calendar"); ?>">
						<select name='<?php echo esc_attr($args['id']); ?>[hours_availability][]' class="hours_availability half_input">
						   <option value="available" <?php selected(isset($value['hours_availability'][$i]) && $value['hours_availability'][$i] == "available"); ?>><?php esc_html_e("Available","booking-calendar"); ?></option>
						   <option value="booked" <?php selected(isset($value['hours_availability'][$i]) && $value['hours_availability'][$i] == "booked"); ?>><?php esc_html_e("Booked","booking-calendar"); ?></option>
						   <option value="unavailable" <?php selected(isset($value['hours_availability'][$i]) && $value['hours_availability'][$i] == "unavailable"); ?>><?php esc_html_e("Unavailable","booking-calendar"); ?></option>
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
						<select name='<?php echo esc_attr($args['id']); ?>[hours_availability][]' class="hours_availability half_input">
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
				<?php foreach ((isset($args['options']) ? self::option_lines($args['options']) : array()) as $valid_option) { ?>
					<option><?php echo esc_html($valid_option); ?></option>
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
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
					<label for='required_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Multiple select",'booking-calendar'); ?> </div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='form_multi_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[multi]' <?php checked(isset($value['multi']) && $value['multi'] == 'on'); ?> >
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
				<?php foreach ((isset($args['options']) ? self::option_lines($args['options']) : array()) as $valid_option) { ?>
					<option><?php echo esc_html($valid_option); ?></option>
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
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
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
						<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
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
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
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
						<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name="<?php echo esc_attr($args['name']); ?>[required]" <?php checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
					   <label for='required_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
					</div>
				</div>
			    <div class="wpdevart-item-container div-for-clear red-section">
					<div class="section-title"> <?php echo esc_html__("Is Email",'booking-calendar'); ?> 
					<span class="wpdevart-info-container">?<span class="wpdevart-info"><?php echo esc_html__("Use only for Email field",'booking-calendar'); ?></span></span></div>
					<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type='checkbox' id='form_isemail_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[isemail]' <?php checked(isset($value['isemail']) && $value['isemail'] == 'on'); ?> >
					   <label for='form_isemail_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
					</div>
				</div>
			    <div class="wpdevart-item-container div-for-clear red-section">
					<div class="section-title"> <?php echo esc_html__("Confirm Email",'booking-calendar'); ?></div>
					<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type='checkbox' id='form_confirm_email_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[confirm_email]' <?php checked(isset($value['confirm_email']) && $value['confirm_email'] == 'on'); ?> >
					   <label for='form_confirm_email_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
					</div>
				</div>
			    <div class="wpdevart-item-container div-for-clear">
					<div class="section-title"> <?php echo esc_html__("Is Name",'booking-calendar'); ?></div>
					<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
						<input type='checkbox' id='form_isname_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[isname]' <?php checked(isset($value['isname']) && $value['isname'] == 'on'); ?> >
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
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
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
					<input type='checkbox' id='required_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[required]' <?php checked(isset($value['required']) && $value['required'] == 'on'); ?> class="form_req">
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
		   $max_id = self::max_field_number($value["items"], 'field_item');
	   } else {
		   $max_id = 3;
	   }	 
	   
	  ?>
	   <div class="wpdevart-item-container wpdevart-item-parent-container div-for-clear">
	      <div class="wpdevart-fild-item-container">
			  <div class="section-title">
				 <span class="section-title-txt"><?php if(isset($args['label'])) echo esc_html($args['label']); ?></span>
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
		<?php
			$view = isset($value['view']) ? $value['view'] : '';
			$no_checkboxes = array('pro' => 'extended'); ?>
		<div class="wpdevart-item-container div-for-clear">
			<div class="section-title"> <?php echo esc_html__("Show as",'booking-calendar'); ?> </div>
			<div class="wpdevart-item-elem-container div-for-clear">
				<div class="stylesh-select">
				<select name="<?php echo esc_attr($args['name']); ?>[view]" id="view_<?php echo esc_attr($args['name']); ?>" class="wpdevart-extra-view" aria-label="<?php echo esc_attr__("Show as",'booking-calendar'); ?>">
					<option value="" <?php selected($view, ''); ?>><?php esc_html_e('Drop down list','booking-calendar'); ?></option>
					<option value="buttons" <?php selected($view, 'buttons'); ?>><?php esc_html_e('+ and − buttons','booking-calendar'); ?></option>
					<option value="checkbox" <?php selected($view, 'checkbox'); ?> <?php disabled(self::is_pro($no_checkboxes) && $view !== 'checkbox'); ?>><?php echo esc_html(__('Checkboxes','booking-calendar').(self::is_pro($no_checkboxes) ? ' (Extended)' : '')); ?></option>
				</select>
				</div>
				<?php if(self::is_pro($no_checkboxes) && $view === 'checkbox') { ?>
					<p class="wpdevart-extra-note"><?php esc_html_e('Checkboxes are only in the Extended version. Your visitors see a drop down list that starts with nothing chosen.','booking-calendar'); ?></p>
				<?php } ?>
			</div>
		</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Regardless of counting days",'booking-calendar'); ?> 
				<?php echo WPDEVART_PRO == "free" ? "<span class='pro_feature' data-pro='" . esc_attr(WPDEVART_PRO)  . "'>(Pro)</span>" : ""; ?>
				</div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='independent_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[independent]' <?php checked(isset($value['independent']) && $value['independent'] == 'on'); ?> <?php echo WPDEVART_PRO == "free" ? "class='pro-field'" : ""; ?>>
			        <label for='independent_<?php echo esc_attr($args['name']); ?>' class="label_switch"></label>
				</div>
			</div>
			<div class="wpdevart-item-container div-for-clear">
				<div class="section-title"> <?php echo esc_html__("Regardless of Item count",'booking-calendar'); ?> 
				<?php echo WPDEVART_PRO == "free" ? "<span class='pro_feature' data-pro='" . esc_attr(WPDEVART_PRO)  . "'>(Pro)</span>" : ""; ?>
				</div>
				<div class="wpdevart-item-elem-container div-for-clear stylesh-checkbox" id="wpdevart_wrap_<?php echo esc_attr($args['name']); ?>">
					<input type='checkbox' id='independent_counts_<?php echo esc_attr($args['name']); ?>' name='<?php echo esc_attr($args['name']); ?>[independent_counts]' <?php checked(isset($value['independent_counts']) && $value['independent_counts'] == 'on'); ?> <?php echo WPDEVART_PRO == "free" ? "class='pro-field'" : ""; ?>>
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
						<?php /* the list is always there: the button for a new item adds to it */ ?>
							<ul class="wpdevart-extra-item-container div-for-clear">
							<?php foreach((isset($args["items"]) && is_array($args["items"])) ? $args["items"] : array() as $key=>$item) {
								if(isset($value['items'][''.$key.''])) {
									$val = $value['items'][''.$key.''];
								} else {
									$val = 0;
								}
								self::wpdevart_extras_field_item($args['name'],$item,$val);
							 } ?>
							</ul>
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
	
	/* The days a booking uses. $nights: the check-out day of a stay is not used. */
	public static function booking_days($booking, $nights = false) {
		if (isset($booking['single_day']) && (string) $booking['single_day'] !== '') {
			return array($booking['single_day']);
		}
		$first = isset($booking['check_in']) ? strtotime((string) $booking['check_in']) : false;
		if ($first === false) {
			return array();
		}
		$last = isset($booking['check_out']) ? strtotime((string) $booking['check_out']) : false;
		$count = $last === false ? 0 : (int) round(abs($last - $first) / DAY_IN_SECONDS);
		$days = array();
		for ($i = 0; $i <= $count; $i++) {
			if ($nights && $i == $count) {
				break;
			}
			$days[] = gmdate('Y-m-d', strtotime('+' . $i . ' day', $first));
		}
		return $days;
	}

	/* The data of a calendar day after $change places are added to it, or taken from it ($change below zero). */
	public static function change_day($day_data, $change, $start_hour = '', $end_hour = '') {
		if ((string) $start_hour === '') {
			return self::change_places($day_data, $change);
		}
		$list = isset($day_data['hours']) && is_array($day_data['hours']) ? $day_data['hours'] : array();
		$times = null;
		if ((string) $end_hour !== '' && !isset($list[$end_hour])) {
			/* the last hour was renamed or deleted after the booking: the hours until its time, never the rest of the day */
			$times = wpdevart_bc_Blocked_Days::hour_times(array_merge(array_map('strval', array_keys($list)), array((string) $end_hour)));
		}
		$hours = 0;
		$booked = false;
		foreach ($list as $key => $hour) {
			if ((string) $key === (string) $start_hour) {
				$booked = true;
			} elseif ($booked && $times && (!$times[$key] || !$times[$end_hour] || $times[$key][0] > $times[$end_hour][0])) {
				$booked = false;
			}
			if ($booked) {
				$day_data['hours'][$key] = self::change_places($hour, $change);
				$hours++;
			}
			if ((string) $end_hour === '' || (string) $key === (string) $end_hour) {
				$booked = false;
			}
		}
		return $hours ? self::change_places($day_data, $change * $hours) : $day_data;
	}

	private static function change_places($item, $change) {
		$item['available'] = (isset($item['available']) ? self::places($item['available']) : 0) + $change;
		/* a day or an hour closed by the site owner stays closed */
		if (! isset($item['status']) || $item['status'] !== 'unavailable') {
			if ($change < 0 && $item['available'] <= 0) {
				$item['status'] = 'booked';
			} elseif ($change > 0 && $item['available'] > 0) {
				$item['status'] = 'available';
			}
		}
		return $item;
	}

	/* Takes the places of a booking out of the calendar ($take = true) or gives them back. */
	public static function change_availability($calendar_id, $booking, $take, $nights = false) {
		global $wpdb;
		$count = isset($booking['count_item']) ? intval($booking['count_item']) : 1;
		$start_hour = isset($booking['start_hour']) ? $booking['start_hour'] : '';
		$end_hour = isset($booking['end_hour']) ? $booking['end_hour'] : '';
		self::lock('calendar' . intval($calendar_id), true);
		foreach (self::booking_days($booking, $nights) as $day) {
			$unique_id = intval($calendar_id) . '_' . $day;
			$day_data = json_decode((string) $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_dates WHERE unique_id=%s', $unique_id)), true); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table.
			if (! is_array($day_data)) {
				continue; /* a day that is not in the calendar (for example a closed week day inside a stay) */
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table.
				$wpdb->prefix . 'wpdevart_dates',
				array('data' => json_encode(self::change_day($day_data, $take ? -$count : $count, $start_hour, $end_hour))),
				array('unique_id' => $unique_id),
				array('%s'),
				array('%s')
			);
		}
		self::lock('calendar' . intval($calendar_id), false);
	}

	/* The highest number in the names of the fields ('form_field12' => 12). The last field is not always the newest one: fields can be sorted. */
	public static function max_field_number($fields, $prefix) {
		$max = 0;
		foreach((array) $fields as $field) {
			if(is_array($field) && isset($field['name']) && is_string($field['name'])) {
				$max = max($max, (int) str_replace($prefix, '', $field['name']));
			}
		}
		return $max;
	}

	/* The options of a drop down field, one per line, with the line ends of any system. */
	public static function option_lines($options) {
		if(is_array($options)) {
			return $options;
		}
		return preg_split('/\r\n|\r|\n/', (string) $options);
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
	
	public static function items_nav($wpdevart_page,$items_count,$form_id){
		$pages_count = max(1, (int) ceil((int) $items_count / 20)); ?>   
        <script type="text/javascript">
			function get_page(x,y) {
				var items_county=<?php echo (int) $pages_count; ?>;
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
				<span class="displaying-num"><?php echo esc_html($items_count); ?> <?php esc_html_e('items','booking-calendar'); ?></span>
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
					if($wpdevart_page >= $pages_count) {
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
						<?php echo (int) $pages_count; ?>
						</span>
						</span>
						<a class="<?php echo esc_attr($next); ?>" href="javascript:get_page(<?php echo (int) $wpdevart_page; ?>,1);">›</a>
						<a class="<?php echo esc_attr($last); ?>" href="javascript:get_page(<?php echo (int) $wpdevart_page; ?>,2);">»</a>
					</span>
				<?php } ?>
			</div>
	    </div >
		<input type="hidden" class="wpdevart_page" name="wpdevart_page" value="<?php echo (int) max(1, $wpdevart_page); ?>"  />
		<?php
	
	}
	
	/* The texts for the visitor from "Default Texts" of a theme. */
	public function text_for_tr($options) {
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
			"for_stripe" => "Pay by card",
			"for_bank_transfer" => "Bank transfer",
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

	/* A number typed with a comma, spaces or a percent sign: "12,50" is 12.50, "1,200" and "1 200" are 1200. A text that is no number stays as it is. */
	public static function number($value) {
		$text = is_scalar($value) ? trim((string) $value) : '';
		$number = self::join_thousands(rtrim(rtrim($text, '%')), "\\s'");
		if (preg_match('/^-?[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/', $number)) {
			$number = str_replace(',', '', $number);
		} elseif (preg_match('/^-?(\d+|\d{1,3}(\.\d{3})+),\d+$/', $number)) {
			$number = str_replace(array('.', ','), array('', '.'), $number);
		}
		return is_numeric($number) ? $number : $text;
	}

	/* The price of a day, an hour or an extra for counting: older versions saved "12,50" as it was typed and counted only 12. */
	public static function price_number($price) {
		return (float) self::number($price);
	}

	/* "1 200" and "1'200" are 1200; the spaces can also be fixed or narrow ones. $signs: what can stand between the thousands. */
	private static function join_thousands($text, $signs) {
		return preg_replace('/(?<=\d)(?:[' . $signs . ']|\xC2\xA0|\xE2\x80\xAF|\xE2\x80\x99)(?=\d{3}(?!\d))/', '', $text);
	}

	/*
	 * The free places of a day or an hour as a number. Older versions saved every text: "1,000" is 1000 and "10 rooms" is 10.
	 * A text without a number ("unlimited") is one place.
	 */
	public static function places($value) {
		$text = is_scalar($value) ? trim((string) $value) : '';
		if ($text === '' || is_numeric($text)) {
			return (int) $text;
		}
		return preg_match('/-?\d+/', self::join_thousands($text, "\\s',."), $number) ? (int) $number[0] : 1;
	}

	/* The name of an hour as it is saved with a booking: one line of text without tags and backslashes, at most 60 characters. */
	public static function hour_name($name) {
		return is_scalar($name) ? trim(mb_substr(sanitize_text_field(str_replace('\\', '', (string) $name)), 0, 60)) : '';
	}

	/* The hours of a day with names that can be booked. A name that another hour already has stays as it is. */
	public static function clean_hours($hours) {
		$clean = array();
		foreach ($hours as $name => $hour) {
			$new = self::hour_name($name);
			$clean[$new === '' || isset($clean[$new]) || ($new !== (string) $name && isset($hours[$new])) ? $name : $new] = $hour;
		}
		return $clean;
	}

	/* Today on the clock of the site. */
	public static function today() {
		return current_time('Y-m-d');
	}

	/*
	 * A day as the booking form sends it (YYYY-MM-DD), '' for everything else: a visitor can send any text, and
	 * strtotime() would also understand "@-99999999999999" or "+9999999 days".
	 */
	public static function form_date($date) {
		if (!is_string($date) || !preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', trim($date), $parts) || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
			return '';
		}
		return sprintf('%04d-%02d-%02d', $parts[1], $parts[2], $parts[3]);
	}

	/* A price as text with at most two decimals, rounded like in the booking form: "89.7", "1250". Another text stays as it is. */
	public static function price_text($price) {
		if (!is_numeric($price)) {
			return (string) $price;
		}
		$text = number_format((float) $price + ($price < 0 ? -1e-9 : 1e-9), 2, '.', '');
		return (float) $text == 0 ? '0' : rtrim(rtrim($text, '0'), '.');
	}

	/* The sum before the discount of a booking ("149.7 - 10% = 134.73"). The total is rounded, so the prices give the exact sum. */
	public static function before_discount($booking) {
		$total = (float) $booking['total_price'];
		$off = (float) $booking['sale_percent'];
		$percent = !isset($booking['sale_type']) || $booking['sale_type'] != 'price';
		$sum = (float) $booking['price'] + (float) $booking['extras_price'];
		if (abs(($percent ? $sum * (100 - $off) / 100 : $sum - $off) - $total) < 0.011) {
			return self::price_text($sum);
		}
		if (!$percent) {
			return self::price_text($total + $off);
		}
		return self::price_text($off == 100 ? $booking['price'] : $total * 100 / (100 - $off));
	}

	/* A day (YYYY-MM-DD) in the date format of a theme; the names of the months are in the language of the site. */
	public static function date_text($format, $day) {
		$time = strtotime((string) $day);
		return $time === false ? '' : date_i18n((string) $format !== '' ? $format : 'F j, Y', $time);
	}

	/* The answer of a form field as HTML: several choices are separated by commas, a long text keeps its lines. */
	public static function answer_html($value) {
		return nl2br(esc_html(str_replace('|wpdev|', ', ', (string) $value)));
	}

	/*
	 * The discounts of a theme by number of days (sale_conditions) or hours (hours_sale_conditions); there are none if only one
	 * day or hour can be chosen. The script and the check of a booking use the same numbers.
	 */
	public static function discounts($theme, $key) {
		$choice = $key === 'sale_conditions' ? 'type_days_selection' : 'type_hours_selection';
		if (isset($theme[$choice]) && in_array($theme[$choice], array('single_day', 'single_hour'), true)) {
			return array();
		}
		$list = isset($theme[$key]) && is_array($theme[$key]) ? $theme[$key] : array();
		if (isset($list['percent']) && is_array($list['percent'])) {
			$list['percent'] = array_map(array(__CLASS__, 'number'), $list['percent']);
		}
		return $list;
	}

	/*
	 * A text as the column of a plugin table can store it: too long texts are cut and characters unknown to the charset of
	 * the table (emoji in the older tables) are left out. WordPress would refuse to save the whole row otherwise.
	 */
	public static function fit_column($table, $column, $text) {
		global $wpdb;
		$fit = $wpdb->strip_invalid_text_for_column($wpdb->prefix . $table, $column, (string) $text);
		return is_wp_error($fit) ? $text : trim($fit);
	}

	/* Shortcodes of the mails that only the Extended version fills. */
	private static $guest_shortcodes = array("[bookinglink]" => "", "[paid]" => "", "[rest]" => "");

	/* The error of the last mail that could not be sent. */
	private $mail_error = '';

	/*
	 * The e-mails are in the language of the site, also when they are sent by an administrator with another language in the
	 * profile. True if the language was changed: site_language(false) changes it back.
	 */
	public static function site_language($on = true) {
		if ($on) {
			if (!function_exists('switch_to_locale') || empty($GLOBALS['wp_locale_switcher']) || !switch_to_locale(get_locale())) {
				return false;
			}
			add_filter('plugin_locale', 'get_locale');
		} else {
			restore_previous_locale();
		}
		/* older versions of WordPress do not find the translations of the plugin after the change */
		load_plugin_textdomain('booking-calendar', false, basename(WPDEVART_PLUGIN_DIR) . '/languages'); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- see registr_requeried_scripts() in the main file.
		remove_filter('plugin_locale', 'get_locale');
		return true;
	}

	/* The notifications of a booking. $from: book, reservation or payment, $type: its new status. Returns the results: array(administrator, user). */
	public function send_mail($data, $from, $options, $type = '') {
		$changed = self::site_language();
		$result = $this->send_notifications($data, $from, $options, $type);
		if ($changed) {
			self::site_language(false);
		}
		return $result;
	}

	private function send_notifications($data, $from, $options, $type) {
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
				$sale_percent_value = self::before_discount($data);
				$sale_percent_html = (($cur_pos == "before" ? $currency : '') . $sale_percent_value . ($cur_pos == "after" ? $currency : '')) . " - " . $data['sale_percent'] . "% = ";
			} else {
				$sale_percent_value = self::before_discount($data);
				$sale_percent_html = (($cur_pos == "before" ? $currency : '') . $sale_percent_value . ($cur_pos == "after"  ? $currency : '')) . " - " . ($cur_pos == "before" ? $currency : '') . $data['sale_percent'] . ($cur_pos == "after" ? $currency : '') ." = ";
			}
		}
		$date_format = isset($options['date_format']) ? $options['date_format'] : '';
		if($data['check_in']) {
			$check_in = self::date_text($date_format, $data['check_in']);
			$check_out = self::date_text($date_format, $data['check_out']);
			$res_day = $check_in. "-" .$check_out;
		} else {
			$res_day = self::date_text($date_format, $data['single_day']);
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
			$res_info .= "<tr><td style='padding: 4px 7px;'>".$for_trarray["for_price"]."</td> <td style='padding: 4px 7px;'>".($cur_pos == "before" ? esc_html($currency) : '') . self::price_text($data['price']) . ($cur_pos == "after" ? esc_html($currency) : '')."</td></tr>";
		}
		if($data['total_price'] != "NaN" && !$hide_price){
			$res_info .= "<tr><td style='padding: 4px 7px;'>".$for_trarray["for_total"]."</td> <td style='padding: 4px 7px;'>".$sale_percent_html . ($cur_pos == "before" ? esc_html($currency) : '') . self::price_text($data['total_price']) . ($cur_pos == "after" ? esc_html($currency) : '')."</td></tr>";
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
					$form .= "<tr><td style='padding: 4px 7px;'>". self::translated_text($form_fild_data["label"],$data['lang']) ."</td> <td style='padding: 4px 7px;'>". self::answer_html($form_fild_data["value"]) ."</td></tr>";
				}
			}
			$form .= "</table>";
		}	
		if(count($extras_data)) {
			$extras .= "<table border='1' style='border-collapse:collapse;min-width: 360px;border-color: #c6c6c6;'>";
			$extras .= "<caption style='text-align:left;'>".__('Extra Information','booking-calendar')."</caption>";
			foreach($extras_data as $extra_data) {
				if($extra_data["group_label"] !== "") {
					$extras .= "<tr><td colspan='2' style='padding: 4px 7px;'>".self::translated_text($extra_data["group_label"],$data['lang'])."</td></tr>";
				}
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
		
		
		$shortcodes = array(
			"[calendartitle]" => $this->get_calendar_title($data['calendar_id']),
			"[details]" => $res_info,
			"[siteurl]" => $site_url,
			"[form]" => $form,
			"[extras]" => $extras,
			"[totalprice]" => self::price_text($data['total_price']),
			"[ID]" => $data["id"]
		) + self::$guest_shortcodes;
		$shortcodes = apply_filters('wpdevart_booking_mail_shortcodes', $shortcodes, $data, $options);
		/*Attachment*/
		$attachments = ($from == 'book') ? $data['files'] : array();
		
		/*Email to admin*/
		foreach($admin_email_types as $admin_email_type) {
			$mail = $this->mail_parts($admin_email_type, $data, $options, $shortcodes + array("[moderatelink]" => $moderate_link));
			$mail["to"] = isset($options[$admin_email_type.'_to']) ? stripslashes($options[$admin_email_type.'_to']) : "";
			/* the guest is the one to answer, whatever the sender address is */
			$mail["reply_to"] = self::first_email($data['email']);
			$mail["attachments"] = $attachments;
			$sent = $this->send_notification($mail, $data, $options);
			if($sent !== null) {
				$admin_error_types[$admin_email_type] = $sent;
			}
		}
		/*Email to user*/
		foreach($user_email_types as $user_email_type) {
			$mail = $this->mail_parts($user_email_type, $data, $options, $shortcodes);
			$mail["to"] = $data['email'];
			$mail["reply_to"] = "";
			$mail["attachments"] = $attachments;
			$sent = $this->send_notification($mail, $data, $options);
			if($sent !== null) {
				$user_error_types[$user_email_type] = $sent;
			}
		}
		$result = array($admin_error_types,$user_error_types);
		return 	$result;
	}
	
	/*
	 * Sends one notification. Developers can change it with the filter wpdevart_booking_mail (keys: type, to, from_email,
	 * from_name, reply_to, subject, body, attachments), or return false to not send it; the result is then null.
	 */
	private function send_notification($mail, $data, $options) {
		$mail = apply_filters('wpdevart_booking_mail', $mail, $data, $options);
		if(!is_array($mail)) {
			return null;
		}
		$mail["res_id"] = $data["id"];
		return $this->deliver_mail($mail, $options);
	}

	/*
	 * An e-mail to the guest that is not one of the notifications of the theme, for example payment instructions.
	 * It has the sender and the layout of the theme. $content is HTML; [ID], [totalprice], [calendartitle] and [siteurl] are replaced.
	 */
	public function send_guest_mail($type, $booking, $options, $subject, $content) {
		return $this->send_own_mail('notify_user_on_book', $type, $booking, $options, $subject, $content, $booking["email"], "");
	}

	/* The same for the owner of the site: to the address that gets the booking requests, else to the administrator. */
	public function send_owner_mail($type, $booking, $options, $subject, $content) {
		$to = isset($options['notify_admin_on_book_to']) ? trim(stripslashes($options['notify_admin_on_book_to'])) : "";
		return $this->send_own_mail('notify_admin_on_book', $type, $booking, $options, $subject, $content, $to === "" ? get_option('admin_email') : $to, self::first_email($booking['email']));
	}

	private function send_own_mail($sender, $type, $booking, $options, $subject, $content, $to, $reply_to) {
		$sender = $this->mail_parts($sender, $booking, $options, array());
		$shortcodes = array("[ID]" => (int) $booking["id"], "[calendartitle]" => $this->get_calendar_title($booking['calendar_id']), "[siteurl]" => site_url(), "[totalprice]" => $booking['total_price']) + self::$guest_shortcodes;
		$shortcodes = apply_filters('wpdevart_booking_mail_shortcodes', $shortcodes, $booking, $options);
		foreach($shortcodes as $shortcode => $value) {
			$content = str_replace($shortcode, (string) $value, $content);
			$subject = str_replace($shortcode, wp_strip_all_tags((string) $value), $subject);
		}
		$mail = array(
			"type" => $type,
			"from_email" => $sender["from_email"],
			"from_name" => $sender["from_name"],
			"subject" => $subject,
			"content" => $content,
			"body" => $this->mail_layout($content, $options),
			"to" => $to,
			"reply_to" => $reply_to,
			"attachments" => array()
		);
		return trim((string) $to) == "" ? null : $this->send_notification($mail, $booking, $options);
	}

	/* A test e-mail with the sender and the mail settings of a theme. Returns the result and the error message. */
	public function send_test_mail($to, $options) {
		$mail = $this->mail_parts('notify_user_on_book', array('email' => $to, 'lang' => ''), $options, array());
		$site = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
		$mail["type"] = "test";
		/* translators: %s: name of the site. */
		$mail["subject"] = sprintf(__('Test e-mail from %s','booking-calendar'), $site);
		/* translators: %s: name of the site. */
		$mail["content"] = "<p>" . esc_html(sprintf(__('This is a test e-mail of the booking calendar on %s. If you can read it, the e-mails of your bookings can be sent with these settings.','booking-calendar'), $site)) . "</p>";
		$mail["body"] = $this->mail_layout($mail["content"], $options);
		$mail["to"] = $to;
		$mail["reply_to"] = "";
		$mail["attachments"] = array();
		$sent = $this->deliver_mail($mail, $options);
		return array($sent, $this->mail_error);
	}

	/* Subject, sender and content of one notification ($type is the prefix of its settings). */
	private function mail_parts($type, $data, $options, $shortcodes) {
		$mail = array("type" => $type, "from_email" => "", "from_name" => "", "subject" => "", "content" => "", "body" => "");
		if(isset($options[$type.'_from']) && $options[$type.'_from'] != "") {
			$mail["from_email"] = trim(stripslashes($options[$type.'_from']));
			if($mail["from_email"] == "[useremail]") {
				$mail["from_email"] = $data['email'];
			}
		}
		if(isset($options[$type.'_fromname']) && $options[$type.'_fromname'] != "") {
			$mail["from_name"] = stripslashes(self::translated_text($options[$type.'_fromname'],$data['lang']));
		}
		if(isset($options[$type.'_subject']) && $options[$type.'_subject'] != "") {
			$mail["subject"] = self::translated_text($options[$type.'_subject'],$data['lang']);
		}
		if(isset($options[$type.'_content']) && $options[$type.'_content'] != "") {
			$content = stripslashes(self::translated_text($options[$type.'_content'],$data['lang']));
			foreach($shortcodes as $shortcode => $value) {
				$content = str_replace($shortcode, (string) $value, $content);
			}
			if(count($shortcodes)) {
				/* for example a link to the page of the booking (Extended) */
				$content = (string) apply_filters('wpdevart_booking_mail_content', $content, $type, $data, $options);
			}
			$mail["content"] = $content;
			$mail["body"] = $this->mail_layout($content, $options);
		}
		return $mail;
	}

	/* The mail content inside the box with the colors, image and footer from the theme. */
	private function mail_layout($content, $options) {
		$html = "<div class='wpdevart_email' style='text-align: center;color:".((isset($options['mail_color']) && $options['mail_color'] != "") ? $options['mail_color'] : "#5A5A5A")." !important;background-color:".((isset($options['mail_bg']) && $options['mail_bg'] != "") ? $options['mail_bg'] : "#e8e8f7")." !important;line-height: 1.5;font-size: 15px;'>";
		if(isset($options['mail_header_img']) && $options['mail_header_img'] != ""){
			$html .= "<img src='".esc_url($options['mail_header_img'])."' style='max-width:670px;margin:20px auto 0;'>";
		}
		$html .= "<div style='width: 670px;margin: 0 auto;padding: 15px;background-color:" .((isset($options['mail_content_bg']) && $options['mail_content_bg'] != "") ? $options['mail_content_bg'] : "#e8e8f7")." !important;'>".$content."</div>";
		if(isset($options['mail_footer_text']) && $options['mail_footer_text'] != ""){
			$html .= "<p style='color:" .((isset($options['mail_footer_text_color']) && $options['mail_footer_text_color'] != "") ? $options['mail_footer_text_color'] : "#a7a7a7")." !important;padding: 10px 0; font-size: 13px;'>".str_replace('Copyrightu00a9', 'Copyright &copy;', $options['mail_footer_text'])."</p>";
		}
		$html .= "</div>";
		return $html;
	}

	/* Sends one mail and writes the result to the e-mail log. True if it was accepted for sending. */
	private function deliver_mail($mail, $options) {
		$this->mail_error = '';
		add_action('wp_mail_failed', array($this, 'catch_mail_error'));
		$sent = $this->transport_mail($mail, $options);
		remove_action('wp_mail_failed', array($this, 'catch_mail_error'));
		if(!$sent && $this->mail_error === '') {
			$this->mail_error = __('The mail function of the site did not accept the e-mail.','booking-calendar');
		}
		wpdevart_bc_Mail_Log::add($mail, $sent, $this->mail_error);
		return $sent;
	}

	public function catch_mail_error($error) {
		if(is_wp_error($error)) {
			$this->mail_error = $error->get_error_message();
		}
	}

	/* Sends one mail with PHPMailer or wp_mail(), as chosen in the theme. */
	private function transport_mail($mail, $options) {
		$from_name = trim(str_replace(array("\r", "\n", '"', '<', '>'), '', $mail["from_name"]));
		$from_email = trim(str_replace(array("\r", "\n"), '', $mail["from_email"]));
		if(isset($options['use_phpmailer']) && $options['use_phpmailer'] == "on"){
			if(file_exists(ABSPATH . WPINC . '/PHPMailer/PHPMailer.php')){
				require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
				require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
				$mail_to_send = new \PHPMailer\PHPMailer\PHPMailer();
			}else{
				require_once ABSPATH . WPINC . '/class-phpmailer.php';
				$mail_to_send = new PHPMailer();
			}
			$mail_to_send->CharSet  = get_option('blog_charset');
			$mail_to_send->FromName = $from_name;
			$mail_to_send->From     = $from_email != "" ? $from_email : get_option('admin_email');
			$mail_to_send->Subject  = wp_strip_all_tags($mail["subject"]);
			$mail_to_send->Body 	= $mail["body"] != "" ? $mail["body"] : $from_name ." sent you this email";
			$mail_to_send->AltBody = wp_strip_all_tags($mail["content"]);
			$mail_to_send->IsHTML(true);
			if($mail["reply_to"] != ""){
				$mail_to_send->AddReplyTo($mail["reply_to"]);
			}
			foreach($mail["attachments"] as $attachment){
				$mail_to_send->AddAttachment($attachment);
			}
			foreach(explode(",", $mail["to"]) as $address){
				if(trim($address) != ""){
					$mail_to_send->AddAddress(trim($address));
				}
			}
			$sent = (bool) $mail_to_send->Send();
			$this->mail_error = $sent ? '' : (string) $mail_to_send->ErrorInfo;
			return $sent;
		}
		$headers = array("MIME-Version: 1.0", "Content-Type: text/html; charset=\"" . get_option('blog_charset') . "\"");
		if($from_email != ""){
			if($from_name == ""){
				$from_name = trim(str_replace(array("\r", "\n", '"', '<', '>'), '', wp_specialchars_decode(get_option('blogname'), ENT_QUOTES)));
			}
			$headers[] = "From: " . $from_name . " <" . $from_email . ">";
		}
		if($mail["reply_to"] != ""){
			$headers[] = "Reply-To: " . $mail["reply_to"];
		}
		return (bool) wp_mail($mail["to"], $mail["subject"], $mail["body"], $headers, $mail["attachments"]);
	}

	/* The first valid address of a field that can hold several addresses, '' if there is none. */
	private static function first_email($emails) {
		foreach(explode(",", (string) $emails) as $email){
			if(is_email(trim($email))){
				return trim($email);
			}
		}
		return "";
	}

	private function get_calendar_title($cal_id) {
		global $wpdb;
		$title = $wpdb->get_var($wpdb->prepare('SELECT title FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
	   
		return $title;
	}
	
	private function get_form_data($form, $cal_id) {
		global $wpdb;
		if($form) {
			$form_value = json_decode((string) $form, true);
			$form_id = $wpdb->get_var($wpdb->prepare('SELECT form_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
			$form_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $form_id));
			$form_info = json_decode((string) $form_info, true);
			$form_info = is_array($form_info) ? $form_info : array(); /* the calendar or its form was deleted */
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
			$extras_value = json_decode((string) $extra, true);
			$extras_value = is_array($extras_value) ? $extras_value : array();
			$extra_id = $wpdb->get_var($wpdb->prepare('SELECT extra_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
			$extra_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $extra_id));
			$extra_info = $extra_info?json_decode((string) $extra_info, true):array();
			
			if(isset($extra_info['apply']) || isset($extra_info['save']))	{
				array_shift($extra_info);
			}
			$extra_info = wpdevart_bc_Extras::with_parts($extra_info, $extras_value);
			foreach($extras_value as $key=>$extra_value) { 
				if(isset($extra_info[$key])) {
					$extras_value[$key]["group_label"] = $extra_info[$key]["label"];
					if($extra_value['price_type'] == "percent") {
						$extras_value[$key]["price"] = self::price_text((floatval($price)*floatval($extra_value['price_percent']))/100);
					} else {
						$extras_value[$key]["price"] = self::price_text($extra_value['price_percent']);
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
