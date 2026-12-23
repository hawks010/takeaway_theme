/* Pick a track: the needle drops, the record spins up, the neon changes colour and the dish comes up through the counter. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--jukebox'), food = hero ? [...hero.querySelectorAll('.juke__food')] : [];
	if (!food.length) return;
	const picks = [...hero.querySelectorAll('.juke__pick')], play = hero.querySelector('.juke__play'), sign = hero.querySelector('.juke__sign');
	let now = 0, timer = 0;
	const show = n => {
		now = n;
		food.forEach((f, i) => { f.classList.toggle('is-on', i === n); f.alt = i === n ? f.dataset.name : ''; });
		picks.forEach((p, i) => p.setAttribute('aria-pressed', i === n));
		hero.style.setProperty('--a', picks[n].dataset.a); hero.style.setProperty('--b', picks[n].dataset.b);
		hero.classList.remove('is-playing'); sign.classList.remove('is-lit'); void hero.offsetWidth;
		hero.classList.add('is-playing'); sign.classList.add('is-lit');
		clearTimeout(timer); timer = setTimeout(() => { hero.classList.remove('is-playing'); sign.classList.remove('is-lit'); }, 2400);
	};
	picks.forEach((p, i) => p.addEventListener('click', () => show(i)));
	if (play) play.addEventListener('click', () => show((now + 1) % food.length));
})();
