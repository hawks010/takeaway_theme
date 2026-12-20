// A dish click selects a recipe. Only the Core customiser can put it into the basket.
document.addEventListener('click', function (event) {
	const action = event.target.closest('[data-action]');
	if (!action || !['item', 'quick', 'quick-add', 'basket', 'cart', 'bag'].includes(action.dataset.action)) return;
	const menu = window.TT_STORE?.coreMenu;
	if (!menu) return;
	event.preventDefault();
	event.stopImmediatePropagation();
	if (action.matches(':disabled, [aria-disabled="true"]')) return;
	const target = new URL(menu);
	const match = /^core-([1-9][0-9]*)$/.exec(action.dataset.id || '');
	if (match) target.searchParams.set('dish', match[1]);
	target.hash = match ? 'native-order' : 'tos-basket';
	window.location.assign(target.href);
}, true);

// Pass the service preference once, within this tab. Never put an address in a link.
document.addEventListener('DOMContentLoaded', () => {
	const config = window.TT_STORE;
	if (!config?.coreMenu) return;
	for (const picker of document.querySelectorAll('form[data-form="postcode"]')) {
		const delivery = picker.querySelector('[data-mode="delivery"]');
		const collection = picker.querySelector('[data-mode="collection"]');
		const field = picker.querySelector('[name="ttos_postcode"]');
		if (!collection || !delivery || !field) continue;
		field.removeAttribute('name');
		if (!config.coreDelivery) {
			delivery.hidden = true;
			delivery.disabled = true;
			collection.click();
		}
		picker.addEventListener('submit', event => {
			event.preventDefault();
			event.stopImmediatePropagation();
			const deliver = config.coreDelivery && delivery.getAttribute('aria-pressed') === 'true';
			try {
				sessionStorage.setItem('tos.service.' + config.coreBranch, JSON.stringify({
					method: deliver ? 'DELIVERY' : 'COLLECTION',
					postcode: deliver ? field.value.trim().toUpperCase().slice(0, 10) : '',
					until: Date.now() + 300000
				}));
			} catch { /* The menu still lets the shopper select a method. */ }
			window.location.assign(config.coreMenu + '#native-order');
		}, true);
	}
});
