/* Squeeze your own sauce along the footlong. Drag on the dish, or use the buttons. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--foot'), stage = hero && hero.querySelector('.foot__stage'), canvas = hero && hero.querySelector('.foot__canvas');
	if (!canvas || !canvas.getContext) return;
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, ctx = canvas.getContext('2d');
	const sauces = { mustard: ['#ffc21a', '#c98500'], ketchup: ['#d4200f', '#8d0f05'], mayo: ['#fff3d2', '#cdb98a'] };
	let sauce = 'mustard', lines = [], line = null, timer = 0;

	const draw = () => {
		const d = Math.min(devicePixelRatio || 1, 2), w = canvas.clientWidth, h = canvas.clientHeight;
		if (canvas.width !== Math.round(w * d) || canvas.height !== Math.round(h * d)) { canvas.width = Math.round(w * d); canvas.height = Math.round(h * d); }
		ctx.setTransform(d, 0, 0, d, 0, 0); ctx.clearRect(0, 0, w, h); ctx.lineCap = ctx.lineJoin = 'round';
		const size = Math.max(9, stage.clientWidth * .0165);
		lines.forEach(l => {
			const trace = (dx, dy) => {
				const p = l.points; ctx.beginPath(); ctx.moveTo(p[0][0] * w + dx, p[0][1] * h + dy); if (p.length === 1) ctx.lineTo(p[0][0] * w + dx + .1, p[0][1] * h + dy);
				for (let i = 1; i < p.length - 1; i++) ctx.quadraticCurveTo(p[i][0] * w + dx, p[i][1] * h + dy, (p[i][0] + p[i + 1][0]) / 2 * w + dx, (p[i][1] + p[i + 1][1]) / 2 * h + dy);
				const e = p[p.length - 1]; ctx.lineTo(e[0] * w + dx, e[1] * h + dy); ctx.stroke();
			};
			const [base, dark] = sauces[l.sauce];
			ctx.strokeStyle = 'rgba(60,20,0,.35)'; ctx.lineWidth = size * 1.05; trace(0, size * .34);
			ctx.strokeStyle = dark; ctx.lineWidth = size; trace(0, size * .12);
			ctx.strokeStyle = base; ctx.lineWidth = size * .86; trace(0, -size * .04);
			ctx.strokeStyle = 'rgba(255,255,255,.62)'; ctx.lineWidth = size * .17; trace(-size * .1, -size * .24);
		});
	};
	const wipe = () => { clearInterval(timer); lines = []; line = null; draw(); };
	// A neat zigzag from end to end, for keyboard users and for the first hello.
	const squeeze = () => {
		clearInterval(timer);
		const s = stage.getBoundingClientRect(), c = canvas.getBoundingClientRect(), n = 96, turns = innerWidth < 720 ? 7 : 11, l = { sauce, points: [] }; let i = 0;
		lines = lines.filter(x => !x.auto); l.auto = true; lines.push(l);
		const add = () => { const t = i++ / n; l.points.push([(s.left - c.left + s.width * (.1 + .8 * t)) / c.width, (s.top - c.top + s.height * (.5 + .13 * Math.sin(t * turns * Math.PI * 2))) / c.height]); };
		if (reduce) { while (i <= n) add(); draw(); return; }
		timer = setInterval(() => { add(); add(); draw(); if (i > n) clearInterval(timer); }, 20);
	};
	const bottle = () => {
		const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="36" height="64" viewBox="0 0 24 44"><path fill="${sauces[sauce][0]}" stroke="#14245e" stroke-width="2" stroke-linejoin="round" d="M12 43l-3-9h6zM8 34h8v-4H8zM4 30h16V8a5 5 0 0 0-5-5H9a5 5 0 0 0-5 5z"/></svg>`;
		stage.style.cursor = `url("data:image/svg+xml,${encodeURIComponent(svg)}") 18 62, crosshair`;
	};
	const at = e => { const c = canvas.getBoundingClientRect(); return [(e.clientX - c.left) / c.width, (e.clientY - c.top) / c.height]; };
	stage.addEventListener('pointerdown', e => { if (e.button || e.target.closest('.sticker')) return; clearInterval(timer); line = { sauce, points: [at(e)] }; lines.push(line); if (lines.length > 14) lines.shift(); hero.dataset.hold = '1'; stage.setPointerCapture(e.pointerId); draw(); });
	stage.addEventListener('pointermove', e => { if (!line) return; (e.getCoalescedEvents ? e.getCoalescedEvents() : [e]).forEach(x => line.points.push(at(x))); draw(); });
	['pointerup', 'pointercancel'].forEach(t => stage.addEventListener(t, () => { line = null; }));
	hero.addEventListener('click', e => {
		const b = e.target.closest('[data-sauce]');
		if (b) { sauce = b.dataset.sauce; hero.querySelectorAll('[data-sauce]').forEach(x => x.setAttribute('aria-pressed', String(x === b))); bottle(); }
		if (e.target.closest('[data-squeeze]')) { hero.dataset.hold = '1'; squeeze(); }
		if (e.target.closest('[data-wipe]')) wipe();
	});
	// A new dog arrives clean.
	const tabs = hero.querySelector('.hh__thumbs');
	if (tabs) new MutationObserver(wipe).observe(tabs, { subtree: true, attributeFilter: ['aria-selected'] });
	addEventListener('resize', draw, { passive: true });
	bottle();
	setTimeout(squeeze, reduce ? 0 : 900);
})();
