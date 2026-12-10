/* Demo guard: nothing a visitor changes in the demo is kept.
   Loaded before every other demo script. Edits, uploaded photos, favourites and the picked shop
   live in memory for this page only, so a reload or a new visit starts from the shipped demo.
   Copies saved by older versions of the demo are wiped from the browser on the way in. */
(() => {
	'use strict';
	const KEEP = /^tsu-still$/; // the visitor's "reduce motion" choice is an accessibility setting, not demo content
	let real = null;
	try { real = window.localStorage; } catch (e) { real = null; }

	if (real) {
		try {
			for (let i = real.length - 1; i >= 0; i--) {
				const k = real.key(i);
				if (k && /^tsu-/.test(k) && !KEEP.test(k)) real.removeItem(k);
			}
		} catch (e) { /* storage blocked: nothing to wipe */ }
	}

	const mem = new Map();
	const store = {
		get length() { return mem.size; },
		key(i) { return [...mem.keys()][i] ?? null; },
		getItem(k) {
			k = String(k);
			if (KEEP.test(k) && real) { try { return real.getItem(k); } catch (e) { return null; } }
			return mem.has(k) ? mem.get(k) : null;
		},
		setItem(k, v) {
			k = String(k); v = String(v);
			if (KEEP.test(k) && real) { try { real.setItem(k, v); } catch (e) { /* ignore */ } return; }
			mem.set(k, v);
		},
		removeItem(k) { mem.delete(String(k)); },
		clear() { mem.clear(); },
	};
	try { Object.defineProperty(window, 'localStorage', { configurable: true, get: () => store }); } catch (e) { /* keep the browser's own store */ }

	// The bag and dismissed offers use sessionStorage. Clear demo keys there too on every fresh load.
	try {
		const s = window.sessionStorage;
		for (let i = s.length - 1; i >= 0; i--) { const k = s.key(i); if (k && /^tsu-/.test(k)) s.removeItem(k); }
	} catch (e) { /* ignore */ }

	window.TS_DEMO_GUARD = { resets: true };
})();
