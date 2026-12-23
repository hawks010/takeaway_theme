(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (/[?&]still\b/.test(location.search)) document.documentElement.classList.add('is-still');

  /* Hero: rotate takeaway types in place of "businesses" */
  const spin = $('[data-spin]');
  if (spin && !reduce) {
    const words = [['chippies', 'var(--aqua)'], ['curry houses', 'var(--orange)'], ['kebab shops', 'var(--lime)'], ['pizzerias', 'var(--aqua)'], ['chicken shops', 'var(--orange)'], ['burger joints', 'var(--lime)'], ['cafés', 'var(--aqua)'], ['food vans', 'var(--orange)'], ['businesses', 'var(--lime)']];
    let i = -1;
    setInterval(() => {
      if (document.hidden || spin.closest('.film-paused')) return;
      spin.classList.add('is-out');
      setTimeout(() => {
        i = (i + 1) % words.length;
        spin.textContent = words[i][0];
        spin.style.setProperty('--spin', words[i][1]);
        spin.classList.remove('is-out');
      }, 320);
    }, 2200);
  }

  /* Film: pause by default for reduced motion, toggle with the button */
  const film = $('.hero__film');
  const toggle = $('[data-film-toggle]');
  const setFilm = playing => {
    if (!film || !toggle) return;
    if (playing) film.play().catch(() => {}); else film.pause();
    toggle.setAttribute('aria-pressed', String(!playing));
    toggle.closest('.hero')?.classList.toggle('film-paused', !playing);
    toggle.innerHTML = `<svg class="ico"><use href="#i-${playing ? 'pause' : 'play'}"/></svg><span>${playing ? 'Pause' : 'Play'} motion</span>`;
  };
  setFilm(!reduce);
  if (toggle) toggle.addEventListener('click', () => setFilm(film.paused));

  /* Nav border once scrolled */
  const nav = $('.nav');
  const onScroll = () => nav.classList.toggle('is-scrolled', scrollY > 8);
  addEventListener('scroll', onScroll, { passive: true }); onScroll();

  /* Demo phone: delivery or collection, add to bag */
  $$('.phone__mode button').forEach(b => b.addEventListener('click', () => {
    $$('.phone__mode button').forEach(x => { x.classList.toggle('is-on', x === b); x.setAttribute('aria-pressed', String(x === b)); });
  }));
  let count = 0, total = 0;
  $$('[data-add]').forEach(b => b.addEventListener('click', () => {
    count += 1; total += Number(b.dataset.add);
    $('[data-bag-count]').textContent = count;
    $('[data-bag-total]').textContent = '£' + (total / 100).toFixed(2);
    b.classList.remove('is-pop'); void b.offsetWidth; b.classList.add('is-pop');
  }));

  /* Looks shelf */
  const LOOKS = [
    ["pub","The Fox & Lantern","Country pub","","#d9a441"],
    ["chippy","The Golden Haddock","Fish and chips","","#ffc93c"],
    ["hot-fold","Hot Fold","City dumpling bar","","#ffdc44"],
    ["korean","Bom Kitchen","Korean restaurant","","#9be0c1"],
    ["parlour","Papa Volpe’s","Family pizzeria","","#e0a800"],
    ["crispy-wok","The Crispy Wok","Market town Chinese takeaway","","#ffcd45"],
    ["neon","Glaze Bird","Premium bento","","#c6ff3d"],
    ["chicken","Coal & Cluck","Chicken shop","","#ff4d2e"],
    ["van","Kerbside Grill","Street food van","","#ff2e63"],
    ["pizza","Firebrick Pizza","Sourdough pizza","","#ffd8a8"],
    ["curry","Tamarind House","Curry house","","#e9a23b"],
    ["italian","Nonna Rosa","Italian trattoria","","#e8b04a"],
    ["burger","Stack & Sear","Smash burger","","#141414"],
    ["greek","Kyma Grill","Greek grill","","#f4c542"],
    ["cafe","Little Oak Café","Café and brunch","","#f2a683"],
    ["african","Mama Jollof Kitchen","West African kitchen","","#2bb673"],
    ["diner","Red Line Burgers","Burger joint","","#a5252c"],
    ["bubble","Sip Society","Drinks bar","","#bff3e0"],
    ["kebab","Ember Kebab House","Kebab house","","#ffe14d"],
    ["mixed","Late Plate","Mixed takeaway","","#ffd60a"]
  ];
  const GROUPS = [
    ["all","All designs",null],
    ["chinese","Chinese",["hot-fold","crispy-wok"]],
    ["korean","Korean",["korean"]],
    ["chippy","Fish and chips",["chippy"]],
    ["pub","Pub",["pub"]],
    ["pizza","Pizza and Italian",["parlour","pizza","italian"]],
    ["burger","Burgers",["burger","diner"]],
    ["chicken","Chicken",["chicken","neon"]],
    ["kebab","Kebab and grill",["kebab","greek"]],
    ["curry","Indian",["curry"]],
    ["cafe","Café and drinks",["cafe","bubble"]],
    ["van","Food van",["van"]],
    ["world","Mixed and world food",["mixed","african"]]
  ];
  const shotBase = '/wp-content/plugins/takeaway-showroom/sales/shots/';
  const lookShot = (key, size) => shotBase + '20261217/' + key + '-' + size + '.webp';
  const shelf = $('[data-shelf]');
  shelf.innerHTML = LOOKS.map(([k, name, kind, group, c]) =>
    `<a class="look" href="/demo/${k}/" data-key="${k}" style="--c:${c}">
      <div class="look__shot"><picture><source media="(min-width: 701px)" srcset="${lookShot(k, 'd')}" width="1200" height="675"><img src="${lookShot(k, 'm')}" alt="${name}, the ${kind.toLowerCase()} look" loading="lazy" width="390" height="780"></picture></div>
      <div class="look__name"><b>${name}</b><span>${kind}</span></div>
    </a>`).join('');

  const bar = $('[data-filters]');
  if (bar) bar.innerHTML = GROUPS.map(([id, label, keys]) =>
    `<button type="button" class="filter${id === 'all' ? ' is-on' : ''}" aria-pressed="${id === 'all'}" data-group="${id}">${label} <span class="filter__n">${keys ? keys.length : LOOKS.length}</span></button>`).join('');

  const choose = id => {
    const g = GROUPS.find(x => x[0] === id) || GROUPS[0];
    $$('.filter').forEach(f => { const on = f.dataset.group === g[0]; f.classList.toggle('is-on', on); f.setAttribute('aria-pressed', String(on)); });
    $$('.look', shelf).forEach(a => { a.hidden = !!g[2] && !g[2].includes(a.dataset.key); });
    shelf.scrollTo({ left: 0, behavior: reduce ? 'auto' : 'smooth' });
    const on = $('.filter.is-on');
    if (on && bar && bar.scrollWidth > bar.clientWidth) bar.scrollTo({ left: on.offsetLeft - 16, behavior: reduce ? 'auto' : 'smooth' });
  };
  $$('.filter').forEach(b => b.addEventListener('click', () => choose(b.dataset.group)));
  $$('.chip[data-filter]').forEach(c => c.addEventListener('click', () => choose(c.dataset.filter)));

  const groupFromUrl = new URLSearchParams(location.search).get('cuisine');
  if (groupFromUrl && GROUPS.some(([id]) => id === groupFromUrl)) choose(groupFromUrl);

  /* Delivery zone checker (demo zones) */
  const ZONES = [
    { name: 'Zone 1', prefixes: ['B13', 'B12'], fee: '£1.50', min: '£12' },
    { name: 'Zone 2', prefixes: ['B14', 'B11', 'B29'], fee: '£2.50', min: '£15' },
  ];
  const form = $('[data-zone]');
  if (form) form.addEventListener('submit', e => {
    e.preventDefault();
    const raw = form.pc.value.trim(), pc = raw.toUpperCase().replace(/\s+/g, ''), out = $('.zone__out', form);
    if (!pc) { out.textContent = 'Enter a postcode to check.'; out.className = 'zone__out is-no'; form.pc.focus(); return; }
    const z = ZONES.find(r => r.prefixes.some(p => pc.startsWith(p)));
    out.textContent = z ? `Sample result for ${raw.toUpperCase()}: ${z.fee} delivery, ${z.min} minimum.` : `Sample result: ${raw.toUpperCase()} is outside these example delivery areas. Try B13 9AA.`;
    out.className = 'zone__out ' + (z ? 'is-ok' : 'is-no');
  });

  /* Enquiry form ("Pick this look"): preselect from ?look=, show its phone shot, post to the showroom endpoint */
  const lead = $('[data-lead-form]');
  if (lead) {
    lead.noValidate = true;
    const sel = $('[data-pick-select]', lead);
    const prev = $('[data-pick-preview]'), pimg = $('[data-pick-img]'), pcap = $('[data-pick-cap]');
    const showPick = () => {
      const k = sel.value;
      if (!k || !prev) { if (prev) prev.hidden = true; return; }
      pimg.src = lookShot(k, 'm');
      pcap.textContent = sel.options[sel.selectedIndex].text;
      prev.hidden = false;
    };
    const requested = new URLSearchParams(location.search).get('look');
    const want = requested === 'chinese' ? 'crispy-wok' : requested;
    if (want && [...sel.options].some(o => o.value === want)) sel.value = want;
    sel.addEventListener('change', showPick);
    showPick();
    $$('.look').forEach(a => a.addEventListener('click', () => { sel.value = a.dataset.key; showPick(); }));

    const msg = $('[data-form-msg]', lead), btn = $('button[type="submit"]', lead);
    const clear = () => {
      $$('.field__err', lead).forEach(e => { e.textContent = ''; });
      $$('.is-bad', lead).forEach(e => e.classList.remove('is-bad'));
      $$('[aria-invalid]', lead).forEach(e => e.removeAttribute('aria-invalid'));
    };
    const fieldErr = (name, text) => {
      const el = $('#err-' + name, lead), input = lead.elements[name];
      if (el) el.textContent = text;
      if (input) { input.setAttribute('aria-invalid', 'true'); const f = input.closest('.field'); if (f) f.classList.add('is-bad'); }
    };
    lead.addEventListener('submit', async e => {
      e.preventDefault();
      clear();
      msg.className = 'pick__msg'; msg.textContent = '';
      const d = Object.fromEntries(new FormData(lead).entries());
      d.consent = lead.elements.consent.checked ? 1 : 0;
      const bad = {};
      if (!d.name.trim()) bad.name = 'Enter your name.';
      if (!d.business.trim()) bad.business = 'Enter your takeaway’s name.';
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email.trim())) bad.email = 'Enter an email address like name@example.co.uk.';
      if (lead.elements.budget?.required && !d.budget?.trim()) bad.budget = 'Enter your approximate project budget.';
      if (!d.consent) bad.consent = 'Tick the box so we can contact you about your site.';
      if (Object.keys(bad).length) {
        Object.entries(bad).forEach(([k, v]) => fieldErr(k, v));
        const first = lead.elements[Object.keys(bad)[0]]; if (first) first.focus();
        return;
      }
      const endpoint = lead.dataset.endpoint;
      if (!endpoint || endpoint.indexOf('__') === 0) {
        msg.className = 'pick__msg is-bad'; msg.textContent = 'This preview can’t send. The live site sends the form.';
        return;
      }
      btn.disabled = true; btn.textContent = 'Sending enquiry…';
      try {
        const r = await fetch(endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d), credentials: 'same-origin' });
        const res = await r.json().catch(() => ({}));
        if (r.ok) {
          lead.classList.add('is-sent');
          msg.className = 'pick__msg is-ok';
          msg.textContent = 'Thanks, ' + d.name.trim().split(' ')[0] + '. Inkfire has received your website enquiry. We’ll be in touch to talk through your requirements and costs.';
          msg.setAttribute('tabindex', '-1'); msg.focus();
          return;
        }
        const fields = res && res.data && res.data.fields;
        if (fields) {
          Object.entries(fields).forEach(([k, v]) => fieldErr(k, v));
          lead.elements[Object.keys(fields)[0]]?.focus();
        }
        msg.className = 'pick__msg is-bad';
        msg.textContent = (res && res.message) || 'Sorry, that didn’t send. Please try again.';
      } catch (err) {
        msg.className = 'pick__msg is-bad';
        msg.textContent = 'You seem to be offline. Check your connection and try again.';
      }
      btn.disabled = false; btn.textContent = 'Request my quote';
    });
  }
})();

/* 2026-12-09: fit LET'S COOK. to the full page width */
(function () {
  var s = document.querySelector('.spec__giant--final span');
  if (!s) return;
  function fit() {
    s.style.fontSize = '100px';
    var w = s.getBoundingClientRect().width, W = s.parentElement.clientWidth;
    if (w > 0) s.style.fontSize = (100 * W / w) + 'px';
  }
  fit();
  window.addEventListener('resize', fit);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
})();

/* 2026-12-09: designs card: the desktop-plus-phones group starts just under the link and fills the rest of the card */
(function () {
  function fit() {
    document.querySelectorAll('.tile--looks .fanx').forEach(function (f) {
      var t = f.closest('.tile--looks'), T = t.getBoundingClientRect(), l = t.querySelector('.tile__link').getBoundingClientRect();
      f.style.setProperty('--fan-top', Math.round(l.bottom - T.top + 22) + 'px');
    });
  }
  window.addEventListener('load', fit); window.addEventListener('resize', fit);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
  fit();
})();