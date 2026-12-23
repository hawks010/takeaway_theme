/* Squeeze the lime: it drips, the plate spins away and the next one lands in a new colour. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--squeeze'), plates = hero ? [...hero.querySelectorAll('.squeeze__plate')] : [];
	if (!plates.length) return;
	const lime = hero.querySelector('.squeeze__lime'), drops = hero.querySelector('.squeeze__drops'), picks = [...hero.querySelectorAll('.squeeze__pick')], reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	let now = 0;
	const show = n => {
		now = n; const b = picks[n];
		plates.forEach((p, i) => { p.classList.toggle('is-on', i === n); p.alt = i === n ? p.dataset.name : ''; });
		picks.forEach((p, i) => p.setAttribute('aria-pressed', i === n));
		hero.style.setProperty('--bg', b.dataset.bg); hero.style.setProperty('--row', b.dataset.row);
		document.body.style.setProperty('--hd', ['#ff9a1f', '#19b5ad'].includes(b.dataset.bg) ? '#1a2350' : '#fff');
	};
	picks.forEach((p, i) => p.addEventListener('click', () => show(i)));
	if (!lime) return;
	lime.addEventListener('click', () => {
		if (reduce) { show((now + 1) % plates.length); return; }
		lime.classList.add('is-squeezed'); const w = lime.offsetWidth;
		drops.innerHTML = Array.from({ length: 14 }, (_, i) => `<b style="--x:${-(Math.random() * 2.2) * w}px;--y:${(.7 + Math.random() * 1.2) * w}px;animation-delay:${i * 28}ms"></b>`).join('');
		setTimeout(() => lime.classList.remove('is-squeezed'), 260); setTimeout(() => show((now + 1) % plates.length), 420); setTimeout(() => { drops.innerHTML = ''; }, 1300);
	});
})();
