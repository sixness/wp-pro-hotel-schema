/* WP Pro Hotel Info — settings page */
(function ($) {
	'use strict';

	var $wrap = $('.wpphi-admin');
	if (!$wrap.length) { return; }

	// Tabs switch in place (everything is one form, so nothing typed is lost).
	$wrap.on('click', '.wpphi-tabs .nav-tab', function (e) {
		e.preventDefault();
		var tab = $(this).data('tab');
		$wrap.find('.nav-tab').removeClass('nav-tab-active');
		$(this).addClass('nav-tab-active');
		$wrap.find('.wpphi-panel').attr('hidden', true).filter('[data-panel="' + tab + '"]').removeAttr('hidden');
		$wrap.find('.wpphi-current-tab').val(tab);
		$wrap.find('.wpphi-submit').toggle(tab !== 'tools');
		if (window.history && history.replaceState) {
			var url = new URL(window.location.href);
			url.searchParams.set('tab', tab);
			url.searchParams.delete('wpphi_msg');
			history.replaceState(null, '', url.toString());
		}
	});
	$wrap.find('.wpphi-submit').toggle($wrap.find('.wpphi-current-tab').val() !== 'tools');

	// Policies: sort, add, remove, icon preview, on/off.
	var $body = $wrap.find('.wpphi-policies tbody');
	$body.sortable({ handle: '.wpphi-policy__handle', axis: 'y', placeholder: 'wpphi-sort-ph', forcePlaceholderSize: true });

	var n = 0;
	$wrap.on('click', '.wpphi-add', function () {
		var html = $('#tmpl-wpphi-policy').html().replace(/__i__/g, 'new-' + Date.now() + '-' + (n++));
		var $row = $(html);
		$body.append($row);
		$row.find('.wpphi-policy__label').trigger('focus');
	});

	$wrap.on('click', '.wpphi-del', function () {
		var $row = $(this).closest('tr');
		var label = $row.find('.wpphi-policy__label').val() || $row.find('.wpphi-policy__question').val() || 'this policy';
		if (window.confirm('Remove "' + label + '"? (Tip: switch it off instead to keep the text.)')) {
			$row.remove();
		}
	});

	var icons = window.wpphiIcons || {};
	$wrap.on('change', '.wpphi-icon-select', function () {
		var $r = $(this).closest('tr');
		var key = $(this).val();
		if (icons[key]) {
			$r.find('.wpphi-icon-preview').html(icons[key]);
		}
	});

	$wrap.on('change', '.wpphi-switch input', function () {
		$(this).closest('tr').toggleClass('is-off', !this.checked);
	});

	$wrap.on('click', '.wpphi-reset', function (e) {
		if (!window.confirm('Reset every Hotel Info setting to the defaults? Download the settings first if you may need them.')) {
			e.preventDefault();
		}
	});

	// Rooms & Offers: field choices follow the post type; "Detect fields" fills empty choices.
	var sources = window.wpphiSources || {};
	function fill($select, groups, value) {
		$select.empty().append($('<option value="">').text('—'));
		$.each(groups || {}, function (label, opts) {
			var $g = $('<optgroup>').attr('label', label);
			$.each(opts, function (v, l) { $g.append($('<option>').val(v).text(l)); });
			$select.append($g);
		});
		$select.val(value && $select.find('option[value="' + value + '"]').length ? value : '');
	}
	$wrap.on('change', '.wpphi-pt', function () {
		var $box = $(this).closest('.wpphi-box');
		var data = sources[$(this).val()] || {};
		$box.find('.wpphi-src').each(function () { fill($(this), data.sources, $(this).val()); });
		$box.find('.wpphi-prev').hide();
	});
	$wrap.on('click', '.wpphi-detect', function () {
		var $box = $(this).closest('.wpphi-box');
		var kind = $box.data('kind');
		var data = sources[$box.find('.wpphi-pt').val()];
		if (!data) { window.alert('Choose the post type first.'); return; }
		var n = 0;
		$box.find('.wpphi-src').each(function () {
			var guess = (data[kind] || {})[$(this).data('field')];
			if (!$(this).val() && guess && $(this).find('option[value="' + guess + '"]').length) {
				$(this).val(guess).addClass('wpphi-guessed');
				n++;
			}
		});
		$(this).after($('<span class="wpphi-detected">').text(' ' + n + ' filled — check, then save.'));
		setTimeout(function () { $box.find('.wpphi-detected').fadeOut(400, function () { $(this).remove(); }); }, 4000);
	});

	// Media picker for image URLs.
	$wrap.on('click', '.wpphi-media', function (e) {
		e.preventDefault();
		var $input = $('#' + $(this).data('target'));
		var frame = wp.media({ title: 'Choose image', button: { text: 'Use this image' }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			$input.val(a.url).trigger('change');
		});
		frame.open();
	});
})(jQuery);
