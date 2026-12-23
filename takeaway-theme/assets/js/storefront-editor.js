/* Storefront editor: owners change words, photos and branding on the page itself.
   Loaded only for people who can edit (TT_Editor_API::enqueue). Every change is a draft in the
   shared Takeaway OS drafts engine; Publish makes it live, and the Manager shows the same draft. */
(function () {
	'use strict';
	const C = window.TT_EDITOR;
	if (!C) return;
	const $ = (s, r) => (r || document).querySelector(s);
	const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
	const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const el = (html) => { const t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstElementChild; };

	/* ---------- Status messages ---------- */
	const live = el('<div class="tte-live" role="status" aria-live="polite"></div>');
	document.body.appendChild(live);
	let liveTimer = 0;
	const say = (msg, kind) => {
		live.textContent = msg;
		live.dataset.kind = kind || 'ok';
		live.classList.add('is-on');
		clearTimeout(liveTimer);
		liveTimer = setTimeout(() => live.classList.remove('is-on'), kind === 'error' ? 7000 : 3200);
	};

	/* ---------- Not editing: the Edit page button ---------- */
	if (!C.editing) {
		const label = C.previewing ? 'Back to editing' : 'Edit site';
		document.body.appendChild(el('<div class="tte-fab"><a href="' + esc(C.editUrl) + '">' + label + '</a>' +
			(C.crmUrl && !C.previewing ? '<a href="' + esc(C.crmUrl) + '">Back to CRM</a>' : '') +
			(C.setupUrl && !C.previewing ? '<a href="' + esc(C.setupUrl) + '">Inkfire builder</a>' : '') + '</div>'));
		return;
	}

	/* ---------- API ---------- */
	let state = null;
	// Saves run one at a time, so each one carries the revision the previous save returned.
	let queue = Promise.resolve();
	const api = (path, body) => {
		const run = queue.then(() => send(path, body));
		queue = run.catch(() => {});
		return run;
	};
	const send = async (path, body) => {
		const url = new URL(C.rest + path);
		if (!C.designer) url.searchParams.set('tt_builder', 'client');
		const res = await fetch(url, {
			method: body ? 'POST' : 'GET',
			credentials: 'same-origin',
			headers: Object.assign({ 'X-WP-Nonce': C.nonce }, body ? { 'Content-Type': 'application/json' } : {}),
			body: body ? JSON.stringify(Object.assign({ revision: state && state.revision }, body)) : undefined,
		});
		let data = null;
		try { data = await res.json(); } catch (e) { data = null; }
		if (!res.ok) {
			const err = new Error((data && data.message) || 'Could not save. Check your connection and try again.');
			err.status = res.status;
			throw err;
		}
		state = data;
		paintBar();
		return data;
	};
	const fail = err => {
		if (err.status === 409) {
			say('This page changed in another window. Reload the page to see the latest version.', 'error');
		} else {
			say(err.message, 'error');
		}
	};

	/* ---------- Draft bar ---------- */
	const contact = $('[data-contact-layout]');
	const contactLayouts = contact && C.contactLayouts?.length ? C.contactLayouts : [];
	const footer = $('[data-footer-layout]');
	const footerOptions = footer && C.footerOptions;
	const bar = el('<div class="editbar tte-bar" role="region" aria-label="Page editor">' +
		'<span class="editbar__msg tte-msg" role="status">Loading editor…</span>' +
		'<button type="button" data-tte="brand" disabled>Brand sheet</button>' +
		'<button type="button" data-tte="shop" disabled hidden>Shop details</button>' +
		(C.designer ? '<button type="button" data-tte="setup" aria-expanded="false" aria-controls="tteSetup" disabled>Layout tools</button>' : '') +
		'<button type="button" data-tte="preview">Preview</button>' +
		'<button type="button" class="tte-publish" data-tte="publish" disabled>Publish</button>' +
		'<button type="button" class="editbar__done" data-tte="exit">Done</button>' +
		'</div>');
	if (C.designer) bar.appendChild(el(
		'<div id="tteSetup" role="group" aria-label="Inkfire setup" hidden>' +
		(C.homeLibrary ? '<button type="button" data-tte="opening">Homepage</button>' : '') +
		(contactLayouts.length ? '<button type="button" data-tte="layout">Layout</button>' : '') +
		'<button type="button" data-tte="sections">' + (C.aboutSections?.intro ? 'Hero &amp; sections' : 'Sections') + '</button>' +
		(footerOptions ? '<button type="button" data-tte="footer">Footer</button>' : '') +
		'<button type="button" data-tte="history">History</button>' +
		'<button type="button" data-tte="discard">Discard draft</button></div>'));
	document.body.appendChild(bar);
	// The accessibility launcher shares the bottom corner with our toolbar.
	const reserveBar = () => document.body.style.setProperty('--tte-clearance', (bar.offsetHeight + 24) + 'px');
	reserveBar();
	new ResizeObserver(reserveBar).observe(bar);
	const message = $('.tte-msg', bar);
	const paintBar = () => {
		if (!state) return;
		const d = state.draft;
		message.textContent = d.setup_pending ? 'Inkfire setup in progress' : d.has_draft ? 'Draft saved' : 'Click text or a photo to edit';
		$('[data-tte="brand"]', bar).disabled = d.setup_pending;
		const shop = $('[data-tte="shop"]', bar);
		shop.hidden = !state.shop;
		shop.disabled = d.setup_pending;
		$('[data-tte="publish"]', bar).disabled = d.setup_pending || !d.has_draft || !!state.shop?.stale;
		if (state.shop?.stale) message.textContent = 'Review hours in Shop details';
		if (C.designer) {
			$('[data-tte="setup"]', bar).disabled = false;
			$('[data-tte="discard"]', bar).disabled = !d.has_draft;
		}
	};

	/* ---------- Words ---------- */
	const original = new WeakMap();
	const multiLine = node => !!node.closest('p, blockquote, li, dd');
	// Screen-reader-only and hidden words (the skip link, labels) stay as they are: owners cannot see them to edit.
	$$('.tt-skip-link [data-edit], .sr-only [data-edit], .screen-reader-text [data-edit], .ph__swap [data-edit]').forEach(node => node.removeAttribute('data-edit'));
	const enableEditing = () => $$('[data-edit]').forEach(node => {
		node.setAttribute('contenteditable', 'plaintext-only');
		node.setAttribute('spellcheck', 'true');
	});
	document.addEventListener('focusin', e => {
		const node = e.target.closest && e.target.closest('[data-edit]');
		if (node && !original.has(node)) {
			original.set(node, node.textContent);
			message.textContent = 'Editing text · Esc to cancel';
		}
	});
	// A click on editable words edits them instead of following a link or opening a dish.
	document.addEventListener('click', e => {
		if (e.target.closest('[data-edit]') && !e.target.closest('.tte-bar, .tte-panel')) { e.preventDefault(); e.stopPropagation(); }
	}, true);
	document.addEventListener('keydown', e => {
		const node = e.target.closest && e.target.closest('[data-edit]');
		if (!node) return;
		if (e.key === 'Escape') {
			e.preventDefault();
			e.stopPropagation();
			node.textContent = original.get(node) ?? node.textContent;
			original.delete(node);
			node.blur();
			paintBar();
		} else if (e.key === 'Enter' && !multiLine(node)) {
			e.preventDefault();
			node.blur();
		}
	});
	document.addEventListener('focusout', e => {
		const node = e.target.closest && e.target.closest('[data-edit]');
		if (!node || !original.has(node)) return;
		const before = original.get(node);
		original.delete(node);
		paintBar();
		const value = node.textContent.replace(/\s+/g, ' ').trim();
		if (!value) { node.textContent = before; return; }
		if (value === before.replace(/\s+/g, ' ').trim()) return;
		const path = node.dataset.edit;
		const sync = text => $$('[data-edit="' + CSS.escape(path) + '"]').forEach(n => { n.textContent = text; });
		sync(value);
		message.textContent = 'Saving…';
		api('/field', { path, value }).then(() => {
			// Keep Setup from submitting stale copy over a quick edit.
			updateLibrary(path, value);
		}).catch(err => { sync(before); paintBar(); fail(err); });
	});

	/* ---------- Photos ---------- */
	const pickImage = (title, film = false) => new Promise((resolve) => {
		if (!C.canUpload || !window.wp || !wp.media) { say('Your account cannot add photos. Ask Inkfire to change your access.', 'error'); resolve(null); return; }
		const frame = wp.media({ title: title, library: { type: film ? 'video/mp4' : 'image' }, multiple: false, button: { text: film ? 'Use this film' : 'Use this photo' } });
		frame.on('select', () => resolve(frame.state().get('selection').first().toJSON()));
		frame.on('close', () => setTimeout(() => resolve(null), 0));
		frame.open();
	});
	const updateLibrary = (path, value) => {
		const groups = Object.values(C.homeLibrary?.groups || {});
		for (const section of Object.values(C.aboutSections || {})) groups.push(section.fields);
		for (const field of groups.flat()) if (field.path === path) field.value = value;
	};
	const enablePhotos = () => $$('[data-edit-img]').forEach(fig => {
		const path = fig.dataset.editImg;
		const swap = $('.ph__swap', fig);
		if (!C.canUpload) { swap?.remove(); fig.removeAttribute('data-edit-img'); return; }
		const photo = fig.matches('img') ? fig : $('img', fig);
		const replace = async e => {
			if (e.target.closest('[data-edit]')) return;
			e.preventDefault();
			e.stopPropagation();
			const img = await pickImage('Replace photo');
			if (!img) return;
			try {
				await api('/field', { path, value: img.id });
				updateLibrary(path, img.id);
				if (!photo) { location.reload(); return; }
				const url = (img.sizes?.large || img.sizes?.full || img).url;
				$$('[data-edit-img="' + CSS.escape(path) + '"]').forEach(item => {
					const i = item.matches('img') ? item : $('img', item);
					if (!i) return;
					i.src = url;
					i.removeAttribute('srcset');
					if (img.alt && i.alt) i.alt = img.alt;
					item.classList.remove('story__pol--crop');
				});
				say('Photo replaced in your draft');
			} catch (err) { fail(err); }
		};
		if (swap && fig.classList.contains('hhp__bg')) {
			// The full-bleed photo sits behind the contrast overlay.
			fig.parentNode.appendChild(swap);
			swap.addEventListener('click', replace);
		} else if (!swap && photo) {
			photo.tabIndex = 0;
			photo.setAttribute('role', 'button');
			photo.setAttribute('aria-label', photo.dataset.plate ? 'Replace dish ' + photo.dataset.plate : 'Replace story photo');
			photo.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') replace(e); });
		}
		fig.addEventListener('click', replace, true);
	});

	/* ---------- Sections on the page ---------- */
	const SHOW = {
		arrival: ['show.home.arrival'], feature: ['show.home.feature'], people: ['show.home.people'], display: ['show.home.display'],
		van: ['show.home.van'], postcard: ['show.home.postcard'], taster: ['show.home.taster'], reels: ['show.home.reels', 'show.home.reviews'], story: ['show.home.story'],
		history: ['show.home.history'], location: ['show.home.location'], faq: ['show.home.faq'], blog: ['show.home.blog'], cta: ['show.home.cta'],
		offers: ['show.features.offers'], stamps: ['show.features.stamps'], zones: ['show.features.zones'],
	};
	const rendered = () => $$('[data-tt-section]').map(n => n.dataset.ttSection);
	const move = async (key, dir) => {
		const seen = rendered();
		const i = seen.indexOf(key);
		const other = seen[i + dir];
		if (!other) return;
		const order = state.order.filter(k => k !== key);
		const at = order.indexOf(other);
		order.splice(dir < 0 ? at : at + 1, 0, key);
		try { await api('/order', { page: 'home', keys: order }); location.reload(); } catch (err) { fail(err); }
	};
	const hide = async key => {
		try {
			for (const path of SHOW[key]) await api('/field', { path: path, value: false });
			location.reload();
		} catch (err) { fail(err); }
	};
	const sectionTools = () => {
		const keys = rendered();
		$$('[data-tt-section]').forEach(node => {
			const key = node.dataset.ttSection;
			const i = keys.indexOf(key);
			const name = (state.labels && state.labels[key]) || key;
			const tools = el('<div class="tte-tools" role="group" aria-label="' + esc(name) + ' section"><span class="tte-tools__name">' + esc(name) + '</span>' +
				'<button type="button" data-move="-1"' + (i === 0 ? ' disabled' : '') + '>Move up</button>' +
				'<button type="button" data-move="1"' + (i === keys.length - 1 ? ' disabled' : '') + '>Move down</button>' +
				(SHOW[key] ? '<button type="button" data-hide>Hide</button>' : '<button type="button" disabled title="Switched in Takeaway OS">Hide</button>') +
				'</div>');
			tools.addEventListener('click', e => {
				const b = e.target.closest('button');
				if (!b || b.disabled) return;
				if (b.hasAttribute('data-move')) move(key, Number(b.dataset.move));
				if (b.hasAttribute('data-hide')) hide(key);
			});
			node.prepend(tools);
		});
	};

	/* ---------- Panels ---------- */
	let changed = false;
	const panel = (title, body) => {
		const d = el('<dialog class="drawer tte-panel" aria-labelledby="ttePanelTitle"><div class="drawer__panel drawer__panel--owner"><div class="drawer__head"><div><p class="owner-kicker">' + (C.designer ? 'Inkfire builder' : 'Edit site') + '</p><h2 id="ttePanelTitle">' + esc(title) + '</h2></div><button type="button" class="drawer__close" data-close aria-label="Close">×</button></div><div class="drawer__scroll owner"></div></div></dialog>');
		$('.drawer__scroll', d).appendChild(body);
		d.addEventListener('click', e => { if (e.target === d || e.target.closest('[data-close]')) d.close(); });
		d.addEventListener('close', async () => {
			if (d.open || d.dataset.mediaOpen) return;
			d.dispatchEvent(new Event('flush'));
			await queue;
			d.remove();
			if (changed) location.reload();
		});
		document.body.appendChild(d);
		changed = false;
		d.showModal();
		return d;
	};
	const contactLabels = {
		'contact-essentials': ['Contact essentials', 'Contact details beside the message form, with hours and the map below.'],
		'form-and-details': ['Form and details', 'A larger message form with contact details and hours beside it.'],
		'details-first': ['Details first', 'Phone, email and address across the top, with the form below.'],
		'details-and-map': ['Details and map', 'Contact details and opening hours beside the map, with the form below.'],
		'direct-contact': ['Direct contact', 'Centred introduction and contact links above the form.'],
	};
	const layoutOptions = (labels, current, name) => Object.entries(labels).map(([key, [label, note]]) =>
		'<label class="tte-layout-option"><input type="radio" name="' + esc(name) + '" value="' + esc(key) + '"' +
		(key === current ? ' checked' : '') + '><span class="tte-layout-sketch" data-layout="' + esc(key) +
		'" aria-hidden="true"><i></i><i></i><i></i></span><strong>' + esc(label) + '</strong><span>' + esc(note) + '</span></label>'
	).join('');
	const layoutPanel = (title, path, current, labels, settings = '', extraChanges = () => []) => {
		const body = el('<form class="tte-layout-picker"><fieldset class="tte-layout-list"><legend class="sr">' + esc(title) + '</legend>' +
			layoutOptions(labels, current, 'layout') + '</fieldset>' + settings + '<button type="submit" class="btn btn--soft" disabled>Apply to draft</button></form>');
		const picker = panel(title, body);
		const fieldsets = $$('fieldset', body);
		const submit = $('button[type="submit"]', body);
		const changes = () => {
			const data = new FormData(body);
			const value = data.get('layout');
			const fields = Object.hasOwn(labels, value) && value !== current ? [{ path, value }] : [];
			return fields.concat(extraChanges(data));
		};
		body.addEventListener('input', () => { submit.disabled = !changes().length; });
		body.addEventListener('submit', async event => {
			event.preventDefault();
			const fields = changes();
			if (!fields.length) return;
			fieldsets.forEach(set => { set.disabled = true; });
			submit.disabled = true;
			try {
				for (const field of fields) await api('/field', field);
				if (picker.open) picker.close();
				location.reload();
			} catch (err) {
				fieldsets.forEach(set => { set.disabled = false; });
				submit.disabled = false;
				fail(err);
			}
		});
		return { picker, body };
	};
	const homePanel = () => {
		const { current, original, layouts, groups, other } = C.homeLibrary;
		const names = key => key.replaceAll('-', ' ').replace(/^./, c => c.toUpperCase());
		const choices = { ...layouts };
		// Keep every earlier layout available without changing its saved key.
		const legacy = Object.fromEntries(other.map(key => [key, [names(key), 'Existing layout']]));
		if (legacy[current]) choices[current] = legacy[current];
		const fields = Object.values(groups).flat();
		const control = ({ path, label, type, options, value }) => {
			const name = ' name="' + esc(path) + '"';
			if (path === 'home.popular') {
				const dishes = new Map(options.map(dish => [dish.id, dish.name]));
				for (const id of value) if (!dishes.has(id)) dishes.set(id, 'Unavailable · ' + id);
				return '<p>These picks also appear on the menu hub. Leave all four blank to use the first available dishes. Change prices and photos in the menu.</p>' +
					Array.from({ length: Math.max(4, value.length) }, (_, index) =>
						'<label>Dish ' + (index + 1) + '<select' + name + '><option value="">No selection</option>' +
						Array.from(dishes, ([id, text]) => '<option value="' + esc(id) + '"' + (value[index] === id ? ' selected' : '') + '>' + esc(text) + '</option>').join('') +
						'</select></label>').join('');
			}
			if (type === 'toggle') return '<label><input type="checkbox"' + name + (value ? ' checked' : '') + '> ' + esc(label) + '</label>';
			if (type === 'image' || type === 'video') {
				const kind = type === 'video' ? 'film' : 'photo';
				return '<div class="tte-home-media"><strong>' + esc(label) + '</strong><input type="hidden"' + name + ' value="' + esc(value) + '">' +
					'<button type="button" class="btn btn--soft" data-home-media="' + kind + '">' + (value ? 'Replace ' : 'Choose ') + kind + '</button>' +
					'<button type="button" class="btn btn--soft" data-home-clear' + (value ? '' : ' disabled') + '>Remove ' + kind + '</button></div>';
			}
			let input = '<input' + name + ' value="' + esc(value) + '">';
			if (type === 'choice') input = '<select' + name + '>' + options.map(k => '<option value="' + esc(k) + '"' + (k === value ? ' selected' : '') + '>' + esc(names(k)) + '</option>').join('') + '</select>';
			if (type === 'textarea' || path === 'home.lede') input = '<textarea rows="3"' + name + '>' + esc(value) + '</textarea>';
			return '<label>' + esc(label) + input + '</label>';
		};
		const group = ([title, controls]) =>
			'<details class="tte-home-group"><summary>' + esc(title) + '</summary><fieldset class="tte-footer-settings"><legend class="sr">' + esc(title) + '</legend>' +
			controls.map(control).join('') + '</fieldset></details>';
		const categories = [
			['Hero content', ['Headline and ordering', 'Poster and bento', 'Inn and colour split · tabletop', 'Photo and cinema film', 'Bento tiles']],
			['Header and offer banner', ['Header and offer banner']],
			['Menu and featured dishes', ['Page sections', 'Featured dishes']],
		];
		const remaining = new Map(Object.entries(groups));
		const settings = '<details class="tte-home-group" data-legacy><summary>Earlier layouts</summary><fieldset class="tte-layout-list"><legend class="sr">Earlier layouts</legend>' +
			layoutOptions(Object.fromEntries(Object.entries(legacy).filter(([key]) => key !== current)), current, 'layout') + '</fieldset></details>' +
			'<button type="button" data-restore-opening class="btn btn--soft">Reset to ' + esc(choices[original]?.[0] || names(original)) + '</button>' +
			categories.map(([title, keys]) => {
				const entries = keys.filter(key => remaining.has(key)).map(key => [key, remaining.get(key)]);
				for (const [key] of entries) remaining.delete(key);
				if (!entries.length) return '';
				if (entries.length === 1) return group(entries[0]);
				return '<details class="tte-home-group"><summary>' + title + '</summary>' + entries.map(group).join('') + '</details>';
			}).join('') +
			'<details class="tte-home-group"><summary>Other page content</summary>' + Array.from(remaining, group).join('') + '</details>';
		const changes = data => {
			const edits = [];
			const layout = data.get('layout');
			if (!Object.hasOwn(choices, layout) && other.includes(layout)) edits.push({ path: 'home.heroStyle', value: layout });
			for (const field of fields) {
				const { path, type, value } = field;
				if (path === 'home.popular') {
					const next = data.getAll(path).filter(Boolean);
					if (JSON.stringify(next) !== JSON.stringify(value)) edits.push({ path, value: [...new Set(next)] });
					continue;
				}
				const next = type === 'toggle' ? data.has(path) : data.get(path);
				const before = type === 'toggle' ? Boolean(value) : String(value || (type === 'choice' ? field.options[0] : ''));
				if (next !== before) {
					edits.push({ path, value: next });
					if (path === 'show.site.promo') edits.push({ path: 'promo.on', value: next });
				}
			}
			return edits;
		};
		const { picker, body } = layoutPanel('Homepage setup', 'home.heroStyle', current, choices, settings, changes);
		const hero = el('<details class="tte-home-group tte-hero-choice"><summary>Hero layout <span></span></summary></details>');
		body.prepend(hero);
		hero.append($('.tte-layout-list', body), $('[data-legacy]', body), $('[data-restore-opening]', body));
		const syncLayout = () => {
			const key = $('input[name="layout"]:checked', body).value;
			$('summary span', hero).textContent = choices[key]?.[0] || names(key);
			$('[data-restore-opening]', hero).hidden = original === key;
			$('[name="home.tableStyle"]', body)?.closest('details')?.toggleAttribute('hidden', !['inn', 'colour-split'].includes(key));
			$('[name="home.clubTitle"]', body)?.closest('details')?.toggleAttribute('hidden', key !== 'grill-grid');
		};
		body.addEventListener('change', syncLayout);
		syncLayout();
		body.addEventListener('click', async event => {
			const button = event.target.closest('button');
			if (!button) return;
			if (button.hasAttribute('data-restore-opening')) {
				const selected = $('input[name="layout"][value="' + CSS.escape(original) + '"]', body);
				for (let group = selected.closest('details'); group; group = group.parentElement.closest('details')) group.open = true;
				selected.click();
				selected.focus();
				return;
			}
			const row = button.closest('.tte-home-media');
			if (!row) return;
			const input = $('input', row);
			const choose = $('[data-home-media]', row);
			const kind = choose.dataset.homeMedia;
			if (button === choose) {
				picker.dataset.mediaOpen = '1';
				picker.close();
				const item = await pickImage('Choose ' + kind, kind === 'film');
				delete picker.dataset.mediaOpen;
				picker.showModal();
				if (item) {
					input.value = item.id;
					if (input.name === 'home.openingPhoto') body.elements.namedItem('home.openingAlt').value = item.alt || '';
				}
			} else {
				input.value = '';
				if (input.name === 'home.openingPhoto') body.elements.namedItem('home.openingAlt').value = '';
			}
			choose.textContent = (input.value ? 'Replace ' : 'Choose ') + kind;
			$('[data-home-clear]', row).disabled = !input.value;
			input.dispatchEvent(new Event('input', { bubbles: true }));
			choose.focus();
		});
	};
	const locationField = current => '<label>Additional shop locations <small>One per line. Use Name | Address | Directions URL. Shared with the locations footer.</small><textarea name="locations" rows="3">' + esc(current) + '</textarea></label>';
	const contactPanel = () => {
		const locations = C.contactLocations;
		const settings = '<fieldset class="tte-footer-settings"><legend>Shop locations</legend>' + locationField(locations) + '</fieldset>';
		layoutPanel('Contact layout', 'contact.layout', contact.dataset.contactLayout, Object.fromEntries(contactLayouts.map(key => [key, contactLabels[key]])), settings, data => {
			const value = String(data.get('locations')).trim();
			return value !== locations ? [{ path: 'footer.locations', value }] : [];
		});
	};
	const footerPanel = () => {
		const options = footerOptions;
		const settings = '<fieldset class="tte-footer-settings"><legend>Footer content</legend>' +
			'<label>Footer colour<select name="tone">' + Object.entries({ surface: 'Page colour', tint: 'Soft tint', brand: 'Main brand colour', bright: 'Second brand colour', ink: 'Black' }).map(([key, label]) => '<option value="' + key + '"' + (key === options.tone ? ' selected' : '') + '>' + label + '</option>').join('') + '</select></label>' +
			locationField(options.locations) +
			'<label class="tte-footer-check"><input type="checkbox" name="orderCta"' + (options.orderCta ? ' checked' : '') + '> Show the “Hungry yet?” order banner</label>' +
			'<label class="tte-footer-check"><input type="checkbox" name="newsletterOn"' + (options.newsletterOn ? ' checked' : '') + '> Show the offers signup</label>' +
			'<label>Sender public account ID <small>Use the public ID in the Sender website snippet.</small><input name="senderAccount" value="' + esc(options.senderAccount) + '" maxlength="64" pattern="[A-Za-z0-9_\\-]+" autocomplete="off"></label>' +
			'<label>Sender embedded form ID <small>Use the ID in the published form’s install code. Configure the consent checkbox and double opt-in in Sender.</small><input name="senderForm" value="' + esc(options.senderForm) + '" maxlength="64" pattern="[A-Za-z0-9_\\-]+" autocomplete="off"></label>' +
			'<label>Hosted signup URL <small>Use a hosted form from any email platform, or add it as a fallback for Sender.</small><input type="url" name="newsletterUrl" value="' + esc(options.newsletterUrl) + '" placeholder="https://"></label>' +
			(options.previewUrl ? '<a href="' + esc(options.previewUrl) + '" target="_blank" rel="noopener">Compare the five footers</a>' : '') + '</fieldset>';
		layoutPanel('Footer layout', 'footer.layout', footer.dataset.footerLayout, options.layouts, settings, data => {
			const locations = String(data.get('locations')).trim();
			const newsletterUrl = String(data.get('newsletterUrl')).trim();
			const newsletterOn = data.has('newsletterOn');
			return [
				[data.get('tone'), options.tone, 'footer.tone'],
				[locations, options.locations, 'footer.locations'],
				[newsletterUrl, options.newsletterUrl, 'footer.newsletterUrl'],
				[String(data.get('senderAccount')).trim(), options.senderAccount, 'footer.senderAccount'],
				[String(data.get('senderForm')).trim(), options.senderForm, 'footer.senderForm'],
				[newsletterOn, options.newsletterOn, 'show.footer.newsletter'],
				[data.has('orderCta'), options.orderCta, 'show.footer.orderCta'],
			].filter(([value, previous]) => value !== previous).map(([value, , path]) => ({ path, value }));
		});
	};
	const applyVars = () => { Object.entries(state.vars || {}).forEach(([k, v]) => { if (/^--[a-z0-9-]+$/.test(k)) document.body.style.setProperty(k, v); }); };
	const saveBrand = async (key, value) => {
		try { await api('/field', { path: 'brand.' + key, value: value }); changed = true; applyVars(); paintContrast(); say('Saved as a draft'); }
		catch (err) { fail(err); }
	};
	let contrastEl = null;
	const paintContrast = () => {
		if (!contrastEl) return;
		contrastEl.innerHTML = state.contrast.map(r =>
			'<li><span class="roles__sample" style="background:' + esc(r.bg) + ';color:' + esc(r.fg) + '">Aa</span><span class="roles__job">' + esc(r.label) + '</span>' +
			'<span class="roles__cr ' + (r.ratio >= 4.5 ? 'ok' : r.ratio >= 3 ? 'mid' : 'bad') + '">' + Number(r.ratio).toFixed(1) + ':1</span>' +
			(r.adjusted ? '<span class="roles__adj">Shade adjusted so it stays readable</span>' : '') + '</li>').join('');
	};
	/* Contact details share the Manager draft. Only changed weekly rows are staged. */
	const shopPanel = () => {
		const { contact, days, stale, zones } = state.shop;
		const fields = { address_1: 'Street address', address_2: 'Address line 2 (optional)', town: 'Town', postcode: 'Postcode', phone: 'Phone', email: 'Email' };
		const form = el('<form class="tte-shop"></form>');
		const rows = Object.entries(days).map(([day, row]) => {
			const name = day[0].toUpperCase() + day.slice(1);
			if (row.custom) return '<div class="tte-day"><strong>' + name + '</strong><span>Separate service hours</span></div>';
			const times = ['open', 'close'].map(key =>
				'<input type="time" aria-label="' + name + ' ' + (key === 'open' ? 'opens' : 'closes') + '" name="' + day + '-' + key + '" value="' + esc(row[key]) + '" required>').join('');
			return '<div class="tte-day" data-day="' + day + '"><strong>' + name + '</strong>' + times +
				'<input type="checkbox" role="switch" name="' + day + '" aria-label="' + name + ' open" ' + (row.closed ? '' : 'checked') + '></div>';
		}).join('');
		form.innerHTML =
			'<section class="own"><h3>Address and contact</h3><div class="tte-contact">' +
			Object.entries(fields).map(([key, label]) => '<label>' + label +
				'<input name="' + key + '" type="' + (key === 'email' ? 'email' : key === 'phone' ? 'tel' : 'text') +
				'" maxlength="160" value="' + esc(contact[key]) + '"></label>').join('') + '</div></section>' +
			'<section class="own"><h3>Opening hours</h3><p>Weekly hours affect orders once published. An earlier closing time means the following day.</p>' +
			(stale ? '<p role="alert">The live schedule changed. Reset the hours draft to use the latest times.</p>' : rows) +
			(state.draft.sections.includes('opening_times') ? '<button class="btn btn--soft" type="button" data-reset>Reset hours draft</button>' : '') +
			'<a href="' + esc(C.hoursUrl) + '" target="_blank" rel="noopener">Service hours and closures ↗</a></section>' +
			'<section class="own"><h3>Delivery areas</h3>' +
			zones.map(zone => '<p><strong>' + esc(zone.name) + '</strong> · ' + esc(zone.areas) + '</p>').join('') +
			'<p>Check delivery fees and availability in Delivery settings. Contact Inkfire for custom postcode rules.</p><a href="' + esc(C.deliveryUrl) + '" target="_blank" rel="noopener">Delivery settings ↗</a></section>' +
			'<div class="tte-shop-actions"><p role="alert"></p><button type="submit">Save draft</button><button type="button" data-close>Cancel</button></div>';
		const dialog = panel('Shop details', form);
		const error = $('[role="alert"]', $('.tte-shop-actions', form));
		const controls = form.elements;
		$$('[data-day]', form).forEach(group => {
			const toggle = controls[group.dataset.day];
			const sync = () => $$('input[type=time]', group).forEach(input => { input.disabled = !toggle.checked; });
			sync();
			toggle.addEventListener('change', sync);
		});
		const save = async payload => {
			const submit = $('button[type=submit]', form);
			if (submit.disabled) return;
			submit.disabled = true;
			error.textContent = '';
			try {
				await api('/shop', payload);
				const url = new URL(location.href);
				url.hash = '';
				history.replaceState(null, '', url);
				location.reload();
			} catch (err) {
				error.textContent = err.message;
				submit.disabled = false;
			}
		};
		$('[data-reset]', form)?.addEventListener('click', () => {
			if (window.confirm('Reset weekly hours to the live schedule? Unsaved typing in this panel will be lost.')) save({ resetHours: true });
		});
		form.addEventListener('submit', e => {
			e.preventDefault();
			const info = {}, changes = {};
			for (const key of Object.keys(fields)) {
				const value = controls[key].value.trim();
				if (value !== (contact[key] || '')) info[key] = value;
			}
			$$('[data-day]', form).forEach(group => {
				const day = group.dataset.day;
				const row = { closed: !controls[day].checked, open: controls[day + '-open'].value, close: controls[day + '-close'].value };
				if (Object.keys(row).some(k => row[k] !== days[day][k])) changes[day] = row;
			});
			const payload = {};
			if (Object.keys(info).length) payload.contact = info;
			if (Object.keys(changes).length) payload.days = changes;
			if (Object.keys(payload).length) save(payload);
			else dialog.close();
		});
	};
	const brandPanel = () => {
		const b = state.brand;
		const body = el('<div></div>');
		body.innerHTML =
			'<section class="own"><h3>Logo</h3><div class="logo-btns"><button type="button" class="btn btn--soft" data-logo>' + (b.logo ? 'Change logo' : 'Add logo') + '</button>' + (b.logo ? '<button type="button" class="btn btn--soft" data-logo-clear>Remove logo</button>' : '') + '</div></section>' +
			'<section class="own"><label class="own__lbl" for="tteName">Business name</label><input class="own__in" id="tteName" value="' + esc(b.name) + '"></section>' +
			'<section class="own"><h3>Colours</h3>' +
			'<div class="swatch-in"><input type="color" data-colour="brand" value="' + esc(b.brand || '#1d1d1f') + '" aria-label="Brand colour"><div><b>Brand colour</b><span>Buttons, links and the hero</span></div><input class="own__hex" data-colour="brand" value="' + esc(b.brand) + '" aria-label="Brand colour code"></div>' +
			'<div class="swatch-in"><input type="color" data-colour="pop" value="' + esc(b.pop || '#ffffff') + '" aria-label="Second colour"><div><b>Second colour</b><span>Stickers, offers and highlights</span></div><input class="own__hex" data-colour="pop" value="' + esc(b.pop) + '" aria-label="Second colour code"></div></section>' +
			'<section class="own"><h3>How readable your colours are</h3><p class="own__hint">If a pair would be hard to read, the shade is adjusted for you.</p><ul class="roles tte-contrast"></ul></section>' +
			'<section class="own"><h3>Page mood</h3><div class="mood">' + state.moods.map(m => '<button type="button" data-mood="' + esc(m.key) + '" aria-pressed="' + (b.mood === m.key) + '">' + esc(m.label) + '</button>').join('') + '</div></section>' +
			'<section class="own"><h3>Headline font</h3><div class="fonts">' + state.fonts.map(f => '<button type="button" data-font="' + esc(f.key) + '" aria-pressed="' + (b.font === f.key) + '"><span style="font-family:' + esc(f.css) + '">' + esc((b.name || 'Aa').split(' ')[0]) + '</span><small>' + esc(f.label) + '</small></button>').join('') + '</div></section>' +
			'<section class="own"><h3>Button shape</h3><div class="mood">' + state.buttons.map(k => '<button type="button" data-button="' + esc(k) + '" aria-pressed="' + (b.button === k) + '">' + esc({ pill: 'Round', rounded: 'Soft corners', square: 'Square' }[k] || k) + '</button>').join('') + '</div></section>';
		contrastEl = $('.tte-contrast', body);
		paintContrast();
		const picker = panel('Your brand', body);
		const pending = new Map();
		const flush = key => {
			const save = pending.get(key);
			if (!save) return;
			clearTimeout(save.timer);
			pending.delete(key);
			saveBrand(key, save.value);
		};
		picker.addEventListener('flush', () => pending.forEach((_, key) => flush(key)));
		body.addEventListener('input', e => {
			const c = e.target.dataset.colour;
			if (c) {
				let v = e.target.value.trim();
				if (!/^#?[0-9a-f]{6}$/i.test(v)) return;
				if (v[0] !== '#') v = '#' + v;
				$$('[data-colour="' + c + '"]', body).forEach(i => { if (i !== e.target) i.value = v; });
				clearTimeout(pending.get(c)?.timer);
				pending.set(c, { value: v, timer: setTimeout(() => flush(c), 350) });
			}
		});
		$('#tteName', body).addEventListener('change', e => saveBrand('name', e.target.value.trim()));
		body.addEventListener('click', async e => {
			const btn = e.target.closest('button');
			if (!btn) return;
			for (const k of ['mood', 'font', 'button']) {
				if (btn.dataset[k]) {
					$$('[data-' + k + ']', body).forEach(x => x.setAttribute('aria-pressed', String(x === btn)));
					saveBrand(k, btn.dataset[k]);
				}
			}
			if (btn.hasAttribute('data-logo')) {
				picker.dataset.mediaOpen = '1';
				picker.close();
				const img = await pickImage('Choose your logo');
				delete picker.dataset.mediaOpen;
				picker.showModal();
				if (img) await saveBrand('logo', img.id);
			}
			if (btn.hasAttribute('data-logo-clear')) saveBrand('logo', '');
		});

	};
	const sectionsPanel = () => {
		if (C.aboutSections?.intro) {
			aboutPanel();
			return;
		}
		const groups = { home: 'Home page', menu: 'Menu page', about: 'About page', contact: 'Contact page', features: 'Paid features on the page', site: 'Every page' };
		const body = el('<div></div>');
		body.innerHTML = Object.entries(groups).map(([g, label]) => {
			const rows = state.show.filter(s => s.group === g);
			if (!rows.length) return '';
			return '<section class="own"><h3>' + esc(label) + '</h3><ul class="tte-list">' + rows.map(s =>
				'<li><label><input type="checkbox" data-show="' + esc(s.key) + '"' + (s.on ? ' checked' : '') + '> ' + esc(s.label) + '</label></li>').join('') + '</ul></section>';
		}).join('') + '<p class="own__hint">Paid features also need to be switched on in Takeaway OS before they show.</p>';
		body.addEventListener('change', async e => {
			const key = e.target.dataset.show;
			if (!key) return;
			try { await api('/field', { path: key, value: e.target.checked }); changed = true; say(e.target.checked ? 'Shown in your draft' : 'Hidden in your draft'); }
			catch (err) { e.target.checked = !e.target.checked; fail(err); }
		});
		panel('Sections', body);
	};
	const aboutItem = (path, item = []) => '<div class="tte-about-item" data-about-item><label>' +
		(path === 'history.steps' ? 'Year or milestone' : 'Heading') + '<input value="' + esc(item[0]) + '"></label>' +
		'<label>Description<textarea rows="2">' + esc(item[1]) + '</textarea></label>' +
		'<button class="btn btn--soft" type="button" data-remove-about-item>Remove item</button></div>';
	const aboutField = field => {
		const { path, type, value, options, label } = field;
		const attr = ' data-about-path="' + esc(path) + '"';
		if (path === 'about.introStyle') {
			const notes = { banner: 'Wide image below the headline.', split: 'Image beside the text.', centred: 'A text-led hero without a photo.' };
			const layouts = Object.fromEntries(Object.entries(options).map(([key, name]) => [key, [name, notes[key]]]));
			return '<fieldset class="tte-layout-list tte-about-hero-options"><legend>' + esc(label) + '</legend>' +
				layoutOptions(layouts, value, path) + '</fieldset>';
		}
		if (type === 'list') {
			return '<fieldset class="tte-about-list" data-about-list="' + esc(path) + '"><legend>' + esc(label) + '</legend>' +
				(Array.isArray(value) ? value.map(item => aboutItem(path, item)).join('') : '') +
				'<button type="button" class="btn btn--soft" data-add-about-item>Add item</button></fieldset>';
		}
		if (type === 'image') {
			const hasImage = Boolean(value);
			return '<div class="tte-about-image"><strong>' + esc(label) + '</strong><input type="hidden"' + attr + ' value="' + esc(value) + '">' +
				'<button type="button" class="btn btn--soft" data-about-image>' + (hasImage ? 'Replace photo' : 'Choose photo') + '</button>' +
				'<button type="button" class="btn btn--soft" data-clear-about-image' + (hasImage ? '' : ' disabled') + '>Remove photo</button></div>';
		}
		let control;
		if (type === 'choice') {
			control = '<select' + attr + '>' + Object.entries(options).map(([key, name]) =>
				'<option value="' + esc(key) + '"' + (key === value ? ' selected' : '') + '>' + esc(name) + '</option>').join('') + '</select>';
		} else if (type === 'textarea') {
			control = '<textarea rows="3"' + attr + '>' + esc(value) + '</textarea>';
		} else {
			control = '<input' + attr + ' value="' + esc(value) + '">';
		}
		return '<label>' + esc(label) + control + '</label>';
	};
	const aboutPanel = () => {
		const definitions = C.aboutSections;
		const order = [...state.aboutOrder];
		const section = key => {
			const spec = definitions[key];
			const shown = state.show.some(row => row.key === 'show.about.' + key && row.on);
			const name = esc(spec.label);
			const controls = key === 'intro' ? '' : '<div class="tte-about-controls"><label><input type="checkbox" data-about-show' +
				(shown ? ' checked' : '') + '> Show ' + name + '</label><div class="tte-about-move">' +
				'<button type="button" class="btn btn--soft" data-about-move="-1" aria-label="Move ' + name + ' up">↑</button>' +
				'<button type="button" class="btn btn--soft" data-about-move="1" aria-label="Move ' + name + ' down">↓</button></div></div>';
			return '<article class="tte-about-row" data-about-key="' + esc(key) + '"><h3>' + name + '</h3>' + controls +
				'<details class="tte-about-fields"' + (key === 'intro' ? ' open' : '') + '><summary>' +
				(key === 'intro' ? 'Layout, copy and photo' : 'Edit ' + name.toLowerCase() + ' content and design') + '</summary><div class="tte-about-inputs">' +
				spec.fields.map(aboutField).join('') + (key === 'visit' ? '<p class="own__hint">Opening hours use the shop hours saved in Takeaway Manager.</p>' : '') + '</div></details></article>';
		};
		const form = el('<form class="tte-about-form"><p class="own__hint">Choose the hero layout, then show and arrange the sections you need.</p><fieldset class="tte-about-all"><legend class="sr">About sections</legend>' +
			section('intro') + '<div data-about-order>' + order.map(section).join('') + '</div></fieldset>' +
			'<button type="submit" class="btn btn--soft">Apply to draft</button></form>');
		const dialog = panel('About hero and sections', form);
		const rows = $('[data-about-order]', form);
		const readOrder = () => Array.from(rows.children, row => row.dataset.aboutKey);
		const moveLimits = () => Array.from(rows.children).forEach((row, index) => {
			$('[data-about-move="-1"]', row).disabled = index === 0;
			$('[data-about-move="1"]', row).disabled = index === rows.children.length - 1;
		});
		moveLimits();
		form.addEventListener('click', async event => {
			const button = event.target.closest('button');
			if (!button || button.type === 'submit') return;
			const row = button.closest('[data-about-key]');
			if (button.hasAttribute('data-about-move')) {
				const up = button.dataset.aboutMove === '-1';
				const other = up ? row.previousElementSibling : row.nextElementSibling;
				if (!other) return;
				rows.insertBefore(up ? row : other, up ? other : row);
				moveLimits();
				const available = $$('[data-about-move]', row).find(control => !control.disabled);
				(button.disabled ? available : button)?.focus();
				say(definitions[row.dataset.aboutKey].label + ' is now section ' + (readOrder().indexOf(row.dataset.aboutKey) + 1));
			} else if (button.hasAttribute('data-add-about-item')) {
				const item = el(aboutItem(button.closest('[data-about-list]').dataset.aboutList));
				button.before(item);
				$('input', item).focus();
			} else if (button.hasAttribute('data-remove-about-item')) {
				const item = button.closest('[data-about-item]');
				const list = item.parentElement;
				item.remove();
				$('[data-add-about-item]', list).focus();
			} else if (button.hasAttribute('data-about-image') || button.hasAttribute('data-clear-about-image')) {
				const image = button.closest('.tte-about-image');
				const input = $('[data-about-path]', image);
				if (button.hasAttribute('data-about-image')) {
					dialog.dataset.mediaOpen = '1';
					dialog.close();
					const photo = await pickImage('Choose About photo');
					delete dialog.dataset.mediaOpen;
					dialog.showModal();
					if (photo) input.value = photo.id;
				} else {
					input.value = '';
				}
				const choose = $('[data-about-image]', image);
				choose.textContent = input.value ? 'Replace photo' : 'Choose photo';
				$('[data-clear-about-image]', image).disabled = !input.value;
				choose.focus();
			}
		});
		form.addEventListener('submit', async event => {
			event.preventDefault();
			const fields = [];
			const orderChange = readOrder();
			$$('[data-about-key]', form).forEach(row => {
				const key = row.dataset.aboutKey;
				const show = $('[data-about-show]', row);
				if (show) {
					const path = 'show.about.' + key;
					if (show.checked !== state.show.some(section => section.key === path && section.on)) fields.push({ path, value: show.checked });
				}
				definitions[key].fields.forEach(field => {
					const { path, type, value } = field;
					if (type === 'list') {
						const list = $('[data-about-list="' + CSS.escape(path) + '"]', row);
						const data = $$('[data-about-item]', list).map(item => [$('input', item).value.trim(), $('textarea', item).value.trim()]).filter(item => item.some(Boolean));
						if (JSON.stringify(data) !== JSON.stringify(value || [])) fields.push({ path, value: data });
					} else {
						const data = path === 'about.introStyle'
							? form.elements.namedItem(path).value
							: $('[data-about-path="' + CSS.escape(path) + '"]', row).value.trim();
						if (data !== String(value ?? '')) fields.push({ path, value: data });
					}
				});
			});
			const reordered = orderChange.join(',') !== order.join(',');
			if (!fields.length && !reordered) {
				dialog.close();
				return;
			}
			const settings = $('.tte-about-all', form);
			const submit = $('button[type="submit"]', form);
			settings.disabled = submit.disabled = true;
			try {
				for (const field of fields) await api('/field', field);
				if (reordered) await api('/order', { page: 'about', keys: orderChange });
				location.reload();
			} catch (err) {
				settings.disabled = submit.disabled = false;
				fail(err);
			}
		});
	};
	const historyPanel = () => {
		const body = el('<div></div>');
		body.innerHTML = state.history.length
			? '<p class="own__hint">Each time you publish, the version it replaces is kept here. The last ten are kept.</p><ul class="tte-list">' + state.history.map(h =>
				'<li class="tte-hist"><span>' + esc(h.published_at) + (h.author ? ' · ' + esc(h.author) : '') + '</span><button type="button" class="btn btn--soft" data-restore="' + esc(h.id) + '">Restore as draft</button></li>').join('') + '</ul>'
			: '<p class="own__hint">Nothing published from here yet. Earlier versions appear after your first publish.</p>';
		body.addEventListener('click', async e => {
			const id = e.target.dataset && e.target.dataset.restore;
			if (!id) return;
			try { await api('/restore', { history_id: id }); changed = true; say('Earlier version restored as a draft'); e.target.closest('dialog').close(); }
			catch (err) { fail(err); }
		});
		panel('Earlier versions', body);
	};

	/* ---------- Bar actions ---------- */
	bar.addEventListener('click', async e => {
		const b = e.target.closest('button');
		if (!b || b.disabled) return;
		await queue;
		switch (b.dataset.tte) {
			case 'setup': {
				if (!C.designer) return;
				const tools = $('#tteSetup', bar);
				tools.hidden = !tools.hidden;
				b.setAttribute('aria-expanded', String(!tools.hidden));
				document.body.classList.toggle('tte-designing', !tools.hidden);
				if (tools.hidden) $$('.tte-tools').forEach(n => n.remove());
				else sectionTools();
				break;
			}
			case 'opening': homePanel(); break;
			case 'layout': contactPanel(); break;
			case 'footer': footerPanel(); break;
			case 'brand': brandPanel(); break;
			case 'shop': if (state.shop && !state.draft.setup_pending) shopPanel(); break;
			case 'sections': sectionsPanel(); break;
			case 'history': historyPanel(); break;
			case 'preview': location.href = C.previewUrl; break;
			case 'exit': location.href = C.exitUrl; break;
			case 'discard':
				if (!window.confirm('Throw away all unpublished changes? This cannot be undone.')) return;
				try { await api('/discard', {}); say('Draft discarded'); location.reload(); } catch (err) { fail(err); }
				break;
			case 'publish':
				const labels = { storefront: C.designer ? 'Storefront layout, content and branding' : 'Page content and branding', business_info: 'Shop details', social_links: 'Social links', opening_times: 'Weekly hours (affects orders)' };
				const list = state.draft.sections.map(key => '• ' + labels[key]).join('\n');
				if (b.disabled || !window.confirm('Publish these shared drafts for all visitors?\n\n' + list)) return;
				b.disabled = true;
				try { await api('/publish', {}); say('Published. Visitors now see your changes.'); } catch (err) { fail(err); paintBar(); }
				break;
		}
	});

	api('').then(() => {
		applyVars();
		if (state.draft.setup_pending) {
			$$('[data-edit]').forEach(node => node.removeAttribute('data-edit'));
			$$('[data-edit-img]').forEach(node => node.removeAttribute('data-edit-img'));
			$$('.ph__swap').forEach(button => button.remove());
			say('Editing is paused while Inkfire updates the layout.');
			return;
		}
		enableEditing();
		enablePhotos();
		if (C.designer) $('[data-tte="setup"]', bar).click();
		if (location.hash === '#shop-details' && state.shop) shopPanel();
	}).catch(err => { message.textContent = 'Editor unavailable'; fail(err); });
})();
