(function () {
  'use strict';
  var cfg = window.TTOSDriver || {};
  var t = cfg.i18n || {};
  var list = document.getElementById('drv-list');
  var status = document.getElementById('drv-status');
  var tpl = document.getElementById('drv-card');
  var timer = null;
  var busy = false;

  function fmt(s, v) { return String(s || '').replace('%s', v); }
  function hhmm(ts) { return new Date(ts * 1000).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); }

  function request(url, opts) {
    opts = opts || {};
    opts.credentials = 'same-origin';
    opts.headers = Object.assign({ 'X-WP-Nonce': cfg.nonce, 'Accept': 'application/json' }, opts.headers || {});
    return fetch(url, opts).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (body) {
        if (!r.ok) { var e = new Error(body.message || r.statusText); e.status = r.status; throw e; }
        return body;
      });
    });
  }

  function stageText(stage) {
    if (stage === 'ttos-out') return t.out;
    if (stage === 'ttos-ready') return t.ready;
    return t.waiting;
  }

  function mapsUrl(address) {
    var q = encodeURIComponent(address);
    return /iPhone|iPad|iPod/.test(navigator.userAgent) ? 'https://maps.apple.com/?daddr=' + q : 'https://www.google.com/maps/dir/?api=1&destination=' + q;
  }

  function renderRun(body) {
    var orders = body.orders || [];
    var run = document.getElementById('drv-run');
    var route = document.getElementById('drv-route');
    var all = document.getElementById('drv-all');
    var cash = document.getElementById('drv-cash');
    var ready = orders.filter(function (o) { return o.stage === 'ttos-ready'; });
    route.hidden = !body.route;
    if (body.route) route.href = body.route;
    all.hidden = ready.length < 2;
    all.textContent = fmt(t.allOut, ready.length);
    all.onclick = function () {
      busy = true; all.disabled = true;
      ready.reduce(function (chain, o) {
        return chain.then(function () { return request(cfg.root + '/' + o.id, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'on_my_way' }) }); });
      }, Promise.resolve()).catch(function (e) { status.textContent = e.message || t.failed; })
        .then(function () { busy = false; all.disabled = false; load(); });
    };
    run.hidden = route.hidden && all.hidden;
    cash.hidden = !body.cash;
    cash.textContent = body.cash ? fmt(t.cashToday, body.cash) : '';
  }

  function render(orders) {
    list.textContent = '';
    if (!orders.length) {
      var p = document.createElement('p');
      p.className = 'drv-status';
      p.textContent = t.none;
      list.appendChild(p);
      return;
    }
    orders.forEach(function (o) {
      var node = tpl.content.firstElementChild.cloneNode(true);
      node.querySelector('.drv-id').textContent = (orders.length > 1 ? fmt(t.stop, orders.indexOf(o) + 1) + ' · ' : '') + fmt(t.order, o.id);
      node.querySelector('.drv-stage').textContent = stageText(o.stage);
      node.querySelector('.drv-eta').textContent = o.eta && o.eta.window ? fmt(t.arriving, hhmm(o.eta.window.from) + '–' + hhmm(o.eta.window.to)) : '';
      node.querySelector('.drv-name').textContent = o.first_name || '';
      node.querySelector('.drv-address').textContent = o.address || o.postcode || '';
      node.querySelector('.drv-notes').textContent = o.notes || '';
      var money = node.querySelector('.drv-money');
      money.textContent = o.paid ? t.paid + ' · ' + o.total : (o.pay === 'check' || o.pay === 'awaiting' ? fmt(t.checkPay, o.total) : fmt(t.cash, o.total));
      money.className = 'drv-money' + (o.paid ? '' : ' drv-collect');
      var nav = node.querySelector('.drv-nav');
      if (o.address || o.postcode) nav.href = mapsUrl(o.address || o.postcode); else nav.hidden = true;
      var call = node.querySelector('.drv-call');
      if (o.phone) call.href = 'tel:' + o.phone.replace(/[^0-9+]/g, ''); else call.hidden = true;
      var btn = node.querySelector('.drv-action');
      var action = o.stage === 'ttos-ready' ? 'on_my_way' : (o.stage === 'ttos-out' ? 'delivered' : '');
      if (!action) { btn.hidden = true; } else {
        btn.textContent = action === 'on_my_way' ? t.onMyWay : t.delivered;
        btn.addEventListener('click', function () { act(o.id, action, btn); });
      }
      node.querySelectorAll('[data-problem]').forEach(function (b) {
        b.addEventListener('click', function () {
          var text = b.getAttribute('data-problem') || window.prompt(t.problemAsk) || '';
          if (!text.trim()) return;
          problem(o.id, text.trim(), b);
        });
      });
      list.appendChild(node);
    });
  }

  function load() {
    if (busy) return;
    request(cfg.root).then(function (body) {
      render(body.orders || []);
      renderRun(body);
      status.textContent = fmt(t.updated, hhmm(body.time || Date.now() / 1000));
      list.setAttribute('aria-busy', 'false');
    }).catch(function (e) {
      if (e.status === 401 || e.status === 403) { window.location.reload(); return; }
      status.textContent = t.offline;
    });
  }

  function act(id, action, btn) {
    busy = true;
    btn.disabled = true;
    request(cfg.root + '/' + id, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: action }) })
      .then(function () { busy = false; load(); })
      .catch(function (e) { busy = false; btn.disabled = false; status.textContent = e.message || t.failed; load(); });
  }

  function problem(id, text, btn) {
    btn.disabled = true;
    request(cfg.root + '/' + id, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'problem', text: text }) })
      .then(function () { btn.disabled = false; status.textContent = t.problemSent; })
      .catch(function (e) { btn.disabled = false; status.textContent = e.message || t.failed; });
  }

  function schedule() { clearInterval(timer); timer = setInterval(load, 30000); }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) load(); });
  window.addEventListener('online', load);
  load();
  schedule();
})();
