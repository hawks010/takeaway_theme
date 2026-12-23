/* Loopy Dough's "munch" opening. Pick a flavour: it pours over the ring and its toppings fall from the sky.
   Tap the donut to bite it. After a few bites a sausage dog comes for the rest. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--munch'), stage = hero && hero.querySelector('.glaze__stage'), canvas = hero && hero.querySelector('.munch__canvas');
	if (!stage || !canvas) return;
	hero.dataset.hold = '1'; // the visitor picks the flavour; it never moves on by itself
	const q = s => hero.querySelector(s), reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const bite = q('.munch__bite'), dog = q('.munch__dog'), dancer = q('.munch__dancer'), sound = q('.munch__sound'), foot = q('.glaze__foot');
	const ctx = canvas.getContext('2d'), first = bite.textContent, rnd = (a, b) => a + Math.random() * (b - a);
	dancer.querySelector('.sr').textContent = 'Dancing donut';

	/* Toppings, drawn once each */
	const ink = '#34102b', pic = (w, h, inner) => { const i = new Image(); i.src = 'data:image/svg+xml,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="${w * 3}" height="${h * 3}" viewBox="0 0 ${w} ${h}" stroke="${ink}" stroke-width="2" stroke-linejoin="round">${inner}</svg>`); return { i, w, h }; };
	const berry = pic(38, 38, '<circle cx="19" cy="19" r="17" fill="#4a56c8"/><path d="M19 9l3 5 6-1-3 5 3 5-6-1-3 5-3-5-6 1 3-5-3-5 6 1z" fill="#232a70"/><path d="M7 14c2-4 5-6 8-7" stroke="#b9c3ff" stroke-width="3" fill="none" stroke-linecap="round"/>');
	const pearl = pic(16, 16, '<circle cx="8" cy="8" r="6.6" fill="#fff"/><path d="M5 7c0-2 2-3 3-3" stroke="#d9c9ff" fill="none"/>');
	const lemon = pic(50, 50, '<circle cx="25" cy="25" r="23" fill="#ffd42e"/><circle cx="25" cy="25" r="18.5" fill="#fff8d6" stroke="none"/>' + [0, 60, 120, 180, 240, 300].map(a => `<path transform="rotate(${a} 25 25)" d="M25 22l-6.5-12q6.5-4.5 13 0z" fill="#ffe14f" stroke="none"/>`).join(''));
	const kiss = pic(38, 38, '<path d="M19 3c1 8 8 9 9 15 8 2 9 17-9 17S2 20 10 18c1-6 8-7 9-15z" fill="#fff8ec"/><path d="M19 5c1 5 4 7 5 10M11 19c5 3 11 3 16 0" stroke="#d98b3f" fill="none" stroke-linecap="round"/>');
	const chip = pic(30, 28, '<path d="M15 2c2 7 13 12 13 19 0 4-5 5-13 5S2 25 2 21C2 14 13 9 15 2z" fill="#5b2c1c"/><path d="M8 19c1-3 4-5 5-8" stroke="#b07a5a" stroke-width="2.6" fill="none" stroke-linecap="round"/>');
	const leaf = pic(44, 26, '<path d="M2 13C10 0 32-1 42 13 32 27 10 26 2 13z" fill="#1fb573"/><path d="M6 13h30M16 13l5-6M16 13l5 6M25 13l5-5M25 13l5 5" fill="none" stroke="#0c6b45"/>');
	const sprinkles = ['#ff4fa0', '#ffd42e', '#56c8fa', '#2fd9bd', '#ffffff', '#b491ff', '#ff5a36'].map(c => pic(26, 11, `<rect x="1.5" y="1.5" width="23" height="8" rx="4" fill="${c}"/><path d="M6 4h9" stroke="#fff" stroke-opacity=".75" stroke-linecap="round"/>`));
	const mixes = [sprinkles, [berry, pearl, berry, pearl, pearl], [lemon, kiss, kiss, lemon], [chip, chip, chip, leaf]];
	const now = () => [...hero.querySelectorAll('.hh__slide')].findIndex(s => s.classList.contains('is-on'));

	/* Falling things: bounce off the ring, then pile on the counter */
	let bits = [], raf = 0, ringGone = false, W = 0, H = 0;
	const size = () => { const d = Math.min(devicePixelRatio || 1, 2); W = hero.clientWidth; H = hero.clientHeight; canvas.width = W * d; canvas.height = H * d; ctx.setTransform(d, 0, 0, d, 0, 0); bits = bits.filter(b => !b.rest); wake(); };
	const ring = () => { const h = hero.getBoundingClientRect(), r = stage.getBoundingClientRect(); return { x: r.left - h.left + r.width / 2, y: r.top - h.top + r.height / 2, r: r.width * .47 }; };
	const draw = () => {
		const floor = foot.offsetTop, o = ring(); ctx.clearRect(0, 0, W, H);
		bits = bits.filter(b => !b.dust || (b.life -= .016) > 0);
		bits.forEach(b => {
			if (!b.rest) {
				b.vy += .42; b.vx *= .994; b.x += b.vx; b.y += b.vy; b.a += b.va;
				const dx = b.x - o.x, dy = b.y - o.y, gap = Math.hypot(dx, dy);
				if (!ringGone && b.hits && gap < o.r && gap > o.r * .72 && dy < 0 && b.vy > 0) {
					const nx = dx / gap, ny = dy / gap, into = b.vx * nx + b.vy * ny;
					if (into < 0) { b.hits--; b.vx -= 1.42 * into * nx; b.vy -= 1.42 * into * ny; b.vx += rnd(-1, 1) + nx * 1.4; b.va = rnd(-.25, .25); b.x = o.x + nx * o.r; b.y = o.y + ny * o.r; }
				}
				const land = floor + 38 - 26 * Math.sin(b.x / W * 12.2 + .1) + b.deep;
				if (b.y > land && b.vy > 0 && !b.dust) { b.y = land; if (b.vy > 5) { b.vy *= -.3; b.vx *= .6; } else b.rest = true; }
			}
			ctx.save(); ctx.translate(b.x, b.y); ctx.rotate(b.a); if (b.dust) ctx.globalAlpha = Math.min(1, b.life * 2); const w = b.p.w * b.s, h = b.p.h * b.s;
			if (b.p.i.complete) ctx.drawImage(b.p.i, -w / 2, -h / 2, w, h); ctx.restore();
		});
		raf = bits.some(b => !b.rest) ? requestAnimationFrame(draw) : 0;
	};
	const wake = () => { if (!raf) raf = requestAnimationFrame(draw); };
	const rain = (mix, n) => {
		if (reduce) return;
		const small = W < 720, o = ring(); n = small ? n * .55 : n;
		for (let i = 0; i < n; i++) { const p = mix[i % mix.length], over = i % 3; bits.push({ p, s: rnd(.85, 1.3) * (small ? .62 : 1), x: over ? o.x + rnd(-1.25, 1.25) * o.r : rnd(0, W), y: -rnd(20, H * 1.1), vx: rnd(-1, 1), vy: rnd(2, 6), a: rnd(0, 6.3), va: rnd(-.14, .14), deep: rnd(0, 12), hits: 2 }); }
		bits = bits.slice(-260); wake();
	};
	const crumbs = (x, y, n) => {
		if (reduce) return; const mix = mixes[now()] || sprinkles, dough = [pic(10, 9, '<path d="M2 3l4-2 3 4-3 3-4-1z" fill="#f2b765" stroke-width="1"/>'), pic(15, 13, '<path d="M2 5l6-4 5 5-4 6-6-2z" fill="#ffe0a6" stroke-width="1"/>')];
		for (let i = 0; i < n; i++) bits.push({ p: i % 3 ? dough[i % 2] : mix[i % mix.length], s: rnd(.8, 1.4) * (W < 720 ? .62 : 1), x, y, vx: rnd(-7, 7), vy: rnd(-9, -2), a: rnd(0, 6), va: rnd(-.3, .3), deep: rnd(0, 12), hits: 0, dust: i % 3 > 0, life: rnd(.9, 1.6) }); wake();
	};

	/* Sounds are made on the spot, and only ever after a tap */
	let ac = null, loud = true;
	const burst = (t, len, freq, vol) => { const n = ac.sampleRate * len, buf = ac.createBuffer(1, n, ac.sampleRate), d = buf.getChannelData(0); for (let i = 0; i < n; i++) d[i] = (Math.random() * 2 - 1) * (Math.random() < .35 ? 1 : .25) * Math.pow(1 - i / n, 2.2); const s = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain(); s.buffer = buf; f.type = 'bandpass'; f.frequency.value = freq; f.Q.value = .8; g.gain.value = vol; s.connect(f).connect(g).connect(ac.destination); s.start(ac.currentTime + t); };
	const tone = (t, len, a, b, vol, type) => { const o = ac.createOscillator(), g = ac.createGain(); o.type = type || 'sine'; o.frequency.setValueAtTime(a, ac.currentTime + t); o.frequency.exponentialRampToValueAtTime(b, ac.currentTime + t + len); g.gain.setValueAtTime(vol, ac.currentTime + t); g.gain.exponentialRampToValueAtTime(.001, ac.currentTime + t + len); o.connect(g).connect(ac.destination); o.start(ac.currentTime + t); o.stop(ac.currentTime + t + len); };
	const play = fn => { if (!loud) return; try { ac = ac || new (window.AudioContext || window.webkitAudioContext)(); ac.resume(); fn(); } catch (e) { /* no sound is fine */ } };
	const crunch = () => { tone(0, .09, 190, 70, .35); burst(0, .1, 2300, .9); burst(.06, .13, 1300, .8); burst(.22, .08, 900, .35); burst(.36, .07, 800, .25); };
	const woof = () => { tone(0, .13, 420, 170, .3, 'sawtooth'); burst(0, .09, 700, .4); tone(.2, .15, 460, 160, .32, 'sawtooth'); burst(.2, .1, 700, .4); };

	/* Bites: one mask for every flavour, with a doughy edge inside it */
	let bites = [], busy = false, spot = 0;
	const tooth = (cx, cy, r) => { const face = Math.atan2(50 - cy, 50 - cx); let s = `<circle cx="${cx}" cy="${cy}" r="${r}"/>`; for (let i = -3; i <= 3; i++) { const a = face + i * .5; s += `<circle cx="${cx + Math.cos(a) * r}" cy="${cy + Math.sin(a) * r}" r="${r * .3}"/>`; } return s; };
	const paint = () => {
		if (!bites.length) stage.style.removeProperty('--bites');
		else stage.style.setProperty('--bites', `url("data:image/svg+xml,${encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><mask id="m"><rect width="100" height="100" fill="#fff"/><g fill="#000">${bites.map(b => tooth(...b)).join('')}</g></mask><rect width="100" height="100" mask="url(#m)"/></svg>`)}")`);
		hero.querySelectorAll('.glaze__ring').forEach((f, n) => { let s = f.querySelector('svg'); if (!bites.length) { if (s) s.remove(); return; } if (!s) { f.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 100 100" aria-hidden="true"></svg>'); s = f.lastElementChild; }
			s.innerHTML = `<defs><clipPath id="mr${n}"><path clip-rule="evenodd" d="M50 3.6a46.4 46.4 0 1 0 .01 0zM50 37a13 13 0 1 1-.01 0z"/></clipPath></defs><g clip-path="url(#mr${n})"><g fill="#d98f3c">${bites.map(b => tooth(b[0], b[1], b[2] + 2.3)).join('')}</g><g fill="#ffe3ad">${bites.map(b => tooth(b[0], b[1], b[2] + 1.5)).join('')}</g></g>`; });
	};
	const fresh = () => { bites = []; paint(); bite.textContent = first; };
	const chomp = (px, py, r) => { // percent of the ring box
		bites.push([px, py, r || 11]); paint(); play(crunch); const o = ring(), k = o.r / .47 / 100; crumbs(o.x + (px - 50) * k, o.y + (py - 50) * k, 26);
		if (!reduce) stage.animate([{ transform: 'none' }, { transform: `translate(${(50 - px) * .16}px, ${(50 - py) * .16}px) rotate(${px > 50 ? 3 : -3}deg) scale(.975)` }, { transform: 'none' }], { duration: 260, easing: 'ease-out' });
	};
	const take = (px, py) => {
		if (busy) return; const a = Math.atan2(py - 50, px - 50); chomp(50 + Math.cos(a) * 43, 50 + Math.sin(a) * 43);
		if (bites.length < 3) { bite.textContent = bite.dataset.again; return; }
		busy = true; bite.textContent = bite.dataset.dog; setTimeout(reduce ? again : fetchDog, reduce ? 900 : 650);
	};
	const again = () => { fresh(); busy = false; ringGone = false; };
	const fetchDog = async () => {
		const o = ring(), s = dog.getBoundingClientRect().height / 420, at = o.x + o.r * .5; play(woof); dog.classList.add('is-here', 'is-running', 'is-open');
		const run = (el, a, b, ms, ease) => el.animate([{ transform: `translateX(${a}px)` }, { transform: `translateX(${b}px)` }], { duration: ms, easing: ease, fill: 'forwards' });
		await run(dog, W + 40, at, 1150, 'cubic-bezier(.3,.1,.3,1)').finished;
		dog.classList.remove('is-open'); const d = dog.getBoundingClientRect(), st = stage.getBoundingClientRect(); chomp((d.left + 110 * s - st.left) / st.width * 100 - 2, (d.top + 190 * s - st.top) / st.height * 100, 13);
		await new Promise(r => setTimeout(r, 420)); ringGone = true; const away = W - at + 520;
		run(dog, at, at + away, 900, 'cubic-bezier(.6,0,.9,.6)'); await run(stage, 0, away, 900, 'cubic-bezier(.6,0,.9,.6)').finished;
		dog.classList.remove('is-here', 'is-running'); fresh(); stage.getAnimations().concat(dog.getAnimations()).forEach(x => x.cancel()); ringGone = false;
		rain(mixes[now()] || sprinkles, 70);
		await stage.animate([{ transform: `translateY(${-H}px) rotate(-30deg)`, easing: 'cubic-bezier(.5,0,.9,.6)' }, { transform: 'translateY(0) scale(1.05,.93)', offset: .6 }, { transform: 'translateY(-46px) rotate(4deg)', offset: .78 }, { transform: 'none' }], { duration: 950 }).finished;
		busy = false;
	};
	stage.addEventListener('click', e => { if (e.target.closest('.sticker')) return; const r = stage.getBoundingClientRect(); take((e.clientX - r.left) / r.width * 100, (e.clientY - r.top) / r.height * 100); });
	bite.addEventListener('click', () => { const a = [-.7, .85, 3.6, 2.3][spot++ % 4]; take(50 + Math.cos(a) * 40, 50 + Math.sin(a) * 40); });
	sound.addEventListener('click', () => { loud = !loud; sound.setAttribute('aria-pressed', loud); });
	dancer.addEventListener('click', () => dancer.setAttribute('aria-pressed', dancer.getAttribute('aria-pressed') !== 'true'));
	if (reduce) dancer.setAttribute('aria-pressed', 'false');

	/* A new flavour: storefront.js swaps the slide, this pours it and calls the weather */
	let was = now();
	new MutationObserver(() => { const n = now(); if (n === was || n < 0) return; was = n; if (!busy) fresh(); hero.classList.remove('is-pouring'); void stage.offsetWidth; hero.classList.add('is-pouring'); setTimeout(() => hero.classList.remove('is-pouring'), 1200); bits = bits.filter(b => !b.rest); rain(mixes[n] || sprinkles, 95); }).observe(stage, { subtree: true, attributes: true, attributeFilter: ['class'] });
	addEventListener('resize', size, { passive: true }); size(); setTimeout(() => rain(mixes[now()] || sprinkles, 80), 500);
})();
