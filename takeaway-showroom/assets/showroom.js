/* Takeaway Showroom landing: look filters, "Pick this look", the live brand try-out, and the enquiry form. */
(() => {
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const cfg = window.TSR_LANDING || {};

	/* Filter the looks */
	const chips = $$('.tsr-chip');
	chips.forEach(c => c.addEventListener('click', () => {
		const f = c.dataset.filter;
		chips.forEach(x => x.setAttribute('aria-pressed', String(x === c)));
		$$('.tsr-card').forEach(card => { card.hidden = f !== 'all' && card.dataset.group !== f; });
	}));

	/* Pick a look: preselect it in the form and show its preview */
	const select = $('[data-pick-select]');
	const img = $('[data-pick-img]');
	const cap = $('[data-pick-cap]');
	const shotBase = img ? img.getAttribute('src').replace(/[a-z0-9-]+-d\.webp.*$/, '') : '';
	const showPick = k => {
		if (!img || !cap || !select) return;
		const opt = select.querySelector('option[value="' + CSS.escape(k) + '"]');
		const key = opt && k ? k : 'burger';
		const nextShot = opt?.dataset.shot || shotBase + key + '-d.webp';
		cap.textContent = opt && k ? opt.textContent : 'Pick a look below, or leave it to us';
		if (img.getAttribute('src') === nextShot) return;
		img.style.opacity = '.3';
		img.onload = img.onerror = () => { img.style.opacity = ''; };
		img.src = nextShot;
	};
	if (select) select.addEventListener('change', () => showPick(select.value));
	$$('[data-pick]').forEach(a => a.addEventListener('click', e => {
		if (!select) return;
		e.preventDefault();
		select.value = a.dataset.pick;
		showPick(a.dataset.pick);
		history.replaceState(null, '', '?look=' + encodeURIComponent(a.dataset.pick) + '#pick');
		$('#pick').scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
		setTimeout(() => { const n = $('input[name="name"]'); if (n) n.focus({ preventScroll: true }); }, 500);
	}));

	/* Try it: name, colour and font change the mini storefront */
	const stage = $('[data-preview]');
	if (stage) {
		const nameIn = $('[data-in-name]');
		const outs = $$('[data-out-name], [data-out-title]');
		const setName = () => { const v = (nameIn.value || '').trim() || 'Your Takeaway'; outs.forEach(o => { o.textContent = v; }); };
		if (nameIn) nameIn.addEventListener('input', setName);
		const press = (group, btn) => $$('button', group).forEach(b => b.setAttribute('aria-pressed', String(b === btn)));
		$$('.tsr-dot').forEach(b => b.addEventListener('click', () => {
			stage.style.setProperty('--tb', b.dataset.b);
			stage.style.setProperty('--tp', b.dataset.p);
			press(b.parentElement, b);
		}));
		$$('.tsr-seg button').forEach(b => b.addEventListener('click', () => {
			stage.style.setProperty('--tf', "'" + b.dataset.f + "'");
			press(b.parentElement, b);
		}));
	}

	/* Enquiry form */
	const form = $('[data-lead-form]');
	if (!form || !cfg.endpoint) return;
	const msg = $('[data-form-msg]', form);
	const btn = $('button[type="submit"]', form);
	const clear = () => {
		$$('.tsr-err', form).forEach(e => { e.textContent = ''; });
		$$('.is-bad', form).forEach(e => e.classList.remove('is-bad'));
		$$('[aria-invalid]', form).forEach(e => e.removeAttribute('aria-invalid'));
	};
	const fieldErr = (name, text) => {
		const el = $('#err-' + name, form);
		const input = form.elements[name];
		if (el) el.textContent = text;
		if (input) { input.setAttribute('aria-invalid', 'true'); const f = input.closest('.tsr-field'); if (f) f.classList.add('is-bad'); }
	};
	form.addEventListener('submit', async e => {
		e.preventDefault();
		clear();
		msg.className = 'tsr-form__msg';
		msg.textContent = '';
		const d = Object.fromEntries(new FormData(form).entries());
		d.consent = form.elements.consent.checked ? 1 : 0;
		const bad = {};
		if (!d.name.trim()) bad.name = 'Enter your name.';
		if (!d.business.trim()) bad.business = 'Enter your takeaway’s name.';
		if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email.trim())) bad.email = 'Enter an email address like name@example.co.uk.';
		if (!d.consent) bad.consent = 'Tick the box so we can contact you about your site.';
		if (Object.keys(bad).length) {
			Object.entries(bad).forEach(([k, v]) => fieldErr(k, v));
			const first = form.elements[Object.keys(bad)[0]];
			if (first) first.focus();
			return;
		}
		btn.disabled = true;
		btn.textContent = 'Sending…';
		try {
			const r = await fetch(cfg.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d), credentials: 'same-origin' });
			const j = await r.json().catch(() => ({}));
			if (r.ok) {
				form.classList.add('is-sent');
				msg.className = 'tsr-form__msg is-ok';
				msg.textContent = 'Thanks, ' + d.name.trim().split(' ')[0] + '. We’ve got your details and will be in touch soon.';
				msg.setAttribute('tabindex', '-1');
				msg.focus();
				return;
			}
			const fields = j && j.data && j.data.fields;
			if (fields) Object.entries(fields).forEach(([k, v]) => fieldErr(k, v));
			msg.className = 'tsr-form__msg is-bad';
			msg.textContent = (j && j.message) || 'Sorry, that didn’t send. Please try again.';
		} catch (err) {
			msg.className = 'tsr-form__msg is-bad';
			msg.textContent = 'You seem to be offline. Check your connection and try again.';
		}
		btn.disabled = false;
		btn.textContent = 'Send';
	});
})();
