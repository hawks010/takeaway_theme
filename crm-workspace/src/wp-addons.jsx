import React, { useEffect, useState } from 'react';
import { ArrowUpRight, RefreshCw } from 'lucide-react';
import { managerRequest } from './wp-request.js';

const groups = {ordering:'Ordering',growth:'Marketing & rewards',operations:'Operations',integration:'Connections'};
const panels = ['loyalty','stamp_cards','meal_deals','inventory_lite','accounting','advanced_zones','sms_updates','printer','epos_connector'];
const links = {
  analytics_pro:['Reports','#overview'],crm_pro:['Marketing','#marketing'],promo_engine:['Marketing','#marketing'],
  kds_pro:['Open display','#kitchen'],allergen_filters:['Menu','#menu'],
};
const notes = {
  stamp_cards:'Customers collect a stamp per qualifying order and earn a reward coupon.',
  promo_engine:'Show offers on the homepage and create discount codes for opted-in customers.',
  analytics_pro:'See peak trading times, refunds and net sales for the last 30 days.',
  inventory_lite:'Show limited quantities. Turning this off keeps existing WooCommerce stock limits.',
  sms_updates:'Order updates through Twilio. Requires a configured sender and delivery test.',
  printer:'Send kitchen tickets to a printer relay. Requires a working relay and print test.',
  epos_connector:'Send order events to a till via webhook. Requires a compatible adapter and test.',
  kds_pro:'Open a large kitchen board with elapsed times, stage and service filters.',
  accounting:'Download daily takings and order CSV files.',
};
export function Addons({config}) {
  const [data,setData] = useState(null);
  const [busy,setBusy] = useState('read');
  const [error,setError] = useState('');

  const [filter,setFilter] = useState('all');
  const [attempt,reload] = useState(0);
  useEffect(()=>{
    const controller = new AbortController();
    let live = true;
    setBusy('read');
    setError('');
    managerRequest(config.addonsEndpoint,config.nonce,null,controller)
      .then(next=>{ if(live) setData(next); })
      .catch(e=>{ if(live) setError(e.message); })
      .finally(()=>{ if(live) setBusy(''); });
    return ()=>{ live=false; controller.abort(); };
  },[config,attempt]);
  async function toggle(item) {
    if (busy || !window.confirm((item.selected?'Turn off ':'Turn on ')+item.label+' for '+config.shop+'? '+(notes[item.key]||item.description))) return;
    setBusy(item.key);

    try {
      const next = await managerRequest(config.addonsEndpoint,config.nonce,{key:item.key,enabled:!item.selected,revision:data.revision},new AbortController());
      if (next.items.find(row=>row.key===item.key)?.selected !== !item.selected) throw new Error('Change could not be confirmed.');
      // Rebuild every capability-dependent link and discard stale bootstrap flags.
      window.location.reload();
    } catch (e) {
      setError(e.name==='AbortError'?'The save timed out. Check the current selection before retrying.':e.message);
      setBusy('');
    }
  }
  const active = data?.items.filter(i=>i.active).length;
  return <div className="tm-addons">
    <div className="tm-intro">
      <div><h2>{config.featuresUrl?'Manage add-ons':'Included with your shop'}</h2>
        <p role="status">{busy==='read'?'Checking add-ons…':data ? active+' active · '+(data.editable?'Changes apply to this shop immediately.':'Inkfire manages access.') : ''}</p>
      </div>
      {config.featuresUrl && data && <label className="tm-inline-select">Show
        <select value={filter} onChange={event=>setFilter(event.target.value)}>
          <option value="all">All add-ons</option><option value="active">Active only</option>
          {Object.entries(groups).map(([id,label])=><option key={id} value={id}>{label}</option>)}
        </select>
      </label>}
    </div>
    {config.presetsUrl && data && !data.editable && <a className="tm-button" href={config.presetsUrl}>Unlock add-ons</a>}
    {error && <p role="alert" className="tm-message">{error} <button className="tm-button" onClick={()=>reload(n=>n+1)}><RefreshCw size={15}/> Refresh</button></p>}
    {data && !active && (!config.featuresUrl || filter==='active') && <p className="tm-empty">No add-ons are active for this shop.</p>}
    {data && Object.entries(groups).map(([group,label])=>{
      const items=data.items.filter(item=>item.group===group && (filter==='all'||filter===group||(filter==='active' && item.active)));
      if (!items.length) return null;
      return <section key={group} className="tm-widget"><h2>{label}</h2>
        {items.map(item=>{
          const action = config.featuresUrl && panels.includes(item.key) ? ['Configure',config.featuresUrl+'&tool='+item.key] : links[item.key];
          const reason = !item.switchable?'Planned':item.requires.length?'Requires '+item.requires.join(', '):item.selected!==item.active?'Overridden':'';
          return <div className="tm-addon" key={item.key}>
            <div><h3>{item.label}</h3><p>{notes[item.key]||item.description}</p>
              {reason && <strong>{reason}</strong>}</div>
            <div className="tm-actions">
              {item.active && action && <a href={action[1]} aria-label={action[0]+' · '+item.label}>{action[0]} <ArrowUpRight size={14}/></a>}
              {data.editable && item.switchable ? <button className="tm-switch" role="switch" aria-label={item.label}
                aria-checked={item.selected} disabled={!!busy||!!error||(!item.selected&&!!item.requires.length)} onClick={()=>toggle(item)}>
                <i aria-hidden="true"/><span aria-hidden="true">{busy===item.key?'Saving…':item.selected?'On':'Off'}</span></button> : item.switchable && <span>{item.active?'On':'Off'}</span>}
            </div>
          </div>;
        })}
      </section>;
    })}
    {config.presetsUrl && data?.editable && <a href={config.presetsUrl}>Package presets & service links</a>}
  </div>;
}
