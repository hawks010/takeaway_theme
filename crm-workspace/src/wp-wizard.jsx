import {Commissioning} from './commissioning.jsx';
import React, {useEffect, useRef, useState} from 'react';
import {WandSparkles} from 'lucide-react';
import {managerRequest} from './wp-request.js';

const fields = {restaurant_name:'Business name', address_1:'Street address', town:'Town or city', postcode:'Postcode', phone:'Shop phone', email:'Shop and order email'};

const week = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
const serviceFields = {min_order:'Minimum order (£)',prep_time:'Preparation (minutes)',slot_limit:'Orders per slot (0 for unlimited)'};
const deliveryFields = {delivery_fee:'Delivery fee (£)',free_delivery_over:'Free delivery threshold (£)',delivery_postcodes:'Postcode districts, separated by commas',delivery_time:'Delivery (minutes)'};

export function Wizard({config}) {
  const [state, setState] = useState(null);
  const [form, setForm] = useState({});
  const [step, setStep] = useState(1);
  const [action, setAction] = useState('load');
  const [error, setError] = useState('');
  const [domain, setDomain] = useState('');
  const [notice, setNotice] = useState('');
  const pending = useRef(null);
  const panel = useRef(null);
  const busy = !!action;
  const preset = state?.defaults?.[form.look] || {};
  const readable = id => id?.replaceAll('-', ' ').replace(/^(\d+)x(\d+)$/, '$1 × $2');
  const dirty = Object.keys(form).some(key=>form[key] !== state?.plan?.[key]);
  async function send(operation, next) {
    if (pending.current) return;
    const ctrl = new AbortController();
    pending.current = ctrl;
    setAction(operation);
    setError('');
    setNotice('');
    try {
      const payload = operation === 'load' ? null : {action:operation, revision:state.revision,
        plan:['save','suggest'].includes(operation) ? form : {}, confirm:domain};
      const result = await managerRequest(config.setupEndpoint, config.nonce, payload, ctrl, 60000);
      setState(result);
      setForm({...result.plan});
      setDomain('');
      setStep(result.applied || result.complete ? 3 : next || (result.plan.look ? 2 : 1));
      if (next) panel.current?.focus();
      if (operation === 'suggest') setNotice('AI draft saved. Check the proposed design and every claim before applying.');
      if (operation === 'save') setNotice('Draft saved for this domain.');
      if (operation === 'apply') setNotice('Design applied. Ordering remains paused.');
    } catch(err) {
      setError(err.name === 'AbortError' ? 'Request timed out. Reload to check the saved plan before retrying.' : err.message);
    } finally {
      pending.current = null;
      setAction('');
    }
  }
  useEffect(()=>{ send('load'); return ()=>pending.current?.abort(); },[]);
  function input(key) {
    return {value:form[key] || '',onChange:e=>{setNotice('Unsaved changes');setForm({...form,[key]:e.target.value});}};
  }
  function pickImage(key, title) {
    const picker = window.wp.media({title,library:{type:'image'},multiple:false});
    picker.on('select',()=>{setForm({...form,[key]:String(picker.state().get('selection').first().id)});setNotice('Unsaved changes');});
    picker.open();
  }
  if (state?.complete) return <div className="tm-widget"><h1>Shop pages ready</h1>{config.commissionEndpoint && <Commissioning config={config}/>}<p>Ordering is still paused. Check the shop before enabling orders.</p><a className="tm-button" href={config.healthUrl}>Open Setup Health</a></div>;
  const confirm = state && <label>Type {state.host} to confirm<input autoComplete="off" value={domain} onChange={e=>setDomain(e.target.value.trim())}/></label>;
  return <div className="tm-wizard">
    <h1 ref={panel} tabIndex={-1}>Guided setup</h1>
    <p>Inkfire · {state?.host || 'Checking the client domain…'}</p>
    <ol>{['Shop brief','Design review','Launch checks'].map((label,i)=><li key={label} aria-current={i+1===step?'step':undefined}>{i+1}. {label}</li>)}</ol>
    {step===3 && config.commissionEndpoint && <Commissioning config={config}/>}
    <div className="tm-widget" aria-busy={busy}>
      <p role="status">{action === 'suggest' ? 'Preparing a design proposal…' : busy ? 'Checking setup…' : notice}</p>
      {error && <p className="tm-message" role="alert">{error} <button className="tm-button" disabled={busy} onClick={()=>send('load')}>Reload saved plan</button></p>}
      {state && <fieldset disabled={busy}>
        {step===1 && <>
          <h2>Tell us about the kitchen</h2>
          <div className="tm-fields">{Object.entries(fields).map(([key,label])=><label key={key}>{label}<input {...input(key)} type={key==='email'?'email':'text'}/></label>)}</div>
          <label>Food, tone and brand preferences<textarea {...input('brief')} rows={5} maxLength={3500} placeholder="Describe the menu, signature dishes and what makes the shop different."/></label>
          <p>{state.provider ? 'Only the business name and brief go to the connected AI provider. Leave out private details.' : 'No site AI provider connected. Save your brief for manual editing or have Inkfire submit a proposal through the WordPress ability and reload.'}</p>
          <div className="tm-actions">
            {state.provider && <button className="tm-button tm-primary" onClick={()=>send('suggest',2)}><WandSparkles size={16}/>Suggest design</button>}
            <button className="tm-button" onClick={()=>send('save',2)}>Save and continue manually</button>
          </div>
        </>}
        {step===2 && <>
          <h2>Review the storefront</h2>
          <details open={!!form.fulfilment || week.some(day=>form[day])}>
            <summary>Hours, collection and delivery</summary>
            <p>Enter a full week in local time, or leave all seven days empty to keep the existing schedule. Review separate service hours after setup.</p>
            <div className="tm-fields">{week.map(day=><label key={day}>{readable(day)}<input {...input(day)} placeholder="17:00-22:00 or closed"/></label>)}</div>
            <label>Order types<select {...input('fulfilment')} onChange={e=>{const mode=e.target.value; const reset=mode?{}:Object.fromEntries(Object.keys({...serviceFields,...deliveryFields}).map(key=>[key,'']));setForm({...form,...reset,fulfilment:mode});setNotice('Unsaved changes');}}><option value="">Keep current settings</option><option value="both">Collection and delivery</option><option value="delivery">Delivery only</option><option value="collection">Collection only</option></select></label>
            {form.fulfilment && <div className="tm-fields">{Object.entries(form.fulfilment==='collection'?serviceFields:{...serviceFields,...deliveryFields}).map(([key,label])=><label key={key}>{label}<input {...input(key)}/></label>)}</div>}
          </details>
          <p>{form.restaurant_name} · {form.town} · {form.email}</p>
          <div className="tm-fields">
            <label>Preset<select {...input('look')}><option value="">Choose a preset</option>{Object.entries(state.looks).map(([key,name])=><option key={key} value={key}>{name}</option>)}</select></label>
            <label>Hero layout<select {...input('hero')}><option value="">{preset.hero ? 'Default · '+(state.heroes[preset.hero] || readable(preset.hero)) : 'Preset default'}</option>{Object.entries(state.heroes).map(([key,name])=><option key={key} value={key}>{name}</option>)}</select></label>
            <label>Brand colour<input {...input('colour')} placeholder={preset.colour || '#235b54'}/></label>
            <label>Second colour<input {...input('pop')} placeholder="Use preset colour"/></label>
            {[['logo','Shop logo'],['inverse_logo','Logo on dark backgrounds'],['home_photo','Homepage background'],['menu_photo','Menu header'],['shop_photo','Shop photo']].map(([key,title])=>
              <div className="tm-actions" key={key}>
                <button type="button" disabled={!window.wp?.media} className="tm-button" onClick={()=>pickImage(key,title)}>{title}{form[key]?' · #'+form[key]:''}</button>
                {form[key] && <>
                  <a href={state.media?.[key]} hidden={!state.media?.[key] || form[key]!==state.plan[key]} target="_blank" rel="noreferrer">View {title.toLowerCase()}</a>
                  <button type="button" className="tm-button" aria-label={'Clear '+title} onClick={()=>{setForm({...form,[key]:''});setNotice('Unsaved changes');}}>Clear</button>
                </>}
              </div>)}
          </div>
          <details>
            <summary>Page layouts</summary>
            <div className="tm-fields">{Object.entries(state.layouts).map(([key,field])=><label key={key}>{field.label}
              <select {...input(key)}>
                <option value="">{preset[key] ? 'Default · '+readable(preset[key]) : 'Preset default'}</option>
                {field.options.map(id=><option key={id} value={id}>{readable(id)}</option>)}
              </select>
            </label>)}</div>
          </details>
          <label>Headline<input {...input('headline')}/></label>
          <label>Introduction<textarea rows={3} {...input('intro')}/></label>
          <label>Our story<textarea rows={4} {...input('story')}/></label>
          <div className="tm-actions"><button className="tm-button" onClick={()=>{setStep(1); panel.current?.focus();}}>Edit brief</button><button className="tm-button" onClick={()=>send('save',2)}>Save design</button></div>
          <p>Applying replaces copied storefront edits with this design and saves a backup of the previous settings. It updates the shop details, WordPress admin email and order inbox. Ordering stays paused.</p>
          {!state.blockers.length && <>{confirm}<button className="tm-button tm-primary" disabled={dirty || !!error || domain!==state.host} onClick={()=>send('apply',3)}>Apply saved design</button></>}
        </>}
        {!!state.blockers.length && <div className="tm-message"><h3>Activation blocked</h3>{state.blockers.map(issue=><p key={issue}>{issue}</p>)}<p>No data will be removed.</p></div>}
        {step===3 && <>
          <h2>Prepare the shop for review</h2>
          <p>{state.menu?'A published product was found. Check the full menu and allergens.':'Add at least one real dish before finishing.'} Customers need an account to order. They can register with just their email address. Orders stay paused. Review opening times, delivery, payment and emails before accepting orders.</p>
          <div className="tm-actions">{[['menuUrl','Menu'],['launchHoursUrl','Hours'],['launchFulfilmentUrl','Delivery'],['launchPaymentsUrl','Payments'],['emailsUrl','Emails'],['healthUrl','Setup Health']].map(([key,name])=><a className="tm-button" href={config[key]} key={key}>{name}</a>)}</div>
          <button className="tm-button" onClick={()=>send('load')}>Recheck shop</button>
          {confirm}
          <button className="tm-button tm-primary" disabled={domain!==state.host || !state.menu || !!state.blockers.length} onClick={()=>send('finish')}>Finish setup and keep orders paused</button>
        </>}
      </fieldset>}
    </div>
  </div>;
}
