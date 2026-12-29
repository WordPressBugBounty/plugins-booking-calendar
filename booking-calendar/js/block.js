/* The block "Booking Calendar": choose a calendar and see it in the editor. The page shows the same as the shortcode. */
(function (blocks, element, components, blockEditor, ServerSideRender) {
	var el = element.createElement,
		info = window.wpdevart_block || {calendars: [], texts: {}, url: ""},
		texts = info.texts,
		shortcode = /^\s*\[wpdevart_booking_calendar\s+id\s*=\s*["']?(\d+)["']?\s*\/?\]\s*$/;

	function calendars_list(id, on_change, label) {
		var options = [{value: "0", label: texts.choose}].concat(info.calendars.map(function (calendar) {
			return {value: String(calendar.id), label: calendar.title};
		}));
		/* a calendar of another user, or a deleted one */
		if(id && !info.calendars.some(function (calendar) { return calendar.id === id; })) {
			options.push({value: String(id), label: "ID " + id});
		}
		return el(components.SelectControl, {
			label: label,
			value: String(id || 0),
			options: options,
			onChange: function (value) {
				on_change(parseInt(value, 10) || 0);
			},
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true
		});
	}
	function link(url, text) {
		return el(components.Button, {href: url, target: "_blank", rel: "noopener", variant: "link", isLink: true}, text);
	}

	function edit(props) {
		var id = props.attributes.id || 0,
			block_props = blockEditor.useBlockProps ? blockEditor.useBlockProps() : {};
		function choose(value) {
			props.setAttributes({id: value});
		}
		/* a site with one calendar: nothing to choose */
		element.useEffect(function () {
			if(!id && info.calendars.length === 1) {
				choose(info.calendars[0].id);
			}
		}, []);

		if(!id) {
			return el("div", block_props, el(components.Placeholder, {
				icon: "calendar-alt",
				label: texts.title,
				instructions: info.calendars.length ? texts.choose_help : texts.none
			}, info.calendars.length ? el("div", {className: "wpdevart-block-choose"}, calendars_list(id, choose, texts.calendar))
				: (info.url ? link(info.url + "&task=add", texts.add) : null)));
		}
		return el("div", block_props,
			el(blockEditor.InspectorControls, null,
				el(components.PanelBody, {title: texts.calendar},
					calendars_list(id, choose, texts.calendar),
					info.url ? el("p", null, link(info.url + "&task=edit&id=" + id, texts.edit)) : null
				)
			),
			/* only a picture of the calendar: days are chosen on the page, not in the editor */
			el("div", {className: "wpdevart-block-preview", inert: "true"},
				el(ServerSideRender, {
					key: id,
					block: "wpdevart/booking-calendar",
					attributes: {id: id},
					EmptyResponsePlaceholder: function () {
						return el(components.Placeholder, {icon: "calendar-alt", label: texts.title, instructions: texts.missing});
					}
				})
			)
		);
	}

	blocks.registerBlockType("wpdevart/booking-calendar", {
		edit: edit,
		save: function () {
			return null;
		},
		transforms: {
			from: [
				{
					type: "shortcode",
					tag: "wpdevart_booking_calendar",
					attributes: {
						id: {
							type: "integer",
							shortcode: function (attributes) {
								return parseInt(attributes.named.id, 10) || 0;
							}
						}
					}
				},
				{
					type: "block",
					blocks: ["core/shortcode"],
					isMatch: function (attributes) {
						return shortcode.test(attributes.text || "");
					},
					transform: function (attributes) {
						return blocks.createBlock("wpdevart/booking-calendar", {id: parseInt(attributes.text.match(shortcode)[1], 10)});
					}
				}
			],
			to: [
				{
					type: "block",
					blocks: ["core/shortcode"],
					isMatch: function (attributes) {
						return attributes.id > 0;
					},
					transform: function (attributes) {
						return blocks.createBlock("core/shortcode", {text: '[wpdevart_booking_calendar id="' + attributes.id + '"]'});
					}
				}
			]
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.serverSideRender);
