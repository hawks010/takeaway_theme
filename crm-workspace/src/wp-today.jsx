import React, { useEffect, useRef, useState } from 'react';
import { RefreshCw } from 'lucide-react';
import { managerRequest, useManagerRead } from './wp-request.js';
import { classifyFailure } from './desk.js';

const overrides = [
  ['normal', 'Normal hours', 'Follow the saved opening times.'],
  ['force_open', 'Open now', 'Take orders now, outside the saved hours.'],
  ['force_closed', 'Closed now', 'Stop all orders until you switch back.'],
  ['preorder', 'Scheduled orders only', 'Customers must pick a later time.'],
];

function Controls({ data, config, onSaved }) {
  const [busy, setBusy] = useState('');
  const [message, setMessage] = useState(null);
  const [override, setOverride] = useState(data.override);
  const [limit, setLimit] = useState(String(data.slot_limit));
  useEffect(() => setLimit(String(data.slot_limit)), [data.slot_limit]);
  const controller = useRef(null);
  useEffect(() => setOverride(data.override), [data.override]);
  useEffect(() => () => controller.current?.abort(), []);

  async function save(change, label) {
    if (controller.current) return;
    const current = new AbortController();
    controller.current = current;
    setBusy(label);
    setMessage(null);
    try {
      const next = await managerRequest(config.todayEndpoint, config.nonce, { revision: data.revision, ...change }, current);
      onSaved(next);
      setMessage({ text: change.slot_limit !== undefined
        ? next.slot_limit ? 'Saved. Up to ' + next.slot_limit + (next.slot_limit === 1 ? ' order' : ' orders') + ' every 15 minutes.' : 'Saved. The order limit is off.'
        : 'Saved. The shop now shows this to customers.' });
    } catch (error) {
      const kind = classifyFailure(error);
      setMessage({ error: true, text: kind === 'conflict' ? 'Trading status changed on another screen. It has been refreshed; check it and try again.'
        : kind === 'offline' ? 'Not saved. The connection dropped. Try again when you are back online.' : error.message });
      if (kind === 'conflict') onSaved(null);
    } finally {
      controller.current = null;
      setBusy('');
    }
  }

  return (
    <section className="tm-launch-section" aria-labelledby="tm-today-controls">
      <h3 id="tm-today-controls">Controls</h3>
      <div className="tm-today-controls">
        {data.can_pause && (
          <div className="tm-today-pause">
            <p>{data.paused ? 'Online ordering is paused. Customers cannot check out.' : 'Use pause when the kitchen is overwhelmed. Customers see that ordering is paused.'}</p>
            <button type="button" className={'tm-button ' + (data.paused ? 'tm-primary' : 'tm-danger')} disabled={!!busy}
              onClick={() => save({ paused: !data.paused }, data.paused ? 'Resuming orders' : 'Pausing orders')}>
              {data.paused ? 'Resume orders' : 'Pause orders'}
            </button>
          </div>
        )}
        {data.can_override && (
          <form className="tm-today-override" onSubmit={event => { event.preventDefault(); save({ override }, 'Saving opening'); }}>
            <fieldset disabled={!!busy}>
              <legend>Opening today</legend>
              {overrides.map(([value, label, help]) => (
                <label key={value} className="tm-choice">
                  <input type="radio" name="tm-override" value={value} checked={override === value} onChange={() => setOverride(value)} />
                  <span><strong>{label}</strong><small>{help}</small></span>
                </label>
              ))}
            </fieldset>
            <button className="tm-button tm-primary" disabled={!!busy || override === data.override}>Save opening</button>
          </form>
        )}
        {data.can_override && (
          <form className="tm-today-override" onSubmit={event => { event.preventDefault(); save({ slot_limit: Number(limit) }, 'Saving limit'); }}>
            <label htmlFor="tm-slot-limit"><strong>Orders per 15 minutes</strong></label>
            <p id="tm-slot-help">Delivery and collection share this limit. Customers must choose a time when a limit is set. Enter 0 for unlimited orders.</p>
            <input id="tm-slot-limit" type="number" min="0" max="999" step="1" inputMode="numeric" required
              aria-describedby="tm-slot-help" value={limit} onChange={event => setLimit(event.target.value)} disabled={!!busy} />
            <button className="tm-button tm-primary" disabled={!!busy || !limit || Number(limit) === data.slot_limit}>Save limit</button>
          </form>
        )}
      </div>
      <p role="status">{busy ? busy + '…' : !message?.error && message?.text}</p>
      {message?.error && <p role="alert" className="tm-error-text">{message.text}</p>}
    </section>
  );
}

const methods = { collection: 'Collection', delivery: 'Delivery' };
const states = {
  open: ['Accepting orders', 'ready'],
  preorder: ['Scheduled orders only', 'accepted'],
  closed: ['Closed', undefined],
  paused: ['Paused', 'preparing'],
  unavailable: ['Unavailable', undefined],
};

export function Today({ config, onServiceChange }) {
  const [attempt, setAttempt] = useState(0);
  const result = useManagerRead(config.todayEndpoint, config.nonce, attempt, 'GET');
  const [fresh, setFresh] = useState(null);
  useEffect(() => setFresh(null), [result]);
  const data = fresh ?? result?.data;
  useEffect(()=>{ onServiceChange(data ?? null); },[data,onServiceChange]);

  return (
    <section className="tm-panel" aria-labelledby="tm-today-title">
      <div className="tm-heading-row">
        <div>
          <h2 id="tm-today-title">Today</h2>
          <p>{data?.date ?? 'Trading status and web orders'}</p>
        </div>
        <button type="button" className="tm-button" aria-disabled={!result} onClick={() => {
          if (result) setAttempt(previous => previous + 1);
        }}>
          <RefreshCw size={16} aria-hidden="true" /> Refresh status
        </button>
      </div>
      <div className="tm-toolbar">
        <p role="status">{data ? `Checked at ${data.checked_at} in the shop timezone.` : !result ? 'Checking trading status…' : ''}</p>
      </div>
      {result?.error && <p className="tm-message" role="alert">{result.error}</p>}
      {data && (
        <>
          {(data.can_pause || data.can_override) && (
            <Controls data={data} config={config} onSaved={next => next ? setFresh(next) : setAttempt(previous => previous + 1)} />
          )}
          <section className="tm-launch-section" aria-labelledby="tm-today-trading">
            <h3 id="tm-today-trading">Online ordering</h3>
            {data.paused && (
              <p className="tm-launch-handoff">The emergency pause is on. Turning it off restores the shop’s saved hours and trading settings.</p>
            )}
            <ul className="tm-launch-list">
              {Object.entries(methods).map(([method, label]) => {
                const { state, detail } = data.services[method];
                const [status, tone] = states[state];
                return (
                  <li className="tm-launch-check" key={method}>
                    <div className="tm-launch-label"><h4>{label}</h4><span className="tm-tag" data-tone={tone}>{status}</span></div>
                    {detail && <p>{detail}</p>}
                  </li>
                );
              })}
            </ul>
          </section>
          {Object.hasOwn(data, 'paid_web_orders') && (
            <section className="tm-launch-section" aria-labelledby="tm-today-orders">
              <h3 id="tm-today-orders">Paid web orders today</h3>
              <p className="tm-launch-handoff"><strong>{data.paid_web_orders ?? 'Unavailable'}</strong></p>
              <p className="tm-launch-handoff">Storefront orders placed today in the shop’s currency and timezone, using the same basis as Reports.</p>
              {config.todayReportsUrl && <p className="tm-launch-handoff"><a className="tm-button" href={config.todayReportsUrl}>Open today’s web report</a></p>}
            </section>
          )}
        </>
      )}
    </section>
  );
}
