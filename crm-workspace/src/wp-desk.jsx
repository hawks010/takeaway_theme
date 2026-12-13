import React, { useCallback, useEffect, useRef, useState } from 'react';
import { ChefHat, ClipboardList, RefreshCw, WifiOff } from 'lucide-react';
import { managerRequest } from './wp-request.js';
import { actionLabel, classifyFailure, nextPrepMinutes, restChild, withParams } from './desk.js';

const REFRESH_MS = 20000;
const views = [['all', 'All'], ['new', 'New'], ['cooking', 'Cooking'], ['ready', 'Ready and out']];
const stageTag = {
  pending: ['New', undefined], processing: ['New', undefined], 'on-hold': ['On hold', undefined],
  'ttos-accepted': ['Accepted', 'accepted'], 'ttos-prepping': ['Cooking', 'preparing'],
  'ttos-ready': ['Ready', 'ready'], 'ttos-out': ['Out for delivery', 'accepted'],
};
const failureText = {
  offline: 'Not sent. The connection dropped. Retry when you are back online. A retry is safe.',
  conflict: 'This order changed on another screen. The desk has been refreshed.',
  busy: 'Someone else is updating this order. Try again in a moment.',
  denied: 'Access expired. Reload the page and sign in again.',
};

function OrderCard({ order, drivers, config, money, onSaved, onConflict }) {
  const [busy, setBusy] = useState('');
  const [failure, setFailure] = useState(null);
  const [prep, setPrep] = useState('15');
  const [driver, setDriver] = useState(order.driver ? String(order.driver.id) : '');
  const controller = useRef(null);
  useEffect(() => () => controller.current?.abort(), []);
  useEffect(() => setDriver(order.driver ? String(order.driver.id) : ''), [order.driver?.id]);
  const method = order.service_preference || 'delivery';
  const [tag, tone] = stageTag[order.stage] ?? [order.woo_status, undefined];

  async function send(body, label) {
    if (controller.current) return;
    const current = new AbortController();
    controller.current = current;
    setBusy(label);
    setFailure(null);
    try {
      const data = await managerRequest(restChild(config.ordersEndpoint, order.id), config.nonce, body, current);
      onSaved(data.order, data.message);
    } catch (error) {
      const kind = classifyFailure(error);
      setFailure({ kind, body, label, message: failureText[kind] ?? error.message });
      if (kind === 'conflict') onConflict();
    } finally {
      controller.current = null;
      setBusy('');
    }
  }

  function act(status) {
    const body = { status, expected_stage: order.stage };
    if (status === 'ttos-prepping') body.prep_minutes = nextPrepMinutes(prep);
    send(body, actionLabel(status, method));
  }

  return (
    <li className="tm-desk-card" aria-labelledby={'tm-desk-' + order.id}>
      <div className="tm-desk-top">
        <h3 id={'tm-desk-' + order.id}>#{order.id}{order.customer && <span> {order.customer}</span>}</h3>
        <span className="tm-tag" data-tone={tone}>{tag}</span>
      </div>
      <dl className="tm-desk-facts">
        <div><dt>Service</dt><dd>{method === 'collection' ? 'Collection' : 'Delivery'}{order.postcode && ` · ${order.postcode}`}</dd></div>
        <div><dt>Received</dt><dd>{order.received || '-'}</dd></div>
        <div><dt>Total</dt><dd>{money(order.total, order.currency)}</dd></div>
        {order.due && <div><dt>Ready by</dt><dd>{order.due}</dd></div>}
        {order.eta && <div><dt>Predicted arrival</dt><dd>{order.eta}</dd></div>}
        {order.driver && <div><dt>Driver</dt><dd>{order.driver.name}</dd></div>}
      </dl>
      {!!order.items?.length && (
        <details>
          <summary>Order items</summary>
          <ul>
            {order.items.map(item => (
              <li key={item.id}>
                <strong>{item.quantity} × {item.name}</strong>
                {item.choices.length > 0 && (
                  <ul>{item.choices.map(({ label, value }) => <li key={JSON.stringify([label, value])}>{label}: {value}</li>)}</ul>
                )}
              </li>
            ))}
          </ul>
        </details>
      )}
      {order.actions.length > 0 && (
        <div className="tm-desk-actions">
          {order.actions.includes('ttos-prepping') && (
            <label className="tm-desk-prep">
              Minutes to cook
              <input inputMode="numeric" value={prep} maxLength={3} onChange={event => setPrep(event.target.value.replace(/\D/g, ''))} />
            </label>
          )}
          {order.actions.map(status => (
            <button key={status} type="button" disabled={!!busy}
              className={'tm-button' + (status === 'cancelled' ? ' tm-danger' : ' tm-primary')}
              onClick={() => {
                if (status === 'cancelled' && !window.confirm(`Cancel order #${order.id}? This does not refund the customer.`)) return;
                act(status);
              }}>
              {actionLabel(status, method)}
            </button>
          ))}
        </div>
      )}
      {order.can_assign && drivers.length > 0 && (
        <form className="tm-desk-driver" onSubmit={event => {
          event.preventDefault();
          send({ assign_driver: true, driver_id: Number(driver || 0) }, 'Saving driver');
        }}>
          <label>
            Driver
            <select value={driver} onChange={event => setDriver(event.target.value)} disabled={!!busy}>
              <option value="">No driver</option>
              {drivers.map(item => <option key={item.id} value={item.id}>{item.name}</option>)}
            </select>
          </label>
          <button className="tm-button" disabled={!!busy || driver === (order.driver ? String(order.driver.id) : '')}>Save driver</button>
        </form>
      )}
      <p role="status" className="tm-desk-status">{busy && `${busy}…`}</p>
      {failure && (
        <div role="alert" className="tm-desk-failure">
          <p>{failure.message}</p>
          {failure.kind === 'offline' || failure.kind === 'busy' ? (
            <button type="button" className="tm-button" onClick={() => send(failure.body, failure.label)}>Retry {failure.label}</button>
          ) : null}
        </div>
      )}
    </li>
  );
}

export function OrderDesk({ config, money }) {
  const [filters, setFilters] = useState({ view: 'all', service: 'all' });
  const [data, setData] = useState(null);
  const [state, setState] = useState({ loading: true, error: '', online: typeof navigator === 'undefined' ? true : navigator.onLine });
  const [notice, setNotice] = useState('');
  const inflight = useRef(null);

  const load = useCallback(async () => {
    inflight.current?.abort();
    const controller = new AbortController();
    inflight.current = controller;
    setState(previous => ({ ...previous, loading: true }));
    try {
      const next = await managerRequest(withParams(config.ordersEndpoint, { page: 1, ...filters }), config.nonce, null, controller);
      if (inflight.current !== controller) return;
      setData(next);
      setState(previous => ({ ...previous, loading: false, error: '', online: true }));
    } catch (error) {
      if (inflight.current !== controller) return;
      const kind = classifyFailure(error);
      setState(previous => ({ ...previous, loading: false, error: kind === 'denied' ? failureText.denied : kind, online: kind === 'offline' ? false : previous.online }));
    } finally {
      if (inflight.current === controller) inflight.current = null;
    }
  }, [config.ordersEndpoint, config.nonce, filters]);

  useEffect(() => {
    load();
    const refreshVisible = () => { if (!document.hidden) load(); };
    const timer = setInterval(refreshVisible, REFRESH_MS);
    const online = () => { setState(previous => ({ ...previous, online: true })); load(); };
    const offline = () => setState(previous => ({ ...previous, online: false }));
    addEventListener('online', online);
    addEventListener('offline', offline);
    document.addEventListener('visibilitychange', refreshVisible);
    return () => {
      clearInterval(timer);
      removeEventListener('online', online);
      removeEventListener('offline', offline);
      document.removeEventListener('visibilitychange', refreshVisible);
      inflight.current?.abort();
    };
  }, [load]);

  function saved(order, message) {
    setNotice(message);
    if (!order) return load();
    setData(previous => previous && ({ ...previous, orders: previous.orders.map(item => item.id === order.id ? order : item) }));
  }

  const counts = data?.counts ?? {};
  return (
    <section className="tm-panel" aria-labelledby="tm-desk-title">
      <div className="tm-heading-row">
        <div>
          <h2 id="tm-desk-title">Order Desk</h2>
          <p>Accept, cook and send orders. The desk refreshes every 20 seconds.</p>
        </div>
        <div className="tm-actions">
          <a className="tm-button" href={config.kitchenUrl}><ChefHat size={16} aria-hidden="true" /> Kitchen screen</a>
          <a className="tm-button" href={config.ordersUrl}><ClipboardList size={16} aria-hidden="true" /> Classic desk</a>
        </div>
      </div>
      <div className="tm-toolbar">
        <div className="tm-filter" role="group" aria-label="Show orders">
          {views.map(([key, label]) => (
            <button key={key} type="button" className="tm-button" aria-pressed={filters.view === key}
              onClick={() => setFilters(previous => ({ ...previous, view: key }))}>
              {label}{key in counts && <span className="tm-count">{counts[key]}</span>}
            </button>
          ))}
        </div>
        <div className="tm-actions">
          <label className="tm-inline-select">
            Service
            <select value={filters.service} onChange={event => setFilters(previous => ({ ...previous, service: event.target.value }))}>
              <option value="all">All</option>
              <option value="delivery">Delivery</option>
              <option value="collection">Collection</option>
            </select>
          </label>
          <button type="button" className="tm-button" onClick={load} disabled={state.loading}>
            <RefreshCw size={16} aria-hidden="true" /> {state.loading ? 'Refreshing…' : 'Refresh'}
          </button>
        </div>
      </div>
      {(!state.online || state.error === 'offline') && (
        <div className="tm-message tm-offline" role="alert">
          <WifiOff size={16} aria-hidden="true" />
          {data ? `Offline. These orders were last updated at ${data.checked_at} and may be out of date. The desk reconnects by itself.` : 'Offline. The desk will load when the connection is back.'}
        </div>
      )}
      {state.error && state.error !== 'offline' && <div className="tm-message" role="alert">{failureText[state.error] ?? 'Could not refresh the desk. Try again.'}</div>}
      <p className="tm-visually-hidden" role="status">{notice}</p>
      {!data && state.loading && <p className="tm-empty" role="status">Loading orders…</p>}
      {data && (data.orders.length ? (
        <ul className="tm-desk-grid" aria-label="Orders">
          {data.orders.map(order => (
            <OrderCard key={order.id} order={order} drivers={data.drivers} config={config} money={money} onSaved={saved} onConflict={load} />
          ))}
        </ul>
      ) : <p className="tm-empty">{filters.view === 'all' ? 'No active orders right now.' : 'No orders in this view.'}</p>)}
      {data?.has_more && <p className="tm-empty">Showing the newest 25. Use the classic desk for older active orders.</p>}
    </section>
  );
}
