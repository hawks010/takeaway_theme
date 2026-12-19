import React,{useState} from 'react';
import {useManagerRead} from './wp-request.js';
import {Feedback,useWrite} from './care-shared.jsx';
import './team.css';

const accessHelp = {
  takeaway_os_staff: 'See kitchen tickets and mark food preparing or ready.',
  takeaway_os_driver: 'Driver sign-in. Delivery assignment becomes available when native delivery is commissioned.',
  takeaway_os_manager: 'Run orders, manage the menu and view customers and reports.',
  takeaway_os_owner: 'Manage shop settings, operations and team access.'
};

function AccessForm({member,roles,busy,save,cancel}) {
  const [selected,choose]=useState(member?.roles || []);
  const driver=selected.includes('takeaway_os_driver');
  const link=false;
  const unchanged=member && selected.length===member.roles.length && selected.every(k=>member.roles.includes(k));
  function submit(e) {
    e.preventDefault();
    const contact=Object.fromEntries(new FormData(e.currentTarget));
    save({...contact,roles:selected,...(member?{id:member.id,previous:member.roles,...(!selected.length?{revoke:true}:{})}:{invite:true})});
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
      <p aria-live="polite">{!selected.length?(member?'Remove all staff access and sign this person out on every device.':'Choose at least one role.'):member?'Saving signs this person out on all devices.':link?'Send a one-time link by email or share it by text.':'WordPress will send a password setup email.'}</p>
      {member&&<button type="button" className="tm-button" disabled={busy} onClick={cancel}>Cancel</button>}
      <button className="tm-button tm-primary" disabled={busy||(!member&&!selected.length)||unchanged}>{busy?'Saving…':member?(selected.length?'Save access':'Revoke staff access'):link?'Create driver link':'Send invitation'}</button>
    </div>
  </form>;
}

export function Team({config,go}) {
  const [query,refresh]=useState({});
  const result=useManagerRead(config.team,config.nonce,query);
  const [editing,edit]=useState(null);
  const {run,busy,message}=useWrite({...config,care:config.team});
  const data=result?.data;
  function save(body) {
    edit(body.id || null);
    run(body,next=>{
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
      <AccessForm roles={data.grantable} busy={busy} save={save}/>
      {!editing && <Feedback message={message}/>}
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
        {editing===m.id&&<><AccessForm roles={data.grantable} member={m} busy={busy} cancel={()=>edit(null)} save={save}/><Feedback message={message}/></>}
      </div>)}
    </section>
  </div>;
}
