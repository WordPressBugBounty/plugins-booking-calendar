/*
*ADMIN SCRIPT 
*/

var wpdevart_elements = {
    checkbox_enable : function(element){
		if (element.disable === "1") {
			if (jQuery('#' + element.id).prop('checked')) {
			  if (!jQuery('#' + element.id).closest('.wpdevart-item-container').next().next().hasClass("items_open")) {	
				  for (i = 0; i < element.enable.length; i++) { 
					 jQuery('#wpdevart_wrap_'+element.enable[i]).parent().parent().slideUp();
				  }
			  } else  {
					 jQuery('#' + element.id).closest('.wpdevart-item-container').next().next().slideUp();
			  }
			}
			else{
				if (!jQuery('#' + element.id).closest('.wpdevart-item-container').next().next().hasClass("items_open")) {
				  for (i = 0; i < element.enable.length; i++) {
					 jQuery('#wpdevart_wrap_'+element.enable[i]).parent().parent().slideDown();
				  }
				} else  {
					 jQuery('#' + element.id).closest('.wpdevart-item-container').next().next().slideDown();
				}
			}
		} else {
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

/* payment status of a reservation: a select instead of the text */
function quick_edit(el,id) {
	var all_options = {
		pay_in_cash: ["pending","completed","partially","canceled","refunded"],
		bank_transfer: ["pending","completed","partially","canceled","refunded"],
		paypal: ["pending","completed","partially","canceled","failed","refunded","fraud"],
		stripe: ["pending","completed","partially","canceled","failed","refunded"]
	};
	jQuery.each(all_options, function(type, options){
		var cell = jQuery("#id_"+id+" .payment_status."+type),
			value = cell.text().trim();
		if(!cell.length || value == "" || cell.find("select").length) {
			return;
		}
		var select = jQuery("<select>").attr({name: "payment_status_"+id, id: "payment_status_"+id});
		if(jQuery.inArray(value, options) === -1) {
			options.unshift(value);
		}
		jQuery.each(options, function(i, option){
			select.append(jQuery("<option>").val(option).text(wpdevart_titleCase(option)).prop("selected", option == value));
		});
		cell.data("status", value).empty().append(select);
		jQuery(el).css("display","none");
		jQuery(el).next().css("display","inline-block");
		jQuery(el).next().next().css("display","inline-block");
	});
	return false;
}
function cancel_edit(el,id) {
	var select = jQuery("#payment_status_"+id);
	if(select.length){
		var cell = select.closest(".payment_status");
		cell.text(cell.data("status"));
		jQuery(el).css("display","none");
		jQuery(el).next().css("display","none");
		jQuery(el).prev().css("display","inline-block");
	}
	return false;
}

function quick_update(el,id) {
	var select = jQuery("#payment_status_"+id);
	if(select.length){
		var status = select.val();
		jQuery(el).next().addClass("is-active");
		jQuery.post(wpdevart_admin.ajaxUrl, {
				action: 'wpdevart_quick_update',
				wpdevart_data: status,
				wpdevart_id: id,
				wpdevart_nonce: wpdevart_admin.ajaxNonce
			}, function () {
				select.closest(".payment_status").data("status", status);
				cancel_edit(jQuery(".cancel_" + id)[0],id);
			}).fail(function () {
				alert(wpdevart_admin.send_error);
			}).always(function () {
				jQuery(el).next().removeClass("is-active");
			});
	}
	return false;
}

function wpdevart_titleCase(string) { 
	return string.charAt(0).toUpperCase() + string.slice(1); 
}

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
    alert(wpdevart_admin.select_items);
    form.find("#task").val("");
    return;
  }
  if (/^delete/.test(task) && !confirm(wpdevart_admin.confirm_delete)) {
    form.find("#task,#cur_id").val("");
    return;
  }
  form.submit();
}
/* A setting of another edition was clicked: the message names the edition. */
function wpdevart_pro_message(el) {
	var label = jQuery(el).hasClass("pro_feature") ? jQuery(el) : jQuery(el).find(".pro_feature").first();
	if(!label.length) {
		label = jQuery(el).closest(".wpdevart-fild-item-container,.wpdevart-design-card").find(".pro_feature").first();
	}
	alert(wpdevart_admin.upgrade.replace("%s", /extended/i.test(label.text()) ? "Extended" : "Pro"));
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

/*For month view*/
function for_month_view(){
	var res_id = new Array();
	var id = 0;
	jQuery(".wpdevart-calendar-container .reservation-month").each(function(i,el){
		id = parseInt(jQuery(el).attr("class").replace("reservation-month reservation-month-", ""));
		if(jQuery.inArray(id, res_id) === -1)
			res_id.push(id);
	});
	jQuery.each(res_id, function( index, value ) {
	    jQuery(".reservation-month-" + value).css("top",((index*19) + 19) + "px");
	});
	var height = 19*res_id.length + 19;
	//jQuery(".wpdevart-calendar-container td").css("height",19*res_id.length + 19);

	jQuery(".wpdevart-calendar-container tr").each(function(i,el){
		var res_top = new Array();
		jQuery(this).find(".reservation-month").each(function(){
			res_top.push(jQuery(this).position().top);
		});
		var min = 0;
		var max = 0;
		if(res_top.length){
			var min = Math.min.apply(Math,res_top);
			var max = Math.max.apply(Math,res_top);
		}
		var event_height = height-(height-(max - min)) + 40; 
		var st_top = height - (height - min + 20);
	    jQuery(this).find("td").css("height",event_height);
		if(min > 20){
			jQuery(this).find(".reservation-month").each(function(i,el){
				var thistop = jQuery(this).position().top;
				jQuery(this).css("top",(thistop-st_top) + "px");
			});
		}
	});

	jQuery(".wpdevart-calendar-container tr").each(function( index, element ) {
	    if(jQuery(element).find(".reservation-month").length == 0) {
			jQuery(element).find("td").css("height","70px");
		}
	});
}

function add_default(el,arg){
	var hours_default = ["00:00-01:00","01:00-02:00","02:00-03:00","03:00-04:00","04:00-05:00","05:00-06:00","06:00-07:00","07:00-08:00","08:00-09:00","09:00-10:00","10:00-11:00","11:00-12:00","12:00-13:00","13:00-14:00","14:00-15:00","15:00-16:00","16:00-17:00","17:00-18:00","18:00-19:00","19:00-20:00","20:00-21:00","21:00-22:00","22:00-23:00","23:00-24:00"];
	var hour_items = "";
	if(!jQuery(el).parent().find(".hours_default").length) {
		for(var i = 0; i < hours_default.length; i++) {
			hour_items += "<div class='hours_default hour_element div-for-clear'> <input type='text' class='hour_value short_input' value='" +hours_default[i] + "' name='"+arg+"[hour_value][]' placeholder='"+wpdevart_admin.hour+"'> <input type='text' class='hour_price short_input' value='' name='"+arg+"[hour_price][]' placeholder='"+wpdevart_admin.price+"'><input type='text' class='hours_marked_price short_input' value='' name='"+arg+"[hours_marked_price][]' placeholder='"+wpdevart_admin.marked_price+"'><select name='"+arg+"[hours_availability][]' class='half_input'><option value='available'>"+wpdevart_admin.available+"</option><option value='booked'>"+wpdevart_admin.booked+"</option><option value='unavailable'>"+wpdevart_admin.unavailable+"</option></select><input type='text' class='hours_number_availability half_input' value='' name='"+arg+"[hours_number_availability][]' placeholder='"+wpdevart_admin.number_availability+"'><input type='text' class='hour_info full_input' value='' name='"+arg+"[hour_info][]' placeholder='"+wpdevart_admin.h_info+"'> <span class='delete_hour_item'><i class='fa fa-close'></i></span> </div>";
		}
	}
	
	jQuery(el).parent().append(hour_items);
}
function add_hour(el,arg){
	var hour_item = "<div class='hour_element div-for-clear'> <input type='text' class='hour_value short_input' value='' name='"+arg+"[hour_value][]' placeholder='"+wpdevart_admin.hour+"'> <input type='text' class='hour_price short_input' value='' name='"+arg+"[hour_price][]' placeholder='"+wpdevart_admin.price+"'><input type='text' class='hours_marked_price short_input' value='' name='"+arg+"[hours_marked_price][]' placeholder='"+wpdevart_admin.marked_price+"'><select name='"+arg+"[hours_availability][]' class='half_input'><option value='available'>"+wpdevart_admin.available+"</option><option value='booked'>"+wpdevart_admin.booked+"</option><option value='unavailable'>"+wpdevart_admin.unavailable+"</option></select><input type='text' class='hours_number_availability half_input' value='' name='"+arg+"[hours_number_availability][]' placeholder='"+wpdevart_admin.number_availability+"'><input type='text' class='hour_info full_input' value='' name='"+arg+"[hour_info][]' placeholder='"+wpdevart_admin.h_info+"'> <span class='delete_hour_item'><i class='fa fa-close'></i></span> </div>";
	
	jQuery(el).parent().append(hour_item);
}

function add_conditions(el,arg,placeholder,placeholder_value){
	if(!jQuery(el).hasClass("pro-field")){
		var conditions = "<div class='conditions_element div-for-clear'> <input type='text' class='short_input' value='' name='"+arg+"[count][]' placeholder='"+placeholder+"'> <select name='"+arg+"[type][]'>"+
		"<option value='percent' selected='selected'>"+wpdevart_admin.percent+"</option><option value='price'>"+wpdevart_admin.price+"</option></select><input type='text' class='short_input' value='' name='"+arg+"[percent][]' placeholder='"+(placeholder_value || wpdevart_admin.percent)+"'><span class='delete_hour_item'><i class='fa fa-close'></i></span> </div>";
		
		jQuery(el).parent().append(conditions);
	}
}

	/*mail content required*/
function content_required(button_action,el){	
    var required = true;
	jQuery("#notify_admin_on_book, #notify_admin_on_approved, #notify_user_on_book, #notify_user_on_approved, #notify_user_canceled,#notify_user_deleted").each(function(){
		if(jQuery(this).is(":checked")){
			var textarea_id = jQuery(this).closest(".wpdevart-item-container").next().next().find("textarea").attr("id");
			if(!textarea_id) {
				return;
			}
			/* the visual editor can be turned off in the user profile */
			if(typeof tinymce != "undefined" && tinymce.get( textarea_id)!=null)
				tinymce.get( textarea_id).save();				
			if(String(jQuery('#'+textarea_id).val()).trim() == "")  {
				required = false;
				alert(wpdevart_admin.content_required);
				return false;
			}
		}
	});
	if(required === true){
		jQuery("#button_action").val(button_action);
		jQuery(el).closest("form").submit();
	}
}



jQuery( document ).ready(function() {
    var $ = jQuery;
	$("body").on( "click", ".reserv-info-open-title", function(){
		$(this).closest(".reserv-info").next().slideToggle();
		$(this).find(".reserv-info-open").toggleClass("active");
		if($(this).find(".reserv-info-open i").hasClass("fa-chevron-up"))
			$(this).find(".reserv-info-open i").attr("class","fa fa-chevron-down");
	    else
			$(this).find(".reserv-info-open i").attr("class","fa fa-chevron-up");
	});
			
	$("body").on('mouseover', '.reservation-month', function (e) {
		if($(this).offset().top < 350){
			$(this).find('.month-view-content').css({"bottom":"auto","top":"20px"});
		} else {
			$(this).find('.month-view-content').css({"bottom":"20px"});
		}
	});	
	
	/*
	*EXTRA
	*/
	function request_failed() {
		alert(wpdevart_admin.send_error);
	}
	var extra_count = 0;
	$("body").on( "click", "#add_extra_field", function(e){
		e.preventDefault();
		$(this).addClass("is-busy");
        $.post(wpdevart_admin.ajaxUrl, {
            action: 'wpdevart_add_extra_field',
            wpdevart_extra_field_max: $(this).data('max'),
            wpdevart_extra_field_count: extra_count,
            wpdevart_form_nonce: wpdevart_admin.ajaxNonce
        }, function (data) {
            $('#new_extra_fields').append(data);
        }).fail(request_failed).always(function () {
			$('#add_extra_field').removeClass("is-busy");
        });
		e.stopPropagation();
		extra_count += 1;
	});
	
	/*Export*/
	$("body").on( "click", "#wpdevart_export", function(e){	
	    var dataFilters = [];
        $('input[name="reserv_status[]"]:checked').each(function(i){
		  dataFilters[i] = $(this).val();
        });
		var all_pages = jQuery('input[name="all_pages"]:checked').length ? 1 : 0;
		dataFilters = JSON.stringify(dataFilters);
		window.location = wpdevart_admin.ajaxUrl + "?action=wpdevart_export&wpdevart_nonce=" + wpdevart_admin.ajaxNonce + "&calendar_id=" + jQuery('input[name="calendar_id"]').val() + "&wpdevart_page=" + jQuery('input[name="wpdevart_page"]').val() + "&reserv_period_start=" + encodeURIComponent(jQuery('input[name="reserv_period_start"]').val() || "") + "&reserv_period_end=" + encodeURIComponent(jQuery('input[name="reserv_period_end"]').val() || "") + "&wpdevart_serch=" + encodeURIComponent(jQuery('input[name="wpdevart_serch"]').val() || "") + "&all_pages=" + all_pages + "&reserv_status=" + encodeURIComponent(dataFilters);
		
		return false;
	});
	
	/*
	*Extra field items
	*/
	var extra_field_count = 0;
	$("body").on( "click",".add_extra_field_item", function(e){
		e.preventDefault();
		$(this).addClass("wait");
		var this_add = $(this);
		var field_item = $(this).parent().next().find(".wpdevart-extra-item-container");
        $.post(wpdevart_admin.ajaxUrl, {
            action: 'wpdevart_add_extra_field_item',
            wpdevart_extra_field_item_max: $(this).data('max'),
            wpdevart_extra_field_item_count: extra_field_count,
            wpdevart_extra_field: $(this).data('field'),
            wpdevart_form_nonce: wpdevart_admin.ajaxNonce
        }, function (data) {
            field_item.append(data);
        }).fail(request_failed).always(function () {
			this_add.removeClass("wait");
        });
		e.stopPropagation();
		extra_field_count += 1;
	});
	$("body").on( "click", ".delete-extra-fild", function(){
		$(this).closest(".wpdevart-extra-item").remove();
	});
		
	/*
	*FORM
	*/
	var count = 0;
	$("body").on( "click", "#form_field_type span", function(e){
		e.preventDefault();		
		if(!$(this).hasClass("pro-field")){
			$(this).parent().prev().addClass("is-busy");
			$.post(wpdevart_admin.ajaxUrl, {
				action: 'wpdevart_add_field',
				wpdevart_field_count: count,
				wpdevart_field_type: $(this).attr('id'),
				wpdevart_field_max: $(this).parent().data('max'),
				wpdevart_form_nonce: wpdevart_admin.ajaxNonce
			}, function (data) {
				$('#new_fieds').append(data);
			}).fail(request_failed).always(function () {
				$('#add_field').removeClass("is-busy");
			});
			e.stopPropagation();
			$(this).parent().slideUp();
			count += 1;
		}
	});
	
	$("body").on( "click", "#wpdevart_forms .wpdevart-item-parent-container .wpdevart-fild-item-container,#wpdevart_extras .wpdevart-item-parent-container .wpdevart-fild-item-container", function(){
		$(this).closest(".wpdevart-item-container").find(".form-fild-options").slideToggle();
		$(this).find(".open-form-fild-options").toggleClass("active");
	});
	
	$("body").on( "click","#add_field", function(){
		$("#form_field_type").slideToggle();
	});

	$("body").on( "click",".delete-form-fild",function(){
		$(this).closest(".wpdevart-item-container").remove();
	});
	$("body").on( "click",".delete_hour_item", function(){
		$(this).parent().remove();
	});
	
	/* lists of two numbers: price by number of people, cancellation rules */
	$("body").on( "click",".wpdevart-pair-delete:not(.pro-field)", function(){
		var line = $(this).closest(".wpdevart-pair-line");
		/* the last line is only emptied, so there is always a line to copy */
		if(line.siblings(".wpdevart-pair-line").length) {
			line.remove();
		} else {
			line.find("input").val("");
		}
		$("#people_price").trigger("change");
	});
	$("body").on( "click",".wpdevart-pair-add:not(.pro-field)", function(){
		var line = $(this).prevAll(".wpdevart-pair-line").first().clone();
		line.find("input").val("");
		$(this).before(line);
		line.find("input").first().trigger("focus");
	});
	$("body").on( "keydown",".wpdevart-pair-delete,.wpdevart-pair-add", function(e){
		if(e.key === "Enter" || e.key === " ") {
			e.preventDefault();
			$(this).trigger("click");
		}
	});
	/* settings that are only used when a select is not "off" */
	$.each({
		people_price: ["people_price_for", "people_prices"],
		deposit: ["deposit_value", "deposit_full", "balance_days", "balance_subject", "balance_text"]
	}, function(id, settings){
		$("#" + id).on("change", function(){
			var used = $(this).val() !== "off";
			$.each(settings, function(i, setting){
				$("#wpdevart_wrap_" + setting).closest(".wpdevart-item-container").toggle(used);
			});
		}).trigger("change");
	});
	
	$("body").on( "keyup",".form_label",function(){
		jQuery(this).closest(".wpdevart-item-parent-container").find(".section-title-txt").text(jQuery(this).val());
	});
	$("body").on( "change",".form_req",function(el){
		if(jQuery(this).is(":checked")){
			jQuery(this).closest(".wpdevart-item-parent-container").find(".wpdevart-required").html('*');
		}
		else {
			jQuery(this).closest(".wpdevart-item-parent-container").find(".wpdevart-required").html('');
		}
	});
	
	/*
	*Reservations
	*/
	/* opens the tab that was open last time, if it still exists */
	function open_last_tab(container, key) {
		var tab = "";
		try {
			tab = localStorage.getItem(key);
		} catch(error) {}
		if(!tab || !$(container).find("[id='" + tab + "']").length || !$(container).find("[id='" + tab + "_container']").length) {
			return;
		}
		$(container + " .wpdevart_tab").removeClass("show");
		$(container + " .wpdevart_container").removeClass("show").hide();
		$(container).find("[id='" + tab + "']").addClass("show");
		$(container).find("[id='" + tab + "_container']").show();
	}
	function remember_tab(key, tab) {
		try {
			localStorage.setItem(key, tab);
		} catch(error) {}
	}
	/*form tab*/
	open_last_tab("#resrv_action_filters", "currentTab");
	$("#resrv_action_filters .wpdevart_tab").click(function(){
		remember_tab("currentTab", $(this).attr("id"));
		$("#resrv_action_filters .wpdevart_tab").removeClass("show");
		$("#resrv_action_filters .wpdevart_container").removeClass("show").hide();
		$("#resrv_action_filters #" + $(this).attr("id") + "_container").show();
		$(this).addClass("show");
	});
	/* Themes > Design: the settings that belong to a design */
	function show_design_settings() {
		var design = $("#wpdevart_themes input[name='design']:checked").val() || "",
			css = $("#custom_css_enabled").prop("checked") && String($("#custom_css").val() || "").trim() != "";
		$("#wpdevart_themes .wpdevart-with-design").toggle(design != "");
		$("#wpdevart_themes .wpdevart-with-css").toggle(design != "" && css);
		$("#wpdevart_themes .wpdevart-design-card").each(function(){
			$(this).toggleClass("selected", $(this).find("input").prop("checked"));
		});
	}
	$("#wpdevart_themes").on("change input", "input[name='design'],#custom_css_enabled,#custom_css", show_design_settings);
	show_design_settings();
	/*Theme tab*/
	open_last_tab("#wpdevart_themes", "currentThemeTab");
	$("#wpdevart_themes .wpdevart_tab").click(function(){
		remember_tab("currentThemeTab", $(this).attr("id"));
		$("#wpdevart_themes .wpdevart_tab").removeClass("show");
		$("#wpdevart_themes .wpdevart_container").removeClass("show").hide();
		$("#wpdevart_themes #" + $(this).attr("id") + "_container").show();
		$(this).addClass("show");
	});
	
	$(".check_for_action").click(function(){
	  if (jQuery(this).is(":checked")) {
		jQuery(this).parent().parent().addClass("checked");  
		jQuery(this).parent().parent().next().addClass("checked");  
	  }
	  else {
		jQuery(this).parent().parent().removeClass("checked");  
		jQuery(this).parent().parent().next().removeClass("checked");  
	  }
	});
	
	$("#show_all_details").click(function(){
	  if (jQuery(this).hasClass("show")) { 
		jQuery(".wpdevart-reservations-table").removeClass("show");  
		jQuery(this).removeClass("show");
		jQuery(this).text(wpdevart_admin.show_details);
	  }
	  else {
		jQuery(".wpdevart-reservations-table").addClass("show");  
		jQuery(this).addClass("show");
		jQuery(this).text(wpdevart_admin.hide_details);
	  }
	});

	$(function() {
		$( ".admin_datepicker" ).datepicker({
		  dateFormat: "yy-mm-dd"
		});
	});
		/*PRO*/
	$('body').on("click", ".pro-field", function(e){
		wpdevart_pro_message(this);
		e.preventDefault();
		e.stopPropagation();
		return false;
	});
	$('body').on("click", ".pro-field .wp-picker-container", function(e){
		wpdevart_pro_message(this);
		e.preventDefault();
		e.stopPropagation();
		return false;
	});
	$('.pro-field').closest(".wp-picker-container").click(function(){
		wpdevart_pro_message(this);
		return false;
	});
	
	/*Multi languages*/
	$('#multi_lng_button').on("click", function(){
		$('#multi_lng_popup').show();
	});
	$('#multi_lng_popup,#multi_lng_popup .fa-close').on("click", function(){
		$('#multi_lng_popup').hide();
	});
	$('#multi_lng_popup_container').on("click", function(e){
		e.stopPropagation();
	});
	$('#wpdevart_lang').on("change", function(){
		$('#lang_prefix').html($(this).find("option:selected").attr("lang"));
	});
	for_month_view();
	
	$( "#wpdevart_forms .wpdevart-item-section-cont,#wpdevart_extras .wpdevart-item-section-cont, ul.wpdevart-extra-item-container" ).sortable({
      placeholder: "ui-state-highlight"
    });
});
jQuery( document ).ajaxComplete(function( event, xhr, settings ) {
  for_month_view();
});

