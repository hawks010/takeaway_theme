import {ShareLink} from './wp-drivers.jsx';
import './team.css';
import React,{useEffect,useState} from 'react';
import {Mail,Phone,RefreshCw} from 'lucide-react';
import {useManagerRead,managerRequest} from './wp-request.js';
import {Feedback,useWrite,Preferences,Inbox,Visits} from './care-shared.jsx';
import {OrderSheet} from './wp-order-sheet.jsx';

function History({email,config,money}) {
  const [page,setPage]=useState(1),[detail,show]=useState(null),[tick,refresh]=useState(0);
  const [result,set]=useState(null),[error,fail]=useState('');
  useEffect(()=>{
    const c=new AbortController();
    let busy=false;
    async function read(){
      if(busy)return;
      busy=true;
      try {
        const data=await managerRequest(config.care,config.nonce,{action:'orders',email,page},c);
        if(!c.signal.aborted){set({...data,at:new Date()});fail('');}
      }catch(e){if(!c.signal.aborted||e.name==='AbortError')fail('Order update interrupted. Refresh for the latest status.');}
      finally{busy=false;}
    }
    read();
    const timer=setInterval(()=>{if(!document.hidden)read();},15000);
    return ()=>{clearInterval(timer);c.abort();};
  },[config.care,config.nonce,email,page,tick]);
  const item=o=><article key={o.id} className="care-order">
    <div className="care-line"><strong>#{o.number} · {o.date}</strong><b>{money(o.total,o.currency)}</b></div>
    <p>{o.summary}</p>
    <p><b>{o.stage.startsWith('ttos-')?o.stage.slice(5).replace('out','out for delivery'):o.woo_status}</b> · {o.method} {o.venue} {o.requested_time?.replace('T',' ')} {o.driver&&' · '+o.driver.name} {o.eta&&' · ETA '+o.eta}</p>
    {o.address&&<p>{o.address}</p>}
    <p>{o.payment||'Payment method pending'} · {o.pay}{o.refunded>0&&' · Refunded '+money(o.refunded,o.currency)}</p>
    {o.allergy_note&&<p className="care-warning">Allergy mentioned in the order note. Check before cooking.</p>}
    {result.canOpen&&<button type="button" className="tm-button" onClick={()=>show(o.id)}>View order #{o.number}</button>}
  </article>;
  return <>
    <section className="care-box care-live"><div className="care-line"><h3>Live orders</h3><button type="button" className="tm-button" onClick={()=>refresh(tick+1)}><RefreshCw size={14}/> Refresh</button></div>
      {error&&<p role="alert">{error}</p>}
      {result?<><small>Updated {result.at.toLocaleTimeString('en-GB')} · Every 15 seconds</small>{result.live.length?result.live.map(item):<p>No orders in progress.</p>}</>:!error&&<p>Loading orders…</p>}
    </section>
    {result&&<section className="care-box"><h3>Previous orders</h3>{result.history.length?result.history.map(item):<p>No previous orders.</p>}
      {page>1&&<button className="tm-button" onClick={()=>setPage(page-1)}>Newer</button>}
      {result.more&&<button className="tm-button" onClick={()=>setPage(page+1)}>Older</button>}
    </section>}
    {detail&&<OrderSheet key={detail} orderId={detail} money={money} config={config} onClose={()=>show(null)} onChanged={()=>refresh(t=>t+1)}/>}
  </>;
}

function Coupon({config,email='',onIssued}) {
  const {run,busy,message}=useWrite(config);
  return <details><summary>{email?'Issue a personal coupon':'Create a group coupon'}</summary>
    <form onSubmit={e=>{e.preventDefault();const form=e.currentTarget;run({action:email?'coupon':'campaign',email,...Object.fromEntries(new FormData(form))},r=>{form.reset();onIssued?.();return 'Created '+r.code+'. No email sent.'+(r.recorded===false?' History not updated.':'');});}}>
      {!email&&<><label>Campaign name<input name="name" required maxLength={90}/></label><label>Audience<select name="segment"><option value="marketing">All opted-in customers</option>{config.segments&&['new','regular','vip','dormant'].map(k=><option key={k} value={k}>{k} · opted in</option>)}</select></label></>}
      <label>Discount<select name="type"><option value="percent">Percentage</option><option value="fixed_cart">Fixed amount</option></select></label>
      <label>Amount<input name="amount" type="number" min="0.01" step="0.01" required/></label>
      <label>Days valid<input name="days" type="number" defaultValue="14" min="1" max="365" required/></label>
      <button className="tm-button tm-primary" disabled={busy}>Create WooCommerce coupon</button>
      <Feedback message={message}/>
    </form>
  </details>;
}

function Rewards({config,email,profile}) {
  const [balance,set]=useState(profile.points);
  const {run,busy,message}=useWrite(config);
  if(balance==null&&!config.campaignUrl)return null;
  return <section className="care-box"><h3>Rewards</h3>
    {balance!=null&&<details><summary>{balance} points · Adjust balance</summary>
      <form onSubmit={e=>{e.preventDefault();const f=e.currentTarget;run({action:'points',balance,email,...Object.fromEntries(new FormData(f))},r=>{set(r.points);f.reset();return 'Balance updated.';});}}>
        <label>Points to add or subtract<input type="number" name="amount" min="-100000" max="100000" required/></label>
        <label>Reason<input name="reason" required maxLength={180}/></label>
        <button className="tm-button" disabled={busy}>Apply adjustment</button><Feedback message={message}/>
      </form></details>}
    {profile.ledger?.length>0&&<details><summary>Recent points history</summary>{profile.ledger.map((r,i)=><p key={i}>{r.date} · {r.points} · {r.note}</p>)}</details>}
    {config.campaignUrl&&<Coupon config={config} email={email}/>}
  </section>;
}

function ContactEditor({config,email,p,reload}){
  const {run,busy,message}=useWrite(config);
  return <details><summary>Tags, contact details & marketing</summary>
    <form onSubmit={e=>{e.preventDefault();run({action:'contact',email,version:p.contactVersion,...Object.fromEntries(new FormData(e.currentTarget))},()=>{
      reload();return 'Profile updated.';
    });}}>
      <label>Tags<input name="tags" defaultValue={p.tags} maxLength={200}/></label>
      {p.linked?<small>Contact details come from the customer’s WooCommerce account.</small>:
        [['name','Name'],['phone','Phone'],['postcode','Postcode'],['birthday','Useful date']].map(([key,title])=><label key={key}>{title}<input name={key} defaultValue={p[key]} maxLength={120}/></label>)}
      <label className="care-check"><input name="marketing" type="checkbox" defaultChecked={p.marketing}/> Marketing permission recorded</label>
      <label className="care-check"><input name="confirmed" type="checkbox"/> The customer asked to change marketing permission</label>
      <button className="tm-button" disabled={busy}>Save profile</button><Feedback message={message}/>
    </form>
  </details>;
}

export function CarePanel({config,email,money,children}) {
  const [query,set]=useState({action:'profile',email});
  const result=useManagerRead(config.care,config.nonce,query);
  const p=result?.data;
  return <div className="care-body">
    {result?.error?<p role="alert">{result.error} <button className="tm-button" onClick={()=>set({...query})}>Retry</button></p>:!p?<p>Loading contact details…</p>:<>
      <div className="care-contact">{p.phone&&<a className="tm-button tm-primary" href={'tel:'+p.phone.replace(/[^+0-9]/g,'')}><Phone size={17}/>{p.phone}</a>}
        <a className="tm-button" href={'mailto:'+email}><Mail size={17}/>{email}</a>
        <small>{p.linked?'Customer account':'Guest'} · Marketing {p.marketing?'opted in':'off'}</small>
      </div>
      <div className="care-grid"><section className="care-box"><h3>Addresses</h3>
        {p.addresses.map(a=><p key={a}>{a}</p>)}{!p.addresses.length&&<p>No address recorded.</p>}
        <h3>Payment methods</h3>{p.methods.map((m,i)=><p key={i}>{m}</p>)}{!p.methods.length&&<p>No saved cards. See payment methods on orders.</p>}
        {p.tags&&<p>Tags · {p.tags}</p>}
        <ContactEditor config={config} p={p} email={email} reload={()=>set({...query})}/>
      </section><Preferences config={config} email={email} profile={p}/></div>
    </>}
    <History config={config} email={email} money={money}/>
    <div className="care-grid"><Inbox config={config} email={email} staff linked={!!p?.linked}/>{p&&<><Rewards config={config} email={email} profile={p}/><Visits items={p.bookings}/></>}</div>
    {children}
  </div>;
}

function ImportForm({config}) {
  const [message,set]=useState(null),[busy,start]=useState(false);
  async function upload(e){
    e.preventDefault();
    const f=e.currentTarget;
    start(true);set(null);
    try{
      const res=await fetch(config.care,{method:'POST',mode:'same-origin',headers:{'X-WP-Nonce':config.nonce},body:new FormData(f)});
      const data=await res.json();
      if(!res.ok)throw new Error(data.message);
      set({text:data.processed+' profiles processed · '+data.skipped+' skipped. '+(data.warnings||[]).slice(0,3).join(' ')});f.reset();
    }catch(e){set({error:true,text:e.message||'Check the upload.'});}finally{start(false);}
  }
  return <section className="care-box"><h3>Customer CSV</h3>
    <a href={config.exportCustomers}>Download customer records</a><p>Includes private notes. Keep the file secure.</p>
    <form onSubmit={upload}><input type="hidden" name="action" value="import"/>
      <label>Import profiles · CSV up to 2 MB<input type="file" name="customer_csv" accept=".csv" required/></label>
      <small>Include an email column. Matching profiles will be updated.</small>
      <button className="tm-button" disabled={busy}>Import CSV</button><Feedback message={message}/>
    </form></section>;
}

function Schedule({config,data,reload}){
  const {run,busy,message}=useWrite(config);
  return <section className="care-box"><h3>Scheduled offers</h3>
    <p>Enter the code at checkout. One use per customer. Shop time · {data.zone}</p>
    <details><summary>Schedule a code</summary>
      <form onSubmit={e=>{e.preventDefault();const f=e.currentTarget;run({action:'promotion',...Object.fromEntries(new FormData(f))},()=>{
        f.reset();reload();return 'Offer saved.';
      });}}>
        <label>Code<input required name="code" pattern="[A-Za-z0-9_\-]{3,32}"/></label>
        <label>Percentage off<input name="percent" required type="number" min="1" max="100"/></label>
        <label>Starts<input name="start" type="datetime-local" required/></label>
        <label>Ends<input name="end" type="datetime-local" required/></label>
        <label className="care-check"><input type="checkbox" name="first"/> First order only</label>
        <button className="tm-button" disabled={busy}>Schedule offer</button>
      </form>
    </details>
    {data.offers.map(o=><p key={o.id}><b>{o.code}</b> · {o.percent}% {o.first&&'· First order only'} · {o.window}
      <button className="tm-button" disabled={busy} onClick={()=>run({action:'promotion',promotion_id:o.id,pause:!o.paused},()=>{reload();return 'Updated.';})}>
        {o.paused?'Resume':'Pause'} {o.code}</button></p>)}
    <Feedback message={message}/>
  </section>;
}

export function Tools({config}) {
  const [query,set]=useState({action:'tools'});
  const result=useManagerRead(config.care,config.nonce,query);
  const {run,busy,message}=useWrite(config);
  const data=result?.data;
  return <div className="care-body"><div className="care-grid">
    <ImportForm config={config}/>
    {data?.offers&&<Schedule config={config} data={data} reload={()=>set({...query})}/>}
    {result?.error&&<p role="alert">{result.error}</p>}
    {data?.settings&&<section className="care-box"><h3>Age-restricted sales</h3>
      <label className="care-check"><input type="checkbox" checked={data.alcohol} disabled={busy} onChange={e=>run({action:'alcohol',enabled:e.target.checked},()=>{set({...query});return 'Preference saved.';})}/> This shop sells alcohol</label>
      <p>Show an optional date of birth on customer accounts. Staff must still check ID.</p><Feedback message={message}/></section>}
    {config.campaignUrl&&<section className="care-box"><h3>Campaign coupons</h3><Coupon config={config} onIssued={()=>set({...query})}/>
      {data?.campaigns.map((c,i)=><p key={i}><b>{c.code}</b> · {c.name} · {c.email_count} customers</p>)}
    </section>}
  </div></div>;
}

const accessHelp = {
  takeaway_kitchen: 'See kitchen tickets and mark food preparing or ready.',
  ttos_driver: 'See assigned deliveries, directions and customer phone numbers.',
  takeaway_manager: 'Run orders, manage the menu and view customers and reports.',
  takeaway_owner: 'Manage shop settings, operations and team access.'
};

function AccessForm({member,roles,busy,save,cancel}) {
  const [selected,choose]=useState(member?.roles || []);
  const driver=selected.includes('ttos_driver');
  const link=driver && selected.length===1;
  const unchanged=member && selected.length===member.roles.length && selected.every(k=>member.roles.includes(k));
  function submit(e) {
    e.preventDefault();
    const contact=Object.fromEntries(new FormData(e.currentTarget));
    save({...contact,roles:selected,...(member?{id:member.id,previous:member.roles}:{invite:true})});
  }
  return <form className="team-form" aria-label={member?'Change access':'Invite staff'} onSubmit={submit}>
    {!member && <div className="team-fields">
      <label>Full name<input name="name" autoComplete="off" required maxLength={80}/></label>
      <label>Staff email{link?' (or mobile)':''}<input name="email" type="email" autoComplete="off" required={!link} maxLength={100}/></label>
      {driver && <label>Mobile number{link?' (or email)':' (optional)'}<input name="phone" type="tel" autoComplete="off" maxLength={30}/></label>}
    </div>}
    <fieldset disabled={busy}>
      <legend>Access</legend>
      <p>{Object.keys(roles).length===1?'You can invite drivers only.':'Select all that apply. One person can have several roles.'}</p>
      {Object.entries(roles).map(([key,label])=><label key={key} className="team-option">
        <input type="checkbox" checked={selected.includes(key)} onChange={e=>choose(e.target.checked?[...selected,key]:selected.filter(k=>k!==key))}/>
        <span><strong>{label}</strong><small>{accessHelp[key]}</small></span>
      </label>)}
    </fieldset>
    <div className="team-submit">
      <p aria-live="polite">{!selected.length?'Choose at least one role.':member?'Saving signs this person out on all devices and expires driver links.':link?'Send a one-time link by email or share it by text.':driver?'One staff password covers the shop and deliveries. No shareable sign-in link.':'They’ll receive an email to set their password.'}</p>
      {member&&<button type="button" className="tm-button" disabled={busy} onClick={cancel}>Cancel</button>}
      <button className="tm-button tm-primary" disabled={busy||!selected.length||unchanged}>{busy?'Saving…':member?'Save access':link?'Create driver link':'Send invitation'}</button>
    </div>
  </form>;
}

export function Team({config,go}) {
  const [query,refresh]=useState({});
  const result=useManagerRead(config.team,config.nonce,query);
  const [editing,edit]=useState(null);
  const [share,show]=useState(null);
  const {run,busy,message}=useWrite({...config,care:config.team});
  const data=result?.data;
  function save(body) {
    edit(body.id || null);
    show(null);
    run(body,next=>{
      if(next.link) show({...next,name:body.name});
      edit(null);
      refresh({});
      return next.message;
    });
  }
  if(result?.error)return <p role="alert">{result.error} <button className="tm-button" onClick={()=>refresh({})}>Try again</button></p>;
  if(!data)return <p role="status">Loading team…</p>;
  return <div className="team-page">
    <section className="care-box">
      <h2>Invite staff</h2>
      <AccessForm roles={data.roles} busy={busy} save={save}/>
      {!editing && <Feedback message={message}/>}
      {share && <ShareLink share={share} onClose={()=>show(null)}/>}
    </section>
    <section className="care-box">
      <div className="care-line"><h2>Shop team</h2>
        {config.driversEndpoint&&<button className="tm-button" onClick={()=>go('drivers')}>Driver operations</button>}
      </div>
      {!data.members.length && <p>No staff to show yet. Invitations will appear here.</p>}
      {data.members.map(m=><div key={m.id} className="team-member">
        <div className="care-line"><div><strong>{m.name}</strong><small>{[m.email,m.phone].filter(Boolean).join(' · ')}</small></div>
          <span>{m.roles.map(k=>data.roles[k]).join(' + ')}</span>
          {m.editable && editing!==m.id && <button className="tm-button" disabled={busy} onClick={()=>edit(m.id)}>Edit access</button>}
        </div>
        {editing===m.id&&<><AccessForm roles={data.roles} member={m} busy={busy} cancel={()=>edit(null)} save={save}/><Feedback message={message}/></>}
      </div>)}
    </section>
  </div>;
}
