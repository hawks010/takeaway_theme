/* Send a wave: it sweeps across the bay, takes the old dish out and leaves the next one afloat under a new sky. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--waves'), food = hero ? [...hero.querySelectorAll('.kyma__food')] : [];
	if (food.length < 2) return;
	const picks = [...hero.querySelectorAll('.kyma__pick')], next = hero.querySelector('.kyma__next'), calm = matchMedia('(prefers-reduced-motion: reduce)');
	let now = 0, busy = false;
	const swap = n => {
		now = n;
		food.forEach((f, i) => { f.classList.toggle('is-on', i === n); f.inert = i !== n; });
		hero.style.setProperty('--sky', picks[n].dataset.sky); hero.style.setProperty('--n', n);
	};
	const send = n => {
		if (busy || n === now) return;
		picks.forEach((p, i) => p.setAttribute('aria-pressed', i === n));
		if (calm.matches) { swap(n); return; }
		busy = true; hero.classList.add('is-sweeping');
		setTimeout(() => swap(n), 780);
		setTimeout(() => { hero.classList.remove('is-sweeping'); busy = false; }, 1650);
	};
	picks.forEach((p, i) => p.addEventListener('click', () => send(i)));
	if (next) next.addEventListener('click', () => send((now + 1) % food.length));
})();
