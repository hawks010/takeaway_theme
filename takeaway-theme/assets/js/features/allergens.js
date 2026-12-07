/* Allergen filters (Takeaway OS allergen_filters): hide dishes whose data-allergens include a chosen allergen. */
(() => {
	'use strict';
	const avoid = new Set();
	document.addEventListener('click', e => {
		const c = e.target.closest && e.target.closest('[data-allergen]'); if (!c) return;
		const a = c.dataset.allergen; avoid.has(a) ? avoid.delete(a) : avoid.add(a);
		c.setAttribute('aria-pressed', String(avoid.has(a)));
		document.dispatchEvent(new CustomEvent('tt:allergens', { detail: [...avoid] }));
	});
})();
