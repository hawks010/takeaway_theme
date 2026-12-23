/* Showroom: link the live demo back to the landing page and keep the URL in step with the chosen look. */
(() => {
	const cfg = window.TSR || {};
	const bar = document.querySelector('.demo');
	const pick = document.getElementById('presetPick');
	if (!bar || !pick || !cfg.home) return;
	const isolated = new Set(cfg.releaseKeys || []);
	const replaced = new Set(cfg.replacedPresets || []);
	for (const option of Array.from(pick.options)) {
		if (replaced.has(option.value)) option.remove();
	}
	const options = new Set(Array.from(pick.options, option => option.value));
	for (const {key, label} of cfg.presets || []) {
		if (!options.has(key)) pick.add(new Option(label, key));
	}
	const label = k => ((cfg.presets || []).find(p => p.key === k) || {}).label || 'this look';

	const back = document.createElement('a');
	back.className = 'tsr-back';
	back.href = cfg.home + '#looks';
	back.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg><span>All looks</span>';
	back.setAttribute('aria-label', 'Back to all looks');
	bar.insertBefore(back, bar.firstChild);

	const go = document.createElement('a');
	go.className = 'tsr-pick';
	bar.appendChild(go);

	const sync = () => {
		const k = pick.value;
		go.href = String(cfg.pick || '').replace('__KEY__', encodeURIComponent(k));
		go.textContent = 'Pick this look';
		go.setAttribute('aria-label', 'Pick this look: ' + label(k));
		const url = cfg.demo + encodeURIComponent(k) + '/' + location.search + location.hash;
		if (location.pathname !== new URL(cfg.demo + k + '/', location.href).pathname) history.replaceState(history.state, '', url);
	};
	pick.addEventListener('change', event => {
		const key = pick.value;
		const target = new URL(cfg.demo + encodeURIComponent(key) + '/', location.href);
		if (target.pathname !== location.pathname && (isolated.has(key) || isolated.has(window.TS_START_PRESET))) {
			event.stopPropagation();
			const layout = new URLSearchParams(location.search).get('layout');
			if (layout) target.searchParams.set('layout', layout);
			const preview = new URLSearchParams(location.search).get('preview');
			if (['driver','kitchen','owner','team','account','crm'].includes(preview)) target.searchParams.set('preview',preview);
			target.hash = location.hash;
			location.assign(target.href);
			return;
		}
		setTimeout(sync, 0);
	});
	sync();
})();
