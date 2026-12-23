import {useState} from 'react';
import {managerRequest,useManagerRead} from './wp-request.js';

function Check({item,save,busy}){
  const [active,setActive]=useState(item.active);
  const [verified,setVerified]=useState(item.verified);
  const [note,setNote]=useState(item.note);
  const state=!item.active?'Optional':item.verified?'Verified':item.kind==='hardware'?'Awaiting hardware verification':'To check';
  return <details>
    <summary><strong>{item.title}</strong> · {state}</summary>
    <p>{item.task}</p>
    {item.when && <small>Last saved by {item.by} · {item.when}</small>}
    <form onSubmit={e=>{e.preventDefault();save({key:item.key,active,verified,note});}}>
      {!item.required && <label><input type="checkbox" checked={active} onChange={e=>{setActive(e.target.checked);setVerified(false);}}/> Include in this shop’s checks</label>}
      <label>Test result or next action<textarea value={note} maxLength={300} required={verified} onChange={e=>setNote(e.target.value)} placeholder="Use test references only. No credentials or customer details."/></label>
      {active && <label><input type="checkbox" checked={verified} onChange={e=>setVerified(e.target.checked)}/> Verified for this shop</label>}
      <button disabled={busy || (verified && !note.trim())} className="tm-button tm-primary">Save check</button>
    </form>
  </details>;
}

export function Commissioning({config}){
  const [attempt,reload]=useState(0);
  const result=useManagerRead(config.commissionEndpoint,config.nonce,attempt,'GET');
  const [saved,set]=useState(null);
  const [busy,setBusy]=useState(false);
  const [error,fail]=useState('');
  const data=saved||result?.data;
  async function save(body){
    if(busy)return;
    setBusy(true);fail('');
    try{
      set(await managerRequest(config.commissionEndpoint,config.nonce,{...body,revision:data.revision,site:data.site},new AbortController()));
    }catch(e){fail(e.message);}
    finally{setBusy(false);}
  }
  return <section className="tm-widget tm-commission">
    <h2>Commissioning</h2>
    {(result?.error||error) && <p role="alert">{error||result.error} <button type="button" className="tm-button" onClick={()=>{set(null);fail('');reload(attempt+1);}}>Reload checks</button></p>}
    {data && <>
      <p>{data.site} · Kitchen display is standard. {data.printing?'Printer relay configured.':'Printing is optional.'}</p>
      <p role="status">{busy?'Saving…':(saved?'Saved · ':'')+(data.total-data.pending)+' of '+data.total+' verified'}</p>
      <progress max={data.total} value={data.total-data.pending} aria-label="Commissioning progress"/>
      <p>Include optional equipment only when agreed with the shop. Saving a check never enables a service or opens ordering.</p>
      {data.items.map(item=><Check key={item.key+':'+item.when+':'+item.verified+':'+item.active} item={item} save={save} busy={busy}/>)}
    </>}
    {!data && !result?.error && <p role="status">Loading checks…</p>}
  </section>;
}
