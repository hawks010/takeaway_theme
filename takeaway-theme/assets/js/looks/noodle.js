/* Pull the chopsticks: noodles stretch out of the bowl and the headline grows. Let go and they spring back. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--slurp'), sticks = hero && hero.querySelector('.slurp__sticks'), svg = hero && hero.querySelector('.slurp__strands');
	if (!sticks || !svg) return;
	const stage = hero.querySelector('.slurp__stage'), more = hero.querySelector('.slurp__more'), bowls = [...hero.querySelectorAll('.slurp__bowl')], picks = [...hero.querySelectorAll('.slurp__pick')];
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, least = more ? more.textContent.length : 0, N = 13, REST = .2;
	const seed = i => { const s = Math.sin(i * 91.7) * 4375.5; return s - Math.floor(s); };
	svg.innerHTML = ['e', 'b', 'h'].map(k => `<g class="slurp__${k}">${'<path/>'.repeat(N)}</g>`).join('');
	const layers = [...svg.children].map(g => [...g.children]);
	let wide = 0, W = 0, H = 0, up = reduce ? .45 : 0, vel = 0, sway = 0, swayV = 0, goal = REST, held = false, raf = 0, last = 0, grab = 0, from = 0;
	const reach = () => H * .62, surface = () => H * .34;
	const draw = () => {
		const lift = up * reach(), y0 = surface() - lift, x0 = W / 2, k = W / 700;
		sticks.style.transform = `translate(-50%, ${-lift}px) rotate(${sway * 5}deg)`;
		for (let i = 0; i < N; i++) {
			const t = i / (N - 1) - .5, r = seed(i + 3), top = x0 + t * 40 * k + sway * 14, foot = x0 + t * 250 * k + (r - .5) * 34 * k, yb = surface() + (46 + r * 74) * k, len = yb - y0, bow = (r - .5) * 60 * k * (1 - up * .75) - sway * 70 * (.4 + r);
			const d = `M${top} ${y0 - 14 * k + r * 12 * k}C${top + bow * .4} ${y0 + len * .34} ${foot + bow} ${y0 + len * .5} ${foot} ${yb}`;
			layers.forEach(g => g[i].setAttribute('d', d));
		}
		if (more) { const n = least + Math.round(Math.max(0, up - REST) * 7); if (more.textContent.length !== n) more.textContent = more.dataset.letter.repeat(n); more.parentElement.style.setProperty('--fit', Math.min(1, wide / more.parentElement.offsetWidth).toFixed(4)); }
	};
	const tick = now => {
		const dt = Math.min(.032, (now - last) / 1000 || .016); last = now;
		if (!held) { vel += ((goal - up) * 90 - vel * 9) * dt; up = Math.max(-.02, up + vel * dt); }
		swayV += (-sway * 120 - swayV * 5) * dt; sway = Math.max(-1.2, Math.min(1.2, sway + swayV * dt)); draw();
		raf = held || Math.abs(goal - up) > .002 || Math.abs(vel) > .01 || Math.abs(sway) > .004 || Math.abs(swayV) > .02 ? requestAnimationFrame(tick) : 0;
	};
	const run = () => { if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } };
	let lastX = 0;
	sticks.addEventListener('pointerdown', e => { if (e.button) return; held = true; grab = e.clientY; lastX = e.clientX; from = up; vel = 0; sticks.setPointerCapture(e.pointerId); hero.classList.add('is-pulled'); run(); });
	sticks.addEventListener('pointermove', e => { if (!held) return; up = Math.max(0, Math.min(1, from + (grab - e.clientY) / reach())); swayV += (e.clientX - lastX) * .05; lastX = e.clientX; if (reduce) draw(); });
	const drop = e => { if (!held) return; held = false; if (Math.abs(up - from) < .02 && e.type === 'pointerup') pull(); else { goal = reduce ? up : REST; swayV += 3; } run(); };
	const pull = () => { if (reduce) { goal = up = up > .7 ? .3 : 1; draw(); return; } goal = 1; hero.classList.add('is-pulled'); run(); setTimeout(() => { goal = REST; swayV += 4; run(); }, 1000); };
	sticks.addEventListener('pointerup', drop); sticks.addEventListener('pointercancel', drop); sticks.addEventListener('click', e => { if (!e.detail) pull(); });
	picks.forEach((b, i) => b.addEventListener('click', () => {
		picks.forEach(o => o.setAttribute('aria-pressed', o === b)); bowls.forEach((c, n) => { c.classList.toggle('is-on', n === i); c.alt = n === i ? b.querySelector('span').textContent : ''; });
		hero.style.setProperty('--bg', b.dataset.bg); hero.style.setProperty('--sleeve', b.dataset.bg === '#2b2d78' ? '#b3200c' : '#ffb01f'); document.body.style.setProperty('--hd', b.dataset.bg === '#2b2d78' ? '#fff3d6' : '#14153d'); hero.style.setProperty('--noodle', b.dataset.noodle); if (!reduce) { vel += 2.6; swayV += 4; run(); }
	}));
	const size = () => { W = stage.clientWidth; H = stage.clientHeight; svg.setAttribute('viewBox', `0 ${-.6 * H} ${W} ${1.6 * H}`); if (more) { more.textContent = more.dataset.letter.repeat(least); wide = Math.min(more.parentElement.offsetWidth * 1.04, innerWidth * .97); } draw(); };
	addEventListener('resize', size, { passive: true }); if (document.fonts) document.fonts.ready.then(size); size(); if (!reduce) run();
})();
