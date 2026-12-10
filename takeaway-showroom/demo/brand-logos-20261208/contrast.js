/* Takeaway demo wordmarks: pick the normal or reversed artwork for the surface behind each logo. 9 December 2026. */
(() => {
  'use strict';
  const DIR = '/brand-logos-20261208/';
  const cv = document.createElement('canvas'); cv.width = cv.height = 1;
  const cx = cv.getContext('2d', { willReadFrequently: true });
  const parse = (c) => {
    if (!c || c === 'transparent' || c === 'rgba(0, 0, 0, 0)') return null;
    cx.clearRect(0, 0, 1, 1); cx.fillStyle = '#000'; cx.fillStyle = c; cx.fillRect(0, 0, 1, 1);
    const [r, g, b, a] = cx.getImageData(0, 0, 1, 1).data;
    return { r, g, b, a: a / 255 };
  };
  const lum = ({ r, g, b }) => { const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
  function surface(host) {
    const r = host.getBoundingClientRect(); if (!r.width) return null;
    const x = r.left + r.width / 2, y = r.top + r.height / 2;
    const stack = x >= 0 && y >= 0 && x < innerWidth && y < innerHeight ? document.elementsFromPoint(x, y).filter((el) => !host.contains(el)) : [];
    // Off screen (a footer before it is scrolled to): judge by the logo's own parents instead.
    if (!stack.length) for (let el = host.parentElement; el; el = el.parentElement) stack.push(el);
    for (const el of stack) {
      if (el.tagName === 'IMG' || el.tagName === 'VIDEO' || el.tagName === 'PICTURE') return { dark: true, photo: true };
      const cs = getComputedStyle(el);
      if (cs.backgroundImage && cs.backgroundImage.includes('url(')) return { dark: true, photo: true };
      let c = parse(cs.backgroundColor);
      if ((!c || c.a <= 0.5) && cs.backgroundImage.includes('gradient')) {
        const m = cs.backgroundImage.match(/(rgba?\([^)]*\)|color\([^)]*\)|oklch\([^)]*\)|#[0-9a-f]{3,8})/i);
        if (m) c = parse(m[1]);
      }
      if (c && c.a > 0.5) return { dark: lum(c) < 0.32, photo: false, c };
    }
    return { dark: false, photo: false };
  }
  // Main colour of each wordmark that is not near-black: used to spot a logo sitting on its own colour.
  const ACCENT = { pizza: [240, 31, 6], diner: [222, 8, 19], chinese: [147, 10, 13], parlour: [200, 38, 44], korean: [215, 38, 46], african: [201, 72, 1], greek: [8, 40, 171], chippy: [245, 197, 9], van: [227, 200, 3] };
  const near = (a, c) => Math.hypot(a[0] - c.r, a[1] - c.g, a[2] - c.b) < 130;
  function apply() {
    document.querySelectorAll('.ts-demo-wordmark').forEach((host) => {
      const img = host.querySelector('img'); if (!img || !img.src.includes(DIR)) return;
      const s = surface(host); if (!s) return;
      const base = img.src.replace(/-(light|mono)(\.webp)/, '$2');
      const key = (base.match(/\/([a-z]+)\.webp/) || [])[1];
      const clash = s.c && ACCENT[key] && near(ACCENT[key], s.c);
      const want = clash ? base.replace(/(\.webp)/, '-mono$1') : s.dark ? base.replace(/(\.webp)/, '-light$1') : base;
      if (img.src !== want) img.src = want;
      host.classList.toggle('is-over-photo', s.photo);
    });
  }
  let queued = false;
  const later = () => { if (queued) return; queued = true; requestAnimationFrame(() => { queued = false; apply(); }); };
  addEventListener('scroll', later, { passive: true });
  addEventListener('resize', later);
  addEventListener('load', () => { apply(); setTimeout(apply, 600); setTimeout(apply, 1800); });
  new MutationObserver(later).observe(document.documentElement, { subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'data-look', 'style'] });
  later();
})();
