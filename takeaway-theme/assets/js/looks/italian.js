/* Nonna Rosa: turn the handle, ribbons of fresh pasta run from the machine to the plate and twirl into the next dish.
   The picks swap the dish straight away; only the big button cranks. Also runs the shape-and-sauce bowl picker. */
(() => {
	'use strict';
	const calm = matchMedia('(prefers-reduced-motion: reduce)');
	const hero = document.querySelector('.hh--crank');
	if (hero) {
		const scene = hero.querySelector('.crank__scene'), svg = hero.querySelector('.crank__ribbon'), machine = hero.querySelector('.crank__machine'), plate = hero.querySelector('.crank__plate');
		const dishes = [...hero.querySelectorAll('.crank__dish')], picks = [...hero.querySelectorAll('.crank__pick')], turn = hero.querySelector('.crank__turn'), say = hero.querySelector('[data-crank-say]');
		let now = 0, busy = false;
		const NS = 'http://www.w3.org/2000/svg';
		/* Centripetal Catmull-Rom through the waypoints, then parallel strands offset along the normal. */
		const spline = (P, n) => {
			const out = [], Q = [[2 * P[0][0] - P[1][0], 2 * P[0][1] - P[1][1]], ...P, [2 * P[P.length - 1][0] - P[P.length - 2][0], 2 * P[P.length - 1][1] - P[P.length - 2][1]]];
			const d = (a, b) => Math.max(Math.hypot(b[0] - a[0], b[1] - a[1]) ** .5, 1e-3);
			for (let i = 1; i < Q.length - 2; i++) {
				const [p0, p1, p2, p3] = [Q[i - 1], Q[i], Q[i + 1], Q[i + 2]], t1 = d(p0, p1), t2 = t1 + d(p1, p2), t3 = t2 + d(p2, p3);
				for (let k = 0; k < n; k++) {
					const t = t1 + (t2 - t1) * k / n, L = (a, b, ta, tb) => [a[0] * (tb - t) / (tb - ta) + b[0] * (t - ta) / (tb - ta), a[1] * (tb - t) / (tb - ta) + b[1] * (t - ta) / (tb - ta)];
					const A1 = L(p0, p1, 0, t1), A2 = L(p1, p2, t1, t2), A3 = L(p2, p3, t2, t3), B1 = L(A1, A2, 0, t2), B2 = L(A2, A3, t1, t3);
					out.push(L(B1, B2, t1, t2));
				}
			}
			out.push(P[P.length - 1]);
			return out;
		};
		const draw = () => {
			const r = scene.getBoundingClientRect(), m = machine.getBoundingClientRect(), p = plate.getBoundingClientRect();
			if (!m.width || !p.width) return;
			const W = r.width, wide = W > 1080, S = [m.left - r.left + m.width * .7, m.top - r.top + m.height * .585], E = [p.left - r.left + p.width / 2, p.top - r.top + p.height * .5], R = p.width / 2;
			const tt = hero.querySelector('.crank__title').getBoundingClientRect(), top = tt.bottom - r.top + 26;
			const P = wide
				? [S, [S[0] + m.width * .14, S[1] + m.height * .05], [S[0] + m.width * .3, S[1] - m.height * .2], [S[0] + (E[0] - S[0]) * .5, top + 6], [E[0] + R * .45, top], [Math.min(W - 30, E[0] + R * 1.3), Math.max(top + 60, E[1] - R * .75)], [E[0] + R * .95, E[1] - R * .05], [E[0] + R * .3, E[1] + R * .02], E]
				: [S, [S[0] + m.width * .12, S[1] + m.height * .08], [S[0] + m.width * .3, S[1] - m.height * .25], [(S[0] + W) / 2, m.top - r.top + 14], [W - 22, m.top - r.top + m.height * .45], [W - 30, E[1] - R * .55], [E[0] + R * .55, E[1] - R * .2], E];
			const c = spline(P, 34), n = wide ? 7 : 6, sp0 = wide ? 7 : 5, sp1 = wide ? Math.min(19, W / 76) : 10, w = wide ? Math.min(15, W / 96) : 9;
			const N = c.map((q, i) => { const a = c[Math.max(i - 1, 0)], b = c[Math.min(i + 1, c.length - 1)], l = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1; return [-(b[1] - a[1]) / l, (b[0] - a[0]) / l]; });
			for (let it = 0; it < 6; it++) for (let i = 1; i < N.length - 1; i++) N[i] = [(N[i - 1][0] + 2 * N[i][0] + N[i + 1][0]) / 4, (N[i - 1][1] + 2 * N[i][1] + N[i + 1][1]) / 4];
			let html = '';
			for (let k = 0; k < n; k++) {
				const d = 'M' + c.map((q, i) => { const u = i / (c.length - 1), o = (k - (n - 1) / 2) * (sp0 + (sp1 - sp0) * Math.sin(Math.PI * Math.min(u * 1.1, 1)) ** .7) + 4 * Math.sin(u * 9 + k * 1.9) * Math.sin(Math.PI * u); return (q[0] + N[i][0] * o).toFixed(1) + ' ' + (q[1] + N[i][1] * o).toFixed(1); }).join('L');
				html += `<path class="rb-e" pathLength="1" d="${d}" stroke-width="${w + 5}"/><path class="rb-m" pathLength="1" d="${d}" stroke-width="${w}"/><path class="rb-h" pathLength="1" d="${d}" stroke-width="${(w * .24).toFixed(1)}"/>`;
			}
			svg.setAttribute('viewBox', `0 0 ${W} ${r.height}`);
			svg.querySelectorAll('.rb').forEach(g => { g.innerHTML = html; });
		};
		const colours = n => (picks[n].dataset.c || '').split(',');
		const paint = (n, pre) => { const [bg, rb, rbd, rbh] = colours(n); hero.style.setProperty(pre + 'rb', rb); hero.style.setProperty(pre + 'rbd', rbd); hero.style.setProperty(pre + 'rbh', rbh); if (!pre.includes('n')) hero.style.setProperty('--bg', bg); };
		const show = n => {
			now = n;
			dishes.forEach((d, i) => { d.classList.toggle('is-on', i === n); d.classList.remove('is-out'); d.inert = i !== n; });
			picks.forEach((p, i) => p.setAttribute('aria-pressed', i === n));
			if (say) say.textContent = picks[n].textContent.trim();
		};
		/* A pick swaps straight away, colours and all. */
		const pick = n => {
			if (busy || n === now) return;
			paint(n, '--'); show(n);
		};
		/* The handle: a quick, loud crank. */
		const crank = () => {
			if (busy) return;
			const n = (now + 1) % dishes.length;
			if (calm.matches) { pick(n); return; }
			busy = true;
			paint(n, '--n');
			hero.classList.remove('is-cranking'); void hero.offsetWidth; hero.classList.add('is-cranking');
			dishes[now].classList.add('is-out');
			setTimeout(() => hero.style.setProperty('--bg', colours(n)[0]), 220);
			setTimeout(() => show(n), 640);
			setTimeout(() => { paint(n, '--'); hero.classList.remove('is-cranking'); busy = false; }, 1150);
		};
		picks.forEach((p, i) => p.addEventListener('click', () => pick(i)));
		if (turn) turn.addEventListener('click', crank);
		machine.addEventListener('click', crank);
		draw();
		let t; addEventListener('resize', () => { clearTimeout(t); t = setTimeout(draw, 120); });
		if (document.fonts) document.fonts.ready.then(draw);
		addEventListener('load', draw);
	}

	/* Shape and sauce */
	const pk = document.querySelector('.pick');
	if (pk) {
		const bowls = [...pk.querySelectorAll('.pick__bowl')], note = pk.querySelector('[data-pick-note]');
		const opts = [...pk.querySelectorAll('.pick__opt')];
		const set = () => {
			const s = pk.querySelector('[data-shape][aria-pressed="true"]')?.dataset.shape, u = pk.querySelector('[data-sauce][aria-pressed="true"]')?.dataset.sauce;
			bowls.forEach(b => {
				const on = b.dataset.k === s + u;
				if (on && !b.classList.contains('is-on') && !calm.matches) { b.classList.remove('is-in'); void b.offsetWidth; b.classList.add('is-in'); }
				b.classList.toggle('is-on', on);
				if (on && note) note.textContent = b.dataset.note;
			});
		};
		opts.forEach(o => o.addEventListener('click', () => {
			const kind = o.dataset.shape !== undefined ? 'shape' : 'sauce';
			opts.filter(x => x.dataset[kind] !== undefined).forEach(x => x.setAttribute('aria-pressed', x === o));
			set();
		}));
		bowls.forEach(b => { if (!b.classList.contains('is-on')) b.loading = 'eager'; });
	}
})();
