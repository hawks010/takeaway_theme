import React, { useEffect, useRef, useState } from 'react';
import { ArrowUpRight, CircleAlert, CircleCheck, RefreshCw } from 'lucide-react';
import { managerRequest } from './wp-request.js';

const groups = {core:'Core',social:'Social and reviews',ordering:'Ordering',growth:'Marketing & rewards',operations:'Operations',integration:'Connections'};
const panels = ['loyalty','stamp_cards','meal_deals','inventory_lite','accounting','advanced_zones','sms_updates','printer','epos_connector'];
const links = {
  analytics_pro:['Reports','#overview'],crm_pro:['Marketing','#marketing'],promo_engine:['Marketing','#marketing'],
  kds_pro:['Open display','#kitchen'],allergen_filters:['Menu','#menu'],
};
// What the owner does to use each add-on, and where. Links resolve against the CRM's own config.
const howTo = {
  meal_deals:['Build a deal (main, side and drink) in the menu builder.','Make a deal',c=>c.menuUrl],
  advanced_zones:['Set a fee, minimum order and free-delivery amount for each postcode area.','Delivery charges',c=>c.launchFulfilmentUrl],
  allergen_filters:['Tick allergens on each dish. Customers can then hide dishes they cannot eat.','Menu',()=> '#menu'],
  loyalty:['Customers earn points on every order and see them in their account. Balances show in Customers.','Customers',()=>'#customers'],
  stamp_cards:['Customers get a stamp per order and a reward code when the card is full.','Customers',()=>'#customers'],
  crm_pro:['See regulars, top spenders and customers who have stopped ordering, then send them an offer.','Marketing',()=>'#marketing'],
  promo_engine:['Create discount codes and show offers on your homepage.','Marketing',()=>'#marketing'],
  accounting:['Download each day\'s takings as a spreadsheet for your accountant.','Reports',()=>'#overview'],
  inventory_lite:['Set "Number left" on a dish. It sells out by itself at zero.','Menu',()=>'#menu'],
  analytics_pro:['See your busiest times, refunds and net sales.','Reports',()=>'#overview'],
  sms_updates:['Customers who agree get a text when their order is accepted, ready or on its way.','',null],
  printer:['New orders print as kitchen tickets.','',null],
  epos_connector:['Orders are sent to your till as they arrive.','',null],
  truck:['Publish stops, set van status and share location only while serving or travelling to a published stop.','Food truck stops',()=> '#truck'],
  kds_pro:['A large kitchen screen with timers and filters, for a tablet or TV in the kitchen.','Open display',c=>c.kds?'#kitchen':c.kitchenUrl],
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
export function Addons({config,onTruckChange}) {
  const [data,setData] = useState(null);
  const [busy,setBusy] = useState('read');
  const [pendingKeys,setPendingKeys]=useState([]);
  const latest=useRef(null),queue=useRef([]),running=useRef(false);
  const [error,setError] = useState('');

  const [filter,setFilter] = useState('all');
  const [attempt,reload] = useState(0);
  useEffect(()=>{
    const controller = new AbortController();
    let live = true;
    setBusy('read');
    setError('');
    managerRequest(config.addonsEndpoint,config.nonce,null,controller)
      .then(next=>{ if(live){latest.current=next;setData(next);onTruckChange?.(next.items.some(row=>row.key==='truck'&&row.selected));} })
      .catch(e=>{ if(live) setError(e.message); })
      .finally(()=>{ if(live) setBusy(''); });
    return ()=>{ live=false; controller.abort(); };
  },[config,attempt,onTruckChange]);
  async function toggle(item) {
    if(config.engine==='core'){
      if(busy==='read'||!latest.current||queue.current.some(job=>job.key===item.key)||pendingKeys.includes(item.key))return;
      queue.current.push({key:item.key,enabled:!item.selected});setPendingKeys(keys=>[...keys,item.key]);
      if(running.current)return;running.current=true;
      try{
        while(queue.current.length){
          const job=queue.current[0];
          const next=await managerRequest(config.addonsEndpoint,config.nonce,{...job,revision:latest.current.revision},new AbortController());
          if(next.items.find(row=>row.key===job.key)?.selected!==job.enabled)throw new Error('Change could not be confirmed.');
          latest.current=next;setData(next);if(job.key==='truck')onTruckChange?.(job.enabled);queue.current.shift();setPendingKeys(keys=>keys.filter(key=>key!==job.key));
        }
      }catch(e){queue.current=[];setPendingKeys([]);setError(e.name==='AbortError'?'The save timed out. Check the current selection before retrying.':e.message);}
      finally{running.current=false;}
      return;
    }
    if (busy) return;
    setBusy(item.key);

    try {
      const next = await managerRequest(config.addonsEndpoint,config.nonce,{key:item.key,enabled:!item.selected,revision:data.revision},new AbortController());
      if (next.items.find(row=>row.key===item.key)?.selected !== !item.selected) throw new Error('Change could not be confirmed.');
      // Rebuild every capability-dependent link and discard stale bootstrap flags.
      if(config.engine==='core'){setData(next);setBusy('');}else window.location.reload();
    } catch (e) {
      setError(e.name==='AbortError'?'The save timed out. Check the current selection before retrying.':e.message);
      setBusy('');
    }
  }
  const active = data?.items.filter(i=>i.active).length;
  return <div className="tm-addons">
    <div className="tm-intro">
      <div><h2>{config.engine==='core'?'Native feature readiness':config.featuresUrl?'Manage add-ons':'Included with your shop'}</h2>
        <p role="status">{config.engine==='core'?'Every existing feature is listed. Partial features are development previews; unavailable modules are gated.':busy==='read'?'Checking add-ons…':data ? (data.editable
          ? active+' active. Changes apply to this shop immediately.'
          : 'Everything below is switched on for your shop. Each one says how to use it. To add or remove one, contact Inkfire.') : ''}</p>
        {data && data.items.some(i=>i.active && i.setup && !i.setup.ready) && <p className="tm-addon-warn"><CircleAlert size={16} aria-hidden="true"/> {(n=>n===1?'1 add-on needs setting up before it works.':n+' add-ons need setting up before they work.')(data.items.filter(i=>i.active && i.setup && !i.setup.ready).length)}</p>}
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
          const how = howTo[item.key];
          const useHref = how && how[2] ? how[2](config) : '';
          const action = config.featuresUrl && panels.includes(item.key) ? ['Configure',config.featuresUrl+'&tool='+item.key] : links[item.key];
          const reason = config.engine==='core'?(item.phase==='partial'?'Partial native implementation':'Pending native implementation'):!item.switchable?'Planned':item.requires.length?'Requires '+item.requires.join(', '):item.selected!==item.active?'Overridden':'';
          const ready = !item.setup || item.setup.ready;
          return <div className="tm-addon" key={item.key}>
            <div><h3>{item.label}</h3><p>{config.engine==='core'?item.description:how ? how[0] : notes[item.key]||item.description}</p>
              {item.active && <p className="tm-addon-state" data-ready={ready}>{ready
                ? <><CircleCheck size={15} aria-hidden="true"/> Ready to use</>
                : <><CircleAlert size={15} aria-hidden="true"/> {item.setup.note}{!data.editable && ' Inkfire sets this up for you.'}</>}</p>}
              {reason && <strong>{reason}</strong>}</div>
            <div className="tm-actions">
              {config.engine==='core'&&item.route&&<a className="tm-button" href={item.route}>Open workspace</a>}{config.engine!=='core'&&item.active && !data.editable && how && useHref && <a className="tm-button" href={useHref}>{how[1]} <ArrowUpRight size={14} aria-hidden="true"/></a>}
              {item.active && data.editable && action && <a href={action[1]} aria-label={action[0]+' · '+item.label}>{action[0]} <ArrowUpRight size={14}/></a>}
              {data.editable && item.switchable ? <button className="tm-switch" role="switch" aria-label={item.label}
                aria-checked={item.selected} aria-busy={busy===item.key||pendingKeys.includes(item.key)} disabled={!!busy||pendingKeys.includes(item.key)||!!error||(!item.selected&&!!item.requires.length)} onClick={()=>toggle(item)}>
                <i aria-hidden="true"/>{(busy===item.key||pendingKeys.includes(item.key))?<RefreshCw className="tm-spin" size={14} aria-hidden="true"/>:<span aria-hidden="true">{item.selected?'On':'Off'}</span>}</button> : item.switchable && <span>{item.active?'On':'Off'}</span>}
            </div>
          </div>;
        })}
      </section>;
    })}
    {config.presetsUrl && data?.editable && <a href={config.presetsUrl}>Package presets & service links</a>}
  </div>;
}
