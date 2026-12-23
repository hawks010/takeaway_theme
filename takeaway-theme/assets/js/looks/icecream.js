/* Flavours recolour the scene. Hold the button (or press it with the keyboard) and it melts down the page. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--drip'), svg = hero && hero.querySelector('.drip__curtain'), melt = hero && hero.querySelector('.drip__melt');
	if (!svg || !melt) return;
	const path = svg.firstElementChild, label = melt.firstElementChild, stage = hero.querySelector('.drip__stage'), cones = [...hero.querySelectorAll('.drip__cone')], flavours = [...hero.querySelectorAll('.drip__flavour')];
	const tags = [...hero.querySelectorAll('.drip__price')];
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, REST = .16;
	let W = 0, H = 0, drips = [], m = reduce ? REST : 0, hold = false, raf = 0, last = 0;
	const rnd = i => { const s = Math.sin(i * 127.1) * 43758.5453; return s - Math.floor(s); };
	const size = () => {
		W = svg.clientWidth; H = svg.clientHeight; drips = [];
		for (let x = -10, i = 1; x < W + 10; i++) { const w = (W < 720 ? 26 : 42) + rnd(i) * (W < 720 ? 26 : 52); drips.push({ x, w, len: .28 + rnd(i + 40) * .95, lag: rnd(i + 90) * .16 }); x += w; }
		draw();
	};
	const draw = () => {
		const top = 26 + m * H * .3, sway = performance.now() / 900;
		let d = `M-20 -20V${top}`;
		drips.forEach((p, i) => {
			const grow = Math.max(0, (m - p.lag * .5) / (1 - p.lag * .5)), y = top + p.len * H * grow * .92 + (reduce ? 0 : Math.sin(sway + i) * 3), r = p.w / 2, neck = Math.min(r * .34, (y - top) * .2);
			d += i % 2 ? `C${p.x + neck} ${top + r} ${p.x + neck} ${y - r * 1.6} ${p.x + neck * .4} ${y - r * .4}A${r - neck * .4} ${r} 0 0 0 ${p.x + p.w - neck * .4} ${y - r * .4}C${p.x + p.w - neck} ${y - r * 1.6} ${p.x + p.w - neck} ${top + r} ${p.x + p.w} ${top}` : `Q${p.x + r} ${top - r * .7} ${p.x + p.w} ${top}`;
		});
		path.setAttribute('d', d + `V-20z`);
		stage.style.setProperty('--melt', m.toFixed(3));
	};
	const say = () => { const t = m > .8 ? melt.dataset.done : melt.dataset.hold; if (label.textContent !== t) label.textContent = t; };
	const tick = now => {
		const dt = Math.min(.05, (now - last) / 1000 || 0); last = now;
		const to = hold ? 1 : REST; m += (to - m) * Math.min(1, dt * (hold ? .95 : 2.2)); draw(); say();
		raf = hold || Math.abs(m - to) > .003 ? requestAnimationFrame(tick) : 0;
	};
	const run = () => { if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } };
	const start = e => { if (e.type === 'keydown' && e.key !== ' ' && e.key !== 'Enter') return; if (e.type === 'keydown') e.preventDefault(); if (reduce) return; hold = true; melt.classList.add('is-on'); run(); };
	const end = () => { if (!hold) return; hold = false; melt.classList.remove('is-on'); run(); };
	melt.addEventListener('pointerdown', start); melt.addEventListener('keydown', start); melt.addEventListener('contextmenu', e => e.preventDefault());
	['pointerup', 'pointerleave', 'pointercancel', 'keyup', 'blur'].forEach(t => melt.addEventListener(t, end));
	flavours.forEach((b, i) => b.addEventListener('click', () => {
		flavours.forEach(o => o.setAttribute('aria-pressed', o === b)); if (tags[i]) tags.forEach((c, n) => { c.hidden = n !== i; }); cones.forEach((c, n) => { c.classList.toggle('is-on', n === i); c.alt = n === i ? b.textContent.trim() : ''; });
		['bg', 'wave', 'drip'].forEach(k => hero.style.setProperty('--' + k, b.dataset[k]));
	}));
	addEventListener('resize', size); size(); if (!reduce) run();
})();
