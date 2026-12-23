/* Takeaway Studio storefront prototype: menu, item sheet, bag, checkout,
   order tracking and customer account. Runs offline; no payment is taken. */
(() => {
	'use strict';

	const ALLERGENS = ['Gluten', 'Milk', 'Egg', 'Nuts', 'Peanuts', 'Sesame', 'Mustard', 'Soya'];
	const presets = {
		burger: {
			name: 'Stack & Sear', town: 'Buckingham', area: 'MK18', hours: 'Open until 22:30',
			lede: 'Smashed burgers, golden fries and very good sauce. Made to order, ready fast.',
			fee: 250, min: 1000, pickup: [15, 20], delivery: [30, 40], hero: 'burger-a', prefix: 'SS',
			categories: [['burgers', 'Smash burgers', 'Two thin patties, toasted brioche, made to order.'], ['wraps', 'Wraps'], ['sides', 'Sides'], ['drinks', 'Drinks']],
			popular: ['double', 'chicken', 'fries', 'halloumi'],
			items: [
				{ id: 'double', name: 'The Double Stack', cat: 'burgers', price: 1050, img: 'burger-a', desc: 'Two seared patties, American cheese, pickles and stack sauce.', tag: 'Best seller', allergens: ['Gluten', 'Milk', 'Egg', 'Mustard'], choice: ['Choose a sauce', 'Stack sauce', 'Hot sauce', 'No sauce'], extras: [['Make it a meal', 395, 'Paprika fries and a soft drink'], ['Add smoked cheddar', 125], ['Extra patty', 250]] },
				{ id: 'chicken', name: 'Buttermilk Club', cat: 'burgers', price: 925, img: 'burger-b', desc: 'Crisp buttermilk chicken, pickled red onion, lettuce and pepper mayo.', allergens: ['Gluten', 'Milk', 'Egg', 'Mustard'], choice: ['Choose a sauce', 'Pepper mayo', 'Hot sauce', 'No sauce'], extras: [['Make it a meal', 395, 'Paprika fries and a soft drink'], ['Add bacon', 150]] },
				{ id: 'halloumi', name: 'Halloumi Fold', cat: 'wraps', price: 850, img: 'burger-c', desc: 'Grilled halloumi, fresh leaves and lemon herb dressing in a toasted wrap.', tag: 'Vegetarian', allergens: ['Gluten', 'Milk'], extras: [['Add paprika fries', 350]] },
				{ id: 'fries', name: 'Paprika Fries', cat: 'sides', price: 350, img: 'burger-d', desc: 'Skin-on fries with smoked paprika salt.', tag: 'Vegan', allergens: [], extras: [['Add house dip', 75]] },
				{ id: 'slaw', name: 'Pickle Slaw', cat: 'sides', price: 300, desc: 'Cabbage, dill pickles and a sharp mustard dressing.', allergens: ['Mustard'], sold: true },
				{ id: 'cola', name: 'Cola', cat: 'drinks', price: 180, desc: '330ml can.', allergens: [] },
				{ id: 'lemonade', name: 'Cloudy lemonade', cat: 'drinks', price: 220, desc: 'Made in house every morning.', allergens: [] },
				{ id: 'shake', name: 'Salted caramel shake', cat: 'drinks', price: 395, desc: 'Thick, cold and properly salty.', allergens: ['Milk'] },
			],
		},
		curry: {
			name: 'Tamarind House', town: 'Birmingham', area: 'B13', hours: 'Open until 22:30',
			lede: 'Slow-cooked Indian favourites, fresh from our kitchen to your table.',
			fee: 295, min: 1500, pickup: [20, 25], delivery: [35, 45], hero: 'curry-a', prefix: 'TH',
			categories: [['curries', 'House curries', 'Every curry made with our own spice blends, mild to hot.'], ['starters', 'Starters'], ['breads', 'Rice and breads'], ['drinks', 'Drinks']],
			popular: ['butter', 'saag', 'rogan', 'samosas'],
			items: [
				{ id: 'butter', name: 'Butter Chicken', cat: 'curries', price: 1150, img: 'curry-a', desc: 'Charred chicken in a silky tomato, fenugreek and butter sauce.', tag: 'House favourite', allergens: ['Milk', 'Nuts'], choice: ['Spice level', 'Mild', 'Medium', 'Hot'], extras: [['Make it a meal', 450, 'Basmati rice and a garlic naan'], ['Add garlic naan', 295]] },
				{ id: 'saag', name: 'Saag Paneer', cat: 'curries', price: 1050, img: 'curry-b', desc: 'Golden paneer, slow-cooked spinach and toasted cumin.', tag: 'Vegetarian', allergens: ['Milk'], choice: ['Spice level', 'Mild', 'Medium', 'Hot'], extras: [['Make it a meal', 450, 'Basmati rice and a garlic naan'], ['Add garlic naan', 295]] },
				{ id: 'rogan', name: 'Lamb Rogan Josh', cat: 'curries', price: 1295, img: 'curry-c', desc: 'Slow-cooked lamb, Kashmiri chilli and fragrant whole spices.', allergens: [], choice: ['Spice level', 'Medium', 'Hot'], extras: [['Make it a meal', 450, 'Basmati rice and a garlic naan'], ['Add steamed basmati', 275]] },
				{ id: 'dal', name: 'Dal Makhani', cat: 'curries', price: 875, desc: 'Silky black lentils simmered overnight with butter and tomatoes.', tag: 'Vegetarian', allergens: ['Milk'], sold: true },
				{ id: 'samosas', name: 'Punjabi Samosas', cat: 'starters', price: 495, img: 'curry-d', desc: 'Two crisp potato and pea samosas with coriander chutney.', tag: 'Vegan', allergens: ['Gluten'] },
				{ id: 'naan', name: 'Garlic Naan', cat: 'breads', price: 295, desc: 'Soft tandoor bread brushed with garlic butter.', allergens: ['Gluten', 'Milk'] },
				{ id: 'rice', name: 'Steamed Basmati', cat: 'breads', price: 275, desc: 'Fragrant long-grain rice.', allergens: [] },
				{ id: 'lassi', name: 'Mango lassi', cat: 'drinks', price: 295, desc: 'Alphonso mango and yoghurt.', allergens: ['Milk'] },
				{ id: 'chai', name: 'Masala chai', cat: 'drinks', price: 250, desc: 'Spiced black tea with milk.', allergens: ['Milk'] },
			],
		},
	};

	// Extra demo shops (presets.js) join the burger and curry demos.
	Object.assign(presets, window.TS_MENUS || {});

	const pounds = new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' });
	const money = p => pounds.format(p / 100);
	const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
	const icon = n => '<svg class="i" aria-hidden="true"><use href="#i-' + n + '"/></svg>';
	const IMGB = (window.TS_BASE || '') + 'img/'; const srcOf = n => !n ? '' : /^(data:|https?:)/.test(n) ? n : /^img\//.test(n) ? (window.TS_BASE || '') + n : n.includes('.') ? IMGB + n : IMGB + n + '.webp';
	const img = (name, alt = '', eager = false) => name ? '<img src="' + esc(srcOf(name)) + '" alt="' + esc(alt) + '"' + (eager ? ' fetchpriority="high"' : ' loading="lazy"') + ' decoding="async">' : '';
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

	const preview = new URLSearchParams(location.search).get('preview');
	const fresh = () => ({ bag: [], mode: 'delivery', slot: 'asap', discount: null });
	const state = {
		preset: presets[window.TS_START_PRESET] ? window.TS_START_PRESET : presets[localStorage.getItem('tsu-preset')] ? localStorage.getItem('tsu-preset') : 'burger',
		shops: Object.fromEntries(Object.keys(presets).map(k => [k, fresh()])),
		cat: 'all', query: '',
		user: { signed: preview === 'account', name: 'Alex Taylor', first: 'Alex', email: 'alex@example.test', phone: '07700 900123' },
		points: { burger: 340, curry: 515 }, stamps: { burger: 6, curry: 3 },
		prefs: { allergens: new Set(), sms: true, offers: false },
		account: Object.fromEntries(Object.entries(presets).map(([key, preset]) => [key, {
			cards: ['4242', '1881'], addresses: [
				{ label: 'Home', street: '10 Example Road', postcode: preset.area + ' 1AA' },
				{ label: 'Work', street: 'Unit 4, Station Yard', postcode: preset.area + ' 3PQ' }
			], billing: { street: '10 Example Road', postcode: preset.area + ' 1AA' },
			addressDraft: null, referralUsed: false
		}])),
		orders: {},
		last: null, sheet: null, sumOpen: false, sent: false, errors: {},
	};
	Object.keys(presets).forEach(k => { if (state.points[k] == null) state.points[k] = 120 + (k.length * 37) % 400; if (state.stamps[k] == null) state.stamps[k] = Math.min(2 + k.length % 5,(presets[k].stampTarget || 8)-1); if (!state.orders[k]) state.orders[k] = []; });
	try { const saved = JSON.parse(sessionStorage.getItem('tsu-shops') || 'null'); if (saved) Object.keys(saved).forEach(k => { if (state.shops[k]) state.shops[k] = saved[k]; }); } catch (e) { /* ignore */ }
	const shop = () => presets[state.preset];
	const stampTarget = () => shop().stampTarget || 8;
	const stampProgress = earned => {
		const remaining = Math.max(0,stampTarget()-earned);
		const reward = shop().stampDiscount ? 'a '+money(shop().stampDiscount)+' coupon' : 'a free '+esc(shop().stamp || 'meal');
		return remaining ? remaining + (remaining===1?' more order for ':' more orders for ') + reward : 'Card complete · '+reward;
	};
	const cur = () => state.shops[state.preset];
	const account = () => state.account[state.preset];
	const savedDelivery = () => state.user.signed ? account().addresses[0] : null;
	const item = id => shop().items.find(i => i.id === id);
	// Read-only handle for the owner view (owner.js): the current shop, its menu and orders placed in this visit.
	window.TS_DEMO = { preset: () => state.preset, shop: () => presets[state.preset], orders: () => state.orders[state.preset] || [], img: n => srcOf(n), money: p => money(p) };
	const unit = l => { const it = item(l.id); return it.price + l.extras.reduce((s, x) => s + it.extras[x][1], 0); };
	const count = () => cur().bag.reduce((s, l) => s + l.qty, 0);
	const tally = () => {
		const sub = cur().bag.reduce((s, l) => s + unit(l) * l.qty, 0);
		const fee = cur().mode === 'delivery' && sub ? shop().fee : 0;
		const off = cur().discount === 'REFER-DEMO' && state.user.signed && !account().referralUsed
			? Math.min(500, sub) : cur().discount === 'WELCOME10' ? Math.round(sub * 0.1) : 0;
		return { sub, fee, off, total: sub + fee - off };
	};
	const eta = () => { const r = cur().mode === 'delivery' ? shop().delivery : shop().pickup; return r[0] + '–' + r[1] + ' min'; };
	const slots = ['18:30', '18:45', '19:00', '19:15', '19:30', '19:45', '20:00', '20:15', '20:30'];
	const whenLabel = () => cur().slot === 'asap' ? 'ASAP · ' + eta() : 'Today at ' + cur().slot;
	const optText = l => { const it = item(l.id); return [l.choice != null ? it.choice[l.choice + 1] : null, ...l.extras.map(x => it.extras[x][0])].filter(Boolean).join(' · '); };
	const flagged = it => it.allergens.filter(a => state.prefs.allergens.has(a));

	// Keep the name and price charged at the time of each demo order.
	const receiptLines = lines => lines.map(line => ({
		name: item(line.id).name,
		qty: line.qty,
		total: unit(line) * line.qty,
	}));
	for (const [key, menu] of Object.entries(presets)) {
		const available = menu.items.filter(dish => !dish.sold);
		const dishes = (menu.popular || []).map(id => available.find(dish => dish.id === id)).filter(Boolean);
		const picks = (dishes.length ? dishes : available).slice(0, 3);
		state.orders[key] = picks.length ? [true, false].map((delivery, i) => {
			const plate = picks[i % picks.length];
			const lines = [{ id: plate.id, choice: plate.choice ? 0 : null, extras: [], qty: delivery ? 2 : 1 }];
			const sub = plate.price * lines[0].qty;
			const fee = delivery ? menu.fee : 0;
			return {
				no: (menu.prefix || 'TO') + '-' + (1031 - i * 12),
				date: delivery ? '27 November 2026' : '14 November 2026',
				mode: delivery ? 'Delivery' : 'Collection',
				status: delivery ? 'Delivered' : 'Collected',
				payment: delivery ? 'Visa ending in 4242' : 'Apple Pay',
				lines, receiptLines: [{ name: plate.name, qty: lines[0].qty, total: sub }],
				sub, fee, off: 0, total: sub + fee,
			};
		}) : [];
	}

	/* ---------- Toast ---------- */
	let toastTimer;
	const toast = msg => { const t = $('#toast'); const open = [...document.querySelectorAll('dialog[open]')].pop(); (open || document.body).appendChild(t); t.textContent = msg; t.classList.add('is-on'); clearTimeout(toastTimer); toastTimer = setTimeout(() => t.classList.remove('is-on'), 2200); };

	/* ---------- Segmented control thumbs ---------- */
	const seg = (name, options, value, cls = '') => '<div class="seg ' + cls + '" role="group" aria-label="' + esc(name) + '"><span class="seg__thumb" aria-hidden="true"></span>' +
		options.map(([v, label, ic]) => '<button type="button" data-seg="' + esc(name) + '" data-value="' + v + '" aria-pressed="' + (v === value) + '">' + (ic ? icon(ic) : '') + label + '</button>').join('') + '</div>';
	const placeThumbs = () => $$('.seg').forEach(g => {
		const on = $('[aria-pressed="true"]', g), th = $('.seg__thumb', g);
		if (!on || !th) return;
		th.style.width = on.offsetWidth + 'px';
		th.style.transform = 'translateX(' + (on.offsetLeft - 3) + 'px)';
	});
	addEventListener('resize', placeThumbs);

	/* ---------- Chrome: nav, bag counts ---------- */
	const renderChrome = () => {
		document.body.dataset.preset = state.preset; document.body.dataset.view = route().view;
		$('.brand__name').textContent = shop().name;
		document.title = shop().name + ' · Order online';
		const v = route().view; site.chrome(v);
		$('#navService').innerHTML = !['menu', 'checkout'].includes(v) ? '' : seg('Order method', [['delivery', 'Delivery', 'bike'], ['collection', 'Collection', 'store']], cur().mode) +
			'<button type="button" class="time-chip" data-action="open-time">' + icon('clock') + '<span>' + esc(whenLabel()) + '</span></button>';
		{ const pk = $('#presetPick'); if (pk) pk.value = state.preset; }
		updateBag();
	};
	// Preview picker: switch the demo shop.
	const switchPreset = k => { if (!presets[k]) return; state.preset = k; localStorage.setItem('tsu-preset', k); state.cat = 'all'; state.query = ''; state.form = {}; state.errors = {}; state.pc = null; state.diet = null; state.favOnly = false; location.hash = location.hash.startsWith('#/checkout') && !cur().bag.length ? '#/menu' : location.hash; render(); scrollTo(0, 0); };
	document.addEventListener('change', e => { if (e.target.id === 'presetPick') switchPreset(e.target.value); });
	{ const pk = $('#presetPick'); if (pk) pk.innerHTML = (window.TS_PRESET_LIST || [['burger', 'Burger shop'], ['curry', 'Curry house']]).map(([k, l]) => '<option value="' + k + '">' + esc(l) + '</option>').join(''); }
	const updateBag = () => {
		try { sessionStorage.setItem('tsu-shops', JSON.stringify(state.shops)); } catch (e) { /* ignore */ }
		const n = count(), t = tally();
		$$('[data-bag-count]').forEach(e => { e.textContent = n; e.dataset.zero = n === 0; });
		$$('[data-bag-total]').forEach(e => { e.textContent = money(t.total); });
		$('.bag-btn').setAttribute('aria-label', 'Open bag, ' + n + ' item' + (n === 1 ? '' : 's'));
		const onMenu = ['menu', 'home'].includes(route().view);
		$('#bagbar').hidden = !(n > 0 && onMenu);
		document.body.classList.toggle('has-bag', n > 0 && onMenu);
		paintSide();
	};
	const bump = () => { const b = $('.bag-btn'); b.classList.remove('is-bump'); void b.offsetWidth; b.classList.add('is-bump'); };

	/* ---------- Routing ---------- */
	const route = () => {
		const h = location.hash.replace(/^#\/?/, '').split('/');
		const view = ['menu', 'checkout', 'order', 'account', 'about', 'contact', 'blog', 'legal'].includes(h[0]) ? h[0] : 'home';
		return { view, tab: h[1] || 'overview' };
	};
	const app = $('#app');
	$('.skip').addEventListener('click', event => {
		event.preventDefault();
		app.focus({ preventScroll: true });
		app.scrollIntoView({ block: 'start' });
	});
	let releaseCare;
	const render = (focus) => {
		const r = route();
		renderChrome();
		if (r.view === 'checkout' && !cur().bag.length) { location.hash = '#/menu'; return; }
		if (r.view === 'checkout' && !state.user.signed) { if (bagEl.open) bagEl.close(); location.hash = '#/account/checkout'; return; }
		if (r.view === 'order' && (!state.last || state.last.preset !== state.preset)) { location.hash = '#/menu'; return; }
		releaseCare?.();
		app.innerHTML = window.TSAppLayout && window.TSAppLayout.wants(r) ? window.TSAppLayout.home(r) : site.views[r.view] ? site.views[r.view](r) : r.view === 'checkout' ? viewCheckout() : r.view === 'order' ? viewOrder() : r.view === 'account' ? viewAccount(r.tab) : viewMenu();
		window.TSRecipes?.render(app, state, r.view);
		if (r.view === "home") window.TSWokSections?.(app,state,site,esc,money,item);
		requestAnimationFrame(placeThumbs);
		if (r.view === 'menu') watchCats();
		if (r.view === 'order') runTracker();
		site.afterRender();
		releaseCare = window.TSPreview.mount(document.getElementById('sample-account'));
		if (focus) app.focus({ preventScroll: true });
		updateBag();
	};
	addEventListener('hashchange', () => { scrollTo(0, 0); render(true); });

	/* ---------- Menu ---------- */
	// Favourites live per shop in localStorage; filters reset when the shop changes.
	const favs = () => {
		if (!state.favs || state.favs.k !== state.preset) { let a = []; try { a = JSON.parse(localStorage.getItem('tsu-favs-' + state.preset) || '[]'); } catch (e) { /* ignore */ } state.favs = { k: state.preset, set: new Set(a) }; }
		return state.favs.set;
	};
	const saveFavs = () => { try { localStorage.setItem('tsu-favs-' + state.preset, JSON.stringify([...favs()])); } catch (e) { /* ignore */ } };
	const DIETS = [['veggie', 'Veggie', t => t === 'Vegetarian' || t === 'Vegan'], ['vegan', 'Vegan', t => t === 'Vegan'], ['halal', 'Halal', t => t === 'Halal'], ['spicy', 'Spicy', t => t === 'Spicy']];
	const dietOk = it => { const d = state.diet && DIETS.find(x => x[0] === state.diet); return !d || d[2](it.tag || ''); };
	const heart = it => '<button type="button" class="fav" data-action="fav" data-id="' + it.id + '" aria-pressed="' + favs().has(it.id) + '" aria-label="Save ' + esc(it.name) + ' to favourites">' + icon('heart') + '</button>';
	const sideOn = () => matchMedia('(min-width: 1100px)').matches && route().view === 'menu';

	const viewMenu = () => {
		const s = shop(), q = state.query.trim().toLowerCase(), F = favs();
		const pop = s.popular.map(item).filter(i => i && !i.sold);
		const matches = s.items.filter(i => (!q || (i.name + ' ' + i.desc).toLowerCase().includes(q) || window.TTMenuLanguage?.match(i,q)) && dietOk(i) && (!state.favOnly || F.has(i.id)));
		const diets = DIETS.filter(d => s.items.some(i => d[2](i.tag || '')));
		const cats = s.categories.map(([id, label, sub]) => ({ id, label, sub, list: matches.filter(i => i.cat === id) }));
		const sections = cats.map(c => !c.list.length ? '' : '<section class="menu__sec" id="cat-' + c.id + '" data-cat="' + c.id + '"><h2 class="h2">' + esc(c.label) + '</h2>' + (c.sub ? '<p class="menu__sub">' + esc(c.sub) + '</p>' : '') +
			'<div class="menu__grid">' + c.list.map(it => '<div class="iw' + (it.img ? '' : ' iw--bare') + '">' + rowItem(it) + heart(it) + '</div>').join('') + '</div></section>').join('');
		const filtering = !!(q || state.diet || state.favOnly);
		const empty = state.favOnly && !F.size
			? '<div class="mempty"><span class="mempty__ic">' + icon('heart') + '</span><h3>No favourites yet</h3><p>Tap the heart on anything you love and it will be waiting here next time.</p><button type="button" class="btn btn--dark" data-action="fav-only">Show the full menu</button></div>'
			: '<div class="mempty"><span class="mempty__ic">' + icon('search') + '</span><h3>Nothing matches</h3><p>' + (q ? 'No dishes match “' + esc(state.query) + '”' : 'No dishes match those filters') + '. Try fewer filters.</p><button type="button" class="btn btn--dark" data-action="clear-filters">Clear filters</button></div>';
		const sides = state.preset === 'hot-fold' ? pop.filter(i => i.img && i.img !== pop[0].img).slice(0,2)
            .map(i => '<span class="hf-side">' + img(i.img, '') + '</span>').join('') : '';
        const cut = /^[\w-]+$/.test(s.hero) ? s.hero + '-cut' : s.hero;
		const o = (state.orders[state.preset] || [])[0];
		const again = !o || filtering ? '' : '<section class="again"><div class="again__imgs">' + o.lines.slice(0, 3).map(l => { const it = item(l.id); return it && it.img ? '<span>' + img(it.img, '') + '</span>' : ''; }).join('') + '</div>' +
			'<div class="again__txt"><p class="again__k">Order again</p><p class="again__t">' + esc(o.lines.map(l => (item(l.id) || {}).name).filter(Boolean).join(', ')) + '</p><p class="again__m">' + esc(o.date) + ' · ' + money(o.total) + '</p></div>' +
			'<button type="button" class="btn btn--primary" data-action="reorder" data-i="0">Reorder</button></section>';
		const st = state.stamps[state.preset] || 0;
		return '<section class="mhero mhero--preview"><div class="wrap mhero__in"><div class="mhero__copy">' +
				'<p class="mhero__status"><span class="mhero__dot" aria-hidden="true"></span>' + esc(s.hours) + ' · ' + esc(s.town) + '</p>' +
				'<h1 class="mhero__title">' + esc(s.name) + '</h1><p class="mhero__lede">' + esc(s.lede) + '</p>' +
				'<ul class="mhero__facts"><li>' + icon('store') + 'Collect in ' + s.pickup[0] + '–' + s.pickup[1] + ' min</li><li>' + icon('bike') + 'Delivery ' + money(s.fee) + ' · ' + esc(s.area) + '</li><li>' + icon('shield') + 'Account required at checkout</li></ul></div>' +
				'<div class="mhero__art" aria-hidden="true"><span class="mhero__disc"></span>' + sides + img(cut, '', true) + '</div></div></section>' +
			'<div class="mlay">' +
				'<aside class="mrail" aria-label="Menu sections"><div class="mrail__in"><p class="mrail__h">On the menu</p>' +
					'<button type="button" class="mrail__link" data-action="cat" data-cat="all" aria-current="' + (state.cat === 'all') + '">Everything<span>' + matches.length + '</span></button>' +
					cats.map(c => '<button type="button" class="mrail__link" data-action="cat" data-cat="' + c.id + '" aria-current="' + (state.cat === c.id) + '"' + (c.list.length ? '' : ' disabled') + '>' + esc(c.label) + '<span>' + c.list.length + '</span></button>').join('') +
					'<div class="mloy">' + (window.TS_MOTIF ? window.TS_MOTIF('motif--card') : '') + '<p class="mloy__k">' + icon('gift') + 'Loyalty card</p><div class="mloy__dots" aria-hidden="true">' + Array.from({ length: stampTarget() }, (_, i) => '<i' + (i < st ? ' class="on"' : '') + '></i>').join('') + '</div>' +
					'<p class="mloy__t"><b>' + st + ' of '+stampTarget()+' stamps.</b> ' + stampProgress(st) + '.</p></div></div></aside>' +
				'<div class="mlay__main"><div class="mobile-service">' + seg('Order method', [['delivery', 'Delivery', 'bike'], ['collection', 'Collection', 'store']], cur().mode) + '<button type="button" class="time-chip" data-action="open-time">' + icon('clock') + '<span>' + esc(whenLabel()) + '</span></button></div>' +
					again +
					(filtering ? '' : '<section class="shelf"><div class="shelf__head"><h2 class="h2">Popular right now</h2><div class="shelf__nav"><button type="button" data-action="shelf" data-dir="-1" aria-label="Scroll back">' + icon('back') + '</button><button type="button" data-action="shelf" data-dir="1" aria-label="Scroll forward">' + icon('chev') + '</button></div></div>' +
						'<div class="shelf__track" id="shelf">' + pop.map(it => '<div class="cw">' + cardItem(it) + heart(it) + '</div>').join('') + '</div></section>') +
					'<div class="mtools"><div class="cats__filters" role="group" aria-label="Filters"><button type="button" class="chip chip--fav" data-action="fav-only" aria-pressed="' + !!state.favOnly + '">' + icon('heart') + 'Favourites<span class="chip__n" data-fav-count>' + F.size + '</span></button>' +
						diets.map(d => '<button type="button" class="chip" data-action="diet" data-d="' + d[0] + '" aria-pressed="' + (state.diet === d[0]) + '">' + d[1] + '</button>').join('') + '</div>' +
						'<label class="search">' + icon('search') + '<span class="sr">Search the menu</span><input type="search" id="q" placeholder="Search the menu" value="' + esc(state.query) + '" autocomplete="off"></label></div>' +
					'<nav class="cats" aria-label="Menu sections"><div class="cats__inner"><div class="cats__list">' +
						'<button type="button" class="pill" data-action="cat" data-cat="all" aria-current="' + (state.cat === 'all') + '">Everything</button>' +
						cats.filter(c => c.list.length).map(c => '<button type="button" class="pill" data-action="cat" data-cat="' + c.id + '" aria-current="' + (state.cat === c.id) + '">' + esc(c.label) + '</button>').join('') +
						'</div></div></nav>' +
					'<div class="menu">' + (sections || empty) + '</div></div>' +
				'<aside class="mside" aria-label="Your order"><div class="mside__in" id="sbag">' + sideBag() + '</div></aside>' +
			'</div>' +
			'<div class="site site--menu">' + site.footer() + '</div>';
	};
	// Live order panel beside the menu on wide screens.
	const sideBag = () => {
		const b = cur().bag, t = tally(), s = shop(), del = cur().mode === 'delivery';
		const short = del && t.sub < s.min, pct = Math.min(100, Math.round(t.sub / s.min * 100));
		const pick = s.popular.map(item).find(i => i && !i.sold && !i.choice);
		return '<div class="sbag__head"><h2>Your order</h2><span>' + count() + ' item' + (count() === 1 ? '' : 's') + '</span></div>' +
			'<button type="button" class="sbag__svc" data-action="open-time">' + icon(del ? 'bike' : 'store') + '<span><b>' + (del ? 'Delivery' : 'Collection') + '</b>' + esc(whenLabel()) + '</span><span class="link">Change</span></button>' +
			(!b.length ? '<div class="sbag__empty"><span class="sbag__ic">' + icon('bag') + '</span><p><b>Your bag is empty</b>Pick something tasty and it will appear here.</p>' +
				(pick ? '<button type="button" class="mini" data-action="quick" data-id="' + pick.id + '"><span class="mini__name">Try the ' + esc(pick.name) + '</span><span class="mini__row"><span class="num">' + money(pick.price) + '</span>' + icon('plus') + '</span></button>' : '') + '</div>'
			: '<div class="sbag__lines">' + b.map((l, i) => { const it = item(l.id); return '<div class="sline"><div class="sline__img">' + (it.img ? img(it.img, '') : esc(it.name.slice(0, 1))) + '</div><div><div class="sline__name">' + esc(it.name) + '</div>' +
				(optText(l) ? '<div class="sline__opts">' + esc(optText(l)) + '</div>' : '') +
				'<div class="stepper stepper--sm"><button type="button" data-action="line-qty" data-i="' + i + '" data-d="-1" aria-label="' + (l.qty < 2 ? 'Remove ' : 'One fewer ') + esc(it.name) + '">' + icon(l.qty < 2 ? 'close' : 'minus') + '</button><output>' + l.qty + '</output><button type="button" data-action="line-qty" data-i="' + i + '" data-d="1" aria-label="One more ' + esc(it.name) + '">' + icon('plus') + '</button></div></div>' +
				'<div class="sline__price num">' + money(unit(l) * l.qty) + '</div></div>'; }).join('') + '</div>' +
				(del ? '<div class="sbag__prog"><div class="sbag__bar" role="progressbar" aria-label="Delivery minimum" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct + '"><span style="width:' + pct + '%"></span></div><p>' + (short ? 'Add <b>' + money(s.min - t.sub) + '</b> more for delivery' : icon('check') + 'Delivery minimum reached') + '</p></div>' : '') +
				'<dl class="totals"><div><dt>Subtotal</dt><dd class="num">' + money(t.sub) + '</dd></div>' + (del ? '<div><dt>Delivery</dt><dd class="num">' + money(t.fee) + '</dd></div>' : '') + '<div class="total"><dt>Total</dt><dd class="num">' + money(t.total) + '</dd></div></dl>' +
				'<a class="btn btn--primary btn--block btn--split" href="#/checkout" data-action="to-checkout"' + (short ? ' aria-disabled="true"' : '') + '><span>Checkout</span><span class="num">' + money(t.total) + '</span></a>');
	};
	const paintSide = () => {
		const sb = $('#sbag'); if (!sb) return;
		const a = document.activeElement, keep = a && sb.contains(a) && a.dataset.i != null ? '[data-action="' + a.dataset.action + '"][data-i="' + a.dataset.i + '"][data-d="' + a.dataset.d + '"]' : null;
		sb.innerHTML = sideBag();
		if (keep) { const k = $(keep, sb); (k || $('.sbag__svc', sb)).focus({ preventScroll: true }); }
	};
	// Swap only the menu layout so the hero does not re-animate.
	const swapMenu = () => { const t = document.createElement('div'); t.innerHTML = viewMenu(); const old = $('.mlay'), nu = t.querySelector('.mlay'); if (old && nu) old.replaceWith(nu); else app.innerHTML = t.innerHTML; watchCats(); requestAnimationFrame(placeThumbs); };
	// Re-draw the menu after a filter change, keeping the reader near the list.
	const redrawMenu = () => {
		swapMenu();
		const m = $('.menu'), c = matchMedia('(min-width: 1280px)').matches ? $('.mtools') : $('.cats');
		if (m && c) { const top = m.getBoundingClientRect().top + scrollY - (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--nav-h')) || 60) - c.offsetHeight - 8; if (scrollY > top) scrollTo(0, top); }
	};
	const rowItem = it => {
		const f = flagged(it);
		return '<button type="button" class="item' + (it.sold ? ' is-sold' : '') + '" data-action="item" data-id="' + it.id + '"' + (it.sold ? ' aria-disabled="true"' : '') + '>' +
			'<span><span class="item__name">' + esc(it.name) + '</span><span class="item__desc">' + esc(it.desc) + '</span>' +
			'<span class="item__foot"><span class="item__price">' + money(it.price) + '</span>' +
			(it.sold ? '<span class="tag">Sold out today</span>' : it.tag ? '<span class="tag tag--accent">' + esc(it.tag) + '</span>' : '') +
			(f.length ? '<span class="tag tag--warn">Contains ' + esc(f.join(', ').toLowerCase()) + '</span>' : '') + '</span></span>' +
			(it.img ? '<span class="item__thumb">' + img(it.img, '') + (it.sold ? '' : '<span class="item__add" aria-hidden="true">' + icon('plus') + '</span>') + '</span>'
				: (it.sold ? '' : '<span class="item__add item__add--bare" aria-hidden="true">' + icon('plus') + '</span>')) +
			'<span class="sr">' + (it.sold ? ', sold out' : ', view options') + '</span></button>';
	};
	const cardItem = it => '<button type="button" class="card" data-action="item" data-id="' + it.id + '"><div class="card__img">' + img(it.img, '') + '</div>' +
		'<div class="card__body"><div><div class="card__name">' + esc(it.name) + '</div><div class="card__meta">' + money(it.price) + (it.tag ? ' · ' + esc(it.tag) : '') + '</div></div></div></button>';

	let catObserver;
	const watchCats = () => {
		if (catObserver) catObserver.disconnect();
		if (!('IntersectionObserver' in window)) return;
		catObserver = new IntersectionObserver(es => es.forEach(e => {
			if (!e.isIntersecting) return;
			const id = e.target.dataset.cat;
			$$('[data-action="cat"]').forEach(p => p.setAttribute('aria-current', p.dataset.cat === id));
		}), { rootMargin: '-45% 0px -50% 0px' });
		$$('.menu__sec').forEach(s => catObserver.observe(s));
	};

	/* ---------- Item sheet ---------- */
	const sheetEl = $('#itemSheet');
	const openItem = (id, edit = null) => {
		const it = item(id);
		if (!it) return;
		if (it.sold) { toast(it.name + ' is sold out today'); return; }
		const line = edit != null ? cur().bag[edit] : null;
		state.sheet = { id, edit, choice: line ? line.choice : (it.choice ? null : null), extras: new Set(line ? line.extras : []), qty: line ? line.qty : 1, note: line ? line.note || '' : '' };
		paintSheet();
		sheetEl.showModal();
		const f = $('.choice, .extra, .sheet__foot .btn', sheetEl);
		if (f) f.focus({ preventScroll: true });
	};
	const paintSheet = () => {
		const s = state.sheet, it = item(s.id);
		const price = (it.price + [...s.extras].reduce((a, x) => a + it.extras[x][1], 0)) * s.qty;
		const need = it.choice && s.choice == null;
		const meal = (it.extras || []).map((x, i) => [x, i]).filter(([x]) => x[2]);
		const rest = (it.extras || []).map((x, i) => [x, i]).filter(([x]) => !x[2]);
		const f = flagged(it);
		sheetEl.innerHTML = '<div class="sheet__panel">' +
			'<div class="sheet__media">' + (it.img ? img(it.img, it.name) : '<div class="sheet__noimg">' + esc(shop().name) + '</div>') + '</div>' +
			'<div class="sheet__body"><button type="button" class="sheet__close" data-action="close-sheet" aria-label="Close">' + icon('close') + '</button>' +
			'<div class="sheet__scroll"><h2 id="itemTitle">' + esc(it.name) + '</h2><p class="sheet__price">' + money(it.price) + '</p><p class="sheet__desc">' + esc(it.desc) + '</p>' +
			'<div class="allergens">' + (it.allergens.length ? 'Contains ' + it.allergens.map(a => '<span class="tag' + (state.prefs.allergens.has(a) ? ' tag--warn' : '') + '">' + esc(a) + '</span>').join('') : '<span class="tag">No major allergens</span>') + '</div>' +
			(f.length ? '<p class="field__err" style="margin-top:10px">This contains ' + esc(f.join(' and ').toLowerCase()) + ', which you asked us to flag.</p>' : '') +
			(it.choice ? '<div class="opt"><div class="opt__head"><span class="opt__title" id="choiceLbl">' + esc(it.choice[0]) + '</span><span class="opt__req' + (need ? '' : ' is-done') + '">' + (need ? 'Required' : 'Done') + '</span></div>' +
				'<div class="choices" role="radiogroup" aria-labelledby="choiceLbl">' + it.choice.slice(1).map((c, i) => '<button type="button" class="choice" role="radio" aria-checked="' + (s.choice === i) + '" data-action="choice" data-i="' + i + '">' + esc(c) + '</button>').join('') + '</div></div>' : '') +
			(meal.length ? '<div class="opt">' + meal.map(([x, i]) => '<button type="button" class="extra extra--meal" role="checkbox" aria-checked="' + s.extras.has(i) + '" data-action="extra" data-i="' + i + '"><span class="extra__tick">' + icon('check') + '</span><span class="extra__label"><b>' + esc(x[0]) + '</b><small>' + esc(x[2]) + '</small></span><span class="extra__price">+' + money(x[1]) + '</span></button>').join('') : '') +
			(rest.length ? (meal.length ? '' : '<div class="opt">') + '<div class="opt__head" style="margin-top:' + (meal.length ? '18px' : '0') + '"><span class="opt__title">Extras</span><span class="opt__req">Optional</span></div><div class="extras">' + rest.map(([x, i]) => '<button type="button" class="extra" role="checkbox" aria-checked="' + s.extras.has(i) + '" data-action="extra" data-i="' + i + '"><span class="extra__tick">' + icon('check') + '</span><span>' + esc(x[0]) + '</span><span class="extra__price">+' + money(x[1]) + '</span></button>').join('') + '</div></div>' : (meal.length ? '</div>' : '')) +
			'<label class="note"><span class="opt__title" style="display:block;margin-bottom:8px">Anything the kitchen should know?</span><textarea id="note" placeholder="No onions, extra crispy…">' + esc(s.note) + '</textarea></label>' +
			'</div><div class="sheet__foot"><div class="stepper"><button type="button" data-action="qty" data-d="-1" aria-label="One fewer"' + (s.qty < 2 ? ' disabled' : '') + '>' + icon('minus') + '</button><output aria-live="polite">' + s.qty + '</output><button type="button" data-action="qty" data-d="1" aria-label="One more">' + icon('plus') + '</button></div>' +
			'<button type="button" class="btn btn--primary btn--split" data-action="add"' + (need ? ' aria-disabled="true"' : '') + '><span>' + (need ? esc(it.choice[0]) : s.edit != null ? 'Update bag' : 'Add to bag') + '</span><span class="num">' + money(price) + '</span></button></div></div></div>';
	};
	const addFromSheet = () => {
		const s = state.sheet, it = item(s.id);
		if (it.choice && s.choice == null) { const g = $('.choices', sheetEl); g.animate([{ transform: 'translateX(0)' }, { transform: 'translateX(-6px)' }, { transform: 'translateX(6px)' }, { transform: 'translateX(0)' }], { duration: 280 }); $('.choice', sheetEl).focus(); return; }
		const line = { id: s.id, choice: s.choice, extras: [...s.extras].sort(), qty: s.qty, note: ($('#note', sheetEl) || {}).value || '' };
		if (s.edit != null) cur().bag[s.edit] = line; else {
			const same = cur().bag.find(l => l.id === line.id && l.choice === line.choice && l.extras.join() === line.extras.join() && !l.note && !line.note);
			if (same) same.qty += line.qty; else cur().bag.push(line);
		}
		sheetEl.close();
		toast((s.edit != null ? 'Updated · ' : 'Added · ') + it.name);
		bump(); updateBag();
		if (bagEl.open) paintBag();
	};
	const quickAdd = id => {
		const it = item(id);
		if (it.choice) { openItem(id); return; }
		const same = cur().bag.find(l => l.id === id && l.choice == null && !l.extras.length);
		if (same) same.qty++; else cur().bag.push({ id, choice: null, extras: [], qty: 1, note: '' });
		toast('Added · ' + it.name); bump(); updateBag();
		if (bagEl.open) paintBag();
	};

	/* ---------- Bag drawer ---------- */
	const bagEl = $('#bagDrawer');
	const openBag = () => { paintBag(); bagEl.showModal(); };
	const paintBag = () => {
		const b = cur().bag, t = tally(), s = shop();
		const short = cur().mode === 'delivery' && t.sub < s.min;
		const ids = new Set(b.map(l => l.id));
		const ups = s.items.filter(i => (i.cat === 'drinks' || i.cat === 'sides') && !i.sold && !ids.has(i.id)).slice(0, 5);
		bagEl.innerHTML = '<div class="drawer__panel"><div class="drawer__head"><h2 id="bagTitle">Your bag</h2><button type="button" class="drawer__close" data-action="close-bag" aria-label="Close bag">' + icon('close') + '</button></div>' +
			(b.length ? '<div class="drawer__scroll"><div class="service-summary">' + icon(cur().mode === 'delivery' ? 'bike' : 'store') + '<span><b>' + (cur().mode === 'delivery' ? 'Delivery' : 'Collection') + '</b><span>' + esc(whenLabel()) + '</span></span><button type="button" class="link" data-action="open-time">Change</button></div>' +
				b.map((l, i) => { const it = item(l.id); return '<div class="line"><div class="line__img">' + (it.img ? img(it.img, '') : esc(it.name.slice(0, 1))) + '</div>' +
					'<div><div class="line__name">' + esc(it.name) + '</div>' + (optText(l) ? '<div class="line__opts">' + esc(optText(l)) + '</div>' : '') + (l.note ? '<div class="line__opts">“' + esc(l.note) + '”</div>' : '') +
					'<div class="line__row"><div class="stepper stepper--sm"><button type="button" data-action="line-qty" data-i="' + i + '" data-d="-1" aria-label="' + (l.qty < 2 ? 'Remove ' : 'One fewer ') + esc(it.name) + '">' + icon(l.qty < 2 ? 'close' : 'minus') + '</button><output>' + l.qty + '</output><button type="button" data-action="line-qty" data-i="' + i + '" data-d="1" aria-label="One more ' + esc(it.name) + '">' + icon('plus') + '</button></div>' +
					(it.choice || it.extras ? '<button type="button" class="link" data-action="edit-line" data-i="' + i + '">Edit</button>' : '') + '</div></div>' +
					'<div class="line__price">' + money(unit(l) * l.qty) + '</div></div>'; }).join('') +
				(ups.length ? '<div class="upsell"><div class="upsell__title">Goes well with</div><div class="upsell__track">' + ups.map(u => '<button type="button" class="mini" data-action="quick" data-id="' + u.id + '"><span class="mini__name">' + esc(u.name) + '</span><span class="mini__row"><span class="num">' + money(u.price) + '</span>' + icon('plus') + '</span></button>').join('') + '</div></div>' : '') +
				'</div><div class="drawer__foot"><dl class="totals"><div><dt>Subtotal</dt><dd class="num">' + money(t.sub) + '</dd></div>' + (cur().mode === 'delivery' ? '<div><dt>Delivery</dt><dd class="num">' + money(t.fee) + '</dd></div>' : '') + '<div class="total"><dt>Total</dt><dd class="num">' + money(t.total) + '</dd></div></dl>' +
				(short ? '<p class="field__hint">Add ' + money(s.min - t.sub) + ' more for delivery, or switch to collection.</p>' : '') +
				'<a class="btn btn--primary btn--block btn--split" href="#/checkout" data-action="to-checkout"' + (short ? ' aria-disabled="true"' : '') + '><span>Checkout</span><span class="num">' + money(t.total) + '</span></a>' +
				'<div class="express"><button type="button" class="pay" data-action="express" data-payment="apple">' + icon('apple') + 'Pay</button><button type="button" class="pay pay--g" data-action="express" data-payment="google"><b>G</b>&nbsp;Pay</button></div></div>'
				: '<div class="drawer__scroll"><div class="bag-empty"><div class="bag-empty__icon">' + icon('bag') + '</div><h3>Your bag is empty</h3><p>Pick something tasty from the menu.</p><button type="button" class="btn btn--dark" data-action="close-bag">Browse the menu</button></div></div>') + '</div>';
	};

	/* ---------- Time sheet ---------- */
	const timeEl = $('#timeSheet');
	const openTime = () => { paintTime(); timeEl.showModal(); };
	const paintTime = () => {
		timeEl.innerHTML = '<div class="sheet__panel"><div class="sheet__body"><button type="button" class="sheet__close" data-action="close-time" aria-label="Close">' + icon('close') + '</button><div class="sheet__scroll">' +
			'<h2 id="timeTitle">How and when?</h2><div style="margin-top:18px">' + seg('Order method', [['delivery', 'Delivery', 'bike'], ['collection', 'Collection', 'store']], cur().mode, 'seg--lg') + '</div>' +
			'<div class="slots" role="radiogroup" aria-label="Time"><button type="button" class="slot slot--asap" role="radio" data-action="slot" data-slot="asap" aria-checked="' + (cur().slot === 'asap') + '"><span>As soon as possible</span><small>' + eta() + '</small></button>' +
			slots.map(t => '<button type="button" class="slot" role="radio" data-action="slot" data-slot="' + t + '" aria-checked="' + (cur().slot === t) + '">' + t + '<small>Today</small></button>').join('') + '</div>' +
			'<button type="button" class="btn btn--dark btn--block" style="margin-top:22px" data-action="close-time">Done</button></div></div></div>';
		requestAnimationFrame(placeThumbs);
	};

	/* ---------- Checkout ---------- */
	const viewCheckout = () => {
		const s = shop(), t = tally(), d = cur(), u = state.user, e = state.errors;
		const areas = site.zones();
		const deliveryHint = areas.length ? 'We deliver to ' + esc(areas.join(', ')) + ' postcodes.' : 'Delivery areas are unavailable. You can still order for collection.';
		const fld = (id, label, type, val, cls = '', extra = '') => '<div class="field ' + cls + (e[id] ? ' is-err' : '') + '"><input id="' + id + '" name="' + id + '" type="' + type + '" placeholder=" " value="' + esc(val || '') + '" ' + extra + (e[id] ? ' aria-invalid="true" aria-describedby="' + id + '-e"' : '') + '><label for="' + id + '">' + label + '</label>' + (e[id] ? '<p class="field__err" id="' + id + '-e">' + esc(e[id]) + '</p>' : '') + '</div>';
		const v = state.form || {};
		const saved = savedDelivery();
		const summary = '<div class="co__summary">' + d.bag.map(l => { const it = item(l.id); return '<div class="sum-line"><div class="sum-line__img">' + (it.img ? img(it.img, '') : esc(it.name.slice(0, 1))) + '<span class="sum-line__qty">' + l.qty + '</span></div><div><div class="sum-line__name">' + esc(it.name) + '</div>' + (optText(l) ? '<div class="sum-line__opts">' + esc(optText(l)) + '</div>' : '') + '</div><div class="num">' + money(unit(l) * l.qty) + '</div></div>'; }).join('') +
			'<form class="discount" data-form="discount">' + (d.discount ? '<p class="field__hint is-ok" style="margin:0">' + icon('check') + (d.discount === 'REFER-DEMO' ? ' Referral discount applied: ' + money(t.off) + ' off' : ' WELCOME10 applied: 10% off your first order') + '</p>' : '<div class="field"><input id="code" placeholder=" " autocomplete="off"><label for="code">Discount code</label></div><button type="submit" class="btn btn--soft">Apply</button>') + '</form>' +
			'<dl class="totals"><div><dt>Subtotal</dt><dd class="num">' + money(t.sub) + '</dd></div>' + (t.off ? '<div><dt>Discount</dt><dd class="num">−' + money(t.off) + '</dd></div>' : '') + '<div><dt>' + (d.mode === 'delivery' ? 'Delivery' : 'Collection') + '</dt><dd class="num">' + (t.fee ? money(t.fee) : 'Free') + '</dd></div><div class="total"><dt>Total</dt><dd class="num">' + money(t.total) + '</dd></div></dl>' +
			'<div class="points">' + icon('star') + '<span>You’ll earn <b>' + Math.floor(t.total / 100) * 10 + ' points</b> with this order' + (u.signed ? '.' : ' if you save your details.') + '</span></div></div>';
		return '<button type="button" class="sum-toggle" data-action="sum" aria-expanded="' + state.sumOpen + '" aria-controls="coAside"><span>' + icon('bag') + ' ' + (state.sumOpen ? 'Hide' : 'Show') + ' order summary ' + icon('down') + '</span><b>' + money(t.total) + '</b></button>' +
			'<div class="co"><aside class="co__aside' + (state.sumOpen ? ' is-open' : '') + '" id="coAside" aria-label="Order summary">' + summary + '</aside>' +
			'<form class="co__main" data-form="checkout" novalidate><div>' +
			'<a class="back" href="#/menu">' + icon('back') + 'Back to menu</a>' +
			'<h1 class="co__title">Checkout <span class="co__secure">' + icon('lock') + 'Secure</span></h1>' +
			'<div class="co__express"><p class="co__label">Express checkout</p><div class="express"><button type="button" class="pay" data-action="express" data-payment="apple">' + icon('apple') + 'Pay</button><button type="button" class="pay pay--g" data-action="express" data-payment="google"><b>G</b>&nbsp;Pay</button></div></div>' +
			'<div class="or">or pay with card</div>' +
			'<section class="co__sec"><div class="co__sec-head"><h2 class="co__h">Contact</h2>' + (u.signed ? '' : '<a class="link" href="#/account">Sign in</a>') + '</div>' +
			(u.signed ? '<div class="service-summary">' + icon('user') + '<span><b>' + esc(u.name) + '</b><span>' + esc(u.email) + ' · ' + esc(u.phone) + '</span></span></div>'
				: '<div class="fields">' + fld('email', 'Email', 'email', v.email, 'full', 'autocomplete="email"') + fld('name', 'Full name', 'text', v.name, '', 'autocomplete="name"') + fld('phone', 'Mobile number', 'tel', v.phone, '', 'autocomplete="tel"') + '</div><label class="check"><input type="checkbox" name="offers"> Email me offers and news from ' + esc(s.name) + '</label>') + '</section>' +
			'<section class="co__sec"><h2 class="co__h" style="margin-bottom:12px">Delivery or collection</h2><div class="methods" role="radiogroup" aria-label="Order method">' +
			'<button type="button" class="method" role="radio" aria-checked="' + (d.mode === 'delivery') + '" data-action="method" data-mode="delivery">' + icon('bike') + '<b>Delivery</b><span>' + s.delivery[0] + '–' + s.delivery[1] + ' min · ' + money(s.fee) + '</span></button>' +
			'<button type="button" class="method" role="radio" aria-checked="' + (d.mode === 'collection') + '" data-action="method" data-mode="collection">' + icon('store') + '<b>Collection</b><span>' + s.pickup[0] + '–' + s.pickup[1] + ' min · Free</span></button></div>' +
			(d.mode === 'delivery' ? '<div class="fields" style="margin-top:12px">' + fld('postcode', 'Postcode', 'text', v.postcode || saved?.postcode || (u.signed && areas.length ? areas[0] + ' 1AA' : ''), '', 'autocomplete="postal-code"') + fld('street', 'House number and street', 'text', v.street || saved?.street || (u.signed ? '10 Example Road' : ''), '', 'autocomplete="address-line1"') + fld('dnote', 'Note for the driver (optional)', 'text', v.dnote, 'full') + '</div><p class="field__hint">' + deliveryHint + '</p>'
				: '<div class="service-summary" style="margin-top:12px">' + icon('pin') + '<span><b>' + esc(s.name) + '</b><span>' + esc(site.address()) + '</span></span></div>') + '</section>' +
			'<section class="co__sec"><h2 class="co__h" style="margin-bottom:12px">When</h2><div class="timeline" role="radiogroup" aria-label="Time"><button type="button" class="slot" role="radio" data-action="slot" data-slot="asap" aria-checked="' + (d.slot === 'asap') + '">ASAP<small>' + eta() + '</small></button>' + slots.slice(0, 7).map(tm => '<button type="button" class="slot" role="radio" data-action="slot" data-slot="' + tm + '" aria-checked="' + (d.slot === tm) + '">' + tm + '<small>Today</small></button>').join('') + '</div></section>' +
			'<section class="co__sec"><div class="co__sec-head"><h2 class="co__h">Payment</h2><button type="button" class="link" data-action="sample">Use test card</button></div><div class="card-box"><div class="card-box__head"><span style="display:flex;gap:8px;align-items:center">' + icon('card') + 'Card</span><span class="card-box__brands"><span>VISA</span><span>MC</span><span>AMEX</span></span></div>' +
			'<div class="card-box__body">' + fld('cardno', 'Card number', 'text', v.cardno, 'full', 'inputmode="numeric" autocomplete="cc-number"') + fld('exp', 'Expiry (MM / YY)', 'text', v.exp, '', 'inputmode="numeric" autocomplete="cc-exp"') + fld('cvc', 'Security code', 'text', v.cvc, '', 'inputmode="numeric" autocomplete="cc-csc"') + '</div></div></section>' +
			'<div class="co__pay"><button type="submit" class="btn btn--primary btn--block btn--split"><span>Pay now</span><span class="num">' + money(t.total) + '</span></button><p class="co__fine">' + icon('lock') + ' Prototype: no payment is taken and no order is sent.</p></div>' +
			'<nav class="co__legal" aria-label="Policies"><a href="#/legal/refunds">Refund policy</a><a href="#/legal/privacy">Privacy</a><a href="#/legal/terms">Terms</a><a href="#/legal/allergens">Allergen information</a></nav>' +
			'</div></form></div>';
	};
	const readForm = () => { const f = $('[data-form="checkout"]'); if (!f) return; state.form = Object.assign(state.form || {}, Object.fromEntries(new FormData(f))); };
	const validate = () => {
		const v = state.form || {}, e = {}, u = state.user;
		if (!u.signed) {
			if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.email || '')) e.email = 'Enter an email like name@example.com';
			if (!(v.name || '').trim()) e.name = 'Enter your name';
			if ((v.phone || '').replace(/\D/g, '').length < 10) e.phone = 'Enter a mobile number so we can reach you';
		}
		if (cur().mode === 'delivery') {
			const areas = site.zones();
			const value = (v.postcode || saved?.postcode || (u.signed && areas.length ? areas[0] + ' 1AA' : '')).trim();
			const pc = site.parsePostcode(value);
			if (!value) e.postcode = 'Enter your postcode';
			else if (!pc?.full) e.postcode = 'Enter a full postcode, including the last three characters';
			else if (!areas.length) e.postcode = 'Delivery areas are unavailable. Switch to collection?';
			else if (!areas.includes(pc.area)) e.postcode = 'We deliver to ' + areas.join(', ') + '. Switch to collection?';
			if (!(v.street || (u.signed ? 'x' : '')).trim()) e.street = 'Enter your house number and street';
		}
		if ((v.cardno || '').replace(/\D/g, '').length < 15) e.cardno = 'Enter the long number on your card';
		if (!/^\s*(0[1-9]|1[0-2])\s*\/?\s*\d{2}\s*$/.test(v.exp || '')) e.exp = 'Use MM / YY';
		if (!/^\d{3,4}$/.test((v.cvc || '').trim())) e.cvc = 'The 3 digits on the back';
		return e;
	};
	const place = (wallet = '') => {
		if (!state.user.signed) { if (bagEl.open) bagEl.close(); location.hash = '#/account/checkout'; return; }
		const s = shop(), t = tally(), d = cur(), v = state.form || {}, u = state.user;
		const no = s.prefix + '-' + (1040 + Math.floor(Math.random() * 50));
		const now = new Date(); now.setHours(18, 24, 0, 0); const mins = (d.mode === 'delivery' ? s.delivery : s.pickup)[1];
		const at = d.slot === 'asap' ? new Date(now.getTime() + mins * 60000) : null;
		const time = at ? String(at.getHours()).padStart(2, '0') + ':' + String(at.getMinutes()).padStart(2, '0') : d.slot;
		const saved = savedDelivery();
		const destination = d.mode === 'delivery'
			? (v.street || saved?.street || '10 Example Road') + ', ' + (v.postcode || saved?.postcode || (site.zones()[0] || s.area) + ' 1AA').toUpperCase()
			: site.address();
		state.last = { preset: state.preset, no, mode: d.mode, time, total: t.total, lines: d.bag.map(l => ({ ...l })), name: u.signed ? u.first : ((v.name || (wallet ? 'Alex' : 'there')).split(' ')[0]), email: u.signed ? u.email : (v.email || 'alex@example.test'), address: destination, step: 1, express: Boolean(wallet), credited: state.user.signed };
		state.orders[state.preset].unshift({ no, date: 'Today', mode: d.mode === 'delivery' ? 'Delivery' : 'Collection', status: 'In progress', payment: wallet || 'Demo card', ...t,
			lines: state.last.lines, receiptLines: receiptLines(state.last.lines) });
		if (u.signed) { state.points[state.preset] += Math.floor(t.total / 100) * 10; state.stamps[state.preset] = Math.min(stampTarget(), state.stamps[state.preset] + 1); }
		if (d.discount === 'REFER-DEMO' && u.signed) account().referralUsed = true;
		d.bag = []; d.discount = null; state.form = {}; state.errors = {}; state.sumOpen = false;
		if (bagEl.open) bagEl.close();
		location.hash = '#/order';
	};

	/* ---------- Confirmation ---------- */
	const viewOrder = () => {
		const o = state.last, s = shop();
		const steps = o.mode === 'delivery' ? ['Order placed', 'Accepted', 'Being cooked', 'On its way'] : ['Order placed', 'Accepted', 'Being cooked', 'Ready to collect'];
		return '<section class="done"><div class="wrap done__grid"><div><div class="done__check">' + icon('check') + '</div>' +
			'<h1>Thanks, ' + esc(o.name) + '.<br>Your demo order is in.</h1><p class="done__lede">Here’s how ' + esc(s.name) + ' would confirm your order. This demo simulates the kitchen and receipt.</p>' +
			'<div class="eta"><div class="eta__k">' + (o.mode === 'delivery' ? 'Estimated arrival' : 'Ready to collect at') + '</div><div class="eta__v">' + esc(o.time) + '</div>' +
			'<ol class="track" id="track">' + steps.map((st, i) => '<li class="' + (i < o.step ? 'is-done' : i === o.step ? 'is-now' : '') + '">' + st + '</li>').join('') + '</ol></div></div>' +
			'<div><div class="done__card"><h2>Order ' + esc(o.no) + '</h2>' + o.lines.map(l => { const it = item(l.id); return '<div class="sum-line"><div class="sum-line__img">' + (it.img ? img(it.img, '') : esc(it.name.slice(0, 1))) + '<span class="sum-line__qty">' + l.qty + '</span></div><div><div class="sum-line__name">' + esc(it.name) + '</div>' + (optText(l) ? '<div class="sum-line__opts">' + esc(optText(l)) + '</div>' : '') + '</div><div class="num">' + money(unit(l) * l.qty) + '</div></div>'; }).join('') +
			'<dl class="kv"><div><dt>' + (o.mode === 'delivery' ? 'Delivering to' : 'Collect from') + '</dt><dd>' + esc(o.address) + '</dd></div><div><dt>Demo total</dt><dd class="num">' + money(o.total) + '</dd></div></dl></div>' +
			(state.user.signed ? '<div class="save-card"><h2>+' + Math.floor(o.total / 100) * 10 + ' points added</h2><p>You now have ' + state.points[state.preset] + ' points with ' + esc(s.name) + '.</p><a class="btn btn--dark" href="#/account/rewards">See your rewards</a></div>'
				: '<div class="save-card"><h2>Save your details for next time</h2><p>Reorder in two taps, track orders and earn points on everything you buy. No password needed.</p><button type="button" class="btn btn--dark" data-action="signin-demo">Create account</button></div>') +
			'<a class="btn btn--soft btn--block" style="margin-top:12px" href="#/menu">Back to the menu</a></div></div></section>';
	};
	let trackTimer;
	const runTracker = () => {
		clearInterval(trackTimer);
		trackTimer = setInterval(() => {
			if (!state.last || route().view !== 'order' || state.last.step >= 3) { clearInterval(trackTimer); return; }
			state.last.step++;
			const lis = $$('#track li');
			lis.forEach((li, i) => { li.className = i < state.last.step ? 'is-done' : i === state.last.step ? 'is-now' : ''; });
			if (state.last.step === 3) toast(state.last.mode === 'delivery' ? 'Your order is on its way' : 'Your order is ready to collect');
		}, 3500);
	};

	/* ---------- Account ---------- */
	const receipt = document.createElement('dialog');
	receipt.className = 'sheet sheet--small';
	receipt.setAttribute('aria-labelledby', 'demoReceiptTitle');
	document.body.append(receipt);
	receipt.addEventListener('click', event => {
		if (event.target === receipt) receipt.close();
	});
	const receiptSummary = order => [
		['Subtotal', order.sub],
		...(order.fee ? [['Delivery', order.fee]] : []),
		...(order.off ? [['Discount', -order.off]] : []),
		['Total paid', order.total],
	];
	const openReceipt = order => {
		if (!order) return;
		receipt.innerHTML = '<div class="sheet__panel"><div class="sheet__body tpreview-receipt">' +
			'<button type="button" class="sheet__close" data-action="close-receipt" aria-label="Close receipt">' + icon('close') + '</button>' +
			'<div class="sheet__scroll"><h2 id="demoReceiptTitle">Receipt ' + esc(order.no) + '</h2>' +
			'<p>' + esc(shop().name) + ' · ' + esc(order.date) + ' · ' + esc(order.mode) + '</p>' +
			'<dl class="tpreview-receipt__lines">' + order.receiptLines.map(line => '<div><dt>' + line.qty + '× ' + esc(line.name) + '</dt><dd>' + money(line.total) + '</dd></div>').join('') + '</dl>' +
			'<dl class="tpreview-receipt__totals">' + receiptSummary(order).map(([label, amount]) => '<div><dt>' + label + '</dt><dd>' + money(amount) + '</dd></div>').join('') + '</dl>' +
			'<p>' + esc(order.payment) + ' · Demo receipt</p>' +
			'<button type="button" class="btn btn--primary" data-action="download-receipt" data-no="' + esc(order.no) + '">Download receipt</button></div></div></div>';
		receipt.showModal();
	};
	const downloadReceipt = order => {
		if (!order) return;
		const text = [
			shop().name, 'Demo receipt ' + order.no, order.date + ' · ' + order.mode, '',
			...order.receiptLines.map(line => line.qty + '× ' + line.name + '  ' + money(line.total)),
			'', ...receiptSummary(order).map(([label, amount]) => label + '  ' + money(amount)),
			order.payment,
		].join('\n');
		const url = URL.createObjectURL(new Blob([text], { type: 'text/plain;charset=utf-8' }));
		const link = document.createElement('a');
		link.href = url;
		link.download = 'demo-receipt-' + order.no + '.txt';
		link.click();
		setTimeout(() => URL.revokeObjectURL(url), 1000);
	};
	const viewPayments = orders => '<div class="panel-h"><h2 class="h2">Payment methods</h2></div>' +
		'<div class="tiles">' + account().cards.map((card, index) => '<div class="tile"><div class="tile__row"><b>Visa ending in ' + esc(card) + '</b>' +
			(index === 0 ? '<span class="badge badge--ok">Default</span>' : '') + '</div><p>Sample card · Expires 12/30</p><div class="tpreview-account-actions">' +
			(index ? '<button type="button" class="btn btn--soft" data-action="account-default-card" data-i="' + index + '" aria-label="Make card ending in ' + esc(card) + ' default">Make default</button>' : '') +
			'<button type="button" class="link" data-action="account-remove-card" data-i="' + index + '" aria-label="Remove card ending in ' + esc(card) + '">Remove</button></div></div>').join('') +
		(account().cards.length ? '' : '<div class="tile"><b>No saved payment methods</b></div>') + '</div>' +
		'<button type="button" class="btn btn--primary" data-action="account-add-card">Add sample card</button>' +
		'<div class="panel-h tpreview-payment-activity"><h3 class="h2">Payment history</h3></div>' +
		orders.map(order => '<div class="order"><span class="tpreview-payment-icon" aria-hidden="true">' + icon('card') + '</span><div><div class="order__title">' + esc(order.no) + ' · ' + money(order.total) + '</div>' +
			'<div class="order__meta">' + esc(order.date) + ' · ' + esc(order.payment) + '</div></div>' +
			'<div class="order__actions"><button type="button" class="btn btn--soft" data-action="receipt" data-no="' + esc(order.no) + '">Receipt<span class="sr"> for ' + esc(order.no) + '</span></button></div></div>').join('');
	const addressFields = (record, withLabel) =>
		(withLabel ? '<label>Label<input name="label" value="' + esc(record.label || '') + '" placeholder="Home or Work" required maxlength="45"></label>' : '') +
		'<label>Street address<input name="street" value="' + esc(record.street || '') + '" required maxlength="120"></label>' +
		'<label>Postcode<input name="postcode" value="' + esc(record.postcode || '') + '" required maxlength="12"></label>';
	const viewAddresses = () => {
		const details = account(), edit = details.addressDraft;
		return '<div class="panel-h"><h2 class="h2">Delivery address book</h2></div><div class="tiles">' +
			details.addresses.map((address, index) => '<article class="tile"><div class="tile__row"><b>' + esc(address.label) + '</b>' +
				(index === 0 ? '<span class="badge badge--ok">Default for delivery</span>' : '') + '</div><p>' +
				esc(address.street) + '<br>' + esc(address.postcode) + '</p><div class="tpreview-account-actions">' +
				(index ? '<button type="button" class="btn btn--soft" data-action="account-default-address" data-i="' + index + '">Use for delivery</button>' : '') +
				'<button type="button" class="link" data-action="account-edit-address" data-i="' + index + '" aria-label="Edit ' + esc(address.label) + ' address">Edit</button>' +
				'<button type="button" class="link" data-action="account-remove-address" data-i="' + index + '" aria-label="Remove ' + esc(address.label) + ' address">Remove</button></div></article>').join('') +
			(details.addresses.length ? '' : '<p>No saved delivery addresses yet.</p>') + '</div>' +
			'<form class="tile tpreview-account-form" data-form="account-address"><h3>' + (edit === null ? 'Add a delivery address' : 'Edit delivery address') + '</h3>' +
			addressFields(details.addresses[edit] || {}, true) + '<div class="tpreview-account-actions"><button type="submit" class="btn btn--primary">Save delivery address</button>' +
			(edit === null ? '' : '<button type="button" class="link" data-action="account-cancel-address">Cancel edit</button>') + '</div></form>';
	};
	const viewReferrals = () => {
		const link = new URL(location.pathname, location.origin);
		link.searchParams.set('preview', 'referral');
		return '<div class="panel-h"><h2 class="h2">Refer a friend</h2></div><div class="tile tpreview-account-form"><h3>Earn £5 off a future order</h3>' +
			'<p>Share your link. When a friend signs in and the shop completes their first paid order, a single-use discount appears here.</p>' +
			'<label>Your sample referral link<input id="demo-referral-link" type="url" value="' + esc(link.href) + '" readonly></label>' +
			'<button type="button" class="btn btn--primary" data-action="account-copy-referral">Copy link</button></div>' +
			'<div class="tile tpreview-account-form"><h3>Your referral discounts</h3>' +
			(account().referralUsed ? '<p>Your sample referral discount has been used.</p>' : '<p><code>REFER-DEMO</code> gives you £5 off a demo order while signed in.</p><a class="link" href="#/menu">Try it at checkout</a>') +
			'</div>';
	};
	const viewAccount = tab => {
		const u = state.user, s = shop();
		if (!u.signed) {
			return '<section class="aband"><div class="signin"><div class="signin__icon">' + icon('user') + '</div><h1>Sign in to ' + esc(s.name) + '</h1><p>An account is required to order. Try the demo account without using your own email.</p>' +
				(state.sent ? '<div class="signin__sent"><b>Sign-in link preview</b><p style="margin:6px 0 14px;color:var(--ink-2)">A live shop would send a sign-in link to ' + esc(state.sentTo || u.email) + '.</p><button type="button" class="btn btn--primary btn--block" data-action="signin-demo">Open the demo account</button></div>'
					: '<form data-form="signin"><div class="field"><input id="semail" type="email" placeholder=" " autocomplete="email" required><label for="semail">Email</label></div><button type="submit" class="btn btn--primary btn--block">Preview email sign-in</button><button type="button" class="btn btn--soft btn--block" data-action="signin-demo">Use the demo account</button></form>') + '</div></section>';
		}
		const tabs = [
			['overview', 'Overview', 'home'], ['orders', 'Orders & receipts', 'receipt'], ['billing', 'Billing & delivery', 'pin'],
			['payments', 'Payment methods', 'card'], ['details', 'Profile & password', 'user'], ['addresses', 'Address book', 'home'],
			['messages','Messages & allergies','mail'], ['prefs', 'Preferences', 'shield'], ['referrals', 'Refer a friend', 'gift'], ['rewards', 'Rewards', 'star']
		];
		const orders = state.orders[state.preset];
		const panels = {
			messages:'<div id="sample-account"></div>',
			overview: '<header class="tile tpreview-account-welcome"><div><h2 class="h2">Good to see you, ' + esc(u.first) + '</h2><p>Manage your orders, details and rewards.</p></div>' +
				'<a href="#/menu" class="btn btn--primary">Browse the menu</a></header><dl class="tpreview-account-stats">' +
				[['Orders', orders.length], ['Total spent', money(orders.reduce((sum, order) => sum + order.total, 0))], ['Reward points', state.points[state.preset]]]
					.map(([label, value]) => '<div class="tile"><dt>' + label + '</dt><dd>' + value + '</dd></div>').join('') + '</dl>' +
				'<section class="tile tpreview-account-form"><div class="tile__row"><h3>Recent orders</h3><a href="#/account/orders">View all orders</a></div>' +
				orders.slice(0, 3).map(order => '<div class="tpreview-account-recent"><a href="#/account/orders">' + esc(order.no) + '</a><span>' + esc(order.status) +
					'</span><b>' + money(order.total) + '</b><button type="button" class="link" data-action="receipt" data-no="' + esc(order.no) + '">Receipt<span class="sr"> for ' + esc(order.no) + '</span></button></div>').join('') + '</section>',
			orders: '<div class="panel-h"><h2 class="h2">Order history</h2></div>' + (orders.length ? orders.map((o, i) => '<div class="order"><div class="order__thumbs">' + o.lines.slice(0, 3).map(l => item(l.id).img ? '<span>' + img(item(l.id).img, '') + '</span>' : '<span class="is-blank">' + esc(item(l.id).name.slice(0, 1)) + '</span>').join('') + '</div>' +
				'<div><div class="order__title">' + esc(o.lines.map(l => (l.qty > 1 ? l.qty + '× ' : '') + item(l.id).name).join(', ')) + '</div><div class="order__meta">' + esc(o.no) + ' · ' + esc(o.date) + ' · ' + esc(o.mode) + ' · ' + money(o.total) + ' · ' + esc(o.status) + '</div></div>' +
				'<div class="order__actions"><button type="button" class="btn btn--primary" data-action="reorder" data-i="' + i + '">Reorder</button><button type="button" class="btn btn--soft" data-action="receipt" data-no="' + esc(o.no) + '">Receipt<span class="sr"> for ' + esc(o.no) + '</span></button></div></div>').join('') : '<div class="aempty"><span class="aempty__ic">' + icon('bag') + '</span><h3>No orders yet</h3><p>Your first order with ' + esc(s.name) + ' will show up here, ready to reorder in one tap.</p><a class="btn btn--primary" href="#/menu">See the menu</a></div>'),
			payments: viewPayments(orders),
			rewards: '<div class="panel-h"><h2 class="h2">Rewards</h2></div><div class="pass"><div class="pass__top"><span>' + esc(s.name) + ' Rewards</span>' + icon('star') + '</div><div class="pass__pts">' + state.points[state.preset] + '<small>points</small></div><div class="pass__val">Worth ' + money(state.points[state.preset]) + ' off your next order</div>' +
				'<div class="stamps" role="img" aria-label="' + state.stamps[state.preset] + ' of '+stampTarget()+' stamps">' + Array.from({ length: stampTarget() }, (_, i) => '<span class="' + (i < state.stamps[state.preset] ? 'is-on' : '') + '">' + (i < state.stamps[state.preset] ? icon('check') : '') + '</span>').join('') + '</div>' +
				'<div class="pass__foot">' + stampProgress(state.stamps[state.preset]) + '</div></div>' +
				'<div class="tiles" style="margin-top:20px"><div class="tile"><b>10 points per £1</b><p>On every order you place direct, never through an app.</p></div><div class="tile"><b>Birthday treat</b><p>A free dessert in your birthday week.</p></div></div>',
			addresses: viewAddresses(),
			billing: '<div class="panel-h"><h2 class="h2">Billing & delivery</h2></div><form class="tile tpreview-account-form" data-form="account-billing"><h3>Billing address</h3>' +
				addressFields(account().billing, false) + '<div class="tpreview-account-actions"><button type="submit" class="btn btn--primary">Save billing address</button><a class="link" href="#/account/addresses">Manage delivery addresses</a></div></form>',
			referrals: viewReferrals(),
			prefs: '<div class="panel-h"><h2 class="h2">Preferences</h2></div><p style="color:var(--ink-2);margin:-4px 0 14px">Flag dishes that contain these. We’ll warn you on the menu and before you add them.</p><div class="list">' +
				ALLERGENS.map(a => '<div class="toggle-row"><span class="toggle-row__text"><b>' + a + '</b></span><button type="button" class="switch" role="switch" aria-checked="' + state.prefs.allergens.has(a) + '" aria-label="Flag ' + a + '" data-action="allergen" data-a="' + a + '"></button></div>').join('') + '</div>' +
				'<h3 style="font-size:19px;font-weight:650;margin:26px 0 12px">Notifications</h3><div class="list"><div class="toggle-row"><span class="toggle-row__text"><b>Order updates by text</b><small>When your order is accepted, ready or on its way</small></span><button type="button" class="switch" role="switch" aria-checked="' + state.prefs.sms + '" data-action="pref" data-k="sms" aria-label="Order updates by text"></button></div><div class="toggle-row"><span class="toggle-row__text"><b>Offers by email</b><small>No more than one a week</small></span><button type="button" class="switch" role="switch" aria-checked="' + state.prefs.offers + '" data-action="pref" data-k="offers" aria-label="Offers by email"></button></div></div>' +
				'<section class="tile tpreview-account-form"><h3>Delete your account</h3><p>A live shop sends an email to confirm the request. The shop then reviews and closes the account.</p><button type="button" class="btn btn--soft" data-action="account-preview-delete">Preview account deletion</button></section>',
			details: '<div class="panel-h"><h2 class="h2">Profile & password</h2></div><form class="fields" data-form="details" style="max-width:560px"><div class="field full"><input id="dname" placeholder=" " value="' + esc(u.name) + '"><label for="dname">Full name</label></div><div class="field"><input id="demail" type="email" placeholder=" " value="' + esc(u.email) + '"><label for="demail">Email</label></div><div class="field"><input id="dphone" type="tel" placeholder=" " value="' + esc(u.phone) + '"><label for="dphone">Mobile</label></div><div class="full"><button type="submit" class="btn btn--dark">Save changes</button></div></form>' +
				'<section class="tile tpreview-account-form"><h3>Change password</h3><p>Enter your current password and a new password on a live shop.</p><button type="button" class="btn btn--soft" data-action="account-preview-password">Preview password change</button></section>',
		};
		return '<section class="acct wrap tpreview-account"><h1 class="h2">My account</h1><div class="acct__grid"><nav class="acct__nav" aria-label="Account">' +
			tabs.map(([id, label, ic]) => '<a href="#/account/' + id + '"' + (tab === id ? ' aria-current="page"' : '') + '>' + icon(ic) + label + '</a>').join('') +
			'<a href="#/account" class="signout" data-action="signout">Sign out</a></nav><div class="tpreview-account-content">' +
			(panels[tab] || panels.overview) + '</div></div></section>';
	};

	/* ---------- Events ---------- */
	const setMode = m => { cur().mode = m; state.errors = {}; };
	document.addEventListener('click', e => {
		const segBtn = e.target.closest('[data-seg]');
		if (segBtn) {
			setMode(segBtn.dataset.value);
			if (route().view === 'checkout') readForm();
			render();
			if (timeEl.open) paintTime();
			if (bagEl.open) paintBag();
			toast(segBtn.dataset.value === 'delivery' ? 'Delivery · ' + eta() : 'Collection · ' + eta());
			return;
		}
		const a = e.target.closest('[data-action]');
		if (!a) return;
		const act = a.dataset.action;
		switch (act) {
			case 'item': if (e.target.closest('.item__add') && !item(a.dataset.id).choice && !item(a.dataset.id).sold) quickAdd(a.dataset.id); else openItem(a.dataset.id); break;
			case 'quick': quickAdd(a.dataset.id); break;
			case 'close-sheet': sheetEl.close(); break;
			case 'choice': state.sheet.choice = +a.dataset.i; state.sheet.note = ($('#note', sheetEl) || {}).value || ''; paintSheet(); $$('.choice', sheetEl)[+a.dataset.i].focus(); break;
			case 'extra': { const i = +a.dataset.i; state.sheet.note = ($('#note', sheetEl) || {}).value || ''; state.sheet.extras.has(i) ? state.sheet.extras.delete(i) : state.sheet.extras.add(i); paintSheet(); $('[data-action="extra"][data-i="' + i + '"]', sheetEl).focus(); break; }
			case 'qty': state.sheet.qty = Math.max(1, state.sheet.qty + +a.dataset.d); state.sheet.note = ($('#note', sheetEl) || {}).value || ''; paintSheet(); $('[data-action="qty"][data-d="' + a.dataset.d + '"]', sheetEl).focus(); break;
			case 'add': addFromSheet(); break;
			case 'open-bag': openBag(); break;
			case 'close-bag': bagEl.close(); break;
			case 'line-qty': { const l = cur().bag[+a.dataset.i]; l.qty += +a.dataset.d; if (l.qty < 1) cur().bag.splice(+a.dataset.i, 1); paintBag(); updateBag(); break; }
			case 'edit-line': bagEl.close(); openItem(cur().bag[+a.dataset.i].id, +a.dataset.i); break;
			case 'to-checkout': if (a.getAttribute('aria-disabled') === 'true') { e.preventDefault(); toast('Add a little more for delivery'); } else bagEl.close(); break;
			case 'open-time': if (bagEl.open) bagEl.close(); openTime(); break;
			case 'close-time': timeEl.close(); break;
			case 'slot': cur().slot = a.dataset.slot; if (timeEl.open) paintTime(); if (route().view === 'checkout') { readForm(); render(); } renderChrome(); break;
			case 'method': readForm(); setMode(a.dataset.mode); render(); break;
			case 'cat': { state.cat = a.dataset.cat; const t = a.dataset.cat === 'all' ? $('.menu') : $('#cat-' + a.dataset.cat); if (t) t.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' }); $$('[data-action="cat"]').forEach(p => p.setAttribute('aria-current', p === a)); break; }
			case 'shelf': { const tr = $('#shelf'); tr.scrollBy({ left: tr.clientWidth * 0.8 * +a.dataset.dir, behavior: reduce ? 'auto' : 'smooth' }); break; }
			case 'sum': state.sumOpen = !state.sumOpen; readForm(); render(); break;
			case 'sample': readForm(); Object.assign(state.form, { email: state.form.email || 'alex@example.test', name: state.form.name || 'Alex Taylor', phone: state.form.phone || '07700 900123', postcode: state.form.postcode || (site.zones()[0] || shop().area) + ' 1AA', street: state.form.street || '10 Example Road', cardno: '4242 4242 4242 4242', exp: '12 / 28', cvc: '123' }); state.errors = {}; render(); toast('Test card added'); break;
			case 'express': if (!cur().bag.length) break; if (cur().mode === 'delivery' && tally().sub < shop().min) { toast('Add a little more for delivery'); break; } place(a.dataset.payment === 'google' ? 'Google Pay' : 'Apple Pay'); break;
			case 'signin-demo':
				state.user.signed = true;
				if (state.last?.preset === state.preset && !state.last.credited) {
					state.last.credited = true;
					state.points[state.preset] += Math.floor(state.last.total / 100) * 10;
					state.stamps[state.preset] = Math.min(stampTarget(), state.stamps[state.preset] + 1);
				}
				state.sent = false;
				if (route().view === 'account' && route().tab === 'checkout' && cur().bag.length) { location.hash = '#/checkout'; return; }
				toast('Signed in as ' + state.user.first);
				if (route().view === 'order' || route().view === 'account' && location.hash.startsWith('#/account/')) render(true);
				else location.hash = '#/account/overview';
				break;
			case 'signout':
				e.preventDefault();
				state.user.signed = false;
				if (cur().discount === 'REFER-DEMO') cur().discount = null;
				render(); toast('Signed out'); break;
			case 'reorder': { const o = state.orders[state.preset][+a.dataset.i]; o.lines.forEach(l => cur().bag.push({ ...l, extras: [...l.extras] })); updateBag(); bump(); if (sideOn()) toast('Added your last order'); else openBag(); break; }
			case 'fav': { const F = favs(), id = a.dataset.id, on = !F.has(id); on ? F.add(id) : F.delete(id); saveFavs(); $$('.fav[data-id="' + id + '"]').forEach(b => { b.setAttribute('aria-pressed', on); b.classList.remove('is-pop'); void b.offsetWidth; if (on) b.classList.add('is-pop'); }); $$('[data-fav-count]').forEach(x => { x.textContent = F.size; }); toast(on ? 'Saved to favourites' : 'Removed from favourites'); if (state.favOnly && !on) redrawMenu(); break; }
			case 'fav-only': state.favOnly = !state.favOnly; redrawMenu(); break;
			case 'diet': state.diet = state.diet === a.dataset.d ? null : a.dataset.d; redrawMenu(); break;
			case 'clear-filters': state.diet = null; state.favOnly = false; state.query = ''; redrawMenu(); break;
			case 'receipt': if (state.user.signed) openReceipt(state.orders[state.preset].find(order => order.no === a.dataset.no)); break;
			case 'close-receipt': receipt.close(); break;
			case 'download-receipt': if (state.user.signed) downloadReceipt(state.orders[state.preset].find(order => order.no === a.dataset.no)); break;
			case 'allergen': { const x = a.dataset.a; state.prefs.allergens.has(x) ? state.prefs.allergens.delete(x) : state.prefs.allergens.add(x); a.setAttribute('aria-checked', state.prefs.allergens.has(x)); break; }
			case 'pref': { const k = a.dataset.k; state.prefs[k] = !state.prefs[k]; a.setAttribute('aria-checked', state.prefs[k]); break; }
			case 'account-default-card':
			case 'account-default-address': {
				const records = act.endsWith('-card') ? account().cards : account().addresses;
				const index = Number(a.dataset.i);
				if (!state.user.signed || !records[index]) break;
				records.unshift(records.splice(index, 1)[0]);
				if (act.endsWith('-address')) account().addressDraft = null;
				render(); toast('Default updated'); break;
			}
			case 'account-remove-card':
			case 'account-remove-address': {
				if (!state.user.signed) break;
				const records = act.endsWith('-card') ? account().cards : account().addresses;
				records.splice(Number(a.dataset.i), 1);
				account().addressDraft = null;
				render(); toast('Removed from this demo account'); break;
			}
			case 'account-add-card': {
				if (!state.user.signed) break;
				const card = ['6003', '1881', '4242'].find(lastFour => !account().cards.includes(lastFour));
				if (card) { account().cards.push(card); render(); toast('Sample card added'); }
				else toast('All sample cards are saved');
				break;
			}
			case 'account-edit-address':
			case 'account-cancel-address':
				if (!state.user.signed) break;
				account().addressDraft = act === 'account-edit-address' ? Number(a.dataset.i) : null;
				render(); $('[data-form="account-address"] input')?.focus(); break;
			case 'account-copy-referral': {
				const field = $('#demo-referral-link');
				if (!field) break;
				if (navigator.clipboard) navigator.clipboard.writeText(field.value).then(() => toast('Sample referral link copied'), () => { field.focus(); field.select(); });
				else { field.focus(); field.select(); }
				break;
			}
			case 'account-preview-delete': toast('Preview: a live shop would email you to confirm'); break;
			case 'account-preview-password': toast('Preview: a live shop verifies your current password'); break;
			default: site.onAction(act, a, e);
		}
	});
	document.addEventListener('submit', e => {
		const f = e.target.dataset.form;
		if (!f) return;
		e.preventDefault();
		if (f === 'contact') {
			const fields=new FormData(e.target);
			const linked=state.user.signed && String(fields.get('email')).trim().toLowerCase()===state.user.email.toLowerCase();
			if(site.onSubmit(f,e)&&state.contactSent){
				window.TSPreview.contact(linked,String(fields.get('msg')||''));
			}
			return;
		}
		if (site.onSubmit(f, e)) return;
		if (f === 'checkout') {
			readForm();
			state.errors = validate();
			if (Object.keys(state.errors).length) { render(); const first = $('.field.is-err input'); if (first) { first.focus(); first.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' }); } return; }
			place(false);
		} else if (f === 'discount') {
			const c = ($('#code').value || '').trim().toUpperCase();
			if (c === 'WELCOME10' || c === 'REFER-DEMO' && state.user.signed && !account().referralUsed) {
				cur().discount = c; readForm(); render(); toast(c === 'REFER-DEMO' ? 'Referral discount applied' : '10% off applied');
			} else toast('That code isn’t valid for this order. Try WELCOME10');
		} else if (f === 'signin') {
			state.sentTo = $('#semail').value || state.user.email; state.sent = true; render(); $('.signin__sent button').focus();
		} else if (f === 'account-address' || f === 'account-billing') {
			if (!state.user.signed) return;
			const input = new FormData(e.target);
			const address = { street: input.get('street').trim(), postcode: input.get('postcode').trim().toUpperCase() };
			if (!address.street || !address.postcode) { toast('Enter a street and postcode'); return; }
			if (f === 'account-billing') account().billing = address;
			else {
				const details = account();
				address.label = input.get('label').trim();
				if (!address.label) { toast('Enter an address label'); return; }
				if (details.addressDraft === null) details.addresses.push(address);
				else details.addresses[details.addressDraft] = address;
				details.addressDraft = null;
			}
			render(); toast('Sample address saved');
		} else if (f === 'details') {
			state.user.name = $('#dname').value || state.user.name; state.user.first = state.user.name.split(' ')[0]; state.user.email = $('#demail').value || state.user.email; state.user.phone = $('#dphone').value || state.user.phone; render(); toast('Details saved');
		}
	});
	document.addEventListener('input', e => {
		if (e.target.id === 'q') {
			state.query = e.target.value;
			const pos = e.target.selectionStart;
			swapMenu();
			const q = $('#q'); q.focus(); q.setSelectionRange(pos, pos);
			const m = $('.menu'); if (m && state.query) m.scrollIntoView({ block: 'start' });
		}
	});
	// Close dialogs by clicking the backdrop.
	[sheetEl, bagEl, timeEl].forEach(d => d.addEventListener('click', e => { if (e.target === d) d.close(); }));

	const site = window.TSSite({ state, presets, esc, icon, money, toast, item, render: () => render(), setMode, route });
	// App-style layout (layout-app.js) reads the shop through this; it never changes the data itself.
	window.TS_APP = { state, presets, shop, cur, item, money, esc, icon, srcOf, favs, count, tally, route, toast, render: () => render() };
	render();
})();
