import React,{useEffect,useState} from 'react';
import {managerRequest} from './wp-request.js';

export function DirectPilot({config,money}){
  const [data,setData]=useState(null),[busy,setBusy]=useState(''),[error,setError]=useState('');
  async function perform(body){setBusy(body.code||'list');setError('');try{setData(await managerRequest(config.directEndpoint,config.nonce,body,new AbortController(),25000));}catch(e){setError(e.message||'Courier test could not be checked.');}finally{setBusy('');}}
  useEffect(()=>{void perform({action:'list'});},[config.directEndpoint]);
  return <section className="tm-panel" aria-label="Uber Direct sandbox"><div className="tm-heading-row"><div><h2>Uber Direct sandbox</h2><p>Commission test delivery quotes and Robo Courier status using configured fictional addresses. Native customer fulfilment stays in Orders.</p></div><button className="tm-button" disabled={!!busy} onClick={()=>void perform({action:'list'})}>Refresh</button></div>
    {data&&!data.configured&&<p className="tm-empty">Uber Direct sandbox credentials and fictional pickup and dropoff details are required during commissioning.</p>}{data?.configured&&!data.enabled&&<p className="tm-empty">Inkfire can enable the Uber Direct pilot in Add-ons.</p>}
    {data?.orders.map(order=><article className="tm-widget" key={order.public_code}><div className="tm-stat"><strong>{order.public_code}</strong><span>{order.fee_pence===null?'No quote':money(Number(order.fee_pence)/100,'GBP')+' courier quote'}</span></div><p>{order.state==='REVIEW'?'Needs provider review':order.provider_status||order.state||'Ready for a fictional courier test'}</p>{order.quote_expires&&<p>Quote expires {order.quote_expires} UTC</p>}{order.external_id&&<p>Sandbox delivery {order.external_id}</p>}
      {data.configured&&data.enabled&&<div className="tm-actions">{(!order.state||order.state==='QUOTED')&&<button className="tm-button" disabled={!!busy||order.payment_status!=='PAID'||order.kitchen_status!=='READY'} onClick={()=>void perform({action:'quote',code:order.public_code})}>Get test quote</button>}{order.state==='QUOTED'&&<button className="tm-button tm-primary" disabled={!!busy||order.payment_status!=='PAID'||order.kitchen_status!=='READY'} onClick={()=>void perform({action:'dispatch',code:order.public_code})}>Dispatch Robo Courier</button>}{order.external_id&&order.state==='ACTIVE'&&<button className="tm-button" disabled={!!busy} onClick={()=>void perform({action:'status',code:order.public_code})}>Check status</button>}
        {order.last_error==='DIRECT_CANCEL_PENDING' ? <p role="status">Cancellation unconfirmed. Check status before arranging another delivery.</p> :
          order.state==='ACTIVE'&&['pending','pickup'].includes(order.provider_status)&&<button className="tm-button" disabled={!!busy} onClick={()=>void perform({action:'cancel',code:order.public_code})}>Cancel test delivery</button>}
        {order.state==='REVIEW'&&!order.external_id&&<form onSubmit={event=>{
          event.preventDefault();
          void perform({action:'recover',code:order.public_code,delivery_id:new FormData(event.currentTarget).get('delivery_id')});
        }}>
          <label>Sandbox delivery ID<input className="tm-input" name="delivery_id" required maxLength={100} placeholder="del_…" /></label>
          <button className="tm-button" disabled={!!busy}>Verify existing delivery</button>
        </form>}
      </div>}
    </article>)}{busy&&<p role="status">Checking sandbox…</p>}{error&&<p role="alert">{error}</p>}
  </section>;
}
