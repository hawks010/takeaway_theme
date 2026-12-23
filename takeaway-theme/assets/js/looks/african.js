/* Lift the lid: the lid swings shut, the pot rattles, then it opens on the next dish with new cloth behind it. */
(function () {
	'use strict';
	function init() {
		var hero = document.querySelector('.hh--lid');
		if (!hero || hero.dataset.lidReady) return;
		hero.dataset.lidReady = '1';
		var foods = hero.querySelectorAll('.lid__food'), tags = hero.querySelectorAll('.lid__tagwrap'), picks = hero.querySelectorAll('.lid__pick');
		var cloths = hero.querySelectorAll('.lid__cloth'), go = hero.querySelector('.lid__go'), n = foods.length, cur = 0, busy = false;
		var still = window.matchMedia('(prefers-reduced-motion: reduce)');
		var timers = [];
		setTimeout(function () { hero.classList.remove('is-fresh'); }, 1800);
		function later(fn, ms) { timers.push(setTimeout(fn, ms)); }
		function mouth() {
			var a = hero.querySelector('.lid__art'), r = a && a.getBoundingClientRect(), s = hero.querySelector('.lid__scene').getBoundingClientRect();
			if (!r || !s.width) return;
			hero.style.setProperty('--mx', ((r.left + r.width * .5 - s.left) / s.width * 100).toFixed(1) + '%');
			hero.style.setProperty('--my', ((r.top + r.height * .66 - s.top) / s.height * 100).toFixed(1) + '%');
		}
		function swap(i) {
			foods.forEach(function (f, k) { f.classList.toggle('is-on', k === i); f.alt = k === i ? f.dataset.name : ''; });
			tags.forEach(function (t, k) { t.classList.toggle('is-on', k === i); t.hidden = k !== i; });
			picks.forEach(function (p, k) { p.setAttribute('aria-pressed', k === i ? 'true' : 'false'); });
			var c = i % cloths.length;
			cloths.forEach(function (el, k) {
				el.classList.remove('is-in', 'was');
				if (k === cur % cloths.length && k !== c) el.classList.add('was');
				el.classList.toggle('is-on', k === c);
			});
			if (!still.matches) { mouth(); cloths[c].classList.add('is-in'); }
			hero.dataset.cloth = String(c);
			cur = i;
		}
		function show(i) {
			i = ((i % n) + n) % n;
			if (busy || i === cur) return;
			if (still.matches) { swap(i); return; }
			busy = true;
			hero.classList.remove('is-fresh', 'is-pop');
			hero.classList.add('is-shut');
			later(function () { hero.classList.add('is-rattle'); }, 430);
			later(function () { swap(i); }, 760);
			later(function () { hero.classList.remove('is-shut', 'is-rattle'); void hero.offsetWidth; hero.classList.add('is-pop'); }, 820);
			later(function () { busy = false; cloths.forEach(function (el) { el.classList.remove('was'); }); }, 1500);
		}
		if (go) go.addEventListener('click', function () { show(cur + 1); });
		picks.forEach(function (p, k) { p.addEventListener('click', function () { show(k); }); });
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
