import React,{useEffect,useState} from 'react';
import { schedulePolling } from './polling.js';
import {managerRequest,useManagerRead} from './wp-request.js';

export function Notifications({config,go}) {
  return <NotificationList key={config.notifications} config={config} go={go}/>;
}

function NotificationList({config,go}) {
  const [query,refresh]=useState({action:'list'}),[message,setMessage]=useState(''),[busy,setBusy]=useState(false);
  const result=useManagerRead(config.notifications,config.nonce,query);
  const [last,setLast]=useState(null);
  const denied=result?.status===401||result?.status===403;
  const current=Array.isArray(result?.data?.items)&&Number.isInteger(result.data.unread)
    &&result.data.items.every(item=>item&&typeof item.id==='string'&&typeof item.label==='string'&&typeof item.read==='boolean')
    ?result.data:null;
  useEffect(()=>{
    if(denied)setLast(null);
    else if(current)setLast(current);
  },[current,denied]);
  const data=denied?null:current??last;
  const stale=Boolean(result&&!current);
  function retry(){
    setMessage('');
    refresh({action:'list'});
  }
  useEffect(()=>schedulePolling(config.notifications,30000,()=>{if(!busy)retry();},{immediate:false}),[busy,config.notifications]);
  async function mark(){if(!current||busy)return;setBusy(true);try{await managerRequest(config.notifications,config.nonce,{action:'read',ids:data.items.filter(i=>!i.read).map(i=>i.id)},new AbortController());refresh({action:'list'});setMessage('Notifications marked read.');}catch(e){if(e.status===401||e.status===403){setLast(null);retry();}else setMessage('Could not confirm the read status. Refresh before trying again.');}finally{setBusy(false);}}
  return <section className="tm-panel"><div className="tm-heading-row"><div><h2>Notifications</h2><p>Recent order and customer messages for this shop.</p></div><button className="tm-button" disabled={!current?.unread||busy} onClick={mark}>Mark all read</button></div>
    {stale ? <p role="alert">
      {denied ? 'Access is unavailable. Reload the page and sign in again.' : last ? 'Showing the last available notifications. New orders may be missing.' : 'Notifications unavailable. Check Orders for new tickets.'}
      {' '}<button className="tm-button" onClick={retry}>Retry</button>
    </p> : <p role="status">{message||(!result?'Loading notifications…':`${data.unread} unread`)}</p>}
    {current?.items.length===0&&<p className="tm-empty">No notifications.</p>}{data?.items.map(item=><div className="tm-stat" key={item.id}><div><b>{item.label}{!item.read?' · New':''}</b><p>{item.reference} · {new Date(item.time*1000).toLocaleString('en-GB')}</p></div><button className="tm-button" onClick={()=>go(item.kind==='SUPPORT_MESSAGE'?'customers/tickets':'orders')}>Open</button></div>)}</section>;
}
export function DishCosts({config,money}) {
  const [attempt,reload]=useState(0);const result=useManagerRead(config.dishCosts,config.nonce,attempt,'GET');
  return <section className="tm-widget"><div className="tm-widget-heading"><h2>Dish costs · Last 30 days</h2><button className="tm-button" onClick={()=>reload(n=>n+1)}>Refresh</button></div><p>{result?.data?.scope||'Recorded food costs for paid orders.'}</p>{result?.error&&<p role="alert">{result.error}</p>}{!result&&<p role="status">Loading costs…</p>}{result?.data?.legacy_orders>0&&<p>{result.data.legacy_orders} earlier orders have no cost snapshot.</p>}{result?.data?.dishes.map(row=><div className="tm-stat" key={row.id}><div><b>{row.name}</b><small>{row.units} units · {row.unknown_units} with incomplete costs</small><p>Net sales {money(row.net_sales_pence/100,'GBP')}</p></div><div><strong>{money(row.known_cost_pence/100,'GBP')} known cost</strong><p>{row.margin_percent==null?'Margin unavailable':row.margin_percent.toFixed(1)+'% food margin'}</p></div></div>)}</section>;
}
