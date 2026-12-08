import React, { useState } from 'react';
import { RefreshCw } from 'lucide-react';
import { useManagerRead } from './wp-request.js';

const methods = { collection: 'Collection', delivery: 'Delivery' };
const states = {
  open: ['Accepting orders', 'ready'],
  preorder: ['Scheduled orders only', 'accepted'],
  closed: ['Closed', undefined],
  paused: ['Paused', 'preparing'],
  unavailable: ['Unavailable', undefined],
};

export function Today({ config }) {
  const [attempt, setAttempt] = useState(0);
  const result = useManagerRead(config.todayEndpoint, config.nonce, attempt, 'GET');
  const data = result?.data;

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
        {config.todayPauseUrl && <a className="tm-button" href={config.todayPauseUrl}>Open pause and resume controls</a>}
      </div>
      {result?.error && <p className="tm-message" role="alert">{result.error}</p>}
      {data && (
        <>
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
