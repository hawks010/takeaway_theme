/* Drag the slice. Every string of mozzarella stretches, sags and snaps at its own length; the meter keeps score. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--pull'), slice = hero && hero.querySelector('.pull__slice'), svg = hero && hero.querySelector('.pull__cheese');
	if (!slice || !svg) return;
	const stage = hero.querySelector('.pull__stage'), meter = hero.querySelector('.pull__meter'), cm = meter.querySelector('.pull__cm'), em = meter.querySelector('em'), rule = meter.querySelector('.pull__rule'), says = JSON.parse(meter.dataset.says);
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, seed = i => { const s = Math.sin(i * 57.3) * 9133.7; return s - Math.floor(s); };
	const TIP = [548, 500], TOP = [940, 318], LOW = [940, 690], REST = .24, N = 19;
	const strings = Array.from({ length: N }, (_, i) => { const low = i % 2, t = .03 + .74 * (i / (N - 1)), end = low ? LOW : TOP; return { x: TIP[0] + (end[0] - TIP[0]) * t, y: TIP[1] + (end[1] - TIP[1]) * t, w: 7 + seed(i) * 15, sag: 20 + seed(i + 9) * 110, limit: .5 + seed(i + 30) * .47, inset: 26 + seed(i + 50) * 46, cut: 0 }; });
	svg.innerHTML = strings.map(() => '<path/>').join(''); const paths = [...svg.children];
	let W = 0, max = 0, p = reduce ? .55 : 0, vel = 0, goal = REST, held = false, raf = 0, last = 0, x0 = 0, from = 0, dy = 0, y0 = 0, best = -1;
	const draw = () => {
		const dx = p * max, unit = dx / W * 1000, lift = dy / W * 1000; slice.style.transform = `translate(${dx}px, ${dy}px) rotate(${(dy / W * 40).toFixed(2)}deg)`;
		strings.forEach((s, i) => {
			const ax = s.x - 34, ay = s.y, bx = s.x + unit + s.inset, by = s.y + lift, stretch = Math.min(1, p / s.limit), near = s.w * (2.9 - stretch * 1.9), mid = Math.max(1.3, s.w * (2.1 - stretch * 1.98)), drop = s.sag * Math.min(1, p * 2.2) * (1.15 - stretch * .55);
			if (p > s.limit && !s.cut) s.cut = 1; if (p < REST + .03) s.cut = 0;
			let d;
			if (!s.cut) { const mx = (ax + bx) / 2, my = (ay + by) / 2 + drop; d = `M${ax} ${ay - near}C${ax + (mx - ax) * .4} ${ay - near * .2 + drop * .6} ${mx - (mx - ax) * .4} ${my - mid} ${mx} ${my - mid}S${bx - (bx - mx) * .4} ${by - near * .2 + drop * .6} ${bx} ${by - near}V${by + near}C${bx - (bx - mx) * .35} ${by + near * .3 + drop * .6} ${mx + (bx - mx) * .4} ${my + mid} ${mx} ${my + mid}S${ax + (mx - ax) * .35} ${ay + near * .3 + drop * .6} ${ax} ${ay + near}z`; }
			else { const hang = 18 + s.sag * .5, tail = (x, y, k) => `M${x} ${y - near}C${x + k * 22} ${y - near * .4} ${x + k * 30} ${y + hang * .5} ${x + k * 24} ${y + hang}a6 7 0 0 1 -11 1C${x + k * 8} ${y + hang * .55} ${x + k * 6} ${y + near} ${x} ${y + near}z`; d = tail(ax, ay, 1) + tail(bx, by, -1); }
			paths[i].setAttribute('d', d); paths[i].style.strokeWidth = s.cut ? 5 : 2 + 20 * (1 - stretch);
		});
		const len = Math.round(p * 62), n = strings.every(s => s.cut) ? says.length - 1 : Math.min(says.length - 2, Math.floor(p * (says.length - 1))); cm.textContent = Math.max(0, len); rule.style.setProperty('--p', Math.max(0, Math.min(1, p)).toFixed(3));
		if (n !== best) { best = n; em.textContent = says[Math.max(0, n)]; if (!reduce && n === says.length - 1) meter.animate([{ scale: 1 }, { scale: 1.12, rotate: '-3deg' }, { scale: 1 }], 350); }
	};
	const tick = now => {
		const dt = Math.min(.032, (now - last) / 1000 || .016); last = now;
		if (!held) { vel += ((goal - p) * 70 - vel * 8.5) * dt; p = Math.max(0, p + vel * dt); dy += -dy * Math.min(1, dt * 9); }
		draw(); raf = held || Math.abs(goal - p) > .002 || Math.abs(vel) > .01 || Math.abs(dy) > .5 ? requestAnimationFrame(tick) : 0;
	};
	const run = () => { if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } };
	slice.addEventListener('pointerdown', e => { if (e.button) return; held = true; x0 = e.clientX; y0 = e.clientY; from = p; vel = 0; slice.setPointerCapture(e.pointerId); hero.classList.add('is-pulled'); run(); });
	slice.addEventListener('pointermove', e => { if (!held) return; p = Math.max(0, Math.min(1, from + (e.clientX - x0) / max)); dy = Math.max(-60, Math.min(60, (e.clientY - y0) * .45)); if (reduce) draw(); });
	const show = () => { hero.classList.add('is-pulled'); if (reduce) { p = goal = p > .8 ? .3 : 1; draw(); return; } goal = 1.02; run(); setTimeout(() => { goal = REST; run(); }, 1500); };
	const drop = e => { if (!held) return; held = false; if (Math.abs(p - from) < .015 && e.type === 'pointerup') show(); else goal = reduce ? p : REST; run(); };
	slice.addEventListener('pointerup', drop); slice.addEventListener('pointercancel', drop); slice.addEventListener('click', e => { if (!e.detail) show(); });
	const size = () => { const r = stage.getBoundingClientRect(); W = stage.clientWidth; max = Math.max(60, innerWidth - 10 - (r.left + W * .99)); max = Math.min(max, W * .78); draw(); };
	addEventListener('resize', size, { passive: true }); size(); if (!reduce) run();
})();
