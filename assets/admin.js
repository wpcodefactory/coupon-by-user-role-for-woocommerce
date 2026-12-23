/* Coupon by User Role admin: switch text and confirm steps. Everything works without it too. */
(function ($) {
	'use strict';

	// Switch state text follows the checkbox.
	$(document).on('change', '.wpf-cbur-switch input', function () {
		var $s = $(this).closest('.wpf-cbur-switch').find('.state');
		$s.text(this.checked ? ($s.data('on') || 'On') : ($s.data('off') || 'Off'));
	});

	// Confirm before deleting.
	$(document).on('click', '[data-confirm]', function (ev) {
		if (!window.confirm($(this).data('confirm'))) { ev.preventDefault(); }
	});

	// Test screen: the customer field only counts for "One customer".
	$(document).on('change', '#cbur-visitor', function () {
		$('.wpf-cbur-one-customer').prop('hidden', this.value !== 'user');
	});
	$(function () { $('#cbur-visitor').trigger('change'); });
})(jQuery);
