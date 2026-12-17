/* Owner view: a look at the Takeaway OS back office for the shop on screen.
   Everything here is made-up demo data built in the browser. Nothing is sent or saved:
   closing the view or reloading the page starts it again. Also adds the
   Customer / Owner / Edit switch to the Preview bar. */
(() => {
	'use strict';
	const D = () => window.TS_DEMO;
	const bar = document.querySelector('.demo');
	const editBtn = document.querySelector('.demo__edit');
	if (!bar || !editBtn) return;

	const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const money = p => (D() && D().money ? D().money(p) : '£' + (p / 100).toFixed(2));
	const rng = seed => { let h = 2166136261; for (const c of String(seed)) h = Math.imul(h ^ c.charCodeAt(0), 16777619); return () => { h += 0x6D2B79F5; let t = h; t = Math.imul(t ^ (t >>> 15), t | 1); t ^= t + Math.imul(t ^ (t >>> 7), t | 61); return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; };
	const pick = (r, a) => a[Math.floor(r() * a.length)];
	const icon = id => '<svg class="i" aria-hidden="true"><use href="#' + id + '"/></svg>';

	const FIRST = ['Amira', 'Ben', 'Chloe', 'Dev', 'Ella', 'Finn', 'Grace', 'Harvey', 'Isla', 'Jamal', 'Kai', 'Leah', 'Marcus', 'Nia', 'Owen', 'Priya', 'Rory', 'Sofia', 'Tom', 'Yusuf', 'Zara', 'Callum', 'Maya', 'Ollie'];
	const LAST = ['Ahmed', 'Brooks', 'Clarke', 'Daly', 'Evans', 'Fraser', 'Green', 'Hughes', 'Iqbal', 'Jones', 'Khan', 'Lewis', 'Morgan', 'Nolan', 'Owusu', 'Patel', 'Reid', 'Shah', 'Turner', 'Walsh'];
	const STAGES = [['new', 'New'], ['cooking', 'Cooking'], ['ready', 'Ready'], ['done', 'Done']];

	/* ---------- Demo data for the current shop ---------- */
	let data = null;
	const build = () => {
		const d = D(); if (!d) return null;
		const key = d.preset(), shop = d.shop(), content = (window.TS_CONTENT || {})[key] || {};
		const r = rng('owner-' + key);
		const items = shop.items || [];
		const cats = (shop.categories || shop.cats || []).reduce((m, c) => { m[c[0]] = c[1]; return m; }, {});
		const prefix = shop.prefix || 'TO';
		const zones = String((content.biz && content.biz.zones) || shop.area || '').split(/,\s*/).filter(Boolean);
		const person = () => { const f = pick(r, FIRST), l = pick(r, LAST); return { name: f + ' ' + l, first: f, email: (f + '.' + l).toLowerCase() + '@example.test' }; };
		const lines = () => { const n = 1 + Math.floor(r() * 3), out = []; for (let i = 0; i < n; i++) { const it = pick(r, items); if (it) out.push({ name: it.name, qty: 1 + Math.floor(r() * 2), price: it.price }); } return out; };
		const total = ls => ls.reduce((s, l) => s + l.qty * l.price, 0);
		let no = 1040 + Math.floor(r() * 30);
		const order = stage => { const ls = lines(), p = person(), delivery = r() > 0.45; return { no: prefix + '-' + (no++), who: p.name, mode: delivery ? 'Delivery' : 'Collection', zone: delivery ? pick(r, zones.length ? zones : ['Local']) : '', lines: ls, total: total(ls) + (delivery ? (shop.fee || 250) : 0), mins: 2 + Math.floor(r() * 25), stage, paid: r() > 0.25 ? 'Card' : 'Cash', note: r() > 0.8 ? pick(r, ['No onions please', 'Ring the bell, baby asleep', 'Extra napkins', 'Allergy: nuts, please take care']) : '' }; };
		const orders = ['new', 'new', 'cooking', 'cooking', 'ready', 'done', 'done'].map(order);
		const customers = Array.from({ length: 14 }, (_, i) => {
			const p = person(), count = 1 + Math.floor(r() * 30), last = Math.floor(r() * 70);
			const seg = count >= 12 ? 'Regular' : last > 40 ? 'Lapsed' : count <= 2 ? 'New' : 'Occasional';
			return { id: i, ...p, orders: count, spend: count * (1400 + Math.floor(r() * 1600)), last, points: count * 25 + Math.floor(r() * 40), offers: r() > 0.35, seg, fav: (pick(r, items) || {}).name || '' };
		}).sort((a, b) => b.spend - a.spend);
		const week = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((day, i) => ({ day, v: Math.round((i >= 4 ? 900 : 380) * (0.7 + r() * 0.6)) * 100 }));
		const best = items.slice().sort(() => r() - 0.5).slice(0, 5).map((it, i) => ({ name: it.name, n: 60 - i * 9 - Math.floor(r() * 6) }));
		return { key, shop, content, cats, zones, orders, customers, week, best, order, soldOut: new Set(), paused: false, prep: (shop.pickup && shop.pickup[0]) || 15, tab: 'orders', seg: 'All', q: '', sel: null, compose: null };
	};

	/* ---------- Shell ---------- */
	const root = document.createElement('div');
	root.className = 'ow'; root.id = 'ownerView'; root.hidden = true;
	root.setAttribute('role', 'dialog'); root.setAttribute('aria-modal', 'true'); root.setAttribute('aria-label', 'Owner view: the shop back office');
	document.body.appendChild(root);

	const TABS = [['orders', 'Orders', 'i-receipt'], ['menu', 'Menu', 'i-menu'], ['customers', 'Customers', 'i-user'], ['reports', 'Reports', 'i-star'], ['settings', 'Settings', 'i-clock']];
	// Text on the brand colour: white or near-black, whichever has more contrast.
	const onBrand = () => { const h = brand().replace('#', ''); const f = h.length === 3 ? h.split('').map(c => c + c).join('') : h; const [r, g, b] = [0, 2, 4].map(i => { const v = parseInt(f.slice(i, i + 2), 16) / 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); const L = 0.2126 * r + 0.7152 * g + 0.0722 * b; return (1.05 / (L + 0.05)) >= ((L + 0.05) / 0.0587) ? '#fff' : '#17171c'; };
	const brand = () => { const c = data && data.content.brand; return (c && c.brand) || '#ff6a13'; };
	// Shipped wordmarks have a light version for the dark sidebar; an uploaded logo sits on a white chip instead.
	const logo = () => { const m = document.querySelector('.brand__mark img'); if (!m) return { src: '' }; const src = m.getAttribute('src') || ''; return /brand-logos-\d+\/[a-z]+(-light|-mono)?\.webp/.test(src) ? { src: src.replace(/(-light|-mono)?\.webp/, '-light.webp') } : { src, chip: true }; };

	const shell = body => {
		const s = data.shop;
		return '<div class="ow__frame" style="--ow-brand:' + esc(brand()) + ';--ow-on:' + onBrand() + '">' +
			'<aside class="ow__side"><div class="ow__shop">' + ((l => l.src ? '<img src="' + esc(l.src) + '" alt=""' + (l.chip ? ' class="is-chip"' : '') + '>' : '')(logo())) + '<b>' + esc(s.name) + '</b><span>Takeaway OS</span></div>' +
			'<nav class="ow__tabs" aria-label="Back office">' + TABS.map(([k, l, ic]) => '<button type="button" data-ow="tab" data-tab="' + k + '"' + (data.tab === k ? ' aria-current="page"' : '') + '>' + icon(ic) + '<span>' + l + '</span></button>').join('') + '</nav>' +
			'<p class="ow__demo">Demo data. Nothing you do here is sent or saved.</p></aside>' +
			'<div class="ow__main"><header class="ow__top"><div><h2 class="ow__h">' + esc(TABS.find(t => t[0] === data.tab)[1]) + '</h2><span class="ow__sub">' + esc(s.name) + (s.town ? ' · ' + esc(s.town) : '') + '</span></div>' +
			'<div class="ow__topact"><button type="button" class="ow__pause' + (data.paused ? ' is-on' : '') + '" data-ow="pause" aria-pressed="' + data.paused + '"><i aria-hidden="true"></i>' + (data.paused ? 'Orders paused' : 'Taking orders') + '</button>' +
			'<button type="button" class="ow__close" data-ow="close" aria-label="Back to the website">' + icon('i-close') + '<span>Back to the website</span></button></div></header>' +
			(data.paused ? '<p class="ow__banner">New online orders are paused. Customers see "Back soon" on the website.</p>' : '') +
			'<div class="ow__body">' + body + '</div></div></div><div class="ow__toast" role="status" aria-live="polite"></div>';
	};

	/* ---------- Tabs ---------- */
	const orderCard = o => {
		const next = { new: 'Accept', cooking: 'Mark ready', ready: o.mode === 'Delivery' ? 'Out for delivery' : 'Collected' }[o.stage];
		return '<article class="ow__order"><div class="ow__orow"><b>' + esc(o.no) + '</b><span class="ow__mode ow__mode--' + (o.mode === 'Delivery' ? 'del' : 'col') + '">' + esc(o.mode) + (o.zone ? ' · ' + esc(o.zone) : '') + '</span></div>' +
			'<p class="ow__who">' + esc(o.who) + ' <span>' + (o.stage === 'done' ? 'done' : o.mins + ' min ago') + '</span></p>' +
			'<ul class="ow__lines">' + o.lines.map(l => '<li><span>' + l.qty + '×</span> ' + esc(l.name) + '</li>').join('') + '</ul>' +
			(o.note ? '<p class="ow__note">' + esc(o.note) + '</p>' : '') +
			'<div class="ow__orow"><span class="ow__tot">' + money(o.total) + ' <small>' + esc(o.paid) + '</small></span>' + (next ? '<button type="button" class="ow__btn" data-ow="advance" data-no="' + esc(o.no) + '">' + next + '</button>' : '') + '</div></article>';
	};
	const viewOrders = () => {
		const live = data.orders.filter(o => o.stage !== 'done');
		const takings = data.orders.reduce((s, o) => s + o.total, 0);
		return '<div class="ow__kpis">' + [['Live orders', live.length], ['Taken today', money(takings + 41200)], ['Prep time', data.prep + ' min'], ['Delivery zones', data.zones.length || 1]].map(([l, v]) => '<div class="ow__kpi"><span>' + l + '</span><b>' + v + '</b></div>').join('') + '</div>' +
			'<div class="ow__board">' + STAGES.map(([k, l]) => { const list = data.orders.filter(o => o.stage === k); return '<section class="ow__col ow__col--' + k + '" aria-label="' + l + ' orders"><h3>' + l + ' <span>' + list.length + '</span></h3>' + (list.length ? list.map(orderCard).join('') : '<p class="ow__empty">Nothing here</p>') + '</section>'; }).join('') + '</div>' +
			'<p class="ow__hint">A new demo order arrives every so often. Orders you place on the website in this visit show up here too.</p>';
	};
	const viewMenu = () => {
		const groups = {};
		(data.shop.items || []).forEach(it => { (groups[it.cat] = groups[it.cat] || []).push(it); });
		return '<p class="ow__lede">Mark dishes as sold out and they disappear from ordering until you switch them back.</p>' + Object.entries(groups).map(([cat, list]) => '<section class="ow__card"><h3>' + esc(data.cats[cat] || cat) + '</h3><ul class="ow__menu">' + list.map(it => {
			const off = data.soldOut.has(it.id), src = D().img(it.img);
			return '<li class="' + (off ? 'is-off' : '') + '">' + (src ? '<img src="' + esc(src) + '" alt="" loading="lazy">' : '<span class="ow__ph"></span>') + '<div><b>' + esc(it.name) + '</b><span>' + money(it.price) + (it.tag ? ' · ' + esc(it.tag) : '') + '</span></div>' +
				'<label class="ow__switch"><input type="checkbox" data-ow="soldout" data-id="' + esc(it.id) + '"' + (off ? '' : ' checked') + '><span aria-hidden="true"></span><em>' + (off ? 'Sold out' : 'On sale') + '</em><span class="sr">' + esc(it.name) + ' on sale</span></label></li>';
		}).join('') + '</ul></section>').join('');
	};
	const SEGS = ['All', 'Regular', 'Occasional', 'New', 'Lapsed', 'Offers on'];
	const filtered = () => data.customers.filter(c => (data.seg === 'All' || (data.seg === 'Offers on' ? c.offers : c.seg === data.seg)) && (!data.q || (c.name + ' ' + c.email).toLowerCase().includes(data.q.toLowerCase())));
	const viewCustomers = () => {
		const list = filtered(), sel = data.customers.find(c => c.id === data.sel);
		return '<div class="ow__crmbar"><label class="ow__search">' + icon('i-search') + '<span class="sr">Search customers</span><input type="search" data-ow="search" value="' + esc(data.q) + '" placeholder="Search name or email" autocomplete="off"></label>' +
			'<div class="ow__chips" role="group" aria-label="Customer groups">' + SEGS.map(s => '<button type="button" data-ow="seg" data-seg="' + s + '" aria-pressed="' + (data.seg === s) + '">' + s + '</button>').join('') + '</div>' +
			'<button type="button" class="ow__btn" data-ow="compose">' + icon('i-mail') + 'Send an offer to ' + list.filter(c => c.offers).length + '</button></div>' +
			'<div class="ow__crm"><div class="ow__card ow__tablewrap"><table class="ow__table"><thead><tr><th scope="col">Customer</th><th scope="col">Group</th><th scope="col" class="n">Orders</th><th scope="col" class="n">Spent</th><th scope="col" class="n">Last order</th></tr></thead><tbody>' +
			(list.length ? list.map(c => '<tr' + (c.id === data.sel ? ' class="is-sel"' : '') + '><td><button type="button" class="ow__name" data-ow="pickc" data-id="' + c.id + '">' + esc(c.name) + '</button><span>' + esc(c.email) + '</span></td><td><span class="ow__seg ow__seg--' + c.seg.toLowerCase() + '">' + c.seg + '</span></td><td class="n">' + c.orders + '</td><td class="n">' + money(c.spend) + '</td><td class="n">' + (c.last === 0 ? 'Today' : c.last + ' days ago') + '</td></tr>').join('') : '<tr><td colspan="5" class="ow__empty">No customers match.</td></tr>') +
			'</tbody></table></div>' +
			(sel ? '<aside class="ow__card ow__person"><h3>' + esc(sel.name) + '</h3><p>' + esc(sel.email) + '</p><dl><div><dt>Orders</dt><dd>' + sel.orders + '</dd></div><div><dt>Spent</dt><dd>' + money(sel.spend) + '</dd></div><div><dt>Loyalty points</dt><dd>' + sel.points + '</dd></div><div><dt>Usual order</dt><dd>' + esc(sel.fav) + '</dd></div><div><dt>Offers by email</dt><dd>' + (sel.offers ? 'Yes' : 'No') + '</dd></div></dl>' +
				(sel.offers ? '<button type="button" class="ow__btn" data-ow="compose" data-one="' + sel.id + '">Send ' + esc(sel.first) + ' an offer</button>' : '<p class="ow__muted">' + esc(sel.first) + ' has not opted in to offers.</p>') + '</aside>' : '<aside class="ow__card ow__person ow__person--empty"><p>Pick a customer to see their orders, points and usual order.</p></aside>') + '</div>' +
			(data.compose ? composer() : '');
	};
	const composer = () => {
		const c = data.compose;
		return '<div class="ow__modal" role="dialog" aria-modal="true" aria-labelledby="owCompT"><div class="ow__card"><h3 id="owCompT">Send an offer</h3><p class="ow__muted">To ' + esc(c.to) + '</p>' +
			'<label class="ow__field"><span>Offer</span><select data-ow="offer"><option>10% off your next order</option><option>Free side with orders over ' + money(data.shop.min || 1200) + '</option><option>Double loyalty points this weekend</option></select></label>' +
			'<label class="ow__field"><span>Message</span><textarea rows="3" data-ow="msg">We miss you! Here is a little something for your next order from ' + esc(data.shop.name) + '.</textarea></label>' +
			'<div class="ow__orow"><button type="button" class="ow__ghost" data-ow="uncompose">Cancel</button><button type="button" class="ow__btn" data-ow="send">Send offer</button></div></div></div>';
	};
	const viewReports = () => {
		const max = Math.max(...data.week.map(w => w.v)), sum = data.week.reduce((s, w) => s + w.v, 0), orders = Math.round(sum / 2150);
		return '<div class="ow__kpis">' + [['Takings this week', money(sum)], ['Orders', orders], ['Average order', money(Math.round(sum / orders))], ['VAT estimate', money(Math.round(sum / 6))]].map(([l, v]) => '<div class="ow__kpi"><span>' + l + '</span><b>' + v + '</b></div>').join('') + '</div>' +
			'<div class="ow__grid2"><section class="ow__card"><h3>Takings by day</h3><div class="ow__chart" role="img" aria-label="Takings by day: ' + data.week.map(w => w.day + ' ' + money(w.v)).join(', ') + '">' + data.week.map(w => '<div class="ow__bar"><i style="height:' + Math.round(w.v / max * 100) + '%"></i><span>' + w.day + '</span></div>').join('') + '</div></section>' +
			'<section class="ow__card"><h3>Best sellers</h3><ol class="ow__best">' + data.best.map(b => '<li><span>' + esc(b.name) + '</span><b>' + b.n + '</b></li>').join('') + '</ol></section></div>' +
			'<section class="ow__card"><h3>Payment split</h3><div class="ow__split"><i style="flex:74"></i><i style="flex:26"></i></div><p class="ow__muted">Card 74% · Cash 26%. Export for your accountant as a spreadsheet at the end of each day.</p></section>';
	};
	const viewSettings = () => {
		const hours = (data.content.biz && data.content.biz.hours) || [];
		return '<div class="ow__grid2"><section class="ow__card"><h3>Opening hours</h3><dl class="ow__hours">' + hours.map(([d, a, b]) => '<div><dt>' + esc(d) + '</dt><dd>' + (a ? esc(a) + '–' + esc(b) : 'Closed') + '</dd></div>').join('') + '</dl></section>' +
			'<section class="ow__card"><h3>Kitchen and delivery</h3><div class="ow__stepper"><span>Prep time</span><button type="button" data-ow="prep" data-d="-5" aria-label="Five minutes less">−</button><b>' + data.prep + ' min</b><button type="button" data-ow="prep" data-d="5" aria-label="Five minutes more">+</button></div>' +
			'<dl class="ow__hours"><div><dt>Delivery fee</dt><dd>' + money(data.shop.fee || 250) + '</dd></div><div><dt>Minimum order</dt><dd>' + money(data.shop.min || 1000) + '</dd></div><div><dt>Delivery zones</dt><dd>' + esc(data.zones.join(', ') || 'Local') + '</dd></div><div><dt>Payments</dt><dd>Card, Apple Pay, Google Pay, cash</dd></div></dl></section></div>';
	};
	const VIEWS = { orders: viewOrders, menu: viewMenu, customers: viewCustomers, reports: viewReports, settings: viewSettings };

	const paint = (focusSel) => {
		const y = (root.querySelector('.ow__body') || {}).scrollTop || 0;
		root.innerHTML = shell(VIEWS[data.tab]());
		const b = root.querySelector('.ow__body'); if (b) b.scrollTop = y;
		if (focusSel) { const f = root.querySelector(focusSel); if (f) f.focus(); }
	};
	const toast = msg => { const t = root.querySelector('.ow__toast'); if (!t) return; t.textContent = msg; t.classList.add('is-on'); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove('is-on'), 2600); };

	/* ---------- Open / close and the view switch ---------- */
	let ticker = null, lastFocus = null;
	const pullOwn = () => {
		// Only orders placed on the website during this visit ("Today"); the account page's order history is left out.
		const have = new Set(data.orders.map(o => o.no));
		const fresh = D().orders().filter(o => o.date === 'Today' && !have.has(o.no));
		fresh.reverse().forEach(o => data.orders.unshift({ no: o.no, who: 'You (test order)', mode: o.mode, zone: '', lines: (o.lines || []).map(l => { const it = (data.shop.items || []).find(x => x.id === l.id) || { name: l.id, price: 0 }; return { name: it.name, qty: l.qty, price: it.price }; }), total: o.total, mins: 0, stage: 'new', paid: 'Card', note: '' }));
	};
	const open = (initialTab) => {
		if (!D()) return;
		if (!data || data.key !== D().preset()) data = build();
		if (Object.hasOwn(VIEWS, initialTab)) data.tab = initialTab;
		pullOwn();
		lastFocus = document.activeElement;
		root.hidden = false; document.documentElement.classList.add('ow-open');
		paint('.ow__tabs [aria-current]');
		clearInterval(ticker);
		ticker = setInterval(() => { if (root.hidden || data.paused) return; data.orders.unshift(data.order('new')); if (data.tab === 'orders' && !data.compose) { paint(); toast('New order ' + data.orders[0].no); } }, 35000);
		sync();
	};
	const close = () => { root.hidden = true; document.documentElement.classList.remove('ow-open'); clearInterval(ticker); sync(); if (lastFocus && lastFocus.focus) lastFocus.focus(); };
	const editing = () => editBtn.getAttribute('aria-pressed') === 'true';

	const sw = document.createElement('div');
	sw.className = 'demo__views'; sw.setAttribute('role', 'group'); sw.setAttribute('aria-label', 'View as');
	sw.innerHTML = [['customer', 'Customer'], ['owner', 'Owner'], ['edit', 'Edit site']].map(([k, l]) => '<button type="button" data-view="' + k + '" aria-pressed="false">' + l + '</button>').join('');
	editBtn.hidden = true; editBtn.insertAdjacentElement('afterend', sw);
	const sync = () => { const v = !root.hidden ? 'owner' : editing() ? 'edit' : 'customer'; sw.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.view === v))); };
	new MutationObserver(sync).observe(editBtn, { attributes: true, attributeFilter: ['aria-pressed'] });
	sw.addEventListener('click', e => {
		const b = e.target.closest('button[data-view]'); if (!b) return;
		const v = b.dataset.view;
		if (v === 'owner') { if (editing()) editBtn.click(); open(); }
		else { if (!root.hidden) close(); if ((v === 'edit') !== editing()) editBtn.click(); }
		sync();
	});
	document.addEventListener('change', e => { if (e.target.id === 'presetPick' && !root.hidden) setTimeout(open, 0); });

	/* ---------- Events inside the owner view ---------- */
	root.addEventListener('click', e => {
		const a = e.target.closest('[data-ow]'); if (!a) return;
		const k = a.dataset.ow;
		if (k === 'close') return close();
		if (k === 'tab') { data.tab = a.dataset.tab; data.compose = null; return paint('.ow__tabs [aria-current]'); }
		if (k === 'pause') { data.paused = !data.paused; paint('.ow__pause'); return toast(data.paused ? 'New orders paused' : 'Taking orders again'); }
		if (k === 'advance') { const o = data.orders.find(x => x.no === a.dataset.no); if (!o) return; const i = STAGES.findIndex(s => s[0] === o.stage); o.stage = STAGES[Math.min(i + 1, 3)][0]; paint(); return toast(o.no + ': ' + (o.stage === 'cooking' ? 'accepted, customer told it is ' + data.prep + ' minutes' : o.stage === 'ready' ? 'ready, customer told by text' : 'complete')); }
		if (k === 'seg') { data.seg = a.dataset.seg; return paint('[data-ow="seg"][aria-pressed="true"]'); }
		if (k === 'pickc') { data.sel = +a.dataset.id; return paint('.ow__person h3'); }
		if (k === 'compose') { const one = a.dataset.one != null ? data.customers.find(c => c.id === +a.dataset.one) : null; data.compose = { to: one ? one.name : filtered().filter(c => c.offers).length + ' customers in "' + data.seg + '" who opted in' }; return paint('.ow__modal select'); }
		if (k === 'uncompose') { data.compose = null; return paint('[data-ow="compose"]'); }
		if (k === 'send') { data.compose = null; paint(); return toast('Demo only: no offer was sent'); }
		if (k === 'prep') { data.prep = Math.max(5, Math.min(60, data.prep + +a.dataset.d)); return paint('[data-ow="prep"][data-d="' + a.dataset.d + '"]'); }
	});
	root.addEventListener('change', e => {
		const t = e.target;
		if (t.dataset.ow === 'soldout') { const id = t.dataset.id; if (t.checked) data.soldOut.delete(id); else data.soldOut.add(id); paint('[data-ow="soldout"][data-id="' + CSS.escape(id) + '"]'); toast(t.checked ? 'Back on sale' : 'Marked sold out'); }
	});
	root.addEventListener('input', e => {
		if (e.target.dataset.ow === 'search') { data.q = e.target.value.slice(0, 60); const pos = e.target.selectionStart; paint('[data-ow="search"]'); const s = root.querySelector('[data-ow="search"]'); if (s) s.setSelectionRange(pos, pos); }
	});
	root.addEventListener('keydown', e => {
		if (e.key === 'Escape') { e.preventDefault(); if (data.compose) { data.compose = null; paint('[data-ow="compose"]'); } else close(); return; }
		if (e.key !== 'Tab') return;
		const f = [...root.querySelectorAll('button, input, select, textarea, [tabindex="0"]')].filter(x => !x.disabled && x.offsetParent !== null);
		if (!f.length) return;
		if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
		else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
	});
	sync();
	const initial = new URLSearchParams(location.search).get('preview');
	if (initial === 'owner' || initial === 'crm') {
		open(initial === 'crm' ? 'customers' : 'orders');
	}
})();
