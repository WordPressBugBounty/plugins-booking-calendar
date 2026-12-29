<?php
class wpdevart_bc_ViewMaillog {
	public $model_obj;

	public function __construct($model) {
		$this->model_obj = $model;
	}

	public function display($messages = array()) {
		$user = wp_get_current_user();
		$test_to = isset($_POST['test_to']) ? sanitize_text_field(wp_unslash($_POST['test_to'])) : $user->user_email; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display only: the value is shown again in the form.
		$test_theme = isset($_POST['test_theme']) ? absint($_POST['test_theme']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display only: the value is shown again in the form.
		$not_sent = isset($_POST['mail_log_show']) && $_POST['mail_log_show'] === 'not_sent'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only filter of this list.
		$page = isset($_POST['wpdevart_page']) ? max(1, absint($_POST['wpdevart_page'])) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display-only page number of this list.
		$has_table = wpdevart_bc_Mail_Log::has_table();
		$days = wpdevart_bc_Mail_Log::days();
		$total = $has_table ? $this->model_obj->count_rows($not_sent) : 0;
		$rows = $has_table ? $this->model_obj->get_rows($page, $not_sent) : array();
		$format = get_option('date_format') . ' ' . get_option('time_format');
		?>
		<div id="wpdevart_mail_log_container" class="wpdevart-list-container">
			<div id="action-buttons" class="div-for-clear">
				<div class="div-for-clear">
					<span class="admin_logo dashicons dashicons-email-alt" aria-hidden="true"></span>
					<h1><?php esc_html_e('E-mail log', 'booking-calendar'); ?></h1>
				</div>
			</div>
			<?php foreach ($messages as $class => $message) { ?>
				<div class="<?php echo esc_attr($class); ?> notice is-dismissible"><p><?php echo esc_html($message); ?></p></div>
			<?php } ?>
			<form action="admin.php?page=wpdevart-mail-log" method="post" id="mail_test_form" class="wpdevart-mail-test">
				<h2><?php esc_html_e('Send test e-mail', 'booking-calendar'); ?></h2>
				<p><?php esc_html_e('The test e-mail uses the sender and the mail settings of the selected theme, like a booking e-mail to a user.', 'booking-calendar'); ?></p>
				<div class="wpdevart-mail-test-fields">
					<label><?php esc_html_e('Send to', 'booking-calendar'); ?>
						<input type="email" name="test_to" value="<?php echo esc_attr($test_to); ?>" required>
					</label>
					<label><?php esc_html_e('Theme', 'booking-calendar'); ?>
						<select name="test_theme">
							<?php foreach ($this->model_obj->get_themes() as $theme) { ?>
								<option value="<?php echo (int) $theme->id; ?>" <?php selected($test_theme, (int) $theme->id); ?>><?php echo esc_html($theme->title); ?></option>
							<?php } ?>
						</select>
					</label>
					<button type="submit" class="action-link"><?php esc_html_e('Send', 'booking-calendar'); ?></button>
				</div>
				<input type="hidden" name="task" value="send_test">
				<?php wp_nonce_field('mail_log', '_wpdevart_bc_nonce', false); ?>
			</form>
			<form action="admin.php?page=wpdevart-mail-log" method="post" id="mail_log_form">
				<h2><?php esc_html_e('Sent e-mails', 'booking-calendar'); ?></h2>
				<p>
					<?php
					if ($days) {
						/* translators: %d: number of days. */
						echo esc_html(sprintf(_n('E-mails are kept in this list for %d day. The text of an e-mail is not saved.', 'E-mails are kept in this list for %d days. The text of an e-mail is not saved.', $days, 'booking-calendar'), $days));
					} else {
						esc_html_e('The e-mail log is turned off.', 'booking-calendar');
					}
					if (current_user_can(wpdevart_bc_Library::get_capability('global_settings_page'))) { ?>
						<a href="<?php echo esc_url(admin_url('admin.php?page=wpdevart-global-settings')); ?>"><?php esc_html_e('Change this in Global Settings', 'booking-calendar'); ?></a>
					<?php } ?>
				</p>
				<div class="wpdevart-mail-log-tools div-for-clear">
					<select name="mail_log_show" aria-label="<?php esc_attr_e('Show', 'booking-calendar'); ?>" onchange="jQuery('#mail_log_form .wpdevart_page').val(1); this.form.submit();">
						<option value="all"><?php esc_html_e('All e-mails', 'booking-calendar'); ?></option>
						<option value="not_sent" <?php selected($not_sent); ?>><?php esc_html_e('Not sent', 'booking-calendar'); ?></option>
					</select>
					<?php if ($total && !$not_sent) { ?>
						<button type="submit" name="task" value="delete_all" class="action-link delete-link" onclick="return confirm('<?php echo esc_js(__('Delete? This can not be undone.', 'booking-calendar')); ?>');"><?php esc_html_e('Delete all', 'booking-calendar'); ?></button>
					<?php } ?>
				</div>
				<?php wpdevart_bc_Library::items_nav($page, $total, 'mail_log_form'); ?>
				<table class="wp-list-table widefat fixed pages wpdevart-table wpdevart-mail-log">
					<thead>
						<tr>
							<th class="mail-date"><?php esc_html_e('Date', 'booking-calendar'); ?></th>
							<th><?php esc_html_e('To', 'booking-calendar'); ?></th>
							<th><?php esc_html_e('E-mail', 'booking-calendar'); ?></th>
							<th class="mail-booking"><?php esc_html_e('Reservation', 'booking-calendar'); ?></th>
							<th class="mail-result"><?php esc_html_e('Result', 'booking-calendar'); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $row) { ?>
						<tr>
							<td class="mail-date"><?php echo esc_html(get_date_from_gmt($row->created, $format)); ?></td>
							<td class="mail-to"><?php echo esc_html($row->recipient !== '' ? str_replace(',', ', ', $row->recipient) : '-'); ?></td>
							<td><?php echo esc_html(wpdevart_bc_Mail_Log::type_name($row->type)); ?><br><span class="mail-subject"><?php echo esc_html($row->subject); ?></span></td>
							<td class="mail-booking"><?php echo (int) $row->res_id ? '#' . (int) $row->res_id : '-'; ?></td>
							<td class="mail-result">
								<?php if ((int) $row->sent) { ?>
									<span class="mail-ok"><?php esc_html_e('Sent', 'booking-calendar'); ?></span>
								<?php } else { ?>
									<span class="mail-error"><?php esc_html_e('Not sent', 'booking-calendar'); ?></span><br><?php echo esc_html($row->error); ?>
								<?php } ?>
							</td>
						</tr>
					<?php }
					if (!$rows) { ?>
						<tr><td colspan="5"><?php esc_html_e('No e-mails found.', 'booking-calendar'); ?></td></tr>
					<?php } ?>
					</tbody>
				</table>
				<?php wp_nonce_field('mail_log', '_wpdevart_bc_nonce', false); ?>
			</form>
		</div>
		<?php
	}
}
