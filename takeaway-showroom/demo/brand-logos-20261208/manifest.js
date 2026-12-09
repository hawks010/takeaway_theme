/* Takeaway demo wordmarks — 8 December 2026.
 * Load after presets.js and before site.js. This changes only shipped demo logos.
 * Uploaded logos and edited business names retain the existing brand treatment.
 */
(() => {
  'use strict';

  const VERSION = '20261208';
  const DIRECTORY = 'https://takeaway.inkfire.dev/wp-content/plugins/takeaway-showroom/demo/brand-logos-20261208/';
  const CONTENT_KEY = 'tsu-site-v1';
  const MIGRATION_KEY = 'tsu-demo-wordmarks-' + VERSION;
  const KEYS = ['burger', 'curry', 'greek', 'italian', 'pizza', 'diner', 'chippy', 'cafe', 'bubble', 'pub', 'kebab', 'mixed', 'african', 'chicken', 'van', 'neon', 'chinese'];
  const records = window.TS_CONTENT;
  if (!records || window.TS_DEMO_WORDMARKS?.version === VERSION) return;

  const logos = Object.create(null);
  for (const key of KEYS) {
    const brand = records[key]?.brand;
    if (!brand || typeof brand.name !== 'string') continue;
    logos[key] = Object.freeze({ name: brand.name, src: DIRECTORY + key + '.webp', previousLogo: brand.logo });
    brand.logo = logos[key].src;
  }

  // Uploaded images are PNG/JPEG data URLs. Match only the exact old SVG badge
  // structure, allowing its former palette colours to differ.
  const stockBadge = value => {
    if (typeof value !== 'string' || !value.startsWith('data:image/svg+xml,')) return null;
    try {
      const svg = decodeURIComponent(value.slice('data:image/svg+xml,'.length));
      if (!svg.startsWith('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="18" fill="')) return null;
      return svg.replace(/#[0-9a-f]{3,8}\b/gi, '#colour');
    } catch (_) { return null; }
  };
  const isPreviousDefault = (value, previous) => {
    if (value == null || value === '') return true;
    if (value === previous) return true;
    const candidate = stockBadge(value);
    return candidate !== null && candidate === stockBadge(previous);
  };
  const canRefreshLogo = (key, brand) => {
    const logo = logos[key];
    return !!logo && !!brand && brand.name === logo.name &&
      (brand.logo === logo.src || (!!brand.logo && isPreviousDefault(brand.logo, logo.previousLogo)));
  };
  window.TS_DEMO_WORDMARKS = Object.freeze({ version: VERSION, logos: Object.freeze(logos), canRefreshLogo });

  // One-time migration: later deliberate logo removal must stay removed.
  // Never clear storage or replace the saved content record with defaults.
  try {
    if (localStorage.getItem(MIGRATION_KEY) !== VERSION) {
      const raw = localStorage.getItem(CONTENT_KEY);
      const saved = raw ? JSON.parse(raw) : null;
      let changed = false;
      if (saved && typeof saved === 'object' && !Array.isArray(saved)) {
        for (const [key, logo] of Object.entries(logos)) {
          const brand = saved[key]?.brand;
          if (!brand || brand.name !== logo.name) continue;
          if (isPreviousDefault(brand.logo, logo.previousLogo)) {
            brand.logo = logo.src;
            changed = true;
          }
        }
        if (changed) localStorage.setItem(CONTENT_KEY, JSON.stringify(saved));
      }
      localStorage.setItem(MIGRATION_KEY, VERSION);
    }
  } catch (_) {
    // Storage can be disabled or full. Keep the default content usable and
    // leave any existing saved copy untouched if it cannot be updated safely.
  }

  const norm = (src) => String(src || '').replace(/-(light|mono)(\.webp)/, '$2');
  const initialise = () => {
    const brandLink = document.querySelector('.nav .brand');
    const mark = brandLink?.querySelector('.brand__mark');
    const name = brandLink?.querySelector('.brand__name');
    const app = document.getElementById('app');
    if (!brandLink || !mark || !name) return;
    let frame = 0;

    const restoreFooter = currentName => {
      const footer = app?.querySelector('.sfoot__name.ts-demo-wordmark');
      if (!footer) return;
      footer.textContent = currentName;
      footer.classList.remove('ts-demo-wordmark');
    };

    const enhance = () => {
      frame = 0;
      const logo = logos[document.body.dataset.preset];
      const image = mark.querySelector('img');
      const currentName = name.textContent.trim();
      const shippedImage = !!image && Object.values(logos).some(item => item.src === norm(image.src));
      const matching = !!logo && !!image && norm(image.src) === logo.src && currentName === logo.name;
      const failed = !!image && image.complete && image.naturalWidth === 0;
      const useWordmark = matching && !failed;

      brandLink.classList.toggle('ts-demo-wordmark', useWordmark);
      // A name edited in the demo must not sit beside another shop's wordmark.
      brandLink.classList.toggle('ts-wordmark-name-only', shippedImage && !useWordmark);
      if (!useWordmark) {
        brandLink.style.removeProperty('--ts-wordmark-ratio');
        restoreFooter(currentName);
        return;
      }

      if (image.naturalWidth && image.naturalHeight) {
        brandLink.style.setProperty('--ts-wordmark-ratio', String(image.naturalWidth / image.naturalHeight));
      }
      if (!image.dataset.tsWordmarkEvents) {
        image.dataset.tsWordmarkEvents = VERSION;
        image.addEventListener('error', schedule, { once: true });
        image.addEventListener('load', schedule, { once: true });
      }

      // Reuse the logo actually rendered by the existing brand engine; a
      // custom uploaded logo therefore never receives this footer treatment.
      const footer = app?.querySelector('.sfoot__name');
      if (!footer) return;
      if (!footer.classList.contains('ts-demo-wordmark') && footer.textContent.trim() !== logo.name) return;
      const existing = footer.querySelector('img');
      if (!existing || norm(existing.src) !== logo.src) {
        const art = document.createElement('span');
        art.className = 'ts-wordmark-art';
        const footerImage = document.createElement('img');
        footerImage.src = logo.src;
        footerImage.alt = logo.name;
        footerImage.loading = 'lazy';
        footerImage.decoding = 'async';
        art.appendChild(footerImage);
        footer.replaceChildren(art);
      }
      footer.classList.add('ts-demo-wordmark');
    };

    function schedule() {
      if (!frame) frame = requestAnimationFrame(enhance);
    }

    // Watch only render boundaries, not the whole changing storefront DOM.
    const observer = new MutationObserver(schedule);
    observer.observe(mark, { childList: true });
    observer.observe(name, { childList: true, characterData: true, subtree: true });
    if (app) observer.observe(app, { childList: true });
    schedule();
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialise, { once: true });
  else initialise();
})();
