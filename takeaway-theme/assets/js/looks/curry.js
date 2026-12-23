/* Spin the thali: drag, use the arrows or tap a dish. It clicks round to the nearest dish and the top one is the star. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--thali'), stage = hero && hero.querySelector('.thali__stage'), dishes = stage ? [...stage.querySelectorAll('.thali__dish')] : [];
	if (dishes.length < 2) return;
	const cards = [...hero.querySelectorAll('.thali__card')], pots = [...stage.querySelectorAll('.thali__pot')], tray = stage.querySelector('.thali__tray'), n = dishes.length, step = 360 / n;
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, wrap = a => ((a + 180) % 360 + 360) % 360 - 180;
	let turn = 0, goal = 0, vel = 0, raf = 0, last = 0, held = false, on = 0, grab = 0, from = 0, moved = 0, lastT = 0, fling = 0, lastA = 0;
	const draw = () => {
		dishes.forEach((d, i) => {
			const a = wrap(i * step + turn), near = Math.max(0, 1 - Math.abs(a) / step), at = a - 14 * Math.sin(a * Math.PI / 180);
			d.style.setProperty('--a', at.toFixed(2) + 'deg'); d.style.setProperty('--s', (1 + .64 * near * near * (3 - 2 * near)).toFixed(3)); d.style.zIndex = Math.round(2 + near * 6);
		});
		pots.forEach((p, i) => p.style.setProperty('--a', (45 + i * 90 + turn) + 'deg')); tray.style.transform = `rotate(${turn}deg)`;
		const top = ((Math.round(-turn / step) % n) + n) % n; if (top !== on) star(top);
	};
	const star = i => {
		on = i; dishes.forEach((d, k) => { d.classList.toggle('is-on', k === i); d.setAttribute('aria-pressed', k === i); }); cards.forEach((c, k) => { c.hidden = k !== i; });
		if (dishes[i].dataset.bg) hero.style.setProperty('--bg', dishes[i].dataset.bg);
	};
	const tick = now => {
		const dt = Math.min(.032, (now - last) / 1000 || .016); last = now;
		if (!held) { vel += ((goal - turn) * 60 - vel * 10) * dt; turn += vel * dt; } draw();
		if (held || Math.abs(goal - turn) > .05 || Math.abs(vel) > .3) raf = requestAnimationFrame(tick); else { turn = goal; raf = 0; draw(); }
	};
	const run = () => { if (reduce) { turn = goal; draw(); return; } if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } };
	const go = i => { goal = Math.round((turn + wrap(-i * step - turn)) / step) * step; run(); };
	const angle = e => { const r = stage.getBoundingClientRect(); return Math.atan2(e.clientY - r.top - r.height / 2, e.clientX - r.left - r.width / 2) * 180 / Math.PI; };
	stage.addEventListener('pointerdown', e => { if (e.button) return; held = true; moved = 0; grab = lastA = angle(e); from = turn; fling = 0; lastT = performance.now(); });
	addEventListener('pointermove', e => {
		if (!held) return; const a = angle(e), d = wrap(a - lastA), t = performance.now(); from += 0; turn += d; moved += Math.abs(d); fling = fling * .6 + d / Math.max(8, t - lastT) * 1000 * .4; lastA = a; lastT = t;
		if (moved > 2) hero.classList.add('is-held'); if (reduce) draw(); else run();
	}, { passive: true });
	const drop = () => { if (!held) return; held = false; hero.classList.remove('is-held'); vel = Math.max(-500, Math.min(500, fling)); goal = Math.round((turn + vel * .22) / step) * step; run(); };
	addEventListener('pointerup', drop); addEventListener('pointercancel', drop);
	dishes.forEach((d, i) => d.addEventListener('click', () => { if (moved < 5) go(i); }));
	hero.querySelectorAll('[data-turn]').forEach(b => b.addEventListener('click', () => { goal = Math.round(goal / step - Number(b.dataset.turn)) * step; run(); }));
	draw(); if (!reduce) { turn = -70; draw(); goal = 0; run(); }
})();
