<?php 
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */

/*############  Booking calendar Admin Menu Class ################*/

class wpdevart_bc_admin_menu{
	
	private $menu_name;

	function __construct($param){
		$this->menu_name = $param['menu_name'];
	}

    /*############  Create menu function ################*/
	
	public function create_menu(){
		$permissions = array();
		foreach(array('calendar_page','reservation_page','form_page','extra_page','theme_page','global_settings_page') as $wpdevart_page) {
			$permissions[$wpdevart_page] = wpdevart_bc_Library::get_capability($wpdevart_page);
		}
		global $wpdb;
		global $submenu;
		$count = 0;
		if (get_option("wpdevart_booking_version_new") && !get_option("wpdevart_booking_uninstalled") && current_user_can($permissions['reservation_page'])) {
			/* a user who can not edit other users' calendars sees the number of the own calendars */
			$own = wpdevart_bc_Library::own_reservations_condition();
			$count = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE is_new=1 AND calendar_id IN (SELECT id FROM ' . $wpdb->prefix . 'wpdevart_calendars)' . ($own !== '' ? ' AND ' . $own : '')); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $own holds only int-cast calendar ids.
		}
        $count_res = $count > 0 ? ' <span class="update-plugins count-' . $count . '"><span class="resrvation-count">' . $count . '</span></span>' : '';	
		
		$main_page = add_menu_page( $this->menu_name, $this->menu_name . $count_res, $permissions['calendar_page'], 'wpdevart-calendars', array($this, 'admin_functions'),WPDEVART_URL.'css/images/menu_icon.png');
		$page_bookings =	add_submenu_page('wpdevart-calendars',  "Calendars",  "Calendars", $permissions['calendar_page'], 'wpdevart-calendars', array($this, 'admin_functions'));
		$page_reservation = add_submenu_page( 'wpdevart-calendars', 'Reservations', 'Reservations' . $count_res, $permissions['reservation_page'], 'wpdevart-reservations', array($this, 'admin_functions'));
		$page_forms = add_submenu_page( 'wpdevart-calendars', 'Forms', 'Forms', $permissions['form_page'], 'wpdevart-forms', array($this, 'admin_functions'));
		$page_extra = add_submenu_page( 'wpdevart-calendars', 'Extras', 'Extras', $permissions['extra_page'], 'wpdevart-extras', array($this, 'admin_functions'));
		$page_themes = add_submenu_page( 'wpdevart-calendars', 'Themes', 'Themes', $permissions['theme_page'], 'wpdevart-themes', array($this, 'admin_functions'));
		$page_sync = add_submenu_page( 'wpdevart-calendars', __('Calendar Sync','booking-calendar'), __('Calendar Sync','booking-calendar'), $permissions['calendar_page'], 'wpdevart-sync', array($this, 'admin_functions'));
		$page_global = add_submenu_page( 'wpdevart-calendars', 'Global Settings', 'Global Settings', $permissions['global_settings_page'], 'wpdevart-global-settings', array($this, 'admin_functions'));
		$page_mail_log = add_submenu_page( 'wpdevart-calendars', __('E-mail log','booking-calendar'), __('E-mail log','booking-calendar'), $permissions['global_settings_page'], 'wpdevart-mail-log', array($this, 'admin_functions'));
		$page_manage = add_submenu_page( 'wpdevart-calendars', 'User Permissions', 'User Permissions', 'manage_options', 'wpdevart-user-permissions', array($this, 'admin_functions'));
		$page_uninstall = add_submenu_page( 'wpdevart-calendars', 'Uninstall'  , 'Uninstall', 'manage_options', 'wpdevart-booking-uninstall', array($this, 'uninstall_booking'));
		$page_featured = add_submenu_page( 'wpdevart-calendars', 'Featured plugins', 'Featured plugins', 'manage_options', 'wpdevart-booking-featured-plugins', array($this, 'featured_plugins'));
		$featured_theme_page = add_submenu_page( 'wpdevart-calendars', 'Featured themes', 'Featured themes', 'manage_options', 'wpdevart-booking-featured-themes', array($this, 'featured_themes'));
		$page_hire_expert = add_submenu_page( 'wpdevart-calendars', 'Hire an Expert', '<span style="color:#00ff66" >Hire an Expert</span>', 'manage_options', 'wpdevart-booking-hire-expert', array($this, 'hire_expert'));
		
		add_action('admin_print_styles-' .$main_page, array($this,'calendar_requeried_scripts'));
		add_action('admin_print_styles-' .$page_bookings, array($this,'calendar_requeried_scripts'));	
		add_action('admin_print_styles-' .$page_reservation, array($this,'menu_requeried_scripts'));	
		add_action('admin_print_styles-' .$page_themes, array($this,'menu_requeried_scripts'));
		add_action('admin_print_styles-' .$page_sync, array($this,'menu_requeried_scripts'));
		add_action('admin_print_styles-' .$page_global, array($this,'menu_requeried_scripts'));
		add_action('admin_print_styles-' .$page_mail_log, array($this,'menu_requeried_scripts'));
		add_action('admin_print_styles-' .$page_manage, array($this,'menu_requeried_scripts'));
		add_action('admin_print_styles-' .$page_uninstall, array($this,'menu_requeried_scripts'));
		add_action('admin_print_styles-' .$page_forms, array($this,'menu_requeried_scripts'));
		add_action('admin_print_styles-' .$page_extra, array($this,'menu_requeried_scripts'));
		add_action('admin_print_styles-' .$page_featured, array($this,'featured_plugins_js_css'));
		add_action('admin_print_styles-' .$featured_theme_page, array($this,'featured_themes_js_css'));		
		add_action('admin_print_styles-' .$page_hire_expert, array($this,'hire_expert_scripts'));		
		if(isset($submenu['wpdevart-calendars'])){			
			add_submenu_page( 'wpdevart-calendars', "Support or Any Ideas?", "<span style='color:#00ff66' >Support or Any Ideas?</span>", 'manage_options',"wpdevart_booking_calendar_any_idea",array($this, 'any_ideas'),155);
			/* only administrators have this item: it opens the support page, all other items keep their address */
			foreach ($submenu['wpdevart-calendars'] as $key => $item) {
				if (isset($item[2]) && $item[2] === 'wpdevart_booking_calendar_any_idea') {
					$submenu['wpdevart-calendars'][$key][2] = wpdevart_booking_support_url;
				}
			}
		}
	}
	public function any_ideas(){
		
	}

    /*############  Menu featured scripts ################*/
	public function hire_expert_scripts(){
		wp_enqueue_style(WPDEVART_PLUGIN_PREFIX.'-hire-expert-admin-style', WPDEVART_URL.'css/hire_expert.css',array(),WPDEVART_VERSION);
	}
	public function featured_plugins_js_css(){
		wp_enqueue_style(WPDEVART_PLUGIN_PREFIX.'-featured-plugins-admin-style', WPDEVART_URL.'css/featured_plugins_css.css',array(),WPDEVART_VERSION);
	}
	public function featured_themes_js_css(){
		wp_enqueue_style(WPDEVART_PLUGIN_PREFIX.'-featured-themes-admin-style', WPDEVART_URL.'css/featured_themes_css.css',array(),WPDEVART_VERSION);
	}

	/*############  Menu Requeried Scripts function ################*/
	public function menu_requeried_scripts(){
		wp_enqueue_script('wp-color-picker');		
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'jquery-ui-datepicker' );
		wp_enqueue_media(); 
		wp_enqueue_style(WPDEVART_PLUGIN_PREFIX.'-admin-style', WPDEVART_URL.'css/admin_style.css',array(),WPDEVART_VERSION);
		wp_enqueue_style(WPDEVART_PLUGIN_PREFIX.'calendar-style', WPDEVART_URL.'css/booking.css',array(),WPDEVART_VERSION);
		wp_register_script( WPDEVART_PLUGIN_PREFIX.'-admin-script', WPDEVART_URL.'js/admin_script.js', array("jquery"),WPDEVART_VERSION, false );
		wp_localize_script( WPDEVART_PLUGIN_PREFIX.'-admin-script', WPDEVART_PLUGIN_PREFIX."_admin", array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'ajaxNonce'   => wp_create_nonce( WPDEVART_PLUGIN_PREFIX . '_ajax_nonce' ),
			'required' => __("is required.",'booking-calendar'),
			'emailValid' => __("Enter the valid email address.",'booking-calendar'),
			'hour' => __("Hour",'booking-calendar'),
			'price' => __("Price",'booking-calendar'),
			'marked_price' => __("Marked Price",'booking-calendar'),
			'available' => __("Available",'booking-calendar'),
			'booked' => __("Booked",'booking-calendar'),
			'unavailable' => __("Unavailable",'booking-calendar'),
			'number_availability' => __("Number Availabile",'booking-calendar'),
			'h_info' => __("Hour Information",'booking-calendar'),
			'date' => __("Date",'booking-calendar')
		) + self::admin_texts() );
		wp_enqueue_script( WPDEVART_PLUGIN_PREFIX.'-admin-script' );
		wp_register_script( 'wpdevart-booking-script', WPDEVART_URL.'js/booking.js', array("jquery"),WPDEVART_VERSION, false);
		wp_localize_script( 'wpdevart-booking-script', WPDEVART_PLUGIN_PREFIX, array(
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'ajaxNonce'       => wp_create_nonce( 'wpdevart_ajax_nonce' ),
			'required' => __("is required.",'booking-calendar'),
			'confirm_email' => __("do not match.",'booking-calendar'),
			'file_size' => __(" The file size is too large!",'booking-calendar'),
			'file_type' => __(" The file type not allowed!",'booking-calendar'),
			'emailValid' => __("Enter the valid email address.",'booking-calendar'),
			'send_error' => __("Sorry, something went wrong. Please try again.",'booking-calendar'),
			'date' => __("Date",'booking-calendar'),
			'hour' => __("Hour",'booking-calendar')
		) );
		wp_enqueue_script( 'wpdevart-booking-script' );
		if (function_exists('add_thickbox')) add_thickbox();
	}
	/* Texts used by both admin scripts */
	private static function admin_texts(){
		return array(
			'percent' => __("Percent",'booking-calendar'),
			'confirm_delete' => __("Delete? This can not be undone.",'booking-calendar'),
			'select_items' => __("Please select at least one item.",'booking-calendar'),
			'show_details' => __("Show all details",'booking-calendar'),
			'hide_details' => __("Hide all details",'booking-calendar'),
			'content_required' => __("Please fill in the content of the enabled emails.",'booking-calendar'),
			'send_error' => __("Sorry, something went wrong. Please try again.",'booking-calendar'),
			/* translators: %s: name of the edition, Pro or Extended. */
			'upgrade' => __('This feature is available in the %s version of Booking Calendar.','booking-calendar')
		);
	}
	public function calendar_requeried_scripts(){
		wp_enqueue_style('wpdevart-font-awesome', WPDEVART_URL . 'css/font-awesome/font-awesome.css',array(),WPDEVART_VERSION);
		wp_enqueue_style(WPDEVART_PLUGIN_PREFIX.'-admin-style', WPDEVART_URL.'css/admin_style.css',array(),WPDEVART_VERSION);
		wp_enqueue_style(WPDEVART_PLUGIN_PREFIX.'calendar-style', WPDEVART_URL.'css/booking.css',array(),WPDEVART_VERSION);
		wp_register_script( WPDEVART_PLUGIN_PREFIX.'-admin-calendar', WPDEVART_URL.'js/admin_calendar.js', array("jquery"),WPDEVART_VERSION, false );
		wp_localize_script( WPDEVART_PLUGIN_PREFIX.'-admin-calendar', WPDEVART_PLUGIN_PREFIX, array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'ajaxNonce'   => wp_create_nonce( WPDEVART_PLUGIN_PREFIX . '_ajax_nonce' ),
			'hour' => __("Hour",'booking-calendar'),
			'price' => __("Price",'booking-calendar'),
			'marked_price' => __("Marked Price",'booking-calendar'),
			'available' => __("Available",'booking-calendar'),
			'booked' => __("Booked",'booking-calendar'),
			'unavailable' => __("Unavailable",'booking-calendar'),
			'number_availability' => __("Number Availabile",'booking-calendar'),
			'h_info' => __("Hour Information",'booking-calendar'),
			'set_availability' => __("Set days availability",'booking-calendar'),
			'different' => __("Different values",'booking-calendar'),
			'keep' => __("Every day keeps its own value",'booking-calendar'),
			'keep_hours' => __("The chosen days have different hours. Every day keeps its own.",'booking-calendar'),
			'confirm_days' => __("Delete the price, the availability and the information of the chosen days?",'booking-calendar'),
		) + self::admin_texts() );
		wp_enqueue_script( WPDEVART_PLUGIN_PREFIX.'-admin-calendar' );
	}	
			
	public function admin_functions(){
		$name = WPDEVART_PRO == 'pro' ? 'Extended' : 'Premium';
		$header_args = array('title' => 'WpDevArt Booking Calendar ' . $name, 'desc' => 'Powerful and Customizable Booking System'); 
		wpdevart_bc_Library::wpdevart_header($header_args);
		$page = wpdevart_bc_Library::get_value('page', 'wpdevart-calendars');
		$page = ucfirst(str_replace(array('wpdevart-','-'), '', $page));
		$page = $page == "Globalsettings" ? "GlobalSettings" : ($page == "Userpermissions" ? "UserPermissions" : $page);
		if(file_exists(WPDEVART_PLUGIN_DIR . 'admin/controllers/' . $page . '.php')) {
			require_once(WPDEVART_PLUGIN_DIR . 'admin/controllers/' . $page . '.php');
			$controller_name = 'wpdevart_bc_Controller' . $page;
			$controller = new $controller_name;
			$controller->perform();
		}	
	}


	public function hire_expert() {
        $plugins_array = array(
            'custom_site_dev' => array(
                'image_url' => WPDEVART_URL.'css/images/hire_expert/1.png',
                'title' => 'Custom WordPress Development',
                'description' => 'Hire a WordPress expert and make any custom development for your WordPress website.',
            ),
            'custom_plug_dev' => array(
                'image_url' => WPDEVART_URL.'css/images/hire_expert/2.png',
                'title' => 'WordPress Plugin Development',
                'description' => 'Our developers can create any WordPress plugin from zero. Also, they can customize any plugin and add any functionality.',
            ),
            'custom_theme_dev' => array(
                'image_url' => WPDEVART_URL.'css/images/hire_expert/3.png',
                'title' => 'WordPress Theme Development',
                'description' => 'If you need an unique theme or any customizations for a ready theme, then our developers are ready.',
            ),
            'custom_theme_inst' => array(
                'image_url' => WPDEVART_URL.'css/images/hire_expert/4.png',
                'title' => 'WordPress Theme Installation and Customization',
                'description' => 'If you need a theme installation and configuration, then just let us know, our experts configure it.',
            ),
            'gen_wp_speed' => array(
                'image_url' => WPDEVART_URL.'css/images/hire_expert/5.png',
                'title' => 'General WordPress Support',
                'description' => 'Our developers can provide general support. If you have any problem with your website, then our experts are ready to help.',
            ),
            'speed_op' => array(
                'image_url' => WPDEVART_URL.'css/images/hire_expert/6.png',
                'title' => 'WordPress Speed Optimization',
                'description' => 'Hire an expert from WpDevArt and let him take care of your website speed optimization.',
            ),
            'mig_serv' => array(
                'image_url' => WPDEVART_URL.'css/images/hire_expert/7.png',
                'title' => 'WordPress Migration Services',
                'description' => 'Our developers can migrate websites from any platform to WordPress.',
            ),
            'page_seo' => array(
                'image_url' => WPDEVART_URL.'css/images/hire_expert/8.png',
                'title' => 'WordPress SEO',
                'description' => 'SEO is an important part of any website. Hire an expert and he will organize the SEO of your website.',
            ),
        );
        $content = '';
        $content .= '<h1 class="wpda_hire_exp_h1"> Hire an Expert from WpDevArt </h1>';
        $content .= '<div class="hire_expert_main">';
        foreach ($plugins_array as $key => $plugin) {
            $content .= '<div class="wpdevart_hire_main"><a target="_blank" class="wpda_hire_buklet" href="https://wpdevart.com/hire-a-wordpress-developer-online-submit-form/">';
            $content .= '<div class="wpdevart_hire_image"><img src="' . esc_url($plugin["image_url"]) . '"></div>';
            $content .= '<div class="wpdevart_hire_information">';
            $content .= '<div class="wpdevart_hire_title">' . esc_html($plugin["title"]) . '</div>';
            $content .= '<p class="wpdevart_hire_description">' . esc_html($plugin["description"]) . '</p>';
            $content .= '</div></a></div>';
        }
        $content .= '<div><a target="_blank" class="wpda_hire_button" href="https://wpdevart.com/hire-a-wordpress-developer-online-submit-form/">Hire an Expert</a></div>';
        $content .= '</div>';
        echo wp_kses($content, array(
            'h1' => array('class' => true),
            'div' => array('class' => true),
            'a' => array('target' => true, 'class' => true, 'href' => true),
            'img' => array('src' => true),
            'p' => array('class' => true),
        ));
    }

    public function featured_plugins() {
        $plugins_array=array(
			'deposits-payment-plans'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/deposits-payment-plans.png',
						'site_url'		=>	'https://wpdevart.com/woocommerce-deposits-payment-plans-plugin/',
						'title'			=>	'WooCommerce Deposits & Payment Plans',
						'description'	=>	'Offer deposits, installments, and flexible partial payments. It also takes care of schedules, payment links, and more.'
						),
			'coming_soon'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/coming_soon.png',
						'site_url'		=>	'https://wpdevart.com/wordpress-coming-soon-plugin/',
						'title'			=>	'Coming soon and Maintenance mode',
						'description'	=>	'Coming soon and Maintenance mode plugin is an awesome tool to show your visitors that you are working on your website to make it better.'
						),
			'estimated-delivery-date'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/estimated-delivery-date.png',
						'site_url'		=>	'https://wpdevart.com/woocommerce-estimated-delivery-date-plugin/',
						'title'			=>	'WooCommerce Estimated Delivery Date',
						'description'	=>	'This is a powerful tool for adding and managing estimated delivery dates for your products.'
						),
			'Contact forms'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/contact_forms.png',
						'site_url'		=>	'https://wpdevart.com/wordpress-contact-form-plugin/',
						'title'			=>	'Contact Form',
						'description'	=>	'Contact Form plugin is an nice and handy tool for creating different types of contact forms on your WordPress websites.'
						),	
			 'gallery_album'=>array(
						'image_url'	=>	WPDEVART_URL.'css/images/featured_plugins/gallery.png',
						'site_url'	=>	'https://wpdevart.com/wordpress-gallery-plugin',
						'title'	=>	'WordPress Gallery plugin',
						'description'	=>	'Gallery plugin is an useful tool that will help you to create Galleries and Albums. Try our nice Gallery views and awesome animations.'
						),			
			'youtube'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/youtube.png',
						'site_url'		=>	'https://wpdevart.com/wordpress-youtube-embed-plugin',
						'title'			=>	'WordPress YouTube Embed',
						'description'	=>	'YouTube Embed plugin is an convenient tool for adding video to your website. Use YouTube Embed plugin to add YouTube videos in posts/pages, widgets.'
						),
			'lightbox'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/lightbox.png',
						'site_url'		=>	'https://wpdevart.com/wordpress-lightbox-plugin',
						'title'			=>	'WordPress Lightbox plugin',
						'description'	=>	'WordPress lightbox plugin is an high customizable and responsive product for displaying images and videos in popup.'
						),
			'countdown'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/countdown.jpg',
						'site_url'		=>	'https://wpdevart.com/wordpress-countdown-plugin/',
						'title'			=>	'WordPress Countdown plugin',
						'description'	=>	'WordPress Countdown plugin is an nice tool to create and insert countdown timers into your posts/pages and widgets.'
						),
            'duplicate-page'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/duplicate-page.png',
						'site_url'		=>	'https://wpdevart.com/wordpress-duplicate-page-plugin-easily-clone-posts-and-pages/',
						'title'			=>	'WordPress Duplicate plugin',
						'description'	=>	'Our WordPress duplicate plugin lets you clone any page, post, custom post type item, WooCommerce product, or navigation menu with one click.'
						),						
			'facebook'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/facebook.png',
						'site_url'		=>	'https://wpdevart.com/wordpress-facebook-like-box-plugin',
						'title'			=>	'Facebook Like Box',
						'description'	=>	'Our Facebook like box plugin will help you to display Facebook like box on your wesite, just add Facebook Like box widget to your sidebar and use it..'
						),
			'pre-order'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/pre-order.png',
						'site_url'		=>	'https://wpdevart.com/woocommerce-pre-order-plugin-with-deposits/',
						'title'			=>	'WooCommerce Pre-order',
						'description'	=>	'This plugin allows you to turn any product into a pre-order item with a release date and countdown.'
						),		
			'vertical_menu'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/vertical-menu.png',
						'site_url'		=>	'https://wpdevart.com/wordpress-vertical-menu-plugin/',
						'title'			=>	'WordPress Vertical Menu',
						'description'	=>	'WordPress Vertical Menu is a handy tool for adding nice vertical menus. You can add icons for your website vertical menus using our plugin.'
						),						
			'chart'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/chart-featured.png',
						'site_url'		=>	'https://wpdevart.com/wordpress-organization-chart-plugin/',
						'title'			=>	'WordPress Organization Chart',
						'description'	=>	'WordPress organization chart plugin is a great tool for adding organizational charts to your WordPress websites.'
						),
			'request-quote'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/request-quote.png',
						'site_url'		=>	'https://wpdevart.com/woocommerce-request-a-quote-plugin/',
						'title'			=>	'WooCommerce Request a Quote',
						'description'	=>	'This plugin is very useful if you need to collect quote requests, offer custom deals, and much more.'
						),						
			'wishlist-quick-view'=>array(
						'image_url'		=>	WPDEVART_URL.'css/images/featured_plugins/wishlist-quick-view.png',
						'site_url'		=>	'https://wpdevart.com/woocommerce-wishlist-quick-view-plugin/',
						'title'			=>	'WooCommerce Wishlist & Quick View',
						'description'	=>	'Its functionality allows site visitors to preview products in a quick view pop-up window and add them to their wishlist.'
						),	
		);
        $html = '';
        $html .= '<h1 class="wpda_featured_plugins_title">Featured Plugins</h1>';
        foreach ($plugins_array as $plugin) {
            $html .= '<div class="featured_plugin_main">';
            $html .= '<div class="featured_plugin_image"><a target="_blank" href="' . esc_url($plugin['site_url']) . '"><img src="' . esc_url($plugin['image_url']) . '"></a></div>';
            $html .= '<div class="featured_plugin_information">';
            $html .= '<div class="featured_plugin_title">';
            $html .= '<h4><a target="_blank" href="' . esc_url($plugin['site_url']) . '">' . esc_html($plugin['title']) . '</a></h4>';
            $html .= '</div>';
            $html .= '<p class="featured_plugin_description">' . esc_html($plugin['description']) . '</p>';
            $html .= '<a target="_blank" href="' . esc_url($plugin['site_url']) . '" class="blue_button">Check The Plugin</a>';
            $html .= '</div>';
            $html .= '<div style="clear:both"></div>';
            $html .= '</div>';
        }
        echo wp_kses($html, array(
            'h1' => array('class' => true),
            'div' => array('class' => true, 'style' => true),
            'a' => array('target' => true, 'href' => true, 'class' => true),
            'img' => array('src' => true),
            'h4' => array(),
            'p' => array('class' => true),
        ));
    }

    public function featured_themes() {
        $themes_array = array(
            'newspaper' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/newspaper.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-newspaper-theme/',
                'title' => 'Newspaper',
                'description' => 'Newspaper WDA is for publishers who want to create a professional and beautiful news website',
            ),
            'megastore' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/megastore.jpg',
                'site_url' => 'https://wpdevart.com/megastore-best-woocommerce-theme-for-wordpress/',
                'title' => 'MegaStore',
                'description' => 'MegaStore is one of the best WooCommerce themes available for WordPress.',
            ),
            'jevstore' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/jevstore.jpg',
                'site_url' => 'https://wpdevart.com/jewstore-best-wordpress-jewelry-store-theme/',
                'title' => 'JewStore',
                'description' => 'JewStore is a WordPress WooCommerce theme designed for jewelry stores and blogs.',
            ),
            'cakeshop' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/cakeshop.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-cake-shop-theme/',
                'title' => 'Cake Shop',
                'description' => 'WordPress Cake Shop is a multi-purpose WooCommerce-ready theme.',
            ),
            'fitness-and-gym' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/fitness-and-gym.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-fitness-gym-theme/',
                'title' => 'Fitness & Gym',
                'description' => 'Fitness & Gym is a dynamic, modern, and visually striking theme designed for fitness businesses.',
            ),
            'coffeeshop' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/coffeeshop.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-coffee-shop-cafe-theme/',
                'title' => 'Coffee Shop',
                'description' => 'It is a responsive and user-friendly theme designed specifically for coffee shop or cafe websites.',
            ),
            'weddingplanner' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/weddingplanner.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-wedding-planner-theme/',
                'title' => 'Wedding Planner',
                'description' => 'Wedding Planner is a responsive WordPress theme that is fully integrated with WooCommerce.',
            ),
            'tistore' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/tistore.jpg',
                'site_url' => 'https://wpdevart.com/tistore-best-ecommerce-theme-for-wordpress/',
                'title' => 'TiStore',
                'description' => 'TiStore is one of the best eCommerce WordPress themes that is fully integrated with WooCommerce.',
            ),
            'authorwriter' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/author-writer.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-author-writer-theme/',
                'title' => 'Author: Writer',
                'description' => 'It offers a modern design with features designed for showcasing books, author profiles, book sales, etc.',
            ),
            'ecommercemodernstore' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/ecommercemodernstore.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-ecommerce-modern-store-theme/',
                'title' => 'Ecommerce Modern Store',
                'description' => 'WordPress Ecommerce Modern Store theme is one of the best solutions if you want to create an online store.',
            ),
            'electrostore' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/electrostore.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-electronics-store-electro-theme/',
                'title' => 'ElectroStore',
                'description' => 'This is a responsive and WooCommerce-ready electronic store theme.',
            ),
            'jewelryshop' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/jewelryshop.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-jewelry-shop-theme/',
                'title' => 'Jewelry Shop',
                'description' => 'WordPress Jewelry Shop theme is designed specifically for jewelry websites, but of course, you can use this theme for other types of websites as well.',
            ),
            'fashionshop' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/fashionshop.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-fashion-shop-theme/',
                'title' => 'Fashion Shop',
                'description' => 'The Fashion Shop is one of the best responsive WordPress WooCommerce themes for creating a fashion store website.',
            ),
            'barbershop' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/barbershop.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-barbershop-theme/',
                'title' => 'Barbershop',
                'description' => 'WordPress Barbershop is another responsive and functional theme developed by our team.',
            ),
            'furniturestore' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/furniturestore.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-furniture-store-theme/',
                'title' => 'Furniture Store',
                'description' => 'This is a great option to quickly create an online store using our theme and the WooCommerce plugin. Our theme is fully integrated with WooCommerce.',
            ),
            'clothing' => array(
                'image_url' => WPDEVART_URL.'css/images/featured_themes/clothing.jpg',
                'site_url' => 'https://wpdevart.com/wordpress-clothing-theme/',
                'title' => 'Clothing',
                'description' => 'The Clothing WordPress theme is one of the best responsive eCommerce themes available for WordPress.',
            ),
        );
        $html = '';
        $html .= '<div class="wpdevart_main"><h1 class="wpda_featured_themes_title">Featured Themes</h1>';

        $html .= '<div class="div-container">';
        foreach ($themes_array as $theme) {
            $html .= '<div class="theme" data-slug="tistore"><div class="theme-img">';                
            $html .= ' <img src="'.esc_url(add_query_arg('ver', WPDEVART_VERSION, $theme['image_url'])).'" alt="' . esc_attr($theme['title']) . '">';
            $html .= '</div>';
            $html .= '<div class="theme-description">' . esc_html($theme['description']) . '</div>';
            $html .= '<div class="theme-name-container">'; 
            $html .= '<h2 class="theme-name">' . esc_html($theme['title']) . '</h2>';
            $html .= '<div class="theme-actions">';
            $html .= '<a target="_blank" aria-label="Check theme" class="button button-primary load-customize" href="' . esc_url($theme['site_url']) . '">Check Theme</a>';
            $html .= '</div></div></div>';
            
            
        }
        $html .= '</div></div>';
        echo wp_kses($html, array(
            'div' => array('class' => true, 'data-slug' => true),
            'h1' => array('class' => true),
            'img' => array('src' => true, 'alt' => true),
            'h2' => array('class' => true),
            'a' => array('target' => true, 'aria-label' => true, 'class' => true, 'href' => true),
        ));
    }
	
	public function uninstall_booking() {
		global $wpdb;
		if(isset( $_POST['uninstall_booking_data'] )   && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['uninstall_booking_data'] ) ), 'uninstall_booking')){
			$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . "wpdevart_calendars`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables.
			$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . "wpdevart_dates`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables.
			$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . "wpdevart_forms`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables.
			$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . "wpdevart_extras`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables.
			$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . "wpdevart_themes`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables.
			$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . "wpdevart_reservations`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables.
			$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . "wpdevart_payments`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables.
			$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . "wpdevart_mail_log`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables.
			$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . "wpdevart_transactions`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables.
			foreach(array('wpdevart_ical_feeds', 'wpdevart_ical_events', 'wpdevart_ical_log') as $table) {
				$wpdb->query("DROP TABLE IF EXISTS `" . $wpdb->prefix . $table . "`"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- explicit uninstall (manage_options page, nonce checked above) drops this plugin's own tables; the names are fixed.
			}
			do_action('wpdevart_booking_uninstall');
			delete_option("wpdevart_booking_schema");
			delete_option(wpdevart_bc_Designs::OPTION);
			delete_option("wpdevart_booking_version");
			delete_option("wpdevart_booking_version_new");
			/* the tables are not created again until the plugin is activated again */
			update_option("wpdevart_booking_uninstalled", 1);
			$plugin_file = plugin_basename(WPDEVART_PLUGIN_DIR . 'booking_calendar.php');
			?>
			<div id="message" class="updated fade">
			  <p><?php esc_html_e('The following Database Tables successfully deleted:','booking-calendar'); ?></p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_calendars,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_dates,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_forms,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_extras,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_themes,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_reservations,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_payments,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_mail_log,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_transactions,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_ical_feeds,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_ical_events,</p>
			  <p><?php echo esc_html($wpdb->prefix); ?>wpdevart_ical_log,</p>
			</div>
			<div class="wrap">
			  <h1><?php esc_html_e('Uninstall Booking Calendar','booking-calendar'); ?></h1>
			  <p><strong><a href="<?php echo esc_url(wp_nonce_url(admin_url('plugins.php?action=deactivate&plugin=' . rawurlencode($plugin_file)), 'deactivate-plugin_' . $plugin_file)); ?>"><?php esc_html_e('Click Here','booking-calendar'); ?></a><?php esc_html_e(' To Finish the Uninstallation','booking-calendar'); ?></strong></p>
			</div>
		  <?php
			return;
		}
		?>
		<div id="wpdevart_uninstal_container" class="wpdevart-list-container">
			<form method="post" action="admin.php?page=wpdevart-booking-uninstall" style="width:99%;">
			 <?php wp_nonce_field('uninstall_booking','uninstall_booking_data'); ?>
			    <div class="div-for-clear">
					<span class="admin_logo"></span>
					<h1><?php esc_html_e('Uninstall Booking calendar','booking-calendar'); ?></h1>
				</div>
				<p><?php esc_html_e('Deactivating Booking calendar plugin does not remove any data that may have been created. To completely remove this plugin, you can uninstall it here.','booking-calendar'); ?></p>
				<p style="color: #d63638;"><strong><?php esc_html_e('WARNING:','booking-calendar'); ?></strong> <?php esc_html_e('Once uninstalled, this can\'t be undone. You should use a Database Backup plugin of WordPress to back up all the data first.','booking-calendar'); ?></p>
				<p><strong><?php esc_html_e('The following Database Tables will be deleted:','booking-calendar'); ?></strong></p>
				<table class="widefat">
				  <thead>
					<tr>
					  <th><?php esc_html_e('Database Tables','booking-calendar'); ?></th>
					</tr>
				  </thead>
				  <tr>
					<td valign="top">
					  <ol>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_calendars</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_dates</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_forms</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_extras</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_themes</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_reservations</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_payments</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_mail_log</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_transactions</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_ical_feeds</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_ical_events</li>
						  <li><?php echo esc_html($wpdb->prefix); ?>wpdevart_ical_log</li>
					  </ol>
					</td>
				  </tr>
				</table>
				<p style="text-align: center;">
				  <?php esc_html_e('Do you really want to uninstall Booking Calendar?','booking-calendar'); ?>
				</p>
				<p style="text-align: center;">
				  <input type="checkbox" id="check_yes" value="yes" onchange="document.getElementById('wpdevart_uninstall').disabled = !this.checked;" />&nbsp;<label for="check_yes"><?php esc_html_e('Yes','booking-calendar'); ?></label>
				</p>
				<p style="text-align: center;">
				  <input type="submit" id="wpdevart_uninstall" value="<?php esc_attr_e('Uninstall','booking-calendar'); ?>" class="button-primary" disabled onclick="return confirm('<?php echo esc_js(__('All calendars, forms and reservations will be deleted. This can not be undone.','booking-calendar')); ?>');" />
				</p>
			</form>
		</div>
  <?php    
	}
	
	
}