import React,{useState} from 'react';
import {createRoot} from 'react-dom/client';
import {managerRequest,useManagerRead} from './wp-request.js';
import {Inbox,Preferences,Visits} from './care-shared.jsx';
function AccountCare({config}) {
  const [query,set]=useState({action:'profile'});
  const result=useManagerRead(config.care,config.nonce,query);
  return <div className="care-grid">
    <Inbox config={config}/>
    {result?.data?<><Preferences config={config} profile={result.data}/><Ratings config={config} orders={result.data.deliveries||[]}/><Visits items={result.data.bookings}/></>:result?.error?<button onClick={()=>set({...query})}>Retry profile</button>:<p>Loading preferences…</p>}
  </div>;
}
const root=document.getElementById('ttos-care');
if(root) createRoot(root).render(<AccountCare config={{...root.dataset,care:root.dataset.url}}/>);

function Ratings({orders,config}) {
  const [states,set]=useState({});
  async function rate(e,id) {
    e.preventDefault();
    const score=new FormData(e.currentTarget).get('score');
    set(s=>({...s,[id]:'Saving'}));
    try {
      await managerRequest(config.care,config.nonce,{action:'rate_delivery',order:id,score},new AbortController());
      set(s=>({...s,[id]:'Thank you'}));
    } catch(err){set(s=>({...s,[id]:err.message}));}
  }
  if(!orders.length)return null;
  return <section className="care-box"><h3>How was your delivery?</h3>{orders.map(o=><form key={o.id} onSubmit={e=>rate(e,o.id)}>
    <strong>Order #{o.number}</strong>
    {states[o.id]!=='Thank you' && <><label>Driver rating <select required name="score"><option value="">Rate your driver</option>{[5,4,3,2,1].map(n=><option key={n} value={n}>{n} out of 5</option>)}</select></label>
    <button disabled={states[o.id]==='Saving'}>Send rating</button></>}
    <span role="status">{states[o.id]}</span>
  </form>)}</section>;
}
