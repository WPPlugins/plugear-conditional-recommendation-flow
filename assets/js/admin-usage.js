(function () {
	'use strict';

	function init() {
		const container = document.querySelector('.mqs-usage-container');
		if (!container) {
			return;
		}
		const url = container.getAttribute('data-rest-url');
		if (!url) {
			return;
		}

		const nonce = (window.plgMqsAdmin && window.plgMqsAdmin.restNonce) || '';
		const errorMessage = (window.plgMqsAdmin && window.plgMqsAdmin.i18n && window.plgMqsAdmin.i18n.usageLoadFailed)
			|| 'Failed to load.';
		const showError = function () {
			const p = document.createElement('p');
			p.className = 'mqs-usage-error';
			p.textContent = errorMessage;
			container.innerHTML = '';
			container.appendChild(p);
		};

		fetch(url, {
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': nonce,
				'Accept': 'application/json'
			}
		})
			.then(function (response) {
				if (!response.ok) {
					throw new Error('HTTP ' + response.status);
				}
				return response.json();
			})
			.then(function (data) {
				if (data && typeof data.html === 'string') {
					container.innerHTML = data.html;
				} else {
					showError();
				}
			})
			.catch(showError);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
