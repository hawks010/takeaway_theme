/* Grab it: both hands go for the snack, one gets away with it, and the next one lands on the counter. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--snatch'), go = hero && hero.querySelector('.snatch__go');
	if (!go) return;
	const stage = hero.querySelector('.snatch__stage'), foods = [...hero.querySelectorAll('.snatch__food')], picks = [...hero.querySelectorAll('.snatch__pick')];
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	let now = 0, busy = false, left = false;
	const show = n => {
		foods.forEach((f, i) => { f.classList.remove('is-gone', 'is-drop'); f.classList.toggle('is-on', i === n); f.alt = i === n ? f.dataset.name : ''; });
		picks.forEach((p, i) => p.setAttribute('aria-pressed', i === n));
		now = n; if (!reduce) foods[n].classList.add('is-drop');
	};
	const grab = n => {
		if (busy || foods.length < 2 || n === now) return;
		if (reduce) { show(n); return; }
		busy = true; left = !left; stage.style.setProperty('--dir', left ? -1 : 1); stage.dataset.win = left ? 'l' : 'r'; stage.classList.add('is-grab');
		setTimeout(() => { stage.classList.add('is-away'); foods[now].classList.add('is-gone'); }, 230);
		setTimeout(() => { show(n); stage.classList.remove('is-grab'); }, 820);
		setTimeout(() => { stage.classList.remove('is-away'); busy = false; }, 1250);
	};
	go.addEventListener('click', () => grab((now + 1) % foods.length));
	foods.forEach(f => f.addEventListener('click', () => grab((now + 1) % foods.length)));
	picks.forEach((p, i) => p.addEventListener('click', () => grab(i)));
})();
