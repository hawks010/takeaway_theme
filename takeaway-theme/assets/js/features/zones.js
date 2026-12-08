/* Delivery zones (Takeaway OS advanced_zones): match a postcode against the same prefixes checkout uses. */
(() => {
	'use strict';
	document.addEventListener('submit', e => {
		const f = e.target.closest && e.target.closest('.fx-zones__check'); if (!f) return;
		e.preventDefault();
		const zones = JSON.parse(f.dataset.zones || '[]'), raw = (f.elements.pc.value || '').trim(), pc = raw.toUpperCase().replace(/\s+/g, ''), out = f.querySelector('.fx-zones__out');
		if (!pc) { f.elements.pc.focus(); return; }
		const z = zones.find(r => r.prefixes.some(p => p && pc.startsWith(p.replace(/\s+/g, ''))));
		const fill = (s, v) => s.replace(/\{(\w+)\}/g, (m, k) => (k in v ? v[k] : m));
		out.textContent = z ? fill(f.dataset.found, { zone: z.name, fee: z.fee, min: z.min }) : fill(f.dataset.none, { postcode: raw.toUpperCase() });
		out.classList.toggle('is-ok', !!z);
	});
})();
