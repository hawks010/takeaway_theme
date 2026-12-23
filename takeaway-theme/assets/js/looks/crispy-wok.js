/* Crack a cookie: a whole one drops in, shivers, splits, and the slip brings the next dish. The cookie and the plate both work. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--cookie'), stage = hero && hero.querySelector('.cookie__stage'), button = hero && hero.querySelector('[data-cookie]');
	if (!stage || !button) return;
	const dishes = [...stage.querySelectorAll('.cookie__dish')], slips = [...stage.querySelectorAll('.cookie__slip .cookie__say')], tags = [...hero.querySelectorAll('.cookie__tag')], whole = stage.querySelector('.cookie__whole');
	const calm = matchMedia('(prefers-reduced-motion: reduce)').matches, wait = ms => new Promise(done => setTimeout(done, ms));
	let on = 0, busy = false;
	const show = i => { on = i; dishes.forEach((d, k) => { d.classList.toggle('is-on', k === i); if (k === i) d.removeAttribute('aria-hidden'); else d.setAttribute('aria-hidden', 'true'); }); slips.forEach((s, k) => { s.hidden = k !== i; }); tags.forEach((t, k) => { t.hidden = k !== i; }); };
	const crumbs = () => { for (let i = 0; i < 16; i += 1) { const c = document.createElement('i'), a = Math.random() * Math.PI * 2, r = 120 + Math.random() * 260; c.className = 'cookie__crumb'; stage.append(c); c.animate([{ transform: 'translate(-50%, -50%)' }, { transform: `translate(${Math.cos(a) * r}px, ${Math.sin(a) * r * .6 - 90}px) rotate(200deg)`, offset: .45, easing: 'ease-in' }, { transform: `translate(${Math.cos(a) * r * 1.3}px, ${340 + Math.random() * 160}px) rotate(560deg)`, opacity: 0 }], { duration: 900 + Math.random() * 400, easing: 'cubic-bezier(.1, .7, .4, 1)' }).onfinish = () => c.remove(); } };
	const crack = async next => {
		if (busy) return; if (calm) { show(next); return; }
		busy = true; hero.classList.add('is-whole'); await wait(620);
		await whole.animate([0, -7, 7, -9, 9, -5, 0].map(r => ({ rotate: r + 'deg' })), { duration: 420 }).finished;
		show(next); crumbs(); hero.classList.remove('is-whole'); await wait(650); busy = false;
	};
	button.addEventListener('click', () => crack((on + 1) % dishes.length));
	stage.classList.add('is-live'); dishes.forEach(d => d.addEventListener('click', () => crack((on + 1) % dishes.length)));
})();
