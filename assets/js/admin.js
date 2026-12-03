(function () {
	'use strict';

	var form = document.querySelector('.thunay-audit-trail-monitor__filters');

	if (!form) {
		return;
	}

	Array.prototype.forEach.call(form.querySelectorAll('select'), function (select) {
		select.addEventListener('change', function () {
			form.submit();
		});
	});
})();
