/* Refresh the native classic checkout quote when the customer edits their postcode. */
(function ($) {
	'use strict';

	const review = document.getElementById('ttos-delivery-review');
	const form = review?.closest('form.checkout');
	if (!form) return;

	const message = review.querySelector('[role="status"]');
	const retry = review.querySelector('button');
	const methodField = '[name="ttos_fulfilment_method"]';
	const separateAddress = '#ship-to-different-address-checkbox';
	const quoteFields = '#billing_postcode, #shipping_postcode, ' + methodField + ', ' + separateAddress;
	const normalise = value => (value || '').replace(/\s+/g, '').toUpperCase();
	const key = (method, postcode) => method === 'delivery' ? method + '|' + normalise(postcode) : method;
	const selected = () => key(
		form.querySelector(methodField)?.value,
		form.querySelector(form.querySelector(separateAddress)?.checked ? '#shipping_postcode' : '#billing_postcode')?.value
	);
	let lastConfirmed = null;
	let request = null;
	let debounce;
	let deadline;

	function status(state) {
		message.textContent = state ? review.dataset[state] : '';
		retry.hidden = state !== 'failed';
	}

	function refresh() {
		clearTimeout(debounce);
		clearTimeout(deadline);
		lastConfirmed = null;
		status('checking');
		deadline = setTimeout(() => status('failed'), 12000);
		debounce = setTimeout(() => $(document.body).trigger('update_checkout'), 250);
	}

	$(form).on('input change', quoteFields, refresh);
	retry.addEventListener('click', refresh);

	$(document).on('ajaxSend', (_event, xhr, settings) => {
		if (!settings.url.includes('wc-ajax=update_order_review')) return;
		const body = new URLSearchParams(settings.data);
		const fields = new URLSearchParams(body.get('post_data'));
		const method = fields.get('ttos_fulfilment_method');
		const sent = key(method, body.get('s_postcode') || body.get('postcode'));
		if (sent === selected()) {
			clearTimeout(debounce);
			clearTimeout(deadline);
			deadline = setTimeout(() => status('failed'), 12000);
			request = { xhr, key: sent };
			lastConfirmed = null;
			status('checking');
		}
	});

	$(document).on('ajaxComplete', (_event, xhr) => {
		if (xhr !== request?.xhr) return;
		const sent = request.key;
		request = null;
		if (sent !== selected() || xhr.statusText === 'abort') return;
		clearTimeout(deadline);
		const response = xhr.responseJSON;
		if (xhr.status === 200 && response?.result === 'success' && response.fragments?.['.woocommerce-checkout-review-order-table']) {
			lastConfirmed = sent;
			status('');
		} else {
			status('failed');
		}
	});

	$(form).on('checkout_place_order', () => {
		if (lastConfirmed === selected()) return true;
		if (!request) status('failed');
		review.scrollIntoView({ block: 'nearest' });
		if (!retry.hidden) retry.focus({ preventScroll: true });
		return false;
	});
})(jQuery);
