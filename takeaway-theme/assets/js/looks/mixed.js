/* Late Plate: press Shuffle and the bag throws out a pile of food (with real bounce), then the next star lands on top and the screen changes colour. */
(() => {
	'use strict';
	const calm = matchMedia('(prefers-reduced-motion: reduce)');

	// Crave picker: one mood open at a time.
	const moods = [...document.querySelectorAll('.crave__mood')];
	moods.forEach(m => m.querySelector('.crave__btn').addEventListener('click', () => moods.forEach(o => {
		const on = o === m, b = o.querySelector('.crave__btn');
		o.classList.toggle('is-open', on); b.setAttribute('aria-expanded', String(on)); o.querySelector('.crave__panel').hidden = !on;
	})));

	const hero = document.querySelector('.hh--tumble'), stars = hero ? [...hero.querySelectorAll('.tb__star')] : [];
	if (stars.length < 2) return;
	const scene = hero.querySelector('.tb__scene'), picks = [...hero.querySelectorAll('.tb__pick')], go = hero.querySelector('.tb__go'), bag = hero.querySelector('.tb__bag'),
		art = hero.querySelector('.tb__bagart'), toss = hero.querySelector('.tb__toss'), flood = hero.querySelector('.tb__flood'), live = hero.querySelector('.tb__live'), title = hero.querySelector('.tb__title');
	const bits = (hero.dataset.bits || '').split(' ').filter(Boolean);
	const imgs = bits.map(src => { const i = new Image(); i.src = src; return i; });
	let now = 0, busy = false;
	document.documentElement.style.setProperty('--hd', getComputedStyle(hero).getPropertyValue('--hd').trim() || '#fff');
	const skin = (el, s) => s.split(';').forEach(p => { const k = p.split(':'); if (k[1]) { el.style.setProperty(k[0].trim(), k[1].trim()); if (el === hero && k[0].trim() === '--hd') document.documentElement.style.setProperty('--hd', k[1].trim()); } });
	const box = el => { const r = el.getBoundingClientRect(), s = scene.getBoundingClientRect(); return { l: r.left - s.left, t: r.top - s.top, r: r.right - s.left, b: r.bottom - s.top, w: r.width, h: r.height }; };

	/* ---------- A small physics pile ---------- */
	const bodies = [], G = 2600;
	let raf = 0, last = 0, floors = [];
	const measure = () => {
		const narrow = innerWidth < 1081, f = box(hero.querySelector('.tb__floor'));
		floors = [{ l: -999, r: 99999, t: f.t + 6 }];
		const b = box(art); floors.push({ l: b.l + b.w * .1, r: b.r - b.w * .1, t: b.t + b.h * .16 });
		if (!narrow) hero.querySelectorAll('.tb__row > .toy__card').forEach(c => { const x = box(c); floors.push({ l: x.l + 4, r: x.r - 4, t: x.t }); });
	};
	const step = t => {
		const dt = Math.min(.033, (t - last) / 1000 || .016); last = t;
		const W = scene.clientWidth;
		let awake = 0;
		bodies.forEach(o => {
			if (o.held) { awake++; return; }
			if (o.sleep) return;
			o.vy += G * dt; o.x += o.vx * dt; o.y += o.vy * dt; o.a += o.va * dt;
			if (o.x < o.r) { o.x = o.r; o.vx = Math.abs(o.vx) * .5; } if (o.x > W - o.r) { o.x = W - o.r; o.vx = -Math.abs(o.vx) * .5; }
			floors.forEach(f => {
				if (o.vy > 0 && o.x > f.l && o.x < f.r && o.y + o.r > f.t && o.py + o.r <= f.t + 2) {
					o.y = f.t - o.r;
					o.vy = Math.abs(o.vy) > 260 ? -o.vy * .42 : 0;
					o.vx *= .72; o.va = o.va * .5 + o.vx / o.r * 40;
					if (!o.vy && Math.abs(o.vx) < 24) { o.vx = 0; o.rest = (o.rest || 0) + dt; } else o.rest = 0;
				}
			});
			o.py = o.y;
			if (o.rest > .35) { o.sleep = true; o.va = 0; }
			awake++;
		});
		// Push apart anything overlapping, so the food piles up rather than passing through.
		for (let i = 0; i < bodies.length; i++) for (let j = i + 1; j < bodies.length; j++) {
			const a = bodies[i], b = bodies[j], dx = b.x - a.x, dy = b.y - a.y, d = Math.hypot(dx, dy) || 1, m = (a.r + b.r) * .78 - d;
			if (m > 0 && !(a.sleep && b.sleep)) {
				const nx = dx / d, ny = dy / d, ka = a.sleep || a.held ? 0 : (b.sleep || b.held ? 1 : .5), kb = 1 - ka;
				a.x -= nx * m * ka; a.y -= ny * m * ka; b.x += nx * m * kb; b.y += ny * m * kb;
				if (b.sleep && !a.sleep && ny > .3) { a.vy = Math.min(a.vy, 0) * .3; a.rest = (a.rest || 0) + dt * 3; }
				if (a.sleep && !b.sleep && ny < -.3) { b.vy = Math.min(b.vy, 0) * .3; b.rest = (b.rest || 0) + dt * 3; }
			}
		}
		bodies.forEach(o => { o.el.style.transform = `translate(${o.x - o.w / 2}px, ${o.y - o.h / 2}px) rotate(${o.a}deg)`; });
		raf = awake ? requestAnimationFrame(step) : 0;
	};
	const wake = () => { if (!raf) { last = performance.now(); raf = requestAnimationFrame(step); } };
	const throwOut = count => {
		if (calm.matches || !imgs.length) return;
		measure();
		const b = box(art), mx = b.l + b.w / 2, my = b.t + b.h * .1, k = Math.min(1, scene.clientWidth / 1440);
		for (let n = 0; n < count; n++) {
			const src = imgs[Math.floor(Math.random() * imgs.length)], el = document.createElement('img');
			const nw = src.naturalWidth || 300, nh = src.naturalHeight || 300, s = Math.min(170, Math.max(84, scene.clientWidth * .085)) * (.8 + Math.random() * .35) / Math.max(nw, nh), w = nw * s, h = nh * s;
			el.src = src.src; el.alt = ''; el.draggable = false; el.style.width = w + 'px'; el.style.height = h + 'px';
			toss.append(el);
			const side = n % 2 ? 1 : -1, o = { el, w, h, r: Math.max(w, h) * .42, x: mx + side * Math.random() * b.w * .2, y: my, py: my, vx: side * (260 + Math.random() * 720) * (scene.clientWidth / 1440 + .3), vy: -(1150 + Math.random() * 700) * Math.sqrt(k), a: Math.random() * 60 - 30, va: side * (180 + Math.random() * 520) };
			bodies.push(o);
		}
		while (bodies.length > 12) { const o = bodies.shift(); o.el.animate([{ opacity: 1 }, { opacity: 0 }], 300).onfinish = () => o.el.remove(); }
		wake();
	};
	// Pick a piece up and throw it.
	toss.addEventListener('pointerdown', e => {
		const o = bodies.find(x => x.el === e.target); if (!o) return;
		const t = o.el;
		e.preventDefault(); o.held = true; o.sleep = false; o.rest = 0; t.setPointerCapture(e.pointerId);
		let lx = e.clientX, ly = e.clientY, lt = performance.now();
		const move = ev => { const t = performance.now(), d = Math.max(8, t - lt); o.vx = (ev.clientX - lx) / d * 1000; o.vy = (ev.clientY - ly) / d * 1000; o.x += ev.clientX - lx; o.y += ev.clientY - ly; o.py = o.y; lx = ev.clientX; ly = ev.clientY; lt = t; };
		const up = () => { o.held = false; o.va = o.vx / 3; t.removeEventListener('pointermove', move); measure(); wake(); };
		t.addEventListener('pointermove', move); t.addEventListener('pointerup', up, { once: true }); t.addEventListener('pointercancel', up, { once: true });
		wake();
	});

	/* ---------- The swap ---------- */
	const say = i => { live.textContent = (hero.dataset.now || 'Now showing {name}, {price}').replace('{name}', stars[i].dataset.name).replace('{price}', stars[i].dataset.price); };
	const show = n => {
		stars.forEach((s, i) => { s.classList.toggle('is-on', i === n); s.inert = i !== n; const t = s.querySelector('.tb__tag'); if (t) t.tabIndex = i === n ? 0 : -1; });
		picks.forEach((p, i) => p.setAttribute('aria-pressed', String(i === n)));
		hero.dataset.i = n; now = n;
	};
	const shuffle = n => {
		if (busy || n === now) return;
		if (calm.matches) { show(n); skin(hero, stars[n].dataset.skin); say(n); return; }
		busy = true;
		const old = stars[now], next = stars[n], b = box(art), sb = box(hero.querySelector('.tb__stars'));
		const dy = b.t + b.h * .2 - (sb.t + sb.h / 2);
		bag.animate([{ transform: 'none' }, { transform: 'scale(1.08, .84)', offset: .22 }, { transform: 'translateY(-34px) scale(.93, 1.12)', offset: .48 }, { transform: 'translateY(0) scale(1.07, .93)', offset: .74 }, { transform: 'none' }], { duration: 760, easing: 'ease-out' });
		old.animate([{ transform: 'none', opacity: 1 }, { transform: `translateY(${dy}px) scale(.18) rotate(-20deg)`, opacity: 0 }], { duration: 360, easing: 'cubic-bezier(.5, 0, .9, .4)', fill: 'forwards' });
		setTimeout(() => throwOut(innerWidth < 720 ? 5 : 7), 230);
		setTimeout(() => {
			const r = box(art);
			skin(flood, next.dataset.skin);
			const at = `at ${Math.round(r.l + r.w / 2)}px ${Math.round(r.t + r.h * .2)}px`, far = Math.ceil(Math.hypot(scene.clientWidth, scene.clientHeight));
			flood.hidden = false;
			flood.animate([{ clipPath: `circle(0px ${at})` }, { clipPath: `circle(${far}px ${at})` }], { duration: 760, easing: 'cubic-bezier(.3, .7, .2, 1)' }).onfinish = () => { skin(hero, next.dataset.skin); flood.hidden = true; };
		}, 320);
		setTimeout(() => {
			old.getAnimations().forEach(a => a.cancel());
			show(n); say(n);
			next.animate([{ transform: `translateY(${dy}px) scale(.2) rotate(18deg)`, opacity: 0 }, { transform: 'translateY(-16%) scale(1.06) rotate(-3deg)', opacity: 1, offset: .5 }, { transform: 'translateY(1.5%) scale(1.07, .9)', offset: .74 }, { transform: 'translateY(-1%) scale(.98, 1.03)', offset: .88 }, { transform: 'none' }], { duration: 980, easing: 'cubic-bezier(.2, .8, .3, 1)' });
			setTimeout(() => { hero.classList.add('is-tada'); if (title) title.classList.add('is-hop'); }, 520);
		}, 640);
		setTimeout(() => { hero.classList.remove('is-tada'); if (title) title.classList.remove('is-hop'); busy = false; }, 1900);
	};
	go.addEventListener('click', () => shuffle((now + 1) % stars.length));
	picks.forEach((p, i) => p.addEventListener('click', () => shuffle(i)));

	// The bag keeps an eye on you.
	const eyes = [...art.querySelectorAll('.tb__pupil')];
	hero.addEventListener('pointermove', e => {
		const r = art.getBoundingClientRect(), dx = e.clientX - (r.left + r.width / 2), dy = e.clientY - (r.top + r.height * .4), d = Math.hypot(dx, dy) || 1;
		eyes.forEach(p => { p.style.transform = `translate(${dx / d * 9}px, ${dy / d * 11}px)`; });
	}, { passive: true });
	addEventListener('resize', () => { measure(); bodies.forEach(o => { o.sleep = false; o.rest = 0; }); wake(); }, { passive: true });
	// Say hello with a small toss once the page has settled.
	if (!calm.matches) setTimeout(() => { if (!busy) { bag.animate([{ transform: 'none' }, { transform: 'translateY(-20px) scale(.96, 1.06)', offset: .4 }, { transform: 'scale(1.05, .95)', offset: .75 }, { transform: 'none' }], 600); throwOut(innerWidth < 720 ? 4 : 6); } }, 1300);
})();
