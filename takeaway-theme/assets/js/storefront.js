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
	// Playing via native controls must also clear the overlay when paused.
	$$('video[data-film-error]').forEach(video => {
		const button = video.parentElement.querySelector('[data-action="play-hero-film"]');
		if (!button) return;
		video.addEventListener('playing', () => { button.hidden = true; }, { once: true });
		const unavailable = () => {
			const notice = document.createElement('span');
			notice.className = 'opening__play';
			notice.setAttribute('role', 'status');
			notice.textContent = video.dataset.filmError;
			button.replaceWith(notice);
			video.controls = false;
			if (video.poster) {
				const photo = document.createElement('img');
				photo.src = video.poster;
				photo.alt = video.getAttribute('aria-label') || '';
				photo.className = 'opening__photo';
				video.replaceWith(photo);
			}
		};
		video.addEventListener('error', unavailable, { once: true });
		video.querySelector('source')?.addEventListener('error', unavailable, { once: true });
		if (video.error) unavailable();
	});
	const ui = (k, v = {}) => String(S.ui[k] || '').replace(/\{(\w+)\}/g, (m, n) => (n in v ? v[n] : m));
	const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const money = p => '£' + (p / 100).toFixed(2);

	const credit = $('.sfoot__inkfire');
	if (credit) {
		const showCredit = () => delete credit.dataset.dismissed;
		credit.addEventListener('focusin', showCredit);
		credit.addEventListener('pointerenter', showCredit);
		document.addEventListener('keydown', event => {
			if (event.key === 'Escape' && credit.matches(':hover, :focus-within')) credit.dataset.dismissed = '';
		});
	}

	const offersPreview = $('[data-offers-preview]');
	if (offersPreview) {
		const note = $('[data-preview-done]', offersPreview);
		offersPreview.addEventListener('submit', event => {
			event.preventDefault();
			offersPreview.reset();
			note.textContent = note.dataset.previewDone;
		});
	}

	const offersForm = $('[data-offers-account]');
	if (offersForm) {
		const slot = $('[data-sender-form-id]', offersForm);
		const status = $('[data-offers-status]', offersForm);
		const unavailable = () => {
			clearTimeout(timeout);
			status.hidden = false;
			status.textContent = offersForm.dataset.offersUnavailable;
		};
		status.hidden = false;
		status.textContent = offersForm.dataset.offersLoading;
		const timeout = setTimeout(unavailable, 10000);
		const render = () => {
			try {
				window.senderForms.render(slot.dataset.senderFormId, {
					onRender() {
						clearTimeout(timeout);
						status.hidden = true;
					}
				});
			} catch (error) {
				unavailable();
			}
		};

		if (window.senderFormsLoaded) {
			render();
		} else {
			window.addEventListener('onSenderFormsLoaded', render, { once: true });
			if (typeof window.sender !== 'function') {
				// Sender's explicit SDK mode renders only the selected embedded form.
				window.Sender = 'sender';
				const sender = window.sender = (...args) => sender.q.push(args);
				sender.q = [];
				sender.l = Date.now();
				sender.listeners = {};
				sender.on = (event, callback) => (sender.listeners[event] ??= []).push(callback);
				sender(offersForm.dataset.offersAccount);
				const script = document.createElement('script');
				script.async = true;
				script.src = 'https://cdn.sender.net/accounts_resources/universal.js?explicit=true';
				script.addEventListener('error', unavailable, { once: true });
				document.head.appendChild(script);
			}
		}
	}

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
	const heroPaused = () => { const hh = $('.hh'); return !hh || document.hidden || hh.matches(':hover') || hh.dataset.hold || (hh.contains(document.activeElement) && document.activeElement !== body) || body.classList.contains('nav-open'); };
	if (!reduce && $$('.hh__slide').length > 1) setInterval(() => {
		const th = $('.hh__thumbs'), p = heroPaused(); if (th) th.classList.toggle('is-paused', p);
		if (p) { heroAt += 250; return; }
		if (performance.now() - heroAt >= HERO_MS) heroGo($$('.hh__slide').findIndex(x => x.classList.contains('is-on')) + 1);
	}, 250);
	document.addEventListener('keydown', e => {
		if (!e.target.closest || !e.target.closest('.hh__thumbs') || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) return;
		e.preventDefault(); const t = $$('.hh__thumb'), j = (t.indexOf(e.target) + (e.key === 'ArrowRight' ? 1 : -1) + t.length) % t.length; heroGo(j, true); t[j].focus();
	});
	/* Icing hero: drag to spin the ring, tap it (or the button) for sprinkles that land on the counter below. */
	let glazeDrop = null;
	(() => {
		const stage = $('.glaze__stage'), canvas = $('.glaze__canvas'), hero = $('.hh--glaze');
		if (!stage || !canvas || reduce) return;
		let angle = 0, speed = 0, held = false, last = 0, moved = 0, frame = 0, bits = [];
		const ctx = canvas.getContext('2d'), colours = ['#ff4fa0', '#ffd42e', '#56c8fa', '#2fd9bd', '#ffffff', '#b491ff', '#ff5a36'];
		const at = e => { const r = stage.getBoundingClientRect(); return Math.atan2(e.clientY - r.top - r.height / 2, e.clientX - r.left - r.width / 2) * 180 / Math.PI; };
		const size = () => { const d = Math.min(devicePixelRatio || 1, 2), w = hero.clientWidth, h = hero.clientHeight; if (canvas.width !== Math.round(w * d) || canvas.height !== Math.round(h * d)) { canvas.width = Math.round(w * d); canvas.height = Math.round(h * d); bits = bits.filter(b => !b.rest); } ctx.setTransform(d, 0, 0, d, 0, 0); return [w, h]; };
		const draw = () => {
			const [w, h] = size(), floor = hero.querySelector('.glaze__foot').offsetTop;
			if (!held) { angle += speed; speed *= .965; if (Math.abs(speed) < .03) speed = 0; }
			stage.style.setProperty('--spin', angle.toFixed(2) + 'deg');
			ctx.clearRect(0, 0, w, h);
			bits.forEach(b => {
				if (!b.rest) {
					b.vy += .42; b.vx *= .992; b.x += b.vx; b.y += b.vy; b.r += b.vr;
					// The counter's edge is a wave: the same curve as wave-wide.svg, near enough for a sprinkle.
					const land = floor + 38 - 26 * Math.sin(b.x / w * 12.2 + .1) + b.deep;
					if (b.y > land && b.vy > 0) { if (b.vy > 5) { b.vy *= -.32; b.vx *= .6; b.y = land; } else { b.y = land; b.rest = true; } }
				}
				ctx.save(); ctx.translate(b.x, b.y); ctx.rotate(b.r); ctx.beginPath(); ctx.roundRect(-b.l / 2, -3.5, b.l, 7, 3.5); ctx.fillStyle = b.c; ctx.fill(); ctx.lineWidth = 1; ctx.strokeStyle = 'rgba(52,16,43,.28)'; ctx.stroke(); ctx.restore();
			});
			frame = held || speed || bits.some(b => !b.rest) ? requestAnimationFrame(draw) : 0;
		};
		const wake = () => { if (!frame) frame = requestAnimationFrame(draw); };
		glazeDrop = (x, y) => {
			const h = hero.getBoundingClientRect(), r = stage.getBoundingClientRect();
			if (x === undefined) { x = r.left + r.width / 2; y = r.top + r.height * .2; }
			for (let i = 0; i < 70; i++) bits.push({ x: x - h.left, y: y - h.top, vx: (Math.random() - .5) * 17, vy: -4 - Math.random() * 11, r: Math.random() * 6.3, vr: (Math.random() - .5) * .34, l: 15 + Math.random() * 8, deep: Math.random() * 12, c: colours[i % colours.length] });
			bits = bits.slice(-420); speed += 9; heroAt = performance.now(); wake();
		};
		stage.addEventListener('pointerdown', e => { if (e.button || e.target.closest('.sticker')) return; held = true; moved = 0; speed = 0; last = at(e); stage.classList.add('is-held'); stage.setPointerCapture(e.pointerId); wake(); });
		stage.addEventListener('pointermove', e => { if (!held) return; let d = at(e) - last; d = ((d + 540) % 360) - 180; last += d; angle += d; speed = speed * .6 + d * .4; moved += Math.abs(d); heroAt = performance.now(); });
		const drop = e => { if (!held) return; held = false; stage.classList.remove('is-held'); speed = Math.max(-28, Math.min(28, speed)); if (e.type === 'pointerup' && moved < 4) glazeDrop(e.clientX, e.clientY); wake(); };
		stage.addEventListener('pointerup', drop); stage.addEventListener('pointercancel', drop);
		addEventListener('resize', wake, { passive: true });
	})();
	let swX = 0, swY = 0;
	document.addEventListener('touchstart', e => { const st = e.target.closest && e.target.closest('.hh__stage:not([data-toy])'); swX = st ? e.touches[0].clientX : 0; swY = st ? e.touches[0].clientY : 0; }, { passive: true });
	document.addEventListener('touchend', e => {
		if (!swX) return; const dx = e.changedTouches[0].clientX - swX, dy = e.changedTouches[0].clientY - swY; swX = 0;
		if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy) * 1.3) return;
		heroGo($$('.hh__slide').findIndex(x => x.classList.contains('is-on')) + (dx < 0 ? 1 : -1), true);
	});
	if (!reduce) setInterval(() => { const q = $$('.hrev__q'); if (q.length < 2 || document.hidden) return; const i = q.findIndex(x => x.classList.contains('is-on')); q[i].classList.remove('is-on'); q[i].setAttribute('aria-hidden', 'true'); q[(i + 1) % q.length].classList.add('is-on'); q[(i + 1) % q.length].removeAttribute('aria-hidden'); }, 5200);
	const hub = $('[data-hub-hero]');
	const hubDots = hub && $('[data-hub-dots]', hub);
	if (hubDots) {
		const slides = $$('[data-hub-art]', hub);
		const controls = $$('[data-hub-slide]', hubDots);
		hubDots.hidden = false;
		controls.forEach((control, index) => control.addEventListener('click', () => {
			slides.forEach((slide, i) => { slide.hidden = i !== index; });
			controls.forEach((button, i) => button.setAttribute('aria-pressed', String(i === index)));
		}));
	}
	if (reduce || localStorage.getItem('tt-still') === '1') { body.classList.add('is-still'); const b = $('[data-action="still"]'); if (b) b.setAttribute('aria-pressed', 'true'); }
	const reels = $('#reels');
	const reelControls = reels && $('.shelf__nav', reels.closest('.sec--reels'));
	if (reelControls) {
		const updateReelControls = () => { reelControls.hidden = reels.scrollWidth <= reels.clientWidth; };
		updateReelControls();
		if ('ResizeObserver' in window) {
			new ResizeObserver(updateReelControls).observe(reels);
		} else {
			window.addEventListener('resize', updateReelControls);
		}
	}
	if (reels && !reduce && 'IntersectionObserver' in window) {
		const io = new IntersectionObserver(es => es.forEach(e => e.target.classList.toggle('is-live', e.isIntersecting)), { threshold: 0.6 });
		$$('.reel', reels).forEach(x => io.observe(x));
	}

	if (sessionStorage.getItem('tt-promo-x') === '1') { const p = $('#promo'); if (p) p.hidden = true; body.classList.remove('has-promo'); }

	/* ---------- Header panels ---------- */
	const disclosures = $$('.site-header__disclosure');
	const closeDisclosures = (except, focus = false) => {
		for (const disclosure of disclosures) {
			if (!disclosure.open || disclosure === except) continue;
			disclosure.open = false;
			if (focus) $('summary', disclosure).focus({ preventScroll: true });
		}
	};
	for (const disclosure of disclosures) {
		disclosure.addEventListener('toggle', () => {
			if (!disclosure.open) return;
			closeDisclosures(disclosure);
			$('input[type="search"], .site-header__account-panel a', disclosure)?.focus({ preventScroll: true });
		});
		disclosure.addEventListener('focusout', event => {
			if (event.relatedTarget && !disclosure.contains(event.relatedTarget)) disclosure.open = false;
		});
	}
	const panelBtn = id => $(id === 'socPanel' ? '[data-action="toggle-social"]' : '[data-action="open-nav"]');
	const closePanels = focus => {
		closeDisclosures(null, focus);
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
	document.addEventListener('keydown', e => {
		if (e.key === 'Escape') closePanels(true);
		if (e.key !== 'Tab' || !body.classList.contains('nav-open')) return;
		const panel = $('#navPanel');
		const controls = $$('a[href], button:not(:disabled)', panel);
		const boundary = e.shiftKey ? controls[0] : controls.at(-1);
		if (!panel.contains(document.activeElement) || document.activeElement === boundary) {
			e.preventDefault();
			(e.shiftKey ? controls.at(-1) : controls[0]).focus();
		}
	});
	document.addEventListener('click', e => {
		closeDisclosures(e.target.closest('.site-header__disclosure'));
		const sp = $('#socPanel');
		if (sp && !sp.hidden && !e.target.closest('#socPanel, [data-action="toggle-social"]')) closePanels();
	});
	const header = $('#nav[data-sticky]');
	const banners = $('.storefront-banners');
	let previousScroll = Math.max(0, scrollY);
	let scrollDirection = '';
	const navState = () => {
		const y = Math.max(0, scrollY);
		body.classList.toggle('is-scrolled', y > 8);
		if (!header) return;
		if (Math.abs(y - previousScroll) >= 4) {
			scrollDirection = y < previousScroll ? 'on-scroll-up' : 'on-scroll-down';
			previousScroll = y;
		}
		const mode = header.dataset.sticky;
		const floating = mode !== 'never' && y > (banners?.offsetHeight || 0) + 8;
		if (!floating) scrollDirection = '';
		header.classList.toggle('is-floating', floating);
		const directional = mode === 'on-scroll-up' || mode === 'on-scroll-down';
		header.classList.toggle('is-hidden', floating && directional && scrollDirection !== '' && scrollDirection !== mode);
	};
	addEventListener('scroll', navState, { passive: true });
	navState();

	/* ---------- Menu: categories, filters, search, favourites ---------- */
	const favs = () => new Set(JSON.parse(localStorage.getItem('tt-favs') || '[]'));
	const F = { cat: 'all', diet: '', fav: false, q: '', allergens: [] };
	const DIETS = { veggie: ['Vegetarian', 'Vegan'], vegan: ['Vegan'], halal: ['Halal'], spicy: ['Spicy'] };
	const containsAvoidedAllergen = item => F.allergens.length > 0 && (item.dataset.allergenKnown === '0' || (item.dataset.allergens || '').split(' ').some(id => F.allergens.includes(id)));
	const filterMenu = () => {
		const fv = favs();
		$$('.menu__sec').forEach(sec => {
			let shown = 0;
			$$('.iw', sec).forEach(w => {
				const it = $('.item', w), badge = $('.tag--accent', it);
				const text = it.textContent.toLowerCase(), tag = window.TTMenuLanguage?.source(badge) ?? badge?.textContent ?? '';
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
	/* Preset previews: sample dishes live in this tab's own basket, so no shop basket or order is touched. */
	const previewApi = async (path, opts) => {
		const key = 'tt-preview-bag-' + S.preview;
		let lines = [];
		try { const saved = JSON.parse(sessionStorage.getItem(key) || '[]'); if (Array.isArray(saved)) lines = saved; } catch (_) {}
		const sent = opts.body ? JSON.parse(opts.body) : {};
		if (path === 'cart/add-item') {
			const dish = $('template[data-item-options="' + CSS.escape(sent.id) + '"]');
			if (!dish) throw {};
			let price = Number(dish.dataset.price);
			const choices = [];
			for (const [group, values] of Object.entries(sent.ttos_options || {})) {
				const inputs = $$('input', dish.content).filter(input => input.name.startsWith('ttos_options[' + group + ']') && values.includes(input.value));
				price += inputs.reduce((sum, input) => sum + Math.round(Number(input.dataset.price) * 100), 0);
				choices.push({ key: $('legend', inputs[0].closest('fieldset')).textContent.trim().replace(/\s*\*$/, ''), value: values.join(', ') });
			}
			if (sent.ttos_item_note) choices.push({ key: $('.ttos-item-note').firstChild.textContent.trim(), value: sent.ttos_item_note });
			const id = JSON.stringify([sent.id, choices]);
			const line = lines.find(x => x.key === id);
			if (line) line.quantity += sent.quantity;
			else lines.push({ key: id, name: dish.dataset.title, price, quantity: sent.quantity, img: $('.customiser__photo img', dish.content)?.src, choices });
		}
		if (path === 'cart/update-item') lines.find(x => x.key === sent.key).quantity = sent.quantity;
		if (path === 'cart/remove-item') lines = lines.filter(x => x.key !== sent.key);
		try { sessionStorage.setItem(key, JSON.stringify(lines)); } catch (_) {}
		const total = lines.reduce((sum, x) => sum + x.price * x.quantity, 0);
		const currency = { currency_code: 'GBP', currency_minor_unit: 2 };
		return {
			items_count: lines.reduce((sum, x) => sum + x.quantity, 0),
			items: lines.map(x => ({ key: x.key, name: x.name, quantity: x.quantity, images: x.img ? [{ thumbnail: x.img }] : [], item_data: x.choices, totals: { ...currency, line_subtotal: x.price * x.quantity } })),
			totals: { ...currency, total_items: total, total_price: total },
		};
	};
	if (S.preview) document.addEventListener('click', e => {
		if (!e.target.closest('#sbag a.btn, [data-bag-content] a.btn, [data-order-basket] a.btn')) return;
		e.preventDefault();
		toast(ui('previewCheckout'));
	});
	const api = (path, opts = {}) => S.preview ? previewApi(path, opts) : fetch(S.api + path, {
		credentials: 'same-origin', ...opts,
		headers: { 'Content-Type': 'application/json', Nonce: nonce, ...(opts.headers || {}) },
	}).then(async r => { const n = r.headers.get('Nonce'); if (n) nonce = n; const j = await r.json().catch(() => ({})); if (!r.ok) throw j; return j; });
	const minor = (v, c) => Math.round(Number(v) * 100 / Math.pow(10, c?.currency_minor_unit ?? 2));
	const cartAmount = (value, currency) => currency?.currency_code
		? new Intl.NumberFormat(document.documentElement.lang || 'en-GB', {
			style: 'currency', currency: currency.currency_code,
		}).format(Number(value) / Math.pow(10, currency.currency_minor_unit ?? 2))
		: money(minor(value, currency));
	const errorText = error => error?.message ? String(error.message).replace(/<[^>]+>/g, '') : ui('addFailed');
	const paintBag = c => {
		const n = c ? c.items_count : 0;
		$$('[data-bag-count]').forEach(x => {
			x.textContent = n;
			if (x.hasAttribute('data-hide-empty')) x.hidden = n === 0;
		});
		const btn = $('[data-action="open-bag"]');
		if (btn?.hasAttribute('aria-label')) btn.setAttribute('aria-label', ui(n === 1 ? 'openBagOne' : 'openBag', { n }));
		$$('[data-bag-label]').forEach(x => { x.textContent = ui(n === 1 ? 'itemCount' : 'itemsCount', { n }); });
		const bar = $('#bagbar'); if (bar) bar.hidden = n < 1;
		document.body.classList.toggle('has-bag', n > 0 && !!bar);
		if (!c) return;
		const t = c.totals || {};
		$$('[data-bag-total]').forEach(x => { x.textContent = money(minor(t.total_price, t)); });
		$$('#sbag, [data-bag-content], [data-order-basket]').forEach(bag => {
			window.TT_RenderBasket?.(bag, c, {
				ui, amount: cartAmount, checkoutUrl: S.checkoutUrl,
				coupon: (code, remove) => changeCart(remove ? 'cart/remove-coupon' : 'cart/apply-coupon', { code }),
			});
		});
	};
	let cartWork = Promise.resolve();
	const changeCart = (path, data) => {
		const request = cartWork.then(() => api(path, { method: 'POST', body: JSON.stringify(data) })).then(paintBag);
		cartWork = request.catch(() => {});
		return request;
	};
	window.TT_AddCheckoutExtra = (id, name) => addItem({ id, quantity: 1, ttos_as_listed: true }, name)
		.then(() => window.jQuery?.(document.body).trigger('update_checkout'))
		.catch(error => { throw new Error(errorText(error)); });
	const loadBag = () => api('cart').then(paintBag).catch(() => {});
	const addItem = (data, name) => modeSave
		.then(() => changeCart('cart/add-item', data))
		.then(() => toast(ui('addedToBag', { name })));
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
			if (input.closest('[data-menu-fulfilment]')) {
				input.closest('.pc__row').hidden = input.hidden;
				input.required = !input.hidden;
			}
		});
		$$('[data-form="postcode"] [name="ttos_fulfilment_method"]').forEach(input => { input.value = mode; });
		const label = methods.find(b => modeValue(b) === mode)?.textContent.trim();
		if (label) $$('[data-method-label]').forEach(el => { el.textContent = label; });
	};
	let mode = S.fulfilment?.method || (S.coreMenu && !S.coreDelivery ? 'collection' : 'delivery');
	let modeSave = ready;
	let modePending = false;
	let confirmed = S.fulfilment?.confirmed || '';
	updateMode(mode);
	const chooseMode = next => {
		if ((S.coreMenu && !S.coreDelivery && next === 'delivery') || (S.fulfilment && !S.fulfilment.allowed.includes(next))) return;
		mode = next;
		updateMode(mode);
	};
	const setMode = (picker, next, selectionOnly = false) => {
		modePending = true;
		const error = $('.pc__error', picker);
		const submit = $('button[type="submit"]', picker);
		const saved = $('.pc__saved', picker);
		if (saved) saved.hidden = true;
		error.hidden = true;
		submit.disabled = true;
		const form = new URLSearchParams(new FormData(picker));
		form.set('ttos_async', '1');
		if (selectionOnly) form.delete('ttos_postcode');
		modeSave = ready.then(() => fetch(S.fulfilment.url, { method: 'POST', credentials: 'same-origin', body: form }))
			.then(async response => {
				const result = await response.json();
				if (!response.ok || !result.success) throw new Error(result.data?.message || ui('fulfilmentFailed'));
				confirmed = result.data.method;
				chooseMode(confirmed);
				if (saved && !selectionOnly) saved.hidden = false;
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
			if (picker.hasAttribute('data-menu-fulfilment')) { loadBag(); return; }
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

	const orderEntry = $('#tt-order-entry');
	let entryOpener;
	const openOrderEntry = opener => {
		if (!orderEntry?.showModal || orderEntry.open) return false;
		entryOpener = opener;
		orderEntry.showModal();
		return true;
	};
	if (orderEntry) {
		const primary = $('[data-action="order-entry"]') || $('.menu-hub-cta');
		orderEntry.addEventListener('close', () => entryOpener?.focus({ preventScroll: true }));
		if (orderEntry.dataset.canOrder !== '1' || orderEntry.dataset.needsAccount === '1' || !confirmed) {
			openOrderEntry(primary);
		}
	}

	/* ---------- Configured product options ---------- */
	const config = $('#tt-configure'), configForm = config && $('[data-configure]', config);
	let itemOpener;
	let submittingItem = false;
	const refreshItemPrice = () => {
		const extras = optionExtra(configForm);
		const quantity = Math.max(1, Number(configForm.elements.quantity.value) || 1);
		const price = money(Math.max(0, Number(configForm.dataset.price) + extras) * quantity);
		$('[data-configure-price]', configForm).textContent = price;
	};
	config?.addEventListener('close', () => itemOpener?.focus({ preventScroll: true }));
	const openItem = (slug, opener) => {
		const id = S.preview ? slug : S.items[slug] || +slug;
		if (!id) return false;
		if (S.variableProducts?.[slug]) { location.href = S.variableProducts[slug]; return true; }
		const template = $('template[data-item-options="' + CSS.escape(id) + '"]');
		if (!template || !configForm || !config.showModal) return false;
		if (submittingItem || config.open) return true;
		itemOpener = opener;
		configForm.reset();
		configForm.dataset.id = id;
		configForm.dataset.price = template.dataset.price;
		configForm.dataset.canAdd = template.dataset.canAdd;
		$('#tt-configure-title', config).textContent = template.dataset.title;
		$('[data-configure-options]', config).replaceChildren(template.content.cloneNode(true));
		$('.order-dialog__error', config).hidden = true;
		$('button[type="submit"]', configForm).disabled = template.dataset.canAdd !== '1';
		refreshItemPrice();
		config.showModal();
		return true;
	};
	configForm?.addEventListener('input', () => {
		$('.order-dialog__error', config).hidden = true;
		refreshItemPrice();
	});
	const optionInputs = root => $$('input[data-price]', root);
	const optionExtra = root => optionInputs(root)
		.filter(input => input.checked && !input.disabled)
		.reduce((sum, input) => sum + Math.round(Number(input.dataset.price) * 100), 0);
	const readChoices = root => {
		const options = {};
		for (const input of optionInputs(root)) {
			const group = /ttos_options\[(\d+)\]/.exec(input.name);
			if (group && input.checked && !input.disabled) (options[group[1]] ??= []).push(input.value);
		}
		return { options, note: $('textarea[name="note"]', root)?.value || '' };
	};
	const validateChoices = (form, error) => {
		for (const group of $$('fieldset[data-min][data-max]', form)) {
			const count = $$('input:checked:not(:disabled)', group).length;
			const min = Number(group.dataset.min), max = Number(group.dataset.max);
			if (count >= min && (!max || count <= max)) continue;
			const label = $('legend', group).textContent.trim().replace(/\s*\*$/, '');
			error.textContent = ui(count < min ? 'customiserMinimum' : 'customiserMaximum', { n: count < min ? min : max, group: label });
			error.hidden = false;
			const input = $('input:not(:disabled)', group);
			if (input) input.focus();
			else error.scrollIntoView({ block: 'nearest' });
			return false;
		}
		return true;
	};
	configForm?.addEventListener('submit', e => {
		e.preventDefault();
		if (submittingItem || configForm.dataset.canAdd !== '1') return;
		const button = $('button[type="submit"]', configForm);
		const error = $('.order-dialog__error', config);
		if (!validateChoices(configForm, error)) return;
		const { options, note } = readChoices(configForm);
		submittingItem = true;
		button.disabled = true;
		error.hidden = true;
		addItem({ id: S.preview ? configForm.dataset.id : +configForm.dataset.id, quantity: +configForm.elements.quantity.value, ttos_options: options, ttos_item_note: note }, $('#tt-configure-title', config).textContent)
			.then(() => config.close())
			.catch(err => { error.hidden = false; error.textContent = errorText(err); })
			.finally(() => { submittingItem = false; button.disabled = configForm.dataset.canAdd !== '1'; });
	});

	/* ---------- Meal deals ---------- */
	const meal = $('#tt-meal'), mealForm = meal && $('[data-meal-builder]', meal);
	if (mealForm) {
		const dealTemplates = $$('template[data-meal-deal]');
		const parts = $('[data-meal-parts]', mealForm);
		const picker = mealForm.elements.deal;
		const error = $('.order-dialog__error', mealForm);
		const submit = $('button[type="submit"]', mealForm);
		let deal, eligible, main, carried, opener, inFlight = false;
		const refreshMealPrice = () => {
			const quantity = Math.max(1, Number(mealForm.elements.quantity.value) || 1);
			$('[data-meal-price]', mealForm).textContent = money(Math.max(0, Number(deal.dataset.price) + optionExtra(parts)) * quantity);
		};
		const renderPart = (part, initial) => {
			const id = $('select', part).value;
			const template = id && $('template[data-meal-product="' + id + '"]');
			const fields = $('[data-meal-options]', part);
			fields.replaceChildren(...(template ? [template.content.cloneNode(true)] : []));
			for (const input of optionInputs(fields)) {
				const group = /ttos_options\[(\d+)\]/.exec(input.name);
				if (initial && group) input.checked = !input.disabled && (initial.options[group[1]] || []).includes(input.value);
				input.name = part.dataset.mealPart + '_' + input.name;
			}
			const note = $('textarea', fields);
			if (note && initial) note.value = initial.note;
		};
		const renderDeal = () => {
			deal = eligible.find(template => template.dataset.mealDeal === picker.value);
			$('#tt-meal-title', meal).textContent = deal.dataset.title;
			parts.replaceChildren(deal.content.cloneNode(true));
			const mainPart = $('[data-meal-part="main"]', parts);
			if (main && mainPart) {
				const select = $('select', mainPart);
				select.value = main;
				select.disabled = true;
				renderPart(mainPart, carried);
			}
			error.hidden = true;
			refreshMealPrice();
		};
		document.addEventListener('click', event => {
			const button = event.target.closest('[data-meal-upgrade], [data-open-meal]');
			if (!button || meal.open || inFlight || submittingItem || !meal.showModal) return;
			const upgrading = button.hasAttribute('data-meal-upgrade');
			main = upgrading ? configForm.dataset.id : button.dataset.main;
			if (main === '0') main = '';
			eligible = dealTemplates.filter(template => upgrading
				? template.dataset.upgrade === '1' && !!template.content.querySelector('[data-meal-part="main"] option[value="' + main + '"]')
				: template.dataset.mealDeal === button.dataset.openMeal);
			if (!eligible.length || (upgrading && !configForm.elements.quantity.reportValidity())) return;
			opener = button;
			carried = upgrading ? readChoices(configForm) : null;
			mealForm.elements.quantity.value = upgrading ? configForm.elements.quantity.value : 1;
			picker.replaceChildren(...eligible.map(template => new Option(template.dataset.title, template.dataset.mealDeal)));
			$('[data-meal-picker]', mealForm).hidden = eligible.length < 2;
			$('[data-meal-kept]', mealForm).hidden = !upgrading;
			renderDeal();
			meal.showModal();
		});
		meal.addEventListener('close', () => opener?.focus({ preventScroll: true }));
		mealForm.addEventListener('change', event => {
			if (event.target === picker) renderDeal();
			const part = event.target.closest('[data-meal-part]');
			if (part && event.target === $('select', part)) renderPart(part);
			refreshMealPrice();
		});
		mealForm.addEventListener('input', () => { error.hidden = true; refreshMealPrice(); });
		mealForm.addEventListener('submit', event => {
			event.preventDefault();
			if (inFlight || meal.dataset.canAdd !== '1' || !validateChoices(mealForm, error)) return;
			const ids = {}, configuration = {};
			for (const part of $$('[data-meal-part]', parts)) {
				ids[part.dataset.mealPart] = +$('select', part).value;
				configuration[part.dataset.mealPart] = readChoices(part);
			}
			inFlight = true;
			submit.disabled = true;
			const fromItem = opener.hasAttribute('data-meal-upgrade');
			addItem({
				id: +deal.dataset.product, quantity: +mealForm.elements.quantity.value,
				ttos_meal_deal_id: deal.dataset.mealDeal, ttos_meal_parts: ids, ttos_meal_configuration: configuration
			}, deal.dataset.title)
				.then(() => { meal.close(); if (fromItem && config.open) config.close(); })
				.catch(err => { error.hidden = false; error.textContent = errorText(err); })
				.finally(() => { inFlight = false; submit.disabled = meal.dataset.canAdd !== '1'; });
		});
	}

	/* ---------- Contact form (theme tt_contact handler) ---------- */
	document.addEventListener('submit', e => {
		const f = e.target.closest && e.target.closest('[data-form="contact"]'); if (!f) return;
		e.preventDefault();
		const d = new FormData(f), err = $('#cErr', f);
		if (!d.get('name') || !d.get('email') || !d.get('message')) { err.textContent = ui('fillRequired'); err.hidden = false; return; }
		if (S.preview) {
			err.setAttribute('role', 'status'); err.textContent = 'This is a preview. No message was sent.'; err.hidden = false; return;
		}
		d.append('action', 'tt_contact'); d.append('nonce', f.dataset.nonce || '');
		err.hidden = true;
		const btn = $('button[type="submit"]', f); btn.disabled = true;
		fetch(S.contact, { method: 'POST', body: d, credentials: 'same-origin' }).then(r => r.json()).then(j => {
			if (!j || !j.success) throw j;
			const done = document.createElement('div'); done.className = 'contact__sent'; done.setAttribute('role', 'status');
			done.id = f.id;
			done.innerHTML = '<h2 class="sh2">' + esc(ui('contactSent', { name: d.get('name') })) + '</h2>';
			if (j.data && /#\d+/.test(j.data.message)) {
				const reference = document.createElement('p');
				reference.textContent = j.data.message;
				done.appendChild(reference);
			}
			f.replaceWith(done); done.tabIndex = -1; done.focus();
		}).catch(j => { err.textContent = (j && j.data && j.data.message) || ui('contactFailed'); err.hidden = false; btn.disabled = false; });
	});

	/* ---------- Clicks ---------- */
	document.addEventListener('click', e => {
		const a = e.target.closest && e.target.closest('[data-action]'); if (!a) return;
		const act = a.dataset.action;
		switch (act) {
			case 'hero-go': heroGo(+a.dataset.i, true); break;
			case 'sprinkle': if (glazeDrop) glazeDrop(); break;
			case 'pause-marquee': {
				const paused = a.closest('.marquee').classList.toggle('is-paused');
				a.setAttribute('aria-pressed', String(paused));
				break;
			}
			case 'play-hero-film': {
				const video = a.parentElement.querySelector('video');
				if (!video) break;
				video.play().then(() => {
					a.hidden = true;
					video.focus();
				}).catch(() => video.focus());
				break;
			}
			case 'still': { const on = !body.classList.contains('is-still'); localStorage.setItem('tt-still', on ? '1' : '0'); body.classList.toggle('is-still', on); a.setAttribute('aria-pressed', String(on)); break; }
			case 'open-nav': openNav(); break;
			case 'close-nav': closePanels(true); break;
			case 'toggle-social': openSocial(); break;
			case 'close-social': closePanels(true); break;
			case 'promo-close': { const p = $('#promo'); if (p) p.hidden = true; body.classList.remove('has-promo'); sessionStorage.setItem('tt-promo-x', '1'); break; }
			case 'promo-copy': { const code = (a.firstChild && a.firstChild.textContent || a.textContent).trim(); if (navigator.clipboard) navigator.clipboard.writeText(code).then(() => toast(ui('copied'))); break; }
			case 'share-copy': if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(() => toast(ui('copied'))); break;
			case 'share-native': if (navigator.share) { e.preventDefault(); navigator.share({ title: document.title, url: location.href }).catch(() => {}); } else if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(() => toast(ui('copied'))); break;
			case 'jump': { const t = document.getElementById(a.dataset.to) || $('.' + a.dataset.to) || $('.sec--' + a.dataset.to); if (t) t.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' }); break; }
			case 'cat': F.cat = a.dataset.cat; saveMenuURL('category', F.cat === 'all' ? '' : F.cat, true); filterMenu(); { const sec = F.cat === 'all' ? $('.menu') : $('#cat-' + F.cat); if (sec) sec.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' }); } break;
			case 'diet': F.diet = F.diet === a.dataset.d ? '' : a.dataset.d; filterMenu(); break;
			case 'fav-only': F.fav = !F.fav; filterMenu(); break;
			case 'fav': { const fv = favs(); fv.has(a.dataset.id) ? fv.delete(a.dataset.id) : fv.add(a.dataset.id); localStorage.setItem('tt-favs', JSON.stringify([...fv])); paintFavs(); if (F.fav) filterMenu(); break; }
			case 'shelf': case 'reels': { const t = $('#' + act); if (t) t.scrollBy({ left: +a.dataset.dir * t.clientWidth * 0.8, behavior: reduce ? 'auto' : 'smooth' }); break; }
			case 'pc-mode': {
				const picker = a.closest('[data-menu-fulfilment]');
				if (picker && modePending) break;
				const prior = mode;
				chooseMode(a.dataset.mode);
				if (picker && S.fulfilment && prior !== mode) {
					setMode(picker, mode, true).then(ok => { if (ok) loadBag(); else chooseMode(prior); });
				}
				break;
			}
			case 'order-entry':
				if (!e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey && openOrderEntry(a)) e.preventDefault();
				break;
			case 'start-order': if (!confirmed && openMethod(true)) e.preventDefault(); break;
			case 'quick-add': {
				a.disabled = true;
				addItem({ id: S.preview ? a.dataset.id : +a.dataset.pid, quantity: 1, ttos_as_listed: true }, a.dataset.name)
					.catch(err => {
						if (err.code === 'ttos_base_item_needs_options' && openItem(a.dataset.id, a)) return;
						toast(errorText(err));
					}).finally(() => { a.disabled = false; });
				break;
			}
			case 'item': case 'quick': {
				if (a.getAttribute('aria-disabled') === 'true') break;
				if (a.matches('a') && (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey)) break;
				if (openItem(a.dataset.id, a)) e.preventDefault();
				break;
			}
			case 'line-qty': {
				if (updatingQuantity) break;
				updatingQuantity = true;
				const qn = +a.dataset.q, path = qn > 0 ? 'cart/update-item' : 'cart/remove-item';
				changeCart(path, qn > 0 ? { key: a.dataset.key, quantity: qn } : { key: a.dataset.key })
					.catch(() => toast(ui('addFailed'))).finally(() => { updatingQuantity = false; });
				break;
			}
			case 'open-time': openMethod(); break;
			case 'open-bag':
				if (!drawer?.showModal || !window.TT_RenderBasket) { location.href = S.cartUrl; break; }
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

document.addEventListener('click', event => {
	const filter = event.target.closest('[data-home-filter]');
	if (!filter) return;
	const section = filter.closest('.sec--favourites-categories');
	if (!section) return;
	section.querySelectorAll('[data-home-filter]').forEach(button => button.setAttribute('aria-pressed', String(button === filter)));
	section.querySelectorAll('.tcard, .gh-card').forEach(card => {
		card.hidden = !!filter.dataset.homeFilter && filter.dataset.homeFilter !== card.dataset.category;
	});
});

document.addEventListener('click', event => {
	const button = event.target.closest('.grill-picks [data-pick]');
	if (!button) return;
	const root = button.closest('.grill-picks');
	root.querySelectorAll('[data-pick]').forEach(el => el.setAttribute('aria-pressed', String(el === button)));
	root.querySelectorAll('.grill-picks__dish').forEach((el, i) => { el.hidden = i !== Number(button.dataset.pick); });
});
