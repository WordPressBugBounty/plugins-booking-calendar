var wpdevart_elements = {
    checkbox_enable : function(element){
		if (jQuery('#' + element.id).prop('checked')) {
			if (!jQuery('#' + element.id).closest('.wpdevart-item-container').next().next().hasClass("items_open")) {
			  for (i = 0; i < element.enable.length; i++) {
				 jQuery('#wpdevart_wrap_'+element.enable[i]).parent().parent().slideDown();
			  }
			} else  {
				 jQuery('#' + element.id).closest('.wpdevart-item-container').next().next().slideDown();
			}
		}
		else{
		  if (!jQuery('#' + element.id).closest('.wpdevart-item-container').next().next().hasClass("items_open")) {	
			  for (i = 0; i < element.enable.length; i++) { 
				 jQuery('#wpdevart_wrap_'+element.enable[i]).parent().parent().slideUp();
			  }
		  } else  {
				 jQuery('#' + element.id).closest('.wpdevart-item-container').next().next().slideUp();
			}
		}
    },
    radio_enable : function(element){
		var sel = jQuery('input[type=radio][name="' + element.id + '"]:checked').val();
		for (i = 0; i < element.enable.length; i++) {
		  for (j = 0; j < element.enable[i].val.length; j++) {
			jQuery('#wpdevart_wrap_'+element.enable[i].val[j]).parent().parent().slideUp();
		 }
		}
		for (i = 0; i < element.enable.length; i++) {
		  if(element.enable[i].key == sel){
		    for (j = 0; j < element.enable[i].val.length; j++) {
			  jQuery('#wpdevart_wrap_'+element.enable[i].val[j]).parent().parent().slideDown();
			}
		  }
		}
	}
};


function wpdevart_set_value(id,value) {
	jQuery("#"+id).val(value);
}
function wpdevart_form_submit(event, form_id) {
  var form = jQuery("#"+form_id),
      task = String(form.find("#task").val() || "");
  if (event && event.preventDefault) {
    event.preventDefault();
  }
  /* buttons for several items: at least one has to be checked */
  if (/_selected$/.test(task) && !form.find(".check_for_action:checked").length) {
    alert(wpdevart.select_items);
    form.find("#task").val("");
    return;
  }
  if (/^delete/.test(task) && !confirm(wpdevart.confirm_delete)) {
    form.find("#task,#cur_id").val("");
    return;
  }
  form.submit();
}
/* A setting of another edition was clicked: the message names the edition. */
function wpdevart_pro_message(el) {
	var label = jQuery(el).hasClass("pro_feature") ? jQuery(el) : jQuery(el).find(".pro_feature").first();
	if(!label.length) {
		label = jQuery(el).closest(".wpdevart-fild-item-container").find(".pro_feature").first();
	}
	alert(wpdevart.upgrade.replace("%s", /extended/i.test(label.text()) ? "Extended" : "Pro"));
	jQuery(el).blur();
}


function check_all_checkboxes(el,el_class) {
  if (jQuery(el).is(":checked")) {
	jQuery( "."+el_class ).each(function(){
		jQuery(this).prop( "checked", true );
	});  
  }
  else {
	jQuery( "."+el_class ).each(function(){
		jQuery(this).prop( "checked", false );
	});
  }
}

function submit_form(id){
	jQuery("#"+id).trigger("click");
}
/* One line of a list of hours. arg: name of the list, line: hour, values and the fields with different values (see includes/day_form.php). */
function wpdevart_hour_line(arg, line) {
	var $ = jQuery,
		values = line.values || {},
		mixed = line.mixed || [],
		row = $("<div class='hour_element div-for-clear'></div>");
	function field(name, css, label) {
		var is_mixed = $.inArray(name, mixed) !== -1,
			input = $("<input type='text'>");
		if (name === "hours_availability") {
			input = $("<select></select>");
			$.each(["available", "booked", "unavailable"], function (i, status) {
				input.append($("<option></option>").val(status).text(wpdevart[status]));
			});
			if (is_mixed) {
				input.prepend($("<option value=''></option>").text(wpdevart.different));
			}
		}
		input.addClass(name + " " + css).attr({name: arg + "[" + name + "][]", placeholder: is_mixed ? wpdevart.different : label, "aria-label": label, title: is_mixed ? label + ": " + wpdevart.keep : null});
		if (values[name] !== undefined) {
			input.val(values[name]).data("loaded", String(values[name]));
		}
		return input;
	}
	row.append(
		$("<input type='text' class='hour_value short_input'>").attr({name: arg + "[hour_value][]", placeholder: wpdevart.hour, "aria-label": wpdevart.hour}).val(line.hour || ""),
		field("hour_price", "short_input", wpdevart.price),
		field("hours_marked_price", "short_input", wpdevart.marked_price),
		field("hours_availability", "half_input", wpdevart.set_availability),
		field("hours_number_availability", "half_input", wpdevart.number_availability),
		field("hour_info", "full_input", wpdevart.h_info),
		"<span class='delete_hour_item'><i class='fa fa-close'></i></span>"
	);
	return row.data("from", values.hour_price === undefined ? "" : line.hour);
}
function add_default(el,arg){
	var list = jQuery(el).parent(),
		used = list.find(".hour_value").map(function(){ return jQuery(this).val(); }).get(),
		i, hour;
	function two(number) {
		return (number < 10 ? "0" : "") + number + ":00";
	}
	for(i = 0; i < 24; i++) {
		hour = two(i) + "-" + two(i + 1);
		if(jQuery.inArray(hour, used) === -1) {
			list.append(wpdevart_hour_line(arg, {hour: hour}).addClass("hours_default"));
		}
	}
}
function add_hour(el,arg){
	jQuery(el).parent().append(wpdevart_hour_line(arg, {}));
}
/*
*Calendar
*/

jQuery( document ).ready(function() {
    var $ = jQuery,
		waiting = false, /* the first day is chosen, the next click is the last day */
		selected_date = "";

	$("body").on( "click", ".wpda-booking-calendar-head .wpdevart_link", function(e){
		e.preventDefault();
		load_month(this, $(this).attr("href"));
	});
	$("body").on( "change", ".wpda-booking-calendar-head select.wpda-current-month", function(){
		load_month(this, $(this).val());
	});
	function load_month(el, link) {
		var bc_main_div = $(el).closest('.booking_calendar_container');
		if(!link) {
			return;
		}
		if($("input[name='current_date']").length){
			$("input[name='current_date']").val(link.replace("?date=",""));
		}
		$(bc_main_div).find('.wpdevart-load-overlay').show();
        $.post(wpdevart.ajaxUrl, {
            action: 'wpdevart_ajax',
            wpdevart_selected: "",
            wpdevart_selected_date: waiting ? selected_date : "",
            wpdevart_link: link,
			wpdevart_id: $(el).closest(".booking_calendar_main_container").data('id'),
            wpdevart_nonce: wpdevart.ajaxNonce
        }, function (data) {
            $(bc_main_div).find('div.booking_calendar_main').replaceWith(data);
			if(!waiting && $("#start_date").val() && $("#end_date").val()) {
				mark_days($("#start_date").val(), $("#end_date").val());
			}
        }).fail(function () {
			alert(wpdevart.send_error);
        }).always(function () {
            $(bc_main_div).find('.wpdevart-load-overlay').hide();
        });
	}
	
	/*
	*CALENDAR
	*/
	/* the dates are texts like 2026-12-31 */
	function mark_days(from, to) {
		var first = (from < to) ? from : to,
			last = (from < to) ? to : from;
		$(".wpdevart-day").each(function(){
			var day = $(this).data("date");
			$(this).toggleClass("selected", day >= first && day <= last);
		});
	}
	$("body").on("click",".wpdevart-day", function(){
		var day = $(this).data("date");
		if(!waiting) {
			selected_date = day;
			waiting = true;
			mark_days(day, day);
			hide_form();
			return;
		}
		waiting = false;
		mark_days(selected_date, day);
		load_days((selected_date < day) ? selected_date : day, (selected_date < day) ? day : selected_date);
	});

	/*
	 * The form of the chosen days. It opens with their saved values. A field that is not changed is sent as "keep":
	 * then every day keeps its own value (also when the days have different values).
	 */
	var form = $("#add_edit_form"),
		sections = form.find(".form-section"),
		names = ["days_availability", "number_availability", "price", "marked_price", "info_users", "info_admin"],
		hour_names = ["hour_price", "hours_marked_price", "hours_availability", "hours_number_availability", "hour_info"],
		week = ["_monday", "_tuesday", "_wednesday", "_thursday", "_friday", "_saturday", "_sunday"],
		chosen_week = week,
		asked = 0,
		loading = false;

	$.each([""].concat(week), function (i, end) {
		$.each(names, function (j, name) {
			$("#" + name + end).data("loaded", String($("#" + name + end).val()));
		});
	});
	function hide_form() {
		asked++;
		loading = false;
		sections.hide();
		$("#start_date,#end_date").val("");
		$("#dalete_data").hide();
	}
	function show_form(from, to) {
		$("#start_date").val(from);
		$("#end_date").val(to);
		sections.fadeIn(100);
		$("#dalete_data").show();
		/* on a phone the form is below the calendar */
		var first = sections.first();
		if (first.length && first.offset().top > $(window).scrollTop() + $(window).height() - 80) {
			$("html,body").animate({scrollTop: first.offset().top - 70}, 250);
		}
	}
	function load_days(from, to) {
		var id = parseInt(form.find("input[name=id]").val(), 10) || 0,
			number = ++asked,
			overlay = $(".admin-calendar .wpdevart-load-overlay");
		if (!id) {
			show_form(from, to);
			return;
		}
		loading = true;
		overlay.show();
		$.post(wpdevart.ajaxUrl, {
			action: "wpdevart_day_values",
			wpdevart_id: id,
			wpdevart_from: from,
			wpdevart_to: to,
			wpdevart_nonce: wpdevart.ajaxNonce
		}).done(function (answer) {
			if (number === asked && answer && answer.success) {
				fill_form(answer.data);
				show_form(from, to);
				loading = false;
			}
		}).always(function () {
			overlay.hide();
			if (number === asked && loading) {
				/* without the saved values nothing can be changed */
				hide_form();
				$(".wpdevart-day").removeClass("selected");
				alert(wpdevart.send_error);
			}
		});
	}
	function keep_box(text, checked) {
		return $("<label class='wpdevart-keep'></label>").append($("<input type='checkbox'>").prop("checked", checked), document.createTextNode(" " + text));
	}
	function fill_form(data) {
		var notes = $("<div class='wpdevart-day-notes'></div>");
		$.each(data.notes, function (i, note) {
			notes.append($("<p></p>").text(note));
		});
		sections.find(".wpdevart-day-notes").remove();
		if (data.notes.length) {
			sections.first().find(".wpdevart-item-section-cont").prepend(notes);
		}
		chosen_week = [];
		$.each(data.groups, function (end, group) {
			if (end !== "") {
				chosen_week.push(end);
			}
			$.each(group.values, function (name, value) {
				var field = $("#" + name + end),
					mixed = $.inArray(name, group.mixed) !== -1,
					box = field.closest(".wpdevart-item-elem-container");
				box.find(".wpdevart-keep").remove();
				field.removeAttr("placeholder").find("option[value='']").remove();
				if (mixed) {
					if (field.is("select")) {
						field.prepend($("<option value=''></option>").text(wpdevart.different));
					} else {
						field.attr("placeholder", wpdevart.different);
					}
					if (!field.hasClass("pro-field")) {
						box.append(keep_box(wpdevart.keep, true));
					}
				}
				field.val(value).data({loaded: value, mixed: mixed});
			});
			fill_hours(end, group);
		});
		/* the days of the week that were not chosen have nothing to set */
		$.each(week, function (i, end) {
			var day = end.substr(1);
			$.each(names.concat("day_hours"), function (j, name) {
				$("#wpdevart_wrap_" + name + end).closest(".wpdevart-item-container").toggleClass("wpdevart-not-chosen", $.inArray(end, chosen_week) === -1);
			});
			$("#wpdevart_wrap_" + day + "_info,#wpdevart_wrap_" + day + "_hour_info").closest(".wpdevart-item-container").toggleClass("wpdevart-not-chosen", $.inArray(end, chosen_week) === -1);
		});
	}
	function fill_hours(end, group) {
		var list = $("#wpdevart_wrap_day_hours" + end),
			lines = group.hours.length ? group.hours : [{}];
		list.find(".hour_element,.wpdevart-keep").remove();
		list.toggleClass("keep-hours", group.mixed_hours).data("mixed", group.mixed_hours);
		if (group.mixed_hours) {
			list.prepend(keep_box(wpdevart.keep_hours, true));
		}
		$.each(lines, function (i, line) {
			list.append(wpdevart_hour_line("day_hours" + end, line));
		});
	}
	/* "Every day keeps its own value": is switched off when something is typed */
	sections.on("input change", "input,select,textarea", function () {
		var field = $(this),
			list = field.closest(".element-radio-enable"),
			keep = field.closest(".wpdevart-item-elem-container").find(".wpdevart-keep input").first();
		if (field.closest(".wpdevart-keep").length) {
			keep = this.checked;
			if (list.length) {
				list.toggleClass("keep-hours", keep);
				return;
			}
			field = field.closest(".wpdevart-item-elem-container").find("select,textarea,input[type=text]").first();
			field.val(keep || !field.is("select") ? "" : "available").attr("placeholder", keep ? wpdevart.different : "");
			return;
		}
		if (field.data("mixed")) {
			keep.prop("checked", field.val() === "");
		}
		open_again(field);
	});
	/* more places for a day or an hour that is booked up: it is available again. The other way round it gets one place. */
	function open_again(field) {
		var id = field.attr("id") || "",
			line = field.closest(".hour_element"),
			is_hour = field.is(".hours_number_availability,.hours_availability"),
			places = is_hour ? line.find(".hours_number_availability") : $("#" + id.replace("days_availability", "number_availability")),
			status = is_hour ? line.find(".hours_availability") : $("#" + id.replace("number_availability", "days_availability"));
		if (!places.length || !status.length || (!is_hour && !/^(number|days)_availability/.test(id)) || places.data("loaded") !== "0") {
			return;
		}
		if (field.is(places) && status.val() === "booked" && parseInt(places.val(), 10) > 0) {
			status.val("available");
		} else if (field.is(status) && status.val() === "available" && places.val() === "0") {
			places.val("1");
		}
	}
	function is_changed(field) {
		var loaded = field.data("loaded");
		if (loaded === undefined) {
			return true;
		}
		if (field.data("mixed") && !field.hasClass("pro-field") && !field.closest(".wpdevart-item-elem-container").find(".wpdevart-keep input").prop("checked")) {
			return true;
		}
		return String(field.val()) !== String(loaded);
	}
	function read_group(end) {
		var group = {values: {}, keep: [], hours: [], keep_hours: false},
			list = $("#wpdevart_wrap_day_hours" + end);
		$.each(names, function (i, name) {
			var field = $("#" + name + end);
			if (!field.length) {
				return;
			}
			if (is_changed(field)) {
				group.values[name] = field.val();
			} else {
				group.keep.push(name);
			}
		});
		/* without a list the page was opened before the hours were switched on */
		group.keep_hours = !list.length || list.hasClass("keep-hours");
		if (!group.keep_hours) {
			list.find(".hour_element").each(function () {
				var row = $(this),
					line = {hour: row.find(".hour_value").val(), from: row.data("from") || "", values: {}, keep: []};
				$.each(hour_names, function (i, name) {
					var field = row.find("." + name);
					/* these hours are for days that had other hours: all of their values are needed */
					if (list.data("mixed") || is_changed(field)) {
						line.values[name] = field.val();
					} else {
						line.keep.push(name);
					}
				});
				group.hours.push(line);
			});
		}
		return group;
	}
	/* all values are sent as one text: PHP takes only 1000 fields, and the hours of a whole week have more */
	form.on("submit", function (e) {
		var type = form.find("input[name=selection_type]:checked").val() === "custom" ? "custom" : "overall",
			fields = sections.find("input,select,textarea").not("#start_date,#end_date").filter(":enabled"),
			groups = {};
		if (loading) {
			e.preventDefault();
			return;
		}
		form.find("input[name=day_form]").remove();
		if ($("#start_date").val()) {
			$.each(type === "custom" ? chosen_week : [""], function (i, end) {
				groups[end] = read_group(end);
			});
			/* only ASCII, so it does not depend on the charset of the site */
			form.append($("<input type='hidden' name='day_form'>").val(JSON.stringify({type: type, groups: groups}).replace(/[\u007f-\uffff]/g, function (letter) {
				return "\\u" + ("0000" + letter.charCodeAt(0).toString(16)).slice(-4);
			})));
		}
		fields.prop("disabled", true);
		/* the page can come back from the history of the browser */
		setTimeout(function () {
			fields.prop("disabled", false);
		}, 1500);
	});
	$("#dalete_data").on("click", function () {
		return confirm(wpdevart.confirm_days);
	});
	
	$("body").on("mouseenter",".wpdevart-day", function(){
		if(waiting) {
			mark_days(selected_date, $(this).data("date"));
		}
	});
	
	$("body").on( "click",".delete_hour_item",function(){
		$(this).parent().remove();
	});
			/*PRO*/
	$('body').on("click", ".pro-field", function(){
		wpdevart_pro_message(this);
		return false;
	});
	$('.pro-field').closest(".wp-picker-container").click(function(){
		wpdevart_pro_message(this);
		return false;
	});
});
