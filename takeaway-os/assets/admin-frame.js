/* Takeaway OS frame for the older tool screens: drawer, theme, unsaved-changes bar,
   messages at the top, and back to the same section after saving. */
(function () {
  'use strict';
  var frame = document.querySelector('.ttos-frame');
  if (!frame) return;
  var main = frame.querySelector('.ttos-frame-main');
  var bar = frame.querySelector('.ttos-savebar');
  var alerts = frame.querySelector('.ttos-frame-alerts');
  var menu = frame.querySelector('.ttos-frame-menu');
  var side = frame.querySelector('.ttos-frame-side');
  var KEY = 'ttos-frame-return';

  // Same light/dark choice as the CRM.
  try { if (localStorage.getItem('ttos-manager-theme') === 'dark') frame.setAttribute('data-theme', 'dark'); } catch (e) { /* storage blocked */ }

  // Drawer on small screens.
  function setOpen(open) {
    frame.classList.toggle('is-open', open);
    if (menu) { menu.setAttribute('aria-expanded', open ? 'true' : 'false'); menu.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation'); }
    if (open && side) { var first = side.querySelector('a'); if (first) first.focus(); }
  }
  if (menu) menu.addEventListener('click', function () { setOpen(!frame.classList.contains('is-open')); });
  frame.addEventListener('click', function (e) { if (frame.classList.contains('is-open') && !side.contains(e.target) && !menu.contains(e.target)) setOpen(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && frame.classList.contains('is-open')) { setOpen(false); menu.focus(); } });

  // Messages the screen printed go to the top, where people look after saving.
  if (alerts && main) {
    Array.prototype.forEach.call(main.querySelectorAll('.ttos-notice'), function (n) {
      if (!n.closest('form') && !alerts.contains(n)) alerts.appendChild(n);
    });
  }

  // Unsaved changes: watch every settings form that has fields.
  function tracked(form) {
    if (!form || !main.contains(form)) return false;
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return false;
    if (form.matches('.ttos-inline-form, [data-no-savebar]')) return false;
    return !!form.querySelector('input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea');
  }
  function sectionName(form) {
    var card = form.closest('.ttos-card, section');
    var heading = (card && card.querySelector('h2, h3')) || form.querySelector('h2, h3');
    if (heading && heading.textContent.trim()) return heading.textContent.trim();
    var submit = form.querySelector('[type=submit]');
    return submit ? (submit.value || submit.textContent).trim() : '';
  }
  var forms = Array.prototype.filter.call(document.forms, tracked);
  var dirty = [];
  var last = null;
  var leaving = false;

  function showBar() {
    if (!bar) return;
    bar.hidden = dirty.length === 0;
    var label = bar.querySelector('p span');
    if (!label || !last) return;
    var name = sectionName(last);
    label.textContent = dirty.length > 1
      ? '· ' + dirty.length + ' sections changed. Save saves ' + (name || 'the last one') + '.'
      : (name ? '· ' + name : '');
  }
  function markDirty(e) {
    var form = e.target && e.target.form;
    if (!form || forms.indexOf(form) === -1 || e.target.type === 'submit') return;
    if (dirty.indexOf(form) === -1) dirty.push(form);
    last = form;
    showBar();
  }
  document.addEventListener('input', markDirty, true);
  document.addEventListener('change', markDirty, true);

  forms.forEach(function (form) {
    form.addEventListener('submit', function () {
      leaving = true;
      var top = form.getBoundingClientRect().top + window.scrollY;
      try { sessionStorage.setItem(KEY, JSON.stringify({ page: location.search, form: forms.indexOf(form), y: top })); } catch (e) { /* storage blocked */ }
    });
  });

  if (bar) {
    bar.querySelector('.ttos-savebar-save').addEventListener('click', function () {
      if (!last) return;
      var submit = last.querySelector('[type=submit]:not([formaction]):not([name=delete]), button:not([type=button])');
      if (typeof last.requestSubmit === 'function') last.requestSubmit(submit || undefined);
      else if (submit) submit.click(); else last.submit();
    });
    bar.querySelector('.ttos-savebar-discard').addEventListener('click', function () {
      if (dirty.length && !window.confirm('Discard your changes?')) return;
      dirty.forEach(function (form) { form.reset(); });
      dirty = []; last = null; showBar();
    });
  }
  window.addEventListener('beforeunload', function (e) {
    if (leaving || !dirty.length) return;
    e.preventDefault();
    e.returnValue = '';
  });
  // Links inside the frame (sidebar, Back) count as leaving: the browser asks first.
  document.addEventListener('submit', function (e) { if (forms.indexOf(e.target) === -1) leaving = true; }, true);

  // After a save, land back on the section that was saved.
  try {
    var back = JSON.parse(sessionStorage.getItem(KEY) || 'null');
    sessionStorage.removeItem(KEY);
    if (back && back.page.split('&')[0] === location.search.split('&')[0] && forms[back.form]) {
      var target = forms[back.form].closest('.ttos-card') || forms[back.form];
      var hasError = alerts && alerts.querySelector('.is-error, .ttos-notice-error');
      if (!hasError) {
        window.scrollTo(0, Math.max(0, target.getBoundingClientRect().top + window.scrollY - 110));
        target.classList.add('ttos-frame-flash');
      }
    }
  } catch (e) { /* storage blocked */ }
})();
