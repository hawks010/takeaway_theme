/* Pick a region: the landscape slides across, the letter tiles turn over and the dish changes. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--regions'), tabs = hero ? [...hero.querySelectorAll('.mitad__tab')] : [];
	if (!tabs.length) return;
	const scenes = [...hero.querySelectorAll('.mitad__scene')], dishes = [...hero.querySelectorAll('.mitad__dish')], wall = hero.querySelector('.mitad__wall'), tiles = [...hero.querySelectorAll('.mitad__tile')], line = hero.querySelector('.mitad__line');
	const sets = ['r', 'u', 'y', 'o', 'k', 'g'], base = tiles.map(t => sets.indexOf(t.className.slice(-1)));
	let now = 0;
	tabs.forEach((tab, n) => tab.addEventListener('click', () => {
		if (n === now) return;
		scenes.forEach((s, i) => { s.classList.toggle('is-was', i === now); s.classList.toggle('is-on', i === n); });
		dishes.forEach((d, i) => { d.classList.toggle('is-on', i === n); d.alt = i === n ? d.dataset.name : ''; });
		tabs.forEach(t => t.setAttribute('aria-pressed', t === tab)); line.textContent = tab.dataset.line; hero.style.setProperty('--bg', tab.dataset.bg); document.body.style.setProperty('--hd', tab.dataset.bg === '#07452f' ? '#fff' : '#100c16');
		if (wall) { wall.classList.remove('is-flip'); void wall.offsetWidth; wall.classList.add('is-flip'); }
		tiles.forEach((t, i) => setTimeout(() => { t.className = `mitad__tile mitad__tile--${sets[(base[i] + n) % 6]}`; }, 300 + i * 34));
		now = n;
	}));
})();
