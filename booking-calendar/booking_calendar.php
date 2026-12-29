<?php

/**
 * Plugin Name: Booking calendar, Appointment Booking System
 * Plugin URI: https://wpdevart.com/wordpress-booking-calendar-plugin/
 * Author URI: https://wpdevart.com 
 * Description: WordPress Booking Calendar plugin is an awesome tool to create a booking system for your website. Create booking calendars in a few minutes.
 * Version: 3.4.1
 * Author: WpDevArt
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Requires at least: 4.7
 * Requires PHP: 5.6
 * Text Domain: booking-calendar
 * Domain Path: /languages
 */

defined('ABSPATH') || die('Access Denied');
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_calendar {

	protected $version = "3.4.1";
	protected $prefix = 'wpdevart';
	public $options;
	public static $booking_count = 1;
	/* The widgets of a page that were already shown: every calendar needs its own number. */
	public static $widget_count = 0;
	/* Version of the database tables, the same number in the Free, Pro and Extended plugin (see wpdevart_bc_install_database::update_schema()). */
	const SCHEMA = 6;


	function __construct() {
		$this->setup_constants();		//Setup constants
		$this->require_files();
		$this->call_base_filters();		//Function for the main filters (hooks)
		$this->create_admin_menu();		//Function for creating admin menu
		add_shortcode(WPDEVART_PLUGIN_PREFIX . "_booking_calendar", array($this, 'shortcodes'));
		add_shortcode(WPDEVART_PLUGIN_PREFIX . "_my_bookings", array($this, 'my_bookings'));
	}

	/**
	 * Setup constants
	 **/
	private function setup_constants() {
		$upload_dir = wp_upload_dir();
		if (! defined('WPDEVART_PLUGIN_DIR')) {
			define('WPDEVART_PLUGIN_DIR', trailingslashit(plugin_dir_path(__FILE__)));
		}
		if (! defined('WPDEVART_PLUGIN_PREFIX')) {
			define('WPDEVART_PLUGIN_PREFIX', $this->prefix);
		}
		if (! defined('WPDEVART_URL')) {
			define('WPDEVART_URL', trailingslashit(plugins_url('', __FILE__)));
		}
		if (! defined('WPDEVART_VERSION')) {
			define('WPDEVART_VERSION', $this->version);
		}
		if (!defined('WPDEVART_PRO')) {
			define('WPDEVART_PRO', "free");
		}
		if (!defined('wpdevart_booking_support_url')) {
			define('wpdevart_booking_support_url', "https://wordpress.org/support/plugin/booking-calendar/#new-post");
		}
		if (!defined('WPDEVART_UPLOADS')) {
			define('WPDEVART_UPLOADS', $upload_dir['basedir'] . '/booking_calendar/');
		}
		if (!defined('WPDEVART_UPLOADS_URL')) {
			define('WPDEVART_UPLOADS_URL', $upload_dir['baseurl'] . '/booking_calendar/');
		}
		if (!defined('WPDEVART_PLUGIN_URL')) {
			define('WPDEVART_PLUGIN_URL', "https://wpdevart.com/wordpress-booking-calendar-plugin/");
		}
	}

	/**
	 * Require files
	 **/
	private function require_files() {
		require_once(WPDEVART_PLUGIN_DIR . 'includes/currency_list.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/wpdevart_lib.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/mail_log.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/bookings.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/blocked_days.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/day_form.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/designs.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/extras.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/block.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/wpdevart_check.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/booking_class.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/widgets/widget-booking_calendar.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/payments.php');
		require_once(WPDEVART_PLUGIN_DIR . 'includes/main_class.php');
		/* parts that are only in the Pro or Extended plugin */
		foreach (array('pro', 'extended') as $edition) {
			if (is_file(WPDEVART_PLUGIN_DIR . 'includes/' . $edition . '/load.php')) {
				require_once(WPDEVART_PLUGIN_DIR . 'includes/' . $edition . '/load.php');
			}
		}
	}

	private function create_admin_menu() {
		// Registration of file that is responsible for admin menu
		require_once(WPDEVART_PLUGIN_DIR . 'includes/admin_menu.php');
		// Creation of admin menu object type 
		$wpdevart_admin_menu = new wpdevart_bc_admin_menu(array('menu_name' => 'Booking'));
		//Hook that will connect admin menu with class
		add_action('admin_menu', array($wpdevart_admin_menu, 'create_menu'));
	}

	/*############  Shortcodes function ################*/

	public function shortcodes($attr) {
		extract(shortcode_atts(array(
			'id' => null
		), $attr, WPDEVART_PLUGIN_PREFIX));
		if (empty($id)) {
			return;
		}
		$id = intval($id);
		$result = $this->wpdevart_booking_calendar($id);
		self::$booking_count += 1;
		return  $result;
	}


	/* A field where guests ask for a link to their bookings (Extended); the other versions show nothing instead of the shortcode. */
	public function my_bookings() {
		return (string) apply_filters('wpdevart_booking_my_bookings', '');
	}

	/*
	 * The Uninstall page deletes the tables; when the plugin is activated again they are created like for a new site. An older
	 * version left the numbers of the version and of the tables behind, so the plugin also looks if the tables are there.
	 */
	public static function on_activation($network_wide = false) {
		require_once(WPDEVART_PLUGIN_DIR . 'includes/install_database.php');
		$database = new wpdevart_bc_install_database();
		$sites = $network_wide && is_multisite() && function_exists('get_sites') ? get_sites(array('fields' => 'ids', 'number' => 1000)) : array(0);
		foreach ($sites as $site) {
			if ($site) {
				switch_to_blog($site);
			}
			if (get_option('wpdevart_booking_uninstalled') || !$database->has_tables()) {
				delete_option('wpdevart_booking_uninstalled');
				delete_option('wpdevart_booking_version');
				delete_option('wpdevart_booking_version_new');
				delete_option('wpdevart_booking_schema');
			}
			if ($site) {
				restore_current_blog();
			}
		}
	}

	public function install_databese() {
		require_once(WPDEVART_PLUGIN_DIR . 'includes/install_database.php');
		$wpdevart_bc_install_database = new wpdevart_bc_install_database();
		$version = get_option("wpdevart_booking_version_new");
		$new_version = $this->version;
		$recreate_db = false;
		if (isset($_GET['task']) && $_GET['task'] == 'recreate_db' && isset($_GET['_wpdevart_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpdevart_nonce'])), 'recreate_db_action')) {
			$recreate_db = current_user_can(wpdevart_bc_Library::get_capability('global_settings_page'));
		}
		if (get_option('wpdevart_booking_uninstalled')) {
			/* with tables: an older version of the plugin was used in between and has created them again */
			if (!$recreate_db && !$wpdevart_bc_install_database->has_tables()) {
				return;
			}
			delete_option('wpdevart_booking_uninstalled');
		}
		if (!$version && !get_option("wpdevart_booking_version")) {
			$wpdevart_bc_install_database->install_databese();
			add_option("wpdevart_booking_version_new", $new_version, '', 'no');
			wpdevart_bc_Designs::refresh();
		} elseif (($version && version_compare($version, $new_version, '<')) || get_option("wpdevart_booking_version") != "0" || $recreate_db) {
			$version = !$version ? "10.10" : get_option("wpdevart_booking_version_new");
			$wpdevart_bc_install_database->update_databese($version, $recreate_db);
			update_option("wpdevart_booking_version_new", $new_version, "", "no");
			update_option("wpdevart_booking_version", "0");
		}
		$schema = (int) get_option("wpdevart_booking_schema");
		if (($schema < self::SCHEMA && !get_transient('wpdevart_booking_schema_wait')) || $recreate_db) {
			if (!$recreate_db && !$wpdevart_bc_install_database->has_tables()) {
				/* an older Pro or Extended version was uninstalled: it deleted the tables, but left its version number */
				$wpdevart_bc_install_database->install_databese();
				wpdevart_bc_Designs::refresh();
			}
			$wpdevart_bc_install_database->update_schema($recreate_db ? 0 : $schema);
			$ready = $wpdevart_bc_install_database->schema_version();
			update_option("wpdevart_booking_schema", max($schema, $ready));
			if ($ready < self::SCHEMA) {
				/* the tables could not be created: tried again in an hour, not on every page */
				set_transient('wpdevart_booking_schema_wait', 1, HOUR_IN_SECONDS);
			}
		}
		wpdevart_bc_BookingCalendar::protect_upload_dir();
	}

	/*############  Required scripts function ################*/

	public function registr_requeried_scripts() {
		load_plugin_textdomain('booking-calendar', false, basename(dirname(__FILE__)) . '/languages'); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- loads the translations bundled in the plugin's own languages/ folder, which WordPress does not load automatically.
		wp_enqueue_script('jquery-ui-datepicker');
		if (!is_admin()) {
			$scheme = is_ssl() ? "https" : "http";
			wp_register_script('wpdevart-booking-script', WPDEVART_URL . 'js/booking.js', array("jquery"), WPDEVART_VERSION, false);
			wp_localize_script('wpdevart-booking-script', WPDEVART_PLUGIN_PREFIX, array(
				'ajaxUrl'         => admin_url('admin-ajax.php', $scheme),
				'ajaxNonce'       => wp_create_nonce('wpdevart_ajax_nonce'),
				'required' => __("is required.", 'booking-calendar'),
				'confirm_email' => __("do not match.", 'booking-calendar'),
				'file_size' => __(" The file size is too large!", 'booking-calendar'),
				'file_type' => __(" The file type not allowed!", 'booking-calendar'),
				'emailValid' => __("Enter the valid email address.", 'booking-calendar'),
				'send_error' => __("Sorry, something went wrong. Please try again.", 'booking-calendar'),
				'date' => __("Date", 'booking-calendar'),
				'hour' => __("Hour", 'booking-calendar'),
				'less' => __("Less", 'booking-calendar'),
				'more' => __("More", 'booking-calendar')
			));
			wp_enqueue_script('wpdevart-booking-script');
			wp_enqueue_script('wpdevart-script', WPDEVART_URL . 'js/script.js', array("jquery"), WPDEVART_VERSION, false);
			/* Google reCAPTCHA: registered here, loaded (in the footer) only by a form that shows a reCAPTCHA field */
			wp_register_script("wpdevart-recaptcha", "https://www.google.com/recaptcha/api.js?onload=wpdevartRecaptchaInit&render=explicit", array("jquery", "wpdevart-booking-script"), WPDEVART_VERSION, true);
		}
		wp_enqueue_script('scrollto', WPDEVART_URL . 'js/jquery.scrollTo-min.js', array("jquery"), WPDEVART_VERSION, false);
		wp_enqueue_style('jquery-ui',  WPDEVART_URL . 'css/jquery-ui.css', array(), WPDEVART_VERSION);
		wp_enqueue_style('wpdevart-font-awesome', WPDEVART_URL . 'css/font-awesome/font-awesome.css', array(), WPDEVART_VERSION);
		wp_enqueue_style('wpdevart-style', WPDEVART_URL . 'css/style.css', array(), WPDEVART_VERSION);
		wp_enqueue_style('wpdevart-effects', WPDEVART_URL . 'css/effects.css', array(), WPDEVART_VERSION);
		wp_enqueue_style('wpdevartcalendar-style', WPDEVART_URL . 'css/booking.css', array(), WPDEVART_VERSION);
		if (!is_admin()) {
			wpdevart_bc_Designs::enqueue_in_head();
		}
	}

	/*############  Call filters function ################*/

	public function call_base_filters() {

		add_action('init',  array($this, 'registr_requeried_scripts'));
		add_filter('gettext_booking-calendar', array($this, 'correct_english'), 10, 2);
		//if (!isset($_GET['action']) || $_GET['action'] != 'deactivate') {
		add_action('admin_init', array($this, 'install_databese'));
		//}
		/*GDPR*/
		add_filter('admin_init', array($this, 'wpdevart_privacy_policy'));
		add_filter('wp_privacy_personal_data_exporters', array($this, 'wpdevart_plugin_exporter'), 10);
		add_filter('wp_privacy_personal_data_erasers', array($this, 'wpdevart_plugin_eraser'), 10);

		add_action('wp_ajax_wpdevart_add_field', array($this, 'wpdevart_add_field'));

		add_action('wp_ajax_wpdevart_add_extra_field', array($this, 'wpdevart_add_extra_field'));

		add_action('wp_ajax_wpdevart_add_extra_field_item', array($this, 'wpdevart_add_extra_field_item'));

		add_action('wp_ajax_nopriv_wpdevart_ajax', array($this, 'wpdevart_ajax'));
		add_action('wp_ajax_wpdevart_ajax', array($this, 'wpdevart_ajax'));

		add_action('wp_ajax_nopriv_wpdevart_get_interval_dates', array($this, 'wpdevart_get_interval_dates'));
		add_action('wp_ajax_wpdevart_get_interval_dates', array($this, 'wpdevart_get_interval_dates'));

		add_action('wp_ajax_nopriv_wpdevart_form_ajax', array($this, 'wpdevart_form_ajax'));
		add_action('wp_ajax_wpdevart_form_ajax', array($this, 'wpdevart_form_ajax'));

		add_action('wp_ajax_nopriv_wpdevart_payment_ajax', array($this, 'wpdevart_payment_ajax'));
		add_action('wp_ajax_wpdevart_payment_ajax', array($this, 'wpdevart_payment_ajax'));
		/**/
		add_action('wp_ajax_nopriv_wpdevart_payment', array($this, 'wpdevart_payment'));
		add_action('wp_ajax_wpdevart_payment', array($this, 'wpdevart_payment'));
		/**/
		add_action('wp_ajax_wpdevart_quick_update', array($this, 'wpdevart_quick_update'));
		add_action('wp_ajax_wpdevart_day_values', array($this, 'wpdevart_day_values'));

		add_action('wp_ajax_nopriv_wpdevart_refresh_nonce', array($this, 'wpdevart_refresh_nonce'));
		add_action('wp_ajax_wpdevart_refresh_nonce', array($this, 'wpdevart_refresh_nonce'));

		add_action('wp_ajax_nopriv_wpdevart_captcha', array($this, 'wpdevart_captcha'));
		add_action('wp_ajax_wpdevart_captcha', array($this, 'wpdevart_captcha'));

		add_action('wp_ajax_wpdevart_export', array($this, 'wpdevart_export'));
	}


	private static function get_now() {
		$now = gmdate('Y-m-d H:i:s');
		$tz_string     = get_option('timezone_string');
		if ($tz_string) {
			try {
				$tz = new DateTimeZone($tz_string);
			} catch (Exception $e) {
				$tz = '';
			}

			if ($tz) {
				$now = new DateTime('now', $tz);
				$now = $now->format('Y-m-d H:i:s');
			}
		}
		return $now;
	}

	/*GDPR*/
	public function wpdevart_plugin_exporter($exporters) {
		$exporters['wpdevart-booking-calendar'] = array(
			'exporter_friendly_name' => __('Booking Calendar WpDevArt', 'booking-calendar'),
			'callback' => array($this, 'wpdevart_exporter'),
		);
		return $exporters;
	}

	public function wpdevart_exporter($email_address, $page = 1) {
		global $wpdb;
		$export_items = array();
		$limit = 200;
		$page = max(1, (int) $page);
		/* only the reservations of this address: a part of an address must never match other people */
		$rows = $email_address == '' ? array() : $wpdb->get_results($wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "wpdevart_reservations WHERE FIND_IN_SET(%s, REPLACE(email, ' ', '')) ORDER BY id LIMIT %d,%d", trim($email_address), ($page - 1) * $limit, $limit));
		$payment_props = array(
			'payment_price'      => __('Payment Price', 'booking-calendar'),
			'ip'      => __('Ip', 'booking-calendar'),
			'payment_address'      => __('Payment Address', 'booking-calendar'),
			'payment_info'      => __('Payment Info', 'booking-calendar'),
			'modified_date'      => __('Payment Date', 'booking-calendar'),
		);
		$cals = array();
		foreach ($rows as $row) {
			if (!isset($cals[$row->calendar_id])) {
				$ids = $wpdb->get_row($wpdb->prepare('SELECT theme_id,form_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $row->calendar_id));
				$theme = $ids ? json_decode((string) $wpdb->get_var($wpdb->prepare('SELECT value FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d', $ids->theme_id)), true) : array();
				$cals[$row->calendar_id] = array(
					'form' => $ids ? $ids->form_id : 0,
					'billing' => isset($theme['billing_address_form']) ? $theme['billing_address_form'] : 0,
					'shipping' => isset($theme['shipping_address_form']) ? $theme['shipping_address_form'] : 0,
				);
			}
			$cal = $cals[$row->calendar_id];
			$props = array(
				array(__('Reservation Day', 'booking-calendar'), $row->single_day),
				array(__('Reservation Check In', 'booking-calendar'), $row->check_in),
				array(__('Reservation Check Out', 'booking-calendar'), $row->check_out),
				array(__('Start Hour', 'booking-calendar'), $row->start_hour),
				array(__('End Hour', 'booking-calendar'), $row->end_hour),
				array(__('Total Price', 'booking-calendar'), $row->total_price),
				array(__('Reservation Form Information', 'booking-calendar'), $this->get_form_data($row->form, $row->calendar_id, $cal['form'])),
				array(__('Billing Form Information', 'booking-calendar'), $this->get_form_data($row->address_billing, $row->calendar_id, $cal['billing'], "billing_info_")),
				array(__('Shipping Form Information', 'booking-calendar'), $this->get_form_data($row->address_shipping, $row->calendar_id, $cal['shipping'], "shipping_info_")),
				array(__('Reservation Created Date', 'booking-calendar'), $row->date_created),
			);
			$payments = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_payments WHERE res_id=%d', $row->id));
			foreach ($payments as $payment) {
				foreach ($payment_props as $key => $name) {
					$props[] = array($name, $payment->{$key});
				}
			}
			$transactions = (int) get_option('wpdevart_booking_schema') >= 2 ? $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_transactions WHERE res_id=%d', $row->id)) : array();
			foreach ($transactions as $payment) {
				$props[] = array(__('Payment', 'booking-calendar'), implode(', ', array_filter(array(get_date_from_gmt($payment->created), $payment->gateway, $payment->status, (float) $payment->amount . ' ' . $payment->currency, $payment->transaction_id, $payment->info))));
			}
			$data_to_export = array();
			foreach ($props as $prop) {
				if (!empty($prop[1])) {
					$data_to_export[] = array('name' => $prop[0], 'value' => $prop[1]);
				}
			}
			if (!empty($data_to_export)) {
				$export_items[] = array(
					'group_id' => 'reservation',
					'group_label' => __('Booking Calendar Reservation Data', 'booking-calendar'),
					'item_id' => 'reservation-' . $row->id,
					'data' => $data_to_export,
				);
			}
		}
		/* the e-mail log, 200 e-mails with every page */
		$mails = array();
		if ($email_address != '' && wpdevart_bc_Mail_Log::has_table()) {
			$mails = $wpdb->get_results($wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "wpdevart_mail_log WHERE FIND_IN_SET(%s, REPLACE(recipient, ' ', '')) ORDER BY id LIMIT %d,%d", trim($email_address), ($page - 1) * $limit, $limit));
		}
		foreach ($mails as $mail) {
			$export_items[] = array(
				'group_id' => 'booking-mail',
				'group_label' => __('Booking Calendar E-mail Log', 'booking-calendar'),
				'item_id' => 'booking-mail-' . $mail->id,
				'data' => array(
					array('name' => __('Date', 'booking-calendar'), 'value' => get_date_from_gmt($mail->created)),
					array('name' => __('To', 'booking-calendar'), 'value' => $mail->recipient),
					array('name' => __('E-mail', 'booking-calendar'), 'value' => $mail->subject),
				),
			);
		}

		return array(
			'data' => $export_items,
			'done' => count($rows) < $limit && count($mails) < $limit,
		);
	}

	public function wpdevart_plugin_eraser($erasers) {
		$erasers['wpdevart-booking-calendar'] = array(
			'eraser_friendly_name' => __('Booking Calendar WpDevArt', 'booking-calendar'),
			'callback'             => array($this, 'wpdevart_eraser'),
		);
		return $erasers;
	}

	public function wpdevart_eraser($email_address, $page = 1) {
		global $wpdb;
		if (empty($email_address)) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}
		$removed = false;
		/* only the reservations of this address (and their payments and uploaded files); the settings of the site owner are never touched */
		$rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "wpdevart_reservations WHERE FIND_IN_SET(%s, REPLACE(email, ' ', ''))", trim($email_address)), ARRAY_A);
		foreach ($rows as $row) {
			$payments = (int) get_option('wpdevart_booking_schema') >= 2 ? $wpdb->get_col($wpdb->prepare('SELECT id FROM ' . $wpdb->prefix . 'wpdevart_transactions WHERE res_id=%d', $row['id'])) : array();
			$deleted = $wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE id=%d', $row['id']));
			if ($deleted) {
				/* the days are free again; the guest gets no e-mail */
				if ($row['status'] == 'approved') {
					wpdevart_bc_Bookings::places($row, false);
				}
				wpdevart_bc_Bookings::event('deleted', $row);
			}
			$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_payments WHERE res_id=%d', $row['id']));
			foreach ($payments as $payment_id) {
				$wpdb->query($wpdb->prepare('DELETE FROM ' . $wpdb->prefix . 'wpdevart_transactions WHERE id=%d', $payment_id));
			}
			if ($deleted) {
				$removed = true;
				foreach ((array) json_decode((string) $row['form'], true) as $value) {
					if (is_string($value) && strpos($value, '/booking_calendar/') !== false) {
						$file = WPDEVART_UPLOADS . wp_basename((string) wp_parse_url($value, PHP_URL_PATH));
						if (is_file($file)) {
							wp_delete_file($file);
						}
					}
				}
			}
		}
		if (wpdevart_bc_Mail_Log::has_table() && $wpdb->query($wpdb->prepare("DELETE FROM " . $wpdb->prefix . "wpdevart_mail_log WHERE FIND_IN_SET(%s, REPLACE(recipient, ' ', ''))", trim($email_address)))) {
			$removed = true;
		}

		return array(
			'items_removed' => $removed,
			'items_retained' => false,
			'messages' => array(),
			'done' => true,
		);
	}

	public function wpdevart_privacy_policy() {
		$title = __('Booking Calendar WpDevArt', "booking-calendar");

		$text = __('Booking Calendar WpDevArt(free and premium versions) has the opportunity for submitting forms and extras. When users submit forms or extras, they can also provide personal information, such as name, email, addresses, phone number and so on. All this data will be saved in WordPress database, so you need to receive user agreement when they submit booking forms(or extras). Also, you need to get the user agreement when you delete or export their data upon their request. In accordance with GDPR, you need to be sure that all information is protected and the other services that you are using also observe data protection. In this case, you have liability, so check other services privacy policy as well and tell them to follow to the GDPR.', "booking-calendar");

		if (! function_exists('wp_add_privacy_policy_content')) {
			return;
		}
		wp_add_privacy_policy_content(
			'Booking Calendar WpDevArt', // section name
			'<h3>' . $title . '</h3>' . '<p class="wp-policy-help">' . $text . '</p>' // content
		);
	}

	public function get_form_data($form, $cal_id, $form_id, $type = "") {
		global $wpdb;
		if ($form) {
			$form_value = json_decode((string) $form, true);
			$form_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $form_id));
			if ($form_info) {
				$form_info = json_decode((string) $form_info, true);
				if (isset($form_info['apply']) || isset($form_info['save'])) {
					array_shift($form_info);
				}
				foreach ($form_info as $key => $form_fild_info) {
					if (isset($form_value["wpdevart_" . $type . $key])) {
						$form_info[$key]["value"] = $form_value["wpdevart_" . $type . $key];
					} else {
						$form_info[$key]["value"] = "";
					}
				}
			} else {
				$form_info = array();
			}
		} else {
			$form_info = array();
		}
		$value = "";
		if (count($form_info)) {
			foreach ($form_info as $form_fild_data) {
				if ($form_fild_data["type"] == "upload" && trim($form_fild_data["value"]) != "")
					$field_val = "<a href='" . esc_url($form_fild_data["value"]) . "' target='_blank'>" . esc_html__("File", 'booking-calendar') . "</a>";
				else
					$field_val = wpdevart_bc_Library::answer_html($form_fild_data["value"]);
				$value .= "<strong>" . esc_html($form_fild_data["label"]) . ":</strong> " . $field_val . "<br />";
			}
		}

		return $value;
	}
	/*GDPR*/

	/* A page from a page cache can hold an expired nonce. The booking script then asks for a fresh one and sends its request again. */
	public function wpdevart_refresh_nonce() {
		nocache_headers();
		wp_send_json_success(array('nonce' => wp_create_nonce('wpdevart_ajax_nonce')));
	}

	/* The first texts of the plugin have some spelling mistakes. They stay in the code, because they are the keys of all translations; the English text is corrected here. */
	public function correct_english($translation, $text) {
		static $texts = array(
			'Action after submition' => 'Action after submission',
			'Message after submition' => 'Message after submission',
			'Display days status texts below calendare' => 'Display days status texts below calendar',
			'Enable instant approve for success payment' => 'Enable instant approval for successful payment',
			'Enable number of night' => 'Enable number of nights',
			"Enable notification when email doesn't send" => 'Show a message when the email could not be sent',
			'Google ReCapthcha' => 'Google reCAPTCHA',
			'Maximm hours count' => 'Maximum hours count',
			'Minumum booking day' => 'Minimum booking days',
			'Minumum booking day error message' => 'Minimum booking days error message',
			'Minumum booking hour error message' => 'Minimum booking hours error message',
			'Number Availabile' => 'Number available',
			'Paymant Information' => 'Payment Information',
			'Selct the action after users submit the booking form' => 'Select the action after users submit the booking form',
			'Select this if you need approve the booking requests after payment success' => 'Select this if you need to approve the booking requests after a successful payment',
			'Select this if you need approve the booking requests instantly, without moderation' => 'Select this if you need to approve the booking requests instantly, without moderation',
			'Add a simple hour field(hh:mm) using "Add Hour" button or use our default hours button "Add Default", that will add 24 fields with 1 hour inteval for all day. Use 24 hour format.' => 'Add a simple hour field (hh:mm) using the "Add Hour" button, or use the "Add Default" button to add 24 fields with a 1 hour interval for the whole day. Use the 24 hour format.',
			'I accept to agree to the Terms & Conditions.' => 'I agree to the Terms & Conditions.',
			'Your request has been successfully received. We are waiting you!' => 'Your request has been successfully received. We are waiting for you!',
			'You must select  less than [max] days' => 'You can select up to [max] days',
			'You must select  less than [max] hours' => 'You can select up to [max] hours',
			'You must select  more than [max] days' => 'You can select up to [max] days',
			'You must select  more than [max] hour' => 'You can select up to [max] hours',
			'You must select at least [min] hour' => 'You must select at least [min] hours',
			"Email on approved to administrator doesn't send" => 'The approval email to the administrator could not be sent',
			"Email on approved to user doesn't send" => 'The approval email to the user could not be sent',
			"Email on book to administrator doesn't send" => 'The booking email to the administrator could not be sent',
			"Email on book to user doesn't send" => 'The booking email to the user could not be sent',
			"Email on canceled to user doesn't send" => 'The cancellation email to the user could not be sent',
			"Email on delete to user doesn't send" => 'The rejection email to the user could not be sent',
			' The file type not allowed!' => ' This file type is not allowed!',
			' The file size is too large!' => ' The file is too large!',
			'The following Database Tables successfully deleted:' => 'The following database tables were deleted:',
		);
		return ($translation === $text && isset($texts[$text])) ? $texts[$text] : $translation;
	}

	public function wpdevart_captcha() {
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_nonce')) {
			die('Request has failed.');
		}
		$response = isset($_POST['wpdevart_captcha']) ? sanitize_text_field(wp_unslash($_POST['wpdevart_captcha'])) : "";
		$global_settings = get_option("wpdevartec_settings") === false ? array() :  json_decode(get_option("wpdevartec_settings"), true);
		$secret = isset($global_settings["recaptcha_private_key"]) ? $global_settings["recaptcha_private_key"] : "";
		$verify = ($response !== "") ? wp_remote_post("https://www.google.com/recaptcha/api/siteverify", array('body' => array('secret' => $secret, 'response' => $response))) : false;
		if (is_array($verify) && ! is_wp_error($verify)) {
			$captcha_success = json_decode(wp_remote_retrieve_body($verify));
			if (is_object($captcha_success) && !empty($captcha_success->success)) {
				/* the booking request (save_reserv) accepts this answer once, for 10 minutes */
				set_transient('wpdevart_rc_' . md5($response), 1, 10 * MINUTE_IN_SECONDS);
				echo 1;
			} else {
				echo 0;
			}
		} else {
			echo 0;
		}

		wp_die();
	}

	/*Export*/
	public function wpdevart_export() {
		$capability = wpdevart_bc_Library::get_capability('reservation_page');
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_nonce') || !current_user_can($capability)) {
			die('Request has failed.');
		}
		require_once(WPDEVART_PLUGIN_DIR . 'admin/controllers/Reservations.php');
		$controller = new wpdevart_bc_ControllerReservations();
		$controller->export_as_csv();
		wp_die();
	}

	public function wpdevart_booking_calendar($id = 0, $res_id = 0, $date = '', $ajax = false, $selected = array(), $data = array(), $submit = "", $widget = false, $hours = array()) {
		if ($res_id && is_admin()) {
			$this->edit_booking($res_id);
		}
		$main_class = new wpdevart_Main($id, $widget);
		$id = intval($id);	
		ob_start();
		echo $main_class->main_booking_calendar($id, $res_id, $date, $ajax, $selected, $data, $submit, $hours); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar/form HTML (with inline script) built by wpdevart_Main::main_booking_calendar() (includes/main_class.php, includes/booking_class.php), which escapes the dynamic values where it builds them.
		return ob_get_clean();
	}

	public function wpdevart_booking_calendar_res($id = 0, $date = '', $ajax = false) {
		$main_class = new wpdevart_Main($id);
		echo $main_class->main_booking_calendar_res($date, $ajax); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar HTML built by wpdevart_Main::main_booking_calendar_res() (includes/main_class.php, includes/booking_class.php), which escapes the dynamic values where it builds them.
	}

	/* The calendar is shown for a booking that is edited: its own places are free. */
	private function edit_booking($res_id) {
		$res_id = intval($res_id);
		if ($res_id > 0 && wpdevart_bc_Library::can_manage_reservations() && wpdevart_bc_Library::can_edit_reservation($res_id)) {
			wpdevart_bc_Blocked_Days::edit(wpdevart_bc_Bookings::get($res_id));
		}
	}

	public function  wpdevart_get_interval_dates() {
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_nonce')) {
			die('Request has failed.');
		}
		$this->edit_booking(isset($_GET['wpdevart_reserv_id']) ? intval($_GET['wpdevart_reserv_id']) : 0);
		$main_class = new wpdevart_Main();
		$main_class->wpdevart_get_interval_dates();
	}

	public function wpdevart_ajax() {
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_nonce')) {
			die('Request has failed.');
		}
		$id = isset($_POST['wpdevart_id']) ? intval($_POST['wpdevart_id']) : 0;
		$this->edit_booking(isset($_POST['wpdevart_reserv_id']) ? intval($_POST['wpdevart_reserv_id']) : 0);
		$main_class = new wpdevart_Main($id, false);
		$main_class->main_ajax();
		wp_die();
	}

	public function wpdevart_form_ajax() {
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_nonce')) {
			die('Request has failed.');
		}
		$id = isset($_POST['wpdevart_id']) ? intval($_POST['wpdevart_id']) : 0;
		$main_class = new wpdevart_Main($id, false);
		$main_class->main_form_ajax();
		wp_die();
	}

	public function wpdevart_payment_ajax() {
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_nonce')) {
			die('Request has failed.');
		}
		$main_class = new wpdevart_Main();
		$main_class->main_payment_ajax();
		wp_die();
	}

	public function wpdevart_payment() {
		$task = isset($_GET['task']) ? sanitize_key(wp_unslash($_GET['task'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PayPal IPN (server-to-server) and PayPal return link cannot send a nonce, see below.
		if ($task !== 'paypal_notify' && $task !== 'paypal_cancel') {
			/* the payments of the Extended version: return from PayPal or Stripe and their webhooks; every task checks its request itself */
			if ($task !== '' && has_action('wpdevart_booking_payment_task_' . $task)) {
				do_action('wpdevart_booking_payment_task_' . $task);
				wp_die();
			}
			wp_die('Request has failed.', '', array('response' => 400));
		}
		/*
		 * No nonce here: PayPal's server-to-server notification (IPN) and its browser return cannot send one.
		 * paypal_notify is verified with PayPal itself and checked against the reservation,
		 * paypal_cancel requires a signed link (see admin/controllers/Payment.php).
		 */
		require_once(WPDEVART_PLUGIN_DIR . 'admin/controllers/Payment.php');
		$controller = new wpdevart_bc_ControllerPayments();
		$controller->perform();
		wp_die();
	}

	public function wpdevart_quick_update() {
		$capability = wpdevart_bc_Library::get_capability('reservation_page');
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_nonce') || !current_user_can($capability)) {
			die('Request has failed.');
		}
		$main_class = new wpdevart_Main();
		$main_class->main_quick_update();
		wp_die();
	}

	/* The saved values of the days that were chosen on the Calendars page. */
	public function wpdevart_day_values() {
		$id = isset($_POST['wpdevart_id']) ? intval($_POST['wpdevart_id']) : 0;
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_nonce', false) || !current_user_can(wpdevart_bc_Library::get_capability('calendar_page')) || !wpdevart_bc_Library::can_edit_item('wpdevart_calendars', $id, 'calendar_page')) {
			wp_send_json_error(null, 403);
		}
		$from = isset($_POST['wpdevart_from']) ? sanitize_text_field(wp_unslash($_POST['wpdevart_from'])) : '';
		$to = isset($_POST['wpdevart_to']) ? sanitize_text_field(wp_unslash($_POST['wpdevart_to'])) : '';
		nocache_headers();
		wp_send_json_success(wpdevart_bc_Day_Form::load($id, $from, $to));
	}

	public function wpdevart_add_field() {
		$capability = wpdevart_bc_Library::get_capability('form_page');
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_form_nonce') || !current_user_can($capability)) {
			die('Request has failed.');
		}
		$type = isset($_POST['wpdevart_field_type']) ? str_replace('_field', '', sanitize_key(wp_unslash($_POST['wpdevart_field_type']))) : '';
		if (!method_exists('wpdevart_bc_Library', 'wpdevart_form_' . $type)) {
			die('Request has failed.');
		}
		$max_id = isset($_POST['wpdevart_field_max']) ? intval($_POST['wpdevart_field_max']) : 0;
		$count =  isset($_POST['wpdevart_field_count'])  ? intval($_POST['wpdevart_field_count']) : 0;
		$args =  array(
			'name'   => 'form_field' . ($max_id + 1 + $count),
			'label' => __('New ' . $type . ' Field', 'booking-calendar'), // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- the label depends on the field type being added; kept as a runtime lookup so the existing translation of "New countries Field" (literal in includes/textfortr.php) still applies.
			'type' => $type,
			'default' => ''
		);
		$function_name = "wpdevart_form_" . $type;
		wpdevart_bc_Library::$function_name($args, array('label' => __('New ' . $type . ' Field', 'booking-calendar'))); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- same runtime lookup as above.
		wp_die();
	}

	public function wpdevart_add_extra_field() {
		$capability = wpdevart_bc_Library::get_capability('extra_page');
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_form_nonce') || !current_user_can($capability)) {
			die('Request has failed.');
		}
		$max_id =  isset($_POST['wpdevart_extra_field_max'])  ? intval($_POST['wpdevart_extra_field_max']) : 0;
		$count = isset($_POST['wpdevart_extra_field_count'])  ? intval($_POST['wpdevart_extra_field_count']) : 0;
		$args =  array(
			'name'   => 'extra_field' . ($max_id + 1 + $count),
			'label' => __('New Extra', 'booking-calendar'),
			'type' => 'extras_field',
			'items' => array(
				'field_item1' => array(
					'name' => 'field_item1',
					'label' => '1',
					'operation' => '+',
					'price_type' => 'price',
					'price_percent' => '0',
					'order' => '1'
				),
				'field_item2' => array(
					'name' => 'field_item2',
					'label' => '2',
					'operation' => '+',
					'price_type' => 'price',
					'price_percent' => '0',
					'order' => '2'
				),
				'field_item3' => array(
					'name' => 'field_item3',
					'label' => '3',
					'operation' => '+',
					'price_type' => 'price',
					'price_percent' => '0',
					'order' => '3'
				)
			),
			'default' => ''
		);
		wpdevart_bc_Library::wpdevart_extras_field($args, $args);
		wp_die();
	}

	public function wpdevart_add_extra_field_item() {
		$capability = wpdevart_bc_Library::get_capability('extra_page');
		if (!check_ajax_referer('wpdevart_ajax_nonce', 'wpdevart_form_nonce') || !current_user_can($capability)) {
			die('Request has failed.');
		}
		$max_id = isset($_POST['wpdevart_extra_field_item_max']) ? intval($_POST['wpdevart_extra_field_item_max']) : 0;
		$extra_field = isset($_POST['wpdevart_extra_field']) ? sanitize_text_field(wp_unslash($_POST['wpdevart_extra_field'])) : '';
		$count = isset($_POST['wpdevart_extra_field_item_count']) ? intval($_POST['wpdevart_extra_field_item_count']) : 0;
		$args =  array(
			'name' => 'field_item' . ($max_id + 1 + $count),
			'label' => ($max_id + 1),
			'operation' => '+',
			'price_type' => 'price',
			'price_percent' => '0',
			'order' => ($max_id + 1)
		);
		wpdevart_bc_Library::wpdevart_extras_field_item($extra_field, $args);
		wp_die();
	}
}
register_activation_hook(__FILE__, array('wpdevart_bc_calendar', 'on_activation'));
$wpdevart_booking = new wpdevart_bc_calendar(); // Creation of the main object
