<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_ModelThemes {
  private $user_id = 1;
  private $user_role = "";
  private $permission = false;
  private $no_access = false;

  public function __construct() {
    $current_user = get_current_user_id();
    $current_user_info = get_userdata($current_user);
    if ($current_user_info) {
      $current_user_info = $current_user_info->roles;
    }
    $role = isset($current_user_info[0]) ? $current_user_info[0] : "";
    $this->user_id = $current_user;
    $this->user_role = $role;
    $this->permission = wpdevart_bc_Library::page_access('theme_page');
    $pages = array(
      'booking_page_wpdevart-calendars',
      'booking_page_wpdevart-reservations',
      'booking_page_wpdevart-forms',
      'booking_page_wpdevart-extras',
      'booking_page_wpdevart-themes'
    );
    if (function_exists('get_current_screen')) {
      $current_page = get_current_screen();
      $this->no_access = $this->user_role != "administrator" && !$this->permission && $this->user_id !== 0 && is_admin() && isset($current_page->id) && preg_match('/_page_wpdevart-(calendars|reservations|forms|extras|themes)$/', $current_page->id);
    }
  }

  public function get_themes_rows() {
    global $wpdb;

    $limit = (isset($_POST['wpdevart_page']) && (int) $_POST['wpdevart_page']) ? (((int) $_POST['wpdevart_page'] - 1) * 20) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only paging of the admin list (page restricted by capability); no state change.
    $order_by = ((isset($_POST['order_by']) && $_POST['order_by'] != "") ? sanitize_key(wp_unslash($_POST['order_by'])) :  'id'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only sorting of the admin list; no state change.
    if (!in_array($order_by, array('id', 'title', 'value', 'user_id'), true)) {
      $order_by = 'id';
    }
    $order = ((isset($_POST['asc_desc']) && $_POST['asc_desc'] == 'asc') ? 'asc' : 'desc'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only sorting of the admin list; no state change.
    $order_by = ' ORDER BY `' . $order_by . '` ' . $order;

    if (isset($_POST['search_value']) && (sanitize_text_field(wp_unslash($_POST['search_value'])) != '')) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only search of the admin list; no state change.
      $like = '%' . $wpdb->esc_like(sanitize_text_field(wp_unslash($_POST['search_value']))) . '%'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only search of the admin list; no state change.
      if ($this->no_access) {
        $query = $wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE title LIKE %s AND user_id=%d ' . $order_by . ' LIMIT %d,20', $like, $this->user_id, $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $order_by is a whitelisted column name plus asc/desc.
      } else {
        $query = $wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE title LIKE %s ' . $order_by . ' LIMIT %d,20', $like, $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $order_by is a whitelisted column name plus asc/desc.
      }
    } else {
      if ($this->no_access) {
        $query = $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "wpdevart_themes WHERE user_id=%d " . $order_by . " LIMIT %d,20", $this->user_id, $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $order_by is a whitelisted column name plus asc/desc.
      } else {
        $query = $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "wpdevart_themes  " . $order_by . " LIMIT %d,20", $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $order_by is a whitelisted column name plus asc/desc.
      }
    }
    $rows = $wpdb->get_results($query); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is built above with $wpdb->prepare(); its only non-placeholder part is the whitelisted ORDER BY.

    return $rows;
  }

  /* $any: also the theme of another user (for a calendar that uses it) */
  public function get_setting_rows($id = 1, $any = false) {
    global $wpdb;
    $id = is_null($id) ? 1 : $id;
    if ($this->no_access && !$any) {
      $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d AND user_id=%d', $id, $this->user_id));
    } else {
      $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d', $id));
    }
    return $row;
  }

  public function get_form_rows() {
    global $wpdb;
    $where = '';
    if ($this->no_access) {
      $where = ' WHERE user_id=' . (int) $this->user_id;
    }
    $form_array = array();
    $rows = $wpdb->get_results('SELECT id,title FROM ' . $wpdb->prefix . 'wpdevart_forms ' . $where, ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where is empty or ' WHERE user_id=' plus the int-cast current user ID.
    foreach ($rows as $row) {
      $form_array[$row['id']] = $row['title'];
    }
    return $form_array;
  }

  public function get_payment_info($id) {
    global $wpdb;
    $address = array();
    $rows = $wpdb->get_var($wpdb->prepare('SELECT value FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d', $id));
    $rows = json_decode((string) $rows, true);
    if (isset($rows['enable_billing_address']) && $rows['enable_billing_address'] == "on" && isset($rows['billing_address_form']) && $rows['billing_address_form']) {
      $address['billing_info'] = $wpdb->get_row($wpdb->prepare('SELECT title,data FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $rows['billing_address_form']), ARRAY_A);
      if (!$address['billing_info']) {
        unset($address['billing_info']); /* the form was deleted */
      }
    }
    if (isset($rows['enable_shipping_address']) && $rows['enable_shipping_address'] == "on" && isset($rows['shipping_address_form']) && $rows['shipping_address_form']) {
      $address['shipping_info'] = $wpdb->get_row($wpdb->prepare('SELECT title,data FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $rows['shipping_address_form']), ARRAY_A);
      if (!$address['shipping_info']) {
        unset($address['shipping_info']);
      }
    }
    $address['theme_option'] = $rows;
    return $address;
  }

  public function items_nav() {
    global $wpdb;
    if (isset($_POST['search_value']) && (sanitize_text_field(wp_unslash($_POST['search_value'])) != '')) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only search of the admin list; no state change.
      $like = '%' . $wpdb->esc_like(sanitize_text_field(wp_unslash($_POST['search_value']))) . '%'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only search of the admin list; no state change.
      if ($this->no_access) {
        $total = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE title LIKE %s AND user_id=%d', $like, $this->user_id));
      } else {
        $total = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE title LIKE %s', $like));
      }
    } else {
      if ($this->no_access) {
        $total = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_themes WHERE user_id=%d", $this->user_id));
      } else {
        $total = $wpdb->get_var("SELECT COUNT(*) FROM " . $wpdb->prefix . "wpdevart_themes ");
      }
    }
    $items_nav['total'] = $total;
    if (isset($_POST['wpdevart_page']) && (int) $_POST['wpdevart_page']) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only paging of the admin list; no state change.
      $limit = ((int)$_POST['wpdevart_page'] - 1) * 20; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only paging of the admin list; no state change.
    } else {
      $limit = 0;
    }
    $items_nav['limit'] = (int)($limit / 20 + 1);
    return $items_nav;
  }

  public function check_exists($theme_id) {
    global $wpdb;
    $exists = false;
    $rows = $wpdb->get_results('SELECT theme_id FROM ' . $wpdb->prefix . 'wpdevart_calendars', ARRAY_A);
    foreach ($rows as $row) {
      if (in_array($theme_id, $row)) {
        $exists = true;
        break;
      }
    }
    return $exists;
  }
}
