<?php 
/*
*	Class for payments
*/
defined('ABSPATH') || die('Access Denied');

class WpdevartPayments{
	
	private $options;
	private $res;
	private $resId;
	private $bookingId;
	private $calendarId;
	private $name;
	
	public function __construct($options,$bookingId,$calendarId,$res,$name){
		$this->options = $options;
		$this->res = $res;
		$this->resId = $res["id"];
		$this->bookingId = $bookingId;
		$this->calendarId = $calendarId;
		$this->name = ($name == "") ? "Booking" : $name;
		$payment_method = (isset($_POST["payment_type_".$this->bookingId])) ? sanitize_text_field(wp_unslash($_POST["payment_type_".$this->bookingId])) : 'paypal'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public booking/payment form without a nonce: wpdevart_Main::main_booking_calendar() creates this class only for the reservation saved in the same request or one authorised by its HMAC token (res_token_N); the value is only compared with 'paypal'.
		
		if ($payment_method == 'paypal'){
			$this->expresspaypal();
		}
		
	}

	/* Signature of the PayPal cancel link of a reservation. */
	public static function cancel_token($res_id) {
		return hash_hmac('sha256', 'wpdevart_paypal_cancel_' . intval($res_id), wp_salt('auth'));
	}

    /*############  Expresspaypal function ################*/	
	
	public function expresspaypal(){
        $http = (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] == "on") ? "https://" : "http://";		
		$sandbox = (isset($this->options["payment_mode"]) && $this->options["payment_mode"] == 'live') ? "live" : "sandbox";
		$_username = (isset($this->options["paypal_username"])) ? $this->options["paypal_username"] : "";
		$_email = (isset($this->options["paypal_email"])) ? $this->options["paypal_email"] : "";
		$_password = (isset($this->options["paypal_password"])) ? $this->options["paypal_password"] : "";
		$_signature = (isset($this->options["paypal_signature"])) ? $this->options["paypal_signature"] : "";
		/*$url_cancel = (isset($this->options["redirect_url_failed"])) ? $this->options["redirect_url_failed"] : "";*/
		$url_return = (isset($this->options["redirect_url_successful"])) ? $this->options["redirect_url_successful"] : "";
		$currency = (isset($this->options['currency']))? $this->options['currency'] : "";
		
		
		$total_price = (isset($this->res["total_price"]))? $this->res["total_price"] : 0;
		$tax = (isset($this->options["tax"]))? wpdevart_bc_Library::number($this->options["tax"]) : 0;
		
		$user = (is_user_logged_in()) ? get_current_user_id() : 0;
		$url_paypal = ($sandbox == "sandbox") ? 'https://www.sandbox.paypal.com/webscr?' : 'https://www.paypal.com/cgi-bin/webscr?';
		
		$params = array();
		$params["cmd"] = "_cart";
		$params["business"] = $_email;
        $params["upload"] = "1";
        $params["charset"] = "UTF-8";
        $params["currency_code"] = $currency;
		$params["item_name_1"] = $this->name;
		$params["amount_1"] = $total_price;
		$params["tax_rate_1"] = $tax;
		$params["quantity_1"] = 1;
        $theme_id = isset($this->options["id"]) ? intval($this->options["id"]) : 0;
        $params["notify_url"] = add_query_arg(array("action" => "wpdevart_payment", "task" => "paypal_notify","cal_id"=>intval($this->calendarId),"res_id"=>intval($this->resId),"theme_id"=>$theme_id, "user_id"=> $user , "payment_method" => "paypal_standart"), admin_url('admin-ajax.php'));
        $params["return"] = ($url_return != "" ? $url_return : site_url());
        $params["cancel_url"] = add_query_arg(array("action" => "wpdevart_payment", "task" => "paypal_cancel", 'cal_id'=>intval($this->calendarId), 'res_id'=>intval($this->resId), "theme_id"=>$theme_id, "wpdevart_sig" => self::cancel_token($this->resId)), admin_url('admin-ajax.php'));
        $str_request = http_build_query($params);
		
        wpdevart_bc_Library::wpdevart_redirect( $url_paypal . $str_request );	
	
		
	}
	
	
}
