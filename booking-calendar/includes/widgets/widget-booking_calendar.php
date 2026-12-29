<?php
defined('ABSPATH') || die('Access Denied');
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */

class wpdevart_bc_Widget extends WP_Widget {

    function __construct(){
		$widget = array('description' => __( 'Displays Booking Calendar WpDevArt', 'booking-calendar' ));
		$control = array('width' => 400, 'height' => 500);
		parent::__construct(false, $name = 'Booking Calendar WpDevArt', $widget, $control);
	}

    function widget($args, $instance) {
        extract($args);
		$title = isset($instance['title']) ? sanitize_text_field($instance['title']) : '';
		$id = isset($instance['id']) ? sanitize_text_field($instance['id']) : 0;
        echo $before_widget; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sidebar wrapper markup supplied by the theme (register_sidebar()) through the widget $args.
		if ( $title ) {
			echo $before_title . esc_html($title) . $after_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $before_title/$after_title are the theme's sidebar wrapper markup (register_sidebar()); the title itself is escaped.
		}	
		$calendar_class = new wpdevart_bc_calendar();
		$calendar = $calendar_class->wpdevart_booking_calendar($id, 0, "", false, array(),array(),"",true);
		echo $calendar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar/form HTML (with inline script) returned by wpdevart_bc_calendar::wpdevart_booking_calendar(), built by includes/main_class.php and includes/booking_class.php, which escape the dynamic values where they build them.
		wpdevart_bc_calendar::$widget_count += 1;
        echo $after_widget; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sidebar wrapper markup supplied by the theme (register_sidebar()) through the widget $args.
    }

    function update($new_instance, $old_instance) {
        $instance = $old_instance;
        $instance['title'] = sanitize_text_field($new_instance['title']);
        $instance['id'] = sanitize_text_field($new_instance['id']);

        return $instance;
    }

    function form($instance) {
		global $wpdb;
        $title = ( isset($instance['title']) ) ? $instance['title'] : '';
        $ids = ( isset($instance['id']) ) ? $instance['id'] : '';
		$calendar_rows = $wpdb->get_results('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_calendars',ARRAY_A);
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php esc_html_e('Title:', 'booking-calendar'); ?></label>
            <input type="text" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" value="<?php echo esc_attr($title); ?>" class="widefat" />
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('id')); ?>">
        <?php esc_html_e('Calendar to display', 'booking-calendar'); ?>
            </label>
        <?php
        if($calendar_rows) {?>
            <select id="<?php echo esc_attr($this->get_field_id('id')); ?>" name="<?php echo esc_attr($this->get_field_name('id')); ?>">
                <?php foreach ($calendar_rows as $calendar_row) { ?>
                    <option value="<?php echo esc_attr($calendar_row["id"]); ?>" <?php selected($ids, $calendar_row["id"]); ?>><?php echo esc_html($calendar_row["title"]); ?></option>
                <?php } ?>
            </select>
        <?php } else {
			echo "There are no calendars.";
		} ?>
        </p>
<?php
    }

}
add_action('widgets_init', 'wpdevart_bc_register_widget');

function wpdevart_bc_register_widget(){
	return register_widget("wpdevart_bc_Widget");
}

