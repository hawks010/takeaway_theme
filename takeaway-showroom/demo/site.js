/* Takeaway Studio: marketing pages, brand engine and the owner's front-end editor.
   Three layers, never mixed:
   1. Skin (Inkfire): layout, shapes, motion per takeaway type. CSS only, owners never touch it.
   2. Brand sheet (owner or AI): logo, two colours, a mood and a headline font. Each input feeds
      named roles, and components only ever read roles, so a colour can't land on the wrong element.
   3. Content (owner): words, photos, hours, links. Edited in place on the page. */
window.TSSite = function (ctx) {
	'use strict';
	const { state, presets, esc, icon, money, toast } = ctx;
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ---------- Content store (stands in for the Takeaway OS record) ---------- */
	const KEY = 'tsu-site-v1';
	const clone = o => JSON.parse(JSON.stringify(o));
	try { state.site = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { state.site = null; }
	if (!state.site || !state.site.burger || !state.site.curry) state.site = clone(window.TS_CONTENT);
	/* Fill in fields added to the record since this browser saved its copy (never overwrites the owner's edits). */
	const fillMissing = (to, from) => { for (const k in from) { if (from[k] === undefined) continue; if (to[k] === undefined) to[k] = clone(from[k]); else if (from[k] && typeof from[k] === "object" && !Array.isArray(from[k]) && to[k] && typeof to[k] === "object") fillMissing(to[k], from[k]); } };
	fillMissing(state.site, window.TS_CONTENT);
	const oldNeon = state.site.neon;
	const glazeBird = window.TS_CONTENT.neon;
	if (oldNeon?.brand?.name === 'VOLT' && glazeBird?.brand.name === 'Glaze Bird') {
		const rename = text => typeof text === 'string' ? text.replace(/\bVOLT\b/g, glazeBird.brand.name) : text;
		oldNeon.brand.name = glazeBird.brand.name;
		if (window.TS_DEMO_WORDMARKS?.canRefreshLogo('neon', oldNeon.brand)) oldNeon.brand.logo = glazeBird.brand.logo;
		oldNeon.home.marquee = rename(oldNeon.home.marquee);
		oldNeon.home.aboutText = rename(oldNeon.home.aboutText);
		oldNeon.about.lede = rename(oldNeon.about.lede);
		oldNeon.faq = oldNeon.faq.map(([q, a]) => [rename(q), rename(a)]);
		if (oldNeon.biz.email === 'hello@volt.example') oldNeon.biz.email = glazeBird.biz.email;
		if (oldNeon.promo.code === 'VOLT07') oldNeon.promo.code = glazeBird.promo.code;
		try { localStorage.setItem(KEY, JSON.stringify(state.site)); } catch (e) { /* Keep the updated name for this visit. */ }
	}
	if (oldNeon?.promo?.text === 'Drop 07: Honey butter wings, this week only') {
		oldNeon.promo.text = glazeBird.promo.text;
		try { localStorage.setItem(KEY, JSON.stringify(state.site)); } catch (e) { /* Keep the current offer for this visit. */ }
	}
	// One-off: the curry demo now shows app links (empty links hide them). Fill copies saved before.
	(() => { const c = state.site.curry; if (c && c.biz && c.biz.apps && !c.biz.apps.ios && !c.biz.apps.android && !localStorage.getItem('tsu-apps-fix')) { c.biz.apps = { ...window.TS_CONTENT.curry.biz.apps }; localStorage.setItem('tsu-apps-fix', '1'); try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } } })();
	// One-off: the burger demo now started in 1987 (its black-and-white founders photo has to be believable). Update saved copies.
	(() => { const c = state.site.burger, d = window.TS_CONTENT.burger; if (!c || !c.history || c.history.then.year !== '2019') return; c.history = JSON.parse(JSON.stringify(d.history)); c.biz.since = d.biz.since; c.home.aboutText = d.home.aboutText; if (c.about && d.about) c.about.story = d.about.story; try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } })();
	// One-off: the curry demo now opened in 1968 (a 1998 photo would not be black and white). Update copies saved before the change.
	// New display fonts for the extra demo shops: move saved copies still on the old face.
	(() => { const c = state.site.neon; if (c && c.brand && /^#(7c5cff|6a48ff)$/.test(c.brand.brand)) { Object.assign(c.brand, { brand: '#ff4f9a', mood: 'pop', font: 'lilita' }); try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } } })();
	// Palette refresh (2026-12-06): saved copies still on the old brand colour take the new look.
	(() => { const old = { diner: '#cf1f2e', chicken: '#ffc20e', kebab: '#b3261e', mixed: '#ff5a1f', bubble: '#6c2bd9', van: '#ff2e63', pizza: '#d7301f', african: '#c2410c', burger: '#c2321f' }; let ch = false; Object.entries(old).forEach(([k, hex]) => { const c = state.site[k], d = (window.TS_CONTENT || {})[k]; if (c && c.brand && d && c.brand.brand === hex) { ['brand', 'pop', 'mood', 'font'].forEach(f => { c.brand[f] = d.brand[f]; }); if (window.TS_DEMO_WORDMARKS?.canRefreshLogo(k, c.brand)) c.brand.logo = d.brand.logo; ch = true; } }); if (ch) try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } })();
	(() => { const h = state.site.neon && state.site.neon.home; if (h && typeof h.marquee === 'string' && h.marquee.includes('every sixth box free')) { h.marquee = h.marquee.replace('every sixth box free', '8 stamps, next box free'); try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } } })();
	(() => { const c = state.site.african; if (c && c.brand && c.brand.font === 'marker') { c.brand.font = 'youngserif'; try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } } })();
	(() => { const c = state.site.van; if (c && c.brand && c.brand.font === 'rubikmono') { c.brand.font = 'bebas'; try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } } })();
	(() => { const moves = { italian: 'fraunces', chippy: 'caprasimo', cafe: 'fraunces', pub: 'dmserif', kebab: 'archivo', african: 'bricolage', chicken: 'archivo' }; let ch = false; Object.entries(moves).forEach(([k, old]) => { const c = state.site[k], d = (window.TS_CONTENT || {})[k]; if (c && c.brand && d && c.brand.font === old && d.brand.font !== old) { c.brand.font = d.brand.font; ch = true; } }); if (ch) try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } })();
	// Accessibility: two preset colours were darkened so white text passes AA on them.
	(() => { let ch = false; [['african', 'brand', '#d9480f'], ['chicken', 'pop', '#e03131']].forEach(([k, f, old]) => { const c = state.site[k], d = (window.TS_CONTENT || {})[k]; if (c && c.brand && d && String(c.brand[f]).toLowerCase() === old) { c.brand[f] = d.brand[f]; ch = true; } }); if (ch) try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } })();
	(() => { const prev = {'greek': 'dmserif', 'italian': 'yellowtail', 'pizza': 'caprasimo', 'diner': 'archivo', 'chippy': 'lilita', 'cafe': 'caveat', 'bubble': 'bagel', 'pub': 'abril', 'kebab': 'anton', 'mixed': 'bricolage', 'african': 'youngserif', 'chicken': 'archivo', 'van': 'bebas', 'neon': 'lilita', 'chinese': 'fraunces', 'burger': 'anton', 'curry': 'fraunces'}; let ch = false; Object.entries(prev).forEach(([k, old]) => { const c = state.site[k], d = (window.TS_CONTENT || {})[k]; if (c && c.brand && d && c.brand.font === old && d.brand.font !== old) { c.brand.font = d.brand.font; ch = true; } }); if (ch) try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } })();
	// Late Plate is a mixed shop: lead with "Fast food" so titles don't call it a pizza place.
	(() => { const c = state.site.mixed; if (!c || !c.biz || !Array.isArray(c.biz.cuisine) || c.biz.cuisine[0] !== 'Pizza') return; c.biz.cuisine = [...window.TS_CONTENT.mixed.biz.cuisine]; try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } })();
	(() => { const c = state.site.curry; if (!c || !c.history || c.history.then.year !== '1998') return; const walk = o => { for (const k in o) { if (typeof o[k] === 'string') o[k] = o[k].replace(/1998/g, '1968').replace('Nearly thirty years', 'Nearly sixty years'); else if (o[k] && typeof o[k] === 'object') walk(o[k]); } }; walk(c); const st = c.history.steps; if (st[1] && st[1][0] === '2006') st[1][0] = '1984'; try { localStorage.setItem('tsu-site-v1', JSON.stringify(state.site)); } catch (e) { /* ignore */ } })();
	const S = () => state.site[state.preset];
	const get = path => path.split('.').reduce((o, k) => (o == null ? o : o[k]), S());
	const set = (path, v) => { const ks = path.split('.'); const last = ks.pop(); ks.reduce((o, k) => (o[k] == null ? (o[k] = {}) : o[k]), S())[last] = v; };
	let saveTimer;
	const save = () => { clearTimeout(saveTimer); saveTimer = setTimeout(() => { try { localStorage.setItem(KEY, JSON.stringify(state.site)); } catch (e) { toast('That photo is too big for the demo. Try a smaller one.'); } }, 250); };
	const syncNames = () => Object.keys(presets).forEach(p => { presets[p].name = state.site[p].brand.name; });
	syncNames();

	/* ---------- Brand engine: inputs become roles ---------- */
	const hex = h => { h = String(h || '#000').replace('#', ''); if (h.length === 3) h = h.split('').map(c => c + c).join(''); const n = parseInt(h, 16) || 0; return [n >> 16 & 255, n >> 8 & 255, n & 255]; };
	const toHex = a => '#' + a.map(v => Math.round(Math.max(0, Math.min(255, v))).toString(16).padStart(2, '0')).join('');
	const lum = h => { const [r, g, b] = hex(h).map(v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
	const ratio = (a, b) => { const [x, y] = [lum(a), lum(b)].sort((p, q) => q - p); return (x + 0.05) / (y + 0.05); };
	const mix = (a, b, t) => { const A = hex(a), B = hex(b); return toHex(A.map((v, i) => v + (B[i] - v) * t)); };
	const onColor = bg => ratio(bg, '#ffffff') >= 4.5 ? '#ffffff' : (ratio(bg, '#1d1d1f') >= ratio(bg, '#ffffff') ? '#1d1d1f' : '#ffffff');
	const readable = (fg, bg, min = 4.5) => { let c = fg, t = 0; const to = lum(bg) > 0.35 ? '#000000' : '#ffffff'; while (ratio(c, bg) < min && t < 1) { t += 0.04; c = mix(fg, to, t); } return c; };
	const MOODS = {
		light: { label: 'Light', surface: '#ffffff', surface2: '#f5f5f7', text: '#1d1d1f', text2: '#5d5d63', line: 'rgba(0,0,0,.09)' },
		cream: { label: 'Warm', surface: '#fbf6ee', surface2: '#f3e9d8', text: '#2b2118', text2: '#6b5a4a', line: 'rgba(43,33,24,.12)' },
		pop: { label: 'Bright cream', surface: '#f3eee4', surface2: '#ffffff', text: '#141414', text2: '#4a4a4a', line: 'rgba(20,20,20,.12)' },
		night: { label: 'Night neon', surface: '#0a0a12', surface2: '#16162a', text: '#f4f4fb', text2: '#b4b4c8', line: 'rgba(255,255,255,.1)' },
		dark: { label: 'Dark', surface: '#121212', surface2: '#1e1e20', text: '#f5f5f7', text2: '#a1a1a6', line: 'rgba(255,255,255,.12)' },
	};
	const FONTS = {
		anton: { cw: .53, lh: .8, label: 'Bold & loud', css: "'Anton', Impact, 'Arial Narrow', sans-serif", upper: true, track: '0.01em', weight: 400 },
		bricolage: { cw: .58, lh: .86, label: 'Modern & friendly', css: "'Bricolage Grotesque', system-ui, sans-serif", upper: false, track: '-0.03em', weight: 800 },
		fraunces: { cw: .56, lh: .96, label: 'Warm & crafted', css: "'Fraunces', Georgia, serif", upper: false, track: '-0.02em', weight: 700 },
		yellowtail: { cw: .5, lh: 1.08, label: 'Handwritten script', css: "'Yellowtail', 'Brush Script MT', cursive", upper: false, track: '0', weight: 400 },
		caveat: { cw: .44, lh: 1, label: 'Chalkboard hand', css: "'Caveat Brush', 'Comic Sans MS', cursive", upper: false, track: '0', weight: 400 },
		marker: { cw: .62, lh: 1.08, label: 'Marker pen', css: "'Permanent Marker', 'Comic Sans MS', cursive", upper: false, track: '0', weight: 400 },
		bungee: { cw: .74, lh: .92, label: 'Street block', css: "'Bungee', Impact, sans-serif", upper: true, track: '0', weight: 400 },
		lilita: { cw: .52, lh: .95, label: 'Chunky & cheerful', css: "'Lilita One', 'Arial Black', sans-serif", upper: false, track: '0', weight: 400 },
		abril: { cw: .56, lh: .98, label: 'Old sign-writing', css: "'Abril Fatface', Georgia, serif", upper: false, track: '0', weight: 400 },
		shrikhand: { cw: .72, lh: 1, label: 'Sweet & playful', css: "'Shrikhand', 'Cooper Black', serif", upper: false, track: '0', weight: 400 },
		archivo: { cw: .66, lh: .88, label: 'Punchy & American', css: "'Archivo Black', 'Arial Black', sans-serif", upper: true, track: '-0.01em', weight: 400 },
		caprasimo: { cw: .62, lh: .95, label: 'Retro & round', css: "'Caprasimo', 'Cooper Black', serif", upper: false, track: '-0.01em', weight: 400 },
		dmserif: { cw: .5, lh: .95, label: 'Classic & elegant', css: "'DM Serif Display', Georgia, serif", upper: false, track: '-0.01em', weight: 400 },
		spacegrotesk: { cw: .56, lh: .95, label: 'Ultra modern', css: "'Space Grotesk', 'Helvetica Neue', sans-serif", upper: false, track: '-0.045em', weight: 700 },
		bebas: { cw: .4, lh: .9, label: 'Street poster', css: "'Bebas Neue', 'Impact', sans-serif", upper: true, track: '0.01em', weight: 400 },
		rubikmono: { cw: .86, lh: .92, label: 'Street stencil', css: "'Rubik Mono One', 'Arial Black', monospace", upper: true, track: '-0.02em', weight: 400 },
		youngserif: { cw: .58, lh: .98, label: 'Soulful serif', css: "'Young Serif', Georgia, serif", upper: false, track: '-0.015em', weight: 400 },
		bagel: { cw: .62, lh: .92, label: 'Fun & bubbly', css: "'Bagel Fat One', 'Cooper Black', sans-serif", upper: false, track: '0', weight: 400 },
		// Licensed display fonts (fonts/). No wide faces, no added letter-spacing.
		bargo: { cw: .57, lh: .92, label: 'Bouncy & round', css: "'Bargo', 'Arial Rounded MT Bold', 'Arial Black', sans-serif", upper: false, track: '0', weight: 400 },
		davors: { cw: .58, lh: .9, label: 'Clean geometric', css: "'Davors', 'Avenir Next', 'Helvetica Neue', sans-serif", upper: false, track: '-0.02em', weight: 700 },
		delicio: { cw: .53, lh: .95, label: 'Soft & delicious', css: "'Delicio', 'Arial Rounded MT Bold', 'Arial Black', sans-serif", upper: false, track: '0', weight: 400 },
		karage: { cw: .53, lh: .9, label: 'Sharp & spiky', css: "'Karage', Impact, 'Arial Narrow', sans-serif", upper: true, track: '0', weight: 400 },
		orlando: { cw: .61, lh: .95, label: 'Friendly & round', css: "'Orlando', 'Avenir Next', 'Arial Black', sans-serif", upper: false, track: '-0.01em', weight: 400 },
		pizano: { cw: .49, lh: .92, label: 'Chunky & quirky', css: "'Pizano', 'Arial Black', sans-serif", upper: false, track: '0', weight: 400 },
		pizarie: { cw: .45, lh: .95, label: 'Pizzeria sign', css: "'Pizarie', 'Arial Black', sans-serif", upper: false, track: '0', weight: 400 },
		qifolk: { cw: .47, lh: .92, label: 'Hand-cut folk', css: "'Qifolk', Impact, 'Arial Narrow', sans-serif", upper: false, track: '0', weight: 400 },
		snackback: { cw: .54, lh: .92, label: 'Retro snack bar', css: "'Snackback', 'Arial Black', sans-serif", upper: true, track: '0', weight: 400 },
	};
	const roles = b => {
		const m = MOODS[b.mood] || MOODS.light;
		const accentInk = readable(b.brand, m.surface, 5.2);
		const popInk = readable(b.pop, m.surface, 3);
		return {
			m,
			list: [
				['Buttons and selected states', b.brand, onColor(b.brand), ratio(onColor(b.brand), b.brand), false, 'Order now'],
				['Links and small coloured text', accentInk, m.surface, ratio(accentInk, m.surface), accentInk.toLowerCase() !== b.brand.toLowerCase(), 'See the full menu'],
				['Stickers, offers and highlights', b.pop, onColor(b.pop), ratio(onColor(b.pop), b.pop), false, 'Best seller'],
				['Page text', m.text, m.surface, ratio(m.text, m.surface), false, 'Made to order'],
			],
			vars: {
				'--accent': b.brand, '--on-accent': onColor(b.brand), '--accent-ink': onColor(b.brand), '--accent-text': accentInk,
				'--app-link': readable(b.brand, '#f5f5f7', 5.2), '--site-ok': readable('#1f8a4c', m.surface, 5.2),
				'--pop': b.pop, '--on-pop': onColor(b.pop), '--pop-ink': popInk,
				'--surface': m.surface, '--surface-2': m.surface2, '--text': m.text, '--text-2': m.text2, '--s-line': m.line,
				'--hero-bg': b.brand, '--on-hero': onColor(b.brand), '--hero-pop': readable(b.pop, b.brand, 3), '--hero-pop-text': readable(b.pop, b.brand, 4.6),
				'--display': (FONTS[b.font] || FONTS.bricolage).css, '--display-case': (FONTS[b.font] || FONTS.bricolage).upper ? 'uppercase' : 'none',
				'--display-track': (FONTS[b.font] || FONTS.bricolage).track, '--display-weight': (FONTS[b.font] || FONTS.bricolage).weight, '--cw': (FONTS[b.font] || FONTS.bricolage).cw, '--display-lh': (FONTS[b.font] || FONTS.bricolage).lh,
			},
		};
	};
	const applyBrand = () => {
		const r = roles(S().brand);
		Object.entries(r.vars).forEach(([k, v]) => document.body.style.setProperty(k, v));
		document.body.dataset.mood = S().brand.mood;
		document.body.classList.toggle('has-sparks', !!{ chicken: 1, kebab: 1, bubble: 1, van: 1, diner: 1, mixed: 1, neon: 1, pizza: 1, african: 1 }[state.preset]);
		document.body.classList.toggle('is-playful', !!{ burger: 1, chicken: 1, kebab: 1, bubble: 1, van: 1, diner: 1, mixed: 1 }[state.preset]);
		document.body.dataset.skin = S().skin;
		document.body.dataset.heroInk = onColor(S().brand.brand) === '#ffffff' ? 'light' : 'dark';
		// Skin patterns for the extra demo shops live in presets.js; burger and curry keep theirs in site.css.
		const sk = (window.TS_SKINS || {})[S().skin]; ['--motif', '--motif-size', '--strip', '--strip-size', '--strip-h'].forEach(v => sk && sk[v] ? document.body.style.setProperty(v, sk[v]) : document.body.style.removeProperty(v));
		const meta = $('meta[name="theme-color"]'); if (meta) meta.content = r.m.surface;
	};

	/* ---------- Small render helpers ---------- */
	const IMGB = (window.TS_BASE || '') + 'img/'; const src = n => !n ? '' : /^(data:|https?:)/.test(n) ? n : /^img\//.test(n) ? (window.TS_BASE || '') + n : n.includes('.') ? IMGB + n : IMGB + n + '.webp';
	const T = (path, tag = 'span', cls = '') => '<' + tag + (cls ? ' class="' + cls + '"' : '') + ' data-edit="' + path + '">' + esc(get(path) || '') + '</' + tag + '>';
	const PH = (path, cls = '', eager = false, alt = '', image = get(path)) => '<figure class="ph ' + cls + '" data-edit-img="' + path + '"><img src="' + esc(src(image)) + '" alt="' + esc(alt) + '"' + (eager ? ' fetchpriority="high"' : ' loading="lazy"') + ' decoding="async"><button type="button" class="ph__swap" data-action="swap-img" data-path="' + path + '">' + icon('camera') + 'Replace photo</button></figure>';
	const imgTag = (n, alt = '') => n ? '<img src="' + esc(src(n)) + '" alt="' + esc(alt) + '" loading="lazy" decoding="async">' : '';
	const todayIdx = () => (new Date().getDay() + 6) % 7;
	const hoursText = h => h[1] && h[2] ? h[1] + '–' + h[2] : 'Closed';
	const address = () => { const b = S().biz; return b.street + ', ' + b.town + ' ' + b.postcode; };
	const zones = () => String(S().biz.zones || '').toUpperCase().split(/[\s,]+/).filter(Boolean);
	const parsePostcode = value => {
		const code = value.toUpperCase().replace(/\s+/g, '');
		if (/^[A-Z]{1,2}\d[A-Z\d]?\d[A-Z]{2}$/.test(code)) return { code, area: code.slice(0, -3), full: true };
		if (/^[A-Z]{1,2}\d[A-Z\d]?$/.test(code)) return { code, area: code, full: false };
		return null;
	};
	const stars = n => '<span class="stars" role="img" aria-label="' + n + ' out of 5">' + icon('star').repeat(5) + '</span>';
	const arrow = '<span class="arr" aria-hidden="true">' + icon('chev') + '</span>';
	const socials = () => { const s = S().biz.social || {}; return [['instagram', 'Instagram'], ['tiktok', 'TikTok'], ['facebook', 'Facebook']].filter(([k]) => s[k]).map(([k, l]) => '<a class="soc" href="' + esc(s[k]) + '" target="_blank" rel="noopener" aria-label="' + l + '">' + icon(k) + '</a>').join('') + (S().biz.tripadvisor ? '<a class="soc" href="' + esc(S().biz.tripadvisor) + '" target="_blank" rel="noopener" aria-label="Tripadvisor">' + icon('tripadvisor') + '</a>' : ''); };
	const mapFrame = () => { const { lat, lng } = S().biz.map; return '<iframe class="map" title="Map showing ' + esc(S().brand.name) + '" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox=' + (lng - 0.012) + '%2C' + (lat - 0.006) + '%2C' + (lng + 0.012) + '%2C' + (lat + 0.006) + '&layer=mapnik&marker=' + lat + '%2C' + lng + '"></iframe>'; };
	const directions = () => 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(S().brand.name + ' ' + address());
	const telHref = () => 'tel:' + String(S().biz.phone).replace(/[^\d+]/g, '');
	const wrap = (inner, cls = '') => '<div class="site site--' + S().skin + ' ' + cls + '">' + inner + footer() + '</div>';

	/* ---------- Chrome ---------- */
	const links = () => [['#/menu', 'Menu', 'menu'], ['#/about', 'About', 'about'], ...(S().biz.blog ? [['#/blog', 'Journal', 'blog']] : []), ['#/contact', 'Contact', 'contact']];
	const chrome = view => {
		const b = S().brand;
		$('.brand').setAttribute('aria-label', b.name + ' home');
		const mark = $('.brand__mark');
		mark.innerHTML = b.logo ? '<img src="' + esc(b.logo) + '" alt="">' : '';
		mark.classList.toggle('has-logo', !!b.logo);
		$('#navLinks').innerHTML = links().map(([h, l, v]) => '<a href="' + h + '"' + (view === v ? ' aria-current="page"' : '') + '>' + l + '</a>').join('');
		{ const tel = $('#navCta'); tel.href = telHref(); tel.setAttribute('aria-label', 'Call ' + S().brand.name + ' on ' + S().biz.phone); $('.nav__telnum', tel).textContent = S().biz.phone; tel.hidden = ['checkout', 'order'].includes(view); }
		document.body.classList.toggle('is-site', ['home', 'about', 'contact', 'blog', 'legal'].includes(view));
		document.body.classList.toggle('is-hero', ['home', 'about', 'contact', 'blog', 'legal'].includes(view));
		paintPromo(view);
		document.body.classList.toggle('is-scrolled', scrollY > 24);
	};

	/* Promo banner: one line across the top of the site, with an optional code to copy. Dismissed for the session. */
	const paintPromo = view => {
		const el = $('#promo'), pr = S().promo || {}, key = 'tsu-promo-x-' + state.preset;
		const show = !!(pr.on && pr.text) && ['home', 'about', 'contact', 'blog', 'legal', 'menu'].includes(view) && !sessionStorage.getItem(key);
		el.hidden = !show; document.body.classList.toggle('has-promo', show); if (!show) { el.innerHTML = ''; return; }
		el.innerHTML = '<div class="promo__in"><span class="promo__spark" aria-hidden="true">✦</span><p class="promo__text"><span data-edit="promo.text">' + esc(pr.text) + '</span>' +
			(pr.code ? ' <button type="button" class="promo__code" data-action="promo-copy" aria-label="Copy code ' + esc(pr.code) + '">' + esc(pr.code) + icon('link') + '</button>' : '') + '</p>' +
			(pr.link && view !== 'menu' ? '<a class="promo__go" href="' + esc(pr.link) + '">' + esc(pr.cta || 'Order now') + ' ' + arrow + '</a>' : '') +
			'<button type="button" class="promo__x" data-action="promo-close" aria-label="Hide offer">' + icon('close') + '</button></div>';
	};
	/* ---------- Trust details: hygiene sticker, company line, shopfront, facilities ---------- */
	const isScot = () => /^(AB|DD|DG|EH|FK|G|HS|IV|KA|KW|KY|ML|PA|PH|TD|ZE)\d/i.test((S().biz.postcode || '').trim());
	const HYG = ['Urgent improvement necessary', 'Major improvement necessary', 'Improvement necessary', 'Generally satisfactory', 'Good', 'Very good'];
	const hygieneBadge = (cls = '') => {
		const r = String(S().biz.hygiene || '').trim(), href = ' href="https://ratings.food.gov.uk/" target="_blank" rel="noopener"';
		if (isScot()) { const pass = !/improve/i.test(r); return '<a class="fhrs fhrs--scot ' + cls + '"' + href + '><span class="fhrs__k">Food Hygiene Information Scheme</span><span class="fhrs__res"><b>' + (pass ? 'Pass' : 'Improve') + '</b><small>Food Standards Scotland</small></span></a>'; }
		const n = Math.max(0, Math.min(5, parseInt(r, 10) || 0));
		return '<a class="fhrs ' + cls + '"' + href + '><span class="fhrs__k">Food hygiene rating</span><span class="sr">' + n + ' out of 5</span><span class="fhrs__scale" aria-hidden="true">' + [0, 1, 2, 3, 4, 5].map(i => '<i' + (i === n ? ' class="is-on"' : '') + '>' + i + '</i>').join('') + '</span><span class="fhrs__v">' + HYG[n] + '</span></a>';
	};
	const hygWords = () => isScot() ? 'Pass (Food Hygiene Information Scheme)' : S().biz.hygiene + ' out of 5';
	const company = () => {
		const c = S().biz.company || {}, n = S().brand.name.replace(/^The\s+/i, ''), scot = isScot();
		let h = 7; for (const ch of n) h = (h * 31 + ch.charCodeAt(0)) >>> 0;
		return { legal: c.legal || n.replace(/[^\w &'.-]/g, '').trim() + ' Ltd', no: c.no || (scot ? 'SC' + String(100000 + h % 899999) : String(10000000 + h % 89999999)), vat: c.vat || 'GB ' + String(100000000 + (h * 7) % 899999999).replace(/(\d{3})(\d{4})(\d{2})/, '$1 $2 $3'), office: c.office || address(), where: scot ? 'Scotland' : 'England and Wales' };
	};
	const FAC = {
		burger: ['Parking on the high street'], curry: ['Free parking behind the shop', 'Halal certified'], greek: ['Outdoor tables'], italian: ['Dog friendly', 'Outdoor tables'],
		pizza: ['Seats for 20', 'Tram stop nearby'], diner: ['Seats for 30', 'Kids menu'], chippy: ['Dog friendly', 'Eat on the harbour wall'], cafe: ['Free Wi-Fi', 'Dog friendly', 'Baby changing'],
		bubble: ['Free Wi-Fi', 'Seats for 12'], pub: ['Dog friendly', 'Beer garden', 'Free parking'], kebab: ['Open late', 'Halal certified'], mixed: ['Open late', 'Halal certified'],
		african: ['Halal certified', 'Seats for 10'], chicken: ['Halal certified', 'Open late'], van: ['Free parking on the square', 'Card only'], neon: ['Seats for 16', 'Free Wi-Fi', 'Open late'], chinese: ['Seats for 12'], parlour: ['Seats for 60', 'Kids menu', 'Step-free access'], korean: ['Seats for 48', 'Table booking', 'Group dining']
	};
	const facilities = () => {
		const f = S().biz.facilities;
		if (f != null) return (Array.isArray(f) ? f : String(f).split(',')).map(x => x.trim()).filter(Boolean);
		const extra = FAC[state.preset] || [];
		return ['Step-free access', extra.includes('Card only') ? null : 'Card, cash and contactless', 'Collection counter', ...extra].filter(Boolean);
	};
	const locMedia = () => {
		if (S().biz.shopImg == null) S().biz.shopImg = state.preset + '-shop';
		const originalNeonPhoto = state.preset === 'neon' && S().biz.shopImg === 'neon-shop';
		const caption = originalNeonPhoto ? 'Shopfront on Leith Walk' : 'Look for the sign';
		const photoAlt = (originalNeonPhoto ? 'The shopfront on ' : 'The ' + S().brand.name + ' shopfront on ') + S().biz.street;
		return '<div class="loc__media">' + (S().biz.shopImg ? '<div class="loc__shop">' + PH('biz.shopImg', 'loc__shopimg', false, photoAlt) + '<span class="loc__look">' + icon('store') + caption + '</span></div>' : '') + '<div class="loc__map">' + mapFrame() + '</div></div>';
	};
	const motif = cls => { const g = ((window.TS_DOODLES || {})[state.preset] || [])[0], G = window.TS_GLYPHS || {}; return G[g] ? '<svg class="motif ' + cls + '" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + G[g] + '</svg>' : ''; };
	window.TS_MOTIF = motif;
	/* ---------- Footer ---------- */
	const footer = () => {
		const b = S().biz, t = todayIdx();
		return '<footer class="sfoot">' + motif('motif--foot') + '<div class="wrap">' +
			'<div class="sfoot__top"><a class="sfoot__name" href="#/">' + esc(S().brand.name) + '</a><a class="sbtn sbtn--pop" href="#/menu">Order now ' + arrow + '</a></div>' +
			'<div class="sfoot__grid">' +
			'<div><h2 class="sfoot__h">Visit</h2><p data-edit="biz.street">' + esc(b.street) + '</p><p>' + esc(b.town) + ' ' + esc(b.postcode) + '</p><p><a href="' + telHref() + '">' + esc(b.phone) + '</a></p><p><a href="mailto:' + esc(b.email) + '">' + esc(b.email) + '</a></p></div>' +
			'<div><h2 class="sfoot__h">Opening hours</h2><dl class="sfoot__hours">' + b.hours.map((h, i) => '<div' + (i === t ? ' class="is-today"' : '') + '><dt>' + h[0].slice(0, 3) + '</dt><dd>' + hoursText(h) + '</dd></div>').join('') + '</dl></div>' +
			'<div><h2 class="sfoot__h">Explore</h2><ul>' + [['#/menu', 'Menu'], ['#/about', 'Our story'], ...(b.blog ? [['#/blog', 'Journal']] : []), ['#/contact', 'Contact'], ['#/account', 'Your account']].map(([h, l]) => '<li><a href="' + h + '">' + l + '</a></li>').join('') + '</ul></div>' +
			'<div><h2 class="sfoot__h">The small print</h2><ul>' + Object.entries(POLICIES).map(([k, p]) => '<li><a href="#/legal/' + k + '">' + p.title + '</a></li>').join('') + '</ul></div>' +
			'</div>' +
			'<div class="sfoot__base"><div class="sfoot__soc">' + socials() + '</div>' +
			hygieneBadge('fhrs--foot') +
			'<span class="sfoot__credit">© ' + new Date().getFullYear() + ' ' + esc(S().brand.name) + ' · Site by Inkfire · Takeaway OS</span></div>' +
			(c => '<p class="sfoot__legal">' + esc(c.legal) + ' · Registered in ' + c.where + ', company no. ' + esc(c.no) + ' · Registered office: ' + esc(c.office) + ' · VAT no. ' + esc(c.vat) + '</p>')(company()) +
			'</div></footer>';
	};

	/* Optional "also on" row: delivery apps and the shop's own apps. Empty links are hidden. */
	const PARTNERS = { deliveroo: ['Deliveroo', '#00ccbc'], justeat: ['Just Eat', '#ff8000'], ubereats: ['Uber Eats', '#06c167'] };
	const heroApps = b => { const a = b.apps || {}; return (a.ios || a.android) ? '<div class="happs">' + (a.ios ? '<a class="appb" href="' + esc(a.ios) + '" target="_blank" rel="noopener">' + icon('apple') + '<span><small>Download on the</small>App Store</span></a>' : '') + (a.android ? '<a class="appb" href="' + esc(a.android) + '" target="_blank" rel="noopener">' + icon('gplay') + '<span><small>Get it on</small>Google Play</span></a>' : '') + '</div>' : ''; };
	const heroAlso = (b, onlyPartners = true) => {
		const p = Object.entries(PARTNERS).filter(([k]) => b.partners && b.partners[k]), a = b.apps || {};
		const apps = (a.ios ? '<a class="appb" href="' + esc(a.ios) + '" target="_blank" rel="noopener">' + icon('apple') + '<span><small>Download on the</small>App Store</span></a>' : '') +
			(a.android ? '<a class="appb" href="' + esc(a.android) + '" target="_blank" rel="noopener">' + icon('gplay') + '<span><small>Get it on</small>Google Play</span></a>' : '');
		if (!p.length && (!apps || onlyPartners)) return '';
		return '<div class="halso">' + (apps && !onlyPartners ? '<div class="halso__row">' + apps + '</div>' : '') +
			(p.length ? '<div class="halso__row"><span class="halso__lbl">Also on</span>' + p.map(([k, [n, c]]) => '<a class="partner" href="' + esc(b.partners[k]) + '" target="_blank" rel="noopener" style="--pc:' + c + '"><i></i>' + n + '</a>').join('') + '</div>' : '') + '</div>';
	};
	/* Hero social proof: a Google rating card with rotating real reviews (left) (right column, above the order card). */
	const views = v => { const m = String(v).match(/([\d.]+)\s*([KM]?)/i); return m ? parseFloat(m[1]) * ({ k: 1e3, m: 1e6 }[m[2].toLowerCase()] || 1) : 0; };
	const heroReviews = (h, b) => {
		const rv = h.reviews || [];
		return '<button type="button" class="hrev" data-action="jump" data-to="reviews"><span class="sr">Read all reviews.</span>' +
			'<span class="hrev__top"><span class="hrev__faces" aria-hidden="true">' + rv.slice(0, 3).map(r => '<i>' + esc(r.name.slice(0, 1)) + '</i>').join('') + '<i>+</i></span>' +
			'<span class="hrev__score"><b>' + esc(b.google.rating) + '</b>' + stars(5) + '<small>' + esc(b.google.count) + ' Google reviews</small></span></span>' +
			'<span class="hrev__quotes">' + rv.map((r, i) => '<span class="hrev__q' + (i === 0 ? ' is-on' : '') + '"><q>' + esc(r.text) + '</q><cite>' + esc(r.name) + ' · ' + esc(r.src) + '</cite></span>').join('') + '</span></button>';
	};
	/* ---------- Home ---------- */
	// Hero style comes from the shop record; the Preview bar can override it for comparison.
	const defaultHeroStyle = () => {
		const style = S().home.heroStyle || 'stage';
		return state.preset === 'chicken' && style === 'stage' ? 'bento' : style;
	};
	const heroStyle = () => {
		const preview = localStorage.getItem('tsu-hero-' + state.preset);
		return state.preset === 'chicken' && preview === 'stage' ? 'bento' : preview || defaultHeroStyle();
	};
	/* Photo hero (Byron / Mowgli style): a full-bleed photo under a brand-tinted scrim, copy on the left, review card and order dock on the right as glass. */
	// Living photo: slow camera drift, rising steam, a flickering grill glow and embers for grill shops. CSS only, pausable.
	const GRILL = { van: 1, kebab: 1, pizza: 1, burger: 1, diner: 1, chicken: 1, greek: 1, mixed: 1 };
	const still = () => localStorage.getItem('tsu-still') === '1';
	const motionButton = cls => reduce ? '' : '<button type="button" class="' + cls + '" data-action="still" aria-pressed="' + still() + '" aria-label="Pause site motion"><span class="hlive__bars" aria-hidden="true"></span></button>';
	const livePhoto = () => '<div class="hlive" aria-hidden="true"><span class="hlive__glow"></span>' +
		(state.preset !== 'bubble' ? '<span class="hlive__steam"><i></i><i></i><i></i><i></i><i></i></span>' : '') +
		(GRILL[state.preset] ? '<span class="hlive__embers">' + Array.from({ length: 16 }, (_, i) => '<i style="--x:' + (i * 37 % 100) + '%;--d:' + (5 + i * 7 % 6) + 's;--w:-' + (i * 1.7 % 9).toFixed(1) + 's;--s:' + (3 + i % 3) + 'px;--dx:' + ((i % 2 ? 1 : -1) * (10 + i * 13 % 40)) + 'px"></i>').join('') + '</span>' : '') + '</div>' +
		motionButton('hlive__pause');
	const openText = t => t[1] ? 'Open today ' + hoursText(t) : 'Closed today, order ahead';
	const photoStatus = t => '<p class="hh__status hhp__status"><i></i>' + openText(t) +
		(zones().length ? '<span> · Delivering to ' + esc(zones().join(', ')) + '</span>' : '') + '</p>';
	const photoProof = b => '<div class="hh__proof"><span class="proof">' +
		icon('tripadvisor') + '<b>' + esc(b.ta.rating) + '</b> Tripadvisor · ' + esc(b.ta.count) +
		'</span><span class="proof proof--fhrs"><b>' + (isScot() ? 'Pass' : esc(b.hygiene)) + '</b> Food hygiene</span></div>';
	const photoOrder = b => '<div class="hhp__pick">' + pcBlock() + photoProof(b) + '</div>';
	const photoReviews = (h, b) => '<div class="hhp__side">' + heroAlso(b, false) + heroReviews(h, b) + '</div>';
	const pastaHero = (h, b, t, item, intro) =>
		'<section class="hh hhp hhp--pasta' + intro + '"><div class="pasta-poster wrap">' +
		'<div class="pasta-poster__copy">' + photoStatus(t) + T('home.title', 'h1', 'hhp__title') + '</div>' +
		'<div class="pasta-poster__art"><span class="pasta-poster__type" aria-hidden="true">Pasta</span>' +
		PH('home.heroBg', 'pasta-poster__dish', true, 'Spaghetti carbonara lifted on a fork with pecorino and black pepper', 'italian-carbonara-hero') +
		'<button class="pasta-poster__order" type="button" data-action="item" data-id="' + esc(item.id) + '">' + esc(item.name) + ' · ' + money(item.price) + arrow + '</button></div>' +
		'<div class="pasta-poster__picker hhp__pick">' + pcBlock() + '</div></div></section>' +
		'<section class="pasta-order" aria-label="About ' + esc(S().brand.name) + ' and reviews"><div class="pasta-order__in wrap"><div>' +
		T('home.lede', 'p', 'hhp__lede') + photoProof(b) + '</div>' + photoReviews(h, b) + '</div></section>';
	const heroPhoto = (h, b, t, intro) => {
		const carbonara = state.preset === 'italian' && h.heroBg === 'italian-bg.jpg' && ctx.item('carbonara');
		if (carbonara && !carbonara.sold) return pastaHero(h, b, t, carbonara, intro);
		return '<section class="hh hhp' + intro + '">' + PH('home.heroBg', 'hhp__bg', true, 'A table of ' + S().brand.name + ' dishes') + livePhoto() +
			'<div class="hhp__in wrap"><div class="hhp__copy">' + photoStatus(t) +
			T('home.title', 'h1', 'hhp__title') + T('home.lede', 'p', 'hhp__lede') + photoOrder(b) + '</div>' +
			photoReviews(h, b) + '</div></section>';
	};
	const chickenPoster = (h, item, image, badge) => {
		const defaultTitle = h.title === 'Flame-grilled or fried. Either way, it’s fire.';
		const title = defaultTitle
			? '<h1 class="hb__title" data-edit="home.title"><span>Flame-grilled or fried.</span> <span class="cluck-poster__tagline">Either way, it’s fire.</span></h1>'
			: T('home.title', 'h1', 'hb__title');
		const cutout = /^chicken-a-cut(?:\.webp)?$/.test(image || '');
		return title + (item && image ? '<div class="cluck-poster__art">' +
			'<svg class="cluck-poster__brush" viewBox="0 0 920 235" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path fill="currentColor" d="M0 124c132-63 251-72 402-87C601 18 736 29 920 0v112c-60 17-125 26-185 39-121 24-240 14-369 39C208 220 115 230 0 234V124Z"/><path d="M6 104c48-20 81-30 122-40m653 106q66-10 135-28" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/></svg>' +
			'<div class="cluck-poster__heat"><span>' + esc(badge) + '</span><svg viewBox="0 0 85 59" aria-hidden="true" focusable="false"><path d="M80 4C77 36 47 59 7 46m11-12L4 45l14 10"/></svg></div>' +
			'<button type="button" class="hb__hero cluck-poster__dish" data-action="item" data-id="' + esc(item.id) + '">' +
			'<span class="cluck-poster__plate' + (cutout ? ' cluck-poster__plate--half' : '') + '"><img src="' + esc(src(image)) + '" alt="" fetchpriority="high" decoding="async"></span>' +
			'<span class="cluck-poster__dish-link">' + esc(item.name) + ' · ' + money(item.price) + arrow + '</span><span class="sr">View options</span></button></div>' : '');
	};
	// Bento hero (premium): a grid of live tiles instead of one big image.
	// Bento hero: bright tiles, chunky type with the food over it, price ovals and a top-picks list.
	const heroBento = (h, b, t, intro) => {
		const s = presets[state.preset], picks = (s.popular || []).map(ctx.item).filter(Boolean), it = picks[0], pr = S().promo || {}, st = (state.stamps || {})[state.preset] || 3;
		const cutOf = x => x && x.img ? (/^[\w-]+$/.test(x.img) ? x.img + '-cut' : x.img) : '';
		const [dropH, dropT] = pr.text && pr.text.includes(':') ? pr.text.split(/:\s*/, 2) : ['This week', pr.text || ''];
		const second = picks[1] || it;
		const isChicken = state.preset === 'chicken';
		const isGlaze = state.preset === 'neon';
		const heroImage = isChicken ? h.hero || cutOf(it) : cutOf(it);
		const heroBadge = h.bentoSticker || (isChicken ? 'Four heat levels' : 'Fried twice');
		const studentDeal = isChicken && pr.code === 'STUDENT' && !!it;
		const dropArt = studentDeal
			? '<a class="hb__drop" href="#/menu" aria-label="Browse the menu"><img src="' + esc(src(cutOf(it))) + '" alt=""></a>'
			: second ? '<button type="button" class="hb__drop" data-action="item" data-id="' + second.id + '" aria-label="' + money(second.price) + ' · ' + esc(second.name) + ', view options"><img src="' + esc(src(cutOf(second))) + '" alt=""><span class="hb__oval hb__oval--sm" aria-hidden="true">' + money(second.price) + '</span></button>' : '';
		const dropMark = '<path d="M24 4C33 16 39 24 39 31a15 15 0 0 1-30 0C9 24 15 16 24 4Z"/>';
		const motif = isChicken ? window.TS_GLYPHS.flame : dropMark;
		const glyph = cls => '<svg class="' + cls + '" viewBox="0 0 48 48" aria-hidden="true">' + motif + '</svg>';
		return '<section class="hb' + intro + '"><div class="wrap hb__grid">' +
			'<div class="hb__t hb__t--main' + (isChicken ? ' cluck-poster' : isGlaze ? ' glaze-poster' : '') + '"><p class="hb__status"><i></i>' + openText(t) + '</p>' +
			(isChicken ? chickenPoster(h, it, heroImage, heroBadge) : T('home.title', 'h1', 'hb__title') +
			(it ? '<button type="button" class="hb__hero" data-action="item" data-id="' + it.id + '" aria-label="From ' + money(it.price) + ' · ' + esc(it.name) + ', view options"><span class="hb__sparks" aria-hidden="true"><i></i><i></i><i></i></span><img src="' + esc(src(heroImage)) + '" alt="" fetchpriority="high"><span class="hb__oval" aria-hidden="true"><small>From</small>' + money(it.price) + '</span></button>' : '') +
			'<span class="hb__sticker" aria-hidden="true">' + esc(heroBadge) + '</span>') +
			'<div class="hb__foot"><div>' + T('home.lede', 'p', 'hb__lede') + '<a class="hb__cta" href="#/menu">Order now ' + arrow + '</a></div>' +
			'<button type="button" class="hb__rate" data-action="jump" data-to="reviews"><span aria-hidden="true">(</span><b>' + esc(b.google.rating) + '</b><small>' + esc(b.google.count) + ' reviews</small><span aria-hidden="true">)</span></button>' +
			'<div class="hb__thumbs">' + picks.slice(1, 4).map(x => '<button type="button" data-action="item" data-id="' + x.id + '" aria-label="' + esc(x.name) + '"><img src="' + src(cutOf(x)) + '" alt=""></button>').join('') + '</div></div></div>' +
			'<div class="hb__t hb__t--club"><h2 class="hb__h">' + esc(S().brand.name) + ' Club</h2><p class="hb__p">8 stamps and your next ' + esc(s.stamp || 'order') + ' is on us.</p><div class="hb__stamps" role="img" aria-label="' + st + ' of 8 stamps">' + Array.from({ length: 8 }, (_, i) => '<i' + (i < st ? ' class="on"' : '') + '>' + (i < st ? glyph('') : '') + '</i>').join('') + '</div><p class="hb__prog">' + (st >= 8 ? 'Card full. Your next one is free.' : (8 - st) + ' more to a free ' + esc(s.stamp || 'order') + '.') + '</p><a class="hb__btn" href="#/account">Join free</a>' + (isGlaze ? '' : glyph('hb__glyph')) + '</div>' +
			'<div class="hb__t hb__t--drop"><h2 class="hb__h">' + esc(dropH) + '</h2><p class="hb__p">' + esc(dropT) + '</p>' + (pr.code ? '<button type="button" class="hb__code" data-action="promo-copy">' + esc(pr.code) + '<span>Copy</span></button>' : '') +
			dropArt + '</div>' +
			'<div class="hb__t hb__t--picks"><h2 class="hb__h hb__h--picks">Top <br>picks</h2><ul class="hb__list">' + picks.slice(0, 3).map((x, i) => '<li><span class="hb__thumb hb__thumb--' + i + '"><img src="' + src(cutOf(x)) + '" alt=""></span><b>' + esc(x.name) + '</b><span class="hb__desc">' + esc((x.desc || '').split(/[,.]/)[0]) + '</span><span class="hb__pr">' + money(x.price) + '</span><button type="button" class="hb__add" data-action="item" data-id="' + x.id + '" aria-label="Add ' + esc(x.name) + '">' + icon('plus') + '</button></li>').join('') + '</ul></div>' +
			'<div class="hb__t hb__t--order">' + glyph('hb__glyph hb__glyph--order') + '<h2 class="hb__h">Order</h2><p class="hb__live"><i></i>Collection ' + s.pickup[0] + '–' + s.pickup[1] + ' min · Delivery ' + s.delivery[0] + '–' + s.delivery[1] + ' min</p><div class="hb__pick">' + pcBlock(false) + '</div></div>' +
			'</div></section>';
	};
	const pcBlock = (live = true) => {
		const d = state.shops[state.preset], s = presets[state.preset], r = state.pc;
		let out = '';
		if (r && r.kind === 'ok') out = '<div class="pc__res is-ok" role="status">' + icon('check') + '<span><b>Good news, we deliver to ' + esc(r.area) + '.</b> ' + s.delivery[0] + '–' + s.delivery[1] + ' min · ' + money(s.fee) + ' delivery</span><a class="sbtn sbtn--accent" href="#/menu">Start your order ' + arrow + '</a></div>';
		else if (r && r.kind === 'no') out = '<div class="pc__res is-no" role="status">' + icon('pin') + '<span><b>We don’t reach ' + esc(r.area) + ' yet.</b> Collect from ' + esc(S().biz.street) + ' in ' + s.pickup[0] + '–' + s.pickup[1] + ' min.</span><button type="button" class="sbtn sbtn--accent" data-action="go-collect">Order for collection ' + arrow + '</button></div>';
		else if (r && r.kind === 'bad') out = '<div class="pc__res is-no" role="status">' + icon('pin') + '<span>That doesn’t look like a postcode. Try something like <b>' + esc(zones()[0] || 'MK18') + ' 1AA</b>.</span></div>';
		return '<form class="pc" data-form="postcode" novalidate><div class="pc__tabs" role="group" aria-label="Order method">' +
			['delivery', 'collection'].map(m => '<button type="button" data-action="pc-mode" data-mode="' + m + '" aria-pressed="' + (d.mode === m) + '">' + icon(m === 'delivery' ? 'bike' : 'store') + (m === 'delivery' ? 'Delivery' : 'Collection') + '</button>').join('') + '</div>' +
			(d.mode === 'delivery'
				? '<div class="pc__row"><label class="sr" for="pcIn">Your postcode</label><input id="pcIn" name="pc" placeholder="Enter your postcode" autocomplete="postal-code" value="' + esc(state.pcValue || '') + '"><button type="submit" class="sbtn sbtn--accent">Order now</button></div>'
				: '<div class="pc__row pc__row--collect"><span>' + icon('pin') + esc(S().biz.street) + ' · ready in ' + s.pickup[0] + '–' + s.pickup[1] + ' min</span><a class="sbtn sbtn--accent" href="#/menu">Order for collection</a></div>') +
			(live ? '<p class="pc__live"><i></i>Collection ' + s.pickup[0] + '–' + s.pickup[1] + ' min · Delivery ' + s.delivery[0] + '–' + s.delivery[1] + ' min</p>' : '') + out + '</form>';
	};
	/* Each drawing belongs to one shop and one section of its home page. */
	const LANDING_SKETCHES = {
		curry: ['journal', 'M26 48c18-9 49-10 71-1-4 24-17 34-36 34-20 0-31-11-35-33Zm3 4c18 6 46 7 64 0M43 81h37M59 43 99 11q9-6 14 1 4 6-4 11L83 43M37 33l3-4m9-4 3-3m-23 1 1-2m82 24 8-4m-9 14 12 1'],
		greek: ['favourites', 'M10 63 116 20m-93 33 17-16 10 11 16-16 11 6 17-17 11 5M29 65l10 4 15-15 11 3 15-14 10 3 12-13m-41 41 40-18 16 23c-17 13-39 12-56-5Zm13 1 22-10 8 13c-11 5-19 4-30-3Zm49-29 8-5m-1 14 8-1'],
		italian: ['favourites', 'M17 68q55 12 110-2-9 15-56 17-37 0-54-15ZM86 50l26-35m-9 3 5 4m0-11 10 7m-13 10 14-19M41 57c-20-23 19-29 35-14s-20 23-25 11c-8-15 24-20 33-9 8 11-3 17-15 11M25 50l-8-8m9-5-3-8m18 6-1-8'],
		pizza: ['favourites', 'M15 65 106 30q16-5 19 5l-17 7L47 75Q27 85 15 65Zm17-7 11-38q17 4 29 19l-40 19Zm13-40q18 5 31 19l-4 5M54 30l2 2m4 9 3 1m-17 2 1 3M22 44l-5-7m11-2-1-8m76 43 7 2m4-11 8 2'],
		diner: ['favourites', 'M50 34h45l-8 45H61L50 34Zm-4 1q1-9 13-10 2-8 12-8 10 1 13 7 14 0 15 11M75 24l6-20 14 5M63 43l5 27m9-27 1 27M34 40l-8-7m9 19-11 1m83-13 9-5m-9 17 12 3'],
		chippy: ['favourites', 'm30 34 40 11 43-8-44 43L30 34Zm40 11-1 35M38 34l2-18 9 1 2 20m5 2-2-27 10-2 5 34m5-1 7-27 10 3-7 20m6 0 9-19 9 2-5 16M13 61c12-12 20-12 31-8L24 76 13 61Zm8 1 9-5m-3 9 7-8'],
		cafe: ['favourites', 'M25 43q18-7 43 0l-4 22c-7 10-25 12-34 1l-5-23Zm42 3q14-7 15 3 0 9-15 11M17 74q28 7 60 0M38 27c-6-7 8-8 3-16m12 15c7-7-5-9 0-16M89 67q8-23 21-24 16 2 21 24-10-6-15-4-13 8-27 4Zm14-19 6 14m6-17 6 16'],
		bubble: ['favourites', 'M48 31h52l-8 48H56l-8-48Zm-4-6c17-4 46-5 61 1l-3 7H46l-2-8Zm28 3 7-24 10 3-7 20M54 48c12 5 29-7 43-2M62 66a3 3 0 1 0 1-5 3 3 0 0 0-1 5Zm13 5a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm9-10a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM30 47l-8-10m12 1-2-10m77 29 11 2m-12-12 6-5'],
		pub: ['favourites', 'M24 58q2-23 47-24 29 1 49 21l-9 21H36l-12-18Zm2-2c21 8 70 10 92-1M41 65l2 6m9-4 2 6m10-5 1 5m11-5v6m12-7-1 5m11-6-2 5M60 47l9-6m9 3 8 3M53 24c-5-7 6-11 3-17m17 17c8-8-4-11 2-18m16 20c-4-5 4-9 4-14'],
		kebab: ['favourites', 'M59 9v72m-6-70 7-7 6 7M43 40l-7 16 12 13h25l10-17-8-11-32-1Zm4-14-7 14 34 1 6-14-33-1Zm-1 22 20-2m-18 10 24-4m-22 11 20-4M96 62c12 2 21-7 19-15-3-9-14-11-16-19-2 11 5 16-3 21-5 3-5 9 0 13ZM23 43l-9-9m14 1-1-9m89 44 8 1'],
		mixed: ['favourites', 'M44 34q-2-23 20-24 22 0 20 24M30 33l78 1-6 47-66-1-6-47Zm6 12 12 4m47-2 9-5M54 63 67 47l14 16H54Zm12-7 2-2m17 10q2-6 5 0m-62-35-10-8m8 19-11-2m103 9 10-6m-9 15 10-1'],
		african: ['favourites', 'M29 43q33-11 75 0-4 26-26 28H56q-21-2-27-28Zm4 4c19 8 49 9 67 0M52 72l-7 6h46l-8-6M25 44q-12-4-13 3t16 8m77-12q15-3 15 4t-17 8M75 36l31-25q5-4 9 1 2 5-6 9L86 37M45 39l2-2m7 1 2-4m8 4 2-2m-23-9c-4-5 6-8 2-15m14 12c6-4-3-7 1-15'],
		chicken: ['favourites', 'M22 67c19 5 35 0 46-16 7-11 13-24 28-23 13 1 17 16 10 26-16 24-56 30-84 13Zm73-39q3-14 13-15 8-1 12 6m-46 45c9-3 18-8 23-16M37 38l-8-10m20 4-4-13m-8 30-11-4m94 16 10-5m-12 15 9 1'],
		van: ['directions', 'M12 68l3-39 15-4h58l22 22 15 3 4 17v6h-16m-85 0H12v-6m28 6h52M90 30l-1 20h25M40 37h36v20H39l1-20Zm-3-1 4-7h38l-3 8M38 61h38M31 73a7 7 0 1 0 14 0 7 7 0 0 0-14 0Zm64 0a7 7 0 1 0 14 0 7 7 0 0 0-14 0ZM58 20l-3-9m14 8 4-9M17 53l-9 1m7 9-10 1'],
		chinese: ['favourites', 'M27 45c16-8 48-8 74 0l-4 22q-35 10-65-1l-5-21Zm0 3c22 7 48 8 73 0M34 60q33 8 63 0M38 69v9q26 7 55-1v-8M32 43q12-17 31-17 18 0 32 17M58 27l-1-7 9-2 4 8M45 14c-5-4 4-7 0-12m36 16c6-7-5-9-1-15m28 60 23-23m-19 26 24-21']
	};
	const landingSketch = section => {
		const sketch = LANDING_SKETCHES[state.preset];
		if (!sketch || sketch[0] !== section) return '';
		return '<span class="landing-sketch landing-sketch--' + section + '" aria-hidden="true"><svg viewBox="0 0 144 92" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="' + sketch[1] + '"/></svg></span>';
	};
	const reviewCard = (r, i) => '<figure class="review">' + stars(5) + '<blockquote data-edit="home.reviews.' + i + '.text">' + esc(r.text) + '</blockquote><figcaption><b data-edit="home.reviews.' + i + '.name">' + esc(r.name) + '</b> · ' + esc(r.src) + '</figcaption></figure>';
	const reviews = h => '<div class="reviews" id="reviews">' + h.reviews.map(reviewCard).join('') + '</div>';
	const glazeReviews = h => {
		const clip = (name, dish, description) => '<figure class="glaze-clip"><video controls playsinline preload="none" aria-label="' + esc(description) + '" poster="' + esc(src(name + '-poster.webp')) + '"><source src="' + esc(src(name + '.webm')) + '" type="video/webm"></video><figcaption>' + esc(dish) + '</figcaption></figure>';
		const quotes = h.reviews.map(reviewCard);
		const controls = '<div class="review-nav"><button type="button" data-action="review-scroll" data-dir="-1" aria-controls="reviews" aria-label="Previous review or video">' + icon('back') + '</button><button type="button" data-action="review-scroll" data-dir="1" aria-controls="reviews" aria-label="Next review or video">' + icon('chev') + '</button></div>';
		return '<section class="sec glaze-social"><div class="wrap"><div class="sec__head"><div>' +
			T('home.reelsTitle', 'h2', 'sh2') + '<p class="slede">Reviews and a close-up look at the food.</p></div>' + controls + '</div>' +
			'<div class="reviews reviews--slider" id="reviews" role="region" aria-label="Customer reviews and food videos" tabindex="0">' +
			[quotes[0], clip('glaze-wings-clip', 'Fried wings with dipping sauce', 'Silent food video. Crisp fried chicken wings served with a dipping sauce.'), quotes[1],
				clip('glaze-bowl-clip', 'A rice and vegetable bowl', 'Silent food video. A fried egg sits on a bowl of rice and colourful vegetables.'), ...quotes.slice(2)].join('') + '</div></div></section>';
	};
	// Papa Volpe's: party-tray catering on mustard, a white card beside a tray photo. Only while the tray is on the menu.
	const partyTrays = () => {
		const t = state.preset === 'parlour' && ctx.item('tray'); if (!t || t.sold) return '';
		const pts = ['24 square slices a tray, feeds 10 to 12', 'Any three toppings, mixed how you like', 'Order a day ahead, then collect or we deliver', 'Plates, napkins and a cake knife for the birthday'];
		return '<section class="sec party"><div class="wrap party__in"><div class="party__card"><p class="eyebrow">Catering</p><h2 class="sh2">Party trays for 10 or 100.</h2>' +
			'<ul class="party__list">' + pts.map(x => '<li>' + esc(x) + '</li>').join('') + '</ul>' +
			'<p class="party__price"><b>' + money(t.price) + '</b> a tray</p><div class="party__acts"><button type="button" class="sbtn sbtn--dark" data-action="item" data-id="tray">Order a party tray ' + arrow + '</button><a class="sbtn sbtn--ghost" href="' + telHref() + '">Call ' + esc(S().biz.phone) + '</a></div></div>' +
			'<figure class="party__ph"><img src="' + esc(src('parlour-tray')) + '" alt="Three party trays of square-cut pizza and a tray of garlic bread on a checked tablecloth" loading="lazy" decoding="async"></figure></div></section>';
	};
	const sliceLine = () => {
		if (state.preset !== 'pizza') return '';
		const slice = '<span class="slice-line__slice">' + imgTag('pizza-pepperoni-slice') + '</span>';
		return '<section class="slice-line"><div class="wrap"><h2 class="sh2">Good things are on the line.</h2>' +
			'<div class="slice-line__art" aria-hidden="true"><svg class="slice-line__cord" viewBox="0 0 900 100" preserveAspectRatio="none" focusable="false"><path d="M-4 12C145 37 299 77 455 67S728 51 904 12" /></svg>' + slice.repeat(3) + '</div>' +
			'<a class="sbtn sbtn--dark" href="#/menu">See the pizza menu ' + arrow + '</a>' +
			'<small class="slice-line__credit">Slice photograph by <a href="https://commons.wikimedia.org/wiki/File:Giorgio%27s_Pizzeria_Slice_of_Pepperoni_Pizza_(transparent_background).png">Willis Lam</a> · <a href="https://creativecommons.org/licenses/by-sa/2.0/">CC BY-SA 2.0</a> · resized and rotated</small></div></section>';
	};
	/* ---------- Bom Kitchen: a bespoke Korean home page ----------
	 * Dark hero with a red sun, mint diagonal and blossom; a cream favourites band; the room beside a red
	 * experience panel; the chef on mint; and a table booking bar. Words still come from the content store. */
	const KI = {
		bowl: '<path d="M6 22h36a18 14 0 0 1-36 0Zm4-6c3-6 25-6 28 0M18 10c0-3 3-3 3-6m6 6c0-3 3-3 3-6"/>',
		leaf: '<path d="M24 42V20m0 22c-9-2-15-10-14-22 9 0 15 6 14 22Zm0 0c9-2 15-10 14-22-9 0-15 6-14 22ZM24 20c-4-5-3-11 0-15 3 4 4 10 0 15Z"/>',
		cloche: '<path d="M6 36h36M9 36a15 15 0 0 1 30 0M24 21v-3m-3 0h6"/>',
		lamp: '<path d="M24 4v6m-9 4h18l4 18H11Zm3 18v8h12v-8"/>',
		group: '<path d="M16 20a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm16 0a5 5 0 1 0 0-10 5 5 0 0 0 0 10ZM6 38c0-7 4-12 10-12s10 5 10 12m-4-10c2-1 6-2 10-2 6 0 10 5 10 12"/>',
		star: '<path d="m24 6 5 11 12 1-9 8 3 12-11-6-11 6 3-12-9-8 12-1Z"/>',
	};
	const kIcon = n => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + KI[n] + '</svg>';
	const kFlower = (x, y, r, o = 1) => '<g transform="translate(' + x + ' ' + y + ') scale(' + r + ')" opacity="' + o + '">' + [0, 72, 144, 216, 288].map(a => '<ellipse rx="5" ry="8" cy="-7" transform="rotate(' + a + ')" fill="#f6a7bf"/>').join('') + '<circle r="3.4" fill="#d7262e"/></g>';
	const kBlossom = cls => '<svg class="kb-blossom ' + cls + '" viewBox="0 0 220 160" aria-hidden="true"><path d="M218 6C170 30 140 40 104 70S40 120 4 150M150 34c-6 18-2 30 8 40M104 70c-20 0-34-8-44-22M60 108c10 10 22 14 36 12" fill="none" stroke="#3a2a24" stroke-width="5" stroke-linecap="round"/>' +
		kFlower(196, 18, 1.2) + kFlower(160, 44, 1) + kFlower(118, 58, 1.3) + kFlower(70, 52, .9) + kFlower(92, 98, 1.1) + kFlower(40, 120, 1) + kFlower(160, 78, .8) + kFlower(14, 146, .7, .9) + '</svg>';
	const koreanHome = () => {
		const h = S().home, b = S().biz, t = b.hours[todayIdx()];
		const title = esc(h.title || '').replace(/\s*(\S+)\s*$/, ' <span class="kh__red">$1</span>');
		const fav = [['bibimbap', 'Mixed rice bowl'], ['bulgogi', 'Marinated beef'], ['tteokbokki', 'Spicy rice cakes'], ['galbi', 'Charcoal short ribs']].map(([id, sub]) => [ctx.item(id), sub]).filter(([it]) => it && !it.sold);
		const cut = it => /^[\w-]+$/.test(it.img || '') ? it.img + '-cut' : it.img;
		const today = new Date().toISOString().slice(0, 10);
		const times = ['17:00', '17:30', '18:00', '18:30', '19:00', '19:30', '20:00', '20:30', '21:00'];
		return wrap(
			'<section class="kh"><div class="kh__in wrap"><div class="kh__copy">' +
				'<p class="kh__kicker">Authentic Korean cuisine</p>' +
				'<div class="kh__head"><h1 class="kh__title" data-edit="home.title">' + title + '</h1><span class="kh__seal" aria-hidden="true">한식</span></div>' +
				'<p class="kh__lede" data-edit="home.lede">' + esc(h.lede) + '</p>' +
				'<div class="kh__acts"><a class="sbtn kbtn kbtn--red" href="#/menu">Explore menu ' + arrow + '</a><a class="sbtn kbtn kbtn--line" href="#/about"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7Z" fill="currentColor"/></svg>Our story</a></div>' +
				'<p class="kh__status"><i></i>' + (t[1] ? 'Open today ' + hoursText(t) : 'Closed today, order ahead') + '</p>' +
				'<ul class="kh__feats">' + [['bowl', 'Authentic recipes'], ['leaf', 'Premium ingredients'], ['cloche', 'Modern ambience']].map(([i, l]) => '<li>' + kIcon(i) + '<span>' + l + '</span></li>').join('') + '</ul></div>' +
				'<div class="kh__art" aria-hidden="true"><span class="kh__sun"></span><svg class="kh__brush" viewBox="0 0 300 120"><path d="M8 92C60 40 150 18 290 10c-90 22-170 50-230 96-14 8-40 6-52-14Z" fill="#d7262e"/><path d="M30 104c70-40 140-62 230-80" stroke="#d7262e" stroke-width="6" fill="none" stroke-linecap="round" opacity=".7"/></svg><span class="kh__mint"></span>' +
				'<img class="kh__dish" src="' + esc(src(h.hero)) + '" alt="" fetchpriority="high" decoding="async">' + kBlossom('kh__blossom') + '</div>' +
			'</div></section>' +
			'<section class="kfav"><div class="kfav__in wrap"><div class="kfav__head"><p class="keyebrow">Our signature</p><h2 class="kh2">Korean favourites</h2><i class="kdash"></i><p>A short list of Korea’s most loved dishes, cooked the traditional way with a modern twist.</p><a class="kfav__all" href="#/menu">See the full menu ' + arrow + '</a></div>' +
				'<div class="kfav__cards">' + fav.map(([it, sub]) => '<button type="button" class="kcard" data-action="item" data-id="' + it.id + '"><span class="kcard__ph"><img src="' + esc(src(cut(it))) + '" alt="" loading="lazy" decoding="async"></span><span class="kcard__body"><b>' + esc(it.name) + '</b><small>' + esc(sub) + ' · ' + money(it.price) + '</small></span><span class="kcard__go" aria-hidden="true">' + icon('chev') + '</span><span class="sr">, view options</span></button>').join('') + '</div></div></section>' +
			'<section class="kexp"><figure class="kexp__ph"><img src="' + esc(src(h.aboutImg)) + '" alt="The dining room at ' + esc(S().brand.name) + ', with red lanterns and a blossom tree" loading="lazy" decoding="async"></figure>' +
				'<div class="kexp__panel"><p class="keyebrow keyebrow--light">The experience</p><h2 class="kh2">Modern Korean <span class="kh__mintx">dining</span></h2><p>A stylish, lively room for family dinners, friends and special occasions. Big tables, sharing plates and a charcoal grill.</p>' +
				'<ul class="kexp__feats">' + [['lamp', 'Stylish interiors'], ['group', 'Group friendly'], ['star', 'Premium service']].map(([i, l]) => '<li>' + kIcon(i) + '<span>' + l + '</span></li>').join('') + '</ul></div></section>' +
			'<section class="kchef"><div class="kchef__in wrap"><div class="kchef__copy"><p class="keyebrow">Meet our chef</p><h2 class="kh2">Chef <span class="kh__red">Min-jun</span></h2><i class="kdash"></i><p data-edit="home.aboutText">' + esc(h.aboutText) + '</p><a class="sbtn kbtn kbtn--red" href="#/about">Our story ' + arrow + '</a></div>' +
				'<figure class="kchef__ph"><span class="kchef__sun" aria-hidden="true"></span><img src="' + esc(src('korean-chef-cut')) + '" alt="Chef Min-jun in a black chef jacket and leather apron, arms crossed" loading="lazy" decoding="async"></figure>' +
				(ctx.item('kimbap') ? '<button type="button" class="kchef__dish" data-action="item" data-id="kimbap"><img src="' + esc(src('korean-e-cut')) + '" alt="" loading="lazy" decoding="async"><span>Kimbap · ' + money(ctx.item('kimbap').price) + '</span><span class="sr">, view options</span></button>' : '') + '</div></section>' +
			'<section class="kbook" id="book"><div class="kbook__in wrap"><p class="keyebrow keyebrow--light">Reservation</p><h2 class="kh2">Book your <span class="kh__red">table</span></h2><p>Reserve your spot and taste the real flavours of Korea.</p>' +
				'<form class="kbook__form" data-form="kbook" novalidate>' +
					'<label class="kfield"><span class="sr">Date</span>' + icon('clock') + '<input type="date" name="date" min="' + today + '" value="' + today + '" required></label>' +
					'<label class="kfield"><span class="sr">Guests</span>' + kIcon('group') + '<select name="guests">' + [1, 2, 3, 4, 5, 6, 7, 8].map(n => '<option' + (n === 2 ? ' selected' : '') + ' value="' + n + '">' + n + (n === 1 ? ' guest' : ' guests') + (n === 8 ? '+' : '') + '</option>').join('') + '</select></label>' +
					'<label class="kfield"><span class="sr">Time</span>' + icon('clock') + '<select name="time">' + times.map(x => '<option' + (x === '19:00' ? ' selected' : '') + '>' + x + '</option>').join('') + '</select></label>' +
					'<button type="submit" class="sbtn kbtn kbtn--mint">Book now ' + arrow + '</button></form>' +
				'<p class="kbook__done" role="status" aria-live="polite"></p></div><span class="kwaves" aria-hidden="true"></span></section>'
		);
	};
	const home = () => {
		if (state.preset === 'korean') return koreanHome();
		const h = S().home, s = presets[state.preset], b = S().biz, t = b.hours[todayIdx()];
		const pop = s.popular.map(ctx.item).filter(i => i && !i.sold);
		const marquee = esc(h.marquee || '');
		// Hero rotator: owner-chosen dishes from the menu. Dish 1 uses the owner's hero photo; the rest use menu cut-outs.
		const rot = (h.rotator || []).map((r, i) => { const it = ctx.item(r.id); return it && !it.sold ? { ...it, word: r.word || it.name, path: 'home.rotator.' + i + '.word', img: /^[\w-]+$/.test(it.img || '') ? it.img + '-cut' : it.img } : null; }).filter(Boolean);
		const initialSlides = rot.length ? rot : [{ id: s.popular[0], name: S().brand.name + ' signature dish', word: h.word, path: 'home.word', price: (ctx.item(s.popular[0]) || {}).price || 0 }];
		const hotHoney = state.preset === 'pizza' && h.hero === 'pizza-a-cut.webp' && rot[0]?.id === 'margherita' && rot.find(it => it.id === 'hothoney' && it.img === 'pizza-b-cut');
		const slides = hotHoney ? [{ ...hotHoney, img: 'pizza-hot-honey-campaign' }, ...rot.filter(it => it !== hotHoney)] : initialSlides;
		const isHeroPhoto = (item, index) => hotHoney ? item.id === 'margherita' : index === 0;
		const menuCard = state.preset === 'neon' && pop.length === 4 ? '<a class="tcard tcard--menu" href="#/menu"><span class="tcard--menu__copy"><b>Build your feast</b><span>Wings, bao and sides from the full menu.</span></span><span class="tcard--menu__action">Order now ' + arrow + '</span></a>' : '';
		return wrap(
			(heroStyle() === 'bento' ? heroBento(h, b, t, lastKey !== location.hash + state.preset ? ' hb--intro' : '') : heroStyle() === 'photo' ? heroPhoto(h, b, t, lastKey !== location.hash + state.preset ? ' hh--intro' : '') :
			'<section class="hh' + (state.preset === 'burger' ? ' hh--poster' : '') + (hotHoney ? ' hh--pizza-poster' : '') + (lastKey !== location.hash + state.preset ? ' hh--intro' : '') + '"><div class="hh__in wrap" style="--len:' + Math.max(4, ...slides.map(x => String(x.word).length)) + '">' +
			'<span class="hh__card" aria-hidden="true"></span><div class="hh__word" aria-hidden="' + (slides.length > 1) + '">' + slides.map((x, i) => '<span class="hh__w' + (i === 0 ? ' is-on' : '') + '"' + (x.path ? ' data-edit="' + x.path + '"' : '') + '>' + esc(x.word) + '</span>').join('') + '</div>' +
			'<div class="hh__stage" role="group" aria-roledescription="carousel" aria-label="Signature dishes">' + slides.map((x, i) => '<div class="hh__slide' + (i === 0 ? ' is-on' : '') + '" role="group" aria-roledescription="slide" aria-label="' + esc(x.name) + '"' + (i ? ' aria-hidden="true"' : '') + '>' +
				(isHeroPhoto(x, i) ? PH('home.hero', 'hh__food', i === 0, x.name) : '<figure class="ph hh__food"><img src="' + esc(src(x.img)) + '" alt="' + esc(x.name) + '"' + (i === 0 ? ' fetchpriority="high"' : ' loading="lazy"') + ' decoding="async"></figure>') +
				(x.price ? '<span class="hoval" aria-hidden="true"><small>From</small>' + money(x.price) + '</span>' : '') + '<span class="hsparks" aria-hidden="true"><i></i><i></i><i></i></span><span class="spk spk--food" aria-hidden="true"></span>' +
				'<button type="button" class="sticker" data-action="item" data-id="' + x.id + '"' + (i ? ' tabindex="-1"' : '') + '>' + (i === 0 ? '<span data-edit="home.sticker">' + esc(h.sticker) + '</span>' : esc((x.tag ? x.tag + ' · ' : '') + money(x.price))) + '<span class="sr"> · ' + esc(x.name) + ', view options</span><i aria-hidden="true">' + icon('plus') + '</i></button></div>').join('') +
				(slides.length > 1 ? '<div class="hh__thumbs" role="tablist" aria-label="Choose a dish">' + slides.map((x, i) => '<button type="button" class="hh__thumb" role="tab" data-action="hero-go" data-i="' + i + '" aria-selected="' + (i === 0) + '" aria-label="' + esc(x.name) + '"><img src="' + esc(src(isHeroPhoto(x, i) ? h.hero : x.img)) + '" alt="" loading="lazy"><svg class="hh__ring" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="18.5"/></svg></button>').join('') + '</div>' : '') +
			'</div>' +
			'<div class="hh__copy"><div class="hh__text">' + '<a class="spin" href="#/menu" aria-label="Order now"><svg viewBox="0 0 120 120" aria-hidden="true"><path id="spinPath" fill="none" d="M14 65a46 46 0 0 1 92 0"/><text text-anchor="middle"><textPath href="#spinPath" startOffset="50%" textLength="115" lengthAdjust="spacing">Order now</textPath></text><path d="M31 86q1 5 6 6-5 1-6 6-1-5-6-6 5-1 6-6Zm29 12q2 5 7 7-5 1-7 6-1-5-6-6 5-2 6-7Zm29-12q1 5 6 6-5 1-6 6-1-5-6-6 5-1 6-6Z"/></svg><span class="spin__core">' + arrow + '</span></a>' + T('home.title', 'h1', 'hh__title') + T('home.lede', 'p', 'hh__lede') + '<p class="hh__status"><i></i>' + (t[1] ? 'Open today ' + hoursText(t) : 'Closed today, order ahead') + (zones().length ? '<span> · Delivering to ' + esc(zones().join(', ')) + '</span>' : '') + '</p>' + heroApps(b) + '</div></div>' +
			'<div class="hh__order">' + heroReviews(h, b) + heroAlso(b) + '<div class="hh__dock">' + pcBlock() +
			'<div class="hh__proof"><span class="proof">' + icon('tripadvisor') + '<b>' + esc(b.ta.rating) + '</b> Tripadvisor · ' + esc(b.ta.count) + '</span><span class="proof proof--fhrs"><b>' + (isScot() ? 'Pass' : esc(b.hygiene)) + '</b> Food hygiene</span></div></div></div>' +
			'</div></section>') +
			'<div class="marquee"><div class="marquee__track"><span data-edit="home.marquee">' + marquee + '</span><span aria-hidden="true">' + marquee + '</span><span aria-hidden="true">' + marquee + '</span></div>' + motionButton('marquee__motion') + '</div>' + vanSection() +
			'<section class="sec"><div class="wrap"><div class="sec__head"><div class="sec__head-copy">' + T('home.tasterTitle', 'h2', 'sh2') + (pop.length ? landingSketch('favourites') : '') + T('home.tasterLede', 'p', 'slede') + '</div><a class="slink" href="#/menu">See the full menu ' + arrow + '</a></div>' +
			'<div class="taster">' + pop.map((it, i) => '<button type="button" class="tcard' + (i === 0 ? ' tcard--big' : '') + '" data-action="item" data-id="' + it.id + '">' + (i < 3 ? '<span class="tcard__rank">No.' + (i + 1) + '</span>' : '') + '<span class="tcard__art" aria-hidden="true"><span class="tcard__img">' + imgTag(/^[\w-]+$/.test(it.img || '') ? it.img + '-cut' : it.img) + '</span></span><span class="tcard__body"><span class="tcard__name">' + esc(it.name) + '</span><span class="tcard__meta">' + money(it.price) + (it.tag ? ' · ' + esc(it.tag) : '') + '</span></span><span class="tcard__add" aria-hidden="true">' + icon('plus') + '</span><span class="sr">, view options</span></button>').join('') + menuCard + '</div></div></section>' +
			sliceLine() + partyTrays() +
			(!h.reels.length && !h.reviews.length ? '' : state.preset === 'neon' && !h.reels.length ? glazeReviews(h) : '<section class="sec sec--reels' + (h.reels.length ? (state.preset === 'burger' ? ' sec--feed-sketch' : '') : ' sec--noreels') + '"><div class="wrap"><div class="sec__head"><div>' + T('home.reelsTitle', 'h2', 'sh2') + T('home.reelsLede', 'p', 'slede') + '</div><div class="shelf__nav"' + (h.reels.length ? '' : ' hidden') + '><button type="button" data-action="reels" data-dir="-1" aria-label="Scroll back">' + icon('back') + '</button><button type="button" data-action="reels" data-dir="1" aria-label="Scroll forward">' + icon('chev') + '</button></div></div></div>' +
			'<div class="reels" id="reels"' + (h.reels.length ? ' role="region" aria-label="Food reels" tabindex="0"' : '') + '>' + h.reels.map((r, i) => '<article class="reel" style="--d:' + (i * 1.3) + 's">' + PH('home.reels.' + i + '.img', 'reel__img') +
				'<div class="reel__bar"><i></i></div><div class="reel__top"><span class="reel__av">' + esc(r.handle.slice(1, 2).toUpperCase()) + '</span><span data-edit="home.reels.' + i + '.handle">' + esc(r.handle) + '</span></div>' +
				'<div class="reel__foot"><p data-edit="home.reels.' + i + '.caption">' + esc(r.caption) + '</p><span class="reel__views">' + icon('play') + '<span data-edit="home.reels.' + i + '.views">' + esc(r.views) + '</span> views</span></div></article>').join('') + '</div>' +
			'<div class="wrap">' + reviews(h) + '</div></section>') +
			storyBlock() +
			history() +
			'<section class="sec sec--tint"><div class="wrap loc"><div class="loc__copy"><p class="eyebrow">Visit or order</p>' + T('home.locTitle', 'h2', 'sh2') + locDetails() + '</div>' + locMedia() + '</div></section>' +
			faqSection() +
			(b.blog ? blogTeaser() : '') +
			'<section class="cta"><div class="wrap cta__in"><h2>Hungry yet?</h2><p>Order direct for the best price. No app fees, ever.</p><a class="sbtn sbtn--dark" href="#/menu">Order now ' + arrow + '</a></div></section>'
		);
	};
	/* Then & now: the shop's history. Old photos are always shown in black and white. */
	// Story at a glance: a "since" stamp, a signature-dish polaroid, three milestones and the founder's words.
	const storyBlock = () => {
		const st = (window.TS_STORY || {})[state.preset] || {}, b = S().biz, d = st.dish && ctx.item(st.dish);
		const steps = !S().history && st.steps ? '<ol class="story__steps">' + st.steps.map(([y, t]) => '<li><b>' + esc(y) + '</b><span>' + esc(t) + '</span></li>').join('') + '</ol>' : '';
		const pol = !S().home.aboutImg2 && d && d.img ? '<figure class="story__pol" aria-hidden="true"><img src="' + src(d.img) + '" alt="" loading="lazy" decoding="async"><figcaption>' + esc(st.cap || d.name) + '</figcaption></figure>' : '';
		const stamp = b.since ? '<span class="story__stamp" aria-hidden="true"><small>Since</small><b>' + esc(b.since) + '</b></span>' : '';
		const quote = st.quote ? '<blockquote class="story__quote"><p>“' + esc(st.quote) + '”</p><footer>' + esc(st.by) + '</footer></blockquote>' : '';
		return '<section class="sec"><div class="wrap story"><div class="story__media">' + PH('home.aboutImg', 'story__img', false, 'A table of ' + S().brand.name + ' dishes') + (S().home.aboutImg2 ? PH('home.aboutImg2', 'story__close', false, 'Close-up of a signature dish') : '') + pol + stamp + '</div>' +
			'<div class="story__copy"><p class="eyebrow">Our story</p>' + T('home.aboutTitle', 'h2', 'sh2') + T('home.aboutText', 'p', 'slede') + steps + quote + '<a class="sbtn sbtn--ghost" href="#/about">Read our story ' + arrow + '</a></div></div></section>';
	};
	const history = () => {
		const hs = S().history; if (!hs) return '';
		const pic = (k, cls) => '<div class="hist__pic hist__pic--' + k + '"><span class="hist__yr" data-edit="history.' + k + '.year">' + esc(hs[k].year) + '</span>' + PH('history.' + k + '.img', 'hist__img', false, hs[k].caption) + '<p class="hist__cap" data-edit="history.' + k + '.caption">' + esc(hs[k].caption) + '</p></div>';
		return '<section class="hist"><div class="wrap"><div class="hist__head"><p class="eyebrow">Then and now</p>' + T('history.title', 'h2', 'sh2') + T('history.lede', 'p', 'slede') + '</div>' +
			'<div class="hist__pair">' + pic('then') + pic('now') + '</div>' +
			'<ol class="hist__line">' + hs.steps.map((st, i) => '<li><b data-edit="history.steps.' + i + '.0">' + esc(st[0]) + '</b><span data-edit="history.steps.' + i + '.1">' + esc(st[1]) + '</span></li>').join('') + '</ol></div></section>';
	};
	const locDetails = () => {
		const b = S().biz, t = todayIdx();
		return '<div class="loc__cards"><div class="loc__card">' + icon('pin') + '<div><b>' + esc(b.street) + '</b><span>' + esc(b.town) + ' ' + esc(b.postcode) + '</span><a class="slink" href="' + directions() + '" target="_blank" rel="noopener">Get directions ' + arrow + '</a></div></div>' +
			'<div class="loc__card">' + icon('phone') + '<div><b><a href="' + telHref() + '">' + esc(b.phone) + '</a></b><span>Call to order or ask about allergens</span></div></div></div>' +
			'<dl class="hours">' + b.hours.map((h, i) => '<div' + (i === t ? ' class="is-today"' : '') + '><dt>' + h[0] + (i === t ? ' <em>Today</em>' : '') + '</dt><dd>' + hoursText(h) + '</dd></div>').join('') + '</dl>' +
			'<p class="zones"><span>We deliver to</span>' + zones().map(z => '<b>' + esc(z) + '</b>').join('') + '</p>' +
			'<div class="visit"><ul class="facs" aria-label="At the shop">' + facilities().map(x => '<li>' + icon('check') + esc(x) + '</li>').join('') + '</ul>' + hygieneBadge() + '</div>';
	};
	const blogTeaser = () => '<section class="sec' + (state.preset === 'burger' && S().posts.length ? ' sec--journal-sketch' : '') + '"><div class="wrap"><div class="sec__head"><div class="sec__head-copy"><h2 class="sh2">From the kitchen</h2>' + (S().posts.length ? landingSketch('journal') : '') + '<p class="slede">Recipes, people and news.</p></div><a class="slink" href="#/blog">All posts ' + arrow + '</a></div><div class="posts">' + S().posts.map(postCard).join('') + '</div></div></section>';
	const postCard = (p, i) => '<a class="post" href="#/blog/' + esc(p.slug) + '"><span class="post__img">' + imgTag(p.img) + '</span><span class="post__date">' + esc(p.date) + '</span><span class="post__title">' + esc(p.title) + '</span><span class="post__ex">' + esc(p.excerpt) + '</span></a>';

	/* ---------- Subpage headers: brand colour, pattern, and the shop's own dishes floating out ---------- */
	const dishCuts = () => (S().home.rotator || []).map(r => ctx.item(r.id)).filter(it => it && it.img).map(it => ({ src: /^[\w-]+$/.test(it.img) ? it.img + '-cut' : it.img, name: it.name }));
	const doodle = (g, cls) => { const G = window.TS_GLYPHS || {}; return G[g] ? '<span class="pg-doodle ' + cls + '"><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">' + G[g] + '</svg></span>' : ''; };
	const sketch = n => (window.TS_SKETCH || {})[state.preset] ? '<span class="sk" style="--sk:url(' + IMGB + state.preset + '-s' + n + '-cut.webp)"></span>' : '';
	const pgArt = (n = 4) => {
		if ((window.TS_SKETCH || {})[state.preset]) return '<div class="pg-art pg-art--sketch" aria-hidden="true">' + sketch(1) + '</div>';
		const d = dishCuts().slice(0, n); if (!d.length) return '';
		return '<div class="pg-art pg-art--' + d.length + '" aria-hidden="true"><span class="pg-art__disc"></span>' + d.map((x, i) => '<span class="pg-art__d pg-art__d--' + (i + 1) + '">' + imgTag(x.src) + '</span>').join('') + '</div>';
	};
	const pgHead = (inner, art = pgArt()) => '<section class="pg-hero pg-hero--band"><div class="wrap pg-band"><div class="pg-band__copy">' + inner + '</div>' + art + '</div></section>';

	/* ---------- Street food vans: where the van is, whether the hatch is open, and order-ahead ---------- */
	const vanSection = () => {
		const v = S().biz.van; if (!v) return '';
		const h = S().biz.hours[todayIdx()], now = new Date(), mins = now.getHours() * 60 + now.getMinutes(), toM = x => { const [a, b] = x.split(':').map(Number); return a * 60 + b; };
		const open = h[1] && h[2] && (toM(h[2]) <= toM(h[1]) ? (mins >= toM(h[1]) || mins < toM(h[2])) : (mins >= toM(h[1]) && mins < toM(h[2])));
		const status = open ? 'Serving now at the hatch' : h[1] ? 'Hatch opens at ' + h[1] + ' tonight' : 'Off the road today';
		return '<section class="sec van"><div class="wrap van__in"><div class="van__live' + (open ? ' is-open' : '') + '"><p class="van__status"><i></i>' + status + '</p><h2 class="sh2">Find the van.</h2><p class="van__spot">' + icon('pin') + '<span><b>' + esc(v.spot) + '</b>' + esc(v.look) + '</span></p><a class="sbtn sbtn--pop" href="' + directions() + '" target="_blank" rel="noopener">Directions ' + arrow + landingSketch('directions') + '</a></div>' +
			'<ol class="van__week">' + v.week.map(w => '<li><b>' + esc(w[0]) + '</b><span>' + esc(w[1]) + '</span><small>' + esc(w[2]) + '</small></li>').join('') + '</ol>' +
			'<div class="van__steps"><h3>Skip the queue</h3><ol><li><b>1</b>Order on your phone</li><li><b>2</b>Pick a time</li><li><b>3</b>We text you when it’s up</li></ol><a class="sbtn sbtn--accent" href="#/menu">Order ahead ' + arrow + '</a></div></div></section>';
	};

	/* ---------- About ---------- */
	const about = () => {
		const a = S().about;
		return wrap(pgHead('<p class="eyebrow">Our story</p>' + T('about.title', 'h1', 'sh1') + T('about.lede', 'p', 'slede slede--lg'),
				'<div class="pg-frame">' + PH('about.img', 'pg-frame__img', true, S().brand.name + ' food') + (dishCuts()[0] ? '<span class="pg-frame__dish" aria-hidden="true">' + imgTag(dishCuts()[0].src) + '</span>' : '') + '<span class="pg-frame__since"><small>Since</small>' + esc(S().biz.since || '') + '</span></div>') +
			'<section class="sec sec--story"><div class="wrap prose-2">' + T('about.story', 'p', 'drop') + T('about.story2', 'p') + '</div></section>' +
			history() +
			'<section class="sec sec--tint"><div class="wrap"><h2 class="sh2">What we won’t compromise on</h2><div class="values">' + a.values.map((v, i) => '<div class="value"><span class="value__n">0' + (i + 1) + '</span>' + T('about.values.' + i + '.0', 'h3') + T('about.values.' + i + '.1', 'p') + '</div>').join('') + '</div></div></section>' +
			'<section class="quote"><div class="wrap quote__in"><div><blockquote>“' + T('about.quote') + '”</blockquote><p>' + T('about.quoteBy') + '</p></div>' + ((window.TS_SKETCH || {})[state.preset] ? '<span class="quote__sketch" aria-hidden="true">' + sketch(2) + '</span>' : dishCuts()[1] ? '<span class="quote__dish" aria-hidden="true">' + imgTag(dishCuts()[1].src) + '</span>' : '') + '</div></section>' +
			'<section class="sec sec--warm"><div class="wrap loc"><div class="loc__copy"><p class="eyebrow">Come and say hello</p><h2 class="sh2">' + esc(S().biz.street) + '</h2>' + locDetails() + '</div>' + locMedia() + '</div></section>', 'site--sub');
	};

	/* ---------- Contact ---------- */
	const contact = () => {
		const b = S().biz, sent = state.contactSent;
		return wrap(pgHead('<p class="eyebrow">Get in touch</p>' + T('contact.title', 'h1', 'sh1') + T('contact.lede', 'p', 'slede slede--lg')) +
			'<section class="sec sec--warm"><div class="wrap contact">' +
			(sent ? '<div class="contact__sent" tabindex="-1"><span class="done__check">' + icon('check') + '</span><h2 class="sh2">Thanks, ' + esc(sent) + '.</h2><p class="slede">This is the confirmation customers would see after sending a message to your shop.</p><button type="button" class="sbtn sbtn--ghost" data-action="contact-again">Try another message</button></div>'
				: '<form class="contact__form" data-form="contact" novalidate><div class="fields"><div class="field"><input id="cName" name="name" placeholder=" " autocomplete="name" required><label for="cName">Your name</label></div><div class="field"><input id="cEmail" name="email" type="email" placeholder=" " autocomplete="email" required><label for="cEmail">Email</label></div>' +
				'<div class="field full"><select id="cTopic" name="topic"><option>General question</option><option>Allergens and dietary needs</option><option>Catering or a large order</option><option>Feedback on an order</option></select><label for="cTopic" class="is-up">What’s it about?</label></div>' +
				'<div class="field full"><textarea id="cMsg" name="msg" placeholder=" " rows="5" required></textarea><label for="cMsg">Message</label></div></div><p class="field__err" id="cErr" hidden></p><button type="submit" class="sbtn sbtn--accent">Send message</button></form>') +
			'<aside class="contact__side"><a class="ccard" href="' + telHref() + '">' + icon('phone') + '<span><b>' + esc(b.phone) + '</b><small>Fastest for tonight’s orders</small></span></a><a class="ccard" href="mailto:' + esc(b.email) + '">' + icon('mail') + '<span><b>' + esc(b.email) + '</b><small>We reply within a day</small></span></a><a class="ccard" href="' + directions() + '" target="_blank" rel="noopener">' + icon('pin') + '<span><b>' + esc(b.street) + '</b><small>' + esc(b.town) + ' ' + esc(b.postcode) + '</small></span></a><div class="contact__soc">' + socials() + '</div><div class="loc__map loc__map--sm">' + mapFrame() + '</div></aside>' +
			'</div></section>' + faqSection(), 'site--sub');
	};

	/* ---------- Journal ---------- */
	const blog = slug => {
		if (!S().biz.blog) return wrap(pgHead('<p class="eyebrow">Journal</p><h1 class="sh1">Nothing to read yet.</h1><p class="slede">The journal is switched off. <a href="#/">Back home</a></p>'), 'site--sub');
		const p = slug && S().posts.find(x => x.slug === slug);
		if (p) return wrap('<article class="article"><section class="pg-hero pg-hero--band pg-hero--post"><div class="wrap wrap--read"><a class="back" href="#/blog">' + icon('back') + 'Journal</a><p class="post__date">' + esc(p.date) + '</p><h1 class="sh1">' + esc(p.title) + '</h1><p class="slede slede--lg">' + esc(p.excerpt) + '</p></div></section><div class="wrap"><figure class="article__img">' + imgTag(p.img, '') + '</figure></div><div class="wrap wrap--read prose">' + p.body.map(x => '<p>' + esc(x) + '</p>').join('') + '<p><a class="sbtn sbtn--accent" href="#/menu">Order tonight ' + arrow + '</a></p></div></article>', 'site--sub');
		return wrap(pgHead('<p class="eyebrow">Journal</p><h1 class="sh1">From the kitchen.</h1><p class="slede slede--lg">Recipes, the people behind the food, and what’s new on the menu.</p>') + '<section class="sec sec--warm"><div class="wrap"><div class="posts posts--lg">' + S().posts.map(postCard).join('') + '</div></div></section>', 'site--sub');
	};

	/* ---------- Policies (templates the owner can edit; Inkfire keeps them current) ---------- */
	const POLICIES = {
		privacy: { title: 'Privacy policy', sections: [
			['Who we are', '{name} ({street}, {town} {postcode}) is responsible for the personal information you give us when you order or contact us.'],
			['What we collect', 'Your name, contact details, delivery address, order history and, if you create an account, your preferences such as allergens you ask us to flag. Card details are handled by our payment provider and never stored by us.'],
			['Why we use it', 'To prepare and deliver your order, to contact you about it, to keep records we are legally required to keep, and, only if you opt in, to send you offers.'],
			['How long we keep it', 'Order records for six years for tax purposes. Marketing preferences until you change them. You can close your account at any time.'],
			['Your rights', 'You can ask to see, correct or delete your information, or object to how we use it. Email {email}. You can also complain to the Information Commissioner’s Office (ico.org.uk).'],
		] },
		terms: { title: 'Terms of service', sections: [
			['Ordering', 'When you place an order we send a confirmation by email. Your order is accepted when the kitchen starts preparing it.'],
			['Prices and payment', 'Prices include VAT. Delivery charges are shown before you pay. Payment is taken when you place your order.'],
			['Delivery and collection', 'Times are estimates. If we can’t deliver to your address we’ll offer collection or a full refund.'],
			['Cancelling', 'Call us on {phone} as soon as possible. Once food is being cooked we may not be able to cancel.'],
		] },
		refunds: { title: 'Refunds', sections: [
			['If something’s wrong', 'Missing items, the wrong order or food that isn’t up to standard: call {phone} within 24 hours and we’ll put it right with a replacement or refund.'],
			['How refunds work', 'Refunds go back to your original payment method, usually within 3 to 5 working days.'],
		] },
		allergens: { title: 'Allergen information', sections: [
			['The 14 major allergens', 'Every dish on our menu lists which of the 14 major allergens it contains. You can also ask us to flag allergens on your account.'],
			['Cross-contact', 'Our kitchen handles all 14 allergens. We take care, but we can’t guarantee any dish is completely free from traces.'],
			['Ask us', 'If you have a severe allergy, please call {phone} before ordering so we can talk you through it.'],
		] },
		cookies: { title: 'Cookies', sections: [
			['What we use', 'Essential cookies to keep your bag and account working. Analytics cookies only if you allow them.'],
			['Your choice', 'You can change your choice at any time from the link in the footer, or clear cookies in your browser.'],
		] },
	};
	const fill = s => s.replace(/\{(\w+)\}/g, (_, k) => k === 'name' ? S().brand.name : (S().biz[k] || ''));
	const legal = doc => {
		const key = POLICIES[doc] ? doc : 'privacy', p = POLICIES[key];
		return wrap(pgHead('<p class="eyebrow">The small print</p><h1 class="sh1">' + p.title + '</h1><p class="slede">Last updated 1 December 2026</p>', pgArt(2)) +
			'<section class="sec sec--warm"><div class="wrap legal"><nav class="legal__nav" aria-label="Policies">' + Object.entries(POLICIES).map(([k, x]) => '<a href="#/legal/' + k + '"' + (k === key ? ' aria-current="page"' : '') + '>' + x.title + '</a>').join('') + '</nav>' +
			'<div class="prose">' + p.sections.map(([h, t]) => '<h2>' + esc(h) + '</h2><p>' + esc(fill(t)) + '</p>').join('') + '<p class="edit-note">' + icon('shield') + 'Template wording. Inkfire keeps these up to date with UK rules; check them with your own advisor before launch.</p></div></div></section>', 'site--sub');
	};

	/* ---------- Owner tools: inline editing ---------- */
	const editing = () => document.body.classList.contains('is-editing');
	let lastKey = '';
	/* Size the hero word so its real glyphs span the row edge to edge, whatever the font or word */
	const fitWord = () => {
		const w = $('.hh__word'), box = $('.hh__in'); if (!w) return;
		box.style.removeProperty('--fs');
		const fs = parseFloat(getComputedStyle(w).fontSize); let best = 420;
		$$('.hh__w', w).forEach(sp => { const r = document.createRange(); r.selectNodeContents(sp); const tw = r.getBoundingClientRect().width; if (tw) best = Math.min(best, fs * w.clientWidth / tw * 0.985); });
		box.style.setProperty('--fs', best.toFixed(1) + 'px');
	};
	addEventListener('resize', fitWord, { passive: true });
	if (document.fonts) { document.fonts.ready.then(fitWord); document.fonts.addEventListener('loadingdone', fitWord); }
	/* ---------- SEO, GEO and AI search ----------
	   Search engines and AI assistants (Google AI Overviews, ChatGPT, Perplexity, Claude) quote pages that answer
	   questions plainly and describe the business in structured data. Everything here is built from the record,
	   so the owner never touches it: facts, FAQ answers, Restaurant + Menu + FAQ schema, and per-page meta tags. */
	const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
	const kind = () => { const c = (S().biz.cuisine || ['food'])[0]; return /s$/.test(c) ? c.slice(0, -1).toLowerCase() : c; };
	const hoursSummary = () => {
		const hs = S().biz.hours, out = [];
		for (let i = 0; i < 7; i++) {
			let j = i; while (j < 6 && hs[j + 1][1] === hs[i][1] && hs[j + 1][2] === hs[i][2]) j++;
			out.push((j > i ? DAYS[i] + (j > i + 1 ? ' to ' : ' and ') + DAYS[j] : DAYS[i]) + ' ' + (hs[i][1] ? hs[i][1] + '–' + hs[i][2] : 'closed'));
			i = j;
		}
		return out.join(', ') + '.';
	};
	const summary = () => {
		const b = S().biz, n = S().brand.name, z = zones();
		return n + ' is ' + (/^[aeiou]/i.test(kind()) ? 'an ' : 'a ') + kind() + ' takeaway at ' + address() + (b.since ? ', cooking since ' + b.since : '') + '. Order direct online for ' + (z.length ? 'delivery to ' + z.join(', ') + ' or ' : '') + 'collection. Rated ' + b.google.rating + ' out of 5 from ' + b.google.count + ' Google reviews, with ' + (isScot() ? 'a Pass food hygiene inspection.' : 'a ' + b.hygiene + '-star food hygiene rating.');
	};
	const autoFaq = () => {
		const b = S().biz, s = presets[state.preset], z = zones(), out = [];
		if (z.length) out.push(['Which areas do you deliver to?', 'We deliver from ' + b.street + ', ' + b.town + ' to ' + z.join(', ') + '. Delivery costs ' + money(s.fee) + ' with a ' + money(s.min) + ' minimum order, and usually takes ' + s.delivery[0] + '–' + s.delivery[1] + ' minutes.']);
		out.push(['What are your opening hours?', hoursSummary()]);
		out.push(['Can I collect my order?', 'Yes. Choose Collection when you order online and most orders are ready in ' + s.pickup[0] + '–' + s.pickup[1] + ' minutes at ' + address() + '.']);
		return out;
	};
	const allFaq = () => [...autoFaq(), ...(S().faq || [])];
	const faqSection = () => {
		const b = S().biz, s = presets[state.preset], auto = autoFaq(), t = b.hours[todayIdx()];
		const facts = [
			['Cuisine', (b.cuisine || []).join(', ')], ['Price', (b.price || '') + ' · mains from ' + money(Math.min(...s.items.filter(i => i.cat === s.categories[0][0]).map(i => i.price)))],
			['Delivery', zones().join(', ') + ' · ' + s.delivery[0] + '–' + s.delivery[1] + ' min'], ['Collection', 'Ready in ' + s.pickup[0] + '–' + s.pickup[1] + ' min'],
			['Today', t[1] ? hoursText(t) : 'Closed'], ['Rating', b.google.rating + ' / 5 · ' + b.google.count + ' Google reviews'],
			['Food hygiene', hygWords()], ...(b.diet && b.diet.length ? [['Dietary', b.diet.join(', ')]] : []),
		];
		const q = (qa, i, path) => '<details class="faq__q"' + (i === 0 ? ' open' : '') + '><summary><span' + (path ? ' data-edit="' + path + '.0"' : '') + '>' + esc(qa[0]) + '</span><i aria-hidden="true"></i></summary><p' + (path ? ' data-edit="' + path + '.1"' : '') + '>' + esc(qa[1]) + '</p></details>';
		return '<section class="sec faq" id="faq"><div class="wrap faq__in"><div class="faq__aside"><p class="eyebrow">Good to know</p><h2 class="sh2">Questions, answered.</h2><p class="faq__sum">' + esc(summary()) + '</p>' +
			'<dl class="facts">' + facts.map(([k, v]) => '<div><dt>' + k + '</dt><dd>' + esc(v) + '</dd></div>').join('') + '</dl></div>' +
			'<div class="faq__list">' + auto.map((qa, i) => q(qa, i)).join('') + (S().faq || []).map((qa, i) => q(qa, auto.length + i, 'faq.' + i)).join('') + '</div></div></section>';
	};
	const abs = p => new URL(p, location.href).href;
	const setMeta = (attr, key, val) => { let m = document.head.querySelector('meta[' + attr + '="' + key + '"]'); if (!m) { m = document.createElement('meta'); m.setAttribute(attr, key); document.head.appendChild(m); } m.setAttribute('content', val); };
	const seo = () => {
		const r = ctx.route(), v = r.view, b = S().biz, n = S().brand.name, s = presets[state.preset], base = location.origin + location.pathname;
		const url = base + (v === 'home' ? '' : location.hash);
		const top = s.popular.map(ctx.item).filter(Boolean).slice(0, 3).map(i => i.name);
		const post = v === 'blog' && r.tab && S().posts.find(p => p.slug === r.tab);
		const pages = {
			home: [n + ' | ' + kind().replace(/^./, c => c.toUpperCase()) + ' takeaway in ' + b.town + ' · Order direct', summary()],
			menu: ['Menu | ' + n + ', ' + b.town, 'Order ' + n + '’s full menu online: ' + top.join(', ') + ' and more. Delivery to ' + zones().join(', ') + ' or collection in ' + b.town + '.'],
			about: ['Our story | ' + n, S().about.lede + ' ' + (S().history ? S().history.lede : '')],
			contact: ['Contact, opening hours and delivery | ' + n, 'Call ' + b.phone + ' or visit us at ' + address() + '. ' + hoursSummary()],
			blog: post ? [post.title + ' | ' + n, post.excerpt] : ['Journal | ' + n, 'Recipes, people and news from the ' + n + ' kitchen in ' + b.town + '.'],
			legal: ['Policies | ' + n, 'Privacy, cookies, allergens and terms for ordering from ' + n + '.'],
			checkout: ['Checkout | ' + n, ''], order: ['Order status | ' + n, ''], account: ['Your account | ' + n, ''],
		};
		const [title, desc0] = pages[v] || pages.home, desc = desc0.length > 158 ? desc0.slice(0, 155).replace(/\s+\S*$/, '') + '…' : desc0;
		const image = abs(src(post ? post.img : S().home.hero).split('?')[0]);
		document.title = title;
		if (window.TSR && window.TS_START_PRESET) return;
		setMeta('name', 'description', desc);
		setMeta('name', 'robots', ['checkout', 'order', 'account'].includes(v) ? 'noindex, follow' : 'index, follow, max-image-preview:large');
		let c = document.head.querySelector('link[rel="canonical"]'); if (!c) { c = document.createElement('link'); c.rel = 'canonical'; document.head.appendChild(c); } c.href = url;
		[['og:title', title], ['og:description', desc], ['og:url', url], ['og:image', image], ['og:type', post ? 'article' : 'website'], ['og:site_name', n], ['og:locale', 'en_GB']].forEach(([k, val]) => setMeta('property', k, val));
		[['twitter:card', 'summary_large_image'], ['twitter:title', title], ['twitter:description', desc], ['twitter:image', image]].forEach(([k, val]) => setMeta('name', k, val));
		setMeta('name', 'theme-color', getComputedStyle(document.body).getPropertyValue('--hero-bg').trim() || '#ffffff');
		// Tab icon: the shop's colour with the first letter of its name (skipping a leading "The").
		{ const bg = S().brand.brand || '#1d1d1f', ch = (n.replace(/^the\s+/i, '').match(/[\p{L}\p{N}]/u) || ['?'])[0].toUpperCase(), el = document.getElementById('shopIcon');
			const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="' + bg + '"/><text x="32" y="45" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="38" font-weight="700" fill="' + onColor(bg) + '">' + esc(ch) + '</text></svg>';
			let ic = el; if (!ic) { ic = document.createElement('link'); ic.rel = 'icon'; ic.id = 'shopIcon'; document.head.appendChild(ic); } ic.href = 'data:image/svg+xml,' + encodeURIComponent(svg); }

		const id = base + '#restaurant', so = b.social || {};
		const diet = it => it.tag === 'Vegetarian' ? { suitableForDiet: 'https://schema.org/VegetarianDiet' } : {};
		const restaurant = {
			'@type': 'Restaurant', '@id': id, name: n, description: summary(), url: base, telephone: b.phone, email: b.email,
			image: [abs(src(S().home.hero).split('?')[0]), abs(src(S().home.aboutImg))], priceRange: b.price, servesCuisine: b.cuisine, foundingDate: b.since,
			address: { '@type': 'PostalAddress', streetAddress: b.street, addressLocality: b.town, postalCode: b.postcode, addressCountry: 'GB' },
			geo: { '@type': 'GeoCoordinates', latitude: b.map.lat, longitude: b.map.lng }, hasMap: directions(),
			openingHoursSpecification: b.hours.map((h, i) => h[1] ? { '@type': 'OpeningHoursSpecification', dayOfWeek: 'https://schema.org/' + DAYS[i], opens: h[1], closes: h[2] } : null).filter(Boolean),
			areaServed: zones().map(z => ({ '@type': 'Place', name: z + ', ' + b.town })),
			aggregateRating: { '@type': 'AggregateRating', ratingValue: +b.google.rating, reviewCount: +String(b.google.count).replace(/\D/g, ''), bestRating: 5 },
			review: S().home.reviews.map(x => ({ '@type': 'Review', author: { '@type': 'Person', name: x.name }, reviewBody: x.text, reviewRating: { '@type': 'Rating', ratingValue: 5, bestRating: 5 } })),
			sameAs: [...Object.values(so), b.tripadvisor].filter(Boolean),
			acceptsReservations: false, hasMenu: { '@id': base + '#menu' },
			potentialAction: { '@type': 'OrderAction', target: { '@type': 'EntryPoint', urlTemplate: base + '#/menu', inLanguage: 'en-GB', actionPlatform: ['https://schema.org/DesktopWebPlatform', 'https://schema.org/MobileWebPlatform'] }, deliveryMethod: ['http://purl.org/goodrelations/v1#DeliveryModeOwnFleet', 'http://purl.org/goodrelations/v1#DeliveryModePickUp'] },
		};
		const menu = {
			'@type': 'Menu', '@id': base + '#menu', name: n + ' menu', inLanguage: 'en-GB',
			hasMenuSection: s.categories.map(([cid, label, d]) => ({ '@type': 'MenuSection', name: label, ...(d ? { description: d } : {}),
				hasMenuItem: s.items.filter(i => i.cat === cid).map(i => ({ '@type': 'MenuItem', name: i.name, description: i.desc, ...(i.img ? { image: abs(src(i.img)) } : {}), ...diet(i),
					offers: { '@type': 'Offer', price: (i.price / 100).toFixed(2), priceCurrency: 'GBP', availability: 'https://schema.org/' + (i.sold ? 'OutOfStock' : 'InStock') } })) })),
		};
		const graph = [restaurant, menu,
			{ '@type': 'WebSite', '@id': base + '#website', url: base, name: n, inLanguage: 'en-GB', publisher: { '@id': id } },
			{ '@type': 'WebPage', '@id': url + '#webpage', url, name: title, description: desc, inLanguage: 'en-GB', isPartOf: { '@id': base + '#website' }, about: { '@id': id }, primaryImageOfPage: image }];
		if (v !== 'home') graph.push({ '@type': 'BreadcrumbList', itemListElement: [{ '@type': 'ListItem', position: 1, name: 'Home', item: base }, { '@type': 'ListItem', position: 2, name: title.split(' | ')[0], item: url }] });
		if (v === 'home' || v === 'contact') graph.push({ '@type': 'FAQPage', mainEntity: allFaq().map(([q, a]) => ({ '@type': 'Question', name: q, acceptedAnswer: { '@type': 'Answer', text: a } })) });
		if (post) graph.push({ '@type': 'BlogPosting', headline: post.title, description: post.excerpt, image, datePublished: new Date(post.date).toISOString().slice(0, 10), author: { '@type': 'Organization', name: n }, publisher: { '@id': id }, mainEntityOfPage: url });
		let ld = document.getElementById('ld'); if (!ld) { ld = document.createElement('script'); ld.type = 'application/ld+json'; ld.id = 'ld'; document.head.appendChild(ld); }
		ld.textContent = JSON.stringify({ '@context': 'https://schema.org', '@graph': graph });
	};

	/* ---------- Header panels: social links (share icon) and the full-screen menu (burger) ----------
	   Same pattern as inkfire.co.uk: a share icon opens a panel of cards, one per channel, with a short line on
	   what you'll find there. Empty links are skipped, so the owner only fills in the channels they use. */
	const SOC = { instagram: ['Instagram', 'Specials, drops and behind the pass'], tiktok: ['TikTok', 'Short videos from the kitchen'], facebook: ['Facebook', 'Community news and events'] };
	const todayHours = () => { const h = (S().biz.hours || [])[(new Date().getDay() + 6) % 7]; return h && h[1] ? 'Open today ' + h[1] + '–' + h[2] : 'Closed today'; };
	const socCard = (href, ic, title, sub) => '<a class="socp__card" href="' + esc(href) + '" target="_blank" rel="noopener noreferrer" aria-label="' + esc(title) + ' (opens in a new tab)"><span class="socp__icon" aria-hidden="true">' + icon(ic) + '</span><span class="socp__copy"><strong>' + esc(title) + '</strong><span>' + esc(sub) + '</span></span><span class="socp__arrow" aria-hidden="true">↗</span></a>';
	const shareUrl = () => location.origin + location.pathname;
	const socialPanel = () => {
		const b = S().biz, n = S().brand.name, so = b.social || {};
		const cards = Object.entries(SOC).filter(([k]) => so[k]).map(([k, [l, sub]]) => socCard(so[k], k, l, sub));
		if (b.google) cards.push(socCard('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(n + ' ' + address()), 'google', 'Google reviews', b.google.rating + ' stars · ' + b.google.count + ' reviews'));
		if (b.tripadvisor) cards.push(socCard(b.tripadvisor, 'tripadvisor', 'Tripadvisor', b.ta ? b.ta.rating + ' rating · ' + b.ta.count + ' reviews' : 'Read our reviews'));
		const partners = Object.entries(PARTNERS).filter(([k]) => b.partners && b.partners[k]);
		return '<div class="socp__head"><div><p class="socp__eyebrow">' + esc(n) + ', elsewhere</p><h2 id="socTitle">Follow the kitchen</h2></div><button type="button" class="socp__close" data-action="close-social" aria-label="Close social links">' + icon('close') + '</button></div>' +
			'<p class="socp__intro">New dishes, specials and the odd giveaway land here first.</p>' +
			'<nav class="socp__grid" aria-label="' + esc(n) + ' social links">' + cards.join('') + '</nav>' +
			(partners.length ? '<div class="socp__also"><span>Also on</span>' + partners.map(([k, [l, c]]) => '<a class="partner" style="--pc:' + c + '" href="' + esc(b.partners[k]) + '" target="_blank" rel="noopener noreferrer"><i aria-hidden="true"></i>' + l + '</a>').join('') + '</div>' : '') +
			'<div class="socp__share"><span>Share ' + esc(n) + '</span><div><button type="button" class="socp__sbtn" data-action="share-native">' + icon('share') + '<span>Share</span></button><a class="socp__sbtn" href="https://wa.me/?text=' + encodeURIComponent(n + ' – ' + shareUrl()) + '" target="_blank" rel="noopener noreferrer">' + icon('whatsapp') + '<span>WhatsApp</span></a><button type="button" class="socp__sbtn" data-action="share-copy">' + icon('link') + '<span>Copy link</span></button></div></div>';
	};
	const navPanel = () => {
		const b = S().biz, view = (location.hash.split('/')[1] || '').split('?')[0] || 'home', so = b.social || {};
		const all = [['#/', 'Home', 'home'], ...links(), ['#/account', 'Your account', 'account']];
		const label = t => '<p class="navp__label" style="--i:' + t[1] + '"><span>' + t[0] + '</span></p>';
		return '<div class="navp__in">' +
			'<div class="navp__quick" style="--i:0"><a class="navp__qa navp__qa--primary" href="#/menu">' + icon('bag') + '<span>Order now</span></a>' +
			'<a class="navp__qa" href="' + telHref() + '">' + icon('phone') + '<span>Call us</span></a>' +
			'<a class="navp__qa" href="' + esc(directions()) + '" target="_blank" rel="noopener noreferrer">' + icon('pin') + '<span>Find us</span></a>' +
			'<button type="button" class="navp__qa" data-action="share-native">' + icon('share') + '<span>Share</span></button></div>' +
			label(['Explore', 1]) +
			'<nav class="navp__links" aria-label="Site"><ul>' + all.map(([h, l, v], i) => '<li style="--i:' + (i + 2) + '"><a href="' + h + '"' + (v === view ? ' aria-current="page"' : '') + '><span>' + l + '</span>' + icon('chev') + '</a></li>').join('') + '</ul></nav>' +
			'<div class="navp__card" style="--i:' + (all.length + 2) + '">' + label(['Visit or call', 0]) +
			'<dl class="navp__contact"><div><dt>Today</dt><dd class="navp__open">' + esc(todayHours().replace(/^Open today /, 'Open ')) + '</dd></div><div><dt>Call</dt><dd><a href="' + telHref() + '">' + esc(b.phone) + '</a></dd></div>' +
			'<div><dt>Address</dt><dd>' + esc(address()) + '</dd></div>' + (zones().length ? '<div><dt>Delivering to</dt><dd>' + esc(zones().join(', ')) + '</dd></div>' : '') + '</dl>' +
			'<div class="navp__soc">' + Object.keys(SOC).filter(k => so[k]).map(k => '<a href="' + esc(so[k]) + '" target="_blank" rel="noopener noreferrer" aria-label="' + SOC[k][0] + ' (opens in a new tab)">' + icon(k) + '</a>').join('') + '</div></div></div>';
	};
	const panelBtn = id => $(id === 'socPanel' ? '.nav__share' : '.nav__burger');
	const closePanels = (focus = false) => {
		const sp = $('#socPanel'), np = $('#navPanel'), b = document.body;
		if (sp && !sp.hidden) { sp.hidden = true; const t = panelBtn('socPanel'); t.setAttribute('aria-expanded', 'false'); t.setAttribute('aria-label', 'Open social links'); if (focus) t.focus({ preventScroll: true }); }
		if (np && b.classList.contains('nav-open')) {
			b.classList.remove('nav-open'); const t = panelBtn('navPanel'); t.setAttribute('aria-expanded', 'false'); t.setAttribute('aria-label', 'Open menu');
			setTimeout(() => { if (!b.classList.contains('nav-open')) np.hidden = true; }, reduce ? 0 : 420);
			if (focus) t.focus({ preventScroll: true }); requestAnimationFrame(navState);
		}
	};
	const openSocial = () => {
		const sp = $('#socPanel'); if (!sp.hidden) { closePanels(true); return; }
		closePanels(); sp.innerHTML = socialPanel(); sp.hidden = false;
		const t = panelBtn('socPanel'); t.setAttribute('aria-expanded', 'true'); t.setAttribute('aria-label', 'Close social links');
		const first = sp.querySelector('a[href]'); if (first) first.focus({ preventScroll: true });
	};
	const openNav = () => {
		const b = document.body, np = $('#navPanel'); if (b.classList.contains('nav-open')) { closePanels(true); return; }
		closePanels(); np.innerHTML = navPanel(); np.hidden = false;
		requestAnimationFrame(() => requestAnimationFrame(() => { b.classList.add('nav-open'); b.classList.remove('nav-on-brand'); }));
		const t = panelBtn('navPanel'); t.setAttribute('aria-expanded', 'true'); t.setAttribute('aria-label', 'Close menu');
		const first = np.querySelector('a'); if (first) setTimeout(() => first.focus({ preventScroll: true }), 60);
	};
	document.addEventListener('keydown', e => {
		const sp = $('#socPanel'), navOpen = document.body.classList.contains('nav-open');
		if (e.key === 'Escape' && (navOpen || (sp && !sp.hidden))) { e.preventDefault(); closePanels(true); return; }
		// Keep Tab inside the open menu: the burger (now a close button) plus the menu's links.
		if (e.key === 'Tab' && navOpen) {
			const items = [panelBtn('navPanel'), ...$$('#navPanel a, #navPanel button')], i = items.indexOf(document.activeElement);
			if (e.shiftKey && i <= 0) { e.preventDefault(); items[items.length - 1].focus(); } else if (!e.shiftKey && i === items.length - 1) { e.preventDefault(); items[0].focus(); }
		}
	});
	document.addEventListener('click', e => {
		const sp = $('#socPanel');
		if (sp && !sp.hidden && !e.target.closest('#socPanel, .nav__share')) closePanels();
		if (e.target.closest('#navPanel a[href^="#"]')) closePanels();
	});
	addEventListener('hashchange', () => closePanels());

	/* Header state: lifts into a pill once scrolled; flips to a light pill when it floats over a brand-coloured section. */
	let navTick = 0;
	const navState = () => {
		navTick = 0;
		const b = document.body; b.classList.toggle('is-scrolled', scrollY > 24);
		const nav = $('#nav'); if (!nav || !b.classList.contains('is-site')) return;
		const r = nav.getBoundingClientRect(), under = document.elementsFromPoint(innerWidth / 2, r.top + r.height / 2).find(e => !nav.contains(e));
		b.classList.toggle('nav-on-brand', !b.classList.contains('nav-open') && !!(under && under.closest('.hh, .hist, .sfoot')));
	};
	addEventListener('scroll', () => { if (!navTick) navTick = requestAnimationFrame(navState); }, { passive: true });
	/* Hero dish rotator: auto-advances every few seconds, pauses on hover, focus, editing, a hidden tab or reduced motion. */
	const HERO_MS = 5200; let heroT = 0, heroAt = 0;
	const heroGo = (i, user = false) => {
		const sl = $$('.hh__slide'); if (sl.length < 2) return;
		const n = sl.length, cur = sl.findIndex(x => x.classList.contains('is-on')); i = (i + n) % n; if (i === cur) return;
		const dir = user && i < cur ? -1 : 1, stage = $('.hh__stage'); stage.style.setProperty('--dir', dir);
		sl.forEach((x, k) => { const on = k === i; x.classList.toggle('is-on', on); x.classList.toggle('is-out', k === cur); x.setAttribute('aria-hidden', String(!on)); const st = x.querySelector('.sticker'); if (st) st.tabIndex = on ? 0 : -1; });
		$$('.hh__w').forEach((x, k) => { x.classList.toggle('is-on', k === i); x.classList.toggle('is-out', k === cur); });
		$$('.hh__thumb').forEach((x, k) => x.setAttribute('aria-selected', String(k === i)));
		heroAt = performance.now();
	};
	const heroPaused = () => { const hh = $('.hh'); return !hh || reduce || still() || document.hidden || editing() || hh.matches(':hover') || hh.contains(document.activeElement) && document.activeElement !== document.body || document.body.classList.contains('nav-open'); };
	if (!reduce) heroT = setInterval(() => { const th = $('.hh__thumbs'); if (!th) return; const p = heroPaused(); th.classList.toggle('is-paused', p); if (p) { heroAt += 250; return; } if (performance.now() - heroAt >= HERO_MS) { const sl = $$('.hh__slide'); heroGo(sl.findIndex(x => x.classList.contains('is-on')) + 1); } }, 250);
	document.addEventListener('keydown', e => { if (!e.target.closest || !e.target.closest('.hh__thumbs')) return; if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return; e.preventDefault(); const t = $$('.hh__thumb'), i = t.indexOf(e.target) + (e.key === 'ArrowRight' ? 1 : -1), j = (i + t.length) % t.length; heroGo(j, true); t[j].focus(); });
	/* Swipe the hero dishes on touch screens */
	let swX = 0, swY = 0;
	document.addEventListener('touchstart', e => { const st = e.target.closest && e.target.closest('.hh__stage'); swX = st ? e.touches[0].clientX : 0; swY = st ? e.touches[0].clientY : 0; }, { passive: true });
	document.addEventListener('touchend', e => { if (!swX) return; const dx = e.changedTouches[0].clientX - swX, dy = e.changedTouches[0].clientY - swY; swX = 0; if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy) * 1.3) return; const sl = $$('.hh__slide'); heroGo(sl.findIndex(x => x.classList.contains('is-on')) + (dx < 0 ? 1 : -1), true); }, { passive: true });
	/* Rotate the hero review quotes. One timer for the page; it does nothing when the hero isn't showing. */
	if (!reduce) setInterval(() => { const q = $$('.hrev__q'); if (q.length < 2 || still() || document.hidden || editing() || $('.hrev')?.matches(':hover, :focus-within')) return; const i = q.findIndex(x => x.classList.contains('is-on')); q[i].classList.remove('is-on'); q[(i + 1) % q.length].classList.add('is-on'); }, 5200);
	const afterRender = () => {
		document.body.classList.toggle('is-still', still());
		lastKey = location.hash + state.preset;
		applyBrand();
		{ const hb = $('[data-action="toggle-hero"]'); if (hb) hb.setAttribute('aria-pressed', String(heroStyle() === 'photo')); }
		requestAnimationFrame(navState);
		seo();
		closePanels();
		heroAt = performance.now();
		fitWord();
		if (document.fonts) { const w = $('.hh__word'); if (w) document.fonts.load(getComputedStyle(w).fontStyle + ' ' + getComputedStyle(w).fontWeight + ' 100px ' + getComputedStyle(w).fontFamily, w.textContent).then(fitWord); }
		const on = editing();
		$$('[data-edit]').forEach(el => { if (on) { el.setAttribute('contenteditable', 'plaintext-only'); el.setAttribute('spellcheck', 'true'); } else el.removeAttribute('contenteditable'); });
		const ln = $('.legal__nav'), cur = ln && $('[aria-current="page"]', ln); if (cur && ln.scrollWidth > ln.clientWidth) ln.scrollLeft = cur.offsetLeft - 20;
		const r = $('#reels');
		if (r && !reduce && 'IntersectionObserver' in window) {
			const io = new IntersectionObserver(es => es.forEach(e => e.target.classList.toggle('is-live', e.isIntersecting)), { threshold: 0.6 });
			$$('.reel', r).forEach(x => io.observe(x));
		}
	};
	const setEditing = on => {
		document.body.classList.toggle('is-editing', on);
		$('#editBar').hidden = !on;
		$('[data-action="toggle-edit"]').setAttribute('aria-pressed', on);
		afterRender();
		if (on) toast('Click any words or photo to change them');
	};
	document.addEventListener('input', e => {
		const el = e.target.closest && e.target.closest('[data-edit]');
		if (!el || !editing()) return;
		const path = el.dataset.edit;
		set(path, el.textContent);
		if (path === 'home.word') fitWord();
		if (path === 'home.marquee') $$('.marquee__track span').forEach((s, i) => { if (i) s.textContent = el.textContent; });
		save();
	});
	document.addEventListener('keydown', e => { if (editing() && e.key === 'Enter' && e.target.closest && e.target.closest('[data-edit]') && !e.target.closest('p, blockquote')) { e.preventDefault(); e.target.blur(); } });
	// While editing, a click on editable words edits them instead of following the link or opening the dish.
	document.addEventListener('click', e => { if (editing() && e.target.closest('[data-edit]')) { e.preventDefault(); e.stopPropagation(); } }, true);

	const picker = Object.assign(document.createElement('input'), { type: 'file', accept: 'image/*', hidden: true });
	picker.setAttribute('aria-label', 'Choose a photo');
	// Pop-ups start empty, so they carry a plain name; once their title is drawn they point at it instead (no broken id references).
	new MutationObserver(() => document.querySelectorAll('[data-title]').forEach(el => { const t = document.getElementById(el.dataset.title); if (t && el.contains(t)) el.setAttribute('aria-labelledby', t.id); else el.removeAttribute('aria-labelledby'); })).observe(document.body, { childList: true, subtree: true });
	document.body.appendChild(picker);
	let pickTarget = null;
	const shrink = (file, max = 1400) => new Promise((res, rej) => {
		const im = new Image();
		im.onload = () => { const k = Math.min(1, max / Math.max(im.width, im.height)); const c = document.createElement('canvas'); c.width = Math.round(im.width * k); c.height = Math.round(im.height * k); c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(im.src); res({ url: c.toDataURL(file.type === 'image/png' ? 'image/png' : 'image/jpeg', 0.8), canvas: c }); };
		im.onerror = rej; im.src = URL.createObjectURL(file);
	});
	picker.addEventListener('change', async () => {
		const f = picker.files[0]; picker.value = '';
		if (!f || !pickTarget) return;
		const t = pickTarget; pickTarget = null;
		const { url, canvas } = await shrink(f, t.logo ? 480 : 1400);
		if (t.logo) { S().brand.logo = url; state.logoCanvas = canvas; paintBrand(); } else set(t.path, url);
		save(); ctx.render(); toast(t.logo ? 'Logo added' : 'Photo replaced');
	});

	/* ---------- Owner tools: brand sheet ---------- */
	const brandEl = $('#brandDrawer'), bizEl = $('#bizDrawer');
	const paintBrand = () => {
		const b = S().brand, r = roles(b);
		brandEl.innerHTML = '<div class="drawer__panel drawer__panel--owner"><div class="drawer__head"><div><p class="owner-kicker">Takeaway OS · Brand sheet</p><h2 id="brandTitle">Your brand</h2></div><button type="button" class="drawer__close" data-action="close-owner" aria-label="Close">' + icon('close') + '</button></div><div class="drawer__scroll owner">' +
			'<section class="own"><h3>Logo</h3><div class="logo-row"><span class="logo-prev">' + (b.logo ? '<img src="' + esc(b.logo) + '" alt="Your logo">' : esc(b.name.slice(0, 1))) + '</span><div class="logo-btns"><button type="button" class="btn btn--soft" data-action="upload-logo">' + (b.logo ? 'Change logo' : 'Upload logo') + '</button>' + (b.logo ? '<button type="button" class="btn btn--soft" data-action="logo-colours">Use logo colours</button><button type="button" class="link" data-action="remove-logo">Remove</button>' : '') + '</div></div><p class="own__hint">PNG or SVG with a transparent background works best.</p></section>' +
			'<section class="own"><label class="own__lbl" for="bName">Business name</label><input class="own__in" id="bName" data-brand="name" value="' + esc(b.name) + '"></section>' +
			'<section class="own"><h3>Colours</h3><div class="swatch-in"><input type="color" data-brand="brand" value="' + esc(b.brand) + '" aria-label="Main colour"><div><b>Main colour</b><span>Buttons, links and anything you can tap</span></div><input class="own__hex" data-brand="brand" value="' + esc(b.brand) + '" aria-label="Main colour hex"></div>' +
			'<div class="swatch-in"><input type="color" data-brand="pop" value="' + esc(b.pop) + '" aria-label="Highlight colour"><div><b>Highlight colour</b><span>Stickers, offers and the scrolling banner</span></div><input class="own__hex" data-brand="pop" value="' + esc(b.pop) + '" aria-label="Highlight colour hex"></div></section>' +
			'<section class="own"><h3>Page mood</h3><div class="mood">' + Object.entries(MOODS).map(([k, m]) => '<button type="button" data-action="brand-mood" data-mood="' + k + '" aria-pressed="' + (b.mood === k) + '"><i style="background:' + m.surface + ';border-color:' + m.line + '"><em style="background:' + m.text + '"></em></i>' + m.label + '</button>').join('') + '</div></section>' +
			'<section class="own"><h3>Headline style</h3><div class="fonts">' + Object.entries(FONTS).map(([k, f]) => '<button type="button" data-action="brand-font" data-font="' + k + '" aria-pressed="' + (b.font === k) + '"><span style="font-family:' + f.css.replace(/"/g, '&quot;') + ';font-weight:' + f.weight + ';text-transform:' + (f.upper ? 'uppercase' : 'none') + '">' + esc(b.name.split(' ')[0]) + '</span><small>' + f.label + '</small></button>').join('') + '</div></section>' +
			'<section class="own"><h3>Where your colours go</h3><p class="own__hint">Each colour has a job. If a combination would be hard to read, we adjust the shade automatically.</p><ul class="roles">' +
			r.list.map(([job, bg, fg, cr, adj, sample], i) => '<li><span class="roles__sample" style="' + (i === 1 || i === 3 ? 'background:' + fg + ';color:' + bg : 'background:' + bg + ';color:' + fg) + '">' + sample + '</span><span class="roles__job">' + job + '</span><span class="roles__cr ' + (cr >= 4.5 ? 'ok' : cr >= 3 ? 'mid' : 'bad') + '">' + cr.toFixed(1) + ':1</span>' + (adj ? '<span class="roles__adj">Shade adjusted</span>' : '') + '</li>').join('') + '</ul></section>' +
			'<p class="own__note">' + icon('shield') + 'Layout, spacing and shapes are designed by Inkfire for your type of takeaway, so the site always looks finished whatever you change here.</p>' +
			'<button type="button" class="link own__reset" data-action="reset-demo">Reset demo content</button></div></div>';
	};
	const onBrandInput = e => {
		const k = e.target.dataset.brand; if (!k) return;
		let v = e.target.value.trim();
		if (k !== 'name') { if (!/^#?[0-9a-f]{6}$/i.test(v)) return; if (v[0] !== '#') v = '#' + v; }
		S().brand[k] = v;
		if (k === 'name') { syncNames(); $('.brand__name').textContent = v; }
		save(); applyBrand();
		clearTimeout(onBrandInput.t); onBrandInput.t = setTimeout(() => { const f = document.activeElement; const id = f && f.id; const isHex = f && f.classList.contains('own__hex'); paintBrand(); ctx.render(); if (id) { const n = $('#' + id); if (n) { n.focus(); n.setSelectionRange && n.setSelectionRange(n.value.length, n.value.length); } } else if (isHex) { /* keep */ } }, k === 'name' ? 500 : 120);
	};
	brandEl.addEventListener('input', onBrandInput);
	brandEl.addEventListener('change', onBrandInput);
	const logoColours = () => {
		const c = state.logoCanvas; if (!c) { toast('Upload the logo again to read its colours'); return; }
		const s = 40, t = document.createElement('canvas'); t.width = t.height = s; const g = t.getContext('2d'); g.drawImage(c, 0, 0, s, s);
		const d = g.getImageData(0, 0, s, s).data, buckets = {};
		for (let i = 0; i < d.length; i += 4) {
			if (d[i + 3] < 128) continue;
			const r = d[i], gg = d[i + 1], b = d[i + 2], mx = Math.max(r, gg, b), mn = Math.min(r, gg, b);
			if (mx - mn < 40 || mx < 40) continue; // skip greys, black and white
			const key = [r, gg, b].map(v => v >> 5).join();
			const bk = buckets[key] || (buckets[key] = { n: 0, r: 0, g: 0, b: 0 }); bk.n++; bk.r += r; bk.g += gg; bk.b += b;
		}
		const list = Object.values(buckets).sort((a, b) => b.n - a.n).map(x => toHex([x.r / x.n, x.g / x.n, x.b / x.n]));
		if (!list.length) { toast('Your logo is black and white, so pick colours by hand'); return; }
		S().brand.brand = list[0];
		const second = list.find(h => ratio(h, list[0]) > 1.6) || mix(list[0], '#ffd23f', 0.6);
		S().brand.pop = second; save(); paintBrand(); ctx.render(); toast('Colours taken from your logo');
	};

	/* ---------- Owner tools: business details (CRM data) ---------- */
	const paintBiz = () => {
		const b = S().biz;
		const f = (k, l, type = 'text', v = b[k]) => '<div class="field"><input id="bz-' + k + '" data-biz="' + k + '" type="' + type + '" placeholder=" " value="' + esc(v || '') + '"><label for="bz-' + k + '">' + l + '</label></div>';
		bizEl.innerHTML = '<div class="drawer__panel drawer__panel--owner"><div class="drawer__head"><div><p class="owner-kicker">Takeaway OS · Business details</p><h2 id="bizTitle">Shop details</h2></div><button type="button" class="drawer__close" data-action="close-owner" aria-label="Close">' + icon('close') + '</button></div><div class="drawer__scroll owner">' +
			'<section class="own"><h3>Address and contact</h3><div class="fields">' + f('street', 'Street') + f('town', 'Town') + f('postcode', 'Postcode') + f('phone', 'Phone', 'tel') + '<div class="full">' + f('email', 'Email', 'email') + '</div></div></section>' +
			'<section class="own"><h3>Opening hours</h3><div class="hrs">' + b.hours.map((h, i) => '<div class="hrs__row"><span>' + h[0] + '</span><input type="time" data-hour="' + i + '.1" value="' + esc(h[1]) + '" aria-label="' + h[0] + ' opens"' + (h[1] ? '' : ' disabled') + '><input type="time" data-hour="' + i + '.2" value="' + esc(h[2]) + '" aria-label="' + h[0] + ' closes"' + (h[1] ? '' : ' disabled') + '><button type="button" class="switch" role="switch" aria-checked="' + !!h[1] + '" aria-label="Open on ' + h[0] + '" data-action="day-open" data-i="' + i + '"></button></div>').join('') + '</div></section>' +
			'<section class="own"><h3>Delivery areas</h3><div class="field"><input id="bz-zones" data-biz="zones" placeholder=" " value="' + esc(b.zones) + '"><label for="bz-zones">Postcode areas, separated by commas</label></div><p class="own__hint">The postcode checker on your homepage uses this list.</p></section>' +
			'<section class="own"><h3>Social and reviews</h3><div class="fields">' + f('social.instagram', 'Instagram link', 'url', b.social.instagram) + f('social.tiktok', 'TikTok link', 'url', b.social.tiktok) + f('social.facebook', 'Facebook link', 'url', b.social.facebook) + f('tripadvisor', 'Tripadvisor link', 'url') + f('google.rating', 'Google rating', 'text', b.google.rating) + f('google.count', 'Google reviews', 'text', b.google.count) + f('ta.rating', 'Tripadvisor rating', 'text', b.ta.rating) + f('hygiene', 'Food hygiene rating', 'text') + '</div></section>' +
			(c => '<section class="own"><h3>Company details</h3><p class="own__hint">Shown in the footer. UK law asks limited companies to show these on their website.</p><div class="fields">' + f('company.legal', 'Registered company name', 'text', c.legal) + f('company.no', 'Company number', 'text', c.no) + f('company.vat', 'VAT number', 'text', c.vat) + f('company.office', 'Registered office', 'text', c.office) + '</div></section>')(company()) +
			'<section class="own"><h3>At the shop</h3><div class="field"><input id="bz-facilities" data-biz="facilities" placeholder=" " value="' + esc(facilities().join(', ')) + '"><label for="bz-facilities">Facilities, separated by commas</label></div><p class="own__hint">For example step-free access, parking, Wi-Fi or dog friendly.</p></section>' +
			'<section class="own"><h3>Apps and delivery partners</h3><p class="own__hint">Leave a link empty to hide it.</p><div class="fields">' + f('apps.ios', 'App Store link', 'url', (b.apps || {}).ios) + f('apps.android', 'Google Play link', 'url', (b.apps || {}).android) + f('partners.deliveroo', 'Deliveroo link', 'url', (b.partners || {}).deliveroo) + f('partners.justeat', 'Just Eat link', 'url', (b.partners || {}).justeat) + f('partners.ubereats', 'Uber Eats link', 'url', (b.partners || {}).ubereats) + '</div></section>' +
			'<section class="own"><div class="toggle-row"><span class="toggle-row__text"><b>Journal</b><small>Show a blog for news, recipes and offers</small></span><button type="button" class="switch" role="switch" aria-checked="' + !!b.blog + '" aria-label="Show journal" data-action="biz-blog"></button></div></section>' +
			'</div></div>';
	};
	bizEl.addEventListener('input', e => {
		const k = e.target.dataset.biz, hr = e.target.dataset.hour;
		if (k) set('biz.' + k, e.target.value);
		else if (hr) { const [i, j] = hr.split('.'); S().biz.hours[+i][+j] = e.target.value; }
		else return;
		save(); clearTimeout(bizEl.t); bizEl.t = setTimeout(() => ctx.render(), 300);
	});

	/* ---------- Actions and forms ---------- */
	const onAction = (act, a) => {
		switch (act) {
			case 'pc-mode': ctx.setMode(a.dataset.mode); state.pc = null; ctx.render(); { const n = $('[data-action="pc-mode"][data-mode="' + a.dataset.mode + '"]'); if (n) n.focus(); } return true;
			case 'go-collect': ctx.setMode('collection'); location.hash = '#/menu'; return true;
			case 'still': { const on = !still(); localStorage.setItem('tsu-still', on ? '1' : '0'); document.body.classList.toggle('is-still', on); $$('[data-action="still"]').forEach(button => button.setAttribute('aria-pressed', on)); break; }
			case 'toggle-hero': localStorage.setItem('tsu-hero-' + state.preset, heroStyle() === 'photo' ? defaultHeroStyle() : 'photo'); if (location.hash && location.hash !== '#/' ) location.hash = '#/'; ctx.render(); scrollTo(0, 0); return true;
			case 'promo-close': sessionStorage.setItem('tsu-promo-x-' + state.preset, '1'); paintPromo(''); return true;
			case 'promo-copy': { const code = (S().promo || {}).code || ''; (navigator.clipboard ? navigator.clipboard.writeText(code) : Promise.reject()).then(() => toast('Code ' + code + ' copied'), () => toast('Your code is ' + code)); return true; }
			case 'hero-go': heroGo(+a.dataset.i, true); return true;
			case 'jump': { const t = document.getElementById(a.dataset.to); if (t) t.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' }); return true; }
			case 'reels': { const r = $('#reels'); r.scrollBy({ left: r.clientWidth * 0.7 * +a.dataset.dir, behavior: reduce ? 'auto' : 'smooth' }); return true; }
			case 'review-scroll': {
				const track = $('#reviews'), dir = Number(a.dataset.dir);
				const max = track.scrollWidth - track.clientWidth;
				const step = track.firstElementChild.getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap);
				let left = track.scrollLeft + dir * step;
				if (dir > 0 && track.scrollLeft >= max - 2) left = 0;
				if (dir < 0 && track.scrollLeft <= 2) left = max;
				track.scrollTo({ left, behavior: reduce ? 'auto' : 'smooth' });
				return true;
			}
			case 'contact-again': state.contactSent = null; ctx.render(); $('#cName')?.focus(); return true;
			case 'toggle-edit': setEditing(!editing()); return true;
			case 'swap-img': pickTarget = { path: a.dataset.path }; picker.click(); return true;
			case 'open-brand': paintBrand(); if (bizEl.open) bizEl.close(); brandEl.showModal(); return true;
			case 'open-biz': paintBiz(); if (brandEl.open) brandEl.close(); bizEl.showModal(); return true;
			case 'close-owner': a.closest('dialog').close(); return true;
			case 'upload-logo': pickTarget = { logo: true }; picker.click(); return true;
			case 'remove-logo': S().brand.logo = null; state.logoCanvas = null; save(); paintBrand(); ctx.render(); return true;
			case 'logo-colours': logoColours(); return true;
			case 'brand-mood': S().brand.mood = a.dataset.mood; save(); paintBrand(); ctx.render(); return true;
			case 'brand-font': S().brand.font = a.dataset.font; save(); paintBrand(); ctx.render(); return true;
			case 'day-open': { const h = S().biz.hours[+a.dataset.i]; if (h[1]) { h[1] = ''; h[2] = ''; } else { h[1] = '17:00'; h[2] = '22:00'; } save(); paintBiz(); ctx.render(); return true; }
			case 'biz-blog': S().biz.blog = !S().biz.blog; save(); paintBiz(); ctx.render(); return true;
			case 'reset-demo': state.site[state.preset] = clone(window.TS_CONTENT[state.preset]); syncNames(); save(); paintBrand(); ctx.render(); toast('Demo content reset'); return true;
			case 'open-nav': openNav(); return true;
			case 'toggle-social': openSocial(); return true;
			case 'close-social': closePanels(true); return true;
			case 'share-native': { const d = { title: S().brand.name, text: S().brand.name + ' – order direct', url: shareUrl() }; if (navigator.share) navigator.share(d).catch(() => {}); else navigator.clipboard.writeText(d.url).then(() => toast('Link copied')); return true; }
			case 'share-copy': navigator.clipboard.writeText(shareUrl()).then(() => toast('Link copied'), () => toast('Copy the address from your browser bar')); return true;
		}
		return false;
	};
	const onSubmit = (form, e) => {
		if (form === 'kbook') {
			const f = new FormData(e.target), d = new Date(f.get('date') + 'T12:00');
			const when = isNaN(d) ? '' : d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
			const msg = 'Thanks. Your table for ' + f.get('guests') + ' on ' + when + ' at ' + f.get('time') + ' is requested. We’ll text you to confirm.';
			const out = e.target.parentElement.querySelector('.kbook__done'); if (out) out.textContent = msg;
			toast('Table request sent');
			return true;
		}
		if (form === 'postcode') {
			const v = ($('#pcIn') || {}).value || '';
			state.pcValue = v;
			const pc = parsePostcode(v);
			if (!pc) state.pc = { kind: 'bad' };
			else {
				const { area, full, code } = pc;
				state.pc = { kind: zones().includes(area) ? 'ok' : 'no', area };
				if (state.pc.kind === 'ok') { ctx.setMode('delivery'); state.form = Object.assign(state.form || {}, { postcode: full ? area + ' ' + code.slice(-3) : '' }); }
			}
			ctx.render();
			($('.pc__res .sbtn') || $('#pcIn'))?.focus({ preventScroll: true });
			return true;
		}
		if (form === 'contact') {
			const f = new FormData(e.target), err = $('#cErr');
			const name = String(f.get('name') || '').trim(), email = String(f.get('email') || '').trim(), msg = String(f.get('msg') || '').trim();
			const fields = [['#cName', name, 'Please tell us your name.'], ['#cEmail', /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email), 'Please enter an email we can reply to.'], ['#cMsg', msg, 'Please add a message.']];
			e.target.querySelectorAll('[aria-invalid]').forEach(input => {
				input.removeAttribute('aria-invalid');
				input.removeAttribute('aria-describedby');
			});
			const problem = fields.find(([, valid]) => !valid);
			if (problem) {
				const [selector, , message] = problem;
				const input = $(selector);
				err.textContent = message;
				err.hidden = false;
				input.setAttribute('aria-invalid', 'true');
				input.setAttribute('aria-describedby', 'cErr');
				input.focus();
				return true;
			}
			state.contactSent = name.split(' ')[0];
			ctx.render();
			$('.contact__sent')?.focus();
			return true;
		}
		return false;
	};

	return {
		views: { home, about, contact, blog: r => blog(r.tab !== 'orders' ? r.tab : null), legal: r => legal(r.tab) },
		chrome, footer, afterRender, onAction, onSubmit, applyBrand, address, zones, parsePostcode,
	};
};
