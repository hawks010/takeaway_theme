import React, { useCallback, useEffect, useRef, useState } from 'react';
import { AlertTriangle, ChefHat, Phone, RefreshCw, Search, WifiOff } from 'lucide-react';
import { OrderSheet } from './wp-order-sheet.jsx';
import { ServiceBar, TicketInfo } from './wp-service.jsx';
import { managerRequest } from './wp-request.js';
import { orderLane, actionLabel, classifyFailure, nextPrepMinutes, restChild, withParams, stageClock, minutesText } from './desk.js';

const REFRESH_MS = 20000;
const views = [['all', 'All'], ['new', 'New'], ['cooking', 'In kitchen'], ['ready', 'Ready and out']];
const stageTag = {
  pending: ['Payment pending', 'preparing'], processing: ['New', undefined], 'on-hold': ['On hold', undefined],
  'ttos-accepted': ['Accepted', 'accepted'], 'ttos-prepping': ['Cooking', 'preparing'],
  'ttos-ready': ['Ready', 'ready'], 'ttos-out': ['Out for delivery', 'accepted'],
};
// What staff must know about the money before they cook. Kept short enough to read across a kitchen.
const payLine = (order, money, method) => ({
  paid: ['Paid online', 'ready'],
  collected: ['Cash received', 'ready'],
  cash: ['Cash · take ' + money(order.total, order.currency) + (method === 'collection' ? ' at collection' : ' on delivery'), 'preparing'],
  check: ['Check payment arrived · ' + (order.payment || 'manual payment'), 'preparing'],
  awaiting: ['Waiting for payment', undefined],
  replacement: ['Free replacement' + (order.replacement_of ? ' for #' + order.replacement_of : ''), 'accepted'],
}[order.pay] ?? [order.payment || 'Payment', undefined]);

export function waitText(minutes) {
  if (minutes == null) return '—';
  if (minutes >= 1440) return 'Over a day';
  if (minutes >= 60) return Math.floor(minutes / 60) + ' h ' + (minutes % 60) + ' min';
  return minutes + ' min';
}

const failureText = {
  offline: 'Not sent. The connection dropped. Retry when you are back online. A retry is safe.',
  conflict: 'This order changed on another screen. The desk has been refreshed.',
  busy: 'Someone else is updating this order. Try again in a moment.',
  denied: 'Access expired. Reload the page and sign in again.',
};

function OrderCard({ kitchen, order, drivers, config, money, onSaved, onConflict, onOpen, now }) {
  const [busy, setBusy] = useState('');
  const [failure, setFailure] = useState(null);
  const [prep, setPrep] = useState('15');
  const [driver, setDriver] = useState(order.driver ? String(order.driver.id) : '');
  const controller = useRef(null);
  useEffect(() => () => controller.current?.abort(), []);
  useEffect(() => setDriver(order.driver ? String(order.driver.id) : ''), [order.driver?.id]);
  const method = order.method || order.service_preference || 'delivery';
  const [tag, tone] = stageTag[order.stage] ?? [order.woo_status, undefined];
  const [payText, payTone] = config.ticketsOnly ? (
    ['awaiting','check'].includes(order.pay) ? ['Check payment with the counter','preparing'] :
    ['processing','pending','on-hold'].includes(order.stage) ? ['Awaiting acceptance','preparing'] : ['Accepted','ready']
  ) : payLine(order, money, method);
  const awaiting = order.pay === 'awaiting';
  const clock = stageClock(order, now);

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
        <h3 id={'tm-desk-' + order.id}>{config.ticketsOnly?'#'+order.id:<button type="button" className="tm-card-open" onClick={() => onOpen(order.id)} aria-label={'Order #' + order.id + ', open details'}>#{order.id}</button>}</h3>
        <span className="tm-tag" data-tone={method==='collection'?'ready':'accepted'}>{method==='collection'?'Collection':'Delivery'}{order.postcode && ' · '+order.postcode}</span>
      </div>
      {clock && !order.earlier && <p className="tm-clock" data-late={clock.late || undefined}>
        <b>{clock.label} {minutesText(clock.minutes)}</b>
        {clock.total != null && clock.label !== 'Waiting' && <span> · {minutesText(clock.total)} since order</span>}
        {clock.late && <span className="tm-late"> · Late</span>}
      </p>}
      {order.earlier && <strong className="tm-ticket-note">Received before today</strong>}
      {(order.allergens?.length > 0 || order.allergy_note) && <p className="tm-allergy tm-allergy-card">
        <AlertTriangle size={16} aria-hidden="true"/>
        <span>{order.allergens?.length > 0 && <><b>Allergy information</b> {order.allergens.join(' / ')}</>}{order.allergy_note && <>{order.allergens?.length ? '. ' : ''}<b>Allergy in note</b></>}</span>
      </p>}
      {order.profile_allergies && <p className="tm-allergy"><b>Customer allergy alert</b> {order.profile_allergies} · Confirm before cooking</p>}
      <div className="tm-ticket-meta"><strong>{order.customer}</strong> {order.received}</div>
      <TicketInfo order={order} now={now}/>
      <p className="tm-pay" data-pay={order.pay || 'unknown'}><span className="tm-tag" data-tone={payTone}>{payText}</span></p>
      {awaiting && <p className="tm-pay-help">The customer has not finished paying online. Do not start this order yet.</p>}
      {!['awaiting','check'].includes(order.pay) && !['processing','pending'].includes(order.stage) && <span className="tm-tag" data-tone={tone}>{tag}</span>}
      {!!order.items?.length && <ul className="tm-items">
        {order.items.map(item=><li key={item.id}><b>{item.quantity} ×</b> {item.name}
          {item.choices.map(({label,value},i)=><div key={i}>{label} · {value}</div>)}
        </li>)}
      </ul>}
      {order.note && <p className="tm-ticket-note">{order.note}</p>}
      {order.due && <b>Ready by {order.due}</b>}
      {order.eta && !awaiting && <span>Arrives about {order.eta}</span>}
      {order.driver && <span>Driver · {order.driver.name}</span>}
      {(order.issues > 0 || order.refunded > 0) && <span className="tm-card-flags">{order.issues > 0 && <>{order.issues} issue{order.issues > 1 ? 's' : ''} logged</>}{order.issues > 0 && order.refunded > 0 && ' · '}{order.refunded > 0 && <>{money(order.refunded, order.currency)} refunded</>}</span>}
      {!config.ticketsOnly&&<><div className="tm-card-links">
        {order.phone && <a href={'tel:' + order.phone.replace(/[^\d+]/g, '')} className="tm-button tm-quiet"><Phone size={15} aria-hidden="true"/> Call</a>}
        <button type="button" className="tm-button tm-quiet" onClick={() => onOpen(order.id)}>Order details</button>
      </div>
      <div className="tm-ticket-total"><strong>{money(order.total,order.currency)}</strong> {order.pay === 'paid' || order.pay === 'cash' ? order.payment : ''}</div></>}
      {order.actions.length > 0 && (
        <div className="tm-desk-actions">
          {order.actions.includes('ttos-prepping') && (
            <label className="tm-desk-prep">
              Minutes to cook
              <input inputMode="numeric" value={prep} maxLength={3} onChange={event => setPrep(event.target.value.replace(/\D/g, ''))} />
            </label>
          )}
          {order.actions.map(status => {
            const label = actionLabel(status, method);
            return <button key={status} type="button" disabled={!!busy}
              className={'tm-button' + (status === 'cancelled' ? ' tm-danger' : awaiting ? ' tm-quiet' : ' tm-primary')}
              onClick={() => {
                if (status === 'cancelled' && !window.confirm(`Cancel order #${order.id}? This does not refund the customer.`)) return;
                if (['ttos-prepping','ttos-ready'].includes(status) && order.desk?.start > now &&
                    !window.confirm('This is a scheduled order for '+order.requested_time.replace('T',' ')+'. Continue early?')) return;
                act(status);
              }}>
              {label}
            </button>;
          })}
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

function BoardAlerts({ waiting, serverTime }) {
  const audio = useRef(null);
  const [enabled, setEnabled] = useState(false);
  const [error, setError] = useState('');
  const last = useRef({ ids: [], at: 0 });
  const title = useRef(document.title);
  const count = waiting?.length || 0;
  useEffect(() => {
    document.title = count ? '(' + count + ') ' + title.current : title.current;
    return () => { document.title = title.current; };
  }, [count]);
  useEffect(() => () => { audio.current?.close(); }, []);
  function ring(urgent) {
    const ctx = audio.current;
    if (!ctx || ctx.state !== 'running') return;
    [740, 988].forEach((hz, i) => {
      const tone = ctx.createOscillator(), volume = ctx.createGain(), at = ctx.currentTime + i * 0.21;
      tone.frequency.value = hz;
      volume.gain.setValueAtTime(0.001, at);
      volume.gain.exponentialRampToValueAtTime(urgent ? 0.32 : 0.16, at + 0.02);
      volume.gain.exponentialRampToValueAtTime(0.001, at + 0.32);
      tone.connect(volume).connect(ctx.destination);
      tone.start(at);
      tone.stop(at + 0.34);
    });
  }
  async function toggle() {
    if (enabled) { setEnabled(false); return; }
    try {
      audio.current ??= new (window.AudioContext || window.webkitAudioContext)();
      await audio.current.resume();
      if (audio.current.state !== 'running') throw new Error();
      setEnabled(true);
      setError('');
      if (!count) ring(false);
      last.current = { ids: [], at: 0 };
    } catch { setError('Sound unavailable. Check this browser’s audio permissions.'); }
  }
  useEffect(() => {
    if (!enabled || !waiting) return;
    const ids = waiting.map(row => row.id);
    const urgent = waiting.some(row => row.placed && serverTime - row.placed >= 180);
    if (ids.length && (ids.some(id => !last.current.ids.includes(id)) || serverTime - last.current.at >= (urgent ? 20 : 40))) {
      ring(urgent);
      last.current.at = serverTime;
    }
    last.current.ids = ids;
  }, [enabled, waiting, serverTime]);
  return <>
    <button className="tm-button" type="button" aria-pressed={enabled} onClick={toggle}>Sound {enabled ? 'on' : 'off'}</button>
    {error && <span role="alert">{error}</span>}
  </>;
}

export function OrderDesk({ config, money, service, kitchen=false, onServiceChange }) {
  const [savingBusy, setSavingBusy] = useState(false);
  async function toggleBusy() {
    setSavingBusy(true);
    try {
      const next = await managerRequest(config.todayEndpoint, config.nonce, { revision: service.revision, busy: !service.busy_minutes }, new AbortController());
      onServiceChange(next);
      setNotice(next.busy_minutes ? 'Busy mode adds 15 minutes for the next hour.' : 'Normal preparation times restored.');
    } catch (error) { setNotice(error.message || 'Could not change busy mode. Refresh and try again.'); }
    finally { setSavingBusy(false); }
  }
  const [filters, setFilters] = useState({ page: 1, service: 'all', view: 'all' });
  const [data, setData] = useState(null);
  const [state, setState] = useState({ loading: true, error: '', online: typeof navigator === 'undefined' ? true : navigator.onLine });
  const [notice, setNotice] = useState('');
  const [open, setOpen] = useState(null);
  const [lookup, setLookup] = useState('');
  const [tick, setTick] = useState(0);
  useEffect(() => { const timer = setInterval(() => setTick(value => value + 1), 30000); return () => clearInterval(timer); }, []);
  const offset = useRef(0);
  const inflight = useRef(null);

  const load = useCallback(async () => {
    inflight.current?.abort();
    const controller = new AbortController();
    inflight.current = controller;
    setState(previous => ({ ...previous, loading: true }));
    try {
      const next = await managerRequest(withParams(config.ordersEndpoint, { board: true, kitchen, ...filters }), config.nonce, null, controller);
      if (inflight.current !== controller) return;
      if (next.server_ts) offset.current = next.server_ts - Date.now() / 1000;
      setData(next);
      setState(previous => ({ ...previous, loading: false, error: '', online: true }));
    } catch (error) {
      if (inflight.current !== controller) return;
      const kind = classifyFailure(error);
      setState(previous => ({ ...previous, loading: false, error: kind === 'denied' ? failureText.denied : kind, online: kind === 'offline' ? false : previous.online }));
    } finally {
      if (inflight.current === controller) inflight.current = null;
    }
  }, [config.ordersEndpoint, config.nonce, filters, kitchen]);

  useEffect(() => {
    load();
    const refreshVisible = () => { if (!document.hidden) load(); };
    const timer = setInterval(load, REFRESH_MS);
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
    if (order) {
      const remove = ['completed','cancelled'].includes(order.stage);
      setData(previous => previous && ({ ...previous, orders: remove
        ? previous.orders.filter(item => item.id !== order.id)
        : previous.orders.map(item => item.id === order.id ? order : item) }));
    }
    load();
  }

  const counts = data?.counts ?? {};
  const lane = order => ['awaiting','check'].includes(order.pay)?'review':orderLane(order.stage);
  const stages = kitchen ? views : [...views,['review','Payment review']];
  const waiting = data?.waiting || [];
  const oldest = waiting.reduce((min, row) => row.placed && (!min || row.placed < min) ? row.placed : min, 0);
  const oldestMinutes = oldest && data?.server_ts ? Math.max(0, Math.floor((data.server_ts - oldest) / 60)) : oldest ? Math.max(0, Math.floor((Date.now() / 1000 - oldest) / 60)) : null;
  const now = data ? Math.floor(Date.now() / 1000 + offset.current) + tick * 0 : null;
  const card = order => <OrderCard now={now} kitchen={kitchen} key={order.id} order={order} drivers={data.drivers} config={config} money={money} onSaved={saved} onConflict={load} onOpen={setOpen} />;
  const reviewRows=data?.orders.filter(order=>lane(order)==='review')||[];
  const columns = filters.view === 'all' ? (kitchen?views.slice(1):[...views.slice(1), ['done','Done']]) : stages.filter(([key])=>key===filters.view);
  const updateFilter = (name,value) => {
    setData(null);
    setFilters(previous=>({...previous,[name]:value,page:1}));
  };
  return (
    <section className="tm-board" aria-label="Orders">
      {data && !kitchen && <div className="tm-commission-summary"><span>Kitchen display · {data.printing?'Printer relay configured':'Screen only'}</span>{data.commission && <a href="#launch">Commissioning · {data.commission.pending} checks left</a>}</div>}
      <dl className="tm-board-summary" data-kitchen={kitchen}>
        <div data-urgent={waiting.length > 0 || undefined}><dt>To accept</dt><dd>{data ? waiting.length : '—'}</dd></div>
        <div><dt>Oldest waiting</dt><dd>{data ? (waiting.length ? waitText(oldestMinutes) : 'None') : '—'}</dd></div>
      {!kitchen && !config.ticketsOnly&&<div><dt>Prep time</dt><dd>{service?.prep_minutes ? service.prep_minutes + ' min' : '—'}</dd></div>}
        {!kitchen && (config.overviewEndpoint
          ? <div><dt>Paid web sales today</dt><dd>{service?.gross != null ? money(service.gross, service.currency) : '—'}</dd></div>
          : <div><dt>Waiting for payment</dt><dd>{data ? counts.review : '—'}</dd></div>)}
      </dl>
      {!config.ticketsOnly&&<ServiceBar config={config} kitchen={kitchen} reload={load} branch={filters.branch || ''} filter={value=>updateFilter('branch',value)}/>}
      <div className="tm-board-filters">
        <div className="tm-chips" role="group" aria-label="Stage">
          {stages.map(([key,label])=><button key={key} type="button" aria-pressed={filters.view===key} onClick={()=>updateFilter('view',key)}>
            {label}{key in counts && <span>{counts[key]}</span>}
          </button>)}
        </div>
        <div className="tm-chips" role="group" aria-label="Service">
          {[['all','All services'],['delivery','Delivery'],['collection','Collection']].map(([key,label])=>
            <button key={key} type="button" aria-pressed={filters.service===key} onClick={()=>updateFilter('service',key)}>{label}</button>)}
        </div>
        <form className="tm-find" role="search" onSubmit={event => { event.preventDefault(); const id = parseInt(lookup.replace(/\D/g, ''), 10); if (id) setOpen(id); }}>
          <label className="tm-visually-hidden" htmlFor="tm-find-order">Find an order by number</label>
          <Search size={16} aria-hidden="true"/>
          <input id="tm-find-order" inputMode="numeric" placeholder="Find order #" value={lookup} onChange={event => setLookup(event.target.value)}/>
        </form>
        <div className="tm-board-tools">
          <BoardAlerts waiting={data?.waiting} serverTime={data?.server_ts}/>
          {onServiceChange && service?.can_override && <button type="button" className="tm-button" disabled={savingBusy}
            aria-pressed={!!service.busy_minutes} onClick={toggleBusy}>{savingBusy ? 'Saving…' : service.busy_minutes ? 'End busy mode' : 'Busy +15 min (1 hour)'}</button>}
          <span className="tm-updated" aria-live="off">{data ? 'Updated ' + data.checked_at.slice(0,5) : 'Loading'}</span>
          <button type="button" className="tm-icon-button" onClick={load} disabled={state.loading} aria-label="Refresh orders" title="Refresh orders (also refreshes every 20 seconds)">
            <RefreshCw size={17} aria-hidden="true" className={state.loading ? 'tm-spin' : undefined}/>
          </button>
      {!config.ticketsOnly&&<a className="tm-button tm-kitchen-link" href={kitchen?'#orders':config.kds?'#kitchen':config.kitchenUrl}><ChefHat size={17} aria-hidden="true"/> {kitchen?'Orders':'Kitchen screen'}</a>}
        </div>
      </div>
      {!!data?.low_stock?.length && <p className="tm-message" role="status">Low stock · {data.low_stock.join(', ')}</p>}
      {!kitchen && !!counts.review && filters.view==='all' && <details className="tm-awaiting">
        <summary>{counts.review} awaiting payment or review</summary>
        <button type="button" className="tm-button" onClick={()=>updateFilter('view','review')}>Show all payment checks</button>
        {!!reviewRows.length && <ul>{reviewRows.map(card)}</ul>}
      </details>}
      {(!state.online || state.error === 'offline') && (
        <div className="tm-message tm-offline" role="alert">
          <WifiOff size={16} aria-hidden="true" />
          {data ? `Offline. These orders were last updated at ${data.checked_at} and may be out of date. The desk reconnects by itself.` : 'Offline. The desk will load when the connection is back.'}
        </div>
      )}
      {state.error && state.error !== 'offline' && <div className="tm-message" role="alert">{failureText[state.error] ?? 'Could not refresh the desk. Try again.'} {data && 'Previous orders shown.'}</div>}
      <p className="tm-visually-hidden" role="status">{notice}</p>
      {!data && state.loading && <p className="tm-empty" role="status">Loading orders…</p>}
      {data && <>
        {(data.has_more || filters.page > 1) && <div className="tm-board-controls">
          <span>Live orders · Page {filters.page} of {Math.max(filters.page,Math.ceil(counts[filters.view] / 25))}</span>
          {[-1,1].map(delta=><button className="tm-button" key={delta} disabled={state.loading || (delta<0 ? filters.page===1 : !data.has_more)}
            onClick={()=>{setData(null);setFilters(f=>({...f,page:f.page+delta}));}}>{delta<0?'Previous':'Next'}</button>)}
        </div>}
        <div className="tm-lanes" data-kitchen={kitchen} data-single={columns.length===1}>
          {columns.map(([id,label])=>{
            const done = id==='done';
            const list = done ? data.done : data.orders.filter(order=>lane(order)===id);
            const otherPages = !done && counts[id] > list.length;
            return <section className="tm-lane" key={id} aria-label={label} data-empty={!otherPages && !list?.length || undefined}>
              <h2>{label}<span>{counts[id] ?? list?.length ?? '—'}</span></h2>
              {otherPages && filters.view==='all' && <button type="button" className="tm-button" onClick={()=>updateFilter('view',id)}>View {label.toLowerCase()} ({counts[id]})</button>}
              {list?.length ? <ul>
                {list.map(order=>done ?
                  <li key={order.id} className="tm-desk-card">
                    <div className="tm-desk-top"><button type="button" className="tm-card-open" onClick={() => setOpen(order.id)} aria-label={'Order #' + order.id + ', open details'}>#{order.id}</button><span>{order.time}</span></div>
                    <div className="tm-desk-top">{order.method==='collection'?'Collection':'Delivery'}<b>{money(order.total,order.currency)}</b></div>
                  </li> : card(order)
                )}
              </ul> : otherPages ? null : <p>{!list ? 'History unavailable' : done ? 'No recent completions' : id === 'new' ? 'Nothing to accept' : 'No orders here'}</p>}

              {done && !!list?.length && <p>Up to six recent completions today</p>}
            </section>;
          })}
        </div>
      </>}
      {open && <OrderSheet key={open} config={config} orderId={open} money={money} onClose={() => setOpen(null)} onChanged={message => { setNotice(message); load(); }}/>}
    </section>
  );
}
