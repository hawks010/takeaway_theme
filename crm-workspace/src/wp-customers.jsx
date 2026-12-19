import {Inbox} from './care-shared.jsx';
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
  const result = useManagerRead(config.customersEndpoint, config.nonce, query);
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
  useEffect(()=>setSelected(''),[tickets]);
  const search = useRef(null);
  const opener = useRef(null);
  const result = useManagerRead(config.customerDirectory, config.nonce, target);
  const data = result?.data;
  useEffect(() => {
    if (selected || !opener.current) return;
    if (opener.current.isConnected) opener.current.focus();
    else search.current?.focus();
    opener.current = null;
  }, [selected]);

  function find(event) {
    event.preventDefault();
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
      {config.engine==='core'&&!selected&&<div className="care-tabs"><button className="tm-button" aria-pressed={!tickets} onClick={()=>go('customers')}>Directory</button><button className="tm-button" aria-pressed={tickets} onClick={()=>go('customers/tickets')}>Tickets</button></div>}
      {tickets&&!selected&&<div className="care-body"><Inbox config={config} staff counts={counts} openProfile={setSelected}/></div>}
      <div hidden={Boolean(selected)||tickets}>
        <form className="tm-customer-form" onSubmit={find}>
          <div><label htmlFor="tm-customer-search">{config.engine==='core'?'Name, email, phone, postcode or order number':'Name, email, phone or tag'}</label>
            <input ref={search} id="tm-customer-search" name="search" type="search" autoComplete="off" maxLength={190} /></div>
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
                  <span><strong>{customer.name || 'Guest customer'}</strong><small>{customer.email}</small>{config.engine==='core'&&!customer.linked&&<small>Guest order · unverified</small>}</span>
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
      {!selected && config.customersUrl && (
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
