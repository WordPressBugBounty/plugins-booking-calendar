<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_ModelReservations {
	private $user_id = 1;
	private $user_role = "";
	private $permission = false;

	public function __construct() {
		$current_user = get_current_user_id();
		$current_user_info = get_userdata($current_user);
		if ($current_user_info) {
			$current_user_info = $current_user_info->roles;
		}
		$role = isset($current_user_info[0]) ? $current_user_info[0] : "";
		$this->user_id = $current_user;
		$this->user_role = $role;
		$this->permission = wpdevart_bc_Library::page_access('calendar_page');
	}
	/*############  Reservations rows function ################*/

	public function get_reservations_rows($id, $type = "OBJECT") {
		if (isset($_POST['apply_filter'])) {
			if (! isset($_POST['_wpdevart_bc_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpdevart_bc_nonce'])), 'action_item')) {
				die('Sorry, your nonce did not verify.');
			}
		}
		global $wpdb;
		$id = (int) $id;
		$calendar_id = (int) wpdevart_bc_Library::get_value("calendar_id", 0);
		$where = array();
		$limit = (self::page_number() - 1) * 20;
		$reserv_order_by = ((isset($_POST['order_by']) && $_POST['order_by'] != "") ? sanitize_key(wp_unslash($_POST['order_by'])) :  'id');
		if (! in_array($reserv_order_by, array('id', 'calendar_id', 'single_day', 'check_in', 'check_out', 'start_hour', 'end_hour', 'currency', 'count_item', 'price', 'total_price', 'extras', 'extras_price', 'form', 'address_billing', 'address_shipping', 'email', 'name', 'status', 'payment_method', 'payment_status', 'date_created', 'is_new', 'sale_percent', 'sale_type', 'lang'), true)) {
			$reserv_order_by = 'id';
		}
		$reserv_order = ((isset($_POST['asc_desc']) && $_POST['asc_desc'] == 'asc') ? 'asc' : 'desc');
		$reserv_order_by = ' ORDER BY `' . $reserv_order_by . '` ' . $reserv_order;
		$reserv_status = (isset($_POST['reserv_status']) && is_array($_POST['reserv_status'])) ? array_map('sanitize_text_field', wp_unslash($_POST['reserv_status'])) : array();
		$reserv_period_start = isset($_POST["reserv_period_start"]) ? sanitize_text_field(wp_unslash($_POST["reserv_period_start"])) : '';
		$reserv_period_end = isset($_POST["reserv_period_end"]) ? sanitize_text_field(wp_unslash($_POST["reserv_period_end"])) : '';
		$wpdevart_serch = isset($_POST['wpdevart_serch']) ? sanitize_text_field(wp_unslash($_POST['wpdevart_serch'])) : '';
		if ($calendar_id !== 0)
			$where[] = ' calendar_id=' . $calendar_id;
		elseif (wpdevart_bc_Library::own_reservations_condition() !== '')
			$where[] = wpdevart_bc_Library::own_reservations_condition();
		if ($id != 0) {
			$where[] = ' id= ' . $id . '';
		}
		$where = implode(" AND ", $where);
		if ($where != '') {
			$_where = "WHERE " . $where;
			$where = $_where . " AND ";
		} else {
			$_where = "";
			$where = "WHERE ";
		}

		if (count($reserv_status) != 0) {
			if (($reserv_period_start != '') && ($reserv_period_end != '')) {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT " . $wpdb->prefix . "wpdevart_reservations.*, " . $wpdb->prefix . "wpdevart_payments.* FROM " . $wpdb->prefix . "wpdevart_reservations LEFT JOIN " . $wpdb->prefix . "wpdevart_payments ON " . $wpdb->prefix . "wpdevart_reservations.id=" . $wpdb->prefix . "wpdevart_payments.res_id " . $where . " status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") AND  (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) AND (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s) " . $reserv_order_by . " LIMIT %d,20", array_merge($reserv_status, array($reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end, $like, $like, $like, $json_like, $limit))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids and $reserv_order_by a whitelisted column name plus asc/desc.
				} else {
					$query = $wpdb->prepare("SELECT " . $wpdb->prefix . "wpdevart_reservations.*, " . $wpdb->prefix . "wpdevart_payments.* FROM " . $wpdb->prefix . "wpdevart_reservations LEFT JOIN " . $wpdb->prefix . "wpdevart_payments ON " . $wpdb->prefix . "wpdevart_reservations.id=" . $wpdb->prefix . "wpdevart_payments.res_id " . $where . " status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") AND  (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) " . $reserv_order_by . " LIMIT %d,20", array_merge($reserv_status, array($reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end, $limit))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids and $reserv_order_by a whitelisted column name plus asc/desc.
				}
			} else {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT " . $wpdb->prefix . "wpdevart_reservations.*, " . $wpdb->prefix . "wpdevart_payments.* FROM " . $wpdb->prefix . "wpdevart_reservations LEFT JOIN " . $wpdb->prefix . "wpdevart_payments ON " . $wpdb->prefix . "wpdevart_reservations.id=" . $wpdb->prefix . "wpdevart_payments.res_id " . $where . " status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") AND (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s) " . $reserv_order_by . " LIMIT %d,20", array_merge($reserv_status, array($like, $like, $like, $json_like, $limit))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids and $reserv_order_by a whitelisted column name plus asc/desc.
				} else {
					$query = $wpdb->prepare("SELECT " . $wpdb->prefix . "wpdevart_reservations.*, " . $wpdb->prefix . "wpdevart_payments.* FROM " . $wpdb->prefix . "wpdevart_reservations LEFT JOIN " . $wpdb->prefix . "wpdevart_payments ON " . $wpdb->prefix . "wpdevart_reservations.id=" . $wpdb->prefix . "wpdevart_payments.res_id " . $where . " status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") " . $reserv_order_by . " LIMIT %d,20", array_merge($reserv_status, array($limit))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids and $reserv_order_by a whitelisted column name plus asc/desc.
				}
			}
		} else {
			if (($reserv_period_start != '') && ($reserv_period_end != '')) {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT " . $wpdb->prefix . "wpdevart_reservations.*, " . $wpdb->prefix . "wpdevart_payments.* FROM " . $wpdb->prefix . "wpdevart_reservations LEFT JOIN " . $wpdb->prefix . "wpdevart_payments ON " . $wpdb->prefix . "wpdevart_reservations.id=" . $wpdb->prefix . "wpdevart_payments.res_id " . $where . " (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) AND (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s) " . $reserv_order_by . " LIMIT %d,20",  $reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end, $like, $like, $like, $json_like, $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids and $reserv_order_by a whitelisted column name plus asc/desc.
				} else {
					$query = $wpdb->prepare("SELECT " . $wpdb->prefix . "wpdevart_reservations.*, " . $wpdb->prefix . "wpdevart_payments.* FROM " . $wpdb->prefix . "wpdevart_reservations LEFT JOIN " . $wpdb->prefix . "wpdevart_payments ON " . $wpdb->prefix . "wpdevart_reservations.id=" . $wpdb->prefix . "wpdevart_payments.res_id " . $where . " (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) " . $reserv_order_by . " LIMIT %d,20",  $reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end, $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids and $reserv_order_by a whitelisted column name plus asc/desc.
				}
			} else {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT " . $wpdb->prefix . "wpdevart_reservations.*, " . $wpdb->prefix . "wpdevart_payments.* FROM " . $wpdb->prefix . "wpdevart_reservations LEFT JOIN " . $wpdb->prefix . "wpdevart_payments ON " . $wpdb->prefix . "wpdevart_reservations.id=" . $wpdb->prefix . "wpdevart_payments.res_id " . $where . " (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s) " . $reserv_order_by . " LIMIT %d,20", $like, $like, $like, $json_like, $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids and $reserv_order_by a whitelisted column name plus asc/desc.
				} else {
					$query = $wpdb->prepare("SELECT " . $wpdb->prefix . "wpdevart_reservations.*, " . $wpdb->prefix . "wpdevart_payments.* FROM " . $wpdb->prefix . "wpdevart_reservations LEFT JOIN " . $wpdb->prefix . "wpdevart_payments ON " . $wpdb->prefix . "wpdevart_reservations.id=" . $wpdb->prefix . "wpdevart_payments.res_id " . $_where . " " . $reserv_order_by . " LIMIT %d,20", $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $_where holds only int-cast ids and $reserv_order_by a whitelisted column name plus asc/desc.
				}
			}
		}
		$rows = self::exact_prices($wpdb->get_results($query, $type)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is built above with $wpdb->prepare(); its only non-placeholder parts are the int-cast ids in $where and the whitelisted ORDER BY.
		return $rows;
	}

	/* The answers of a form are saved as JSON: "\u00fc" for "ü" and "\/" for "/". */
	private static function json_like($text) {
		global $wpdb;
		return '%' . $wpdb->esc_like(substr((string) wp_json_encode($text), 1, -1)) . '%';
	}

	/* The page of the list; a new filter starts on the first one. */
	private static function page_number() {
		return isset($_POST['wpdevart_page']) && !isset($_POST['apply_filter']) ? max(1, (int) $_POST['wpdevart_page']) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only paging of the admin list; no state change.
	}

	private static function exact_prices($rows) {
		foreach ((array) $rows as $key => $row) {
			$rows[$key] = wpdevart_bc_Bookings::exact_price($row, is_array($row) ? $row['id'] : $row->id);
		}
		return $rows;
	}

	public function get_reservations_for_export() {
		global $wpdb;
		$select_columns = 'id, calendar_id, single_day, check_in, check_out, start_hour, end_hour, count_item, price, total_price, extras_price, status, payment_method, payment_status, date_created,form, extras';
		$reserv_order_by = ((isset($_REQUEST['order_by']) && $_REQUEST['order_by'] != "") ? sanitize_key(wp_unslash($_REQUEST['order_by'])) :  'id'); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only export filter, changes nothing: the AJAX entry wpdevart_export() (booking_calendar.php) checks the nonce with check_ajax_referer() and the capability first; the only other route, task=export_as_csv on the capability-restricted Reservations admin page, also only reads.
		if (! in_array($reserv_order_by, array('id', 'calendar_id', 'single_day', 'check_in', 'check_out', 'start_hour', 'end_hour', 'currency', 'count_item', 'price', 'total_price', 'extras', 'extras_price', 'form', 'address_billing', 'address_shipping', 'email', 'name', 'status', 'payment_method', 'payment_status', 'date_created', 'is_new', 'sale_percent', 'sale_type', 'lang'), true)) {
			$reserv_order_by = 'id';
		}
		$reserv_order = ((isset($_REQUEST['asc_desc']) && $_REQUEST['asc_desc'] == 'asc') ? 'asc' : 'desc'); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only export filter, changes nothing; nonce and capability are checked in wpdevart_export() (AJAX entry), and the admin-page route task=export_as_csv is capability-restricted.
		$reserv_order_by = ' ORDER BY `' . $reserv_order_by . '` ' . $reserv_order;
		$wpdevart_page = isset($_REQUEST['wpdevart_page']) ? sanitize_text_field(wp_unslash($_REQUEST['wpdevart_page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only export filter, changes nothing; nonce and capability are checked in wpdevart_export() (AJAX entry), and the admin-page route task=export_as_csv is capability-restricted.
		$all_pages = isset($_REQUEST['all_pages']) ? sanitize_text_field(wp_unslash($_REQUEST['all_pages'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only export filter, changes nothing; nonce and capability are checked in wpdevart_export() (AJAX entry), and the admin-page route task=export_as_csv is capability-restricted.
		$limit = ($wpdevart_page && $all_pages == 0) ? " LIMIT " . ((max(1, (int) $wpdevart_page) - 1) * 20) . ',20' : '';
		$reserv_period_start = isset($_REQUEST["reserv_period_start"]) ? sanitize_text_field(wp_unslash($_REQUEST["reserv_period_start"])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only export filter, changes nothing; nonce and capability are checked in wpdevart_export() (AJAX entry), and the admin-page route task=export_as_csv is capability-restricted.
		$reserv_period_end = isset($_REQUEST["reserv_period_end"]) ? sanitize_text_field(wp_unslash($_REQUEST["reserv_period_end"])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only export filter, changes nothing; nonce and capability are checked in wpdevart_export() (AJAX entry), and the admin-page route task=export_as_csv is capability-restricted.
		$wpdevart_serch = isset($_REQUEST['wpdevart_serch']) ? sanitize_text_field(wp_unslash($_REQUEST['wpdevart_serch'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only export filter, changes nothing; nonce and capability are checked in wpdevart_export() (AJAX entry), and the admin-page route task=export_as_csv is capability-restricted.
		$calendar_id = (int) wpdevart_bc_Library::get_value("calendar_id", 0);
		if ($calendar_id !== 0) {
			$_where = 'WHERE calendar_id=' . $calendar_id;
			$where = $_where . ' AND ';
		} elseif (wpdevart_bc_Library::own_reservations_condition() !== '') {
			$_where = 'WHERE' . wpdevart_bc_Library::own_reservations_condition();
			$where = $_where . ' AND ';
		} else {
			$_where = '';
			$where = 'WHERE ';
		}
		$reserv_status = isset($_REQUEST['reserv_status']) ? json_decode(sanitize_text_field(wp_unslash($_REQUEST['reserv_status'])), true) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only export filter, changes nothing; nonce and capability are checked in wpdevart_export() (AJAX entry), and the admin-page route task=export_as_csv is capability-restricted.
		if (is_array($reserv_status) && count($reserv_status)) {
			if (($reserv_period_start != '') && ($reserv_period_end != '')) {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT " . $select_columns . "  FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") AND  (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) AND (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s) " . $reserv_order_by . $limit, array_merge($reserv_status, array($reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end, $like, $like, $like, $json_like))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed column list; $where holds only the int-cast calendar id, $reserv_order_by a whitelisted column name plus asc/desc, $limit only integers.
				} else {
					$query = $wpdb->prepare("SELECT " . $select_columns . "  FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") AND  (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) " . $reserv_order_by . $limit, array_merge($reserv_status, array($reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed column list; $where holds only the int-cast calendar id, $reserv_order_by a whitelisted column name plus asc/desc, $limit only integers.
				}
			} else {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT " . $select_columns . "  FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") AND (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s) " . $reserv_order_by . $limit, array_merge($reserv_status, array($like, $like, $like, $json_like))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed column list; $where holds only the int-cast calendar id, $reserv_order_by a whitelisted column name plus asc/desc, $limit only integers.
				} else {
					$query = $wpdb->prepare("SELECT " . $select_columns . "  FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") " . $reserv_order_by . $limit, $reserv_status); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed column list; $where holds only the int-cast calendar id, $reserv_order_by a whitelisted column name plus asc/desc, $limit only integers.
				}
			}
		} else {
			if (($reserv_period_start != '') && ($reserv_period_end != '')) {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT " . $select_columns . "  FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) AND (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s) " . $reserv_order_by . $limit, $reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end, $like, $like, $like, $json_like); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed column list; $where holds only the int-cast calendar id, $reserv_order_by a whitelisted column name plus asc/desc, $limit only integers.
				} else {
					$query = $wpdb->prepare("SELECT " . $select_columns . "  FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) " . $reserv_order_by . $limit,  $reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed column list; $where holds only the int-cast calendar id, $reserv_order_by a whitelisted column name plus asc/desc, $limit only integers.
				}
			} else {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT " . $select_columns . "  FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s) " . $reserv_order_by . $limit,  $like, $like, $like, $json_like); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed column list; $where holds only the int-cast calendar id, $reserv_order_by a whitelisted column name plus asc/desc, $limit only integers.
				} else {
					$query = "SELECT " . $select_columns . "  FROM " . $wpdb->prefix . "wpdevart_reservations " . $_where . " " . $reserv_order_by . $limit;
				}
			}
		}


		$rows = self::exact_prices($wpdb->get_results($query, ARRAY_A)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is built above with $wpdb->prepare() (or has no user value); its only non-placeholder parts are the fixed column list, the int-cast calendar id, the whitelisted ORDER BY and the integer LIMIT.
		return $rows;
	}

	/*############  Items navigation function ################*/
	public function items_nav($id = 0) {
		global $wpdb;
		$id = (int) $id;
		$calendar_id = (int) wpdevart_bc_Library::get_value("calendar_id", 0);
		$where = array();
		$reserv_status = (isset($_POST['reserv_status']) && is_array($_POST['reserv_status'])) ? array_map('sanitize_text_field', wp_unslash($_POST['reserv_status'])) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only list filter (no state change); when the filter form is applied the nonce is verified in get_reservations_rows(), which the view calls before this.
		$reserv_period_start = isset($_POST["reserv_period_start"]) ? sanitize_text_field(wp_unslash($_POST["reserv_period_start"])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only list filter (no state change); when the filter form is applied the nonce is verified in get_reservations_rows(), which the view calls before this.
		$reserv_period_end = isset($_POST["reserv_period_end"]) ? sanitize_text_field(wp_unslash($_POST["reserv_period_end"])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only list filter (no state change); when the filter form is applied the nonce is verified in get_reservations_rows(), which the view calls before this.
		$wpdevart_serch = isset($_POST['wpdevart_serch']) ? sanitize_text_field(wp_unslash($_POST['wpdevart_serch'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only list search (no state change); when the filter form is applied the nonce is verified in get_reservations_rows(), which the view calls before this.
		if ($calendar_id != 0)
			$where[] = ' calendar_id=' . $calendar_id;
		elseif (wpdevart_bc_Library::own_reservations_condition() !== '')
			$where[] = wpdevart_bc_Library::own_reservations_condition();
		if ($id != 0)
			$where[] = ' id= ' . $id . '';

		$where = implode(" AND ", $where);
		if ($where != '') {
			$_where = "WHERE " . $where;
			$where = $_where . " AND ";
		} else {
			$_where = "";
			$where = "WHERE ";
		}

		if (count($reserv_status) != 0) {
			if (($reserv_period_start != '') && ($reserv_period_end != '')) {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . "  status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") AND  (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) AND (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s)", array_merge($reserv_status, array($reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end, $like, $like, $like, $json_like))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids.
				} else {
					$query = $wpdb->prepare("SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . "  status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") AND  (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s)", array_merge($reserv_status, array($reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids.
				}
			} else {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . "  status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ") AND (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s)", array_merge($reserv_status, array($like, $like, $like, $json_like))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids.
				} else {
					$query = $wpdb->prepare("SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . "  status IN (" . implode(',', array_fill(0, count($reserv_status), '%s')) . ")", $reserv_status); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids.
				}
			}
		} else {
			if (($reserv_period_start != '') && ($reserv_period_end != '')) {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s) AND (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s)", $reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end, $like, $like, $like, $json_like); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids.
				} else {
					$query = $wpdb->prepare("SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " (single_day BETWEEN %s AND %s OR check_in BETWEEN %s AND %s)", $reserv_period_start, $reserv_period_end, $reserv_period_start, $reserv_period_end); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids.
				}
			} else {
				if ($wpdevart_serch != '') {
					$like = '%' . $wpdb->esc_like($wpdevart_serch) . '%';
					$json_like = self::json_like($wpdevart_serch);
					$query = $wpdb->prepare("SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_reservations " . $where . " (name LIKE %s OR email LIKE %s OR form LIKE %s OR form LIKE %s)", $like, $like, $like, $json_like); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $where holds only int-cast ids.
				} else {
					$query = "SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_reservations " . $_where;
				}
			}
		}

		$total = $wpdb->get_var($query); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is built above with $wpdb->prepare() (or has no user value); its only non-placeholder part is $where/$_where with int-cast ids.
		$items_nav['total'] = $total;
		$items_nav['limit'] = self::page_number();
		return $items_nav;
	}

	public function get_form_data($form, $id = 0, $extra_form_id = 0, $type = "") {
		global $wpdb;
		$calendar_id = wpdevart_bc_Library::get_value("calendar_id", 0);
		if ($form) {
			$form_value = json_decode((string) $form, true);
			$cal_id = 0;
			if ($id == 0) {
				if (sanitize_text_field($calendar_id) != 0)
					$cal_id = $calendar_id;
			} else {
				$cal_id = $id;
			}
			if ($extra_form_id == 0) {
				$form_id = $wpdb->get_var($wpdb->prepare('SELECT form_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
			} else {
				$form_id = $extra_form_id;
			}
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
		return $form_info;
	}

	public function get_form_data_new($reservations, $form_info, $type = "") {
		if ($form_info) {
			$form_info = json_decode((string) $form_info, true);
			if (isset($form_info['apply']) || isset($form_info['save'])) {
				array_shift($form_info);
			}
			foreach ($reservations as $key => $reservation) {
				if (trim((string) $reservations[$key]["extras"]) == "[]") {
					unset($reservations[$key]["extras"]);
				}
				if ($reservation["form"]) {
					$form_value = json_decode((string) $reservation["form"], true);
					foreach ($form_info as $k => $form_fild_info) {
						if (isset($form_value["wpdevart_" . $type . $k])) {
							$reservations[$key][$k] = str_replace("|wpdev|", ", ", $form_value["wpdevart_" . $type . $k]);
						} else {
							$reservations[$key][$k] = "";
						}
					}
				}
				unset($reservations[$key]["form"]);
			}
		}
		return $reservations;
	}

	public function get_extra_data_new($reservations, $extra_info, $currency) {
		if ($extra_info) {
			$extra_info = json_decode((string) $extra_info, true);
			if (isset($extra_info['apply']) || isset($extra_info['save'])) {
				array_shift($extra_info);
			}
			foreach ($reservations as $key => $reservation) {
				if (isset($reservation["extras"])) {
					if ($reservation["extras"]) {
						$extras_value = json_decode((string) $reservation["extras"], true);
						foreach ((array) $extras_value as $k => $extra_value) {
							/* the ticked items of one extra are written into its column */
							list($k) = wpdevart_bc_Extras::split($k);
							if (isset($extra_info[$k])) {
								$item_price = wpdevart_bc_Library::price_text(($extra_value['price_type'] == "percent") ? ((float) $reservation["price"] * (float) $extra_value['price_percent']) / 100 : $extra_value['price_percent']);
								$item_text = $extra_value["label"] . " " . $extra_value['operation'] . $item_price . html_entity_decode($currency);
								$reservations[$key][$k] = isset($reservations[$key][$k]) ? $reservations[$key][$k] . "; " . $item_text : $item_text;
							}
						}
					}
					unset($reservations[$key]["extras"]);
				}
			}
		}
		return $reservations;
	}

	/* "Label: value; Label: value" for the export of all calendars */
	public function form_as_text($form, $calendar_id) {
		$parts = array();
		$fields = (array) $this->get_form_data($form, $calendar_id);
		if (! count($fields)) {
			/* the form was deleted: only the values are left */
			$parts = array_filter(array_map('strval', array_filter((array) json_decode((string) $form, true), 'is_scalar')), 'strlen');
			return str_replace("|wpdev|", ", ", implode("; ", $parts));
		}
		foreach ($fields as $field) {
			if (isset($field["label"], $field["value"]) && $field["value"] !== "") {
				$parts[] = $field["label"] . ": " . str_replace("|wpdev|", ", ", $field["value"]);
			}
		}
		return implode("; ", $parts);
	}

	public function extras_as_text($reservation) {
		$parts = array();
		if (empty($reservation["extras"])) {
			return '';
		}
		foreach ((array) $this->get_extra_data($reservation["extras"], "mail", (float) $reservation["price"], $reservation["calendar_id"]) as $extra) {
			if (isset($extra["label"])) {
				$parts[] = ((isset($extra["group_label"]) && $extra["group_label"] !== "") ? $extra["group_label"] . ": " : "") . $extra["label"];
			}
		}
		return implode("; ", $parts);
	}

	public function get_labels($info) {
		$lables = array();
		if ($info) {
			$info = json_decode((string) $info, true);
			if (isset($info['apply']) || isset($info['save'])) {
				array_shift($info);
			}
			foreach ($info as $key => $fild_info) {
				$lables[$key] = $fild_info["label"];
			}
		}
		return $lables;
	}


	public function get_extra_data($extras, $mail = "", $price = 0, $id = 0) {
		global $wpdb;
		$calendar_id = wpdevart_bc_Library::get_value("calendar_id", 0);
		if ($mail == "mail") {
			$extra = $extras;
			$price = $price;
		} elseif ($mail == "front") {
			$extra = $extras["extras"];
			$price = $extras["price"];
		} else {
			$extra = $extras->extras;
			$price = $extras->price;
		}
		if ($extra) {
			$extras_value = json_decode((string) $extra, true);
			$cal_id = 0;
			if ($id == 0) {
				if (sanitize_text_field($calendar_id) != 0)
					$cal_id = $calendar_id;
			} else {
				$cal_id = $id;
			}
			$extra_id = $wpdb->get_var($wpdb->prepare('SELECT extra_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
			$extra_info = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $extra_id));
			$extra_info = $extra_info?json_decode((string) $extra_info, true):array();
			if (isset($extra_info['apply']) || isset($extra_info['save'])) {
				array_shift($extra_info);
			}
			$extra_info = wpdevart_bc_Extras::with_parts($extra_info, $extras_value);
			foreach ($extras_value as $key => $extra_value) {
				if (isset($extra_info[$key])) {
					$extras_value[$key]["group_label"] = $extra_info[$key]["label"];
					if ($extra_value['price_type'] == "percent") {
						$extras_value[$key]["price"] = wpdevart_bc_Library::price_text((floatval($price) * floatval($extra_value['price_percent'])) / 100);
					} else {
						$extras_value[$key]["price"] = wpdevart_bc_Library::price_text($extra_value['price_percent']);
					}
				} else {
					$extras_value[$key]["group_label"] = "";
				}
			}
		} else {
			$extras_value = array();
		}
		return $extras_value;
	}

	public function get_calendar_rows() {
		global $wpdb;
		if ($this->user_role != "administrator" && !$this->permission) {
			$row = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE user_id=%d', $this->user_id), ARRAY_A);
		} else {
			$row = $wpdb->get_results('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_calendars', ARRAY_A);
		}
		return $row;
	}

	public function get_reservation_row($id) {
		global $wpdb;
		return wpdevart_bc_Bookings::get($id);
	}

	public function get_new_res($id, $days_for_new) {
		global $wpdb;
		$today = self::get_now();
		if ($id != 0) {
			$ress = $wpdb->get_results($wpdb->prepare('SELECT id,date_created FROM ' . $wpdb->prefix . 'wpdevart_reservations  WHERE calendar_id=%d AND is_new=1', $id), ARRAY_A);
			foreach ($ress as $res) {
				$date_diff = abs($this->get_date_diff($res["date_created"], $today));
				if ($date_diff > (is_numeric($days_for_new) ? (int) $days_for_new : 30)) {
					$wpdb->update(
						$wpdb->prefix . 'wpdevart_reservations',
						array('is_new' => 0),
						array('id' => $res["id"]),
						array('%d'),
						array('%d')
					);
				}
			}
		} else {
			/* a user who can not edit other users' calendars only sees the reservations of their own calendars */
			$own_ids = wpdevart_bc_Library::is_restricted_user('calendar_page') ? array_merge(wpdevart_bc_Library::own_calendar_ids(), array(0)) : array();
			if (count($own_ids)) {
				$ress = $wpdb->get_results($wpdb->prepare('SELECT id,calendar_id,date_created FROM ' . $wpdb->prefix . 'wpdevart_reservations  WHERE is_new=1 AND calendar_id IN (' . implode(',', array_fill(0, count($own_ids), '%d')) . ')', $own_ids), ARRAY_A);
			} else {
				$ress = $wpdb->get_results('SELECT id,calendar_id,date_created FROM ' . $wpdb->prefix . 'wpdevart_reservations  WHERE is_new=1', ARRAY_A);
			}
			foreach ($ress as $res) {
				$date_diff = abs($this->get_date_diff($res["date_created"], $today));
				if ($date_diff > (isset($days_for_new[$res['calendar_id']]) && is_numeric($days_for_new[$res['calendar_id']]) ? (int) $days_for_new[$res['calendar_id']] : 30)) {
					$wpdb->update(
						$wpdb->prefix . 'wpdevart_reservations',
						array('is_new' => 0),
						array('id' => $res["id"]),
						array('%d'),
						array('%d')
					);
				}
			}
		}

		if ($id != 0) {
			$count = $wpdb->get_row($wpdb->prepare('SELECT ' . $wpdb->prefix . 'wpdevart_calendars.title,COUNT(' . $wpdb->prefix . 'wpdevart_reservations.id) AS countRes FROM ' . $wpdb->prefix . 'wpdevart_reservations INNER JOIN ' . $wpdb->prefix . 'wpdevart_calendars ON ' . $wpdb->prefix . 'wpdevart_reservations.calendar_id=' . $wpdb->prefix . 'wpdevart_calendars.id WHERE ' . $wpdb->prefix . 'wpdevart_reservations.is_new=1 AND calendar_id=%d GROUP BY title', $id), ARRAY_A);
			$count = array($count);
		} else {
			$own_ids = wpdevart_bc_Library::is_restricted_user('calendar_page') ? array_merge(wpdevart_bc_Library::own_calendar_ids(), array(0)) : array();
			if (count($own_ids)) {
				$count = $wpdb->get_results($wpdb->prepare('SELECT ' . $wpdb->prefix . 'wpdevart_calendars.title,COUNT(' . $wpdb->prefix . 'wpdevart_reservations.id) AS countRes FROM ' . $wpdb->prefix . 'wpdevart_reservations INNER JOIN ' . $wpdb->prefix . 'wpdevart_calendars ON ' . $wpdb->prefix . 'wpdevart_reservations.calendar_id=' . $wpdb->prefix . 'wpdevart_calendars.id WHERE ' . $wpdb->prefix . 'wpdevart_reservations.is_new=1 AND calendar_id IN (' . implode(',', array_fill(0, count($own_ids), '%d')) . ') GROUP BY title', $own_ids), ARRAY_A);
			} else {
				$count = $wpdb->get_results('SELECT ' . $wpdb->prefix . 'wpdevart_calendars.title,COUNT(' . $wpdb->prefix . 'wpdevart_reservations.id) AS countRes FROM ' . $wpdb->prefix . 'wpdevart_reservations INNER JOIN ' . $wpdb->prefix . 'wpdevart_calendars ON ' . $wpdb->prefix . 'wpdevart_reservations.calendar_id=' . $wpdb->prefix . 'wpdevart_calendars.id WHERE ' . $wpdb->prefix . 'wpdevart_reservations.is_new=1 GROUP BY title', ARRAY_A);
			}
		}

		return $count;
	}

	public function get_date_data($unique_id) {
		global $wpdb;
		$date_info = "";
		$row = $wpdb->get_row($wpdb->prepare('SELECT data FROM ' . $wpdb->prefix . 'wpdevart_dates WHERE unique_id=%s', $unique_id), ARRAY_A);
		if (is_array($row) &&  isset($row["data"]))
			$date_info = $row["data"];
		return $date_info;
	}

	public function get_theme_rows($id = 0) {
		global $wpdb;
		$calendar_id = wpdevart_bc_Library::get_value("calendar_id", 0);
		$cal_id = 0;
		if ($id == 0) {
			if (sanitize_text_field($calendar_id) != 0)
				$cal_id = $calendar_id;
		} else {
			$cal_id = $id;
		}
		$theme_id = $wpdb->get_var($wpdb->prepare('SELECT theme_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
		$theme_rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d', $theme_id), ARRAY_A);
		if (isset($theme_rows[0])) {
			$them_options = json_decode((string) $theme_rows[0]["value"], true);
		} else {
			$them_options = array();
		}
		return $them_options;
	}

	public function get_themes_rows() {
		global $wpdb;
		$theme_id = $wpdb->get_results('SELECT id,theme_id FROM ' . $wpdb->prefix . 'wpdevart_calendars', ARRAY_A);
		$a = array();
		$themes = array();
		$results = array();
		foreach ($theme_id as $theme) {
			$a[$theme["id"]] = $theme["theme_id"];
		}
		if (! count($a)) {
			return $results;
		}
		$str = implode(",", array_map('intval', $a));
		$theme_rows = $wpdb->get_results('SELECT id,value FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id IN (' . $str . ')'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $str is a comma list of int-cast theme ids (array_map intval above).
		foreach ($theme_rows as $theme_row) {
			if (isset($theme_row)) {
				$result = json_decode($theme_row->value, true);
				if (isset($result["days_for_new"]))
					$themes[$theme_row->id] = $result["days_for_new"];
				else
					$themes[$theme_row->id] = 30;
			}
		}
		foreach ($a as $key => $value) {
			$results[$key] = isset($themes[$value]) ? $themes[$value] : 30;
		}
		return $results;
	}

	public function get_calendar_title() {
		global $wpdb;
		$calendar_id = wpdevart_bc_Library::get_value("calendar_id", 0);
		$cal_id = 0;
		if (sanitize_text_field($calendar_id) != 0)
			$cal_id = $calendar_id;
		$row = $wpdb->get_var($wpdb->prepare('SELECT title FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $cal_id));
		return $row;
	}

	private function get_date_diff($date1, $date2) {
		$start = strtotime($date1);
		$end = strtotime($date2);
		$datediff = $start - $end;
		return floor($datediff / (60 * 60 * 24));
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
}
