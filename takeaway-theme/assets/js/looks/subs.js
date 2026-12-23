/* Drag the sub longer. The title stretches with it, and letting go snaps to a size on the menu. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--dive'), range = hero && hero.querySelector('.dive__range');
	if (!range) return;
	const sub = hero.querySelector('.dive__sub'), title = hero.querySelector('.dive__title'), word = title.firstElementChild, text = word.textContent, read = hero.querySelector('.dive__inches'), sizes = [...hero.querySelectorAll('.dive__size')];
	const min = +range.min, max = +range.max, reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const hit = text.search(/o(?=[^o]*$)/i);
	let now = +range.value, raf = 0;
	const nearest = v => sizes.reduce((a, b) => Math.abs(b.dataset.inches - v) < Math.abs(a.dataset.inches - v) ? b : a);
	// The periscope comes up through the gap between the words.
	const spot = document.createRange();
	const park = () => {
		const node = word.firstChild, at = node.data.indexOf(' ');
		if (at < 0) return;
		spot.setStart(node, at); spot.setEnd(node, at + 1);
		const g = spot.getBoundingClientRect(), half = sub.offsetWidth * .36;
		sub.style.setProperty('--gap', Math.max(-half, Math.min(half, g.left + g.width / 2 - document.documentElement.clientWidth / 2)).toFixed(0) + 'px');
	};
	addEventListener('resize', park); if (document.fonts) document.fonts.ready.then(() => park());
	const paint = v => {
		now = Math.max(min, Math.min(max, v));
		hero.style.setProperty('--in', now.toFixed(2));
		const extra = Math.max(0, Math.round((now - min) / 4.2)), t = hit < 0 ? text : text.slice(0, hit) + text[hit].repeat(1 + extra) + text.slice(hit + 1);
		if (word.textContent !== t) { word.textContent = t; title.style.setProperty('--n', Math.max(6, t.length)); }
		park();
		const on = nearest(now); sizes.forEach(b => b.setAttribute('aria-pressed', b === on));
		read.textContent = Math.round(now) + '″'; range.value = Math.round(now); range.setAttribute('aria-valuetext', on.textContent.trim());
	};
	const stop = () => cancelAnimationFrame(raf);
	const go = to => {
		stop(); if (reduce) return paint(to);
		const from = now, t0 = performance.now();
		const tick = n => { const t = Math.min(1, (n - t0) / 620), e = 1 + 2.2 * Math.pow(t - 1, 3) + 1.2 * Math.pow(t - 1, 2); paint(from + (to - from) * e); if (t < 1) raf = requestAnimationFrame(tick); else paint(to); };
		raf = requestAnimationFrame(tick);
	};
	sizes.forEach(b => b.addEventListener('click', () => go(+b.dataset.inches)));
	range.addEventListener('input', () => { stop(); paint(+range.value); });
	let last = null;
	sub.addEventListener('pointerdown', e => { stop(); last = e.clientX; sub.setPointerCapture(e.pointerId); hero.classList.add('is-pulling'); });
	sub.addEventListener('pointermove', e => { if (last === null) return; const r = sub.getBoundingClientRect(), side = e.clientX > r.left + r.width / 2 ? 1 : -1; paint(now + side * (e.clientX - last) * 2 * now / r.width * (now > 20 ? 1.6 : 1)); last = e.clientX; });
	['pointerup', 'pointercancel'].forEach(t => sub.addEventListener(t, () => { if (last === null) return; last = null; hero.classList.remove('is-pulling'); go(+nearest(now).dataset.inches); }));
	sub.addEventListener('dragstart', e => e.preventDefault());
	paint(now);
	if (innerWidth < 720) { paint(min); } else if (!reduce) { paint(min); setTimeout(() => go(+sizes[Math.min(1, sizes.length - 1)].dataset.inches), 650); }
})();
