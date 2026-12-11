/* Takeaway storefront: the small amount of behaviour the server-rendered looks need.
   Hero rotator, word fit, panels, menu filters, the basket (WooCommerce Store API) and the contact form.
   Reads window.TT_STORE (TT_Cart::config). No dependencies. */
(() => {
	'use strict';
	const S = window.TT_STORE || { ui: {}, items: {}, state: { open: true } };
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const body = document.body;
	const ui = (k, v = {}) => String(S.ui[k] || '').replace(/\{(\w+)\}/g, (m, n) => (n in v ? v[n] : m));
	const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const money = p => '£' + (p / 100).toFixed(2);

	/* ---------- Toast ---------- */
	let toastEl;
	const toast = msg => {
		if (!toastEl) { toastEl = Object.assign(document.createElement('div'), { className: 'toast' }); toastEl.setAttribute('role', 'status'); body.appendChild(toastEl); }
		toastEl.textContent = msg; toastEl.classList.add('is-on');
		clearTimeout(toast.t); toast.t = setTimeout(() => toastEl.classList.remove('is-on'), 2600);
	};

	/* ---------- Hero word fit and rotator ---------- */
	const fitWord = () => {
		const w = $('.hh__word'), box = $('.hh__in'); if (!w || !box) return;
		box.style.removeProperty('--fs');
		const fs = parseFloat(getComputedStyle(w).fontSize); let best = 420;
		$$('.hh__w', w).forEach(sp => { const r = document.createRange(); r.selectNodeContents(sp); const tw = r.getBoundingClientRect().width; if (tw) best = Math.min(best, fs * w.clientWidth / tw * 0.985); });
		box.style.setProperty('--fs', best.toFixed(1) + 'px');
	};
	addEventListener('resize', fitWord, { passive: true });
	if (document.fonts) { document.fonts.ready.then(fitWord); document.fonts.addEventListener('loadingdone', fitWord); }
	fitWord();

	const HERO_MS = 5200;
	let heroAt = performance.now();
	const heroGo = (i, user) => {
		const sl = $$('.hh__slide'); if (sl.length < 2) return;
		const n = sl.length, cur = sl.findIndex(x => x.classList.contains('is-on')); i = (i + n) % n; if (i === cur) return;
		const stage = $('.hh__stage'); stage.style.setProperty('--dir', user && i < cur ? -1 : 1);
		sl.forEach((x, k) => { const on = k === i; x.classList.toggle('is-on', on); x.classList.toggle('is-out', k === cur); x.setAttribute('aria-hidden', String(!on)); const st = $('.sticker', x); if (st) st.tabIndex = on ? 0 : -1; });
		$$('.hh__w').forEach((x, k) => { x.classList.toggle('is-on', k === i); x.classList.toggle('is-out', k === cur); });
		$$('.hh__thumb').forEach((x, k) => x.setAttribute('aria-selected', String(k === i)));
		heroAt = performance.now();
	};
	const heroPaused = () => { const hh = $('.hh'); return !hh || document.hidden || hh.matches(':hover') || (hh.contains(document.activeElement) && document.activeElement !== body) || body.classList.contains('nav-open'); };
	if (!reduce && $$('.hh__slide').length > 1) setInterval(() => {
		const th = $('.hh__thumbs'), p = heroPaused(); if (th) th.classList.toggle('is-paused', p);
		if (p) { heroAt += 250; return; }
		if (performance.now() - heroAt >= HERO_MS) heroGo($$('.hh__slide').findIndex(x => x.classList.contains('is-on')) + 1);
	}, 250);
	document.addEventListener('keydown', e => {
		if (!e.target.closest || !e.target.closest('.hh__thumbs') || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) return;
		e.preventDefault(); const t = $$('.hh__thumb'), j = (t.indexOf(e.target) + (e.key === 'ArrowRight' ? 1 : -1) + t.length) % t.length; heroGo(j, true); t[j].focus();
	});
	let swX = 0, swY = 0;
	document.addEventListener('touchstart', e => { const st = e.target.closest && e.target.closest('.hh__stage'); swX = st ? e.touches[0].clientX : 0; swY = st ? e.touches[0].clientY : 0; }, { passive: true });
	document.addEventListener('touchend', e => {
		if (!swX) return; const dx = e.changedTouches[0].clientX - swX, dy = e.changedTouches[0].clientY - swY; swX = 0;
		if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy) * 1.3) return;
		heroGo($$('.hh__slide').findIndex(x => x.classList.contains('is-on')) + (dx < 0 ? 1 : -1), true);
	});
	if (!reduce) setInterval(() => { const q = $$('.hrev__q'); if (q.length < 2 || document.hidden) return; const i = q.findIndex(x => x.classList.contains('is-on')); q[i].classList.remove('is-on'); q[i].setAttribute('aria-hidden', 'true'); q[(i + 1) % q.length].classList.add('is-on'); q[(i + 1) % q.length].removeAttribute('aria-hidden'); }, 5200);
	if (reduce || localStorage.getItem('tt-still') === '1') { body.classList.add('is-still'); const b = $('[data-action="still"]'); if (b) b.setAttribute('aria-pressed', 'true'); }
	const reels = $('#reels');
	if (reels && !reduce && 'IntersectionObserver' in window) {
		const io = new IntersectionObserver(es => es.forEach(e => e.target.classList.toggle('is-live', e.isIntersecting)), { threshold: 0.6 });
		$$('.reel', reels).forEach(x => io.observe(x));
	}

	if (sessionStorage.getItem('tt-promo-x') === '1') { const p = $('#promo'); if (p) p.hidden = true; body.classList.remove('has-promo'); }

	/* ---------- Header panels ---------- */
	const panelBtn = id => $(id === 'socPanel' ? '[data-action="toggle-social"]' : '[data-action="open-nav"]');
	const closePanels = focus => {
		const sp = $('#socPanel'), np = $('#navPanel');
		if (sp && !sp.hidden) { sp.hidden = true; const t = panelBtn('socPanel'); if (t) { t.setAttribute('aria-expanded', 'false'); if (focus) t.focus({ preventScroll: true }); } }
		if (np && body.classList.contains('nav-open')) {
			body.classList.remove('nav-open'); const t = panelBtn('navPanel'); if (t) { t.setAttribute('aria-expanded', 'false'); if (focus) t.focus({ preventScroll: true }); }
			setTimeout(() => { if (!body.classList.contains('nav-open')) np.hidden = true; }, reduce ? 0 : 420);
		}
	};
	const openSocial = () => {
		const sp = $('#socPanel'); if (!sp) return; if (!sp.hidden) { closePanels(true); return; }
		closePanels(); sp.hidden = false; panelBtn('socPanel').setAttribute('aria-expanded', 'true');
		const f = $('a, button', sp); if (f) f.focus({ preventScroll: true });
	};
	const openNav = () => {
		const np = $('#navPanel'); if (!np) return; if (body.classList.contains('nav-open')) { closePanels(true); return; }
		closePanels(); np.hidden = false;
		requestAnimationFrame(() => requestAnimationFrame(() => body.classList.add('nav-open')));
		panelBtn('navPanel').setAttribute('aria-expanded', 'true');
		const f = $('a, button', np); if (f) setTimeout(() => f.focus({ preventScroll: true }), 60);
	};
	document.addEventListener('keydown', e => { if (e.key === 'Escape') closePanels(true); });
	document.addEventListener('click', e => { const sp = $('#socPanel'); if (sp && !sp.hidden && !e.target.closest('#socPanel, [data-action="toggle-social"]')) closePanels(); });
	const navState = () => body.classList.toggle('is-scrolled', scrollY > 8);
	addEventListener('scroll', navState, { passive: true }); navState();

	/* ---------- Menu: categories, filters, search, favourites ---------- */
	const favs = () => new Set(JSON.parse(localStorage.getItem('tt-favs') || '[]'));
	const F = { cat: 'all', diet: '', fav: false, q: '', allergens: [] };
	const DIETS = { veggie: ['Vegetarian', 'Vegan'], vegan: ['Vegan'], halal: ['Halal'], spicy: ['Spicy'] };
	const containsAvoidedAllergen = item => (item.dataset.allergens || '').split(' ').some(id => F.allergens.includes(id));
	const filterMenu = () => {
		const fv = favs();
		$$('.menu__sec').forEach(sec => {
			let shown = 0;
			$$('.iw', sec).forEach(w => {
				const it = $('.item', w), text = it.textContent.toLowerCase(), tag = ($('.tag--accent', it) || {}).textContent || '';
				const ok = (!F.q || text.includes(F.q)) && (!F.diet || DIETS[F.diet].includes(tag)) && (!F.fav || fv.has(it.dataset.id)) && (F.cat === 'all' || F.cat === sec.dataset.cat) && !containsAvoidedAllergen(it);
				w.hidden = !ok; if (ok) shown++;
			});
			sec.hidden = !shown;
		});
		const shelf = $('.shelf');
		if (shelf) {
			const cards = $$('.cw', shelf);
			cards.forEach(card => { card.hidden = containsAvoidedAllergen($('.card', card)); });
			shelf.hidden = !!(F.q || F.diet || F.fav) || cards.every(card => card.hidden);
		}
		$$('[data-action="cat"]').forEach(b => b.setAttribute('aria-current', String(b.dataset.cat === F.cat)));
		$$('[data-action="diet"]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.d === F.diet)));
		const fb = $('[data-action="fav-only"]'); if (fb) fb.setAttribute('aria-pressed', String(F.fav));
	};
	const paintFavs = () => {
		const fv = favs();
		$$('[data-action="fav"]').forEach(b => b.setAttribute('aria-pressed', String(fv.has(b.dataset.id))));
		$$('[data-fav-count]').forEach(n => { n.textContent = fv.size; });
	};
	const q = $('#q');
	const readMenuURL = () => {
		if (!q && !$('.menu__sec')) return;
		const params = new URLSearchParams(location.search);
		const category = params.get('category') || (location.hash.startsWith('#cat-') ? location.hash.slice(5) : '');
		F.cat = $$('.menu__sec').some(section => section.dataset.cat === category) ? category : 'all';
		if (q) q.value = (params.get('q') || '').slice(0, 120);
		F.q = q?.value.trim().toLowerCase() || '';
		filterMenu();
	};
	const saveMenuURL = (key, value, step = false) => {
		const url = new URL(location.href);
		if (value) url.searchParams.set(key, value);
		else url.searchParams.delete(key);
		if (key === 'category' && url.hash.startsWith('#cat-')) url.hash = '';
		if (step) history.pushState(null, '', url);
		else history.replaceState(null, '', url);
	};
	q?.addEventListener('input', () => {
		F.q = q.value.trim().toLowerCase();
		saveMenuURL('q', q.value.trim());
		filterMenu();
	});
	addEventListener('popstate', readMenuURL);
	readMenuURL();
	document.addEventListener('tt:allergens', e => { F.allergens = e.detail; filterMenu(); });
	paintFavs();

	/* ---------- Basket (WooCommerce Store API) ---------- */
	let nonce = S.nonce;
	let updatingQuantity = false;
	const api = (path, opts = {}) => fetch(S.api + path, {
		credentials: 'same-origin', ...opts,
		headers: { 'Content-Type': 'application/json', Nonce: nonce, ...(opts.headers || {}) },
	}).then(async r => { const n = r.headers.get('Nonce'); if (n) nonce = n; const j = await r.json().catch(() => ({})); if (!r.ok) throw j; return j; });
	const minor = (v, c) => Math.round(Number(v) * 100 / Math.pow(10, (c && c.currency_minor_unit) || 2));
	const errorText = error => error?.message ? String(error.message).replace(/<[^>]+>/g, '') : ui('addFailed');
	const paintBag = c => {
		const n = c ? c.items_count : 0;
		$$('[data-bag-count]').forEach(x => { x.textContent = n; });
		const btn = $('[data-action="open-bag"]'); if (btn) btn.setAttribute('aria-label', ui(n === 1 ? 'openBagOne' : 'openBag', { n }));
		$$('[data-bag-label]').forEach(x => { x.textContent = ui(n === 1 ? 'itemCount' : 'itemsCount', { n }); });
		const bar = $('#bagbar'); if (bar) bar.hidden = n < 1;
		document.body.classList.toggle('has-bag', n > 0 && !!bar);
		if (!c) return;
		const t = c.totals || {};
		$$('[data-bag-total]').forEach(x => { x.textContent = money(minor(t.total_price, t)); });
		const lines = c.items.map(l => '<div class="sline"><div class="sline__img">' + (l.images && l.images[0] ? '<img src="' + esc(l.images[0].thumbnail) + '" alt="">' : esc(l.name.slice(0, 1))) + '</div><div><div class="sline__name">' + esc(l.name) + '</div>'
			+ (l.item_data?.length ? '<dl class="sline__options">' + l.item_data.map(item => '<div><dt>' + esc(item.key) + '</dt><dd>' + esc(item.value) + '</dd></div>').join('') + '</dl>' : '')
			+ '<div class="stepper stepper--sm"><button type="button" data-action="line-qty" data-step="-1" data-key="' + esc(l.key) + '" data-q="' + (l.quantity - 1) + '" aria-label="' + esc(ui(l.quantity < 2 ? 'removeItem' : 'oneFewer', { name: l.name })) + '"><svg class="i" aria-hidden="true"><use href="#i-' + (l.quantity < 2 ? 'close' : 'minus') + '"/></svg></button><output>' + l.quantity + '</output>'
			+ '<button type="button" data-action="line-qty" data-step="1" data-key="' + esc(l.key) + '" data-q="' + (l.quantity + 1) + '" aria-label="' + esc(ui('oneMore', { name: l.name })) + '"><svg class="i" aria-hidden="true"><use href="#i-plus"/></svg></button></div></div>'
			+ '<div class="sline__price num">' + money(minor(l.totals.line_subtotal, l.totals)) + '</div></div>').join('');
		$$('#sbag, [data-bag-content]').forEach(bag => {
			const empty = $('.sbag__empty', bag), old = $('.sbag__filled', bag);
			const focused = old?.contains(document.activeElement) ? document.activeElement : null;
			if (old) old.remove();
			if (empty) empty.hidden = c.items.length > 0;
			if (!c.items.length) {
				if (focused) ($('.sbag__empty a', bag) || $('button', bag) || $('#tt-basket form button'))?.focus();
				return;
			}
			const wrap = document.createElement('div'); wrap.className = 'sbag__filled';
			wrap.innerHTML = '<div class="sbag__lines">' + lines + '</div><dl class="totals"><div><dt>' + esc(ui('subtotal')) + '</dt><dd class="num">' + money(minor(t.total_items, t)) + '</dd></div><div class="total"><dt>' + esc(ui('total')) + '</dt><dd class="num">' + money(minor(t.total_price, t)) + '</dd></div></dl>'
				+ '<a class="btn btn--primary btn--block btn--split" href="' + esc(S.checkoutUrl) + '"><span>' + esc(ui('checkout')) + '</span><span class="num">' + money(minor(t.total_price, t)) + '</span></a>';
			bag.appendChild(wrap);
			if (focused) {
				const same = $$('[data-step]', wrap).find(b => b.dataset.key === focused.dataset.key && b.dataset.step === focused.dataset.step);
				(same || $('button, a', wrap))?.focus({ preventScroll: true });
			}
		});
	};
	const loadBag = () => api('cart').then(paintBag).catch(() => {});
	const addItem = (data, name) => modeSave
		.then(() => api('cart/add-item', { method: 'POST', body: JSON.stringify(data) }))
		.then(c => { paintBag(c); toast(ui('addedToBag', { name })); });
	const ready = S.api ? loadBag() : Promise.resolve();

	/* ---------- Fulfilment preference shared with WooCommerce ---------- */
	const methodDialog = $('#tt-method');
	const methods = $$('[data-seg="method"], [data-action="pc-mode"]');
	const modeValue = b => b.dataset.value || b.dataset.mode;
	const updateMode = mode => {
		methods.forEach(b => {
			b.setAttribute('aria-pressed', String(modeValue(b) === mode));
			if (S.fulfilment) b.disabled = !S.fulfilment.allowed.includes(modeValue(b));
		});
		$$('.pc__row input').forEach(input => {
			input.hidden = mode === 'collection';
			input.disabled = input.hidden;
			if (input.labels?.[0]) input.labels[0].hidden = input.hidden;
		});
		$$('[data-form="postcode"] [name="ttos_fulfilment_method"]').forEach(input => { input.value = mode; });
		const label = methods.find(b => modeValue(b) === mode)?.textContent.trim();
		if (label) $$('[data-method-label]').forEach(el => { el.textContent = label; });
	};
	let mode = S.fulfilment?.method || 'delivery';
	let modeSave = ready;
	let modePending = false;
	let confirmed = S.fulfilment?.confirmed || '';
	updateMode(mode);
	const chooseMode = next => {
		if (S.fulfilment && !S.fulfilment.allowed.includes(next)) return;
		mode = next;
		updateMode(mode);
	};
	const setMode = (picker, next) => {
		modePending = true;
		const error = $('.pc__error', picker);
		const submit = $('button[type="submit"]', picker);
		error.hidden = true;
		submit.disabled = true;
		const form = new URLSearchParams(new FormData(picker));
		form.set('ttos_async', '1');
		modeSave = ready.then(() => fetch(S.fulfilment.url, { method: 'POST', credentials: 'same-origin', body: form }))
			.then(async response => {
				const result = await response.json();
				if (!response.ok || !result.success) throw new Error(result.data?.message || ui('fulfilmentFailed'));
				confirmed = result.data.method;
				chooseMode(confirmed);
				return true;
			})
			.catch(fault => {
				chooseMode(next);
				error.hidden = false;
				error.textContent = fault.message || ui('fulfilmentFailed');
				return false;
			})
			.finally(() => { modePending = false; submit.disabled = false; });
		return modeSave;
	};
	document.addEventListener('submit', e => {
		const picker = e.target.closest('[data-form="postcode"]');
		if (!picker || !S.fulfilment) return;
		e.preventDefault();
		if (modePending) return;
		setMode(picker, mode).then(ok => {
			if (!ok) return;
			if (methodDialog?.contains(picker) && !methodDialog.dataset.start) {
				methodDialog.close();
				loadBag();
				return;
			}
			location.href = picker.action;
		});
	});
	document.addEventListener('click', e => {
		if (!modePending || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
		const link = e.target.closest('a[href]');
		if (link && link.origin === location.origin && (!link.target || link.target === '_self') && !link.hasAttribute('download')) {
			e.preventDefault();
			modeSave.then(ok => { if (ok !== false) location.href = link.href; });
		}
	});
	const drawer = $('#tt-basket');
	let bagOpener;
	drawer?.addEventListener('close', () => bagOpener?.focus({ preventScroll: true }));
	const openMethod = (start = false) => {
		if (!methodDialog?.showModal || methodDialog.open) return false;
		methodDialog.dataset.start = start ? '1' : '';
		methodDialog.showModal();
		return true;
	};

	/* ---------- Configured product options ---------- */
	const config = $('#tt-configure'), configForm = config && $('[data-configure]', config);
	const openItem = (slug, name) => {
		const id = S.items[slug] || +slug;
		if (!id) return;
		if (S.variableProducts?.[slug]) { location.href = S.variableProducts[slug]; return; }
		const template = $('template[data-item-options="' + id + '"]');
		if (!template || !configForm) {
			addItem({ id, quantity: 1 }, name).catch(err => toast(errorText(err)));
			return;
		}
		configForm.reset();
		configForm.dataset.id = id;
		$('#tt-configure-title', config).textContent = template.dataset.title;
		$('[data-configure-options]', config).replaceChildren(template.content.cloneNode(true));
		$('.order-dialog__error', config).hidden = true;
		config.showModal();
	};
	configForm?.addEventListener('submit', e => {
		e.preventDefault();
		const button = $('button[type="submit"]', configForm);
		const error = $('.order-dialog__error', config);
		const fields = new FormData(configForm);
		const options = {};
		for (const [name, value] of fields) {
			const group = /^ttos_options\[(\d+)\]/.exec(name);
			if (group) (options[group[1]] ??= []).push(value);
		}
		button.disabled = true;
		error.hidden = true;
		addItem({ id: +configForm.dataset.id, quantity: +fields.get('quantity'), ttos_options: options, ttos_item_note: fields.get('note') }, $('#tt-configure-title', config).textContent)
			.then(() => config.close())
			.catch(err => { error.hidden = false; error.textContent = errorText(err); })
			.finally(() => { button.disabled = false; });
	});

	/* ---------- Contact form (theme tt_contact handler) ---------- */
	document.addEventListener('submit', e => {
		const f = e.target.closest && e.target.closest('[data-form="contact"]'); if (!f) return;
		e.preventDefault();
		const d = new FormData(f), err = $('#cErr', f);
		if (!d.get('name') || !d.get('email') || !d.get('message')) { err.textContent = ui('fillRequired'); err.hidden = false; return; }
		d.append('action', 'tt_contact'); d.append('nonce', f.dataset.nonce || '');
		d.set('message', (d.get('topic') ? d.get('topic') + ': ' : '') + d.get('message'));
		const btn = $('button[type="submit"]', f); btn.disabled = true;
		fetch(S.contact, { method: 'POST', body: d, credentials: 'same-origin' }).then(r => r.json()).then(j => {
			if (!j || !j.success) throw j;
			const done = document.createElement('div'); done.className = 'contact__sent'; done.setAttribute('role', 'status');
			done.innerHTML = '<h2 class="sh2">' + esc(ui('contactSent', { name: d.get('name') })) + '</h2>';
			f.replaceWith(done); done.tabIndex = -1; done.focus();
		}).catch(j => { err.textContent = (j && j.data && j.data.message) || ui('contactFailed'); err.hidden = false; btn.disabled = false; });
	});

	/* ---------- Clicks ---------- */
	document.addEventListener('click', e => {
		const a = e.target.closest && e.target.closest('[data-action]'); if (!a) return;
		const act = a.dataset.action;
		switch (act) {
			case 'hero-go': heroGo(+a.dataset.i, true); break;
			case 'still': { const on = !body.classList.contains('is-still'); localStorage.setItem('tt-still', on ? '1' : '0'); body.classList.toggle('is-still', on); a.setAttribute('aria-pressed', String(on)); break; }
			case 'open-nav': openNav(); break;
			case 'toggle-social': openSocial(); break;
			case 'close-social': closePanels(true); break;
			case 'promo-close': { const p = $('#promo'); if (p) p.hidden = true; body.classList.remove('has-promo'); sessionStorage.setItem('tt-promo-x', '1'); break; }
			case 'promo-copy': { const code = (a.firstChild && a.firstChild.textContent || a.textContent).trim(); if (navigator.clipboard) navigator.clipboard.writeText(code).then(() => toast(ui('copied'))); break; }
			case 'share-copy': if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(() => toast(ui('copied'))); break;
			case 'share-native': if (navigator.share) { e.preventDefault(); navigator.share({ title: document.title, url: location.href }).catch(() => {}); } break;
			case 'jump': { const t = document.getElementById(a.dataset.to) || $('.' + a.dataset.to) || $('.sec--' + a.dataset.to); if (t) t.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' }); break; }
			case 'cat': F.cat = a.dataset.cat; saveMenuURL('category', F.cat === 'all' ? '' : F.cat, true); filterMenu(); { const sec = F.cat === 'all' ? $('.menu') : $('#cat-' + F.cat); if (sec) sec.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' }); } break;
			case 'diet': F.diet = F.diet === a.dataset.d ? '' : a.dataset.d; filterMenu(); break;
			case 'fav-only': F.fav = !F.fav; filterMenu(); break;
			case 'fav': { const fv = favs(); fv.has(a.dataset.id) ? fv.delete(a.dataset.id) : fv.add(a.dataset.id); localStorage.setItem('tt-favs', JSON.stringify([...fv])); paintFavs(); if (F.fav) filterMenu(); break; }
			case 'shelf': case 'reels': { const t = $('#' + act); if (t) t.scrollBy({ left: +a.dataset.dir * t.clientWidth * 0.8, behavior: reduce ? 'auto' : 'smooth' }); break; }
			case 'pc-mode': chooseMode(a.dataset.mode); break;
			case 'start-order': if (!confirmed && openMethod(true)) e.preventDefault(); break;
			case 'item': case 'quick': {
				if (a.getAttribute('aria-disabled') === 'true') break;
				if (!S.state.open && !S.state.preorder) break;
				const name = ($('.item__name, .card__name, .tcard__name, .mini__name, b', a) || a).textContent.trim() || a.getAttribute('aria-label') || '';
				openItem(a.dataset.id, name); break;
			}
			case 'line-qty': {
				if (updatingQuantity) break;
				updatingQuantity = true;
				const qn = +a.dataset.q, path = qn > 0 ? 'cart/update-item' : 'cart/remove-item';
				api(path, { method: 'POST', body: JSON.stringify(qn > 0 ? { key: a.dataset.key, quantity: qn } : { key: a.dataset.key }) })
					.then(paintBag).catch(() => toast(ui('addFailed'))).finally(() => { updatingQuantity = false; });
				break;
			}
			case 'open-time': openMethod(); break;
			case 'open-bag':
				if (!drawer?.showModal) { location.href = S.cartUrl; break; }
				closePanels();
				bagOpener = a;
				drawer.showModal();
				break;
			default: return;
		}
	});
	document.addEventListener('click', e => {
		const s = e.target.closest && e.target.closest('[data-seg="method"]');
		if (s) { chooseMode(s.dataset.value); openMethod(); }
	});
})();
