import {CarePanel,Tools} from './wp-care.jsx';
import {Inbox} from './care-shared.jsx';
import React, { useEffect, useRef, useState } from 'react';
import { ArrowLeft, ArrowRight } from 'lucide-react';
import { managerRequest, useManagerRead } from './wp-request.js';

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

function NoteEditor({ email, note, endpoint, nonce, reload }) {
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
      const result = await managerRequest(endpoint, nonce, { email, note: text, revision: saved.revision }, controller);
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

function CustomerDetail({ email, config, money, close, fromTickets }) {
  const [query, setQuery] = useState(() => ({ email }));
  const result = useManagerRead(config.customersEndpoint, config.nonce, query);
  const heading = useRef(null);
  useEffect(() => { heading.current?.focus(); }, []);
  const customer = result?.data?.customer;
  const reload = () => setQuery({ email });

  return (
    <section className="tm-customer-detail" id="tm-customer-detail" aria-labelledby="tm-customer-detail-title">
      <div className="tm-heading-row">
        <div>
          <h3 ref={heading} id="tm-customer-detail-title" tabIndex={-1}>{customer?.name || 'Customer details'}</h3>

        </div>
        <button type="button" className="tm-button" onClick={close}>{fromTickets?'Back to tickets':'Back to directory'}</button>
      </div>
      {!result && <p role="status" className="tm-empty">Loading customer…</p>}
      {result?.error && <div className="tm-message" role="alert">{result.error} <button type="button" className="tm-button" onClick={reload}>Retry</button></div>}
      {result?.data && !customer && <p className="tm-empty">This customer is no longer available.</p>}
      <CarePanel config={config} email={email} money={money}>
      {customer && (
        <div className="tm-customer-result">
          <dl>
            <div><dt>Paid orders</dt><dd>{customer.orders}</dd></div>
            <div><dt>Paid spend after refunds</dt><dd>{money(customer.paid_spend, customer.currency)}</dd></div>
            <div><dt>Last paid order</dt><dd>{customer.last_order || 'No paid orders recorded'}</dd></div>
          </dl>
          {Object.keys(customer.favourites||{}).length>0&&<details><summary>Favourite items</summary>
            {Object.entries(customer.favourites).map(([name,n])=><p key={name}>{n} × {name}</p>)}</details>}
          <NoteEditor email={email} note={result.data.note} endpoint={config.customerNote} nonce={config.nonce} reload={reload} />
        </div>
      )}
      </CarePanel>
    </section>
  );
}

export function Customers({ config, money, initialSegment = 'all', onOffer, counts, go, tickets=false }) {
  const [target, setTarget] = useState({ page: 1, search: '', segment: initialSegment });
  const [localView,setLocalView]=useState('directory');
  const view=tickets?'support':localView;
  function show(key) {
    setLocalView(key==='support'&&go?'directory':key);
    if(go && (key==='support'||tickets))go(key==='support'?'customers/tickets':'customers');
  }
  const [selected, setSelected] = useState('');
  useEffect(()=>{setSelected('');},[tickets]);
  const search = useRef(null);
  const opener = useRef(null);
  const result = useManagerRead(config.customerDirectory, config.nonce, target);
  const timer=useRef();
  useEffect(()=>()=>clearTimeout(timer.current),[]);
  function lookup(value) {
    clearTimeout(timer.current);
    timer.current=setTimeout(()=>setTarget(old=>({...old,page:1,search:value.trim()})),350);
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
    <section className="tm-panel" aria-label="Customers">
      <div className="tm-heading-row" hidden={view==='support'}>
        <div><h2 id="tm-customers-title">Customers</h2><p>Find a person, check an order or reply to a message.</p></div>
        {onOffer && <button type="button" className="tm-button" onClick={onOffer}>Create an offer</button>}
      </div>
      {!selected&&<div className="care-tabs">{[['directory','Directory'],['support','Tickets'],['tools','Import, export & coupons']].map(([key,name])=>
        <button key={key} className="tm-button" aria-pressed={view===key} onClick={()=>{show(key);if(key==='directory')setTarget({...target});}}>{name}{key==='support'&&counts&&<span className="care-count">{counts.Open} open</span>}</button>)}</div>}
      {!selected&&view==='support'&&<div className="care-body"><Inbox config={config} staff counts={counts} openProfile={setSelected}/></div>}
      {!selected&&view==='tools'&&<Tools config={config}/>}
      <div hidden={Boolean(selected)||view!=='directory'}>
        <form className="tm-customer-form" onSubmit={find}>
          <div><label htmlFor="tm-customer-search">Name, phone, email, postcode, tag or order number</label>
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
              <li key={customer.email}>
                <button type="button" className="tm-customer-row" onClick={event => { opener.current = event.currentTarget; setSelected(customer.email); }}>
                  <span><strong>{customer.name || 'Guest customer'}</strong><small>{customer.email}</small><b>{customer.phone}</b> {customer.postcode}</span>
                  <span><small>Paid orders</small>{customer.orders}</span>
                  <span><small>Paid spend after refunds</small>{money(customer.paid_spend, customer.currency)}</span>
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
      {selected && <CustomerDetail key={selected} email={selected} fromTickets={view==='support'} config={config} money={money} close={close} />}
    </section>
  );
}
