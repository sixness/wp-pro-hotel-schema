/* Site Info form without ACF: tabs, photos, rows. */
jQuery(function ($) {
	var $page = $('.wpphi-si').addClass('is-ready');
	var $form = $page.find('form');
	var $tabs = $form.find('.nav-tab');
	var $tab = $('<input type="hidden" name="tab" value="0">').appendTo($form);

	function show(i) {
		i = $tabs.eq(i).length ? i : 0;
		$tabs.removeClass('nav-tab-active').eq(i).addClass('nav-tab-active');
		$form.find('.wpphi-si__tab').removeClass('is-on').eq(i).addClass('is-on');
		$tab.val(i);
	}
	$tabs.on('click', function (e) {
		e.preventDefault();
		show($(this).index());
		history.replaceState(null, '', this.hash);
	});
	show(parseInt(location.hash.replace('#tab-', ''), 10) || 0);

	// A field the browser rejects may be on another tab: show it.
	$form.find('button[type=submit]').on('click', function () {
		var bad = $form.find(':invalid').not('fieldset')[0];
		if (bad) {
			show($(bad).closest('.wpphi-si__tab').index('.wpphi-si__tab'));
		}
	});

	$form.on('click', '.wpphi-pick', function () {
		var $box = $(this).closest('.wpphi-pics');
		var many = $box.data('many') === 1;
		var frame = wp.media({ title: many ? 'เพิ่มรูป' : 'เลือกรูป', library: { type: 'image' }, multiple: many ? 'add' : false });
		frame.on('select', function () {
			var $list = $box.find('.wpphi-pics__list');
			if (!many) {
				$list.empty();
			}
			frame.state().get('selection').each(function (m) {
				var a = m.toJSON();
				var src = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
				$('<span class="wpphi-pic">').append(
					$('<img alt="">').attr('src', src),
					$('<input type="hidden">').attr({ name: $box.data('name'), value: a.id }),
					$('<button type="button" class="wpphi-pic__del" aria-label="ลบรูป">').text('×')
				).appendTo($list);
			});
		});
		frame.open();
	});
	$form.on('click', '.wpphi-pic__del', function () {
		$(this).closest('.wpphi-pic').remove();
	});

	var next = 1000;
	$form.on('click', '.wpphi-rows__add', function () {
		var $box = $(this).closest('.wpphi-rows');
		$($box.children('script').html().replace(/__i__/g, next++)).appendTo($box.children('.wpphi-rows__list')).find('input:visible, select').first().trigger('focus');
	});
	$form.on('click', '.wpphi-row__del', function () {
		$(this).closest('.wpphi-row').remove();
	});
	$form.find('.wpphi-rows__list').sortable({ handle: '.wpphi-row__move', items: '> .wpphi-row' });
	$form.find('[data-many="1"] .wpphi-pics__list').sortable({ items: '> .wpphi-pic' });
});
