import React, { useEffect, useRef, useState } from 'react';
import { ArrowDown, ArrowLeft, ArrowRight, ArrowUp, ChevronDown, ImagePlus, Plus, Search, Trash2 } from 'lucide-react';
import { managerRequest, useManagerRead } from './wp-request.js';
import { changedKeys, classifyFailure, withParams } from './desk.js';
import { selectedMenuUpdates, selectAllMenuUpdates } from './menu-csv.js';

const allergens = [
  ['celery', 'Celery'], ['cereals-gluten', 'Gluten'], ['crustaceans', 'Crustaceans'], ['eggs', 'Eggs'], ['fish', 'Fish'],
  ['lupin', 'Lupin'], ['milk', 'Milk'], ['molluscs', 'Molluscs'], ['mustard', 'Mustard'], ['nuts', 'Nuts'],
  ['peanuts', 'Peanuts'], ['sesame', 'Sesame'], ['soya', 'Soya'], ['sulphites', 'Sulphites'],
];
const spice = [['', 'None'], ['1', 'Mild'], ['2', 'Medium'], ['3', 'Hot']];

function itemDraft(item) {
  const d = item.details ?? {};
  return {
    name: item.name, sort_order:d.sort_order??0, category_slug:d.category_slug??'', price: item.price, sale_price: d.sale_price ?? '', available: item.stock === 'instock',
    hidden: !item.published, description: d.description ?? '', category_ids: d.category_ids ?? [],
    image_id: d.image?.id ?? 0, allergens: d.allergens ?? [], option_groups: d.option_groups ?? [],
    limited_qty: d.limited_qty ?? '', spice: d.spice ?? '', badges: d.badges ?? '', cold: !!d.cold,
  };
}

export function pickImage(onPick) {
  const media = window.wp?.media;
  if (!media) return false;
  const frame = media({ title: 'Choose a photo', library: { type: 'image' }, multiple: false, button: { text: 'Use this photo' } });
  frame.on('select', () => {
    const chosen = frame.state().get('selection').first()?.toJSON();
    if (chosen) onPick({ id: chosen.id, url: chosen.sizes?.thumbnail?.url ?? chosen.url });
  });
  frame.open();
  return true;
}

function OptionGroups({ groups, onChange, currency }) {
  const update = (index, patch) => onChange(groups.map((group, i) => i === index ? { ...group, ...patch } : group));
  const updateOption = (index, optionIndex, patch) => update(index, {
    options: groups[index].options.map((option, i) => i === optionIndex ? { ...option, ...patch } : option),
  });
  return (
    <fieldset className="tm-menu-groups">
      <legend>Choices and extras</legend>
      <p className="tm-help">Use a single-choice group for sizes, and a multiple-choice group for extras and dips.</p>
      {groups.map((group, index) => (
        <div className="tm-menu-group" key={index}>
          <div className="tm-menu-group-head">
            <label>Group name<input value={group.name} maxLength={80} onChange={event => update(index, { name: event.target.value })} /></label>
            <label>Customers pick
              <select value={group.type} onChange={event => update(index, { type: event.target.value })}>
                <option value="single">One</option>
                <option value="multiple">Any number</option>
              </select>
            </label>
            <label className="tm-check"><input type="checkbox" checked={!!group.required} onChange={event => update(index, { required: event.target.checked })} /> Required</label>
            <button type="button" className="tm-button tm-icon" aria-label={'Remove group ' + (group.name || index + 1)}
              onClick={() => onChange(groups.filter((_, i) => i !== index))}><Trash2 size={16} aria-hidden="true" /></button>
          </div>
          <ul className="tm-menu-options">
            {group.options.map((option, optionIndex) => (
              <li key={optionIndex}>
                <label>Choice<input value={option.label} maxLength={80} onChange={event => updateOption(index, optionIndex, { label: event.target.value })} /></label>
                <label>Extra ({currency})<input value={option.price} inputMode="decimal" maxLength={10} onChange={event => updateOption(index, optionIndex, { price: event.target.value })} /></label>
                <label className="tm-check"><input type="checkbox" checked={!!option.sold_out} onChange={event => updateOption(index, optionIndex, { sold_out: event.target.checked })} /> Sold out</label>
                <button type="button" className="tm-button tm-icon" aria-label={'Remove ' + (option.label || 'choice')}
                  onClick={() => update(index, { options: group.options.filter((_, i) => i !== optionIndex) })}><Trash2 size={16} aria-hidden="true" /></button>
                <details style={{ flexBasis: '100%' }}>
                  <summary>Allergens for {option.label || 'this choice'} · {option.allergens?.length || 'Not supplied'}</summary>
                  <fieldset className="tm-menu-checks">
                    <legend>Choose all that apply</legend>
                    {allergens.map(([slug, name]) => {
                      const tags = option.allergens || [];
                      return <label key={slug} className="tm-check">
                        <input type="checkbox" checked={tags.includes(slug)} onChange={event => updateOption(index, optionIndex, {
                          allergens: event.target.checked ? [...tags, slug] : tags.filter(tag => tag !== slug),
                        })} /> {name}
                      </label>;
                    })}
                  </fieldset>
                </details>
              </li>
            ))}
          </ul>
          <button type="button" className="tm-button" onClick={() => update(index, { options: [...group.options, { label: '', price: '0', default: false, sold_out: false }] })}>
            <Plus size={16} aria-hidden="true" /> Add choice
          </button>
        </div>
      ))}
      <button type="button" className="tm-button" onClick={() => onChange([...groups, { name: '', type: 'multiple', required: false, min: 0, max: 99, options: [] }])}>
        <Plus size={16} aria-hidden="true" /> Add group
      </button>
    </fieldset>
  );
}

function MenuItem({ initial, config, currency, money, categories, position, onMove }) {
  const native=config.engine==='core';
  const [item, setItem] = useState(initial);
  const [draft, setDraft] = useState(() => itemDraft(initial));
  const [image, setImage] = useState(initial.details?.image ?? null);
  const [pending, setPending] = useState('');
  const [pauseMinutes,setPauseMinutes]=useState('30');
  const [notice, setNotice] = useState(null);
  const [conflict, setConflict] = useState(false);
  const request = useRef(null);
  const noticeId = 'tm-menu-notice-' + item.id;
  useEffect(() => () => request.current?.abort(), []);

  const saved = itemDraft(item);
  const changes = {};
  for (const key of changedKeys(saved, draft)) {
    if (key === 'available' && !item.availability_editable) continue;
    if ((key === 'price' || key === 'sale_price') && !item.price_editable) continue;
    if(native&&!['name','price','description','category_slug','sort_order','available','hidden','cold'].includes(key))continue;
    changes[key] = draft[key];
  }
  const change = (key, value) => { setDraft(previous => ({ ...previous, [key]: value })); if (!conflict) setNotice(null); };
  const toggleIn = (key, value) => change(key, draft[key].includes(value) ? draft[key].filter(v => v !== value) : [...draft[key], value]);

  async function update(reload = false, patch = changes) {
    if (request.current) return;
    const controller = new AbortController();
    request.current = controller;
    setPending(reload ? 'Loading saved item…' : 'Saving item…');
    setNotice(null);
    try {
      const endpoint = reload ? withParams(config.menuEndpoint, { id: item.id }) : config.menuEndpoint;
      const data = await managerRequest(endpoint, config.nonce, reload ? null : { id: item.id, revision: item.revision, ...patch }, controller);
      setItem(data.item);
      setDraft(itemDraft(data.item));
      setImage(data.item.details?.image ?? null);
      setConflict(false);
      setNotice({ message: reload ? 'Saved item loaded.' : 'Saved. The menu shows this now.' });
    } catch (error) {
      const kind = classifyFailure(error);
      if (kind === 'conflict') setConflict(true);
      setNotice({ error: true, field: error.field, message: kind === 'offline' ? 'Not saved. The connection dropped. Reload the saved item to check it.' : error.message });
    } finally {
      request.current = null;
      setPending('');
    }
  }

  const invalid = key => notice?.field === key ? { 'aria-invalid': true, 'aria-describedby': noticeId } : {};
  const stock = { instock: 'Available', outofstock: 'Sold out', onbackorder: 'On backorder' };
  return (
    <li>
      {item.published && item.editable && item.availability_editable && ['instock','outofstock'].includes(item.stock) &&
        <button type="button" className="tm-stock" role="switch" aria-label={(item.name || 'Item') + ': selling today'} aria-checked={saved.available}
          title={saved.available ? 'Selling. Switch off to mark it sold out for today.' : 'Sold out. Switch on to sell it again.'}
          disabled={!!pending || conflict || !!Object.keys(changes).length} onClick={()=>update(false,{available:!saved.available})}>
          {saved.available?'Selling':'Sold out'}<span/>
        </button>
      }
      {!item.published && item.editable &&
        <button type="button" className="tm-button tm-stock tm-show-item" disabled={!!pending || conflict || !!Object.keys(changes).length}
          onClick={()=>update(false,{hidden:false})}>Show on menu</button>}
      {notice?.error && <p className="tm-message tm-stock-error" role="alert">{notice.message}</p>}
      <details className="tm-menu-item">
        <summary>
          {image?.url ? <img className="tm-menu-thumb" src={image.url} alt="" width="40" height="40" /> : <span className="tm-menu-thumb" aria-hidden="true" />}
          <strong>{item.name || 'Untitled product'}</strong>
          <span>{item.current_price !== '' && money(item.current_price, currency)}</span>
          <span className="tm-tag tm-stock-label">{item.published ? stock[item.stock] || 'Check stock' : 'Hidden from menu'}</span>
          <span className="tm-menu-edit" aria-hidden="true">Edit <ChevronDown size={16}/></span>
        </summary>
        {item.editable ? (
          <form className="tm-menu-form" aria-label={'Edit ' + item.name} onSubmit={event => { event.preventDefault(); update(); }}>
        {native&&item.published&&item.timed_pause_enabled&&<div className="tm-actions"><label>Pause duration<select value={pauseMinutes} onChange={event=>setPauseMinutes(event.target.value)} disabled={!!pending||conflict}><option value="15">15 minutes</option><option value="30">30 minutes</option><option value="60">1 hour</option><option value="120">2 hours</option><option value="1440">24 hours</option></select></label><button type="button" className="tm-button" disabled={!!pending||conflict||!!Object.keys(changes).length} onClick={()=>update(false,{pause_minutes:Number(pauseMinutes)})}>Pause for this time</button></div>}
        {native&&item.published&&item.extras?.some(extra=>item.timed_pause_enabled||extra.resume_at)&&
          <fieldset className="tm-menu-fields"><legend>Extras on this dish</legend>
            {item.extras.filter(extra=>item.timed_pause_enabled||extra.resume_at).map(extra=>
              <div className="tm-actions" key={extra.id}>
                <span>{extra.name}{extra.resume_at&&' · Paused until '+new Date(extra.resume_at.replace(' ','T')+'Z').toLocaleString('en-GB')}</span>
                <button type="button" className="tm-button" disabled={!!pending||conflict||!!Object.keys(changes).length}
                  onClick={()=>update(false,{extra_id:extra.id,extra_resume:extra.resume_at,extra_minutes:extra.resume_at?0:Number(pauseMinutes)})}>
                  {extra.resume_at?'Resume '+extra.name:'Pause '+extra.name+' for '+pauseMinutes+' min'}
                </button>
              </div>)}
          </fieldset>}
        {native&&item.resume_at&&<small>Automatically resumes {new Date(item.resume_at.replace(' ','T')+'Z').toLocaleString('en-GB')}</small>}
            {native?<p className="tm-help">Recipe, allergens, VAT and individual extras are managed in <a href="#ingredients">Ingredients and recipes</a>.</p>:position.canMove ? <div className="tm-menu-move">
              <button type="button" className="tm-button" disabled={!!pending || position.first} onClick={() => onMove(-1)}><ArrowUp size={16} aria-hidden="true" /> Move up</button>
              <button type="button" className="tm-button" disabled={!!pending || position.last} onClick={() => onMove(1)}><ArrowDown size={16} aria-hidden="true" /> Move down</button>
            </div> : <p className="tm-help">Clear the search or filter to change the menu order.</p>}
            <fieldset className="tm-menu-fields" disabled={!!pending}>
              <legend>Item</legend>
              <label>Display name<input value={draft.name} required maxLength={200} {...invalid('name')} onChange={event => change('name', event.target.value)} /></label>
              {item.price_editable ? (
                <>
                  <label>Price ({currency})<input value={draft.price} inputMode="decimal" maxLength={32} {...invalid('price')} onChange={event => change('price', event.target.value)} /></label>
                  {!native&&<label>Sale price ({currency})<input value={draft.sale_price} inputMode="decimal" maxLength={32} placeholder="No sale" {...invalid('sale_price')} onChange={event => change('sale_price', event.target.value)} /></label>}
                </>
              ) : <p>This item has a scheduled sale. Edit its prices in the WooCommerce product editor.</p>}
              {item.availability_editable && (
                <label>Availability
                  <select value={draft.available ? 'available' : 'sold-out'} onChange={event => change('available', event.target.value === 'available')}>
                    <option value="available">Available</option>
                    <option value="sold-out">Sold out today</option>
                  </select>
                </label>
              )}
              {!native&&<><label>Number left<input value={draft.limited_qty} inputMode="numeric" maxLength={6} placeholder="No limit" {...invalid('limited_qty')} onChange={event => change('limited_qty', event.target.value.replace(/\D/g, ''))} /></label>
              <label>Spice<select value={draft.spice} onChange={event => change('spice', event.target.value)}>{spice.map(([v, l]) => <option key={v} value={v}>{l}</option>)}</select></label>
              {config.vatRegistered === '1' && <label>VAT<select value={draft.cold ? 'cold' : 'hot'} onChange={event => change('cold', event.target.value === 'cold')} aria-describedby={'tm-vat-help-' + initial.id}>
                <option value="hot">Hot food or any drink (20%)</option><option value="cold">Served cold (0%)</option></select>
                <small id={'tm-vat-help-' + initial.id} className="tm-help">Cold means sold cold, like a cold sandwich, salad or cheesecake. Ice cream, sweets, crisps and all drinks are 20%.</small></label>}
              <label>Badge<input value={draft.badges} maxLength={120} placeholder="For example: New" onChange={event => change('badges', event.target.value)} /></label>
              </>}{native&&<label>Menu position<input type="number" min="0" max="100000" step="1" required value={draft.sort_order}
                onChange={event=>change('sort_order',event.target.value===''?'':Number(event.target.value))}/>
                <small className="tm-help">Lower numbers appear first. The first dish sets the category’s position.</small></label>}
              {native&&<label>Category slug<input value={draft.category_slug} required onChange={event=>change('category_slug',event.target.value)}/></label>}<label className="tm-check"><input type="checkbox" checked={draft.hidden} onChange={event => change('hidden', event.target.checked)} /> Hide from the menu</label>
              <label className="tm-span">Description<textarea rows={3} maxLength={4000} value={draft.description} onChange={event => change('description', event.target.value)} /></label>
            </fieldset>
            {!native&&<fieldset className="tm-menu-photo" disabled={!!pending}>
              <legend>Photo</legend>
              {image?.url ? <img src={image.url} alt="" width="96" height="96" /> : <p className="tm-help">No photo yet.</p>}
              <div className="tm-actions">
                <button type="button" className="tm-button" {...invalid('image_id')} onClick={() => {
                  if (!pickImage(picked => { setImage(picked); change('image_id', picked.id); })) setNotice({ error: true, message: 'The media library is not available on this screen.' });
                }}><ImagePlus size={16} aria-hidden="true" /> {image ? 'Change photo' : 'Choose photo'}</button>
                {image && <button type="button" className="tm-button" onClick={() => { setImage(null); change('image_id', 0); }}>Remove photo</button>}
              </div>
            </fieldset>
            }{categories.length > 0 && (
              <fieldset className="tm-menu-checks" disabled={!!pending} {...invalid('category_ids')}>
                <legend>Categories</legend>
                {categories.map(category => (
                  <label key={category.id} className="tm-check"><input type="checkbox" checked={draft.category_ids.includes(category.id)} onChange={() => toggleIn('category_ids', category.id)} /> {category.name}</label>
                ))}
              </fieldset>
            )}
            {!native&&<><fieldset className="tm-menu-checks" disabled={!!pending}>
              <legend>Allergens</legend>
              {allergens.map(([slug, label]) => (
                <label key={slug} className="tm-check"><input type="checkbox" checked={draft.allergens.includes(slug)} onChange={() => toggleIn('allergens', slug)} /> {label}</label>
              ))}
            </fieldset>
            <OptionGroups groups={draft.option_groups} currency={currency} onChange={groups => change('option_groups', groups)} /></>}{native&&!item.reviewed&&<p role="status">Recipe approval required before this dish can be ordered. <a href="#ingredients">Review recipe</a></p>}
            <div className="tm-actions">
              <button className="tm-button tm-primary" disabled={!!pending || conflict || !Object.keys(changes).length}>Save item</button>
              <button className="tm-button" type="button" disabled={!!pending} onClick={() => update(true)}>Reload saved item</button>
            </div>
            <p role="status">{pending || (!notice?.error && notice?.message)}</p>
            {notice?.error && <p role="alert" id={noticeId}>{notice.message}</p>}
          </form>
        ) : (
          <p className="tm-menu-form">This item has variations. Edit it in the WooCommerce product editor. <a href={withParams(config.menuUrl, { product_id: item.id })}>Open the editor</a></p>
        )}
        {native&&config.menuPresentation&&item.presentation&&<DishPresentation key={item.id} config={config} item={item}/>}
        {native&&<DishStock key={item.id} item={item} config={config}/>}
      </details>
    </li>
  );
}

function DishPresentation({item,config}) {
  const [saved,setSaved]=useState(item.presentation),[attachment,setAttachment]=useState(item.presentation.attachment_id),[preview,setPreview]=useState(item.presentation.image_path),[translations,setTranslations]=useState(item.presentation.translations||{}),[busy,setBusy]=useState(false),[notice,setNotice]=useState(''),[error,setError]=useState('');
  useEffect(()=>{setSaved(item.presentation);setAttachment(item.presentation.attachment_id);setPreview(item.presentation.image_path);setTranslations(item.presentation.translations||{});},[item.presentation]);
  const change=(locale,field,value)=>setTranslations(previous=>({...previous,[locale]:{...previous[locale],[field]:value}}));
  async function save(event){event.preventDefault();if(busy)return;setBusy(true);setError('');setNotice('');try{const result=await managerRequest(config.menuPresentation,config.nonce,{catalog_id:item.id,version:saved.version,attachment_id:Number(attachment),translations:{...translations}},new AbortController());setSaved(result);setAttachment(result.attachment_id);setPreview(result.image_path);setTranslations(result.translations||{});setNotice(result.published?'Saved and published to the menu.':'Saved. Menu publication is queued for retry.');}catch(e){setError(e.message);}finally{setBusy(false);}}
  return <form className="tm-menu-form" onSubmit={save}><fieldset className="tm-menu-fields" disabled={busy}><legend>Menu photo and translations</legend><div className="tm-span">{preview?<img src={preview} alt="Dish preview" width="120" height="90"/>:<p>No photo selected.</p>}<div className="tm-actions"><button type="button" className="tm-button" onClick={()=>{if(!pickImage(picked=>{setAttachment(picked.id);setPreview(picked.url);}))setError('Media library unavailable. Use the attachment ID below.');}}><ImagePlus size={16} aria-hidden="true"/> Choose photo</button>{attachment>0&&<button type="button" className="tm-button" onClick={()=>{setAttachment(0);setPreview('');}}>Remove photo</button>}</div><details><summary>Media attachment ID</summary><label>Image attachment ID<input type="number" min="0" value={attachment} onChange={e=>{setAttachment(e.target.value);setPreview('');}} required/></label></details></div>
    {saved.bilingual_enabled?(['zh-CN','es'].map(locale=><div className="tm-span" key={locale}><h4>{locale==='zh-CN'?'Simplified Chinese':'Spanish'}</h4><label>Dish name ({locale})<input value={translations[locale]?.name||''} maxLength={180} onChange={e=>change(locale,'name',e.target.value)}/></label><label>Description ({locale})<textarea rows={2} value={translations[locale]?.description||''} maxLength={5000} onChange={e=>change(locale,'description',e.target.value)}/></label></div>)):<p className="tm-span">Enable Bilingual menu & website in Add-ons to edit secondary menu text.</p>}
    </fieldset><button className="tm-button tm-primary" disabled={busy}>{busy?'Saving…':'Save menu presentation'}</button>{notice&&<p role="status">{notice}</p>}{error&&<p role="alert">{error}</p>}</form>;
}
function DishStock({item,config}) {
  const [saved,setSaved]=useState(item.inventory),[units,setUnits]=useState(item.inventory.units??''),[cost,setCost]=useState(item.inventory.cost==null?'':(item.inventory.cost/100).toFixed(2)),[reason,setReason]=useState(''),[busy,setBusy]=useState(false),[status,setStatus]=useState('');
  const operation=useRef(null);
  async function adjust(event){event.preventDefault();if(busy)return;setBusy(true);setStatus('');
    const body={id:item.id,revision:saved.revision,units:units===''?null:Number(units),cost:cost===''?null:Math.round(Number(cost)*100),reason};const signature=JSON.stringify(body);
    if(operation.current?.signature!==signature)operation.current={signature,key:crypto.randomUUID()};
    try {const result=await managerRequest(config.inventoryEndpoint,config.nonce,{...body,operation_key:operation.current.key},new AbortController());setSaved(result);setUnits(result.units??'');setCost(result.cost==null?'':(result.cost/100).toFixed(2));setReason('');operation.current=null;setStatus('Stock and cost saved.');}
    catch(e){setStatus(e.message+' Reload the saved item if the stock changed.');}finally{setBusy(false);}
  }
  return <form className="tm-menu-form" onSubmit={adjust}><fieldset className="tm-menu-fields" disabled={busy}><legend>Dish stock and cost</legend><label>Available units<input type="number" min="0" max="1000000" value={units} onChange={e=>setUnits(e.target.value)} placeholder="Unlimited"/></label><label>Unit food cost (£)<input type="number" min="0" step="0.01" value={cost} onChange={e=>setCost(e.target.value)} placeholder="Unknown"/></label><label className="tm-span">Adjustment reason<input required maxLength="256" value={reason} onChange={e=>setReason(e.target.value)}/></label><p className="tm-help tm-span">Count ready-to-sell dishes. Checkout reserves units automatically. Recipe ingredient consumption and modifier costs are pending.</p></fieldset><button className="tm-button" disabled={busy}>Save stock and cost</button><p role="status">{status}</p></form>;
}

export function Menu({ config, money }) {
  const [target, setTarget] = useState({ page: 1, search: '', show: 'all' });
  const [typed, setTyped] = useState('');
  const [importOpen,setImportOpen]=useState(false);
  const params = { page: target.page };
  if (target.search) params.search = target.search;
  if (target.show !== 'all') params.show = target.show;
  const result = useManagerRead(withParams(config.menuEndpoint, params), config.nonce, target, 'GET');
  const categoriesResult = useManagerRead(config.engine==='core'?null:(config.menuCategories || config.menuEndpoint), config.nonce, 'categories', 'GET');
  const [order, setOrder] = useState(null);
  const [orderNotice, setOrderNotice] = useState('');
  const data = result?.data;
  useEffect(() => setOrder(data ? data.items : null), [data]);
  const categories = categoriesResult?.data?.categories ?? [];

  async function move(index, step) {
    const next = [...order];
    const [moved] = next.splice(index, 1);
    next.splice(index + step, 0, moved);
    setOrder(next);
    setOrderNotice('Saving menu order…');
    try {
      await managerRequest(config.menuOrder, config.nonce, { ids: next.map(item => item.id), start: (data.page - 1) * 25 }, new AbortController());
      setOrderNotice(`${moved.name} moved ${step < 0 ? 'up' : 'down'}.`);
    } catch (error) {
      setOrder(order);
      setOrderNotice(classifyFailure(error) === 'offline' ? 'Order not saved. The connection dropped.' : error.message);
    }
  }

  return (
    <section className="tm-panel" aria-labelledby="tm-menu-title">
      <div className="tm-heading-row">
        <div>
          <h2 id="tm-menu-title">Menu</h2>
          <p>Click a dish to change its name, price, photo, allergens or choices. Use the switch to mark a dish sold out for today. Changes show on your menu straight away.</p>
        </div>
        <a className="tm-button tm-primary" href={config.menuUrl}><Plus size={16} aria-hidden="true" /> {config.engine==='core'?'Add dish':'Add a dish or deal'}</a>{config.engine==='core'&&<a className="tm-button" href="#deals">Meal deals</a>}{config.menuImport&&<button className="tm-button" onClick={()=>setImportOpen(!importOpen)}>{importOpen?'Close import':'Import menu CSV'}</button>}
      </div>
      {importOpen&&<MenuCsv config={config} money={money} onUpdated={()=>setTarget({...target,page:1})}/>}
      <div className="tm-menu-tools">
        <form className="tm-find" role="search" onSubmit={event => { event.preventDefault(); setTarget({ ...target, page: 1, search: typed.trim() }); }}>
          <label className="tm-visually-hidden" htmlFor="tm-find-dish">Find a dish</label>
          <Search size={16} aria-hidden="true" />
          <input id="tm-find-dish" type="search" placeholder="Find a dish" maxLength={80} value={typed}
            onChange={event => { setTyped(event.target.value); if (!event.target.value && target.search) setTarget({ ...target, page: 1, search: '' }); }} />
        </form>
        <div className="tm-chips" role="group" aria-label="Show">
          {[['all', 'All dishes'], ['selling', 'Selling'], ['soldout', 'Sold out'], ['hidden', 'Hidden']].map(([key, label]) =>
            <button key={key} type="button" aria-pressed={target.show === key} onClick={() => setTarget({ ...target, page: 1, show: key })}>{label}</button>)}
        </div>
        {data && <span className="tm-updated">{data.total} {data.total === 1 ? 'dish' : 'dishes'}{data.filtered ? ' found' : ''}</span>}
      </div>
      <p className="tm-visually-hidden" role="status">{orderNotice}</p>
      {!result && <p role="status" className="tm-empty">Loading menu…</p>}
      {result?.error && <p role="alert" className="tm-message">
        {result.error} <button type="button" className="tm-button" onClick={() => setTarget({ ...target })}>Try again</button>
      </p>}
      {order && data && (
        <>
          {order.length ? (
            <ul className="tm-menu-list" aria-label="Menu items">
              {order.map((item, index) => (
                <MenuItem key={item.id} initial={item} config={config} currency={data.currency} money={money} categories={categories}
                  position={{ first: index === 0 && data.page === 1, last: index === order.length - 1 && !data.has_more, canMove: !data.filtered }}
                  onMove={step => { if (index + step >= 0 && index + step < order.length) move(index, step); }} />
              ))}
            </ul>
          ) : data.filtered
            ? <p className="tm-empty">No dishes match. <button type="button" className="tm-button" onClick={() => { setTyped(''); setTarget({ page: 1, search: '', show: 'all' }); }}>Show all dishes</button></p>
            : <p className="tm-empty">No dishes yet. Use Add a dish or deal to start your menu.</p>}
          {(data.page > 1 || data.has_more) && (
            <nav className="tm-pages" aria-label="Menu pages">
              <button className="tm-button" disabled={data.page === 1} onClick={() => setTarget({ page: data.page - 1 })}><ArrowLeft size={16} aria-hidden="true" /> Previous</button>
              <span>Page {data.page}</span>
              <button className="tm-button" disabled={!data.has_more} onClick={() => setTarget({ page: data.page + 1 })}>Next <ArrowRight size={16} aria-hidden="true" /></button>
            </nav>
          )}
        </>
      )}
    </section>
  );
}

export function MenuCsv({config,money,onUpdated}){
  const [csv,setCsv]=useState(''),[preview,setPreview]=useState(null),[result,setResult]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
  const [includeUpdates,setIncludeUpdates]=useState(false),[selection,setSelection]=useState({}),[confirmed,setConfirmed]=useState(false);
  const updates=selectedMenuUpdates(preview,selection);
  const labels={name:'Dish name',description:'Description',category_slug:'Category',base_price_pence:'Price',vat_takeaway_bps:'Takeaway VAT'};
  const formatField=(field,value)=>field==='base_price_pence'?money(value/100,'GBP'):field==='vat_takeaway_bps'?`${value/100}%`:String(value||'—');
  async function inspect(text,updateMode){
    setPreview(null);setResult(null);setError('');setSelection({});setConfirmed(false);setBusy(true);
    try{const value=await managerRequest(config.menuImport,config.nonce,{action:'preview',csv:text,include_updates:updateMode},new AbortController());setPreview(value.rows);}
    catch(e){setError(e.message);}finally{setBusy(false);}
  }
  async function read(file){
    setPreview(null);setResult(null);setError('');setCsv('');setSelection({});setConfirmed(false);
    if(!file)return;if(file.size>250000){setError('Choose a CSV up to 250 KB.');return;}
    setBusy(true);try{const text=await file.text();setCsv(text);await inspect(text,includeUpdates);}catch(e){setError(e.message);setBusy(false);}
  }
  async function apply(){
    if(updates.length&&!confirmed)return;setBusy(true);setError('');
    try{const value=await managerRequest(config.menuImport,config.nonce,{action:'apply',csv,updates,confirmed},new AbortController(),60000);setResult(value);setPreview(null);setSelection({});setConfirmed(false);onUpdated();}
    catch(e){setError(e.message);}finally{setBusy(false);}
  }
  function template(){const url=URL.createObjectURL(new Blob(['sku,name,description,category,price_pence,vat_bps\n'],{type:'text/csv'}));const link=document.createElement('a');link.href=url;link.download='takeaway-menu-template.csv';link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
  function toggleField(sku,field,checked){setSelection(previous=>({...previous,[sku]:checked?[...(previous[sku]??[]),field]:(previous[sku]??[]).filter(key=>key!==field)}));setConfirmed(false);}
  return <section className="tm-widget" aria-label="Menu CSV import"><h3>Import menu dishes</h3><p>Upload up to 100 dishes with unique SKUs and prices in pence. The location must be paused. New and updated dishes are hidden until reviewed and enabled.</p><button className="tm-button" onClick={template}>Download template</button>
    <label className="tm-check"><input type="checkbox" checked={includeUpdates} disabled={busy} onChange={e=>{const enabled=e.target.checked;setIncludeUpdates(enabled);if(csv)void inspect(csv,enabled);}}/> Review changes to existing SKUs</label>
    {includeUpdates&&<p>Choose which CSV fields to update. Recipe allergens, modifiers, costs, media and dine-in VAT are preserved. Existing dishes are skipped unless you select their changes and confirm.</p>}
    <label>Menu CSV<input type="file" accept=".csv,text/csv" disabled={busy} onChange={e=>void read(e.target.files?.[0])}/></label>
    {preview&&<><p>{preview.length} rows to review.</p>{preview.some(row=>row.state==='UPDATE')&&<div><button type="button" className="tm-button" disabled={busy} onClick={()=>{setSelection(selectAllMenuUpdates(preview));setConfirmed(false);}}>Select all proposed fields</button> <button type="button" className="tm-button" disabled={busy} onClick={()=>{setSelection({});setConfirmed(false);}}>Clear selection</button></div>}
      <ul>{preview.map(row=><li key={row.sku}><strong>{row.sku} · {row.name}</strong> · {money(row.price_pence/100,'GBP')} {row.state==='CREATE'?' · Create hidden dish':row.state==='EXISTING'?' · Existing SKU will be skipped':''}
        {row.reason&&<p>{row.reason}</p>}{row.state==='UPDATE'&&<details open><summary>{(selection[row.sku]??[]).length} of {Object.keys(row.changes).length} changed fields selected</summary>{row.currently_visible&&<p>This dish is currently published and will be hidden if updated.</p>}<fieldset disabled={busy}><legend>Existing SKU fields</legend>{Object.entries(row.changes).map(([field,change])=><label key={field} className="tm-check" style={{overflowWrap:'anywhere'}}><input type="checkbox" checked={(selection[row.sku]??[]).includes(field)} onChange={e=>toggleField(row.sku,field,e.target.checked)}/> {labels[field]??field}: {formatField(field,change.before)} → {formatField(field,change.after)}</label>)}</fieldset></details>}
      </li>)}</ul>
      {updates.length>0&&<label className="tm-check"><input type="checkbox" checked={confirmed} disabled={busy} onChange={e=>setConfirmed(e.target.checked)}/> Confirm the selected changes to {updates.length} existing dishes. Updated dishes will be hidden until they have been reviewed and enabled.</label>}
      <button className="tm-button tm-primary" disabled={busy||(updates.length>0&&!confirmed)} onClick={apply}>{updates.length?'Apply reviewed menu changes':'Import hidden dishes'}</button></>}
    {result&&<><p role="status">Created {result.created}; updated {result.updated??0}; skipped {result.existing}; failed {result.failed}.</p><ul>{result.rows.map(row=><li key={row.sku}>{row.sku} · {row.name} · {row.state.toLowerCase()} {row.reason&&` · ${row.reason}`}</li>)}</ul>{csv&&<button className="tm-button" disabled={busy} onClick={()=>void inspect(csv,includeUpdates)}>Preview file again</button>}</>}
    {busy&&<p role="status">Working…</p>}{error&&<p role="alert">{error}</p>}</section>;
}
