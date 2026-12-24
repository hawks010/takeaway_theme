// Check a postcode using the existing, branch-scoped Core delivery rules. No address is placed in a URL.
for (const form of document.querySelectorAll('[data-native-delivery-check]')) {
	const button = form.querySelector('button[type="submit"]');
	const input = form.querySelector('input');
	const result = form.querySelector('[data-native-delivery-result]');
	if (!button || !input || !result) continue;
	const endpoint = new URL(form.dataset.endpoint, location.href);
	const branch = Number(form.dataset.branch);
	if (endpoint.origin !== location.origin || !Number.isSafeInteger(branch) || branch < 1) continue;
	const money = pence => new Intl.NumberFormat(document.documentElement.lang || 'en-GB', { style: 'currency', currency: 'GBP' }).format(pence / 100);
	const validAmount = value => Number.isSafeInteger(value) && value >= 0;
	button.disabled = false;
	input.addEventListener('input', () => { if (!button.disabled) result.textContent = ''; });
	form.addEventListener('submit', async event => {
		event.preventDefault();
		const postcode = input.value.trim().toUpperCase();
		if (!/^(?:GIR ?0AA|[A-Z]{1,2}[0-9][0-9A-Z]? ?[0-9][A-Z]{2})$/.test(postcode)) {
			result.textContent = form.dataset.error;
			return;
		}
		button.disabled = true;
		result.textContent = form.dataset.wait;
		try {
			const response = await fetch(endpoint.href, { method: 'POST', credentials: 'same-origin', cache: 'no-store', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ branch_id: branch, postcode }) });
			if (!response.ok) throw new Error('delivery lookup unavailable');
			const data = await response.json();
			if (input.value.trim().toUpperCase() !== postcode) { result.textContent = ''; return; }
			if (data.eligible === false && data.zone === null) {
				result.textContent = form.dataset.none;
				return;
			}
			const zone = data.zone;
			if (data.eligible !== true || !zone || !validAmount(zone.fee_pence) || !validAmount(zone.minimum_pence)) throw new Error('invalid delivery quote');
			const values = [form.dataset.found, `${form.dataset.fee} ${money(zone.fee_pence)}.`, `${form.dataset.minimum} ${money(zone.minimum_pence)}.`];
			if (validAmount(zone.free_delivery_pence) && zone.free_delivery_pence > 0) values.push(`${form.dataset.free} ${money(zone.free_delivery_pence)}.`);
			result.textContent = values.join(' ');
		} catch {
			result.textContent = form.dataset.error;
		} finally {
			button.disabled = false;
		}
	});
}
