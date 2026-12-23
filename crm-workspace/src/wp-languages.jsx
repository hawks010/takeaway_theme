import React, {useEffect, useState} from 'react';
import {managerRequest} from './wp-request.js';

const names = {'zh-Hans':'简体中文 · Simplified Chinese','es-EC':'Español · Ecuador'};
const languages = Object.keys(names);

function editor(data) {
  const saved = new Map(data.rows.map(row=>[row.source,row]));
  const rows = [...new Set([...data.menu,...saved.keys()])].map(source=>({source,...saved.get(source)}));
  return {...data,rows};
}

export default function Languages({config}) {
  const [open,setOpen]=useState(false);
  const [form,setForm]=useState(null);
  const [busy,setBusy]=useState(false);
  const [message,setMessage]=useState('');
  const [query,setQuery]=useState('');
  const url=new URL(config.addonsEndpoint,window.location.href);
  if (url.searchParams.has('rest_route')) url.searchParams.set('rest_route',url.searchParams.get('rest_route')+'/languages');
  else url.pathname=url.pathname.replace(/\/$/,'')+'/languages';
  const endpoint=url.href;
  useEffect(()=>{
    if (!open) return;
    const controller=new AbortController();
    setMessage('Loading languages…');
    managerRequest(endpoint,config.nonce,null,controller).then(data=>{
      if (!controller.signal.aborted) {setForm(editor(data));setMessage('');}
    }).catch(error=>setMessage(error.message));
    return ()=>controller.abort();
  },[open,endpoint,config.nonce]);

  function patch(changes) {setMessage('');setForm({...form,...changes});}
  function update(index,key,text) {
    patch({rows:form.rows.map((row,n)=>n===index?{...row,[key]:text}:row)});
  }
  function toggle(code) {
    const targets=form.targets.includes(code)?form.targets.filter(item=>item!==code):[...form.targets,code];
    patch({targets,default:targets.includes(form.default)?form.default:'en'});
  }
  async function save(event) {
    event.preventDefault();
    setBusy(true);setMessage('Saving…');
    try {
      const {targets,revision,rows}=form;
      const body={targets,default:form.default,revision,rows:rows.filter(row=>languages.some(key=>row[key]?.trim()))};
      const next=await managerRequest(endpoint,config.nonce,body,new AbortController(),20000);
      setForm(editor(next));setMessage('Saved. Reload the storefront to see the changes.');
    } catch(error) {setMessage(error.message);}
    finally {setBusy(false);}
  }
  return <div className="tm-languages">
    <button type="button" className="tm-button" aria-expanded={open} disabled={busy}
      onClick={()=>{setOpen(!open);setForm(null);setQuery('');}}>{open?'Close languages':'Languages & translations'}</button>
    {open && form && <form onSubmit={save}><fieldset disabled={busy}>
      <legend>Customer languages</legend>
      <p>English stays available. Choose the other languages to offer.</p>
      {languages.map(code=><label key={code}><input type="checkbox" checked={form.targets.includes(code)}
        onChange={()=>toggle(code)}/>{names[code]}</label>)}
      <label>First visit
        <select value={form.default} onChange={event=>patch({default:event.target.value})}>
          <option value="en">English</option>
          {form.targets.map(code=><option key={code} value={code}>{names[code]}</option>)}
        </select>
      </label>
      <p>Menu text comes from the shop catalogue. Add exact website phrases to translate more pages. Matching text changes everywhere. Empty fields use the built-in translation or original wording. Only add public copy.</p>
      <input type="search" aria-label="Find a translation" placeholder="Find a dish or phrase" value={query} onChange={event=>setQuery(event.target.value)}/>
      <div className="tm-translations">
      {form.rows.map((row,n)=>{
        if(query && !Object.values(row).some(value=>value.toLowerCase().includes(query.trim().toLowerCase()))) return null;
        const fromMenu=n<form.menu.length;
        return <div key={n}>
          {fromMenu?<strong>{row.source}</strong>:<label>Original wording<textarea value={row.source} onChange={e=>update(n,'source',e.target.value)}/></label>}
          {form.targets.map(code=><label key={code}>{names[code]}
            <textarea lang={code} value={row[code]||''} placeholder={form.defaults[code]?.[row.source]||'Use original wording'} onChange={e=>update(n,code,e.target.value)}/>
          </label>)}
          {!fromMenu&&<button type="button" className="tm-button" onClick={()=>patch({rows:form.rows.filter((_,i)=>i!==n)})}>Remove</button>}
        </div>;
      })}
      </div>
      <button type="button" className="tm-button" onClick={()=>{setQuery('');patch({rows:[...form.rows,{source:''}]});
        requestAnimationFrame(()=>document.querySelector('.tm-translations > div:last-child textarea')?.focus());}}>Add website phrase</button>
      <button className="tm-button tm-primary" disabled={!form.targets.length}>Save languages</button>
      {!form.targets.length&&<p>Choose at least one extra language or turn the add-on off.</p>}
    </fieldset></form>}
    {open&&<p role="status">{message}</p>}
  </div>;
}
