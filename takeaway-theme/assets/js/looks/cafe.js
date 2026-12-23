/* Little Oak: pop the yolk and it splats across the hero while the next plate lands. Plus the brunch clock. */
(() => {
	'use strict';
	const calm = matchMedia('(prefers-reduced-motion: reduce)');

	/* Hero */
	const hero = document.querySelector('.hh--yolk');
	const plates = hero ? [...hero.querySelectorAll('.yolk__plate')] : [];
	if (hero && plates.length > 1) {
		const scene = hero.querySelector('.yolk__scene'), egg = hero.querySelector('.yolk__egg'), pop = hero.querySelector('.yolk__pop');
		const picks = [...hero.querySelectorAll('.yolk__pick')];
		const pool = hero.querySelector('.yolk__pool'), poolPath = pool.querySelector('path');
		const flood = hero.querySelector('.yolk__flood');
		let W = 0, H = 0, now = 0, busy = false, wave = 0, seen = true;

		// A smooth closed (or open) line through points.
		const line = (p, closed) => {
			const n = p.length, g = i => p[closed ? (i + n) % n : Math.max(0, Math.min(n - 1, i))];
			let d = 'M' + p[0][0].toFixed(1) + ' ' + p[0][1].toFixed(1);
			for (let i = 0; i < (closed ? n : n - 1); i++) {
				const a = g(i - 1), b = g(i), c = g(i + 1), e = g(i + 2);
				d += 'C' + (b[0] + (c[0] - a[0]) / 6).toFixed(1) + ' ' + (b[1] + (c[1] - a[1]) / 6).toFixed(1) + ' ' + (c[0] - (e[0] - b[0]) / 6).toFixed(1) + ' ' + (c[1] - (e[1] - b[1]) / 6).toFixed(1) + ' ' + c[0].toFixed(1) + ' ' + c[1].toFixed(1);
			}
			return d + (closed ? 'Z' : '');
		};
		const stage = hero.querySelector('.yolk__stage');
		// The puddle sits a third of the way up the plate, wherever the plate ends up.
		const level = () => { const a = stage.getBoundingClientRect(), b = scene.getBoundingClientRect(); return a.bottom - b.top - a.height * .3; };
		// The puddle the plates sit in. Its top edge breathes a little.
		const surface = (top, t, n = 36) => {
			const p = [];
			for (let i = 0; i <= n; i++) {
				const x = i / n * W;
				p.push([x, top + Math.sin(x / 150 + t) * 7 + Math.sin(x / 61 - t * 1.6) * 4]);
			}
			return p;
		};
		const drawPool = t => {
			const p = surface(level(), t);
			poolPath.setAttribute('d', line(p) + 'L' + W + ' ' + (H + 10) + 'L0 ' + (H + 10) + 'Z');
		};
		const size = () => {
			W = scene.clientWidth; H = scene.clientHeight;
			for (const s of [pool, flood]) s.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
			drawPool(wave);
		};
		size();
		if (picks[0]) document.body.style.setProperty('--hd', picks[0].dataset.ink);
		addEventListener('resize', size);
		new IntersectionObserver(e => { seen = e[0].isIntersecting; }).observe(hero);
		const breathe = () => {
			if (!calm.matches && !busy && seen && !document.hidden) { wave += .012; drawPool(wave); }
			requestAnimationFrame(breathe);
		};
		requestAnimationFrame(breathe);

		const swap = n => {
			now = n;
			plates.forEach((p, i) => { p.classList.toggle('is-on', i === n); p.inert = i !== n; const t = p.querySelector('.yolk__tag'); if (t) t.tabIndex = i === n ? 0 : -1; });
			picks.forEach((p, i) => p.setAttribute('aria-pressed', i === n));
			hero.style.setProperty('--bg', picks[n].dataset.bg); hero.style.setProperty('--ink', picks[n].dataset.ink); document.body.style.setProperty('--hd', picks[n].dataset.ink);
		};
		const ease = t => t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
		const out = t => 1 - Math.pow(1 - t, 3);
		// Pop: blobs of yolk fly out of the egg, splat across the hero, then slide down and fade.
		const NS = 'http://www.w3.org/2000/svg';
		const run = n => {
			const r = egg.getBoundingClientRect(), s = scene.getBoundingClientRect();
			const ox = r.left - s.left + r.width * .5, oy = r.top - s.top + r.height * .5;
			const unit = Math.min(W, 1400) / 1400, count = W < 700 ? 22 : 38, t0 = performance.now();
			busy = true; hero.classList.add('is-popping'); flood.style.visibility = 'visible';
			const blobs = [...Array(count)].map((_, i) => {
				const a = i / count * Math.PI * 2 + Math.random() * .4, d = (.25 + Math.random() * .75);
				const tx = Math.max(-40, Math.min(W + 40, ox + Math.cos(a) * W * .95 * d)), ty = Math.max(30, Math.min(H - 30, oy + Math.sin(a) * H * .8 * d + H * .15));
				const g = document.createElementNS(NS, 'g'), b = document.createElementNS(NS, 'path'), l = document.createElementNS(NS, 'path');
				b.setAttribute('class', 'yolk__body'); l.setAttribute('class', 'yolk__gloss');
				b.style.strokeWidth = 5; l.style.strokeWidth = 6;
				g.append(b, l); flood.append(g);
				return { g, b, l, tx, ty, R: (Math.random() < .35 ? 8 + Math.random() * 14 : 46 + Math.random() * 110) * Math.max(.55, unit), tail: 30 + Math.random() * 120, delay: i % 6 * 22 + Math.random() * 70, fly: 260 + Math.random() * 160,
					lobes: [...Array(4)].map(() => [2 + Math.random() * 5 | 0, Math.random() * 6.3, .06 + Math.random() * .1]), drop: Math.random() * .5 + .5 };
			});
			const shape = (x, y, R, sq, o, st = 0) => {
				const p = [];
				for (let i = 0; i < 28; i++) {
					const a = i / 28 * Math.PI * 2; let f = 1;
					for (const [q, ph, amp] of o.lobes) f += Math.sin(a * q + ph) * amp * sq;
					const dn = Math.max(0, Math.sin(a)), tip = Math.pow(dn, 6);
					p.push([x + Math.cos(a) * R * f * (1 - tip * .55), y + Math.sin(a) * R * f * (1 - .12 * sq) + tip * st]);
				}
				return line(p, true);
			};
			let swapped = false;
			const HOLD = 1200, FADE = 600;
			hero.classList.remove('is-shook'); void hero.offsetWidth; hero.classList.add('is-shook');
			const frame = tt => {
				const e = tt - t0;
				if (!swapped && e > 300) { swapped = true; swap(n); hero.classList.add('is-served'); }
				for (const o of blobs) {
					const k = (e - o.delay) / o.fly;
					if (k < 0) { o.g.style.opacity = 0; continue; }
					o.g.style.opacity = 1;
					if (k < 1) {
						const x = ox + (o.tx - ox) * k, y = oy + (o.ty - oy) * k - Math.sin(k * Math.PI) * H * .18, R = 9 + o.R * .18 * k;
						o.b.setAttribute('d', shape(x, y, R, .2, o)); o.l.setAttribute('d', '');
					} else {
						const land = Math.min(1, (k - 1) * o.fly / 110), slide = Math.max(0, e - o.delay - o.fly - HOLD) / FADE;
						const R = o.R * (.35 + .65 * out(land)) * (1 + Math.sin(Math.min(1, land) * Math.PI) * .12), y = o.ty + ease(Math.min(1, slide)) * 90 * o.drop;
						const drip = o.R > 30 ? out(Math.min(1, Math.max(0, e - o.delay - o.fly - 120) / (HOLD + FADE))) * o.tail : 0;
						o.b.setAttribute('d', shape(o.tx, y, R, 1, o, drip));
						o.l.setAttribute('d', line([[o.tx - R * .45, y - R * .2], [o.tx - R * .3, y - R * .45], [o.tx - R * .05, y - R * .55]]));
						o.g.style.opacity = 1 - Math.min(1, slide);
					}
				}
				if (e > 150 + 420 + 160 + HOLD + FADE + 80) {
					for (const o of blobs) o.g.remove();
					flood.style.visibility = 'hidden'; hero.classList.remove('is-popping', 'is-served'); busy = false; return;
				}
				requestAnimationFrame(frame);
			};
			requestAnimationFrame(frame);
		};
		const go = n => {
			if (busy || n === now) return;
			if (calm.matches) { swap(n); return; }
			run(n);
		};
		const next = () => go((now + 1) % plates.length);
		// Picking a plate just serves it; only the egg and the Pop button burst the yolk.
		picks.forEach((p, i) => p.addEventListener('click', () => {
			if (busy || i === now) return;
			swap(i); if (calm.matches) return;
			hero.classList.remove('is-served'); void hero.offsetWidth; hero.classList.add('is-served');
			setTimeout(() => { if (!busy) hero.classList.remove('is-served'); }, 750);
		}));
		egg.addEventListener('click', next);
		if (pop) pop.addEventListener('click', next);
	}

	/* Brunch clock */
	const clock = document.querySelector('.ykc');
	if (clock) {
		const tabs = [...clock.querySelectorAll('.ykc__tab')], panels = [...clock.querySelectorAll('.ykc__panel')];
		const hh = clock.querySelector('.ykc__hand--h'), mm = clock.querySelector('.ykc__hand--m'), say = clock.querySelector('.ykc__now');
		let turns = 0, last = 0;
		const set = (h, m) => {
			const deg = ((h % 12) + m / 60) * 30;
			if (deg < last - 1) turns += 360;
			last = deg;
			hh.style.rotate = (deg + turns) + 'deg'; mm.style.rotate = (m * 6 + turns * 12) + 'deg';
		};
		const show = i => {
			tabs.forEach((t, j) => t.setAttribute('aria-pressed', j === i));
			panels.forEach((p, j) => { p.hidden = j !== i; });
			set(+tabs[i].dataset.h, +tabs[i].dataset.m);
		};
		tabs.forEach((t, i) => t.addEventListener('click', () => show(i)));
		// Start on whatever the kitchen is cooking now, in York.
		let pick = 0;
		try {
			const [h, m] = new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/London', hour: '2-digit', minute: '2-digit', hour12: false }).format(new Date()).split(':').map(Number);
			tabs.forEach((t, i) => { if (h * 60 + m >= +t.dataset.h * 60 + +t.dataset.m) pick = i; });
		} catch (e) { /* keep breakfast */ }
		show(pick);
		if (say) say.textContent = '';
	}
})();
