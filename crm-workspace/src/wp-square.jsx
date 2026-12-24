import React,{useEffect,useState} from 'react';
import {managerRequest} from './wp-request.js';

export function SquareMirror({config,money}){
  const [data,setData]=useState(null),[busy,setBusy]=useState(''),[error,setError]=useState('');
  async function perform(body){setBusy(body.code||'list');setError('');try{setData(await managerRequest(config.squareEndpoint,config.nonce,body,new AbortController(),25000));}catch(e){setError(e.message||'Square draft could not be checked.');}finally{setBusy('');}}
  useEffect(()=>{void perform({action:'list'});},[config.squareEndpoint]);
  return <section className="tm-panel" aria-label="Square order drafts"><div className="tm-heading-row"><div><h2>{data?.live_mode?'Square order drafts':'Square sandbox orders'}</h2><p>Mirror retained native sales as {data?.live_mode?'order drafts':'test order drafts'}. Core keeps the original payment and refund journal.</p></div><button className="tm-button" disabled={!!busy} onClick={()=>void perform({action:'list'})}>Refresh</button></div>
    {data&&!data.configured&&<p className="tm-empty">Approved Square credentials and location mapping are required during commissioning.</p>}{data?.configured&&!data.enabled&&<p className="tm-empty">Inkfire can enable the Square pilot in Add-ons.</p>}
    {data?.orders.map(order=><article className="tm-widget" key={order.public_code}><div className="tm-stat"><strong>{order.public_code}</strong><span>{money(Number(order.total_pence)/100,'GBP')}</span></div><p>{order.state==='DRAFTED'?`Draft created · ${order.external_id}`:order.state==='REVIEW'?'Needs provider review':order.state==='RETRY'?'Handoff uncertain. Check again after retry interval.':'Ready for sandbox export'}</p>{data.configured&&data.enabled&&(!order.state||['QUEUED','RETRY'].includes(order.state))&&<button className="tm-button" disabled={!!busy} onClick={()=>void perform({action:'queue',code:order.public_code})}>{busy===order.public_code?'Checking…':order.state?'Check draft':'Create sandbox draft'}</button>}</article>)}
    {busy==='list'&&<p role="status">Loading Square orders…</p>}{error&&<p role="alert">{error}</p>}
  </section>;
}
