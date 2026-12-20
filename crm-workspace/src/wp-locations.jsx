import React,{useEffect,useState} from 'react';
import {managerRequest} from './wp-request.js';

export function LocationSwitcher({config}){
  let locations=[];
  try {locations=JSON.parse(config.coreLocations||'[]');}catch{return null;}
  if(!Array.isArray(locations)||locations.length<2)return null;
  return <label className="tm-location-switch"><select aria-label="Switch location" className="tm-button" value={config.coreBranch} onChange={event=>{const url=new URL(window.location.href);url.searchParams.set('branch_id',event.target.value);window.location.assign(url);}}>{locations.map(branch=><option key={branch.id} value={branch.id}>{branch.name}</option>)}</select></label>;
}

export function Locations({config}){
  const [data,setData]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState(''),[notice,setNotice]=useState('');
  const [name,setName]=useState(''),[slug,setSlug]=useState(''),[timezone,setTimezone]=useState('Europe/London'),[vat,setVat]=useState(false),[staff,setStaff]=useState(''),[membership,setMembership]=useState([]);
  async function perform(body,success){setBusy(true);setNotice('');setError('');try{const result=await managerRequest(config.locationEndpoint,config.nonce,body,new AbortController());setData(result);setNotice(success||'');return result;}catch(e){setError(e.message||'Location update failed.');return null;}finally{setBusy(false);}}
  useEffect(()=>{void perform({action:'list'});},[config.locationEndpoint]);
  const selected=data?.staff.find(person=>String(person.id)===staff);
  function choose(id){setStaff(id);setMembership(data.staff.find(person=>String(person.id)===id)?.branches||[]);}
  async function provision(event){event.preventDefault();const result=await perform({action:'create',name,slug,timezone,vat_registered:vat},'Location created in paused mode.');if(result){setName('');setSlug('');}}
  async function assign(event){event.preventDefault();if(!selected)return;const result=await perform({action:'membership',user_id:selected.id,previous:selected.branches,branches:membership},'Location access updated. Staff must sign in again.');if(result){setStaff('');setMembership([]);}}
  return <section className="tm-panel" aria-label="Locations"><div className="tm-heading-row"><div><h2>Locations</h2><p>Provision a location and manage staff access across the business.</p></div><button className="tm-button" disabled={busy} onClick={()=>void perform({action:'list'})}>Refresh</button></div>
    {data&&<div className="tm-tools-grid"><section className="tm-widget"><h3>Existing locations</h3>{data.locations.map(branch=><p key={branch.id}><strong>{branch.name}</strong> · {branch.paused?'Paused':'Active'} · {branch.timezone}</p>)}</section><section className="tm-widget"><h3>Add location</h3><form className="tm-note-form" onSubmit={provision}><label>Location name<input value={name} onChange={e=>setName(e.target.value)} required maxLength={160}/></label><label>Unique slug<input value={slug} onChange={e=>setSlug(e.target.value)} pattern="[a-z0-9][a-z0-9\\-]{1,62}[a-z0-9]" required/></label><label>Timezone<input value={timezone} onChange={e=>setTimezone(e.target.value)} required/></label><label><input type="checkbox" checked={vat} onChange={e=>setVat(e.target.checked)}/> VAT registered</label><button className="tm-button tm-primary" disabled={busy}>Create paused location</button></form></section>
      <section className="tm-widget"><h3>Staff location access</h3><p>Select a member of this location. Their existing staff roles apply in every assigned location.</p><form className="tm-note-form" onSubmit={assign}><label>Staff member<select value={staff} onChange={e=>choose(e.target.value)}><option value="">Choose a member</option>{data.staff.map(person=><option key={person.id} value={person.id}>{person.name}</option>)}</select></label>{selected&&<fieldset disabled={busy}><legend>Access to locations</legend>{data.locations.map(branch=><label key={branch.id}><input type="checkbox" checked={membership.includes(branch.id)} onChange={e=>setMembership(previous=>e.target.checked?[...previous,branch.id]:previous.filter(id=>id!==branch.id))}/>{branch.name}</label>)}<button className="tm-button tm-primary" disabled={!membership.length}>Save location access</button></fieldset>}</form></section></div>}
    {busy&&<p role="status">Working…</p>}{notice&&<p role="status">{notice}</p>}{error&&<p role="alert">{error}</p>}
  </section>;
}
