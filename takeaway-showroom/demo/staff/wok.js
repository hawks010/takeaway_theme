// The release builder supplies only the reviewed public fields from each theme recipe.
for (const [key, fields] of Object.entries(window.TSWokRecipes)) {
  // The secondary page renderer treats relative image names as files in img/.
  if (fields.biz.shopImg) fields.biz.shopImg=new URL(fields.biz.shopImg,location.origin).href;
  const record=window.TS_CONTENT[key];
  Object.assign(record.home,fields.home);
  Object.assign(record.about,fields.about);
  record.faq=fields.faq;
  Object.assign(record.biz, fields.biz);
  Object.assign(window.TS_MENUS[key],fields.order);
}
window.TSWokSections = function(app,state,site,esc,money,item){
  const page=app.querySelector('.wok-concept');
  if(!page || page.querySelector('.fx-zones'))return;
  const key=state.preset;
  const {home:h,brand,biz,faq}=state.site[key];
  const menu=window.TS_MENUS[key];
  const areas=site.zones();
  const price='Delivery '+money(menu.fee)+' · Minimum '+money(menu.min);
  const dishes=menu.items.filter(i=>!h.popular.includes(i.id)&&i.id!=='feast').concat(h.popular.map(item).filter(Boolean)).slice(0,4);
  const stamps=state.stamps[key]||0;
  const art=dishes.map(i=>`<button type="button" data-action="item" data-id="${esc(i.id)}">
    <img alt="" loading="lazy" src="${esc(i.img)}"><strong>${esc(i.name)}</strong></button>`).join('');
  const quotes=h.reviews.map((r,n)=>`<figure class="review"><blockquote data-edit="home.reviews.${n}.text">${esc(r.text)}</blockquote><figcaption>${esc(r.name)} · Demo</figcaption></figure>`).join('');
  const ticker=page.querySelector('.ticker');
  const words=h.marquee.split('✦');
  if(ticker && words.length) ticker.querySelectorAll('span').forEach((el,i)=>el.textContent=words[i%words.length].trim());
  const kitchen=page.querySelector('.kitchen');
  kitchen.insertAdjacentHTML('afterend',`<section class="wk-feature sec--reels"><div class="wrap">
    <h2>From the kitchen</h2><div class="wk-dishes">${art}</div>
    <h2>${esc(h.reelsTitle)}</h2><p>${esc(h.reelsLede)}</p><div class="wk-quotes">${quotes}</div>
    </div></section>`);
  page.querySelector('.visit').insertAdjacentHTML('beforebegin',`<section class="wk-feature fx-stamps"><div class="wrap wk-columns">
    <div><p class="kicker">Rewards</p><h2>${esc(brand.name)} Club</h2><p>Earn a stamp with each completed order on your account. Collect ${menu.stampTarget} stamps for a ${money(menu.stampDiscount)} coupon on a future order.</p></div>
    <div><strong>${stamps} of ${menu.stampTarget} stamps</strong><div class="wk-stamps" aria-hidden="true">${Array.from({length:menu.stampTarget},(_,i)=>i<stamps?'●':'○').join('')}</div><a href="#/account/rewards" class="primary">See my rewards</a></div>
    </div></section>`);
  const visit=page.querySelector('.visit');
  if(!visit.querySelector('.visit-hours')){
    const hours=biz.hours.map(([day,start,end])=>`<div><dt>${esc(day)}</dt><dd>${start?esc(start+'–'+end):'Closed'}</dd></div>`).join('');
    visit.insertAdjacentHTML('beforeend',`<div class="visit-hours"><h3>Opening hours</h3><dl>${hours}</dl></div>`);
  }
  const town=key==='crispy-wok';
  if(town){
    const copy=visit.querySelector('.visit-copy');
    const link=copy.querySelector('a');
    copy.insertBefore(visit.querySelector('.visit-hours'),link);
    const address=[biz.street,biz.town,biz.postcode].join(', ');
    link.href='https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent(address);
    link.textContent='Get directions';
    link.target='_blank';
    link.rel='noopener';
    const {lat,lng}=biz.map;
    const map=new URL('https://www.openstreetmap.org/export/embed.html');
    map.search=new URLSearchParams({bbox:[lng-.012,lat-.006,lng+.012,lat+.006].join(','),layer:'mapnik',marker:[lat,lng].join(',')});
    visit.insertAdjacentHTML('beforeend',`<div class="visit-media">
      <figure><img width="1536" height="1024" loading="lazy" src="${esc(biz.shopImg)}" alt="Red shopfront with a gold ${esc(brand.name)} sign and hanging lanterns"><figcaption>Illustrative shopfront</figcaption></figure>
      <iframe title="Map of ${esc(address)}" loading="lazy" src="${esc(map.href)}"></iframe></div>`);
  }
  const times=`<dl class="cw-times">
    <div><dt>Delivery</dt><dd>${esc(menu.delivery.join('–'))} min</dd></div>
    <div><dt>Collection</dt><dd>${esc(menu.pickup.join('–'))} min</dd></div>
    </dl><p>Collect from ${esc(biz.street)}, ${esc(biz.town)}.</p>`;
  const questions=[
    ['Which areas do you deliver to?',areas.join(', ')+'. '+price+'.'],
    ['How long will my order take?', 'Allow '+menu.delivery.join('–')+' minutes for delivery or '+menu.pickup.join('–')+' minutes for collection.'],
    ...faq
  ].map(([q,a])=>`<details><summary>${esc(q)}</summary><p>${esc(a)}</p></details>`).join('');
  page.insertAdjacentHTML('beforeend',`<section class="wk-feature fx-zones"><div class="wrap wk-columns">
    <div><p class="kicker">${esc(biz.town)}</p><h2>Where we deliver</h2><p>${esc(areas.join(', '))} · ${esc(price)}</p>${times}</div>
    <form class="wk-check"><label for="wk-postcode">Check your delivery postcode</label><div><input id="wk-postcode" required maxlength="12" placeholder="${esc(biz.postcode)}" autocomplete="postal-code"><button type="submit" class="primary">Check</button></div><output aria-live="polite"></output><a class="cw-menu" href="#/menu">Browse the menu →</a></form></div></section>
    <section id="faq" class="wk-feature faq"><div class="wrap wk-columns"><div><p class="kicker">Good to know</p><h2>Questions, answered.</h2></div><div>${questions}</div></div></section>`);
  const form=page.querySelector('.wk-check');
  form.addEventListener('submit',event=>{
    event.preventDefault();
    event.stopPropagation();
    const pc=site.parsePostcode(form.querySelector('input').value);
    form.querySelector('output').textContent=!pc?.full?'Enter a full postcode.':areas.includes(pc.area)?'We deliver here. '+price+'.':'Outside our delivery area. Collection is available.';
  });
};
