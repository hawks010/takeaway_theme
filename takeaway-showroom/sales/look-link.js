(() => {
  if (location.hash !== '#looks') return;

  // The browser can follow the fragment before the gallery, fonts and artwork finish laying out.
  const input = new AbortController();
  const stop = () => input.abort();
  for (const event of ['wheel', 'touchstart', 'pointerdown', 'keydown']) {
    window.addEventListener(event, stop, { passive: true, signal: input.signal });
  }

  const loaded = document.readyState === 'complete'
    ? Promise.resolve()
    : new Promise(resolve => window.addEventListener('load', resolve, { once: true }));

  loaded.then(() => document.fonts?.ready).then(() => requestAnimationFrame(() => {
    if (!input.signal.aborted && location.hash === '#looks') {
      document.getElementById('looks')?.scrollIntoView({ block: 'start', behavior: 'instant' });
    }
    input.abort();
  }));
})();
