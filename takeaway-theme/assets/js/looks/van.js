/* Kerbside Grill: the van hero, the finder map, dated pop-ups, the burger stack and the demo forms.
   Dates are worked out here because the demo pages are saved as static copies. */
(() => {
	'use strict';
	const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const calm = matchMedia('(prefers-reduced-motion: reduce)');
	const dataEl = $('.kv-data');
	let D = null;
	try { D = dataEl ? JSON.parse(dataEl.textContent) : null; } catch (e) { D = null; }
	const now = new Date(), today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
	const dow = (now.getDay() + 6) % 7; /* 0 = Monday */
	const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
	const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
	const t12 = t => {
		const m = /^(\d{1,2}):(\d{2})$/.exec(t || ''); if (!m) return '';
		const h = +m[1];
		if (h === 0 || h === 24) return 'midnight';
		if (h === 12 && m[2] === '00') return 'noon';
		return (h % 12 || 12) + (m[2] !== '00' ? ':' + m[2] : '') + (h < 12 ? 'am' : 'pm');
	};
	const span = (a, b) => t12(a) + ' to ' + t12(b);
	const short = d => DAYS[(d.getDay() + 6) % 7].slice(0, 3) + ' ' + d.getDate() + ' ' + MON[d.getMonth()];
	const stopOn = i => { const w = D && D.week[i]; return w && w.length && D.places[w[0]] ? { key: w[0], p: D.places[w[0]], from: w[1], to: w[2] } : null; };

	/* Put the van's sections in a sensible order among the shared ones. */
	const hero = $('.hh--roadside');
	if (hero) {
		const mq = $('.marquee');
		if (mq && mq.parentElement === hero.parentElement && !mq.closest('.sec')) hero.after(mq);
		const taster = $('.sec--taster'), lead = $('.kp') || $('.kf');
		if (taster && lead) {
			lead.after(taster);
			let at = taster;
			['.kb', '.kd', '.kn', '.kh', '.kc', '.kt'].forEach(s => { const el = $(s); if (el) { at.after(el); at = el; } });
		}
	}

	/* One little van on one map: used by the finder and by the tracker. */
	const rider = root => {
		const route = $('.kf__route', root), van = $('.kf__van', root), flip = $('.kf__vanflip', van);
		const L = route.getTotalLength(), len = {};
		const near = (x, y) => { let best = 0, bd = Infinity; for (let s = 0; s <= L; s += 3) { const p = route.getPointAtLength(s), d = (p.x - x) ** 2 + (p.y - y) ** 2; if (d < bd) { bd = d; best = s; } } return best; };
		Object.keys(D.pins).forEach(k => { len[k] = near(D.pins[k][0], D.pins[k][1]); });
		let pos = len.yard || 0, raf = 0, face = 1;
		const place = s => {
			const p = route.getPointAtLength(s), q = route.getPointAtLength(Math.min(L, Math.max(0, s + (s >= pos ? 2 : -2))));
			if (Math.abs(q.x - p.x) > .5) face = q.x > p.x ? -1 : 1;
			pos = s;
			van.setAttribute('transform', 'translate(' + p.x.toFixed(1) + ' ' + p.y.toFixed(1) + ')');
			flip.setAttribute('transform', 'scale(' + face + ' 1)');
		};
		const stop = () => cancelAnimationFrame(raf);
		const drive = (to, ms, onStep) => {
			stop();
			const from = pos, dist = to - from, tell = onStep || (() => {});
			if (calm.matches || Math.abs(dist) < 1) { place(to); tell(1); return; }
			const dur = ms || Math.min(2400, 500 + Math.abs(dist) * 1.5), t0 = performance.now();
			const step = t => { const k = Math.min(1, (t - t0) / dur), e = k < .5 ? 2 * k * k : 1 - ((-2 * k + 2) ** 2) / 2; place(from + dist * e); tell(k); if (k < 1) raf = requestAnimationFrame(step); };
			raf = requestAnimationFrame(step);
		};
		return { len, place, drive, stop };
	};
	const mins = t => { const m = /^(\d{1,2}):(\d{2})$/.exec(t || ''); return m ? +m[1] * 60 + +m[2] : 0; };
	const dayAt = off => { const d = new Date(today); d.setDate(d.getDate() + off); return d; };

	/* The week on the road: starts today, shows what the van is doing, and drives to the day you tap. */
	if (hero && D) {
		const s = stopOn(dow), pill = $('[data-kv-tonight]', hero), line = $('span', pill), list = $('.kvt__days', hero), signs = $$('.kvt__day', hero);
		let next = 0; while (next < 7 && !stopOn((dow + next) % 7)) next++;
		if (s) line.textContent = s.p.name + ', ' + span(s.from, s.to);
		else {
			hero.classList.add('is-resting');
			const n = stopOn((dow + next) % 7), r = $('.kv__rest', hero);
			if (r) r.hidden = false;
			if (n) { $('b', pill).textContent = 'Next stop'; line.textContent = n.p.name + (next === 1 ? ', tomorrow from ' : ', ' + DAYS[(dow + next) % 7] + ' from ') + t12(n.from); }
		}
		const off = b => (+b.dataset.day - dow + 7) % 7;
		signs.sort((a, b) => off(a) - off(b)).forEach(b => { list.append(b.parentElement); $('[data-kvt-date]', b).textContent = dayAt(off(b)).getDate(); if (!off(b)) { b.classList.add('is-today'); b.setAttribute('aria-current', 'date'); } });
		const out = k => $('[data-kvt-' + k + ']', hero), box = $('.kvt', hero), van = $('.kvt__van', hero);
		const state = (o, st) => {
			const d = dayAt(o);
			if (!st) return [o ? short(d) : 'Resting tonight', false];
			if (o) return [(o === 1 ? 'Tomorrow, ' : short(d) + ', ') + span(st.from, st.to), false];
			const n = now.getHours() * 60 + now.getMinutes(), a = mins(st.from), z = mins(st.to) || 1440;
			if (n < a) { const w = a - n; return ['Rolling up in ' + (w >= 60 ? Math.floor(w / 60) + ' hr ' : '') + (w % 60 ? w % 60 + ' min' : ''), false]; }
			return n < z ? ['Serving now until ' + t12(st.to), true] : ['Packed up for tonight', false];
		};
		const choose = b => {
			const st = stopOn(+b.dataset.day), x = state(off(b), st);
			signs.forEach(q => q.setAttribute('aria-pressed', String(q === b)));
			out('state').textContent = x[0]; box.classList.toggle('is-live', x[1]);
			out('name').textContent = st ? st.p.name : 'Van’s resting';
			out('near').textContent = st ? st.p.near : 'Back at the yard for a clean.';
			const li = b.parentElement;
			van.style.setProperty('--x', (li.offsetLeft + li.offsetWidth / 2) + 'px');
			if (li.parentElement.scrollWidth > li.parentElement.clientWidth) li.parentElement.scrollTo({ left: li.offsetLeft - 16, behavior: calm.matches ? 'auto' : 'smooth' });
		};
		let on = signs[Math.min(next, 6)];
		signs.forEach(b => b.addEventListener('click', () => { on = b; choose(b); }));
		choose(on);
		addEventListener('resize', () => choose(on));

		/* Tracker: a pretend trip from the yard to your stop, then the alert a customer would get. */
		const dlg = $('.kvn');
		if (dlg && dlg.showModal) {
			const map = rider(dlg), pick = $('#kvn-stop'), eta = $('[data-kvn-eta]', dlg), what = $('[data-kvn-line]', dlg), ping = $('.kvn__ping', dlg);
			const wait = () => { map.stop(); map.place(map.len.yard || 0); eta.textContent = 'At the yard'; what.textContent = 'Loading up the van'; ping.hidden = true; };
			const pins = () => $$('.kf__pin', dlg).forEach(p => p.classList.toggle('is-on', p.dataset.pin === pick.value));
			$$('[data-kvn-open]').forEach(b => b.addEventListener('click', () => { const st = stopOn(+on.dataset.day); if (st) pick.value = st.key; pins(); wait(); dlg.showModal(); }));
			$('[data-kvn-close]', dlg).addEventListener('click', () => dlg.close());
			dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
			dlg.addEventListener('close', () => map.stop());
			pick.addEventListener('change', () => { pins(); wait(); });
			$('form', dlg).addEventListener('submit', e => {
				e.preventDefault(); wait();
				const p = D.places[pick.value], total = 14; let told = false, last = -1;
				const say = (a, b) => { eta.textContent = a; what.textContent = b; };
				const buzz = t => { ping.hidden = true; void ping.offsetWidth; $('[data-kvn-ping]', ping).textContent = t; ping.hidden = false; };
				map.drive(map.len[pick.value], 9000, k => {
					const left = Math.ceil((1 - k) * total);
					if (left !== last && k < 1) { last = left; if (left % 3 === 0 || left <= 5) say(left + ' min away', 'On the road to ' + p.name); }
					if (!told && left <= 5 && k < 1) { told = true; buzz('Five minutes away from ' + p.name + '. Get your shoes on.'); }
					if (k === 1) { say('We’re here', p.name + ', ' + p.near.charAt(0).toLowerCase() + p.near.slice(1)); buzz('Parked up at ' + p.name + '. The griddle’s hot.'); }
				});
			});
		}
	}

	/* Hero: shutter down, drive on under a new sky, shutter up with the next dish. */
	if (hero) {
		const food = $$('.kv__food', hero), boards = $$('.kv__board', hero), picks = $$('.kv__pick', hero), next = $('.kv__next', hero);
		let cur = 0, busy = false;
		const show = n => {
			cur = n;
			food.forEach((f, i) => { f.classList.toggle('is-on', i === n); f.inert = i !== n; });
			boards.forEach((b, i) => { b.classList.toggle('is-on', i === n); b.inert = i !== n; const t = $('.kv__tag', b); if (t) t.tabIndex = i === n ? 0 : -1; });
		};
		const sky = n => { hero.style.setProperty('--sky-a', picks[n].dataset.a); hero.style.setProperty('--sky-b', picks[n].dataset.b); };
		const go = n => {
			if (busy || n === cur || !food[n]) return;
			picks.forEach((p, i) => p.setAttribute('aria-pressed', String(i === n)));
			hero.classList.remove('is-intro');
			if (calm.matches) { show(n); sky(n); return; }
			busy = true;
			hero.classList.add('is-closing');
			setTimeout(() => { hero.classList.add('is-driving'); sky(n); }, 380);
			setTimeout(() => { show(n); hero.classList.remove('is-driving'); }, 1500);
			setTimeout(() => hero.classList.remove('is-closing'), 1600);
			setTimeout(() => { busy = false; }, 2150);
		};
		picks.forEach((p, i) => p.addEventListener('click', () => go(i)));
		if (next) next.addEventListener('click', () => go((cur + 1) % food.length));
	}

	/* Find the van: pick a day, the van drives along the route to that stop. */
	const kf = $('.kf');
	if (kf && D) {
		const btns = $$('.kf__day', kf), out = k => $('[data-kf-' + k + ']', kf), order = $('.kf__order', kf), rest = $('.kf__resting', kf);
		const { len, place, drive } = rider(kf);
		const pick = (i, moveIt) => {
			const s = stopOn(i), off = (i - dow + 7) % 7, d = new Date(today); d.setDate(d.getDate() + off);
			btns.forEach((b, j) => b.setAttribute('aria-pressed', String(j === i)));
			out('when').textContent = (off === 0 ? 'Today, ' : off === 1 ? 'Tomorrow, ' : '') + short(d);
			out('name').textContent = s ? s.p.name : 'Van’s resting';
			out('near').textContent = s ? s.p.near : 'Back at the yard for a clean and a rest.';
			out('time').textContent = s ? span(s.from, s.to) : 'No van tonight';
			order.hidden = !s; rest.hidden = !!s;
			kf.classList.toggle('is-resting', !s);
			$$('.kf__pin', kf).forEach(p => p.classList.toggle('is-on', !!s && p.dataset.pin === s.key));
			if (moveIt) drive(s ? len[s.key] : (len.yard || 0)); else place(s ? len[s.key] : (len.yard || 0));
		};
		btns.forEach((b, i) => {
			if (i === dow) { b.classList.add('is-today'); b.insertAdjacentHTML('beforeend', '<em>Today</em>'); }
			b.addEventListener('click', () => pick(i, true));
		});
		pick(dow, false);
		/* First time the map scrolls into view, the van drives out of the yard to tonight's stop. */
		if ('IntersectionObserver' in window && !calm.matches) {
			const s = stopOn(dow);
			if (s) { place(len.yard || 0); const io = new IntersectionObserver(es => { if (es[0].isIntersecting) { io.disconnect(); drive(len[s.key]); } }, { threshold: .5 }); io.observe($('.kf__map', kf)); }
		}
	}

	/* Pop-up stops: the next date for each rule, soonest first. */
	const kp = $('.kp');
	if (kp && D) {
		const nth = (y, m, day, n) => {
			if (n > 0) { const f = new Date(y, m, 1), add = (day - (f.getDay() + 6) % 7 + 7) % 7; return new Date(y, m, 1 + add + (n - 1) * 7); }
			const l = new Date(y, m + 1, 0), back = ((l.getDay() + 6) % 7 - day + 7) % 7; return new Date(y, m + 1, -back);
		};
		const list = $('.kp__list', kp), items = $$('.kp__item', kp).map(li => {
			const r = D.popups[+li.dataset.i]; let d = null;
			for (let k = 0; k < 3 && r; k++) { const c = nth(today.getFullYear(), today.getMonth() + k, +r.day, +r.nth); if (c >= today && c.getMonth() === (today.getMonth() + k) % 12) { d = c; break; } }
			if (d) {
				const off = Math.round((d - today) / 864e5);
				$('[data-kp-day]', li).textContent = off === 0 ? 'Today' : off === 1 ? 'Tomorrow' : DAYS[(d.getDay() + 6) % 7].slice(0, 3);
				$('[data-kp-date]', li).textContent = d.getDate() + ' ' + MON[d.getMonth()];
			}
			return { li, t: d ? +d : Infinity };
		});
		items.sort((a, b) => a.t - b.t).forEach(x => list.append(x.li));
	}

	/* Burger: layers drop on as you scroll; add or take away with the buttons. */
	const kb = $('.kb');
	if (kb) {
		const base = +kb.dataset.base || 0, rows = $$('.kb__row', kb), total = $('[data-kb-total]', kb);
		const layer = k => $('.kb__l[data-l="' + k + '"]', kb);
		const money = p => '£' + (p / 100).toFixed(2);
		const sum = () => { total.textContent = money(rows.reduce((t, r) => t + (+r.dataset.p) * (+r.dataset.n), base)); };
		rows.forEach(r => {
			const out = $('output', r), btn = $$('.kb__btn', r);
			const set = n => {
				const max = +r.dataset.max; n = Math.max(0, Math.min(max, n)); r.dataset.n = n;
				if (out) out.textContent = n;
				btn.forEach(b => { b.disabled = (+b.dataset.d < 0 && n === 0) || (+b.dataset.d > 0 && n === max); });
				const l = layer(r.dataset.l); if (l) { l.classList.toggle('is-off', n === 0); l.classList.toggle('is-two', n === 2); }
				sum();
			};
			btn.forEach(b => b.addEventListener('click', () => set(+r.dataset.n + (+b.dataset.d))));
			if (btn.length) set(+r.dataset.n);
		});
		if (!calm.matches) {
			const ls = $$('.kb__l', kb).reverse(), art = $('.kb__stack', kb);
			let got = 0, tick = 0;
			kb.classList.add('kb--drop');
			const run = () => {
				tick = 0;
				const r = art.getBoundingClientRect(), p = (innerHeight * .92 - r.top) / (r.height + innerHeight * .25);
				const n = Math.max(got, Math.min(ls.length, Math.ceil(p * ls.length)));
				for (let i = got; i < n; i++) ls[i].classList.add('is-in');
				got = n;
				if (got >= ls.length) removeEventListener('scroll', on);
			};
			const on = () => { if (!tick) tick = requestAnimationFrame(run); };
			addEventListener('scroll', on, { passive: true });
			run();
		}
	}

	/* Theme nights: light tonight's flag. */
	$$('.kn__flag').forEach(f => { if (+f.dataset.day === dow) { f.classList.add('is-now'); const s = $('.kn__now', f); if (s) s.hidden = false; } });

	/* Demo forms: never send anything, just say so on the page. */
	$$('.kv-demo').forEach(f => {
		if (f.tagName === 'FORM') f.addEventListener('submit', e => e.preventDefault());
		const go = $('.kv-demo__go', f), msg = $('.kv-demo__msg', f);
		if (go && msg) go.addEventListener('click', () => { msg.hidden = false; msg.textContent = msg.textContent; });
	});
	const card = $('[data-kc-v]');
	$$('.kc__amt').forEach((b, i, all) => b.addEventListener('click', () => { all.forEach(x => x.setAttribute('aria-pressed', String(x === b))); if (card) card.textContent = b.dataset.v; }));
})();
