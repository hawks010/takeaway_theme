/* The oven dial: dough to golden to burnt, with the sky and the sun-loaf following along. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--rise'), range = hero && hero.querySelector('.rise__range'), says = hero && hero.querySelector('.rise__says');
	if (!range) return;
	const lines = JSON.parse(says.dataset.says), dial = hero.querySelector('.rise__dial'), reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	// value, sky top, sky low, title
	const sky = [[0, [40, 12, 52], [112, 32, 84], [255, 211, 92]], [38, [196, 44, 92], [255, 122, 26], [255, 245, 223]], [75, [255, 138, 34], [255, 211, 92], [74, 18, 48]], [100, [42, 32, 36], [120, 84, 70], [255, 245, 223]]];
	const mix = (v, k) => { let i = 0; while (i < sky.length - 2 && v > sky[i + 1][0]) i++; const a = sky[i], b = sky[i + 1], t = Math.max(0, Math.min(1, (v - a[0]) / (b[0] - a[0]))); return `rgb(${a[k].map((c, n) => Math.round(c + (b[k][n] - c) * t)).join()})`; };
	const paint = v => {
		const s = hero.style, up = Math.min(1, v / 75);
		s.setProperty('--sky1', mix(v, 1)); s.setProperty('--sky2', mix(v, 2)); s.setProperty('--ttl', mix(v, 3));
		s.setProperty('--up', up.toFixed(3)); s.setProperty('--baked', Math.max(0, Math.min(1, (v - 12) / 56)).toFixed(3)); s.setProperty('--burnt', Math.max(0, Math.min(1, (v - 82) / 16)).toFixed(3)); s.setProperty('--turn', (v * 2.7 - 135).toFixed(1) + 'deg');
		document.body.style.setProperty('--hd', mix(v, 3));
		const line = lines[v > 84 ? lines.length - 1 : v > 64 ? lines.length - 2 : Math.min(lines.length - 3, Math.floor(v / 65 * (lines.length - 2)))];
		if (says.textContent !== line) { says.textContent = line; range.setAttribute('aria-valuetext', line); }
	};
	let raf = 0;
	const stop = () => cancelAnimationFrame(raf);
	const go = (from, to, ms) => { stop(); const t0 = performance.now(); const tick = now => { const t = Math.min(1, (now - t0) / ms), e = 1 - Math.pow(1 - t, 3); range.value = from + (to - from) * e; paint(+range.value); if (t < 1) raf = requestAnimationFrame(tick); }; raf = requestAnimationFrame(tick); };
	range.addEventListener('input', () => { stop(); paint(+range.value); });
	let grab = null;
	const at = e => { const r = dial.getBoundingClientRect(); return Math.atan2(e.clientY - r.top - r.height / 2, e.clientX - r.left - r.width / 2) * 180 / Math.PI; };
	dial.addEventListener('pointerdown', e => { stop(); grab = at(e); dial.setPointerCapture(e.pointerId); e.preventDefault(); });
	dial.addEventListener('pointermove', e => { if (grab === null) return; const a = at(e); let d = a - grab; if (d > 180) d -= 360; if (d < -180) d += 360; grab = a; range.value = +range.value + d / 2.7; paint(+range.value); });
	['pointerup', 'pointercancel'].forEach(t => dial.addEventListener(t, () => { grab = null; }));
	range.step = 'any';
	if (reduce) paint(75); else { paint(0); setTimeout(() => go(0, 75, 2600), 350); }
})();
