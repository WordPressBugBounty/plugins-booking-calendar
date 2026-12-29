<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- queries on this plugin's own custom tables; the only concatenated parts are $wpdb->prefix and the condition of where(), which contains only integer ids. */
class wpdevart_bc_ModelMaillog {
	const PER_PAGE = 20;

	/* A user who can not see the calendars of other users sees only the e-mails about the own calendars. */
	private function where($not_sent = false) {
		global $wpdb;
		$where = $not_sent ? 'sent=0' : '1=1';
		$own = wpdevart_bc_Library::own_reservations_condition();
		if ($own !== '') {
			$where .= ' AND res_id IN (SELECT id FROM ' . $wpdb->prefix . 'wpdevart_reservations WHERE ' . $own . ')';
		}
		return $where;
	}

	public function get_rows($page, $not_sent) {
		global $wpdb;
		return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_mail_log WHERE ' . $this->where($not_sent) . ' ORDER BY id DESC LIMIT %d,%d', ($page - 1) * self::PER_PAGE, self::PER_PAGE));
	}

	public function count_rows($not_sent) {
		global $wpdb;
		return (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'wpdevart_mail_log WHERE ' . $this->where($not_sent));
	}

	public function delete_all() {
		global $wpdb;
		$wpdb->query('DELETE FROM ' . $wpdb->prefix . 'wpdevart_mail_log WHERE ' . $this->where());
	}

	/* The themes the user can open: a test e-mail uses the sender and the mail settings of a theme. */
	public function get_themes() {
		global $wpdb;
		if (wpdevart_bc_Library::is_restricted_user('theme_page')) {
			return $wpdb->get_results($wpdb->prepare('SELECT id, title FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE user_id=%d ORDER BY id', get_current_user_id()));
		}
		return $wpdb->get_results('SELECT id, title FROM ' . $wpdb->prefix . 'wpdevart_themes ORDER BY id');
	}

	public function get_theme($id) {
		global $wpdb;
		if (!in_array($id, array_map('intval', wp_list_pluck($this->get_themes(), 'id')), true)) {
			return array();
		}
		$theme = json_decode((string) $wpdb->get_var($wpdb->prepare('SELECT value FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d', $id)), true);
		return is_array($theme) ? $theme : array();
	}
}
