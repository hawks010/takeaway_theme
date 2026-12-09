/* Showroom: link the live demo back to the landing page and keep the URL in step with the chosen look. */
(() => {
	const cfg = window.TSR || {};
	const bar = document.querySelector('.demo');
	const pick = document.getElementById('presetPick');
	if (!bar || !pick || !cfg.home) return;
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
		const url = cfg.demo + encodeURIComponent(k) + '/' + location.hash;
		if (location.pathname !== new URL(cfg.demo + k + '/', location.href).pathname) history.replaceState(history.state, '', url);
	};
	pick.addEventListener('change', () => setTimeout(sync, 0));
	sync();
})();
