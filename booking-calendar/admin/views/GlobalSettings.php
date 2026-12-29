<?php
class wpdevart_bc_ViewGlobalsettings {
	public $model_obj;
    	
    public function __construct( $model ) {
		$this->model_obj = $model;
    }	
	
    public function display_setting() { 
		$wpdevart_themes = array(
			'general' => array(
				'title' => __('General','booking-calendar'),
				'sections' => array(
				    'general' => array(
						'recaptcha_public_key' => array(
							'id'   => 'recaptcha_public_key',
							'title' => __('Recaptcha Public Key:','booking-calendar'),
							'description' =>__('Recaptcha Public Key:','booking-calendar'),
							'type' => 'text',
							'pro' => 'extended',
							'default' => ''
						),
						'recaptcha_private_key' => array(
							'id'   => 'recaptcha_private_key',
							'title' => __('Recaptcha Private Key:','booking-calendar'),
							'description' =>__('Recaptcha Private Key:','booking-calendar'),
							'type' => 'text',
							'pro' => 'extended',
							'default' => ''
						),
						'get_recaptcha' => array(
							'id'   => 'get_recaptcha',
							'title' => '',
							'description' =>'<a href="https://www.google.com/recaptcha/intro/index.html" target="_blank">Get Recaptcha</a>',
							'type' => 'info',
							'default' => ''
						),
						'mail_log_days' => array(
							'id'   => 'mail_log_days',
							'title' => __('Keep the e-mail log','booking-calendar'),
							'description' =>__('The page "E-mail log" shows the e-mails sent by the plugin and their result. Select how long they are kept.','booking-calendar'),
							'valid_options' => array(
								'0' => __('No e-mail log','booking-calendar'),
								'7' => __('7 days','booking-calendar'),
								'30' => __('30 days','booking-calendar'),
								'90' => __('90 days','booking-calendar'),
								'365' => __('1 year','booking-calendar')
							),
							'type' => 'select',
							'default' => '30'
						),
						'recreate_db' => array(
							'id'   => 'recreate_db',
							'title' => __('If you have a problem with the database please press this button','booking-calendar'),
							'description' =>__('If you have a problem with the database please press this button','booking-calendar'),
							'button' => __('Recreate database','booking-calendar'),
							'link' => wp_nonce_url( admin_url('admin.php?page=wpdevart-global-settings&task=recreate_db'), 'recreate_db_action', '_wpdevart_nonce' ),
							'type' => 'button',
							'default' => ''
						)
					),
					'paypal_checkout' => array(
						'paypal_info' => array(
							'id'   => 'paypal_info',
							'title' => __('How to get the PayPal keys','booking-calendar'),
							'description' => '<a href="https://developer.paypal.com/dashboard/applications/live" target="_blank" rel="noopener">' . __('Open the PayPal developer dashboard','booking-calendar') . '</a> ' . __('and log in with your business account. Create an app under "Apps & Credentials" and copy its Client ID and Secret. The Sandbox keys are only for tests.','booking-calendar'),
							'type' => 'info',
							'default' => ''
						),
						'paypal_client_id' => array(
							'id'   => 'paypal_client_id',
							'title' => __('PayPal Client ID','booking-calendar'),
							'description' =>__('Client ID of your live PayPal app','booking-calendar'),
							'type' => 'text',
							'pro' => 'extended',
							'default' => ''
						),
						'paypal_secret' => array(
							'id'   => 'paypal_secret',
							'title' => __('PayPal Secret','booking-calendar'),
							'description' =>__('Secret of your live PayPal app','booking-calendar'),
							'type' => 'secret',
							'pro' => 'extended',
							'default' => ''
						),
						'paypal_sandbox_client_id' => array(
							'id'   => 'paypal_sandbox_client_id',
							'title' => __('PayPal Sandbox Client ID','booking-calendar'),
							'description' =>__('For tests: used by themes with the payment mode Sandbox','booking-calendar'),
							'type' => 'text',
							'pro' => 'extended',
							'default' => ''
						),
						'paypal_sandbox_secret' => array(
							'id'   => 'paypal_sandbox_secret',
							'title' => __('PayPal Sandbox Secret','booking-calendar'),
							'description' =>__('For tests: used by themes with the payment mode Sandbox','booking-calendar'),
							'type' => 'secret',
							'pro' => 'extended',
							'default' => ''
						)
					),
					'stripe' => array(
						'stripe_info' => array(
							'id'   => 'stripe_info',
							'title' => __('How to get the Stripe keys','booking-calendar'),
							'description' => '<a href="https://dashboard.stripe.com/apikeys" target="_blank" rel="noopener">' . __('Open the API keys in the Stripe dashboard','booking-calendar') . '</a> ' . __('and copy the secret key (it starts with sk_ or rk_). Visitors pay on the page of Stripe with a card, Apple Pay, Google Pay and the other methods you turn on in Stripe.','booking-calendar'),
							'type' => 'info',
							'default' => ''
						),
						'stripe_secret_key' => array(
							'id'   => 'stripe_secret_key',
							'title' => __('Stripe secret key','booking-calendar'),
							'description' =>__('The live key, it starts with sk_live_ or rk_live_','booking-calendar'),
							'type' => 'secret',
							'pro' => 'extended',
							'default' => ''
						),
						'stripe_test_secret_key' => array(
							'id'   => 'stripe_test_secret_key',
							'title' => __('Stripe test secret key','booking-calendar'),
							'description' =>__('The test key, it starts with sk_test_ or rk_test_. It is used by themes with the payment mode Sandbox','booking-calendar'),
							'type' => 'secret',
							'pro' => 'extended',
							'default' => ''
						)
					),
					'ical' => array(
						'ical_info' => array(
							'id'   => 'ical_info',
							'title' => __('What it does','booking-calendar'),
							'description' => __('Connects your calendars with Airbnb, Booking.com, VRBO, Google Calendar and other sites.','booking-calendar') . ' <a href="' . esc_url(admin_url('admin.php?page=wpdevart-sync')) . '">' . __('Open Calendar Sync','booking-calendar') . '</a>',
							'type' => 'info',
							'default' => ''
						),
						'ical_interval' => array(
							'id'   => 'ical_interval',
							'title' => __('Read the calendars of other sites every','booking-calendar'),
							'description' =>__('WordPress starts this when somebody visits your site. If your site has few visitors, use the address for a server cron on the page Calendar Sync.','booking-calendar'),
							'valid_options' => array(
								'15' => __('15 minutes','booking-calendar'),
								'30' => __('30 minutes','booking-calendar'),
								'60' => __('1 hour','booking-calendar'),
								'180' => __('3 hours','booking-calendar')
							),
							'type' => 'select',
							'pro' => 'extended',
							'default' => '30'
						),
						'ical_check' => array(
							'id'   => 'ical_check',
							'title' => __('Read them again when a guest books','booking-calendar'),
							'description' =>__('Before a booking is saved, the plugin looks at the other sites once more. This prevents most double bookings. The guest waits up to a few seconds longer.','booking-calendar'),
							'valid_options' => array(
								'on' => __('Yes','booking-calendar'),
								'off' => __('No','booking-calendar')
							),
							'type' => 'select',
							'pro' => 'extended',
							'default' => 'on'
						)
					)
				)
			)	
		);
		$wpdevart_themes = apply_filters('wpdevart_booking_global_settings', $wpdevart_themes);
		$titles = array('paypal_checkout' => 'PayPal Checkout', 'stripe' => 'Stripe', 'ical' => __('Calendar sync (iCal)','booking-calendar')) + (array) apply_filters('wpdevart_booking_global_settings_titles', array());
		if (WPDEVART_PRO == 'extended' && !current_user_can('manage_options')) {
			/* the other users who may open this page can not change the payment keys, see wpdevart_bc_ControllerGlobalsettings::save() */
			unset($wpdevart_themes['general']['sections']['stripe'], $wpdevart_themes['general']['sections']['payment_check']);
			$titles['paypal_checkout'] = 'PayPal Checkout, Stripe';
			$wpdevart_themes['general']['sections']['paypal_checkout'] = array(
				'payment_keys' => array(
					'id'   => 'payment_keys',
					'title' => __('Payment keys','booking-calendar'),
					'description' => __('Only an administrator can see and change the keys of PayPal and Stripe.','booking-calendar'),
					'type' => 'info',
					'default' => ''
				)
			);
		}
		$settings = $this->model_obj->get_setting_rows();
		if (!current_user_can('manage_options')) {
			$settings = array_diff_key((array) $settings, array_flip(wpdevart_bc_ControllerGlobalsettings::$payment_keys));
		}
		?>
		<div id="wpdevart_global" class="wpdevart-item-container wpdevart-main-item-container">
			<div class="div-for-clear">
				<h1><?php esc_html_e('Global Settings','booking-calendar'); ?> </h1>
			</div>
			<form action="?page=wpdevart-global-settings" method="post" class="div-for-clear">
			    <div id="wpdevart_wpdevart-item_title">
					<input type="button" value="<?php esc_attr_e('Save','booking-calendar'); ?>" class="action-link wpda-input" name="save" onclick="content_required('save',this)">
				</div>
				<div id="wpdevart-tabs-container" class="div-for-clear">
					<div id="wpdevart-tabs-item-container" class="div-for-clear">
						<?php foreach( $wpdevart_themes as $key=>$wpdevart_setting ) { ?>
							<div id="wpdevart_theme-tab-<?php echo esc_attr($key); ?>_container" class="wpdevart_container wpdevart-item-section <?php echo ($key == "general")? "show" : ""; ?>"> 
							<?php foreach( $wpdevart_setting['sections'] as $value_key=>$value_setting ) { ?>								
									<div>
										<?php
										if(isset($titles[$value_key])) {
											echo '<h3 class="wpdevart-settings-title">' . esc_html($titles[$value_key]) . '</h3>';
										}
										foreach( $value_setting as $key => $wpdevart_setting_value ) {
											if(isset($wpdevart_setting_value["extra_div"]) && $wpdevart_setting_value["extra_div"]){
												echo "<div class='items_open'>";
											}											
											if( isset($settings[$key]) ) {
												$sett_value = $settings[$key];
											} else if(isset($settings) && ($wpdevart_setting_value["type"] == "checkbox" || $wpdevart_setting_value["type"] == "checkbox_enable")){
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
							<?php } ?>	
							</div>	
						<?php  } ?>
						<input type="hidden" id="button_action" name="button_action" value="">
						<input type="hidden" name="task" value="save">
				        <?php wp_nonce_field( 'save_item', '_wpdevart_bc_nonce' ); ?>
				    </div>
				</div>
			</form>
		</div>
	<?php	
	}

}

?>