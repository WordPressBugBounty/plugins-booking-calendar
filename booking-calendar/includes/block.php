<?php
defined('ABSPATH') || die('Access Denied');

/*
 * The block "Booking Calendar" of the block editor. It shows the same as the shortcode [wpdevart_booking_calendar id="1"].
 * Older WordPress versions without block.json (before 5.5) keep using the shortcode and the widget.
 */
class wpdevart_bc_Block {

	const NAME = 'wpdevart/booking-calendar';

	public static function init() {
		/* after the styles of the calendar (priority 10) */
		add_action('init', array(__CLASS__, 'register'), 20);
		add_action('enqueue_block_editor_assets', array(__CLASS__, 'editor_data'));
	}

	public static function register() {
		if (!function_exists('register_block_type_from_metadata')) {
			return;
		}
		if (!wp_style_is('wpdevart-designs', 'registered')) {
			wp_register_style('wpdevart-designs', WPDEVART_URL . 'css/designs.css', array('wpdevartcalendar-style'), WPDEVART_VERSION);
		}
		/* the editor shows blocks in a frame that only gets the styles of the blocks */
		$styles = apply_filters('wpdevart_booking_editor_styles', array('wpdevart-font-awesome', 'wpdevart-style', 'wpdevart-effects', 'wpdevartcalendar-style', 'wpdevart-designs'));
		wp_register_style('wpdevart-block-editor', WPDEVART_URL . 'css/block_editor.css', $styles, WPDEVART_VERSION);
		wp_register_script('wpdevart-block-editor', WPDEVART_URL . 'js/block.js', array('wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render'), WPDEVART_VERSION, true);
		register_block_type_from_metadata(WPDEVART_PLUGIN_DIR . 'blocks/booking-calendar', array(
			'render_callback' => array(__CLASS__, 'render')
		));
	}

	/* The calendars the user can choose and the texts of the block. */
	public static function editor_data() {
		if (!wp_script_is('wpdevart-block-editor', 'registered')) {
			return;
		}
		global $wpdb;
		$calendars = array();
		$own = wpdevart_bc_Library::is_restricted_user('calendar_page') ? wpdevart_bc_Library::own_calendar_ids() : null;
		foreach ((array) $wpdb->get_results('SELECT id, title FROM ' . $wpdb->prefix . 'wpdevart_calendars ORDER BY id', ARRAY_A) as $row) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table; no user data in the query.
			if ($own === null || in_array((int) $row['id'], $own, true)) {
				$calendars[] = array('id' => (int) $row['id'], 'title' => wpdevart_bc_Library::translated_text($row['title']) . ' (ID ' . (int) $row['id'] . ')');
			}
		}
		wp_localize_script('wpdevart-block-editor', 'wpdevart_block', array(
			'calendars' => $calendars,
			'url' => current_user_can(wpdevart_bc_Library::get_capability('calendar_page')) ? admin_url('admin.php?page=wpdevart-calendars') : '',
			'texts' => array(
				'title' => __('Booking Calendar', 'booking-calendar'),
				'calendar' => __('Calendar', 'booking-calendar'),
				'choose' => __('Choose a calendar', 'booking-calendar'),
				'choose_help' => __('Choose the calendar to show here.', 'booking-calendar'),
				'none' => __('There are no calendars yet.', 'booking-calendar'),
				'add' => __('Add a calendar', 'booking-calendar'),
				'edit' => __('Edit the days and prices', 'booking-calendar'),
				'missing' => __('This calendar was deleted. Choose another calendar.', 'booking-calendar')
			)
		));
	}

	public static function render($attributes) {
		$id = isset($attributes['id']) ? absint($attributes['id']) : 0;
		if (!$id) {
			return '';
		}
		if (defined('REST_REQUEST') && REST_REQUEST) {
			global $wpdb;
			if (!$wpdb->get_var($wpdb->prepare('SELECT id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $id))) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table.
				return '';
			}
			/* the editor asks for every block separately: the number keeps the styles of two calendars on one page apart */
			wpdevart_bc_calendar::$booking_count = 100000 + $id;
		}
		$calendar = do_shortcode('[' . WPDEVART_PLUGIN_PREFIX . '_booking_calendar id="' . $id . '"]');
		$wrapper = function_exists('get_block_wrapper_attributes') ? get_block_wrapper_attributes() : 'class="wp-block-wpdevart-booking-calendar"';
		return '<div ' . $wrapper . '>' . $calendar . '</div>';
	}
}
wpdevart_bc_Block::init();
