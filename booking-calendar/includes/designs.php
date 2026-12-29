<?php
defined('ABSPATH') || die('Access Denied');

/*
 * Ready-made designs of the calendar and the form (Themes > Design).
 * A theme without a design keeps the classic look: no class, no extra CSS file.
 * The designs only change what visitors see; the calendars in the admin area keep the classic look.
 */
class wpdevart_bc_Designs {

	/* Is '1' when at least one theme uses a design, so that the CSS file is loaded in the head of the page. */
	const OPTION = 'wpdevart_booking_designs';

	/* Background, text and main colour are used for the pictures in the settings and as the base of own colours. */
	public static function all() {
		return array(
			'' => array(
				'title' => __('Classic', 'booking-calendar'),
				'description' => __('The look of the older versions, with the colors of "Styles and Colors"', 'booking-calendar'),
				'colors' => array('#ffffff', '#464646', '#85b70b')
			),
			'light' => array(
				'title' => __('Light', 'booking-calendar'),
				'description' => __('White card, clear lines, fits most sites', 'booking-calendar'),
				'colors' => array('#ffffff', '#1c2733', '#0b6e99')
			),
			'dark' => array(
				'title' => __('Dark', 'booking-calendar'),
				'description' => __('For sites with a dark background', 'booking-calendar'),
				'colors' => array('#171c22', '#eef2f5', '#7ccbee'),
				'pro' => 'extended'
			),
			'minimal' => array(
				'title' => __('Minimal', 'booking-calendar'),
				'description' => __('Black and white, no frames', 'booking-calendar'),
				'colors' => array('#ffffff', '#1a1a1a', '#1a1a1a'),
				'pro' => 'extended'
			),
			'rounded' => array(
				'title' => __('Rounded', 'booking-calendar'),
				'description' => __('Soft shapes and friendly colors', 'booking-calendar'),
				'colors' => array('#ffffff', '#3b2a33', '#b83468'),
				'pro' => 'extended'
			),
			'hotel' => array(
				'title' => __('Hotel', 'booking-calendar'),
				'description' => __('Warm paper, classic serif titles', 'booking-calendar'),
				'colors' => array('#fffdf8', '#2b2620', '#80602a'),
				'pro' => 'extended'
			)
		);
	}

	/* The design visitors see. In a version without this design it is Light; the saved choice does not change. */
	public static function current($options) {
		$design = isset($options['design']) && is_string($options['design']) ? $options['design'] : '';
		$all = self::all();
		if ($design === '' || !isset($all[$design])) {
			return '';
		}
		return wpdevart_bc_Library::is_pro($all[$design]) ? 'light' : $design;
	}

	/* Is there custom css in the theme (General > Custom css)? */
	private static function has_css($options) {
		return isset($options['custom_css']) && is_string($options['custom_css']) && trim($options['custom_css']) !== '';
	}

	/*
	 * Is the custom css used with the design? Css for the Classic look can make the texts of a design invisible, for example white texts
	 * for a dark head. A theme of an older version that already uses a design has no choice saved: its css stays in use.
	 */
	public static function uses_css($options) {
		return self::current($options) === '' || !isset($options['design_css']) || $options['design_css'] !== 'off';
	}

	/* A theme is saved: the choice is only kept for a design and a css, so it is made again when the owner changes from Classic to a design later. */
	public static function keep_css_choice($options) {
		if (empty($options['design']) || !self::has_css($options)) {
			unset($options['design_css']);
		}
		return $options;
	}

	/* The stay picker is a layout for stays of several days (Extended). */
	public static function is_stay($options) {
		return WPDEVART_PRO == 'extended' && self::current($options) !== ''
			&& isset($options['stay_picker']) && $options['stay_picker'] == 'on'
			&& isset($options['type_days_selection']) && $options['type_days_selection'] == 'multiple_days'
			&& !(isset($options['hours_enabled']) && $options['hours_enabled'] == 'on');
	}

	/* Classes of the calendar and the files it needs. */
	public static function classes($options) {
		$design = self::current($options);
		if ($design === '' || is_admin()) {
			return '';
		}
		self::enqueue();
		$stay = self::is_stay($options);
		do_action('wpdevart_booking_show_design', $design, $stay, $options);
		return ' wpdevart-design wpdevart-design-' . $design . ($stay ? ' wpdevart-stay' : '');
	}

	public static function enqueue() {
		wp_enqueue_style('wpdevart-designs', WPDEVART_URL . 'css/designs.css', array('wpdevartcalendar-style'), WPDEVART_VERSION);
	}

	/* The CSS file is loaded in the head only on sites that use a design. */
	public static function enqueue_in_head() {
		if (get_option(self::OPTION)) {
			self::enqueue();
		}
	}

	/* Looks again if a theme uses a design. */
	public static function refresh() {
		global $wpdb;
		$used = 0;
		foreach ((array) $wpdb->get_col('SELECT `value` FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE `value` LIKE \'%"design":%\'') as $value) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- this plugin's own table; no user data in the query.
			$options = json_decode((string) $value, true);
			if (is_array($options) && self::current($options) !== '') {
				$used = 1;
				break;
			}
		}
		if ((int) get_option(self::OPTION) !== $used) {
			update_option(self::OPTION, $used, true);
		}
	}

	/* The design of a new theme: like the other themes of the site. */
	public static function for_new_theme() {
		return get_option(self::OPTION) ? 'light' : '';
	}

	/* The cards of Themes > Design. */
	public static function gallery($args, $value) {
		$all = self::all();
		$value = is_string($value) && isset($all[$value]) ? $value : ''; ?>
		<div class="wpdevart-item-container wpdevart-designs-item">
			<div class="wpdevart-designs" id="wpdevart_wrap_design" role="radiogroup" aria-label="<?php echo esc_attr($args['title']); ?>">
			<?php foreach ($all as $key => $design) {
				/* a locked design that was chosen in the Extended version stays chosen */
				$locked = wpdevart_bc_Library::is_pro($design); ?>
				<label class="wpdevart-design-card<?php echo $locked ? ' locked' : ''; ?>">
					<input type="radio" name="design" value="<?php echo esc_attr($key); ?>" <?php checked($value, $key); ?><?php echo $locked ? ' class="pro-field"' : ''; ?>>
					<span class="wpdevart-design-picture picture-<?php echo esc_attr($key === '' ? 'classic' : $key); ?>" style="background-color:<?php echo esc_attr($design['colors'][0]); ?>;color:<?php echo esc_attr($design['colors'][1]); ?>;border-color:<?php echo esc_attr($design['colors'][2]); ?>" aria-hidden="true">
						<?php /* a small calendar: s = chosen days, b = booked days */
						foreach (str_split('.....bb.sss.....b.....b....') as $day) { ?><i<?php echo $day === 's' ? ' class="s" style="background-color:' . esc_attr($design['colors'][2]) . '"' : ($day === 'b' ? ' class="b"' : ''); ?>></i><?php } ?>
					</span>
					<span class="wpdevart-design-name"><?php echo esc_html($design['title']); ?> <?php echo wp_kses_post(wpdevart_bc_Library::print_field_pro_message($design)); ?></span>
					<span class="wpdevart-design-text"><?php echo esc_html($design['description']); ?></span>
				</label>
			<?php } ?>
			</div>
			<?php if (wpdevart_bc_Library::is_pro($all[$value])) { ?>
				<p class="wpdevart-design-note"><?php
				/* translators: 1: name of the chosen design, 2: name of the design that is shown. */
				echo esc_html(sprintf(__('The design "%1$s" is only in the Extended version. Your visitors see the design "%2$s".', 'booking-calendar'), $all[$value]['title'], $all['light']['title'])); ?></p>
			<?php } ?>
		</div>
		<?php
	}

	/* Custom css and the design: a note and the choice. js/admin_script.js shows it when a design is chosen and the theme has custom css. */
	public static function css_field($args, $value) { ?>
		<div class="wpdevart-with-css wpdevart-css-choice">
			<p class="wpdevart-design-note"><?php esc_html_e('This theme has custom css (General > Custom css). Css that was written for the design "Classic" can make the texts of another design hard to read, for example white texts on a white background.', 'booking-calendar'); ?></p>
			<input type="hidden" name="design_css" value="off">
			<?php wpdevart_bc_Library::wpdevart_callback_checkbox($args, $value === 'off' ? '' : 'on'); ?>
		</div>
		<?php
	}

	/* The same question below the custom css. */
	public static function css_note() { ?>
		<p class="wpdevart-design-note wpdevart-with-css"><?php esc_html_e('This theme uses a ready-made design. In the tab "Design" you choose if this css is used with it.', 'booking-calendar'); ?></p>
		<?php
	}

	/* The colors read from the page of the site (Extended); the other versions keep them. */
	public static function site_fields($args, $value) {
		foreach (array('site_accent', 'site_bg', 'site_text') as $key) { ?>
			<input type="hidden" name="<?php echo esc_attr($key); ?>" id="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr(isset($args['values'][$key]) && is_string($args['values'][$key]) ? $args['values'][$key] : ''); ?>">
		<?php }
	}

	/* The fields of Themes > Design. */
	public static function fields($values = array()) {
		$fields = array(
			'design' => array(
				'design' => array(
					'id' => 'design',
					'title' => __('Design', 'booking-calendar'),
					'type' => 'design',
					'default' => $values ? '' : self::for_new_theme()
				),
				'design_css' => array(
					'id' => 'design_css',
					'title' => __('Use my custom css with this design', 'booking-calendar'),
					'description' => __('Switch it on if the css was written for this design. If it is off, the css is not deleted: with the design "Classic" it works as before.', 'booking-calendar'),
					'type' => 'design_css',
					/* off when a design is chosen for a theme that had none and has a css */
					'default' => empty($values['design']) && self::has_css($values) ? 'off' : 'on'
				)
			),
			'colors' => array(
				'design_colors' => array(
					'id' => 'design_colors',
					'title' => __('Colors', 'booking-calendar'),
					'description' => __('"Colors of my site" takes the background, text and button colors of your WordPress theme. With a block theme the calendar follows every color change. With other themes open this page and save it again after you have changed the colors of your site.', 'booking-calendar'),
					'type' => 'select',
					'valid_options' => array(
						'design' => __('Colors of the design', 'booking-calendar'),
						'site' => __('Colors of my site', 'booking-calendar')
					),
					'pro' => 'extended',
					'default' => 'design'
				),
				'design_accent' => array(
					'id' => 'design_accent',
					'title' => __('Main color', 'booking-calendar'),
					'description' => __('For the chosen days and the button. Empty: the color of the design.', 'booking-calendar'),
					'type' => 'color',
					'pro' => 'pro',
					'default' => ''
				),
				'design_bg' => array(
					'id' => 'design_bg',
					'title' => __('Background', 'booking-calendar'),
					'description' => __('Empty: the color of the design.', 'booking-calendar'),
					'type' => 'color',
					'pro' => 'pro',
					'default' => ''
				),
				'design_text' => array(
					'id' => 'design_text',
					'title' => __('Text color', 'booking-calendar'),
					'description' => __('Empty: the color of the design. If the text would be hard to read on the background, black or white is used.', 'booking-calendar'),
					'type' => 'color',
					'pro' => 'pro',
					'default' => ''
				),
				'site_colors' => array(
					'id' => 'site_colors',
					'title' => '',
					'type' => 'site_colors',
					'values' => $values,
					'default' => ''
				)
			),
			'stay_picker' => array(
				'stay_picker' => array(
					'id' => 'stay_picker',
					'title' => __('Stay picker', 'booking-calendar'),
					'description' => __('For rentals and hotels: the stay is drawn as one band, days for arrival or departure only are marked, and a summary with the price stays in view. It works when visitors choose several days, not with hours.', 'booking-calendar'),
					'type' => 'checkbox',
					'pro' => 'extended',
					'default' => ''
				)
			)
		);
		if (WPDEVART_PRO != 'extended') {
			$fields['live_preview'] = array(
				'live_preview' => array(
					'id' => 'live_preview',
					'title' => __('Live preview', 'booking-calendar'),
					'description' => __('Shows the calendar next to the settings and changes it while you edit the design, colors, fonts and texts.', 'booking-calendar'),
					'type' => 'checkbox',
					'pro' => 'extended',
					'default' => ''
				)
			);
		}
		return $fields;
	}
}
