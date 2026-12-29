<?php
/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- queries on this plugin's own custom tables; there is no WordPress API for them. */
class wpdevart_bc_ModelCalendars {
  private $user_id = 1;
  private $user_role = "";
  private $permission = false;
  private $no_access = false;
  /* calendar rows of other users are hidden on the Calendars page (top-level menu, screen id 'toplevel_page_wpdevart-calendars') */
  private $own_calendars_only = false;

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
    $pages = array(
      'booking_page_wpdevart-calendars',
      'booking_page_wpdevart-reservations',
      'booking_page_wpdevart-forms',
      'booking_page_wpdevart-extras',
      'booking_page_wpdevart-themes'
    );
    if (function_exists('get_current_screen')) {
      $current_page = get_current_screen();
      $this->no_access = $this->user_role != "administrator" && !$this->permission && $this->user_id !== 0
        && is_admin() && isset($current_page->id) && in_array($current_page->id, $pages);
      $this->own_calendars_only = is_admin() && isset($current_page->id) && preg_match('/_page_wpdevart-calendars$/', $current_page->id)
        && wpdevart_bc_Library::is_restricted_user('calendar_page');
    }
  }

  private function restrict_calendar_rows() {
    return $this->no_access || $this->own_calendars_only;
  }

  public function get_calendars_rows() {
    global $wpdb;

    $limit = (isset($_POST['wpdevart_page']) && (int) $_POST['wpdevart_page']) ? (((int) $_POST['wpdevart_page'] - 1) * 20) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only paging of the admin list (page restricted by capability); no state change.
    $order_by = ((isset($_POST['order_by']) && $_POST['order_by'] != "") ? sanitize_key(wp_unslash($_POST['order_by'])) :  'id'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only sorting of the admin list; no state change.
    if (!in_array($order_by, array('id', 'user_id', 'title', 'hours_enabled', 'hours_interval_enabled', 'theme_id', 'form_id', 'extra_id'), true)) {
      $order_by = 'id';
    }
    $order = ((isset($_POST['asc_desc']) && $_POST['asc_desc'] == 'asc') ? 'asc' : 'desc'); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only sorting of the admin list; no state change.
    $order_by = ' ORDER BY `' . $order_by . '` ' . $order;
    if (isset($_POST['search_value']) && (sanitize_text_field(wp_unslash($_POST['search_value'])) != '')) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only search of the admin list; no state change.
      $like = '%' . $wpdb->esc_like(sanitize_text_field(wp_unslash($_POST['search_value']))) . '%'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only search of the admin list; no state change.
      if ($this->restrict_calendar_rows()) {
        $query = $wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE title LIKE %s AND user_id=%d ' . $order_by . ' LIMIT %d,20', $like, $this->user_id, $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $order_by is a whitelisted column name plus asc/desc.
      } else {
        $query = $wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE title LIKE %s ' . $order_by . ' LIMIT %d,20', $like, $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $order_by is a whitelisted column name plus asc/desc.
      }
    } else {
      if ($this->restrict_calendar_rows()) {
        $query = $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "wpdevart_calendars WHERE user_id=%d " . $order_by . " LIMIT %d,20", $this->user_id, $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $order_by is a whitelisted column name plus asc/desc.
      } else {
        $query = $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "wpdevart_calendars " . $order_by . " LIMIT %d,20", $limit); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $order_by is a whitelisted column name plus asc/desc.
      }
    }
    $rows = $wpdb->get_results($query); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is built above with $wpdb->prepare(); its only non-placeholder part is the whitelisted ORDER BY.

    return $rows;
  }

  public function get_calendar_rows($id) {
    global $wpdb;
    if ($this->restrict_calendar_rows()) {
      $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d AND user_id=%d', $id, $this->user_id), ARRAY_A);
    } else {
      $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $id), ARRAY_A);
    }

    return $row;
  }
  public function items_nav() {
    global $wpdb;
    if (isset($_POST['search_value']) && (sanitize_text_field(wp_unslash($_POST['search_value'])) != '')) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only search of the admin list; no state change.
      $like = '%' . $wpdb->esc_like(sanitize_text_field(wp_unslash($_POST['search_value']))) . '%'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only search of the admin list; no state change.
      if ($this->restrict_calendar_rows()) {
        $total = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE title LIKE %s AND user_id=%d', $like, $this->user_id));
      } else {
        $total = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE title LIKE %s', $like));
      }
    } else {
      if ($this->restrict_calendar_rows()) {
        $total = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE user_id=%d', $this->user_id));
      } else {
        $total = $wpdb->get_var('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'wpdevart_calendars');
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


  public function get_ids($id) {
    global $wpdb;

    $result = $wpdb->get_row($wpdb->prepare('SELECT theme_id,form_id,extra_id FROM ' . $wpdb->prefix . 'wpdevart_calendars WHERE id=%d', $id), ARRAY_A);

    return $result;
  }


  /* The theme, form and extras a calendar uses: theme_id, form_id, extra_id => array(id, title). */
  public function get_used($id) {
    global $wpdb;
    $used = array();
    $ids = $this->get_ids($id);
    if ($ids) {
      $titles = array(
        'theme_id' => $wpdb->get_var($wpdb->prepare('SELECT title FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d', $ids['theme_id'])),
        'form_id' => $wpdb->get_var($wpdb->prepare('SELECT title FROM ' . $wpdb->prefix . 'wpdevart_forms WHERE id=%d', $ids['form_id'])),
        'extra_id' => $wpdb->get_var($wpdb->prepare('SELECT title FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE id=%d', $ids['extra_id'])),
      );
      foreach ($titles as $key => $title) {
        if (!is_null($title)) {
          $used[$key] = array($ids[$key], $title);
        }
      }
    }
    return $used;
  }

  public function get_db_days($id) {
    global $wpdb;
    $row = $wpdb->get_results($wpdb->prepare('SELECT unique_id FROM ' . $wpdb->prefix . 'wpdevart_dates WHERE calendar_id=%d', $id), ARRAY_A);

    return $row;
  }

  /* The days as a guest can book them: with the dates blocked by other sites. */
  public function get_db_days_data($id) {
    return wpdevart_bc_Blocked_Days::rows($id);
  }

  public function get_setting_rows() {
    global $wpdb;

    if ($this->no_access) {
      $row = $wpdb->get_results($wpdb->prepare('SELECT id, title FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE user_id=%d', $this->user_id), ARRAY_A);
    } else {
      $row = $wpdb->get_results('SELECT id, title FROM ' . $wpdb->prefix . 'wpdevart_themes', ARRAY_A);
    }

    return $row;
  }

  public function get_setting_row($id) {
    global $wpdb;
    $row = $wpdb->get_var($wpdb->prepare('SELECT value FROM ' . $wpdb->prefix . 'wpdevart_themes WHERE id=%d', $id));
    $theme_info = json_decode((string) $row, true);

    return $theme_info;
  }

  public function get_form_rows() {
    global $wpdb;

    if ($this->no_access) {
      $row = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_forms  WHERE user_id=%d', $this->user_id), ARRAY_A);
    } else {
      $row = $wpdb->get_results('SELECT * FROM ' . $wpdb->prefix . 'wpdevart_forms', ARRAY_A);
    }

    return $row;
  }

  public function get_extra_rows() {
    global $wpdb;

    if ($this->no_access) {
      $row = $wpdb->get_results($wpdb->prepare('SELECT id, title FROM ' . $wpdb->prefix . 'wpdevart_extras WHERE user_id=%d', $this->user_id), ARRAY_A);
    } else {
      $row = $wpdb->get_results('SELECT id, title FROM ' . $wpdb->prefix . 'wpdevart_extras', ARRAY_A);
    }
    return $row;
  }
}
