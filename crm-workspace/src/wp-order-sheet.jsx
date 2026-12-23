import React, { useEffect, useRef, useState } from 'react';
import { AlertTriangle, Mail, MapPin, Phone, RotateCcw, Send, X } from 'lucide-react';
import { managerRequest } from './wp-request.js';
import { restChild, timeline, minutesText } from './desk.js';
import { refundAmount } from './order-money.js';

const call = phone => 'tel:' + String(phone).replace(/[^\d+]/g, '');

// Isolate the print surface from the live order dialog and omit customer contact details.
function printTicket(data) {
  const frame = document.createElement('iframe');
  frame.title = 'Kitchen ticket';
  frame.style.cssText = 'position:fixed;left:-9999px;top:0;width:80mm;border:0';
  document.body.append(frame);
  const doc = frame.contentDocument;
  const style = doc.createElement('style');
  style.textContent = '@page{margin:0}body{margin:0;padding:4mm;width:72mm;overflow-wrap:anywhere;font:11pt/1.35 Arial,sans-serif;color:black}h1,h2,p{margin:0 0 2mm}h1{font-size:18pt}h2{font-size:13pt;border-top:1px dashed;padding-top:3mm;break-after:avoid}strong{display:block;margin:2mm 0}';
  doc.head.append(style);
  const line = (tag, text) => { const node = doc.createElement(tag); node.textContent = text; doc.body.append(node); };
  line('h1', 'Order #' + data.id);
  line('p', (data.method === 'collection' ? 'Collection' : data.method==='counter'?'Counter':data.method==='table'?'Table '+data.table_number:'Delivery') + ' · ' + data.received);
  line('strong', 'Requested ' + (data.requested_time || 'ASAP').replace('T', ' '));
  if (data.profile_allergies) line('strong', 'Confirm customer allergies · '+data.profile_allergies);
  if (data.note) line('strong', 'Customer note · ' + data.note);
  for (const item of data.detail_items) {
    line('h2', item.quantity + ' × ' + item.name);
    for (const choice of item.choices) line('p', choice.label + ' · ' + choice.value);
    line('strong', 'Allergens · ' + (item.allergens || 'Check with the kitchen.'));
  }
  frame.contentWindow.onafterprint = () => frame.remove();
  setTimeout(() => frame.remove(), 120000);
  frame.contentWindow.print();
}

function Stepper({ label, value, max, onChange }) {
  return <span className="tm-stepper" role="group" aria-label={label}>
    <button type="button" aria-label={'Fewer ' + label} disabled={value <= 0} onClick={() => onChange(value - 1)}>−</button>
    <output aria-live="polite">{value}</output>
    <button type="button" aria-label={'More ' + label} disabled={value >= max} onClick={() => onChange(value + 1)}>+</button>
  </span>;
}

/** Everything about one order in a side sheet: who, what, allergens, problems, money back and resends. */
export function OrderSheet({ config, orderId, money, onClose, onChanged }) {
  const native=config.engine==='core';
  const operation=useRef({});
  const inFlight=useRef(false);
  const pendingKey='tos-order-review:'+config.ordersEndpoint+':'+orderId;
  const [uncertain,setUncertain]=useState(()=>{if(!native)return false;try{if(sessionStorage.getItem(pendingKey))return true;}catch{}try{return localStorage.getItem(pendingKey)==='1';}catch{return false;}});
  const [pendingAction,setPendingAction]=useState(()=>{try{const value=JSON.parse(sessionStorage.getItem(pendingKey)||'null');return native&&value&&['/refund','/replacement','/issue'].includes(value.suffix)&&value.body&&typeof value.label==='string'?value:null;}catch{return null;}});
  const [reviewed,setReviewed]=useState(false);
  const dialog = useRef(null);
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState('');
  const [notice, setNotice] = useState(null);
  const [panel, setPanel] = useState('');
  const [issue, setIssue] = useState({ type: 'missing', text: '' });
  const [refund, setRefund] = useState({ mode: native?'all':'items', lines: {}, custom: '', reason: '', toCard: true });
  const [resend, setResend] = useState({ lines: {}, reason: '' });
  const endpoint = suffix => restChild(config.ordersEndpoint, orderId + suffix);

  async function load() {
    const controller = new AbortController();
    try {
      setData(await managerRequest(endpoint('/detail'), config.nonce, null, controller));
      setError('');
      return true;
    } catch (failure) {
      setError(failure.message || 'Could not load this order.');
      return false;
    }
  }

  useEffect(() => {
    dialog.current?.showModal();
    load();
  }, [orderId]);

  function storeAction(action) {
    if(!native)return;
    setPendingAction(action);
    try {if(action)sessionStorage.setItem(pendingKey,JSON.stringify(action));else sessionStorage.removeItem(pendingKey);}catch { /* Retain the action in this running sheet. */ }
  }

  function rememberReview(required) {
    if(!native)return;
    setUncertain(required);
    setReviewed(false);
    try { if(required)localStorage.setItem(pendingKey,'1');else localStorage.removeItem(pendingKey); } catch { /* In-memory guard remains active. */ }
  }

  async function reviewLatest() {
    if(inFlight.current)return;
    setBusy('Checking order');
    try {
      if(await load()) {
        setReviewed(true);
        setNotice({ok:true,text:'Order refreshed. Review the latest refund and replacement history before making another change.'});
      }
    } finally {setBusy('');}
  }

  async function post(suffix, body, label, after, retry=false) {
    if (inFlight.current||busy||(uncertain&&!retry)) return;
    if(native&&!retry) {try {if(localStorage.getItem(pendingKey)==='1'){setUncertain(true);return;}}catch{ /* Continue with the in-memory guard. */ }}
    inFlight.current=true;
    setBusy(label);
    setNotice(null);
    // Mark the operation before dispatch so closing or reloading cannot silently
    // turn an interrupted response into a new refund or replacement.
    storeAction({suffix,body,label});
    rememberReview(true);
    try {
      const result = await managerRequest(endpoint(suffix), config.nonce, body, new AbortController(), 20000);
      setNotice({ ok: true, text: result.message });
      after?.();
      setPanel('');
      storeAction(null);rememberReview(false);
      await load();
      onChanged?.(result.message);
    } catch (failure) {
      const unknown=failure.code==='OUTCOME_UNKNOWN'||failure.status===undefined||failure.status>=500;
      if(native&&(unknown||retry)) {
        setPanel('');
        setRefund(previous=>({...previous,lines:{},custom:'',reason:''}));
        setResend({lines:{},reason:''});
        setNotice({ok:false,text:unknown?'The result is uncertain. Check the latest order and payment history before making another change.':'The original action could not be confirmed. Refresh and review the order before making another change.'});
        await load();
      } else {
        storeAction(null);rememberReview(false);
        setNotice({ ok: false, text: failure.message || 'That did not save. Try again.' });
        if (failure.status === 409) load();
      }
    } finally {
      inFlight.current=false;
      setBusy('');
    }
  }

  const fmt = value => money(value, data?.currency);
  const items = data?.detail_items ?? [];
  const amount = data ? refundAmount(refund, items, data.refundable) : 0;

  function submitRefund(event) {
    event.preventDefault();
    if(native&&refund.mode==='items'&&!data.item_refunds_available)return setNotice({ok:false,text:'Item refund allocation changed. Choose the remaining balance or another amount.'});
    if (!(amount > 0)) return setNotice({ ok: false, text: 'Choose what to refund first.' });
    const where = data.card_refund && refund.toCard ? 'back to their card' : 'as a manual refund (you give the money back)';
    if (!(native&&!data.card_refund)&&!window.confirm(`Refund ${fmt(amount)} on order #${data.id} ${where}? This cannot be undone.`)) return;
    const lines = refund.mode === 'items' ? Object.entries(refund.lines).filter(([, qty]) => qty > 0).map(([id, qty]) => ({ id: Number(id), qty })) : [];
    const body={amount,lines,reason:refund.reason,to_card:!!(data.card_refund&&refund.toCard),expected_refunded:Number((data.total-data.refundable).toFixed(2))};
    if(native){const signature=JSON.stringify(body);if(operation.current.refund?.signature!==signature)operation.current.refund={signature,key:crypto.randomUUID()};
      Object.assign(body,{amount_pence:Math.round(amount*100),expected_refunded_pence:Math.round(body.expected_refunded*100),request_key:operation.current.refund.key,...(!data.card_refund?{cash_action:'reserve'}:{})});}
    post('/refund',body,'Refunding',()=>{delete operation.current.refund;setRefund(previous=>({...previous,lines:{},custom:'',reason:''}));});
  }

  function resolveCashRefund(action) {
    const pending=data.cash_refund_pending;
    if(!pending||!window.confirm(action==='confirm'?'Confirm the exact cash has been handed back to the customer.':'Confirm no cash has been handed back.'))return;
    post('/refund',{to_card:false,lines:[],reason:pending.reason,amount_pence:pending.amount_pence,expected_refunded_pence:pending.expected_refunded_pence,request_key:pending.key,cash_action:action,...(action==='confirm'?{cash_returned:true}:{cash_not_returned:true})},action==='confirm'?'Recording cash refund':'Cancelling reservation');
  }

  function submitResend(event) {
    event.preventDefault();
    const lines = Object.entries(resend.lines).filter(([, qty]) => qty > 0).map(([id, qty]) => ({ id: Number(id), qty }));
    if (!lines.length) return setNotice({ ok: false, text: 'Choose at least one dish to send again.' });
    const body = { lines, reason: resend.reason };
    if (native) {
      const signature=JSON.stringify([orderId,body]);
      if(operation.current.replacement?.signature!==signature)operation.current.replacement={signature,key:crypto.randomUUID()};
      body.operation_key=operation.current.replacement.key;
      body.expected_replacements=data.replacements?.length??0;
    }
    post('/replacement', body, 'Sending to kitchen', () => {
      delete operation.current.replacement;
      setResend({ lines: {}, reason: '' });
    });
  }

  function submitIssue(event) {
    event.preventDefault();
    const signature=JSON.stringify(issue);if(native&&operation.current.issue?.signature!==signature)operation.current.issue={signature,key:crypto.randomUUID()};
    post('/issue',native?{...issue,operation_key:operation.current.issue.key}:issue,'Saving issue',()=>{delete operation.current.issue;setIssue({type:'missing',text:''});});
  }

  return (
    <dialog ref={dialog} className="tm-sheet" aria-labelledby="tm-sheet-title" onClose={onClose}
      onClick={event => { if (event.target === dialog.current) dialog.current.close(); }}>
      <div className="tm-sheet-inner">
        <header className="tm-sheet-head">
          <div>
            <h2 id="tm-sheet-title">Order #{orderId}</h2>
            {data && <p>{data.method === 'collection' ? 'Collection' : data.method==='counter'?'Counter':data.method==='table'?'Table '+data.table_number:'Delivery'} · {data.status_label} · {data.received}</p>}
          </div>
          <button type="button" className="tm-icon-button" aria-label="Close order" onClick={() => dialog.current.close()}><X size={18} aria-hidden="true"/></button>
        </header>

        {error && <div className="tm-message" role="alert">{error} <button type="button" className="tm-button" onClick={load}>Try again</button></div>}
        {!data && !error && <p className="tm-empty" role="status">Loading order…</p>}
        <p role="status" className={'tm-sheet-notice' + (notice && !notice.ok ? ' is-error' : '')}>{busy ? busy + '…' : notice?.text}</p>

        {uncertain&&!busy&&<section className="tm-message" role="alert"><p>A previous action may have completed. Check the current refund and replacement history before making another change.</p><button type="button" className="tm-button" onClick={reviewLatest}>Refresh and review order</button>{pendingAction&&<button type="button" className="tm-button" onClick={()=>post(pendingAction.suffix,pendingAction.body,pendingAction.label,()=>{operation.current={};},true)}>Retry original action</button>}{reviewed&&<button type="button" className="tm-button" onClick={()=>{operation.current={};storeAction(null);rememberReview(false);}}>I have checked the latest history</button>}</section>}
        {data && <>
          {data.commercial_terms&&<p className="tm-updated">Terms accepted · {data.commercial_terms.title} · {data.commercial_terms.accepted_at} UTC</p>}
          {data.profile_allergies && <p className="tm-allergy"><b>Customer allergy alert</b> {data.profile_allergies} · Confirm before cooking</p>}
          {(data.allergens?.length > 0 || data.allergy_note) && <section className="tm-allergy" aria-label="Allergens">
            <AlertTriangle size={18} aria-hidden="true"/>
            <div>
              {data.allergens?.length > 0 && <p><b>Allergy information</b> {data.allergens.join(' / ')}</p>}
              {data.allergy_note && <p><b>Customer allergy requirement.</b> {data.allergy_requirement||'Read the customer note before cooking.'}</p>}
            </div>
          </section>}
          {data.note && <p className="tm-ticket-note tm-sheet-note"><b>Customer note:</b> {data.note}</p>}

          <section className="tm-sheet-block" aria-labelledby="tm-sheet-customer">
            <h3 id="tm-sheet-customer">Customer</h3>
            <p className="tm-sheet-name">{data.name || data.customer || 'Guest'}</p>
            <div className="tm-sheet-contact">
              {data.phone && <a className="tm-button" href={call(data.phone)}><Phone size={16} aria-hidden="true"/> Call {data.phone}</a>}
              {data.email && <a className="tm-button" href={'mailto:' + data.email + '?subject=' + encodeURIComponent('Your order #' + data.id)}><Mail size={16} aria-hidden="true"/> Email</a>}
            </div>
            {data.check_property && <p className="tm-allergy">No property number on the first line. Confirm the building name or flat with the customer before dispatch.</p>}
            {data.address && <p className="tm-sheet-address"><MapPin size={15} aria-hidden="true"/> {data.address} · <a href={'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(data.address)} target="_blank" rel="noopener">Map</a></p>}
            {data.driver && <p>Driver: {data.driver.name}</p>}
            {data.handoff_status&&<p><b>Delivery code</b> · {data.handoff_status==='confirmed'?'Confirmed at handover':'Required at handover'}</p>}
            {data.driver_feedback&&<div><b>Delivery rating: {data.driver_feedback.rating}/5</b>{data.driver_feedback.comment&&<p>{data.driver_feedback.comment}</p>}</div>}
            {data.eta && <p>Arrives about {data.eta}</p>}
            {data.replacement_of && <p>This is a free replacement for order #{data.replacement_of}.</p>}
            {data.replacements?.length > 0 && <p>Replacement orders sent: {data.replacements.map(id => '#' + id).join(', ')}</p>}
          </section>

          {(() => {
            const rows = timeline(data.times);
            if (rows.length < 2 && !data.promised_by) return null;
            const clock = at => new Date(at * 1000).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            const first = rows[0]?.at, last = rows[rows.length - 1];
            const done = data.times?.done;
            return <section className="tm-sheet-block" aria-labelledby="tm-sheet-time">
              <h3 id="tm-sheet-time">Timings</h3>
              <ol className="tm-timeline">{rows.map(row => <li key={row.key}><b>{row.label}</b> {clock(row.at)}{row.gap != null && <small> +{minutesText(row.gap)}</small>}</li>)}</ol>
              {first && last && last.at > first && <p>{done ? 'Order to door' : 'So far'}: <b>{minutesText(Math.round((last.at - first) / 60))}</b></p>}
              {data.truck_stop&&<p>Booked truck stop · {data.truck_stop.name} · {data.truck_stop.address}</p>}
              {data.delivery_estimate&&<p>Estimated arrival {new Date(data.delivery_estimate.earliest_utc).toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'})} – {new Date(data.delivery_estimate.latest_utc).toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'})}</p>}
              {data.promised_by && <p>Promised by {clock(data.promised_by)}{done ? (done > data.promised_by ? <b className="tm-late"> · arrived {minutesText(Math.round((done - data.promised_by) / 60))} late</b> : ' · on time') : ''}</p>}
            </section>;
          })()}

          <section className="tm-sheet-block" aria-labelledby="tm-sheet-items">
            <h3 id="tm-sheet-items">Items</h3>
            <button className="tm-button" type="button" onClick={() => printTicket(data)}>Print kitchen ticket · 80 mm</button>
            <ul className="tm-sheet-items">
              {items.map(item => <li key={item.id}>
                <div><b>{item.quantity} × {item.name}</b>
                  {item.choices.map(({ label, value }, index) => <small key={index}>{label}: {value}</small>)}
                  {item.allergens && <small className="tm-item-allergens">{item.allergens}</small>}
                  {item.refunded_qty > 0 && <small>{item.refunded_qty} refunded</small>}
                </div>
                <span>{fmt(item.line_total)}</span>
              </li>)}
            </ul>
            <dl className="tm-sheet-money">
              <div><dt>Total</dt><dd>{fmt(data.total)}</dd></div>
              <div><dt>Payment</dt><dd>{data.payment || '—'}</dd></div>
              {data.refunded > 0 && <div><dt>Refunded</dt><dd>{fmt(data.refunded)}</dd></div>}
            </dl>
          </section>

          <div className="tm-sheet-actions" role="group" aria-label="Fix a problem">
            <button type="button" className="tm-button" disabled={uncertain||!!busy} aria-expanded={panel === 'issue'} onClick={() => setPanel(panel === 'issue' ? '' : 'issue')}><AlertTriangle size={16} aria-hidden="true"/> Log an issue</button>
            {data.can_refund && data.refundable > 0 && <button type="button" className="tm-button" disabled={uncertain||!!busy} aria-expanded={panel === 'refund'} onClick={() => setPanel(panel === 'refund' ? '' : 'refund')}><RotateCcw size={16} aria-hidden="true"/> Refund</button>}
            {(!native||data.can_resend)&&<button type="button" className="tm-button" disabled={uncertain||!!busy} aria-expanded={panel === 'resend'} onClick={() => setPanel(panel === 'resend' ? '' : 'resend')}><Send size={16} aria-hidden="true"/> Send items again</button>}
          </div>

          {panel === 'issue' && <form className="tm-sheet-form" onSubmit={submitIssue}>
            <h3>Log an issue</h3>
            <label>What went wrong
              <select value={issue.type} onChange={event => setIssue({ ...issue, type: event.target.value })}>
                {Object.entries(data.issue_types).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
              </select>
            </label>
            <label>Details (optional)
              <textarea rows={3} maxLength={1000} value={issue.text} onChange={event => setIssue({ ...issue, text: event.target.value })}/>
            </label>
            <button className="tm-button tm-primary" disabled={!!busy}>Save issue</button>
          </form>}

          {native&&data.cash_refund_pending&&<section className="tm-sheet-block"><h3>Cash refund reserved</h3><p>{fmt(data.cash_refund_pending.amount_pence/100)} · {data.cash_refund_pending.reason}</p><p>Return this amount once, then confirm. If the cash has not been returned, cancel the reservation.</p><div className="tm-actions"><button className="tm-button tm-primary" disabled={uncertain||!!busy} onClick={()=>resolveCashRefund('confirm')}>Cash returned</button><button className="tm-button" disabled={uncertain||!!busy} onClick={()=>resolveCashRefund('cancel')}>Cancel reservation</button></div></section>}
          {panel === 'refund' && <form className="tm-sheet-form" onSubmit={submitRefund}>
            <h3>Refund</h3>
            <div className="tm-chips" role="group" aria-label="What to refund">
              {(native?[...(data.item_refunds_available?[['items','Some items']]:[]),['all','Remaining balance'],['custom','Another amount']]:[['items', 'Some items'], ['all', 'Whole order'], ['custom', 'Another amount']]).map(([key, label]) =>
                <button key={key} type="button" aria-pressed={refund.mode === key} onClick={() => setRefund({ ...refund, mode: key })}>{label}</button>)}
            </div>
            {refund.mode === 'items' && <ul className="tm-sheet-pick">
              {items.map(item => {
                const left = item.quantity - item.refunded_qty;
                return left > 0 && <li key={item.id}><span>{item.name} <small>{native?fmt((item.refund_amounts_pence?.[refund.lines[item.id]||1]??0)/100)+' for selected quantity':fmt(item.unit)+' each'}</small></span>
                  <Stepper label={item.name} value={refund.lines[item.id] || 0} max={left}
                    onChange={qty => setRefund({ ...refund, lines: { ...refund.lines, [item.id]: qty } })}/></li>;
              })}
            </ul>}
            {refund.mode === 'custom' && <label>Amount
              <input inputMode="decimal" value={refund.custom} onChange={event => setRefund({ ...refund, custom: event.target.value.replace(/[^\d.]/g, '') })}/>
              <small>Up to {fmt(data.refundable)}</small>
            </label>}
            <label>Reason (the customer may see this)
              <input maxLength={300} value={refund.reason} onChange={event => setRefund({ ...refund, reason: event.target.value })}/>
            </label>
            {native?<p className="tm-sheet-help">{data.card_refund?'Card refund · amount recorded against the native journal.':'Cash refund · reserve the amount before returning money from the drawer.'}{!data.item_refunds_available&&' Item-level refunds are unavailable where a previous refund has no item allocation.'}</p>:data.card_refund
              ? <fieldset><legend>How the money goes back</legend>
                  <label className="tm-radio"><input type="radio" checked={refund.toCard} onChange={() => setRefund({ ...refund, toCard: true })}/> Back to their card automatically</label>
                  <label className="tm-radio"><input type="radio" checked={!refund.toCard} onChange={() => setRefund({ ...refund, toCard: false })}/> I will give it back myself</label>
                </fieldset>
              : <p className="tm-sheet-help">Paid by {data.payment || 'cash or bank transfer'}, so the money can't go back automatically. Recording the refund keeps your takings right; give the customer the money yourself.</p>}
            <button className="tm-button tm-primary" disabled={!!busy || !(amount > 0)}>{native&&!data.card_refund?'Reserve':'Refund'} {amount > 0 ? fmt(amount) : ''}</button>
          </form>}

          {panel === 'resend' && <form className="tm-sheet-form" onSubmit={submitResend}>
            <h3>Send items again</h3>
            <p className="tm-sheet-help">Makes a free order for the same customer and address. It appears on the board as a new order.</p>
            <ul className="tm-sheet-pick">
              {items.filter(item=>!native||item.resend_left>0).map(item => <li key={item.id}><span>{item.name}</span>
                <Stepper label={item.name} value={resend.lines[item.id] || 0} max={native?item.resend_left:item.quantity}
                  onChange={qty => setResend({ ...resend, lines: { ...resend.lines, [item.id]: qty } })}/></li>)}
            </ul>
            <label>Note for the kitchen (optional){native&&<small> Included in the customer’s order record.</small>}
              <input maxLength={300} value={resend.reason} onChange={event => setResend({ ...resend, reason: event.target.value })}/>
            </label>
            <button className="tm-button tm-primary" disabled={!!busy}>Send to kitchen</button>
          </form>}

          {data.refunds?.length > 0 && <section className="tm-sheet-block" aria-labelledby="tm-sheet-refunds">
            <h3 id="tm-sheet-refunds">Refunds</h3>
            <ul className="tm-sheet-log">{data.refunds.map((item, index) => <li key={index}>
              <b>{fmt(item.amount)}</b> {item.to_card ? 'to card' : 'manual'} · {item.when}{item.reason && <> · {item.reason}</>}</li>)}</ul>
          </section>}

          <section className="tm-sheet-block" aria-labelledby="tm-sheet-history">
            <h3 id="tm-sheet-history">History</h3>
            {data.notes?.length ? <ul className="tm-sheet-log">{data.notes.map((note, index) =>
              <li key={index} data-issue={note.issue || undefined}><small>{note.when}{note.customer ? ' · sent to customer' : ''}</small>{note.text}</li>)}</ul>
              : <p className="tm-sheet-help">Nothing logged yet.</p>}
          </section>
        </>}
      </div>
    </dialog>
  );
}
