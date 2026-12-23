// Shared storefront markup is exported without WP forms, scripts, account data or URLs.
// Keep the simulator's own order form, editing state and in-memory basket on every render.
(() => {
  const {templates, pics, base} = window.TSRecipes;
  Object.assign(window.TS_CONTENT.diner.brand, {brand:'#a5252c', pop:'#811e27', mood:'cream'});
  const dishes = ['half','wings','burger','rice'];
  document.addEventListener('click', event => {
    const pick = event.target.closest('.grill-picks [data-pick]');
    if (!pick) return;
    const root = pick.closest('.grill-picks');
    root.querySelectorAll('[data-pick]').forEach(el => el.setAttribute('aria-pressed', String(el === pick)));
    root.querySelectorAll('.grill-picks__dish').forEach((el, i) => { el.hidden = i !== Number(pick.dataset.pick); });
  });
  window.TSRecipes.render = (app, state, view) => {
    const key = state.preset;
    const shop = state.site[key];
    const first = app.querySelector('.site > section:first-child');
    const form = first?.querySelector('form.pc');
    const custom = view === 'home' && form && templates[key] && !document.body.classList.contains('is-editing');
    document.body.classList.toggle('has-opening', !!custom);
    if (custom) {
      const template = document.createElement('template');
      template.innerHTML = templates[key];
      const opening = template.content.firstElementChild;
      opening.querySelector('[data-order-slot]').replaceWith(form);
      const hours = shop.biz.hours[(new Date().getDay()+6)%7];
      opening.querySelector('.opening__hours').textContent = hours[1] ? 'Open today '+hours[1]+'–'+hours[2] : 'Closed today, order ahead';
      for (const field of ['title','lede']) {
        const node = opening.querySelector('[data-edit="home.'+field+'"]');
        if (shop.home[field]) node.textContent = shop.home[field];
      }
      opening.querySelectorAll('.grill-picks__dish').forEach((el,i) => {
        el.dataset.action = 'item';
        el.dataset.id = dishes[i];
      });
      first.replaceWith(opening);
    }
    if (['diner','mixed','bubble'].includes(key)) {
      const dock = app.querySelector('.hh__order > .hh__dock');
      if (dock) app.querySelector('.hh__in').append(dock);
    }
    app.querySelector('.taster')?.closest('section')?.classList.add('sec--favourites-taster');
    if (key === 'korean') {
      const intro = app.querySelector('.kbook__in > h2 + p');
      if (intro) intro.textContent = 'Join us at 41 Call Lane, Leeds for sizzling stone bowls and charcoal-grilled galbi. Choose a date, time and party size to try a table request.';
    }
    app.querySelectorAll('img[src]').forEach(img => {
      const path = img.getAttribute('src').split('?')[0];
      if (!path.includes('/demo-assets/img/')) return;
      const replacement = pics[path.split('/').pop()];
      if (replacement) img.src = replacement;
    });
    if (key === 'kebab') {
      const detail = app.querySelector('.story__pol img');
      if (detail) detail.src = base+'img/ember/grill-story.webp';
    }
  };
})();
