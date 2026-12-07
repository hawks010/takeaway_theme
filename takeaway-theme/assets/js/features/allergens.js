/* Allergen filters (Takeaway OS allergen_filters): hide dishes whose data-allergens include a chosen allergen. */
(() => {
	'use strict';
	const avoid = new Set();
	const paint = () => {
		document.querySelectorAll('.menu .iw').forEach(w => {
			const it = w.querySelector('.item'), list = ((it && it.dataset.allergens) || '').split(' ').filter(Boolean);
			const hit = list.some(a => avoid.has(a));
			w.classList.toggle('is-allergen-hidden', hit);
			if (hit) w.hidden = true; else if (w.dataset.allergenHid) w.hidden = false;
			w.dataset.allergenHid = hit ? '1' : '';
		});
		document.querySelectorAll('.menu__sec').forEach(s => { s.hidden = !s.querySelector('.iw:not([hidden])'); });
	};
	document.addEventListener('click', e => {
		const c = e.target.closest && e.target.closest('[data-allergen]'); if (!c) return;
		const a = c.dataset.allergen; avoid.has(a) ? avoid.delete(a) : avoid.add(a);
		c.setAttribute('aria-pressed', String(avoid.has(a)));
		paint();
	});
})();
