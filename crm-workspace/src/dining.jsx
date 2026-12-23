import { useState } from 'react';
import { createRoot } from 'react-dom/client';

function Dining({config}) {
  const [state,set]=useState('');
  const [error,fail]=useState('');
  const branches=JSON.parse(config.branches);
  async function submit(e) {
    e.preventDefault();
    if(state==='busy')return;
    const body=Object.fromEntries(new FormData(e.currentTarget));
    set('busy');fail('');
    try {
      const endpoint=new URL(config.book,window.location.href);
      if(endpoint.origin!==window.location.origin)throw new Error('Invalid booking endpoint');
      const res=await fetch(endpoint,{method:'POST',mode:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json',...(config.nonce?{'X-WP-Nonce':config.nonce}:{})},body:JSON.stringify(body)});
      const data=await res.json();
      if(!res.ok || !data.requested){fail(data.message||'Please call the shop to check availability.');set('');}
      else set('sent');
    }catch{set('');fail('Please call the shop to check whether your request arrived.');}
  }
  return <>
    {config.table && <aside><strong>{config.table}</strong> · Choose collection and confirm your table at checkout. <a href={config.leave}>Leave table</a></aside>}
    {config.book && <details><summary>Request a table</summary>
      {state==='sent'?<p role="status">Request received. Please wait for the team to confirm by phone.</p>:
      <form onSubmit={submit}>
        <p>Allow 90 minutes for your visit. We’ll use your number to confirm your request.</p>
        {branches.length>0 && <label>Branch<select required name="branch"><option value="">Choose a branch</option>{branches.map(b=><option key={b}>{b}</option>)}</select></label>}
        <label>Name<input name="name" autoComplete="name" required maxLength="80"/></label>
        <label>Phone<input type="tel" name="phone" autoComplete="tel" required maxLength="24"/></label>
        <label>Guests<input type="number" name="party" required min="1" max="30" defaultValue="2"/></label>
        <label>Arrival time (UK, in 15-minute steps)<input name="slot" type="datetime-local" step="900" required/></label>
        {error && <p role="alert">{error}</p>}
        <button disabled={state==='busy'}>{state==='busy'?'Sending…':'Request a table'}</button>
      </form>}
    </details>}
  </>;
}
const root=document.getElementById('ttos-dining');
if(root) {
  const anchor=document.querySelector(root.dataset.table?'main':'footer.sfoot, main footer');
  if(anchor)anchor.before(root);
  createRoot(root).render(<Dining config={root.dataset}/>);
}
