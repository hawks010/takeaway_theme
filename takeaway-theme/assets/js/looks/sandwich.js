/* Build a tower: fillings drop on, taps take them off, and squashing it is always allowed. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--stk'), tower = hero && hero.querySelector('.stk__tower'), lid = tower && tower.querySelector('.stk__layer--top');
	if (!lid) return;
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, tall = hero.querySelector('.stk__tall'), STEP = .165, MAX = 12;
	const layers = () => [...tower.querySelectorAll('.stk__layer:not(.stk__layer--base, .stk__layer--top, .is-gone)')].sort((a, b) => a.style.zIndex - b.style.zIndex);
	const settle = () => {
		let y = .155, cm = 6; const all = layers();
		all.forEach((x, i) => { x.style.setProperty('--y', y.toFixed(3)); x.style.zIndex = i + 2; y += STEP; cm += +x.dataset.cm; });
		lid.style.setProperty('--y', y.toFixed(3));
		tower.style.setProperty('--fit', Math.min(1, 1.72 / (y + .345)).toFixed(3));
		tall.textContent = tall.dataset.text.replace('{n}', cm);
		hero.querySelectorAll('[data-layer]').forEach(b => { b.disabled = all.length >= MAX; });
	};
	const bump = () => { if (reduce) return; tower.getAnimations().forEach(a => a.cancel()); tower.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.04,.93)' }, { transform: 'scale(.985,1.03)' }, { transform: 'scale(1)' }], { duration: 460, delay: 240, easing: 'ease-out' }); };
	const add = b => {
		if (layers().length >= MAX) return;
		const img = new Image(); img.src = b.dataset.layer; img.alt = ''; img.className = 'stk__layer'; img.draggable = false; img.dataset.cm = b.dataset.cm; img.style.zIndex = 39;
		tower.append(img); settle();
		if (!reduce) { img.animate([{ translate: `${Math.random() * 60 - 30}px -70vh`, rotate: `${Math.random() * 24 - 12}deg` }, { translate: '0 0', rotate: '0deg' }], { duration: 420, easing: 'cubic-bezier(.5,0,.85,.6)' }); lid.animate([{ translate: '0 0' }, { translate: '0 -90px', rotate: '-7deg', offset: .45 }, { translate: '0 0' }], { duration: 560, easing: 'ease-in-out' }); }
		bump();
	};
	const take = x => { x.classList.add('is-gone'); settle(); bump(); if (reduce) { x.remove(); return; } x.animate([{ translate: '0 0', opacity: 1 }, { translate: `${innerWidth / 2}px -120px`, rotate: '40deg', opacity: 0 }], { duration: 520, easing: 'ease-in' }).onfinish = () => x.remove(); };
	hero.addEventListener('click', e => {
		const b = e.target.closest('[data-layer]');
		if (b) { add(b); return; }
		if (e.target.matches('.stk__layer:not(.stk__layer--base, .stk__layer--top)')) { take(e.target); return; }
		if (e.target.closest('[data-squash]') || e.target.matches('.stk__layer--top')) {
			if (!reduce) tower.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.16,.6)', offset: .3 }, { transform: 'scale(.94,1.12)', offset: .55 }, { transform: 'scale(1.03,.97)', offset: .78 }, { transform: 'scale(1)' }], { duration: 900, easing: 'ease-out' });
			layers().slice(5).forEach(take);
		}
	});
	settle();
})();
