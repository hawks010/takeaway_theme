import React,{useState} from 'react';
import {managerRequest,useManagerRead} from './wp-request.js';
import './care.css';

export function Feedback({message}) {
  return message && <p role={message.error?'alert':'status'}>{message.text}</p>;
}
export function useWrite(config) {
  const [busy,setBusy]=useState(false),[message,set]=useState(null);
  async function run(body,done) {
    if(busy)return;
    setBusy(true);set(null);
    try {
      const data=await managerRequest(config.care,config.nonce,body,new AbortController(),30000);
      set({text:done(data)});
    } catch(e){set({error:true,text:e.name==='AbortError'?'Request timed out. Refresh to check before trying again.':e.message});}
    finally {setBusy(false);}
  }
  return {busy,run,message};
}

export function Preferences({config,email='',profile}) {
  const [prefs,change]=useState(profile.preferences);
  const {run,busy,message}=useWrite(config);
  return <section className="care-box">
    <h3>Food allergies</h3>
    <p className={prefs.allergies?'care-warning':''}>{prefs.allergies||'No saved allergy information. Check for each order.'}</p>
    {prefs.alcohol&&<p><b>Date of birth</b> {prefs.dob||'Not supplied'} · Self-reported. Check ID separately.</p>}
    {profile.canEdit?<details><summary>Edit {prefs.alcohol?'allergies and birth date':'allergy information'}</summary>
      <form onSubmit={e=>{e.preventDefault();const form=e.currentTarget;run({action:'preferences',email,version:prefs.version,...Object.fromEntries(new FormData(form))},next=>{change(next);return 'Details saved.';});}}>
        <label>Allergies<textarea name="allergies" defaultValue={prefs.allergies} rows={3} maxLength={500}/></label>
        <small>Leave blank to remove. Always confirm allergies directly with the kitchen before ordering.</small>
        <label className="care-check"><input name="consent" type="checkbox"/>{email?'The customer agreed to store these details and share them with the kitchen.':'I agree to the shop saving my allergy information and sharing it with the kitchen for my orders.'}</label>
        {prefs.alcohol&&<label>Date of birth (optional)<input type="date" name="dob" defaultValue={prefs.dob}/></label>}
        <button disabled={busy} className="tm-button tm-primary">Save details</button>
        <Feedback message={message}/>
      </form>
    </details>:!profile.linked&&<small>Guest checkout · Check individual order notes for allergy requests.</small>}
  </section>;
}
export function Visits({items}) {
  return items?.length>0?<section className="care-box"><h3>Table bookings</h3>
    {items.map((r,i)=><p key={i}><b>{r.status}</b> · {r.slot.replace('T',' ')} · Party of {r.party} {r.branch}</p>)}
  </section>:null;
}

function Thread({row,staff,config,refresh,openProfile}) {
  const {run,busy,message}=useWrite(config);
  const [earlier,setEarlier]=useState([]),[older,setOlder]=useState(row.older_messages);
  const messages=config.engine==='core'?[...earlier,...row.messages].filter((m,i,all)=>all.findIndex(x=>x.revision===m.revision)===i):row.messages;
  const loadOlder=()=>run({action:'older',id:row.id,before:messages[0].revision},data=>{setEarlier(previous=>[...data.messages,...previous]);setOlder(data.older_messages);return 'Earlier messages loaded.';});
  const send=b=>run({action:'reply',id:row.id,revision:row.revision,...b},()=>{refresh();return 'Updated.';});
  return <details className="care-thread">
    <summary>#{row.id} · {row.topic} {staff&&' · '+row.name} <strong data-status={row.status}>{row.status}</strong></summary>
    {staff&&<p>{row.linked&&openProfile?<button type="button" className="tm-button" onClick={()=>openProfile(config.engine==='core'?row.customer_id:row.email)}>View profile</button>:
      row.linked?'Account':'Guest · unverified'} <a href={'mailto:'+row.email}>{row.email}</a></p>}
    {older&&config.engine==='core'&&<button type="button" className="tm-button" disabled={busy} onClick={loadOlder}>Older messages</button>}
    {messages.map((m,i)=><blockquote key={i}><b>{m.by}</b> · {new Date(m.time*1000).toLocaleString('en-GB')}<p>{m.text}</p></blockquote>)}
    {row.status!=='Closed'&&row.linked&&<form onSubmit={e=>{e.preventDefault();send({text:e.currentTarget.elements.text.value});}}>
      <label>{staff?'Reply in the customer’s account':'Reply to the shop'}<textarea name="text" required rows={3} maxLength={4000}/></label>
      <button className="tm-button tm-primary" disabled={busy}>Post reply</button>
    </form>}
    {staff&&<button className="tm-button" disabled={busy} onClick={()=>send({status:row.status==='Closed'?'Open':'Closed'})}>{row.status==='Closed'?'Reopen':'Close request'}</button>}
    <Feedback message={message}/>
  </details>;
}
export function useAlerts(config,visible=true) {
  const [alerts,update]=useState(null);
  React.useEffect(()=>{
    if (!config.care || config.ticketsOnly || !visible) return;
    let current, scheduled;
    function load() {
      if (document.hidden) return;
      current?.abort();
      const request=current=new AbortController();
      managerRequest(config.care,config.nonce,{action:'alerts'},request)
        .then(data=>{if(current===request)update(data);})
        .catch(()=>{if(current===request)update(null);});
    }
    // On Core, keep optional support polling off the initial request burst and
    // offset its 30s cadence from the order desk's 20s freshness challenge.
    // The kitchen screen never displays these alerts and needs no extra poll.
    const schedule=()=>{
      clearTimeout(scheduled);
      if(config.engine==='core')scheduled=setTimeout(load,5000);
      else load();
    };
    schedule();
    const timer=setInterval(schedule,30000);
    document.addEventListener('visibilitychange',schedule);
    window.addEventListener('ttos-ticket-change',schedule);
    return ()=>{
      clearInterval(timer);clearTimeout(scheduled);current?.abort();current=null;
      document.removeEventListener('visibilitychange',schedule);
      window.removeEventListener('ttos-ticket-change',schedule);
    };
  },[config.care,config.nonce,config.ticketsOnly,config.engine,visible]);
  return alerts;
}

function LogCall({config,email,linked,profileEmail,created}) {
  const {run,busy,message}=useWrite(config);
  const operation=React.useRef(null);
  function submit(event) {
    event.preventDefault();
    const form=event.currentTarget;
    const fields=Object.fromEntries(new FormData(form));
    if(config.engine==='core' && !operation.current)operation.current=crypto.randomUUID();
    const body=config.engine==='core'?{...fields,customer_id:email,email:profileEmail||fields.email,operation_key:operation.current}:{...fields,email:email||fields.email};
    run({...body,action:'log_call',attach:!!linked&&fields.attach==='on'},result=>{
      operation.current=null;
      form.reset();
      form.closest('details').open=false;
      created();
      return 'Ticket #'+result.id+' created.';
    });
  }
  return <div>
    <details><summary>Log a phone enquiry</summary>
      <form onSubmit={submit} onChange={()=>{if(!busy)operation.current=null;}}>
        {!email&&<label>Contact email<input type="email" name="email" required maxLength={254}/></label>}
        <label>Subject<input name="topic" required maxLength={190}/></label>
        <label>Enquiry<textarea name="text" required rows={3} maxLength={4000}/></label>
        {linked?<label className="care-check"><input name="attach" type="checkbox"/>I verified the caller. Show this ticket and replies in {profileEmail||email}’s account.</label>:
          <small>Guest ticket. To share a conversation with a customer, log it from their verified profile.</small>}
        <button disabled={busy} className="tm-button tm-primary">{busy?'Saving…':'Create ticket'}</button>
      </form>
    </details>
    <Feedback message={message}/>
  </div>;
}

export function Inbox({config,email='',staff=false,openProfile,counts,linked=false,profileEmail=''}) {
  const [query,set]=useState({action:'tickets',...(config.engine==='core'?{customer_id:email}:{email}),page:1,status:'',search:''});
  const result=useManagerRead(config.care,config.nonce,query);
  const refresh=(reset=false)=>{
    set({...query,...(reset?{page:1,status:'',search:''}:{})});
    window.dispatchEvent(new Event('ttos-ticket-change'));
  };
  const data=result?.data;
  const [stale,flag]=useState(false);
  const previous=React.useRef();
  React.useEffect(()=>{
    if (!counts) return;
    const key=JSON.stringify(counts);
    if(previous.current && previous.current!==key && data)flag(true);
    previous.current=key;
  },[counts,data]);
  React.useEffect(()=>{flag(false);},[query]);
  React.useEffect(()=>{
    if(staff)return;
    const reload=()=>{if(location.hash==='#ttos-care')set(q=>({...q,page:1}));};
    window.addEventListener('hashchange',reload);
    return ()=>window.removeEventListener('hashchange',reload);
  },[staff]);
  return <section className="care-box">
    <div className="care-line"><h3>{staff?'Support tickets':'My messages'}</h3><button className="tm-button" onClick={()=>refresh()}>Refresh</button></div>
    {stale&&<p role="status">Ticket counts changed. Refresh to see the latest messages.</p>}
    {staff&&<LogCall config={config} email={email} linked={linked} profileEmail={profileEmail} created={()=>refresh(true)}/>}
    {staff&&!email&&<>
      <div className="care-filters" role="group" aria-label="Ticket status">
        {['','Open','Answered','Closed'].map(status=>{
          const count=counts&&(status?counts[status]:Object.values(counts).reduce((n,v)=>n+v,0));
          return <button key={status} type="button" className="tm-button" aria-pressed={query.status===status}
            onClick={()=>set({...query,status,page:1})}>{status||'All tickets'} {count}</button>;
        })}
      </div>
      <form key={query.search} className="care-line care-search" onSubmit={e=>{e.preventDefault();set({...query,search:e.currentTarget.elements.search.value.trim(),page:1});}}>
        <label>Find a ticket<input type="search" name="search" defaultValue={query.search} placeholder="Name, email, subject or #" maxLength={190}/></label>
        <button className="tm-button">Search</button>
        {query.search&&<button className="tm-button" type="button" onClick={()=>set({...query,search:'',page:1})}>Clear</button>}
      </form>
    </>}
    {!result?<p role="status">Loading messages…</p>:result.error?<p role="alert">{result.error}</p>:!data.tickets.length?
      <p role="status">{query.search||query.status?'No tickets match this filter.':staff?'No tickets yet. Website enquiries and phone calls will appear here.':'No messages yet. Contact the shop using your account email to start a conversation.'}</p>:data.tickets.map(row=>
      <Thread row={row} key={row.id} staff={staff} config={config} refresh={refresh} openProfile={openProfile}/>)}
    {query.page>1&&<button className="tm-button" onClick={()=>set({...query,page:query.page-1})}>Previous tickets</button>}
    {data?.more&&<button className="tm-button" onClick={()=>set({...query,page:query.page+1})}>More tickets</button>}
    {!staff&&<a href={config.contact}>Contact the shop</a>}
  </section>;
}
