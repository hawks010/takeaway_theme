import React,{useEffect,useState} from 'react';
import {managerRequest} from './wp-request.js';

export function LocationSwitcher({config}){
  let locations=[];
  try {locations=JSON.parse(config.coreLocations||'[]');}catch{return null;}
  if(!Array.isArray(locations)||locations.length<2)return null;
  return <label className="tm-location-switch"><select aria-label="Switch location" className="tm-button" value={config.coreBranch} onChange={event=>{const url=new URL(window.location.href);url.searchParams.set('branch_id',event.target.value);window.location.assign(url);}}>{locations.map(branch=><option key={branch.id} value={branch.id}>{branch.name}</option>)}</select></label>;
}

const limits={all:'All assigned roles',manager:'Manager only',kitchen:'Kitchen only',driver:'Driver only'};

export function Locations({config}){
  const [data,setData]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState(''),[notice,setNotice]=useState('');
  const [name,setName]=useState(''),[slug,setSlug]=useState(''),[timezone,setTimezone]=useState('Europe/London'),[vat,setVat]=useState(false),[staff,setStaff]=useState(''),[membership,setMembership]=useState([]);
  const [scopes,setScopes]=useState({});
  async function perform(body,success){setBusy(true);setNotice('');setError('');try{const result=await managerRequest(config.locationEndpoint,config.nonce,body,new AbortController());setData(result);setNotice(success||'');return result;}catch(e){setError(e.message||'Location update failed.');return null;}finally{setBusy(false);}}
  useEffect(()=>{void perform({action:'list'});},[config.locationEndpoint]);
  const selected=data?.staff.find(person=>String(person.id)===staff);
  function choose(id){
    setNotice('');
    const person=data.staff.find(person=>String(person.id)===id);
    setStaff(id);
    setMembership(person?.branches||[]);
    setScopes(person?.scopes||{});
  }
  async function provision(event){event.preventDefault();const result=await perform({action:'create',name,slug,timezone,vat_registered:vat},'Location created in paused mode.');if(result){setName('');setSlug('');}}
  async function assign(event){event.preventDefault();if(!selected)return;const result=await perform({action:'membership',user_id:selected.id,previous:selected.branches,branches:membership,prior_scopes:selected.scopes,scopes:Object.fromEntries(membership.map(id=>[id,scopes[id]||"all"]))},'Location access updated. Staff must sign in again.');if(result){setStaff('');setMembership([]);}}
  return <section className="tm-panel tm-locations" aria-label="Locations"><div className="tm-heading-row"><div><h2>Locations</h2><p>Provision a location and manage staff access across the business.</p></div><button className="tm-button" disabled={busy} onClick={()=>{choose('');void perform({action:'list'});}}>Refresh</button></div>
    {data&&<div className="tm-tools-grid"><section className="tm-widget"><h3>Existing locations</h3>{data.locations.map(branch=><p key={branch.id}><strong>{branch.name}</strong> · {branch.paused?'Paused':'Active'} · {branch.timezone}</p>)}</section><section className="tm-widget"><h3>Add location</h3><form className="tm-note-form" onSubmit={provision}><label>Location name<input value={name} onChange={e=>setName(e.target.value)} required maxLength={160}/></label><label>Unique slug<input value={slug} onChange={e=>setSlug(e.target.value)} pattern="[a-z0-9][a-z0-9\-]{1,62}[a-z0-9]" required/></label><label>Timezone<input value={timezone} onChange={e=>setTimezone(e.target.value)} required/></label><label><input type="checkbox" checked={vat} onChange={e=>setVat(e.target.checked)}/> VAT registered</label><button className="tm-button tm-primary" disabled={busy}>Create paused location</button></form></section>
      <section className="tm-widget"><h3>Staff location access</h3><p>Choose where a staff member can work. Limit their existing roles for each shop. Changes sign them out everywhere.</p><form className="tm-note-form" onSubmit={assign}><label>Staff member<select disabled={busy} value={staff} onChange={e=>choose(e.target.value)}><option value="">Choose a member</option>{data.staff.map(person=><option key={person.id} value={person.id}>{person.name}</option>)}</select></label>{selected&&<fieldset disabled={busy}><legend>Access to locations</legend>{data.locations.map(branch=>{
        const checked=membership.includes(branch.id);
        return <div className="tm-location-grant" key={branch.id}>
          <label><input type="checkbox" checked={checked} onChange={e=>setMembership(e.target.checked?[...membership,branch.id]:membership.filter(id=>id!==branch.id))}/>{branch.name}</label>
          {checked&&<label>Access at {branch.name}
            <select aria-label={'Access at '+branch.name} value={scopes[branch.id]||'all'} onChange={e=>setScopes({...scopes,[branch.id]:e.target.value})}>
              {selected.options.map(option=><option key={option} value={option}>{limits[option]}</option>)}
            </select>
          </label>}
        </div>;
      })}<button className="tm-button tm-primary" disabled={!membership.length}>Save location access</button></fieldset>}</form></section></div>}
    {busy&&<p role="status">Working…</p>}{notice&&<p role="status">{notice}</p>}{error&&<p role="alert">{error}</p>}
  </section>;
}
