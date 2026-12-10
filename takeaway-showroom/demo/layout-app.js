/* App-style layout for the Takeaway OS demo storefront (10 December 2026).
   A second home screen that looks like a phone ordering app: greeting and wordmark, search pill,
   promo card, round category chips, product cards, an offer banner and a floating tab bar.
   It reads the same shop record as the normal site (window.TS_APP from app.js and the brand
   sheet in state.site) and only changes how the home page is drawn. Switch it on from the
   Preview bar, or with ?layout=app in the address. The choice lasts for this browser session. */
(() => {
	'use strict';
	const KEY = 'tsu-layout';
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	try { const q = new URLSearchParams(location.search).get('layout'); if (q === 'app' || q === 'site') sessionStorage.setItem(KEY, q); } catch (e) { /* ignore */ }
	const on = () => { try { return sessionStorage.getItem(KEY) === 'app'; } catch (e) { return false; } };
	const A = () => window.TS_APP;
	const S = () => A().state.site[A().state.preset];
	const esc = s => A().esc(s);
	const icon = n => A().icon(n);
	const TAB_VIEWS = ['home', 'menu', 'account', 'about', 'contact', 'blog', 'legal'];
	let pick = 'all';

	/* ---------- Small helpers ---------- */
	// Menu photos have a transparent cut-out twin (name-cut.webp): use it so dishes sit on any surface uncropped.
	const cut = n => /^[\w-]+$/.test(n || '') && !/-cut$/.test(n) ? n + '-cut' : n;
	const pic = (name, alt = '', eager = false) => (name = cut(name)) ? '<img src="' + esc(A().srcOf(name)) + '" alt="' + esc(alt) + '"' + (eager ? ' fetchpriority="high"' : ' loading="lazy"') + ' decoding="async">' : '';
	const initial = text => '<span class="al-ini" aria-hidden="true">' + esc(String(text || '?').trim().slice(0, 1)) + '</span>';
	const firstSentence = t => { const m = String(t || '').match(/^.*?[.!?](\s|$)/); return (m ? m[0] : String(t || '')).trim(); };
	const greet = () => { const h = new Date().getHours(); return h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening'; };
	const dark = () => /^(night|dark)$/.test(S().brand.mood || '');
	// Shipped demo wordmarks come in a normal and a reversed (-light) cut; pick the one for this surface.
	const logoSrc = () => { const l = S().brand.logo; if (!l) return ''; return dark() && /brand-logos-\d+\/[a-z]+\.webp/.test(l) ? l.replace(/(\.webp)/, '-light$1') : l; };
	const wordmark = cls => { const b = S().brand, src = logoSrc(); return '<a class="al-mark ' + cls + '" href="#/" aria-label="' + esc(b.name) + ' home">' + (src ? '<img src="' + esc(src) + '" alt="">' : '<span class="al-mark__name">' + esc(b.name) + '</span>') + '</a>'; };
	const withImg = list => list.filter(i => i && i.img);

	/* ---------- Data drawn from the shop ---------- */
	const slides = () => {
		const sh = A().shop(), h = S().home || {}, out = [], seen = new Set();
		(h.rotator || []).forEach((r, k) => { const it = A().item(r.id); if (!it || seen.has(it.id)) return; seen.add(it.id); out.push({ it, img: k === 0 && h.hero ? h.hero : it.img }); });
		withImg((sh.popular || []).map(A().item)).forEach(it => { if (out.length < 4 && !seen.has(it.id)) { seen.add(it.id); out.push({ it, img: it.img }); } });
		if (!out.length && h.hero) out.push({ it: null, img: h.hero });
		return out.slice(0, 4).filter(s => s.img);
	};
	const cats = () => A().shop().categories.map(([id, label]) => {
		const list = A().shop().items.filter(i => i.cat === id);
		return { id, label, list, img: (withImg(list)[0] || {}).img };
	}).filter(c => c.list.length);
	const picks = () => {
		const sh = A().shop();
		if (pick !== 'all') return sh.items.filter(i => i.cat === pick);
		const pop = (sh.popular || []).map(A().item).filter(Boolean), rest = withImg(sh.items).filter(i => !pop.includes(i));
		return [...pop, ...rest].slice(0, 8);
	};
	const badge = it => {
		if (it.sold) return ['Sold out', 'is-sold'];
		if (it.tag && /best|favourite|signature|famous|classic/i.test(it.tag)) return [it.tag, 'is-best'];
		if (it.tag) return [it.tag, 'is-tag'];
		if ((A().shop().popular || []).includes(it.id)) return ['Popular', 'is-pop'];
		return null;
	};
	const optionLine = it => it.choice ? it.choice[0] : it.extras && it.extras.length ? 'Add extras' : '';
	const offer = () => {
		const pr = S().promo || {};
		if (!pr.on || !pr.text) return null;
		const pct = String(pr.text).match(/(\d{1,2})\s?%/), free = /\bfree\b/i.test(pr.text);
		return { text: pr.text, code: pr.code, link: pr.link || '#/menu', cta: pr.cta || 'Order now', big: pct ? pct[1] + '%' : free ? 'Free' : 'Deal', small: pct ? 'off' : free ? 'treat' : 'today' };
	};

	/* ---------- Pieces ---------- */
	const card = it => {
		const b = badge(it), F = A().favs(), fav = F.has(it.id), opt = optionLine(it);
		return '<article class="al-card' + (it.sold ? ' is-sold' : '') + '">' +
			(b ? '<span class="al-badge ' + b[1] + '">' + esc(b[0]) + '</span>' : '') +
			'<button type="button" class="fav al-fav" data-action="fav" data-id="' + esc(it.id) + '" aria-pressed="' + fav + '" aria-label="Save ' + esc(it.name) + '">' + icon('heart') + '</button>' +
			'<button type="button" class="al-card__open" data-action="item" data-id="' + esc(it.id) + '" aria-label="' + esc(it.name) + ', see details">' +
				'<span class="al-card__ph">' + (it.img ? pic(it.img, it.name) : initial(it.name)) + '</span>' +
				'<span class="al-card__name">' + esc(it.name) + '</span>' +
				'<span class="al-card__desc">' + esc(it.desc || '') + '</span>' +
				(opt ? '<span class="al-card__opt">' + esc(opt) + '</span>' : '') +
			'</button>' +
			'<div class="al-card__foot"><span class="al-card__price">' + A().money(it.price) + '</span>' +
				'<button type="button" class="al-plus item__add" data-action="item" data-id="' + esc(it.id) + '" aria-label="Add ' + esc(it.name) + '"' + (it.sold ? ' disabled' : '') + '>' + icon('plus') + '</button></div>' +
			'</article>';
	};
	const picksHTML = () => { const list = picks(); return list.length ? list.map(card).join('') : '<p class="al-empty">Nothing here yet.</p>'; };
	const picksTitle = () => pick === 'all' ? 'Popular picks' : (cats().find(c => c.id === pick) || {}).label || 'Popular picks';
	const chip = (id, label, img) => '<button type="button" class="al-chip" data-al="chip" data-cat="' + esc(id) + '" aria-pressed="' + (pick === id) + '">' +
		'<span class="al-chip__ph">' + (img ? pic(img, '') : initial(label)) + '</span><span class="al-chip__label">' + esc(label) + '</span></button>';
	const tabs = cls => {
		const v = A().route().view, n = A().count();
		const t = (href, ic, label, cur, extra = '') => '<a class="al-tab" href="' + href + '"' + (cur ? ' aria-current="page"' : '') + extra + '>' + icon(ic) + '<span>' + label + '</span></a>';
		return '<nav class="al-tabs ' + cls + '" aria-label="App">' +
			t('#/', 'home', 'Home', v === 'home') +
			t('#/menu', 'menu', 'Menu', v === 'menu') +
			'<button type="button" class="al-order" data-al="order" aria-label="Order, ' + n + ' item' + (n === 1 ? '' : 's') + ' in your bag">' + icon('bag') + '<span>Order</span><b class="al-order__n" data-bag-count data-zero="' + (n === 0) + '">' + n + '</b></button>' +
			t('#/', 'gift', 'Offers', false, ' data-al="offers"') +
			t('#/account', 'user', 'Profile', v === 'account') +
			'</nav>';
	};

	/* ---------- Home screen ---------- */
	const home = () => {
		const sh = A().shop(), b = S().brand, biz = S().biz || {}, h = S().home || {}, sl = slides(), of = offer(), st = A().state;
		const who = st.user && st.user.signed && st.user.first ? ', ' + st.user.first : '';
		const g = biz.google || {};
		const lede = firstSentence(sh.lede || h.lede);
		const ofImg = (withImg((sh.popular || []).map(A().item))[1] || withImg(sh.items)[0] || {}).img;
		pick = pick !== 'all' && !sh.items.some(i => i.cat === pick) ? 'all' : pick;
		queueMicrotask(start);
		return '<div class="al" data-dark="' + dark() + '">' +
			'<header class="al-head">' +
				'<div class="al-hi"><p class="al-hi__greet">' + esc(greet() + who) + '</p>' + wordmark('al-hi__mark') +
					'<p class="al-hi__line">' + esc(sh.hours || '') + (sh.town ? ' · ' + esc(sh.town) : '') + (g.rating ? ' · <span class="al-rate">' + icon('star') + esc(g.rating) + '</span>' : '') + '</p></div>' +
				tabs('al-tabs--top') +
				'<div class="al-head__btns">' +
					'<button type="button" class="al-round" data-al="updates" aria-label="Order updates"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 2h-15l1.5-2ZM10 20.5a2.2 2.2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/></svg></button>' +
					'<button type="button" class="al-round" data-action="open-bag" aria-label="Open bag">' + icon('bag') + '<b class="al-round__n" data-bag-count data-zero="' + (A().count() === 0) + '">' + A().count() + '</b></button>' +
				'</div>' +
				'<form class="al-search" role="search" data-al="search"><label>' + icon('search') + '<span class="sr">Search the menu</span><input type="search" name="q" placeholder="Search ' + esc(/[’']s$/.test(b.name) ? b.name : b.name + '’s') + ' menu" autocomplete="off"></label>' +
					'<a class="al-round al-filter" href="#/menu" aria-label="Browse and filter the full menu"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><circle cx="16" cy="7" r="2.2" fill="none" stroke="currentColor" stroke-width="1.9"/><circle cx="10" cy="17" r="2.2" fill="none" stroke="currentColor" stroke-width="1.9"/></svg></a></form>' +
			'</header>' +
			'<section class="al-hero" aria-roledescription="carousel" aria-label="Featured dishes">' +
				'<div class="al-hero__copy">' +
					'<p class="al-hero__kicker">' + esc((biz.cuisine || [])[0] || 'Order direct') + (biz.since ? ' · since ' + esc(biz.since) : '') + '</p>' +
					'<h1 class="al-hero__title" data-edit="home.title">' + esc(h.title || sh.lede || b.name) + '</h1>' +
					'<p class="al-hero__lede">' + esc(lede) + '</p>' +
				'</div>' +
				'<div class="al-hero__stage">' + sl.map((s, k) => '<figure class="al-slide' + (k ? '' : ' is-on') + '" role="group" aria-roledescription="slide" aria-label="' + (k + 1) + ' of ' + sl.length + '"' + (k ? ' aria-hidden="true"' : '') + '>' +
					pic(s.img, s.it ? s.it.name : b.name, k === 0) +
					(s.it ? '<figcaption class="al-slide__tag"><span>' + esc(s.it.name) + '</span><b>' + A().money(s.it.price) + '</b></figcaption>' : '') + '</figure>').join('') + '</div>' +
				'<div class="al-hero__act"><a class="al-hero__go" href="#/menu">Order now <span class="al-arrow" aria-hidden="true">' + icon('chev') + '</span></a>' +
				(sl.length > 1 ? '<div class="al-dots" role="group" aria-label="Choose a dish">' + sl.map((s, k) => '<button type="button" class="al-dot" data-al="dot" data-i="' + k + '" aria-label="Show ' + esc(s.it ? s.it.name : 'dish ' + (k + 1)) + '" aria-pressed="' + (k === 0) + '"></button>').join('') + '</div>' : '') + '</div>' +
			'</section>' +
			'<section class="al-sec" aria-labelledby="alCats"><h2 class="sr" id="alCats">Categories</h2><div class="al-chips">' +
				chip('all', 'All', h.hero || (sl[0] || {}).img) + cats().map(c => chip(c.id, c.label, c.img)).join('') +
			'</div></section>' +
			'<section class="al-sec" aria-labelledby="alPicks"><div class="al-sec__head"><h2 id="alPicks" class="al-h2">' + esc(picksTitle()) + '</h2><a class="al-more" href="#/menu">View all <span class="al-arrow" aria-hidden="true">' + icon('chev') + '</span></a></div>' +
				'<div class="al-row" id="alRow">' + picksHTML() + '</div></section>' +
			(of ? '<section class="al-offer" id="alOffer" aria-labelledby="alOfferT">' +
				'<div class="al-offer__copy"><p class="al-offer__kicker">Exclusive offer</p><h2 class="al-offer__title" id="alOfferT">' + esc(of.text) + '</h2>' +
					'<div class="al-offer__acts"><a class="al-offer__go" href="' + esc(of.link) + '">' + esc(of.cta) + ' <span class="al-arrow" aria-hidden="true">' + icon('chev') + '</span></a>' +
					(of.code ? '<button type="button" class="al-code" data-action="promo-copy" aria-label="Copy code ' + esc(of.code) + '">' + esc(of.code) + icon('link') + '</button>' : '') + '</div></div>' +
				(ofImg ? '<div class="al-offer__ph">' + pic(ofImg, '') + '</div>' : '') +
				'<p class="al-offer__badge" aria-hidden="true"><b>' + esc(of.big) + '</b><span>' + esc(of.small) + '</span></p>' +
			'</section>' : '') +
			'<p class="al-foot"><a href="#/about">About ' + esc(b.name) + '</a> · <a href="#/contact">Find us</a> · <a href="tel:' + esc(String(biz.phone || '').replace(/\s+/g, '')) + '">' + esc(biz.phone || '') + '</a></p>' +
			'</div>';
	};

	/* ---------- Hero carousel ---------- */
	let timer = 0, at = 0;
	const go = i => {
		const sl = $$('.al-slide'); if (sl.length < 2) return;
		i = (i + sl.length) % sl.length;
		sl.forEach((x, k) => { x.classList.toggle('is-on', k === i); x.setAttribute('aria-hidden', String(k !== i)); });
		$$('.al-dot').forEach((x, k) => x.setAttribute('aria-pressed', String(k === i)));
		at = performance.now();
	};
	const paused = () => { const h = $('.al-hero'); return !h || reduce || document.hidden || document.body.classList.contains('is-editing') || h.matches(':hover') || h.contains(document.activeElement); };
	function start() {
		at = performance.now();
		if (!timer && !reduce) timer = setInterval(() => { if (!$('.al-hero')) return; if (paused()) { at += 400; return; } if (performance.now() - at > 5200) { const sl = $$('.al-slide'); go(sl.findIndex(x => x.classList.contains('is-on')) + 1); } }, 400);
	}

	/* ---------- Bottom tab bar (phones and tablets), kept in step with every render ---------- */
	const paintBar = () => {
		let bar = $('#alBar');
		const show = on() && TAB_VIEWS.includes(A().route().view);
		if (!show) { if (bar) bar.hidden = true; return; }
		if (!bar) { bar = document.createElement('div'); bar.id = 'alBar'; bar.className = 'al-bar'; document.body.appendChild(bar); }
		bar.hidden = false; bar.innerHTML = tabs('al-tabs--bar');
	};
	const paintToggle = () => {
		const demo = $('.demo'); if (!demo) return;
		let b = $('.demo__layout', demo);
		if (!b) {
			b = document.createElement('button'); b.type = 'button'; b.className = 'demo__layout'; b.dataset.al = 'layout';
			b.innerHTML = '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="3" width="10" height="18" rx="2.6" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M11 18h2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><span>App layout</span>';
			const ref = $('.demo__edit', demo); demo.insertBefore(b, ref || null);
		}
		b.setAttribute('aria-pressed', String(on()));
		b.setAttribute('aria-label', 'App layout');
	};
	const sync = r => {
		const isOn = on();
		document.body.classList.toggle('layout-app', isOn);
		document.body.classList.toggle('al-home', isOn && r.view === 'home');
		paintToggle();
		requestAnimationFrame(paintBar);
	};

	/* ---------- Events ---------- */
	document.addEventListener('click', e => {
		const a = e.target.closest && e.target.closest('[data-al]'); if (!a || !window.TS_APP) return;
		switch (a.dataset.al) {
			case 'layout': {
				const next = on() ? 'site' : 'app';
				try { sessionStorage.setItem(KEY, next); } catch (er) { /* ignore */ }
				if (next === 'app' && location.hash && location.hash !== '#/') location.hash = '#/'; else A().render();
				scrollTo(0, 0);
				A().toast(next === 'app' ? 'App layout on' : 'Website layout on');
				break;
			}
			case 'chip': {
				pick = a.dataset.cat;
				$$('.al-chip').forEach(c => c.setAttribute('aria-pressed', String(c === a)));
				const row = $('#alRow'); if (row) { row.innerHTML = picksHTML(); row.scrollLeft = 0; }
				const t = $('#alPicks'); if (t) t.textContent = picksTitle();
				break;
			}
			case 'dot': go(+a.dataset.i); break;
			case 'order': if (A().count()) { const b = $('[data-action="open-bag"]'); if (b) b.click(); } else location.hash = '#/menu'; break;
			case 'offers': {
				e.preventDefault();
				const t = () => { const o = $('#alOffer'); if (o) o.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' }); else A().toast('No offers running right now'); };
				if (A().route().view !== 'home') { location.hash = '#/'; setTimeout(t, 120); } else t();
				break;
			}
			case 'updates': A().toast('Your order updates will show here'); break;
		}
	});
	document.addEventListener('submit', e => {
		const f = e.target.closest && e.target.closest('[data-al="search"]'); if (!f) return;
		e.preventDefault();
		A().state.query = (f.q.value || '').trim();
		location.hash = '#/menu';
	});

	window.TSAppLayout = {
		on,
		wants: r => { sync(r); return on() && r.view === 'home'; },
		home,
	};
})();
