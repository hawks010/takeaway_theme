import React, {useEffect,useState} from 'react';
import { managerRequest } from './wp-request.js';
import { schedulePolling } from './polling.js';
import { Inbox } from './care-shared.jsx';
import { LegacyArchivePanel } from './wp-legacy-archive.jsx';

/** The native customer data uses the existing manager's profile and order sections. */
export function CoreCustomerProfile({data,config,money,reload}) {
  const customer=data.customer;
  const [history,setHistory]=useState(data.orders);
  const [page,setPage]=useState(1);
  const [error,setError]=useState('');
  const [revision,refresh]=useState(0);
  useEffect(()=>{
    const controller=new AbortController();
    let busy=false;
    const load=async()=>{
      if(busy)return;
      busy=true;
      try {
        const result=await managerRequest(config.customerOrders,config.nonce,{customer_id:customer.id,page},controller);
        if(!controller.signal.aborted){setHistory(result);setError('');}
      } catch(e){if(!controller.signal.aborted)setError('Customer orders could not be refreshed.');}
      finally{busy=false;}
    };
    const stop=schedulePolling(config.customerOrders,60000,load);
    return()=>{controller.abort();stop();};
  },[config.customerOrders,config.nonce,customer.id,page,revision]);
  const order=o=><article className="tm-widget" key={o.public_id}>
    <div className="tm-stat"><b>{o.number}</b><strong>{money(o.total,o.currency)}</strong></div>
    <p>{o.summary}</p><p>{o.stage.replaceAll('_',' ')} · {o.payment.replaceAll('_',' ')}</p>
    <p>{o.method==='DELIVERY'?'Delivery':o.method==='COUNTER'?'Counter':'Collection'} {o.slot} UTC{ o.refunded>0?' · Refunded '+money(o.refunded,o.currency):''}</p>
  </article>;
  return <div className="tm-core-profile">
    {config.customerTags&&<CustomerTags customer={customer} config={config} reload={reload}/>}
    <section className="tm-widget"><h3>Contact details</h3><p>{customer.linked?'Registered account':'Guest order · Contact details unverified'}</p>
      {customer.email&&<p><a href={'mailto:'+customer.email}>{customer.email}</a></p>}
      {customer.phone&&<p><a href={'tel:'+customer.phone.replace(/[^\d+]/g,'')}>{customer.phone}</a></p>}
      {data.saved_cards?.unavailable?<p>Saved cards could not be checked.</p>:data.saved_cards?.profile&&<div className="tm-widget"><h4>Saved payment cards</h4>{data.saved_cards.cards.length?data.saved_cards.cards.map((card,index)=><p key={index}>{card.brand} ending {card.last4} · expires {card.exp_month}/{card.exp_year}</p>):<p>{data.saved_cards.configured?'No saved cards.':'Provider unavailable.'}</p>}</div>}
      <p>Marketing permission · {customer.marketing?'Opted in':'Not recorded'}</p>
      {data.service_profile&&<div className="tm-widget"><h4>Customer saved service details</h4>{data.service_profile.allergy_note&&<p role="note"><strong>Saved allergy or dietary note</strong><br/>{data.service_profile.allergy_note}<br/><small>Confirm requirements for each order with the customer.</small></p>}{data.service_profile.vehicles.length>0&&<><strong>Saved vehicles</strong>{data.service_profile.vehicles.map(vehicle=><p key={vehicle.registration}>{vehicle.label||'Vehicle'} · {vehicle.registration}</p>)}</>}{data.service_profile.birth_date&&<p>Date of birth · {data.service_profile.birth_date}</p>}{!data.service_profile.allergy_note&&!data.service_profile.vehicles.length&&!data.service_profile.birth_date&&<p>No optional service details saved.</p>}</div>}
      {data.addresses.length>0&&<details><summary>Saved delivery addresses</summary>{data.addresses.map(a=><p key={a.id}>{[a.label,a.recipient,a.line1,a.line2,a.town,a.postcode].filter(Boolean).join(', ')}</p>)}</details>}
    </section>
    <section className="tm-widget"><div className="tm-widget-heading"><h3>Live orders</h3><button className="tm-button" onClick={()=>refresh(n=>n+1)}>Refresh</button></div>
      {error&&<p role="alert">{error}</p>}{history.live.length?history.live.map(order):<p>No orders in progress.</p>}
      {history.live_more&&<p>Additional active orders are available in the Orders workspace.</p>}
    </section>
    {data.bookings?.length>0&&<section className="tm-widget"><h3>Table bookings</h3>{data.bookings.map(booking=><p key={booking.id}>#{booking.id} · {booking.party_size} guests · {new Date(booking.starts_utc).toLocaleString('en-GB')} · {(booking.service_state==='ASSIGNED'?booking.state:booking.service_state||booking.state).toLowerCase().replace('_',' ')}{booking.table_number?' · Table '+booking.table_number:''}</p>)}</section>}
    <section className="tm-widget"><h3>Previous orders</h3>
      {history.history.length?history.history.map(order):<p>No previous orders.</p>}
      {page>1&&<button className="tm-button" onClick={()=>setPage(n=>n-1)}>Newer</button>}
      {history.more&&<button className="tm-button" onClick={()=>setPage(n=>n+1)}>Older</button>}
    </section>
    {customer.linked&&config.legacyOrders&&<LegacyArchivePanel config={config} userId={Number(customer.id.slice(2))}/>}
    {customer.linked&&data.rewards&&(data.rewards.points_enabled||data.rewards.stamps_enabled||data.rewards.exchanges.length>0)&&<section className="tm-widget"><h3>Loyalty rewards</h3><div className="tm-stat"><span>Available points</span><strong>{Math.max(0,data.rewards.points)}</strong></div><div className="tm-stat"><span>Available stamps</span><strong>{Math.max(0,data.rewards.stamps)}</strong></div>{(data.rewards.points<0||data.rewards.stamps<0)&&<p role="status">Refund adjustments still need to recover {Math.max(0,-data.rewards.points)} points and {Math.max(0,-data.rewards.stamps)} stamps.</p>}{data.rewards.exchanges.map(e=><p key={e.id}>{e.code} · {e.units} {e.kind.toLowerCase()} · {e.returned?'units returned':e.state.toLowerCase()}</p>)}</section>}
    {customer.linked&&(data.coupon_enabled||data.coupons?.length>0)&&<CustomerDiscounts data={data} config={config} money={money} reload={reload}/>}
    {config.care&&customer.linked&&<Inbox config={config} email={customer.id} profileEmail={customer.email} linked staff/>}
  </div>;
}

function CustomerTags({customer,config}) {
  const [tags,setTags]=useState((customer.tags||[]).join(', '));
  const [savedRevision,setSavedRevision]=useState(customer.tags_revision);
  const [busy,setBusy]=useState(false),[message,setMessage]=useState(''),[error,setError]=useState('');
  useEffect(()=>{setTags((customer.tags||[]).join(', '));setSavedRevision(customer.tags_revision);},[customer.tags_revision]);
  async function save(event){
    event.preventDefault();if(busy)return;setBusy(true);setError('');setMessage('');
    try{const result=await managerRequest(config.customerTags,config.nonce,{action:'save',change:{customer_id:customer.id,revision:savedRevision,tags:tags.split(',').map(tag=>tag.trim()).filter(Boolean)}},new AbortController());setTags(result.records[0].tags.join(', '));setSavedRevision(result.records[0].revision);setMessage('Customer tags saved.');}
    catch(e){setError(e.message||'Tags could not be saved.');}finally{setBusy(false);}
  }
  return <section className="tm-widget"><h3>Customer tags</h3><form className="tm-note-form" onSubmit={save}><label>Tags (comma separated)<input value={tags} onChange={e=>setTags(e.target.value)} maxLength={840} disabled={busy}/></label><p>Use tags to quickly find customers, such as local or regular catering.</p><button className="tm-button tm-primary" disabled={busy}>{busy?'Saving…':'Save tags'}</button>{message&&<p role="status">{message}</p>}{error&&<p role="alert">{error}</p>}</form></section>;
}

function CustomerDiscounts({data,config,money,reload}) {
  const [amount,setAmount]=useState('');
  const [minimum,setMinimum]=useState('');
  const [days,setDays]=useState('30');
  const [reason,setReason]=useState('');
  const [operation,setOperation]=useState(null);
  const [busy,setBusy]=useState(false);
  const [message,setMessage]=useState('');
  const [error,setError]=useState('');
  function pence(value) {
    if(!/^\d{1,4}(?:\.\d{1,2})?$/.test(value))return NaN;
    const [pounds,coins='']=value.split('.');
    return Number(pounds)*100+Number(coins.padEnd(2,'0'));
  }
  async function issue(event) {
    event.preventDefault();if(busy)return;
    const body={customer_id:data.customer.id,amount_pence:pence(amount),minimum_pence:pence(minimum),days:Number(days),reason:reason.trim()};
    if(!Number.isInteger(body.amount_pence)||!Number.isInteger(body.minimum_pence)||body.amount_pence<1||body.amount_pence>5000||body.minimum_pence<body.amount_pence+50){setError('Enter a discount up to £50 and a minimum at least 50p above the discount.');return;}
    const signature=JSON.stringify(body);
    const key=operation?.signature===signature?operation.key:crypto.randomUUID();
    setOperation({signature,key});setBusy(true);setError('');setMessage('');
    try {const result=await managerRequest(config.customerCoupon,config.nonce,{...body,key},new AbortController());setMessage('Discount issued: '+result.code);setOperation(null);setAmount('');setMinimum('');setReason('');reload();}
    catch(e){setError(e.message||'Discount could not be issued. Retry the same offer.');}
    finally{setBusy(false);}
  }
  return <section className="tm-widget"><h3>Account discounts</h3>
    {!data.coupon_enabled&&<p>Discount redemption is paused.</p>}
    {data.coupons?.map(c=><div className="tm-stat" key={c.code}><span>{c.code} · {c.state.toLowerCase()} · {c.percentage_bps?c.percentage_bps/100+'% off up to '+money(c.amount_pence/100,'GBP'):money(c.amount_pence/100,'GBP')+' off'} {money(c.minimum_pence/100,'GBP')} minimum</span><span>Expires {c.expires_at.slice(0,10)}</span></div>)}
    {data.coupon_enabled&&config.customerCoupon&&<form onSubmit={issue}><fieldset className="tm-growth-fields tm-account-offer-fields" disabled={busy}><label>Discount (£)<input value={amount} onChange={e=>setAmount(e.target.value)} inputMode="decimal" required/></label><label>Minimum food spend (£)<input value={minimum} onChange={e=>setMinimum(e.target.value)} inputMode="decimal" required/></label><label>Valid for (days)<input type="number" min="1" max="365" value={days} onChange={e=>setDays(e.target.value)} required/></label><label>Internal reason<input value={reason} onChange={e=>setReason(e.target.value)} minLength={5} maxLength={300} required/></label><button type="submit" className="tm-button tm-primary">{busy?'Issuing…':'Issue discount'}</button></fieldset></form>}
    {error&&<p role="alert">{error}</p>}{message&&<p role="status">{message}</p>}
  </section>;
}
