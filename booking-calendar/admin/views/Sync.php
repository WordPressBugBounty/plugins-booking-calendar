<?php
class wpdevart_bc_ViewSync {

	/* The settings of one connection. */
	public function fields($calendars) {
		return array(
			'calendar_id' => array(
				'id'   => 'calendar_id',
				'title' => __('Calendar', 'booking-calendar'),
				'description' => __('The calendar on your site that belongs to this listing.', 'booking-calendar'),
				'valid_options' => $calendars,
				'type' => 'select',
				'pro' => 'extended',
				'default' => ''
			),
			'name' => array(
				'id'   => 'name',
				'title' => __('Name of the other site', 'booking-calendar'),
				'description' => __('For example Airbnb, Booking.com, VRBO or Google Calendar. Only you see this name.', 'booking-calendar'),
				'type' => 'text',
				'pro' => 'extended',
				'default' => ''
			),
			'url' => array(
				'id'   => 'url',
				'title' => __('iCal address of the other site', 'booking-calendar'),
				'description' => __('The other site gives you this address where it says "Export calendar" or "Sync calendars". The dates booked there are blocked in your calendar. Leave it empty if you only want to send your dates.', 'booking-calendar'),
				'type' => 'text',
				'pro' => 'extended',
				'default' => ''
			),
			'places' => array(
				'id'   => 'places',
				'title' => __('A booking from the other site takes', 'booking-calendar'),
				'description' => __('This matters only if a day of your calendar has more than one place.', 'booking-calendar'),
				'valid_options' => array(
					'one' => __('one place', 'booking-calendar'),
					'all' => __('all places of the day', 'booking-calendar')
				),
				'type' => 'select',
				'pro' => 'extended',
				'default' => 'one'
			),
			'skip_title' => array(
				'id'   => 'skip_title',
				'title' => __('Skip events with this text in the title', 'booking-calendar'),
				'description' => __('Airbnb, for example, also sends the days you closed there, with the title "Airbnb (Not available)". Write "Not available" here to import only the bookings. Separate several texts with a comma.', 'booking-calendar'),
				'type' => 'text',
				'pro' => 'extended',
				'default' => ''
			),
			'skip_free' => array(
				'id'   => 'skip_free',
				'title' => __('Skip events marked as "free"', 'booking-calendar'),
				'description' => __('In Google, Outlook and Apple calendars an event can be shown as busy or free. By default both block the dates.', 'booking-calendar'),
				'type' => 'checkbox',
				'pro' => 'extended',
				'default' => ''
			),
			'content' => array(
				'id'   => 'content',
				'title' => __('What the other site gets from you', 'booking-calendar'),
				'description' => __('Booking sites need only the busy days; they never get names or prices. For your own Google, Outlook or Apple calendar select the bookings.', 'booking-calendar'),
				'valid_options' => array(
					'busy' => __('Busy days (for Airbnb, Booking.com and other sites)', 'booking-calendar'),
					'bookings' => __('My bookings with guest names (for my own calendar)', 'booking-calendar')
				),
				'type' => 'select',
				'pro' => 'extended',
				'default' => 'busy'
			),
			'closed' => array(
				'id'   => 'closed',
				'title' => __('Also send the days I closed', 'booking-calendar'),
				'description' => __('The days with the status "Unavailable" in your calendar are busy on the other site too.', 'booking-calendar'),
				'type' => 'checkbox',
				'pro' => 'extended',
				'default' => 'on'
			),
			'details' => array(
				'id'   => 'details',
				'title' => __('Add the answers of the booking form', 'booking-calendar'),
				'description' => __('Your own calendar then also shows the e-mail, the phone and the other answers of the guest. Everyone who has the address of the calendar can read them.', 'booking-calendar'),
				'type' => 'checkbox',
				'pro' => 'extended',
				'default' => ''
			)
		);
	}

	public function head($messages = array(), $action = '') { ?>
		<div id="action-buttons" class="div-for-clear">
			<div class="div-for-clear">
				<span class="admin_logo dashicons dashicons-update" aria-hidden="true"></span>
				<h1><?php esc_html_e('Calendar Sync', 'booking-calendar'); ?></h1>
			</div>
			<?php if ($action !== '') { ?>
				<a href="<?php echo esc_url($action); ?>" class="action-link"><?php esc_html_e('Add connection', 'booking-calendar'); ?></a>
			<?php } ?>
		</div>
		<?php foreach ($messages as $class => $message) { ?>
			<div class="<?php echo esc_attr($class); ?> notice is-dismissible"><p><?php echo esc_html($message); ?></p></div>
		<?php }
	}

	public function intro() { ?>
		<div class="wpdevart-sync-intro">
			<p><?php esc_html_e('Connect your calendars with Airbnb, Booking.com, VRBO, Google Calendar and every other site that has an iCal (.ics) address. A date booked there is blocked here, and a date booked here is blocked there.', 'booking-calendar'); ?></p>
			<ol>
				<li><?php esc_html_e('Copy the iCal address of your calendar from the other site and save it here.', 'booking-calendar'); ?></li>
				<li><?php esc_html_e('Copy the address you get here and add it on the other site ("Import calendar" or "Sync calendars").', 'booking-calendar'); ?></li>
			</ol>
		</div>
		<?php
	}

	public function form($fields, $values) {
		foreach ($fields as $key => $field) {
			$function_name = 'wpdevart_callback_' . $field['type'];
			wpdevart_bc_Library::$function_name($field, isset($values[$key]) ? $values[$key] : $field['default']);
		}
	}

	/* The page in the versions without calendar sync. */
	public function locked($messages = array()) {
		$imported = wpdevart_bc_Blocked_Days::imported(); ?>
		<div id="wpdevart_sync_container" class="wpdevart-list-container">
			<?php $this->head($messages);
			if ($imported) { ?>
				<div class="wpdevart-sync-box">
					<h2><?php esc_html_e('Dates from other sites', 'booking-calendar'); ?></h2>
					<p><?php esc_html_e('These dates were read by the Extended version. They stay blocked, so nobody can book them twice, but they are not updated any more.', 'booking-calendar'); ?></p>
					<table class="wp-list-table widefat fixed pages wpdevart-table wpdevart-sync-log">
						<thead>
							<tr>
								<th><?php esc_html_e('Calendar', 'booking-calendar'); ?></th>
								<th><?php esc_html_e('Site', 'booking-calendar'); ?></th>
								<th><?php esc_html_e('Bookings', 'booking-calendar'); ?></th>
								<th><?php esc_html_e('Last read', 'booking-calendar'); ?></th>
								<th></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($imported as $row) { ?>
							<tr>
								<td><?php echo esc_html($row['title']); ?></td>
								<td><?php echo esc_html($row['name']); ?></td>
								<td data-label="<?php esc_attr_e('Bookings', 'booking-calendar'); ?>"><?php echo (int) $row['total']; ?></td>
								<td data-label="<?php esc_attr_e('Last read', 'booking-calendar'); ?>"><?php echo $row['last_ok'] ? esc_html(get_date_from_gmt($row['last_ok'], get_option('date_format') . ' ' . get_option('time_format'))) : '-'; ?></td>
								<td>
									<form action="admin.php?page=wpdevart-sync" method="post">
										<input type="hidden" name="task" value="free_dates">
										<input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
										<?php wp_nonce_field('calendar_sync', '_wpdevart_bc_nonce', false); ?>
										<button type="submit" class="button" onclick="return confirm('<?php echo esc_js(__('Free these dates? Guests can book them again.', 'booking-calendar')); ?>');"><?php esc_html_e('Free the dates', 'booking-calendar'); ?></button>
									</form>
								</td>
							</tr>
						<?php } ?>
						</tbody>
					</table>
				</div>
			<?php }
			$this->intro(); ?>
			<div class="wpdevart-sync-box wpdevart-sync-form">
				<h2><?php esc_html_e('New connection', 'booking-calendar'); ?> <span class="pro_feature" data-pro="extended">(Extended)</span></h2>
				<?php
				$fields = $this->fields(array('' => __('Calendar', 'booking-calendar')));
				$this->form($fields, array('name' => 'Airbnb'));
				?>
			</div>
		</div>
		<?php
	}
}
