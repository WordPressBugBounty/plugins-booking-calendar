
  
var wpdevartScript;
var wpdevartScriptOb;

jQuery( document ).ready(function() {
	wpdevartScript = function () {
		var $ = jQuery;
		/*
		* The selection: with periods the first click is the start and the second click is the end.
		*/
		var id = 0, /* number of the calendar that was clicked last */
			waiting = false, /* the start is chosen, the next click is the end */
			start_index = "", /* position of the start hour */
			selected_date = "", /* date of the start day */
			selected_dateformat = "",
			pos = "after", /* position of the currency */
			day_requests = {}; /* number of the calendar => its last request for days or hours; older answers do not count */

		/*
		* Calendar Next, Prev and month select
		*/
		$("body").on( "click",".wpda-booking-calendar-head .wpdevart_link", function(e){
			e.preventDefault();
			load_month(this, $(this).attr('href'));
			e.stopPropagation();
		});
		$("body").on( "click",".reservation .wpda-previous,.reservation .wpda-next", function(e){
			load_month(this, $(this).find('a').attr('href'));
			e.stopPropagation();
		});
		$("body").on( "change","select.wpda-current-month", function(e){
			load_month(this, $(this).val());
			e.stopPropagation();
		});

		function new_request(booking_id) {
			day_requests[booking_id] = (day_requests[booking_id] || 0) + 1;
			return day_requests[booking_id];
		}

		function load_month(el, link) {
			var bc_main_div = $(el).closest('.booking_calendar_container'),
				main_div = $(el).closest(".booking_calendar_main_container"),
				booking_id = main_div.data('booking_id'),
				reserv = $(el).closest(".wpda-booking-calendar-head").hasClass("reservation");
			if(!link) {
				return;
			}
			bc_main_div.find('.wpdevart-load-overlay').show();
			wpdevartPost({
				action: 'wpdevart_ajax',
				wpdevart_reserv_id: reserv ? 0 : edited_booking(booking_id),
				wpdevart_reserv: reserv ? "true" : "false",
				wpdevart_selected: start_index,
				wpdevart_selected_date: reserv ? "" : chosen_day(booking_id),
				wpdevart_link: link,
				wpdevart_id: reserv ? bc_main_div.find("table").data('id') : main_div.data('id')
			}, function (data) {
				if(!wpdevartIsAnswer(data)) {
					wpdevartSendError(bc_main_div);
					return;
				}
				bc_main_div.find('div.booking_calendar_main').replaceWith(data);
				bc_main_div.find('.wpdevart-load-overlay').hide();
				if(!reserv) {
					mark_period(booking_id);
				}
			}, function () {
				wpdevartSendError(bc_main_div);
			});
		}
		/* the booking that is edited (admin), its own places are free */
		function edited_booking(booking_id) {
			return $("#booking_calendar_main_container_" + booking_id + " input[name='reserv_id']").val() || 0;
		}
		/* the day that has to be marked in the new month */
		function chosen_day(booking_id) {
			var single = $("#wpdevart_single_day" + booking_id).val();
			if(single) {
				return single;
			}
			return (waiting && booking_id == id) ? selected_date : "";
		}
		/* marks the chosen period in the new month */
		function mark_period(booking_id) {
			var from = $("#wpdevart_form_checkin" + booking_id).val(),
				to = $("#wpdevart_form_checkout" + booking_id).val(),
				nights = wpdevartBooking(booking_id, "night") == 1;
			if(waiting && booking_id == id && is_period(id, false)) {
				if(nights) {
					$("#booking_calendar_main_container_" + id + " .wpdevart-day.selected").addClass("checkin_night");
				}
				return;
			}
			if(!from || !to) {
				return;
			}
			$("#booking_calendar_main_container_" + booking_id + " .wpdevart-day").each(function(){
				var day = $(this).data("date");
				if(day >= from && day <= to) {
					$(this).addClass("selected").toggleClass("checkin_night", nights && day == from).toggleClass("checkout_night", nights && day == to && from != to);
				}
			});
		}


		/*
		* Submit Button
		*/
		$("body").on( "click",".wpdevart-submit:not(.order-submit):not(.wpdevart-submit-update)", function(e){
			var el = $(this);
			var booking_id = el.closest(".booking_calendar_main_container").data('booking_id');

			e.preventDefault();
			if(el.hasClass("load") || !wpdevart_required(el)){
				return;
			}
			e.stopPropagation();
			if(!el.closest(".wpdevart-booking-form-container").find(".g-recaptcha").length){
				wpdevartec_submit(el,booking_id);
				return;
			}
			el.addClass("load");
			wpdevartPost({
				action: 'wpdevart_captcha',
				wpdevart_captcha: wpdevartRecaptcha(booking_id, "getResponse")
			}, function (data) {
				el.removeClass("load");
				if(data == 1){
					wpdevartec_submit(el,booking_id);
				} else {
					wpdevartRecaptcha(booking_id, "reset");
					alert(wpdevartBooking(booking_id,"capcha_error"));
				}
			}, function () {
				wpdevartSendError(el);
			});
		});
		
		/*
		* Submit Button for Update
		*/
		$("body").on( "click",".wpdevart-submit-update", function(e){
			var el = $(this),
				reserv_cont = el.closest(".booking_calendar_main_container"),
				booking_id = reserv_cont.data('booking_id');
			e.preventDefault();
			if(el.hasClass("load") || !wpdevart_required(el)) {
				return;
			}
			e.stopPropagation();
			var form_data = wpdevartRequest(el, booking_id);
			if(!form_data) {
				return;
			}
			el.addClass("load");
			wpdevartPost(form_data, function (data) {
				if(!wpdevartIsAnswer(data)) {
					wpdevartSendError(el);
					return;
				}
				wpdevartShowAnswer(reserv_cont, data);
				mark_period(booking_id);
				el.removeClass("load");
				$(window).scrollTo( reserv_cont, 400,{'offset':{'top':-(wpdevartBooking(booking_id,"offset"))}});
			}, function () {
				wpdevartSendError(el);
			});
		});
		
		/*
		* payment Button
		*/
		$("body").on( "click","input.wpdevart_shipping", function(e){
			var shipping = $(this).closest(".address_item");
			if($(this).prop('checked') == true) {
				shipping.prev().find(".wpdevart-fild-item-container").each(function(index,element){
					var tag = $(element).find("[id^='wpdevart_form_field']"),
						type = tag.attr("type"),
						copy = shipping.find(".wpdevart-fild-item-container").eq(index+1).find("input,select,textarea").first();
					if(type == "checkbox" || type == "radio") {
						copy.prop("checked", tag.prop('checked'));
					} else {
						copy.val(tag.val());
					}
				});
			} else {
				shipping.find("input[type=text],input[type=hidden],textarea").val("");
				wpdevartResetFields(shipping);
			}
		});
		$("body").on( "click", ".order-submit", function(e){
			var wpdevart_required_field = wpdevart_required($(this));
			if(wpdevart_required_field !== true) {
				e.preventDefault();
			}
		});
		
		$("body").on( "click",".wpdevart-payment-button.payment_submit", function(e){
			var id = $(this).data("id");
			$(this).closest("form").find("input[name=payment_type_" + id + "]").val($(this).attr("id"));
			$(this).closest("form").submit();
		});
		
		$("body").on( "click",".wpdevart-payment-button:not(.payment_submit)", function(e){
			e.preventDefault();
			var button = $(this);
			var payment_id = $(this).attr("id");
			var id = $(this).data("id");
			var resid = $(this).data("resid");
			var themeid = $(this).data("themeid");
			$(this).closest("form").find("input[name=payment_type_" + id + "]").val($(this).attr("id"));
			$(this).closest("form").find(".wpdevart_order_wrap").fadeIn();
			$(this).closest("form").find(".wpdevart_order_content").fadeIn();
			var order_content = $(this).closest("form").find(".wpdevart_order_content");
			wpdevartPost({
				action: 'wpdevart_payment_ajax',
				wpdevart_data: payment_id,
				wpdevart_resid: resid,
				wpdevart_id: id,
				wpdevart_themeid: themeid
			}, function (data) {
				$(order_content).replaceWith(data);
			}, function () {
				button.closest("form").find(".wpdevart_order_wrap,.wpdevart_order_content").hide();
				wpdevartSendError(button);
			});
			e.stopPropagation();
		});
		
		$("body").on( "click",".wpdevart_close_popup", function(e){
			$(this).closest(".wpdevart_order_content").fadeOut();
			$(this).closest(".wpdevart_order_content").prev().fadeOut();
		});
		$("body").on( "click",".wpdevart_order_wrap", function(e){
			$(this).fadeOut();
			$(this).next().fadeOut();
		});
		
		/*
		*CALENDAR
		*/
		if($("#wpdevart_update_res").length){
			var edit_main = $("#wpdevart_update_res .booking_calendar_main_container").first(),
				edit_id = edit_main.data("booking_id"),
				edit_from = $("#wpdevart_form_checkin" + edit_id).val() || $("#wpdevart_single_day" + edit_id).val(),
				edit_to = $("#wpdevart_form_checkout" + edit_id).val() || edit_from;
			/* the extras as they were booked: they keep their price until the days or the item count change */
			edit_main.find(".wpdevart-extra-info").each(function() {
				var extra = edit_main.find("[id='" + $(this).data("id") + "']");
				if(extra.length) {
					$(this).data("booked", {value: wpdevartExtraValue(extra), html: $(this).html(), hidden: $(this).hasClass("wpdevart_none")});
				}
			});
			if(edit_from && !edit_main.hasClass("hours_enabled")){
				load_days(edit_id, edit_from, edit_to, function (data) {
					/* the days can be fully booked by this reservation: then only their number is known */
					var number = (data && data.length) ? data.length : wpdevartDateDiff(edit_from, edit_to) + 1;
					edit_main.find(".wpdevart_price_value").data("units", (wpdevartBooking(edit_id, "night") == 1 && number > 1) ? number - 1 : number);
				}, function () {});
			}
		}
		$("body").on("click",".wpdevart-day", function() {
			item_click(false,this);
		});
		
		$("body").on("mouseenter mouseleave",".wpdevart-day", function(){
			item_hover(false,this);
		});
		
		
		/*
		*HOURS
		*/
		
		$("body").on("click",".wpdevart-hour-item", function() {
			item_click(true,this);
        });
		
		$("body").on("mouseenter mouseleave",".wpdevart-hour-item", function(){
			item_hover(true,this);
		});

		/* two clicks (start and end) or one click? */
		function is_period(booking_id, hour) {
			return $((hour ? "#wpdevart_start_hour" : "#wpdevart_form_checkin") + booking_id).length != 0;
		}
		function get_items(booking_id, hour) {
			return $("#booking_calendar_main_container_" + booking_id + (hour ? " .wpdevart-hour-item" : " .wpdevart-day"));
		}
		
		function item_hover(hour,el) {
			var booking_id = $(el).closest(".booking_calendar_main_container").data('booking_id');
			var booking_widget = wpdevartBooking(booking_id, "booking_widget");
			var show_day_info_on_hover = wpdevartBooking(booking_id, "show_day_info_on_hover");
			if(waiting && booking_id == id && is_period(id, hour)) {
				mark_to(hour, el);
			}
			if(booking_widget && show_day_info_on_hover && hour == false) {
				if($(el).find(".booking_widget_day").length == 0) {
					var day_price = "",
						day_user_info = "",
						day_availability = "";
					if($(el).find(".day-availability").length != 0) {
						day_availability = "<div class='day-availability'>"+$(el).find(".day-availability").clone().html()+"</div>";
					}
					if($(el).find(".day-price").length != 0) {
						day_price = "<div class='day-price'>"+$(el).find(".day-price").clone().html()+"</div>";
					}
					if($(el).find(".day-user-info").length != 0) {
						day_user_info = "<div class='widget-day-user-info'>"+$(el).find(".day-user-info").clone().html()+"</div>";
					}
					if(day_price != "" || day_availability != "" || day_user_info != "") {
						$(el).append("<div class='booking_widget_day'>"+day_user_info+day_availability+day_price+"</div>");
					}
				}
			}
		}

		/* marks everything between the start and this day/hour */
		function mark_to(hour, el) {
			var items = get_items(id, hour),
				end = items.index(el),
				start = start_index,
				nights = !hour && wpdevartBooking(id, "night") == 1;
			if(!hour) {
				start = items.index(items.filter("[data-date='" + selected_date + "']"));
				if(start == -1 && selected_date >= items.first().data("date")) {
					start = items.length; /* the start is in a later month, else (-1) in an earlier one */
				}
			}
			var low = Math.min(start, end),
				high = Math.max(start, end);
			items.each(function(i){
				$(this).toggleClass(hour ? "hour_selected" : "selected", i >= low && i <= high);
				if(nights) {
					$(this).toggleClass("checkin_night", i == low).toggleClass("checkout_night", i == high && low != high);
				}
			});
		}
		
		function item_click(hour,el) {
			var div_container = $(el).closest(".booking_calendar_main_container"),
				booking_id = $(div_container).data('booking_id');
			if($(el).parent().hasClass("wpdevart-day-hours")){
				return;
			}
			if(waiting && booking_id != id) {
				/* another calendar was clicked: the selection without an end is dropped */
				get_items(id, is_period(id, true)).removeClass("selected hour_selected checkin_night checkout_night");
				waiting = false;
			}
			id = booking_id;
			pos = wpdevartBooking(id, "position");
			if(is_period(id, hour)) {
				period_click(hour, el, div_container);
			} else if($("#wpdevart_single_day" + id).length != 0 || (hour == true && $("#wpdevart_form_hour" + id).length != 0)) {
				single_click(hour, el, div_container);
			}
		}

		function period_click(hour, el, div_container) {
			var items = get_items(id, hour),
				selected = hour ? "hour_selected" : "selected",
				available = hour ? "wpdevart-hour-available" : "wpdevart-available",
				item = hour ? "wpdevart-hour-item" : "wpdevart-day",
				nights = !hour && wpdevartBooking(id, "night") == 1,
				offset = wpdevartBooking(id, "offset"),
				min = wpdevartBooking(id, hour ? "min_hour" : "min"),
				max = wpdevartBooking(id, hour ? "max_hour" : "max"),
				this_date = $(el).data("date"),
				this_dateformat = $(el).data("dateformat");
			/* the first click */
			if(!waiting) {
				if(!$(el).hasClass(available)) {
					return;
				}
				items.removeClass(selected + " checkin_night checkout_night");
				$(el).addClass(selected);
				if(nights) {
					$(el).addClass("checkin_night");
				}
				remove_select_data(id);
				new_request(id);
				start_index = items.index(el);
				selected_date = this_date;
				selected_dateformat = this_dateformat;
				waiting = true;
				return;
			}
			/* the second click */
			waiting = false;
			mark_to(hour, el);
			var backwards = hour ? (items.index(el) <= start_index) : (this_date <= selected_date),
				check_in = backwards ? this_date : selected_date,
				check_out = backwards ? selected_date : this_date,
				check_in_text = backwards ? this_dateformat : selected_dateformat,
				check_out_text = backwards ? selected_dateformat : this_dateformat,
				chosen = items.filter("." + selected),
				count = chosen.length,
				diffDays = hour ? 0 : wpdevartDateDiff(check_in, check_out),
				places = null,
				error = "";
			chosen.each(function(){
				var free = $(this).data("available"),
					day = $(this).data("date");
				/* price for night: nobody stays on the day of departure */
				if(nights && day == check_out && check_in != check_out) {
					return;
				}
				if(typeof free == "undefined") {
					error = "error_days";
					return false;
				}
				/* days off (unavailable days of the week) can be in the middle of a period */
				if(hour || $(this).hasClass(available) || day == check_in) {
					free = parseInt(free, 10) || 0;
					places = (places === null) ? free : Math.min(places, free);
				}
			});
			if(error != "" || (places !== null && places <= 0)) {
				error = "error_days";
			} else if(nights && diffDays == 0) {
				error = "error_night";
			} else if(hour ? count < min : (nights ? diffDays < min : diffDays < min - 1)) {
				error = hour ? "error_min_hour" : "error_min_day";
			} else if(hour ? count > max : diffDays > max - 1) {
				error = hour ? "error_max_hour" : "error_max_day";
			}
			if(error != "") {
				reservationError(div_container,id,item,selected,offset,error);
				return;
			}
			$(div_container).find(".error_text_container,.successfully_text_container").fadeOut(10);
			$((hour ? "#wpdevart_start_hour" : "#wpdevart_form_checkin") + id).val(check_in);
			$((hour ? "#wpdevart_end_hour" : "#wpdevart_form_checkout") + id).val(check_out);
			$("#wpdevart_form_night_count" + id).val(diffDays);
			$("#wpdevart_booking_form_" + id).show();
			choice_ready(hour, el, div_container, check_in, check_out, check_in_text, check_out_text, false, chosen.filter("." + available).length, places, "error_days");
		}

		function single_click(hour, el, div_container) {
			var selected = hour ? "hour_selected" : "selected",
				hidden = (hour ? "#wpdevart_form_hour" : "#wpdevart_single_day") + id,
				this_date = $(el).data("date"),
				free = parseInt($(el).data("available"), 10) || 0,
				items = get_items(id, hour);
			if(!$(el).hasClass(hour ? "wpdevart-hour-available" : "wpdevart-available") && items.filter("." + selected).length == 0) {
				return;
			}
			items.removeClass(selected);
			if(free <= 0) {
				remove_select_data(id);
				new_request(id);
				$(hidden).val("");
				wpdevartShowError(div_container, wpdevartBooking(id, "error_day"));
				return;
			}
			$(el).addClass(selected);
			$(div_container).find(".error_text_container,.successfully_text_container").fadeOut(10);
			if($(div_container).hasClass("hours_enabled") && hour == false) {
				/* another day: the hours of the old day are not chosen any more */
				remove_select_data(id);
				$("#wpdevart_count_item" + id + " option").remove();
				waiting = false;
				start_index = "";
				$(hidden).val(this_date);
				$(div_container).find('.wpdevart-hours-container').show();
				$(div_container).find('.wpdevart-hours-overlay').show();
				var booking_id = id,
					request = new_request(id);
				wpdevartPost({
					action: 'wpdevart_ajax',
					wpdevart_reserv_id: edited_booking(id),
					wpdevart_selected_date: this_date,
					wpdevart_hours: true,
					wpdevart_id: $(div_container).data('id')
				}, function (data) {
					if(request != day_requests[booking_id]) {
						return;
					}
					$(div_container).find('div.wpdevart-hours').replaceWith(data);
					$(div_container).find('.wpdevart-hours-overlay').hide();
				}, function () {
					if(request == day_requests[booking_id]) {
						wpdevartSendError(div_container);
					}
				});
				return;
			}
			$(hidden).val(this_date);
			$("#wpdevart_booking_form_" + id).show();
			choice_ready(hour, el, div_container, this_date, this_date, "", "", $(el).data("dateformat"), 1, free, "error_day");
		}

		/* The days or hours are chosen: shows the prices and the button. The days are checked and their prices are loaded from the server first. */
		function choice_ready(hour, el, div_container, check_in, check_out, check_in_text, check_out_text, single_date, count, places, error) {
			var booking_id = id,
				position = pos,
				item = hour ? "wpdevart-hour-item" : "wpdevart-day",
				selected = hour ? "hour_selected" : "selected",
				offset = wpdevartBooking(id, "offset"),
				form_container = $(div_container).find(".wpdevart-booking-form-container");
			function not_possible() {
				if(!hour) {
					$("#wpdevart_single_day" + booking_id).val("");
				}
				$("#wpdevart_form_hour" + booking_id).val("");
				reservationError(div_container,booking_id,item,selected,offset,error);
			}
			function show(days) {
				if(!fill_count(booking_id, places)) {
					not_possible();
					return;
				}
				reservation_info(el,0,"","","","",booking_id,0,check_in_text,check_out_text,"",single_date,count,position,selected,days);
				$("#wpdevart-submit" + booking_id).show();
				/* the stay picker shows the price below the calendar and has a button for the form */
				if($(div_container).hasClass("wpdevart-stay")) {
					return;
				}
				$(window).scrollTo( $(form_container), 400,{'offset':{'top':-(offset)}});
			}
			if(hour) {
				show([]);
				return;
			}
			$("#wpdevart-submit" + booking_id).hide();
			load_days(booking_id, check_in, check_out, function (data) {
				if(single_date === false && $("#wpdevart_form_checkin" + booking_id).val() !== check_in) {
					/* the choice was removed in the meantime (the "x" of the stay picker) */
					return;
				}
				if(!data || !data.length) {
					not_possible();
					return;
				}
				places = free_places(data, wpdevartBooking(booking_id, "night") == 1, places);
				show(data);
			}, function () {
				get_items(booking_id, false).removeClass("selected checkin_night checkout_night");
				$("#wpdevart_single_day" + booking_id).val("");
				remove_select_data(booking_id);
				wpdevartSendError(div_container);
			});
		}

		/* prices and free places of the days; 0 when a day is not available. Only the last request counts. */
		function load_days(booking_id, from, to, done, fail) {
			var request = new_request(booking_id),
				nights = wpdevartBooking(booking_id, "night") == 1;
			wpdevartPost({
				action: 'wpdevart_get_interval_dates',
				wpdevart_reserv_id: edited_booking(booking_id),
				wpdevart_start_date: from,
				wpdevart_end_date: to,
				wpdevart_id: wpdevartBooking(booking_id, "id")
			}, function (data) {
				if(request != day_requests[booking_id]) {
					return;
				}
				try {
					data = (typeof data == "string") ? JSON.parse(data) : data;
				} catch(error) {
					fail();
					return;
				}
				/* price for night: the last row is the day of departure, also when this day is not in the calendar */
				if(nights && data && data.length && from != to && data[data.length - 1].day != to) {
					data.push({day: to, data: '{"available":"0","price":"0"}'});
				}
				done(data);
			}, function () {
				if(request == day_requests[booking_id]) {
					fail();
				}
			}, "GET");
		}
		/* the smallest number of free places in the period, also for the days that are not in the shown month */
		function free_places(days, nights, places) {
			$.each(days, function(i, row){
				if(nights && days.length > 1 && i == days.length - 1) {
					return;
				}
				var day = JSON.parse(row.data),
					free = (day.status && day.status != "available") ? 0 : parseInt(day.available, 10);
				if(!isNaN(free)) {
					places = (places === null) ? free : Math.min(places, free);
				}
			});
			return places;
		}
		/* options of "Item count" (if the form has it); false when the smallest number that can be booked is not free */
		function fill_count(booking_id, places) {
			var select = $("#wpdevart_count_item" + booking_id),
				first = Math.max(1, parseInt(wpdevartBooking(booking_id, "min_item"), 10) || 1),
				last = parseInt(wpdevartBooking(booking_id, "max_item"), 10) || 0,
				old_count = parseInt(select.val(), 10) || 0,
				options = "";
			if(!select.length) {
				return places === null || places > 0;
			}
			last = (last > 0) ? Math.min(last, places) : places;
			for(var j = first; j <= last; j++) {
				options += "<option value='" + j + "'>" + j + "</option>";
			}
			select.html(options);
			if(old_count > first && old_count <= last) {
				select.val(old_count);
			}
			return first <= last;
		}
		
		$("body").on("change",'.confirm_email',function(event){
			var email = $(this).closest(".booking_calendar_main_container").find("input.wpdevart-email");
			var	label = $(this).closest(".wpdevart-fild-item-container").find("label").text();
			if($(email).length && $(this).val() != "" && $(this).val() != $(email).val()){
				alert(label + ": " + wpdevart.confirm_email);
			}
		});
		
		
		
		$("body").on("click",".notice_text_close", function(){
			$(this).parent().fadeOut(10);
		});
		$(function() {
			$( ".booking_calendar_main_container .datepicker" ).datepicker({
			  dateFormat: "yy-mm-dd"
			});
		});

		wpdevart_responsive();
			
		$("body").on("click",'.wpdevart-day-hours',function(event){
			event.stopPropagation();
		});
	}

	wpdevartScriptOb = new wpdevartScript();	
});
jQuery( document ).ajaxComplete(function() {
	wpdevart_responsive();
	wpdevartSteppers();
});
jQuery(function() {
	wpdevartSteppers();
});
jQuery( window ).on("resize load", function() {
	wpdevart_responsive();
});
/* a font of the site changes the width of the texts when it is loaded */
if(document.fonts && document.fonts.ready){
	document.fonts.ready.then(function() {
		wpdevart_responsive();
	});
}
/* a calendar with a new design can get its width later, for example in a closed tab */
jQuery(function() {
	if(!window.ResizeObserver){
		return;
	}
	var observer = new ResizeObserver(function(entries) {
		var changed = false;
		jQuery.each(entries, function(index, entry) {
			var width = Math.round(entry.contentRect.width);
			if(jQuery(entry.target).data("wpdevart_width") !== width){
				jQuery(entry.target).data("wpdevart_width", width);
				changed = true;
			}
		});
		if(changed){
			window.requestAnimationFrame(function() {
				wpdevart_responsive();
			});
		}
	});
	jQuery(".booking_calendar_main_container.wpdevart-design").each(function() {
		observer.observe(this);
	});
});

/*
* All requests of the calendar. A page from a page cache can have an old security code: then the server answers 403.
* In this case a new code is loaded and the request is sent once more.
*/
function wpdevartPost(data, success, fail, type) {
	var is_form = (typeof FormData != "undefined" && data instanceof FormData);
	function send(repeated) {
		if(is_form) {
			/* Safari before 11.1 can not replace a value; the server takes the last one */
			data[data.set ? "set" : "append"]("wpdevart_nonce", wpdevart.ajaxNonce);
		} else {
			data.wpdevart_nonce = wpdevart.ajaxNonce;
		}
		jQuery.ajax({
			url: wpdevart.ajaxUrl,
			type: type || "POST",
			data: data,
			processData: !is_form,
			contentType: is_form ? false : "application/x-www-form-urlencoded; charset=UTF-8",
			success: success,
			error: function (xhr) {
				if(repeated || xhr.status != 403) {
					fail(xhr);
					return;
				}
				jQuery.post(wpdevart.ajaxUrl, {action: "wpdevart_refresh_nonce"}, function (answer) {
					if(answer && answer.success && answer.data && answer.data.nonce) {
						wpdevart.ajaxNonce = answer.data.nonce;
						send(true);
					} else {
						fail(xhr);
					}
				}, "json").fail(function () {
					fail(xhr);
				});
			}
		});
	}
	send(false);
}
/* a normal answer is HTML (the calendar or a redirect script), not "0", "-1" or an empty text */
function wpdevartIsAnswer(data) {
	return typeof data == "string" && data.indexOf("<") != -1;
}
/* No answer from the server: the calendar and the typed text stay, so the visitor can try again. */
function wpdevartSendError(el) {
	var main = jQuery(el).closest(".booking_calendar_main_container");
	if(!main.length) {
		main = jQuery(el).closest(".booking_calendar_container");
	}
	main.find(".wpdevart-load-overlay,.wpdevart-hours-overlay").hide();
	main.find(".wpdevart-submit").removeClass("load");
	wpdevartShowError(main, wpdevart.send_error || "Sorry, something went wrong. Please try again.");
}
function wpdevartShowError(main, text) {
	var box = jQuery(main).find(".error_text_container:not(.email_error)").first(),
		offset = jQuery(main).data("offset") || 0;
	jQuery(main).find(".successfully_text_container,.email_error").hide();
	if(!box.length) {
		alert(text);
		return;
	}
	box.html("<span class='error_text'>" + text + "</span><span class='notice_text_close'><i class='fa fa-close'></i></span>").stop(true, true).fadeIn();
	jQuery(window).scrollTo( box, 400,{'offset':{'top':-(offset)}});
}
/* shows the answer to a sent form; the messages of the last answer are removed */
function wpdevartShowAnswer(main, data) {
	jQuery(main).find(".booking_calendar_container").find(".successfully_text_container,.email_error").remove();
	jQuery(main).find(".booking_calendar_container .error_text_container").hide();
	jQuery(main).find("div.booking_calendar_main").replaceWith(data);
}
/* the month of the calendar as 2026-12; the first cells can be days of the month before */
function wpdevartShownMonth(main) {
	return String(jQuery(main).find(".wpdevart-day").eq(10).data("date") || "").substr(0, 7);
}
/* the fields of a form as {name: value} */
function wpdevartFormData(form) {
	var reserv_data = {};
	jQuery(form).find("input[type=text],button,input[type=hidden],input[type=checkbox],input[type=radio],select,textarea").each(function(index,element){
		var name = jQuery(element).attr("name");
		if(!name) {
			return;
		}
		if(jQuery(element).is("input[type=checkbox]")) {
			reserv_data[name] = jQuery(element).is(':checked') ? "on" : "";
		} else if(jQuery(element).is("input[type=radio]")) {
			if(jQuery(element).is(':checked')) {
				reserv_data[name] = jQuery(element).val();
			} else if(typeof reserv_data[name] == "undefined") {
				reserv_data[name] = "";
			}
		} else if(jQuery(element).is("select") && jQuery(element).attr("multiple") == "multiple"){
			if(jQuery(element).val()) {
				reserv_data[name] = jQuery(element).val().join("|wpdev|");
			}
		} else {
			reserv_data[name] = jQuery(element).val();
		}
	});
	return reserv_data;
}
/* selects, checkboxes and files as they were when the page was loaded */
function wpdevartResetFields(form) {
	jQuery(form).find("select option").prop("selected", function () {
		return this.defaultSelected;
	});
	jQuery(form).find("input[type=checkbox],input[type=radio]").prop("checked", function () {
		return this.defaultChecked;
	});
	jQuery(form).find("input[type=file]").val("");
	jQuery(form).find("select[data-view=buttons]").trigger("wpdevart:refresh");
}

/*
* + and - buttons. The list stays in the form (hidden), the buttons only choose another option of it,
* so the prices and the sent data are the same as with the list.
*/
function wpdevartSteppers() {
	jQuery(".wpdevart-booking-form-container select[data-view=buttons]").each(function() {
		var select = jQuery(this),
			label = select.closest(".wpdevart-fild-item-container").children("label").text(),
			stepper = jQuery("<div class='wpdevart-stepper' role='group'><span class='wpdevart-step' role='button' tabindex='0' data-step='-1'>&minus;</span><span class='wpdevart-step-value' aria-live='polite'></span><span class='wpdevart-step' role='button' tabindex='0' data-step='1'>+</span></div>");
		if(select.data("stepper")) {
			return;
		}
		function refresh() {
			var index = select.prop("selectedIndex"),
				last = select.find("option").length - 1;
			stepper.find(".wpdevart-step-value").text(index < 0 ? "" : select.find("option").eq(index).text().trim());
			stepper.find("[data-step='-1']").attr("aria-disabled", index <= 0 ? "true" : "false");
			stepper.find("[data-step='1']").attr("aria-disabled", index >= last ? "true" : "false");
		}
		select.data("stepper", true).addClass("wpdevart-stepper-list").attr({"tabindex": "-1", "aria-hidden": "true"}).after(stepper);
		stepper.attr("aria-label", label);
		stepper.find("[data-step='-1']").attr("aria-label", wpdevart.less || "-");
		stepper.find("[data-step='1']").attr("aria-label", wpdevart.more || "+");
		stepper.on("click", ".wpdevart-step", function() {
			var index = select.prop("selectedIndex") + parseInt(jQuery(this).data("step"), 10);
			if(index >= 0 && index < select.find("option").length) {
				select.prop("selectedIndex", index).trigger("change");
			}
		}).on("keydown", ".wpdevart-step", function(e) {
			if(e.key === "Enter" || e.key === " " || e.key === "Spacebar") {
				e.preventDefault();
				jQuery(this).trigger("click");
			}
		});
		select.on("change wpdevart:refresh", refresh);
		/* the numbers of the item count are changed when other days are chosen */
		if(window.MutationObserver) {
			new MutationObserver(refresh).observe(this, {childList: true});
		}
		refresh();
	});
}
/* The chosen item of an extra: an option of a list or a checkbox. A checkbox that is not ticked costs nothing. */
function wpdevartExtraItem(el) {
	var box = jQuery(el).is("input"),
		item = box ? jQuery(el) : jQuery(el).find("option:selected"),
		chosen = box ? jQuery(el).is(":checked") : (item.length != 0 && item.val() !== "");
	return {
		chosen: chosen,
		price: chosen ? (parseFloat(item.data("price")) || 0) : 0,
		operation: wpdevartOp(item.data("operation")),
		type: item.data("type"),
		label: item.data("label")
	};
}
/* the chosen item of an extra, or true/false for a checkbox */
function wpdevartExtraValue(el) {
	return jQuery(el).is("input") ? jQuery(el).is(":checked") : jQuery(el).val();
}
/*
* Another item count for an edited booking: the server counts the extras with the prices of the settings, which can be others
* than at the time of the booking. An extra that was deleted in the settings is not a part of the booking any more.
*/
function wpdevartCurrentExtras(form_container, units) {
	jQuery(form_container).find(".wpdevart-extra-info").each(function() {
		var row = jQuery(this),
			extra = jQuery(form_container).find("[id='" + row.data("id") + "']"),
			item, percent;
		if(!extra.length) {
			row.remove();
			return;
		}
		if(!row.data("booked") || !units) {
			return;
		}
		item = wpdevartExtraItem(extra);
		percent = item.type != "price";
		row.removeData("booked").toggleClass("wpdevart_none", !item.chosen);
		row.find(".extra_percent").html(percent && item.price ? wpdevartEscHtml(item.price) + "%" : "").toggle(percent && item.price != 0);
		row.find(".extra_price").data({extraop: item.operation, extraprice: (percent || extra.hasClass("wpdevart-independent")) ? item.price : item.price * units}).toggle(item.price != 0);
		row.find("input.extra_price_value").val(item.price ? item.operation + item.price : "");
		row.find("span.extra_price_value").html("");
	});
	wpdevartFirstExtra(form_container);
}
/* The line above the extras is drawn at the first extra that is shown. */
function wpdevartFirstExtra(form_container) {
	jQuery(form_container).find(".wpdevart-extra-info").removeClass("wpdevart-extra-0").not(".wpdevart_none").first().addClass("wpdevart-extra-0");
}
/* The price of the booked days for the item count. unit: price of the days for one item, units: number of days, nights or hours. */
function wpdevartItemsPrice(booking_id, unit, units, count) {
	count = parseInt(count, 10) || 0;
	/* the price by number of people (js/people_price.js of the Extended version) */
	return (typeof wpdevartPeoplePrice == "function") ? wpdevartPeoplePrice(booking_id, unit, units, count) : unit * count;
}
/* method: getResponse or reset */
function wpdevartRecaptcha(booking_id, method) {
	var box = jQuery("#recaptcha" + booking_id),
		widget = box.data("widget");
	if(!box.length) {
		return "";
	}
	if(typeof widget == "undefined") {
		widget = jQuery(".g-recaptcha").index(box);
	}
	try {
		return grecaptcha[method](widget) || "";
	} catch(error) {
		return "";
	}
}

function reservationError(div_container,id,item,selected,offset,type) {
	jQuery("#booking_calendar_main_container_"+id+" ."+item).removeClass(selected + " checkin_night checkout_night");
	remove_select_data(id);
	wpdevartShowError(div_container, wpdevartBooking(id, type));
}

/* nothing is chosen: empties the days and hours of the form (not the day of a calendar with hours) and hides the button */
function remove_select_data(id) {
	jQuery("#wpdevart_form_checkin"+id+",#wpdevart_form_checkout"+id+",#wpdevart_form_night_count"+id+",#wpdevart_start_hour"+id+",#wpdevart_end_hour"+id+",#wpdevart_form_hour"+id).val('');
	jQuery("#wpdevart-submit"+id).hide();
	jQuery("#check-info-"+id).text(jQuery("#check-info-"+id).data("content"));
}

function wpdevart_set_value(id,value) {
	jQuery("#"+id).val(value);
}

/* How many days, nights or hours are chosen. It is kept from the moment they were chosen, because the calendar can show another month now. */
function wpdevartUnits(form_container, hours_enabled) {
	var units = jQuery(form_container).find(".wpdevart_price_value").data("units");
	if(typeof units != "undefined") {
		return units;
	}
	return hours_enabled ? jQuery(form_container).prev().find(".wpdevart-hour-available.hour_selected").length : 0;
}

function change_count(el,id,pos,currency) {
	var old_price = 0,
		total_price = 0,
		extra_price_value = 0,
		extraprice = 0,
		booking_id = jQuery(el).closest(".booking_calendar_main_container").data('booking_id'),
		form_container = jQuery(el).closest(".wpdevart-booking-form-container"),
	    item_count = jQuery(el).val(),
	    selected_count = wpdevartUnits(form_container, wpdevartBooking(booking_id, "hours_enabled")),
	    operation = "+";
	
	/* the price of one item; it is also known when the prices are hidden */
	old_price = parseFloat(jQuery(form_container).find(".wpdevart_price_value").data("unit"));
	if(isNaN(old_price)) {
		old_price = jQuery(form_container).find(".price").length != 0 ? parseFloat(jQuery(form_container).find(".price").data("price")) : 0;
	}
	var items_price = wpdevartItemsPrice(booking_id, old_price, selected_count, jQuery(el).val());
	total_price = items_price;
	if(jQuery(form_container).closest("#wpdevart_update_res").length) {
		wpdevartCurrentExtras(form_container, selected_count);
	}
	if(jQuery(form_container).find(".wpdevart-extra-info").length != 0) {
		jQuery(form_container).find(".wpdevart-extra-info").each(function(i, e){
			var extra = jQuery(form_container).find("[id='" + jQuery(this).data('id') + "']");
			if(jQuery(this).find("input.extra_price_value").val() != "") {
				operation = wpdevartOp(jQuery(this).find(".extra_price").data("extraop"));
				extraprice = parseFloat(jQuery(this).find(".extra_price").data("extraprice")) || 0;
				if( jQuery(this).find(".extra_percent").length != 0 && jQuery(this).find(".extra_percent").css("display") != "none") {
					extraprice = (extraprice * items_price) / 100;
				} else if(!extra.hasClass("wpdevart-independent_counts")) {
					extraprice = extraprice * item_count;
				}
				jQuery(this).find("input.extra_price_value").val(operation + extraprice);
				jQuery(this).find("span.extra_price_value").html(operation + (pos=="before" ? currency : "") + wpdaformatTwoDecimals(extraprice) + (pos=="after" ? currency : ""));
				total_price = (operation == "+")? (total_price + extraprice) : (total_price - extraprice);
				extra_price_value += operation + extraprice;
			}
		});
	}

	jQuery(form_container).find(".start_total_price span").html(wpdaformatTwoDecimals(total_price));
	if(jQuery(form_container).find(".price").length != 0)
		jQuery(form_container).find(".price span").html(wpdaformatTwoDecimals(items_price));
	jQuery(form_container).find(".wpdevart_extra_price_value").val(wpdevartEvalPrice(extra_price_value));
	if(isNaN(total_price)){
		total_price = wpdevartEvalPrice(extra_price_value);	
	}
	jQuery(form_container).find(".wpdevart_total_price_value").val(total_price);	
	jQuery(form_container).find(".wpdevart_price_value").val(items_price);
	changeTotalPrice(pos,total_price,selected_count,form_container,currency,booking_id);

	if(jQuery(form_container).find(".count_item").length != 0) {
		jQuery(form_container).find(".count_item").html(jQuery(el).val());
	}
}
function change_extra(el,pos,currency) {
	var id = jQuery(el).attr("id"),
		form_container = jQuery(el).closest(".wpdevart-booking-form-container"),
	    extra_item = wpdevartExtraItem(el),
	    thisprice = extra_item.price,
	    thisop = extra_item.operation,
	    label = extra_item.label,
	    thistype = extra_item.type,
	    item_count =  (jQuery(form_container).find(".wpdevart_count_item").length !=0)? jQuery(form_container).find(".wpdevart_count_item").val() : 1,
	    total_price =  0,
	    extra_price_value =  0,
		price = parseFloat(jQuery(form_container).find(".wpdevart_price_value").val()) || 0,
		booking_id = jQuery(el).closest(".booking_calendar_main_container").data('booking_id'),
		selected_count = wpdevartUnits(form_container, wpdevartBooking(booking_id, "hours_enabled"));

	if(jQuery(form_container).find("."+id).length != 0) {
		var booked = jQuery(form_container).find("."+id).data("booked"),
			as_booked = booked && booked.value === wpdevartExtraValue(el);
		jQuery(form_container).find("."+id).toggleClass("wpdevart_none", as_booked ? booked.hidden : !extra_item.chosen);
		wpdevartFirstExtra(form_container);
		jQuery(form_container).find("."+id+" .extra_price").data("extraop", thisop);
		jQuery(form_container).find("."+id+" .option_label").html(wpdevartEscHtml(label));
		if(as_booked) {
			/* the booked item is chosen again: with its old price */
			jQuery(form_container).find("."+id).html(booked.html);
		} else if(thisprice) {
			if(!jQuery(el).hasClass("wpdevart-independent") && !jQuery(el).hasClass("wpdevart-independent_counts")) {
				var indep_price = thisprice * selected_count * item_count;
			}  
			else if(jQuery(el).hasClass("wpdevart-independent") && jQuery(el).hasClass("wpdevart-independent_counts")) {
				var indep_price = thisprice;
			} 
			else if(jQuery(el).hasClass("wpdevart-independent")) {
				var indep_price = thisprice * item_count;
			} 
			else if(jQuery(el).hasClass("wpdevart-independent_counts")){
				var indep_price = thisprice * selected_count;
			}
			
			if(thistype == "price") {
				jQuery(form_container).find("."+id+" span.extra_price_value").html(thisop+(pos=="before" ? currency : "")+ wpdaformatTwoDecimals(indep_price) +(pos=="after" ? currency : ""));
				jQuery(form_container).find("."+id+" input.extra_price_value").val(thisop+indep_price);
				jQuery(form_container).find("."+id+" .extra_percent").hide();
				jQuery(form_container).find("."+id+" .extra_price").show();
				if(jQuery(el).hasClass("wpdevart-independent")) {
					jQuery(form_container).find("."+id+" .extra_price").data("extraprice", thisprice);
				} else {
					jQuery(form_container).find("."+id+" .extra_price").data("extraprice", (thisprice*selected_count));
				}
			} else {
				var new_price = (price*thisprice)/100;
				jQuery(form_container).find("."+id+" span.extra_price_value").html(thisop+(pos=="before" ? currency : "")+wpdaformatTwoDecimals(new_price)+(pos=="after" ? currency : ""));
				jQuery(form_container).find("."+id+" input.extra_price_value").val(thisop+new_price);
				jQuery(form_container).find("."+id+" .extra_percent").html(wpdevartEscHtml(thisprice)+"%").show();
				jQuery(form_container).find("."+id+" .extra_price").show();
				jQuery(form_container).find("."+id+" .extra_price").data("extraprice", thisprice);
			}
		} else {
			jQuery(form_container).find("."+id+" span.extra_price_value").html("");
			jQuery(form_container).find("."+id+" input.extra_price_value").val("");
			jQuery(form_container).find("."+id+" .extra_percent,."+id+" .extra_price").hide();
		}
		jQuery(form_container).find("input.extra_price_value").each(function(){
			extra_price_value += jQuery(this).val();
		});
		total_price = price + wpdevartEvalPrice(extra_price_value);
		jQuery(form_container).find(".start_total_price span").html(wpdaformatTwoDecimals(total_price));
		
		jQuery(form_container).find(".wpdevart_total_price_value").val(total_price);
		jQuery(form_container).find(".wpdevart_extra_price_value").val(wpdevartEvalPrice(extra_price_value));
		changeTotalPrice(pos,total_price,selected_count,form_container,currency,booking_id);
	}
	
}

function reservation_info(el,price,price_div,total_div,extra_div,currency,id,extra_price_value,check_in,check_out,item_count,single_date,selected_count,pos,selected,date_data) {
	/*Reservation info*/
	var day_info = "";
	/* the containers are found by the number of the calendar, because the clicked day can already be gone (another month) */
	var main_container = jQuery("#booking_calendar_main_container_" + id),
		form_container = main_container.find(".wpdevart-booking-form-container"),
		booking_id = id,
		hours_enabled = wpdevartBooking(booking_id, "hours_enabled"),
		total_tr = wpdevartBooking(booking_id, "total"),
		hide_price = wpdevartBooking(booking_id, "hide_price"),
		forNight = wpdevartBooking(booking_id, "night");
	if(hours_enabled) {
		main_container.find(".wpdevart-hour-item."+selected).each(function(index,sel_element) {
			if(jQuery(sel_element).find(".new-price").length != 0) {
				price += parseFloat(jQuery(sel_element).find(".new-price").data("price")) || 0;
			}
			currency = jQuery(sel_element).data("currency");
		});
	} else { 
		selected_count = (forNight == 1 && date_data.length > 1) ? (date_data.length - 1) : date_data.length;
		var i = 0;
		jQuery.each(date_data, function (index, value) {
			i++;
			var current_date = JSON.parse(value.data);
			/* a day without a price costs nothing */
			if(!(forNight == 1 && date_data.length > 1 && i == date_data.length)){
				price += parseFloat(current_date.price) || 0;
			}
		});
		currency = main_container.find(".wpdevart-day").first().data("currency");
	}
	if(isNaN(price)){
		price = 0;
	}
	/* the price of the days for one item; the information is written for one item first */
	var unit_price = price;
	price = wpdevartItemsPrice(booking_id, unit_price, selected_count, 1);
	var total_price = price;
	
	if(jQuery(form_container).find(".wpdevart_count_item").length != 0) {
		item_count = "<div class='reserv_info_row'><span class='reserv_info_cell'>" +  (jQuery(form_container).find(".wpdevart_count_item").closest(".wpdevart-fild-item-container").find("label").html()) + "</span><span class='reserv_info_cell_value count_item'>1</span></div>";
	}
	if(jQuery(form_container).find(".wpdevart_extras").length != 0) {
		jQuery(form_container).find(".wpdevart_extras").each(function(sel_index,select){
			var label = jQuery(select).closest(".wpdevart-fild-item-container").children("label").html(),
				extra_item = wpdevartExtraItem(select),
				option_label = extra_item.label,
				operation = extra_item.operation,
				type = extra_item.type,
				opt_price = extra_item.price;
				if(jQuery(this).hasClass("wpdevart-independent")) {
					var indep_price = opt_price;
				} else {
					var indep_price = opt_price * selected_count;
				}
				
				
			
			if(type == "price") {
				if(opt_price != 0 || opt_price != "") {
					var option_info = "<span class='extra_percent' style='display:none;'></span><span class='extra_price' data-extraprice='"+(indep_price)+"' data-extraop='"+operation+"' style='display:inline-block;'><span class='extra_price_value'>"+operation+((pos == "before") ? currency : "")+wpdaformatTwoDecimals(indep_price)+((pos == "after") ? currency : "")+"</span></span><input type='hidden' class='extra_price_value' value='"+operation+(indep_price)+"'>";
				} else {
					var option_info = "<span class='extra_percent' style='display:none;'></span><span class='extra_price' data-extraprice='"+opt_price+"' data-extraop='"+operation+"'  style='display:none;'><span class='extra_price_value'></span></span><input type='hidden' class='extra_price_value' value=''>";
				}
				total_price = (operation == "+")? (total_price + indep_price) : (total_price - indep_price);
				total_price = parseFloat(total_price);
				extra_price_value += operation+indep_price;
			} else {
				if(opt_price != 0 || opt_price != "") {
					var option_info = "<span class='extra_percent'>"+operation+opt_price+"%</span><span class='extra_price' data-extraprice='"+opt_price+"' data-extraop='"+operation+"'  style='display:inline-block;'><span class='extra_price_value'>"+operation+((pos == "before") ? currency : "")+(wpdaformatTwoDecimals((price * opt_price)/100))+((pos == "after") ? currency : "")+"</span></span><input type='hidden' class='extra_price_value' value='"+operation+((price * opt_price)/100)+"'>";
				} else {
					var option_info = "<span class='extra_percent'></span><span class='extra_price' data-extraprice='"+opt_price+"' data-extraop='"+operation+"'  style='display:none;'><span class='extra_price_value'></span></span><input type='hidden' class='extra_price_value' value=''>";
				}
				total_price = (operation == "+")? (total_price + ((price * opt_price)/100)) : (total_price - ((price * opt_price)/100));
				total_price = parseFloat(total_price);
				extra_price_value += operation+((price * opt_price)/100);
			}
			extra_div += "<div class='wpdevart-extra-info wpdevart-extra-"+sel_index+" reserv_info_row "+(jQuery(select).attr("id"))+(extra_item.chosen ? "" : " wpdevart_none")+"' data-id='"+(jQuery(select).attr("id"))+"'><span class='reserv_info_cell'>"+label+"</span><span class='reserv_info_cell_value'><span class='option_label'>"+wpdevartEscHtml(option_label)+"</span>"+option_info+"</span></div>";
			
		});
	}
	if(isNaN(total_price)){
		total_price = wpdevartEvalPrice(extra_price_value);	
	}
	if(price != 0 || wpdevartBooking(booking_id, "people")) {
		price_div = (hide_price == 1) ? "" : "<div class='reserv_info_row'><span class='reserv_info_cell'>"+wpdevartEscHtml(main_container.data("price"))+"</span><span class='reserv_info_cell_value price' data-price='"+price+"'>"+((pos == "before") ? currency : "")+"<span>"+wpdaformatTwoDecimals(price)+"</span>"+((pos == "after") ? currency : "")+"</span></div>";
	}
	total_div = (hide_price == 1) ? "" : "<div class='wpdevart-total-price reserv_info_row'><span class='reserv_info_cell'>" + total_tr + "</span><span class='reserv_info_cell_value total_price'><span class='start_total_price'>"+((pos == "before") ? currency : "")+"<span>" + wpdaformatTwoDecimals(total_price) + "</span>"+((pos == "after") ? currency : "")+"</span><span class='sale_total_price'></span></span></div>";
	
	if(single_date === false) {
		if(hours_enabled) {
			day_info = "<div class='reserv_info_row'><span class='reserv_info_cell'>" + wpdevart.date + "</span><span class='reserv_info_cell_value'>"+wpdevartEscHtml(main_container.find(".wpdevart-day.selected").data("dateformat") || jQuery("#wpdevart_single_day" + id).val())+"</span></div>";
		}		
		jQuery(form_container).find(".check-info").html(day_info + "<div class='reserv_info_row'><span class='reserv_info_cell'>" + jQuery(form_container).find("label.wpdevart_form_checkin").html() + "</span><span class='reserv_info_cell_value'>"+wpdevartEscHtml(check_in)+"</span></div><div class='reserv_info_row'><span class='reserv_info_cell'>" + jQuery(form_container).find("label.wpdevart_form_checkout").html() + "</span><span class='reserv_info_cell_value'>"+wpdevartEscHtml(check_out)+"</span></div>"+item_count+price_div+extra_div+total_div+"");
	} else {
		if(hours_enabled) {
			jQuery(form_container).find(".check-info").html("<div class='reserv_info_row'><span class='reserv_info_cell'>" + wpdevart.date + "</span><span class='reserv_info_cell_value'>"+wpdevartEscHtml(main_container.find(".wpdevart-day.selected").data("dateformat") || jQuery("#wpdevart_single_day" + id).val())+"</span></div><div class='reserv_info_row'><span 	class='reserv_info_cell'>" + wpdevart.hour + "</span><span class='reserv_info_cell_value'>"+wpdevartEscHtml(single_date)+"</span></div>"+item_count+price_div+extra_div+total_div);
		} else {
			jQuery(form_container).find(".check-info").html("<div class='reserv_info_row'><span 	class='reserv_info_cell'>" + wpdevart.date + "</span><span class='reserv_info_cell_value'>"+wpdevartEscHtml(single_date)+"</span></div>"+item_count+price_div+extra_div+total_div);
		}
	}
	jQuery(form_container).find(".wpdevart_extra_price_value").val(wpdevartEvalPrice(extra_price_value));
    jQuery(form_container).find(".wpdevart_total_price_value").val(total_price);	
	jQuery(form_container).find(".wpdevart_price_value").val(price).data({unit: unit_price, units: selected_count});
	wpdevartFirstExtra(form_container);
	changeTotalPrice(pos,total_price,selected_count,form_container,currency,booking_id);
	/* the information above is for one item */
	var count_select = jQuery(form_container).find(".wpdevart_count_item").first();
	if(count_select.length && count_select.val() && count_select.val() != 1) {
		change_count(count_select[0],id,pos,currency);
	}
}
function changeTotalPrice(pos,total_price,day_count,form_container,currency,booking_id){
	var hours_enabled = wpdevartBooking(booking_id, "hours_enabled");
	var conditions = hours_enabled ? wpdevartBooking(booking_id, "hours_conditions") : wpdevartBooking(booking_id, "conditions");
	conditions = conditions ? JSON.parse( conditions ) : null;
    if(conditions !== null && conditions){
		var ex = 0;
		var index = 0;
		jQuery.each( conditions.count, function(i, el){
			if(el !== "" && day_count == el){
				ex = 1;
				index = i;
			}
		} );
		if(ex == 1){
			var type = (typeof conditions.type != "undefined") ? conditions.type[index] : "percent";
			if(type == "percent"){
				var total = total_price - (total_price * conditions.percent[index])/100;
				jQuery("#wpdevart_sale_type" + booking_id ).val("percent");
			} else{
				var total = total_price - conditions.percent[index];
				jQuery("#wpdevart_sale_type" + booking_id ).val("price");
			}
			var sale_value = wpdevartEscHtml(conditions.percent[index]);
			var sale = (type == "percent") ? sale_value + "%" : (((pos == "before") ? currency : "") + (sale_value + ((pos == "after") ? currency : "")));
			jQuery(form_container).find(".sale_total_price").html("<span class='sale_percent'>-" + sale +"</span><span>"+((pos == "before") ? currency : "")+"<span>" + wpdaformatTwoDecimals(total) + "</span>"+((pos == "after") ? currency : "")+"</span>");
			jQuery(form_container).find(".wpdevart_total_price_value").val(total);
			if(!jQuery(form_container).find(".sale_percent_value").length){
				jQuery(form_container).find("form").append('<input type="hidden" class="sale_percent_value" id="sale_percent_value' + booking_id + '" name="sale_percent_value' + booking_id + '" value="' + sale_value + '">');
			} else {
				jQuery(form_container).find(".sale_percent_value").val(conditions.percent[index]);
			}
		} else {
			jQuery(form_container).find(".sale_total_price").html("");
			jQuery(form_container).find(".sale_percent_value").remove();
		}
	}
	/* the deposit below the total (js/deposit.js of the Extended version) */
	if(typeof wpdevartDepositLine === "function"){
		wpdevartDepositLine(booking_id, form_container, pos, currency);
	}
}
function wpdevart_responsive(){
	jQuery(".booking_calendar_main_container").each(function(index,el){
		var narrow = jQuery(el).width() < 450 || jQuery("body").width() < 470;
		jQuery(el).toggleClass("wpdevart-responsive", narrow);
		jQuery(el).find(".wpda-month-name").toggle(!narrow);
		wpdevart_fit_texts(jQuery(el));
	});
}

/*
* The new designs: the width of a day depends on the site and the length of the texts on the language, so the texts are measured.
* If they do not fit, they are not cut: first the short names of the week days, then a smaller layout of the days, at last only the number of free places.
* The classic look stays as it is; only in a narrow calendar the texts get a little smaller if they do not fit.
*/
function wpdevart_fit_texts(main){
	var calendar = main.find(".wpdevart-calendar-container").first(),
		names = calendar.find(".week-day-name .wpda-day-number"),
		texts = calendar.children(".wpdevart-day").children(".day-availability,.day-price");
	main.removeClass("wpdevart-short-days wpdevart-shortest-days wpdevart-tight wpdevart-no-words wpdevart-small-price");
	if(!calendar.is(":visible")){
		return;
	}
	if(!main.hasClass("wpdevart-design") && !main.hasClass("wpdevart-responsive")){
		return;
	}
	/* the entrance animation can turn or scale the calendar; without it the widths are the real ones (the animation goes on) */
	main[0].style.setProperty("transform", "none", "important");
	if(!main.hasClass("wpdevart-design")){
		main.toggleClass("wpdevart-tight", !wpdevart_texts_fit(texts.filter(".day-availability")));
		main[0].style.removeProperty("transform");
		return;
	}
	if(!wpdevart_texts_fit(names)){
		main.addClass("wpdevart-short-days");
		if(names.find(".week-day-short").length && !wpdevart_texts_fit(names)){
			main.addClass("wpdevart-shortest-days");
		}
	}
	if(!wpdevart_texts_fit(texts)){
		main.addClass("wpdevart-tight");
		if(!wpdevart_texts_fit(texts.filter(".day-availability"))){
			main.addClass("wpdevart-no-words");
		}
		if(!wpdevart_texts_fit(texts.filter(".day-price"))){
			main.addClass("wpdevart-small-price");
		}
	}
	main[0].style.removeProperty("transform");
}

/* Is every text as wide as its box or smaller? */
function wpdevart_texts_fit(boxes){
	var fit = true,
		range = document.createRange();
	boxes.each(function(){
		var box = this.getBoundingClientRect().width,
			width = this.offsetWidth,
			style;
		/* hidden texts, also those only for screen readers */
		if(!box || width < 5){
			return;
		}
		style = window.getComputedStyle(this);
		range.selectNodeContents(this);
		/* a part of the page can be scaled by the site; a third of a pixel can not be seen */
		if(range.getBoundingClientRect().width > (width - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight)) * box / width + 0.3){
			fit = false;
			return false;
		}
	});
	return fit;
}

function wpdevart_required(submit) {
	var label = "",
		tag_name = "",
		type = "",
		error = false,
		error_email = false,
		error_confirm_email = false,
		booking_id = jQuery(submit).closest(".booking_calendar_main_container").data('booking_id'),
		offset = wpdevartBooking(booking_id, "offset");
	var email = jQuery(submit).closest(".booking_calendar_main_container").find("input.wpdevart-email");
	if(jQuery(submit).closest("form").find(".wpdevart-required:not(span)").length != 0 || jQuery(submit).closest("form").find(".wpdevart-email").length != 0) {
		jQuery(submit).closest("form").find(".wpdevart-required:not(span),.wpdevart-email").each(function(index,el){
			label = jQuery(el).closest(".wpdevart-fild-item-container").find("label").text();
			tag_name = jQuery(el).prop("tagName");
			type = jQuery(el).attr("type");
			if(tag_name == "INPUT") {
				if(type == "text") {
					if(jQuery(el).val().trim() == "" && !jQuery(el).hasClass("wpdevart-email")) {
						error = true;
					}
					if(jQuery(el).hasClass("wpdevart-email") && validate_email(jQuery(el).val())) {
						if(jQuery(el).val().trim() == "" && jQuery(el).hasClass("wpdevart-required")) {
							error = true;
						}
						if(jQuery(el).val() != "" && !jQuery(el).hasClass("wpdevart-required")){
							error_email = true;
						}else if(jQuery(el).hasClass("wpdevart-required")) {
							error_email = true;
						}
					}
					if(jQuery(el).hasClass("confirm_email") && jQuery(email).length && jQuery(el).val() != jQuery(email).val()){
						error_confirm_email = true;
					}
				} else if(type == "checkbox" || type == "radio") { 
					if(!jQuery(el).is(":checked")) {
						error = true;
					} 
				} else if(type == "file"){
					if(jQuery(el).val().trim() == "") {
						error = true;
					}
				}
			} else if(tag_name == "SELECT") {
				if(typeof jQuery(el).find("option:selected").val() == "undefined" && jQuery(el).find("option:selected").length == 0) {
					error = true;
				}
				if(jQuery(el).find("option:selected").val() == "") {
					error = true;
				}
			}  else if(tag_name == "TEXTAREA") {
				if(jQuery(el).val().trim() == "") {
					error = true;
				}
			}
			if(error === true) {
				alert(label + ": " + wpdevart.required);
				jQuery(el).focus();
				jQuery(window).scrollTo( jQuery(el), 400,{'offset':{'top':-(offset)}});
				return false;
			} else if(error_email === true) {
				alert(wpdevart.emailValid);
				jQuery(el).focus();
				jQuery(window).scrollTo( jQuery(el), 400,{'offset':{'top':-(offset)}});
				return false;
			} else if(error_confirm_email === true) {
				alert(label + ": " + wpdevart.confirm_email);
				jQuery(el).focus();
				jQuery(window).scrollTo( jQuery(el), 400,{'offset':{'top':-(offset)}});
				return false;
			} 
		});
	}
	if(error === true || error_email === true || error_confirm_email === true) {
		return false;
	} else {
		return true;
	}	
}

/* True if this is no e-mail address. The rules are the ones of is_email() in WordPress: the server would save the booking without the address. */
function validate_email(email) {
	return !/^[a-z0-9!#$%&'*+\/=?^_`{|}~.\-]+@([a-z0-9]([a-z0-9\-]*[a-z0-9])?\.)+[a-z0-9][a-z0-9\-]*[a-z0-9]$/i.test(String(email).trim());
}

/* The request that saves a form, with the chosen files; false when a file is too big or of another type. */
function wpdevartRequest(el, booking_id) {
	var offset = wpdevartBooking(booking_id, "offset");
	
	var form_data = new FormData();
	var k = 0;
	var error = 0;
	jQuery.each(el.closest("form").find("input[type=file]"), function() {
		var input_name = jQuery(this).attr("name");
		var label = jQuery(this).closest(".wpdevart-fild-item-container").find("label").text();
		var size = jQuery(this).data("size") * 1000;
		var type = jQuery(this).data("type");
		type = String(type || "").split(",");
		jQuery.each(this.files, function(i, file) {
		    var file_type =  file.name.split('.').pop().toLowerCase();
			if(size != "" && size < file.size){
				alert(label + ": " + wpdevart.file_size);
				error++;
				return false;
			}
			else if(type != "" && type.indexOf(file_type) == -1){
				alert(label + ": " + wpdevart.file_type);
				error++;
				return false;
			}
			form_data.append(input_name, file);
		});
		k++;
		if(error > 0){
			jQuery(this).focus();
			jQuery(window).scrollTo( jQuery(this), 400,{'offset':{'top':-(offset)}});
			return false;
		}
	});
	if(error > 0)
			return false;
	
	
	form_data.append("action" , "wpdevart_form_ajax");
	form_data.append("wpdevart_data" , JSON.stringify(wpdevartFormData(el.closest("form"))));
	form_data.append("wpdevart_id" , wpdevartBooking(booking_id,"id"));
	form_data.append("wpdevart_month" , wpdevartShownMonth(el.closest(".booking_calendar_main_container")));
	form_data.append("wpdevart_submit" , el.attr('id').replace("wpdevart-submit", ""));
	return form_data;
}
function wpdevartec_submit(el,booking_id){
	var offset = wpdevartBooking(booking_id, "offset"),
		form_data = wpdevartRequest(el, booking_id);
	if(!form_data) {
		return false;
	}
	el.addClass("load");
	var reserv_form = el.closest("form");
	var reserv_cont = el.closest(".booking_calendar_main_container");
	var form_div = el.closest(".wpdevart-booking-form-container");
	
	wpdevartPost(form_data, function (data) {
		if(!wpdevartIsAnswer(data)) {
			wpdevartSendError(el);
			return;
		}
		if(jQuery(form_div).hasClass("hide_form") || jQuery(form_div).hasClass("cal_width_pay")) {
			jQuery(form_div).hide();
		} 
		wpdevartShowAnswer(reserv_cont, data);
		/* the payment buttons take the place of the calendar and the form */
		if(jQuery(reserv_cont).find(".wpdevart_order").length) {
			jQuery(form_div).hide();
		}
		jQuery(reserv_cont).find('div.selected').removeClass("selected");
		/* the days have to be chosen again; the typed text is emptied only when the booking is saved */
		var wrong_data = jQuery(reserv_cont).find(".wpdevart_wrong_data").length != 0;
		remove_select_data(booking_id);
		jQuery("#wpdevart_single_day" + booking_id).val("");
		if(!wrong_data) {
			jQuery(reserv_form).find("input[type=text],input[type=hidden],textarea").val("");
			/* the smallest number stays, as in a new form */
			jQuery("#wpdevart_count_item" + booking_id + " option").slice(1).remove();
			wpdevartResetFields(reserv_form);
		}
		jQuery(reserv_form).find(".wpdevart-submit").removeClass("load").hide();
		wpdevartRecaptcha(booking_id, "reset");
		var message = jQuery(reserv_cont).find('.wpdevart_wrong_data,div.successfully_text_container').first();
		jQuery(window).scrollTo( message.length ? message : reserv_cont, 400,{'offset':{'top':-(offset)}});
	}, function () {
		wpdevartSendError(el);
	});
}

function wpdevartDateDiff(start,end) {
	var date1 = new Date(start);
	var date2 = new Date(end);
	var timeDiff = Math.abs(date2.getTime() - date1.getTime());
	var diffDays = Math.ceil(timeDiff / (1000 * 3600 * 24)); 
	return diffDays;
}

function wpdevartBooking(booking_id, el) {
	var wpdevartBookingVar = "wpdevartBooking" + booking_id; 
	var object = window[wpdevartBookingVar]; 
	return object ? object[el] : "";
}

function wpdevartRecaptchaInit(booking_id, el) {
  jQuery(".booking_calendar_main_container .g-recaptcha").each(function () {
      if(typeof jQuery(this).data("widget") != "undefined") {
        return;
      }
      jQuery(this).data("widget", grecaptcha.render(jQuery(this).attr('id'), {
        'sitekey': jQuery(this).attr('data-sitekey'),
        'theme': 'light'
      }));
  });
}

/* Escapes a value before it is inserted as HTML. */
function wpdevartEscHtml(value) {
	return String((value === null || typeof value === "undefined") ? "" : value).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}
/* Extra operations are only + or -. */
function wpdevartOp(value) {
	return (value === "-") ? "-" : "+";
}
/* The sum of numbers like "0+5-2.5"; a negative price of an extra gives "0--5". Anything else gives NaN. */
function wpdevartEvalPrice(value) {
	var sum = 0;
	value = String(value).replace(/\s+/g, "");
	if(!/^[0-9eE+\-.]*$/.test(value)) {
		return NaN;
	}
	value.replace(/([+\-]*)(\d+\.?\d*|\.\d+)(e[+\-]?\d+)?/gi, function(all, signs, number, power) {
		sum += (signs.split("-").length % 2 ? 1 : -1) * parseFloat(number + (power || ""));
		return "";
	});
	return sum;
}
function wpdaformatTwoDecimals(value) {	
    let num = Number(value); // convert to number
    /* 116.655 is held as 116.65499999999999: rounded up as on the server (wpdevart_bc_Library::price_text()) */
    return Number.isInteger(num) ? num : Number((num + (num < 0 ? -1e-9 : 1e-9)).toFixed(2));
}

