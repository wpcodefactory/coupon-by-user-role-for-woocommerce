/* Coupon by User Role admin: confirm steps and the Test screen. Everything works without it too. */
(function ($) {
	'use strict';

	// Confirm before deleting.
	$(document).on('click', '[data-confirm]', function (ev) {
		if (!window.confirm($(this).data('confirm'))) { ev.preventDefault(); }
	});

	// Test screen: the customer field only counts for "One customer".
	$(document).on('change', '#cbur-visitor', function () {
		$('.wpf-cbur-one-customer').prop('hidden', this.value !== 'user');
	});
	$(function () { $('#cbur-visitor').trigger('change'); });

	// On a phone the tabs are one line to swipe: show the open one.
	$(function () {
		var tabs = document.querySelector('.wpf-cbur-header__tabs'), on = tabs && tabs.querySelector('.current');
		if (on) { tabs.scrollLeft += on.getBoundingClientRect().left - tabs.getBoundingClientRect().left - 20; }
	});
})(jQuery);
