/* Export the 17 storefront looks from the running prototype into the theme.
   Usage: node scripts/export-looks.mjs <prototype-dir> [prototype-url]
   Runs the real prototype in Chrome (Playwright) so the data and colour roles are exactly what it renders. */
import { chromium } from 'playwright';
import { mkdirSync, writeFileSync, cpSync, rmSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const proto = process.argv[2];
const url = process.argv[3] || 'http://localhost:8766/';
if (!proto) { console.error('Usage: node scripts/export-looks.mjs <prototype-dir> [url]'); process.exit(1); }
const out = join(dirname(fileURLToPath(import.meta.url)), '..', 'takeaway-theme', 'assets', 'looks');
mkdirSync(out, { recursive: true });

// Capture the context app.js hands to TSSite (it holds the merged menus).
const capture = () => {
	// Edge-case colours ride across the reload in window.name, because the prototype saves its own state on unload.
	if (window.name.startsWith('EDGE:')) { const all = JSON.parse(window.name.slice(5)); window.name = ''; localStorage.clear(); localStorage.setItem('tsu-site-v1', JSON.stringify(all)); localStorage.setItem('tsu-preset', 'burger'); localStorage.setItem('tsu-still', '1'); }
	let real;
	Object.defineProperty(window, 'TSSite', {
		configurable: true,
		get() { return real; },
		set(fn) { real = function (ctx) { window.__ctx = ctx; return fn.apply(this, arguments); }; },
	});
};

const EDGE = {
	'edge-yellow-cream': { brand: '#ffe14d', pop: '#141414', mood: 'cream' },
	'edge-black-dark': { brand: '#111111', pop: '#f4c542', mood: 'dark' },
	'edge-white-pop': { brand: '#ffffff', pop: '#ff4b2b', mood: 'pop' },
	'edge-pale-pop': { brand: '#fff8e1', pop: '#fff3a0', mood: 'pop' },
	'edge-green-pop': { brand: '#00ff00', pop: '#141414', mood: 'pop' },
	'edge-wine-dark': { brand: '#7b1e2b', pop: '#e8b04a', mood: 'dark' },
};

const b = await chromium.launch({ channel: 'chrome' });
const ctx = await b.newContext({ viewport: { width: 1280, height: 800 } });
await ctx.addInitScript(capture);
const pg = await ctx.newPage();
await pg.goto(url, { waitUntil: 'load' });
await pg.evaluate(() => localStorage.clear());

const readVars = () => {
	const s = document.body.style, o = {};
	for (let i = 0; i < s.length; i++) { const k = s[i]; if (k.startsWith('--') && !/^--(motif|strip)/.test(k)) o[k] = s.getPropertyValue(k).trim(); }
	return o;
};
const keys = await pg.evaluate(() => window.TS_PRESET_LIST.map(([k, l]) => [k, l]));
const fixtures = {};
for (const [k, label] of keys) {
	await pg.evaluate(k => { localStorage.clear(); localStorage.setItem('tsu-preset', k); localStorage.setItem('tsu-still', '1'); }, k);
	await pg.goto(url + '?r=' + k + '#/', { waitUntil: 'load' });
	await pg.waitForFunction(() => window.__ctx && document.body.style.getPropertyValue('--accent'));
	const data = await pg.evaluate(([k, label]) => {
		const c = JSON.parse(JSON.stringify(window.TS_CONTENT[k]));
		const m = JSON.parse(JSON.stringify(window.__ctx.presets[k]));
		const { brand, skin, ...site } = c;
		return {
			key: k, label, skin, brand, heroStyle: (c.home && c.home.heroStyle) || 'stage',
			glyphs: (window.TS_DOODLES || {})[k] || [], sketch: !!(window.TS_SKETCH || {})[k],
			skinVars: (window.TS_SKINS || {})[k] || {},
			flags: { sparks: document.body.classList.contains('has-sparks'), playful: document.body.classList.contains('is-playful'), heroInk: document.body.dataset.heroInk },
			site: (() => {
				// Content the prototype keeps in code (TS_STORY, FAC, company(), defaults) becomes editable site data.
				const FAC = {
		burger: ['Parking on the high street'], curry: ['Free parking behind the shop', 'Halal certified'], greek: ['Outdoor tables'], italian: ['Dog friendly', 'Outdoor tables'],
		pizza: ['Seats for 20', 'Tram stop nearby'], diner: ['Seats for 30', 'Kids menu'], chippy: ['Dog friendly', 'Eat on the harbour wall'], cafe: ['Free Wi-Fi', 'Dog friendly', 'Baby changing'],
		bubble: ['Free Wi-Fi', 'Seats for 12'], pub: ['Dog friendly', 'Beer garden', 'Free parking'], kebab: ['Open late', 'Halal certified'], mixed: ['Open late', 'Halal certified'],
		african: ['Halal certified', 'Seats for 10'], chicken: ['Halal certified', 'Open late'], van: ['Free parking on the square', 'Card only'], neon: ['Seats for 16', 'Free Wi-Fi', 'Open late'], chinese: ['Seats for 12']
	};
				const b = site.biz, scot = /^(AB|DD|DG|EH|FK|G|HS|IV|KA|KW|KY|ML|PA|PH|TD|ZE)\d/i.test((b.postcode || '').trim());
				if (b.facilities == null) { const extra = FAC[k] || []; b.facilities = ['Step-free access', extra.includes('Card only') ? null : 'Card, cash and contactless', 'Collection counter', ...extra].filter(Boolean); }
				if (b.company == null) {
					const n = brand.name.replace(/^The\s+/i, ''); let h = 7; for (const ch of n) h = (h * 31 + ch.charCodeAt(0)) >>> 0;
					b.company = { legal: n.replace(/[^\w &'.-]/g, '').trim() + ' Ltd', no: scot ? 'SC' + String(100000 + h % 899999) : String(10000000 + h % 89999999), vat: 'GB ' + String(100000000 + (h * 7) % 899999999).replace(/(\d{3})(\d{4})(\d{2})/, '$1 $2 $3'), office: b.street + ', ' + b.town + ' ' + b.postcode };
				}
				if (b.shopImg == null) b.shopImg = k + '-shop';
				site.home.popular = m.popular || [];
				if (site.home.heroStyle === 'bento' && !site.home.bentoSticker) site.home.bentoSticker = 'Fried twice';
				const st = (window.TS_STORY || {})[k] || {};
				site.story = { quote: st.quote || '', by: st.by || '', dish: st.dish || '', cap: st.cap || '', steps: st.steps || [] };
				site.menuPage = { lede: m.lede || '', area: m.area || '', hero: /^[\w-]+$/.test(m.hero || '') ? m.hero + '-cut' : (m.hero || '') };
				site.order = { fee: m.fee, min: m.min, pickup: m.pickup, delivery: m.delivery, stamp: m.stamp || 'order' };
				return site;
			})(),
			menu: { categories: m.categories, popular: m.popular || [], items: m.items, fee: m.fee, min: m.min, pickup: m.pickup, delivery: m.delivery, prefix: m.prefix, stamp: m.stamp },
		};
	}, [k, label]);
	data.vars = await pg.evaluate(readVars);
	fixtures[k] = { brand: data.brand, vars: data.vars };
	writeFileSync(join(out, k + '.json'), JSON.stringify(data, null, '\t'));
}
// Edge cases: same engine, unusual colours, applied to the burger record.
for (const [name, br] of Object.entries(EDGE)) {
	await pg.evaluate(br => {
		const all = JSON.parse(JSON.stringify(window.TS_CONTENT));
		Object.assign(all.burger.brand, br);
		window.name = 'EDGE:' + JSON.stringify(all);
	}, br);
	await pg.goto(url + '?r=burger&e=' + name + '#/', { waitUntil: 'load' });
	await pg.waitForFunction(() => document.body.style.getPropertyValue('--accent'));
	const brand = await pg.evaluate(() => JSON.parse(localStorage.getItem('tsu-site-v1')).burger.brand);
	fixtures[name] = { brand, vars: await pg.evaluate(readVars) };
}
writeFileSync(join(out, 'glyphs.json'), JSON.stringify(await pg.evaluate(() => window.TS_GLYPHS || {}), null, '\t'));
writeFileSync(join(out, 'roles-fixtures.json'), JSON.stringify(fixtures, null, '\t'));
await b.close();

rmSync(join(out, 'img'), { recursive: true, force: true });
cpSync(join(proto, 'img'), join(out, 'img'), { recursive: true, filter: s => !s.endsWith('.DS_Store') });
console.log(`looks: ${keys.length}, fixtures: ${Object.keys(fixtures).length}`);
