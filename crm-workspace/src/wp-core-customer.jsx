import React, {useEffect,useState} from 'react';
import { managerRequest } from './wp-request.js';
import { Inbox } from './care-shared.jsx';

/** The native customer data uses the existing manager's profile and order sections. */
export function CoreCustomerProfile({data,config,money}) {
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
    load();
    const timer=setInterval(()=>{if(!document.hidden)load();},15000);
    return()=>{controller.abort();clearInterval(timer);};
  },[config.customerOrders,config.nonce,customer.id,page,revision]);
  const order=o=><article className="tm-widget" key={o.public_id}>
    <div className="tm-stat"><b>{o.number}</b><strong>{money(o.total,o.currency)}</strong></div>
    <p>{o.summary}</p><p>{o.stage.replaceAll('_',' ')} · {o.payment.replaceAll('_',' ')}</p>
    <p>Collection {o.slot} UTC{ o.refunded>0?' · Refunded '+money(o.refunded,o.currency):''}</p>
  </article>;
  return <div className="tm-core-profile">
    <section className="tm-widget"><h3>Contact details</h3><p>{customer.linked?'Registered account':'Guest order · Contact details unverified'}</p>
      {customer.email&&<p><a href={'mailto:'+customer.email}>{customer.email}</a></p>}
      {customer.phone&&<p><a href={'tel:'+customer.phone.replace(/[^\d+]/g,'')}>{customer.phone}</a></p>}
      <p>Marketing permission · {customer.marketing?'Opted in':'Not recorded'}</p>
      {data.addresses.length>0&&<details><summary>Saved delivery addresses</summary>{data.addresses.map(a=><p key={a.id}>{[a.label,a.recipient,a.line1,a.line2,a.town,a.postcode].filter(Boolean).join(', ')}</p>)}</details>}
    </section>
    <section className="tm-widget"><div className="tm-widget-heading"><h3>Live orders</h3><button className="tm-button" onClick={()=>refresh(n=>n+1)}>Refresh</button></div>
      {error&&<p role="alert">{error}</p>}{history.live.length?history.live.map(order):<p>No orders in progress.</p>}
      {history.live_more&&<p>Additional active orders are available in the Orders workspace.</p>}
    </section>
    <section className="tm-widget"><h3>Previous orders</h3>
      {history.history.length?history.history.map(order):<p>No previous orders.</p>}
      {page>1&&<button className="tm-button" onClick={()=>setPage(n=>n-1)}>Newer</button>}
      {history.more&&<button className="tm-button" onClick={()=>setPage(n=>n+1)}>Older</button>}
    </section>
    {config.care&&customer.linked&&<Inbox config={config} email={customer.id} profileEmail={customer.email} linked staff/>}
  </div>;
}
