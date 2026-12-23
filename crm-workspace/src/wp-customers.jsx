import {Inbox} from './care-shared.jsx';
import {Tools} from './wp-care.jsx';
import React, { useEffect, useRef, useState } from 'react';
import { ArrowLeft, ArrowRight } from 'lucide-react';
import { managerRequest, useManagerRead } from './wp-request.js';
import { CoreCustomerProfile } from './wp-core-customer.jsx';

const segments = {
  all: 'All customers', new: 'New', regular: 'Regular', vip: 'VIP',
  dormant: 'Dormant', marketing: 'Marketing opted in',
};
const pageSize = 25;

function NoteAudit({ entries }) {
  const sources = { manager: 'Manager Preview', native: 'Customers / CRM', import: 'Customer import' };
  if (!entries.length) return null;
  return (
    <details className="tm-note-audit">
      <summary>Note history</summary>
      <ol>
        {[...entries].reverse().map(event => (
          <li key={event.revision}>
            <strong>{event.actor_name || (event.actor ? 'User #' + event.actor : 'System')}</strong>
            {' · '}{event.cleared ? 'Cleared note' : 'Edited note'}
            {' · '}{sources[event.source] || event.source}
            {' · '}<time dateTime={new Date(event.time * 1000).toISOString()}>{new Date(event.time * 1000).toLocaleString('en-GB')}</time>
          </li>
        ))}
      </ol>
    </details>
  );
}

function NoteEditor({ email, note, endpoint, nonce, reload, native=false }) {
  const [saved, setSaved] = useState(note);
  const [text, setText] = useState(note.text);
  const [feedback, setFeedback] = useState(null);
  const [saving, setSaving] = useState(false);
  const write = useRef(null);
  useEffect(() => () => {
    write.current?.abort();
    write.current = null;
  }, []);

  async function save(event) {
    event.preventDefault();
    if (write.current) return;
    const controller = new AbortController();
    write.current = controller;
    setSaving(true);
    setFeedback(null);
    try {
      const result = await managerRequest(endpoint, nonce, { ...(native?{customer_id:email}:{email}), note: text, revision: saved.revision }, controller);
      if (write.current !== controller) return;
      setSaved(result.note);
      setText(result.note.text);
      setFeedback({ message: 'Note saved.' });
    } catch (error) {
      if (write.current !== controller) return;
      setFeedback({
        message: error.name === 'AbortError' ? 'The save timed out. Try again.' : error.message,
        error: true,
        conflict: error.status === 409,
      });
    } finally {
      if (write.current === controller) {
        write.current = null;
        setSaving(false);
      }
    }
  }

  return (
    <>
      <form className="tm-note-form" onSubmit={save}>
        <label htmlFor="tm-internal-note">Internal note</label>
        <textarea id="tm-internal-note" rows={4} maxLength={4000} value={text} readOnly={saving}
          onChange={event => { setText(event.target.value); if (!feedback?.conflict) setFeedback(null); }} />
        <div className="tm-actions">
          <button type="submit" className="tm-button tm-primary" disabled={saving || text === saved.text || feedback?.conflict}>Save note</button>
          {feedback?.conflict && <button type="button" className="tm-button" onClick={reload}>Discard draft and reload saved note</button>}
          <span role={feedback?.error ? 'alert' : 'status'}>{saving ? 'Saving note…' : feedback?.message}</span>
        </div>
      </form>
      <NoteAudit entries={saved.audit} />
    </>
  );
}

function CustomerDetail({ email, config, money, close }) {
  const native=config.engine==='core';
  const identity=native?{customer_id:email}:{email};
  const [query, setQuery] = useState(() => identity);
  const result = useManagerRead(config.customersEndpoint, config.nonce, query, 'POST', native ? 25000 : 10000);
  const heading = useRef(null);
  useEffect(() => { heading.current?.focus(); }, []);
  const customer = result?.data?.customer;
  const reload = () => setQuery({...identity});

  return (
    <section className="tm-customer-detail" id="tm-customer-detail" aria-labelledby="tm-customer-detail-title">
      <div className="tm-heading-row">
        <div>
          <h3 ref={heading} id="tm-customer-detail-title" tabIndex={-1}>{customer?.name || 'Customer details'}</h3>
          <p>{native?customer?.email:email}</p>
        </div>
        <button type="button" className="tm-button" onClick={close}>Back to directory</button>
      </div>
      {!result && <p role="status" className="tm-empty">Loading customer…</p>}
      {result?.error && <div className="tm-message" role="alert">{result.error} <button type="button" className="tm-button" onClick={reload}>Retry</button></div>}
      {result?.data && !customer && <p className="tm-empty">This customer is no longer available.</p>}
      {customer && (
        <div className="tm-customer-result">
          <dl>
            <div><dt>{native?'Native paid orders':'Paid orders'}</dt><dd>{customer.orders}</dd></div>
            <div><dt>{native?'Native paid spend after refunds':'Paid spend after refunds'}</dt><dd>{money(customer.paid_spend, customer.currency)}</dd></div>
            <div><dt>Last paid order</dt><dd>{customer.last_order || 'No paid orders recorded'}</dd></div>
          </dl>
          {native&&<CoreCustomerProfile data={result.data} config={config} money={money} reload={reload}/>}
          <NoteEditor native={native} email={email} note={result.data.note} endpoint={config.customerNote} nonce={config.nonce} reload={reload} />
        </div>
      )}
    </section>
  );
}

export function Customers({ config, money, initialSegment = 'all', onOffer, go, counts, tickets=false }) {
  const [target, setTarget] = useState({ page: 1, search: '', segment: initialSegment });
  const [selected, setSelected] = useState('');
  const [showTools,setShowTools]=useState(false);
  useEffect(()=>setSelected(''),[tickets]);
  const search = useRef(null);
  const opener = useRef(null);
  const result = useManagerRead(config.customerDirectory, config.nonce, target, 'POST', config.engine === 'core' ? 25000 : 10000);
  const timer=useRef(null);
  useEffect(()=>()=>clearTimeout(timer.current),[]);
  function lookup(value) {
    clearTimeout(timer.current);
    const term=value.trim();
    if(term.length===0 || term.length>=3) timer.current=setTimeout(()=>setTarget(old=>({...old,page:1,search:term})),350);
  }
  const data = result?.data;
  useEffect(() => {
    if (selected || !opener.current) return;
    if (opener.current.isConnected) opener.current.focus();
    else search.current?.focus();
    opener.current = null;
  }, [selected]);

  function find(event) {
    event.preventDefault();
    clearTimeout(timer.current);
    const fields = new FormData(event.currentTarget);
    setTarget({ page: 1, search: fields.get('search').trim(), segment: target.segment });
  }

  function close() {
    setSelected('');
  }

  return (
    <section className="tm-panel" aria-labelledby="tm-customers-title">
      <div className="tm-heading-row">
        <div><h2 id="tm-customers-title">Customers</h2><p>Everyone who has ordered from you. Click a customer to see their orders and keep private notes.</p></div>
        {onOffer && <button type="button" className="tm-button" onClick={onOffer}>Create an offer</button>}
      </div>
      {(config.engine==='core'||config.care)&&!selected&&go&&<div className="care-tabs"><button className="tm-button" aria-pressed={!tickets&&!showTools} onClick={()=>{setShowTools(false);go('customers');}}>Directory</button><button className="tm-button" aria-pressed={tickets} onClick={()=>{setShowTools(false);go('customers/tickets');}}>Tickets</button>{(config.customerTags||config.customersUrl)&&<button className="tm-button" aria-pressed={showTools&&!tickets} onClick={()=>{setShowTools(true);go('customers');}}>Import &amp; export</button>}</div>}
      {tickets&&!selected&&<div className="care-body"><Inbox config={config} staff counts={counts} openProfile={setSelected}/></div>}
      {showTools&&!tickets&&!selected&&(config.engine==='core'?<CustomerCsv config={config} target={target} onUpdated={()=>setTarget({...target})}/>:<Tools config={config}/>)}
      <div hidden={Boolean(selected)||tickets||showTools}>
        <form className="tm-customer-form" onSubmit={find}>
          <div><label htmlFor="tm-customer-search">{config.engine==='core'?'Name, email, phone, postcode, tag or order number':'Name, email, phone or tag'}</label>
            <input ref={search} id="tm-customer-search" name="search" onChange={e=>lookup(e.target.value)} type="search" autoComplete="off" maxLength={190} /></div>
          <button type="submit" className="tm-button tm-primary">Search</button>
        </form>
        <div className="tm-segments" role="group" aria-label="Customer groups">
          {Object.entries(segments).filter(([key])=>config.segments || ['all','marketing'].includes(key)).map(([id,label])=><button key={id} className="tm-button" aria-pressed={target.segment===id}
            onClick={()=>setTarget({page:1,segment:id,search:search.current.value.trim()})}>{label}</button>)}
        </div>
        <p className="tm-customer-count" role="status">
          {!result ? 'Loading customers…' : data ? `${data.total} matching ${data.total === 1 ? 'customer' : 'customers'}` : ''}
        </p>
        {result?.error && <div className="tm-message" role="alert">{result.error} <button type="button" className="tm-button" onClick={() => setTarget({ ...target })}>Retry</button></div>}
        {data?.customers.length ? (
          <ul className="tm-customer-list" aria-label="Matching customers">
            {data.customers.map(customer => (
              <li key={config.engine==='core'?customer.id:customer.email}>
                <button type="button" className="tm-customer-row" onClick={event => { opener.current = event.currentTarget; setSelected(config.engine==='core'?customer.id:customer.email); }}>
                  <span><strong>{customer.name || 'Guest customer'}</strong><small>{customer.email}</small>{customer.phone&&<small>{customer.phone} {customer.postcode}</small>}{customer.tags?.length>0&&<small>{Array.isArray(customer.tags)?customer.tags.join(' · '):customer.tags}</small>}{config.engine==='core'&&!customer.linked&&<small>Guest order · unverified</small>}</span>
                  <span><small>{config.engine==='core'?'Native paid orders':'Paid orders'}</small>{customer.orders}</span>
                  <span><small>{config.engine==='core'?'Native paid spend after refunds':'Paid spend after refunds'}</small>{money(customer.paid_spend, customer.currency)}</span>
                  <ArrowRight size={16} aria-hidden="true" />
                </button>
              </li>
            ))}
          </ul>
        ) : data && <p className="tm-empty">{data.page > 1 ? 'No customers on this page.' : 'No customers match your search.'}</p>}
        {(target.page > 1 || data?.has_more) && (
          <nav className="tm-pages" aria-label="Customer pages">
            <button type="button" className="tm-button" disabled={target.page === 1 || !result}
              onClick={() => setTarget({ ...target, page: target.page - 1 })}><ArrowLeft size={16} aria-hidden="true" /> Previous</button>
            <span>Page {target.page}{data?.total ? ` of ${Math.ceil(data.total / pageSize)}` : ''}</span>
            <button type="button" className="tm-button" disabled={!data?.has_more}
              onClick={() => setTarget({ ...target, page: target.page + 1 })}>Next <ArrowRight size={16} aria-hidden="true" /></button>
          </nav>
        )}
      </div>
      {selected && <CustomerDetail key={selected} email={selected} config={config} money={money} close={close} />}
      {!selected && config.customersUrl && !config.care && (
        <aside className="tm-more-tools" aria-labelledby="tm-more-customers">
          <div>
            <h3 id="tm-more-customers">More customer tools</h3>
            <p>Import or export your customer list as a spreadsheet (CSV), adjust loyalty points, and make discount codes for a group of customers. These open in a separate screen.</p>
          </div>
          <a className="tm-button" href={config.customersUrl}>Open customer tools</a>
        </aside>
      )}
    </section>
  );
}

function CustomerCsv({config,target,onUpdated}){
  const [page,setPage]=useState(1),[busy,setBusy]=useState(false),[csv,setCsv]=useState(''),[preview,setPreview]=useState(null),[message,setMessage]=useState(''),[error,setError]=useState('');
  async function run(body){return managerRequest(config.customerTags,config.nonce,body,new AbortController());}
  async function download(){
    setBusy(true);setError('');setMessage('');
    try{const result=await run({action:'export',search:target.search,segment:target.segment,page});const link=document.createElement('a');const url=URL.createObjectURL(new Blob([result.csv],{type:'text/csv;charset=utf-8'}));link.href=url;link.download=`takeaway-customers-${result.page}.csv`;link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);setMessage(`Downloaded page ${result.page} of ${Math.max(1,Math.ceil(result.total/250))} (${result.total} matching records).`);}
    catch(e){setError(e.message||'Export failed.');}finally{setBusy(false);}
  }
  async function read(file){
    setPreview(null);setCsv('');setMessage('');setError('');if(!file)return;if(file.size>250000){setError('Choose a CSV up to 250 KB.');return;}
    setBusy(true);try{const value=await file.text();const result=await run({action:'preview',csv:value});setCsv(value);setPreview(result.changes);}catch(e){setError(e.message||'CSV could not be read.');}finally{setBusy(false);}
  }
  async function apply(){
    setBusy(true);setError('');setMessage('');try{const result=await run({action:'import',csv});setMessage(`Updated tags on ${result.updated} customer records.`);setPreview(null);setCsv('');onUpdated();}catch(e){setError(e.message||'Import failed.');}finally{setBusy(false);}
  }
  return <section className="tm-widget" aria-label="Customer CSV tools"><h3>Import &amp; export customers</h3><p>Export the current search and group in pages of up to 250 customers. Edit the tags column in the exported CSV to update existing records. Contact details and consent are read-only.</p><label>Export page <input type="number" min="1" max="100000" value={page} onChange={e=>setPage(Number(e.target.value))}/></label><button className="tm-button" onClick={download} disabled={busy||page<1||!Number.isInteger(page)}>Download CSV</button><div className="tm-widget"><label>Upload edited CSV<input type="file" accept=".csv,text/csv" disabled={busy} onChange={e=>void read(e.target.files?.[0])}/></label>{preview&&<><p>Review {preview.length} customer tag updates. Blank tags clear the saved tags.</p><ul>{preview.slice(0,10).map(row=><li key={row.customer_id}>{row.customer_id} · {row.tags.join(', ')||'Clear tags'}</li>)}</ul>{preview.length>10&&<p>Plus {preview.length-10} more records.</p>}<button className="tm-button tm-primary" disabled={busy} onClick={apply}>Apply tag updates</button></>}</div>{busy&&<p role="status">Working…</p>}{message&&<p role="status">{message}</p>}{error&&<p role="alert">{error}</p>}</section>;
}
