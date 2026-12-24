/* WP Pro Hotel Schema — settings page */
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
		if (!window.confirm('Reset every Hotel Schema setting to the defaults? Download the settings first if you may need them.')) {
			e.preventDefault();
		}
	});

	// Rooms & Offers: field choices follow the post type; "Detect fields" fills empty choices.
	var sources = window.wpphiSources || {};
	function fill($select, groups, value) {
		$select.empty().append($('<option value="">').text('—'));
		if ($select.data('find')) {
			$select.append($('<optgroup label="Page text">').append($('<option value="find">').text('Find in the page text')));
		}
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
		columns($box, false);
	});

	// Columns of a repeater (treatments, packages): follow the chosen repeater.
	function columns($box, guess) {
		var rows = ((sources[$box.find('.wpphi-pt').val()] || {}).rows || {})[$box.find('.wpphi-src[data-field="items"]').val()] || { cols: [], guess: {} };
		$box.find('.wpphi-col').each(function () {
			var $s = $(this);
			var old = $s.val();
			$s.empty().append($('<option value="">').text('—'));
			$.each(rows.cols, function (i, c) { $s.append($('<option>').val(c).text(c)); });
			$s.val(rows.cols.indexOf(old) > -1 ? old : (guess ? (rows.guess[$s.data('col')] || '') : ''));
		});
	}
	$wrap.on('change', '.wpphi-src[data-field="items"]', function () { columns($(this).closest('.wpphi-box'), true); });

	// Facts of the spa: typed, or from a field of an options page or post.
	function factRow($sel) { $sel.siblings('.wpphi-ftext').prop('hidden', !!$sel.val()); }
	$wrap.on('change', '.wpphi-fmap', function () { factRow($(this)); });
	$wrap.on('change', '.wpphi-fsource', function () {
		var src = (window.wpphiHotelSources || {})[$(this).val()];
		$(this).closest('.wpphi-facts').find('.wpphi-fmap').each(function () {
			var $s = $(this);
			$s.prop('hidden', !src).empty().append($('<option value="">').text('— Type it here —'));
			$.each((src || {}).fields || {}, function (k, l) { $s.append($('<option>').val(k).text(l)); });
			$s.val(((src || {}).spa || {})[$s.data('field')] || '');
			factRow($s);
		});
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
		columns($box, true);
		$(this).after($('<span class="wpphi-detected">').text(' ' + n + ' filled — check, then save.'));
		setTimeout(function () { $box.find('.wpphi-detected').fadeOut(400, function () { $(this).remove(); }); }, 4000);
	});

	// Venues: add, remove, reorder.
	var $venues = $wrap.find('.wpphi-venues');
	if ($venues.length && $.fn.sortable) {
		$venues.sortable({ handle: '.wpphi-venue__handle', axis: 'y', placeholder: 'wpphi-sort-ph', forcePlaceholderSize: true });
	}
	var vn = 0;
	$wrap.on('click', '.wpphi-vadd', function () {
		var html = $('#tmpl-wpphi-venue').html().replace(/__v__/g, 'new-' + Date.now() + '-' + (vn++));
		var $row = $(html);
		$venues.append($row);
		$row.find('.wpphi-venue__name').trigger('focus');
	});
	$wrap.on('click', '.wpphi-vdel', function () {
		var $row = $(this).closest('.wpphi-venue');
		var label = $row.find('.wpphi-venue__name').val() || 'this venue';
		if (window.confirm('Remove "' + label + '"?')) {
			$row.remove();
		}
	});

	// Hotel facts from a site-info source (ACF options page or post).
	var hsrc = window.wpphiHotelSources || {};
	function fromText(src, key, $sel) {
		var vals = (hsrc[src] || {}).values || {};
		var keys = [].concat($sel.val() || []);
		var out = keys.map(function (k) { return vals[k] || ''; }).filter(Boolean).join(' · ');
		return out;
	}
	function refreshRow($row) {
		var $sel = $row.find('.wpphi-map');
		var src = $wrap.find('.wpphi-hsource').val();
		var v = [].concat($sel.val() || []).filter(Boolean);
		var on = !!src && v.length > 0;
		$row.toggleClass('is-mapped', on);
		if (on) {
			var t = fromText(src, $row.data('key'), $sel);
			$row.find('.wpphi-from').html(t ? '<span class="dashicons dashicons-admin-links"></span> ' : '<em>Empty in the source</em>')
				.append(document.createTextNode(t));
		}
	}
	$wrap.on('change', '.wpphi-map', function () { refreshRow($(this).closest('.wpphi-hrow')); });
	$wrap.on('change', '.wpphi-hsource', function () {
		var src = $(this).val();
		var fields = (hsrc[src] || {}).fields || {};
		$wrap.find('.wpphi-from-wrap').attr('hidden', !src);
		$wrap.find('.wpphi-hdetect').attr('hidden', !src);
		$wrap.find('.wpphi-map').each(function () {
			var $s = $(this);
			var multi = $s.prop('multiple');
			$s.empty();
			if (!multi) { $s.append($('<option value="">').text('— Type it here —')); }
			$.each(fields, function (k, l) { $s.append($('<option>').val(k).text(l)); });
			refreshRow($s.closest('.wpphi-hrow'));
		});
	});
	$wrap.on('click', '.wpphi-hdetect', function () {
		var src = $wrap.find('.wpphi-hsource').val();
		var g = (hsrc[src] || {}).guess || {};
		var n = 0;
		$wrap.find('.wpphi-map').each(function () {
			var $s = $(this);
			var guess = g[$s.data('key')];
			var cur = [].concat($s.val() || []).filter(Boolean);
			if (!cur.length && guess && (guess.length || guess === 0)) {
				$s.val(guess).addClass('wpphi-guessed');
				refreshRow($s.closest('.wpphi-hrow'));
				n++;
			}
		});
		$(this).after($('<span class="wpphi-detected">').text(' ' + n + ' linked — check, then save.'));
		var $b = $(this);
		setTimeout(function () { $b.siblings('.wpphi-detected').fadeOut(400, function () { $(this).remove(); }); }, 4000);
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
