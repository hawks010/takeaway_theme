import { ServiceBar, TicketInfo } from './wp-service.jsx';
import './queue.css';
import React, { useCallback, useEffect, useRef, useState } from 'react';
import { AlertTriangle, ChefHat, Phone, RefreshCw, Search, WifiOff } from 'lucide-react';
import { OrderSheet } from './wp-order-sheet.jsx';
import { managerRequest } from './wp-request.js';
import { schedulePolling } from './polling.js';
import { orderLane, actionLabel, classifyFailure, nextPrepMinutes, restChild, withParams, stageClock, minutesText, verifiedBoard, boardIsStale } from './desk.js';

const REFRESH_MS = 20000;
const observationTime = () => ({ wall: Date.now(), monotonic: performance.now() });
const pollChallenge = () => Array.from(crypto.getRandomValues(new Uint8Array(16)),byte=>byte.toString(16).padStart(2,'0')).join('');
const baseViews = [['all', 'Live'], ['new', 'New'], ['cooking', 'Cooking'], ['ready', 'Ready and out']];
const stageTag = {
  scheduled: ['Scheduled', 'accepted'], pending: ['Payment pending', 'preparing'], processing: ['New', undefined], 'on-hold': ['On hold', undefined],
  'ttos-accepted': ['Accepted', 'accepted'], 'ttos-prepping': ['Cooking', 'preparing'],
  'ttos-ready': ['Ready', 'ready'], 'ttos-out': ['Out for delivery', 'accepted'],
};
// What staff must know about the money before they cook. Kept short enough to read across a kitchen.
const payLine = (order, money, method) => ({
  paid: ['Paid online', 'ready'],
  cash: ['Cash · take ' + money(order.total, order.currency) + (method === 'collection' ? ' at collection' : ' on delivery'), 'preparing'],
  check: [order.payment==='MANUAL_REVIEW' ? 'Check payment before cooking' : 'Check payment arrived · ' + (order.payment || 'manual payment'), 'preparing'],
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
  unknown: 'The order update may have been received. Check the refreshed order before trying again.',
  busy: 'Someone else is updating this order. Try again in a moment.',
  denied: 'Access expired. Reload the page and sign in again.',
};

function OrderCard({ kitchen, order, drivers, config, money, onSaved, onConflict, onOpen, now, blocked }) {
  const [busy, setBusy] = useState('');
  const [failure, setFailure] = useState(null);
  const [prep, setPrep] = useState('15');
  const [allergyAcknowledged,setAllergyAcknowledged]=useState(false);
  const [driver, setDriver] = useState(order.driver ? String(order.driver.id) : '');
  const controller = useRef(null);
  useEffect(() => () => controller.current?.abort(), []);
  useEffect(() => setDriver(order.driver ? String(order.driver.id) : ''), [order.driver?.id]);
  const method = order.method || order.service_preference || 'delivery';
  const [tag, tone] = stageTag[order.stage] ?? [order.woo_status, undefined];
  const [payText, payTone] = payLine(order, money, method);
  const awaiting = order.pay === 'awaiting';
  const clock = ['awaiting','check'].includes(order.pay) ? null : stageClock(order, now);

  async function send(body, label) {
    if (blocked || controller.current) return;
    const current = new AbortController();
    controller.current = current;
    setBusy(label);
    setFailure(null);
    try {
      const data = await managerRequest(restChild(config.ordersEndpoint, order.id), config.nonce, body, current);
      onSaved(data.order, data.message);
    } catch (error) {
      const classification = classifyFailure(error);
      const kind = config.engine==='core' && classification==='offline' ? 'unknown' : classification;
      setFailure({ kind, body, label, message: failureText[kind] ?? error.message });
      if (kind === 'conflict' || kind === 'unknown') onConflict();
    } finally {
      controller.current = null;
      setBusy('');
    }
  }

  function act(status) {
    const body = { status, expected_stage: order.stage };
    // The server refuses to accept an unpaid order unless staff confirmed it was paid another way.
    if (status === 'ttos-accepted' && (order.pay === 'awaiting' || order.pay === 'check')) body.paid_confirmed = true;
    if (order.allergy_requirement&&status==='ttos-accepted') body.allergy_acknowledged=allergyAcknowledged;
    if (status === 'ttos-prepping') body.prep_minutes = nextPrepMinutes(prep);
    send(body, actionLabel(status, method));
  }

  return (
    <li className="tm-desk-card" aria-labelledby={'tm-desk-' + order.id}>
      <div className="tm-desk-top">
        <h3 id={'tm-desk-' + order.id}><button type="button" className="tm-card-open" disabled={blocked} onClick={() => onOpen(order.id)} aria-label={'Order #' + order.id + ', open details'}>#{order.id}</button></h3>
        <span className="tm-tag" data-tone={method==='collection'?'ready':'accepted'}>{method==='collection'?'Collection':method==='counter'?'Counter':method==='table'?'Table '+order.table_number:'Delivery'}{order.postcode && ' · '+order.postcode}</span>
      </div>
      {clock && !order.earlier && <p className="tm-clock" data-late={clock.late || undefined}>
        <b>{clock.label} {minutesText(clock.minutes)}</b>
        {clock.total != null && clock.label !== 'Waiting' && <span> · {minutesText(clock.total)} since order</span>}
        {clock.late && <span className="tm-late"> · Late</span>}
      </p>}
      {order.earlier && <strong className="tm-ticket-note">Received before today</strong>}
      {(order.allergens?.length > 0 || order.allergy_note) && <p className="tm-allergy tm-allergy-card">
        <AlertTriangle size={16} aria-hidden="true"/>
        <span>{order.allergens?.length > 0 && <><b>Allergy information</b> {order.allergens.join(' / ')}</>}{order.allergy_note && <>{order.allergens?.length ? '. ' : ''}<b>Customer allergy requirement</b>{order.allergy_requirement&&<span> · {order.allergy_requirement}</span>}</>}</span>
      </p>}
      {order.allergy_requirement&&order.stage==='processing'&&<label className="tm-check"><input type="checkbox" checked={allergyAcknowledged} onChange={event=>setAllergyAcknowledged(event.target.checked)}/>Confirmed requirements with the customer and kitchen</label>}
      <div className="tm-ticket-meta"><strong>{order.customer}</strong> {order.received}</div>
      {config.engine!=='core'&&<TicketInfo order={order} now={now}/>}
      <p className="tm-pay" data-pay={order.pay || 'unknown'}><span className="tm-tag" data-tone={payTone}>{payText}</span></p>
      {awaiting && <p className="tm-pay-help">The customer has not finished paying online. Do not start this order yet.</p>}
      {!['processing','pending','review'].includes(order.stage) && <span className="tm-tag" data-tone={tone}>{tag}</span>}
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
      <div className="tm-card-links">
        {order.phone && <a href={'tel:' + order.phone.replace(/[^\d+]/g, '')} className="tm-button tm-quiet"><Phone size={15} aria-hidden="true"/> Call</a>}
        <button type="button" className="tm-button tm-quiet" disabled={blocked} onClick={() => onOpen(order.id)}>Order details</button>
      </div>
      {order.discount>0&&<p>Includes {money(order.discount,order.currency)} account discount.</p>}
      <div className="tm-ticket-total"><strong>{money(order.total,order.currency)}</strong> {order.pay === 'paid' || order.pay === 'cash' ? order.payment : ''}</div>
      {order.actions.length > 0 && (
        <div className="tm-desk-actions">
          {config.engine!=='core' && order.actions.includes('ttos-prepping') && (
            <label className="tm-desk-prep">
              Minutes to cook
              <input inputMode="numeric" value={prep} maxLength={3} onChange={event => setPrep(event.target.value.replace(/\D/g, ''))} />
            </label>
          )}
          {order.actions.map(status => {
            const accept = status === 'ttos-accepted';
            // An unpaid online order gets no primary button: accepting it is an exception, not the next step.
            const label = awaiting && accept ? 'Paid another way? Accept' : actionLabel(status, method);
            return <button key={status} type="button" disabled={blocked||!!busy||Boolean(accept&&order.allergy_requirement&&!allergyAcknowledged)}
              className={'tm-button' + (status === 'cancelled' ? ' tm-danger' : awaiting ? ' tm-quiet' : ' tm-primary')}
              onClick={() => {
                if (status === 'cancelled' && !window.confirm(`Cancel order #${order.id}? This does not refund the customer.`)) return;
                if (accept && awaiting && !window.confirm(`Order #${order.id} has not been paid online. Only accept it if the customer has paid you another way, for example by phone or in the shop.`)) return;
                if (accept && order.pay === 'check' && !window.confirm(`Have you checked that ${money(order.total, order.currency)} for order #${order.id} has arrived?`)) return;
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
          send({ assign_driver: true, driver_id: Number(driver || 0), ...(config.engine==='core'?{expected_driver_id:order.driver?.id??0}:{}) }, 'Saving driver');
        }}>
          <label>
            Driver
            <select value={driver} onChange={event => setDriver(event.target.value)} disabled={blocked||!!busy}>
              <option value="">No driver</option>
              {drivers.map(item => <option key={item.id} value={item.id}>{item.name}</option>)}
            </select>
          </label>
          <button className="tm-button" disabled={blocked||!!busy || driver === (order.driver ? String(order.driver.id) : '')}>Save driver</button>
        </form>
      )}
      <p role="status" className="tm-desk-status">{busy && `${busy}…`}</p>
      {failure && (
        <div role="alert" className="tm-desk-failure">
          <p>{failure.message}</p>
          {failure.kind === 'offline' || failure.kind === 'busy' ? (
            <button type="button" className="tm-button" disabled={blocked} onClick={() => send(failure.body, failure.label)}>Retry {failure.label}</button>
          ) : failure.kind==='unknown' ? <button type="button" className="tm-button" onClick={onConflict}>Refresh order</button> : null}
        </div>
      )}
    </li>
  );
}

function BoardAlerts({ waiting, serverTime, stale }) {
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
  function ring(urgent,connectionLost=false) {
    const ctx = audio.current;
    if (!ctx || ctx.state !== 'running') return;
    (connectionLost?[440,330,220]:[740,988]).forEach((hz, i) => {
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
    if (!enabled || stale || !waiting) return;
    const ids = waiting.map(row => row.id);
    const urgent = waiting.some(row => row.placed && serverTime - row.placed >= 180);
    if (ids.length && (ids.some(id => !last.current.ids.includes(id)) || serverTime - last.current.at >= (urgent ? 20 : 40))) {
      ring(urgent);
      last.current.at = serverTime;
    }
    last.current.ids = ids;
  }, [enabled, waiting, serverTime, stale]);
  useEffect(()=>{
    if (!enabled || !stale) return;
    ring(true,true);
    const timer=setInterval(()=>ring(true,true),30000);
    return ()=>clearInterval(timer);
  },[enabled,stale]);
  return <>
    <button className="tm-button" type="button" aria-pressed={enabled} onClick={toggle}>Sound {enabled ? 'on' : 'off'}</button>
    {error && <span role="alert">{error}</span>}
  </>;
}

export function OrderDesk({ config, money, service, kitchen=false, onServiceChange }) {
  const native=config.engine==='core';
  const views=native?[...baseViews,['scheduled','Scheduled'],['done','Order history']]:baseViews;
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
  const [toolsOpen, setToolsOpen] = useState(false);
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
  const lastVerified=useRef(observationTime());
  const lastLegacyServerTime=useRef(0);
  const [stale,setStale]=useState(false);
  const blocked=stale||!state.online||!!state.error;
  useEffect(()=>{
    const check=()=>{
      const current=observationTime();
      setStale(boardIsStale(lastVerified.current,current.wall,current.monotonic));
    };
    const timer=setInterval(check,1000);
    document.addEventListener('visibilitychange',check);
    window.addEventListener('pageshow',check);
    return ()=>{
      clearInterval(timer);
      document.removeEventListener('visibilitychange',check);
      window.removeEventListener('pageshow',check);
    };
  },[]);
  useEffect(()=>{if(blocked)setOpen(null);},[blocked]);

  const load = useCallback(async () => {
    inflight.current?.abort();
    const controller = new AbortController();
    inflight.current = controller;
    setState(previous => ({ ...previous, loading: true }));
    try {
      const challenge=native?pollChallenge():null;
      const next = await managerRequest(withParams(config.ordersEndpoint, { board: true, ...filters, ...(challenge?{poll_key:challenge}:{}) }), config.nonce, null, controller);
      if (inflight.current !== controller) return;
      if (!verifiedBoard(next,challenge)) throw new Error('Unable to verify the latest board.');
      // Native responses must echo the unpredictable challenge. A legacy
      // response can only advance the freshness clock as its timestamp moves.
      if (native || next.server_ts>lastLegacyServerTime.current) {
        lastVerified.current=observationTime();
        lastLegacyServerTime.current=next.server_ts;
        setStale(false);
      }
      offset.current = next.server_ts - Date.now() / 1000;
      setData(next);
      if(native&&next.page===1&&filters.page>1)setFilters(previous=>({...previous,page:1}));
      setState(previous => ({ ...previous, loading: false, error: '', online: true }));
    } catch (error) {
      if (inflight.current !== controller) return;
      const kind = classifyFailure(error);
      if (kind === 'denied') { setData(null); setOpen(null); }
      setState(previous => ({ ...previous, loading: false, error: kind, online: kind === 'offline' ? false : previous.online }));
    } finally {
      if (inflight.current === controller) inflight.current = null;
    }
  }, [config.ordersEndpoint, config.nonce, filters, native]);

  useEffect(() => {
    // An active order desk is a dedicated alert surface even in a hidden tab.
    // Keep its urgent cadence and watchdog; skip overlapping scheduled reads.
    const poll = () => { if (!inflight.current && navigator.onLine !== false) void load(); };
    const stop = schedulePolling(config.ordersEndpoint, REFRESH_MS, poll, { visibleOnly: false });
    const online = () => { setState(previous => ({ ...previous, online: true })); poll(); };
    const offline = () => setState(previous => ({ ...previous, online: false }));
    addEventListener('online', online);
    addEventListener('offline', offline);
    return () => {
      stop();
      removeEventListener('online', online);
      removeEventListener('offline', offline);
      inflight.current?.abort();
      inflight.current = null;
    };
  }, [load,config.ordersEndpoint]);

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
  const isNew = order => orderLane(order.stage,native) === 'new';
  const toAccept = data ? data.orders.filter(order => isNew(order) && order.pay !== 'awaiting') : [];
  const waiting = data?.waiting ?? [];
  const waitingCount = data?.waiting_count ?? (data?.waiting ? waiting.length : toAccept.length);
  const awaitingPay = data ? data.orders.filter(order => isNew(order) && order.pay === 'awaiting') : [];
  const oldest = waiting.reduce((min,row)=>row.placed && (!min || row.placed<min) ? row.placed : min,0);
  const oldestMinutes = oldest && data?.server_ts ? Math.max(0, Math.floor((data.server_ts - oldest) / 60)) : oldest ? Math.max(0, Math.floor((Date.now() / 1000 - oldest) / 60)) : null;
  const now = data ? Math.floor(Date.now() / 1000 + offset.current) + tick * 0 : null;
  const card = order => <OrderCard now={now} kitchen={kitchen} key={order.id} order={order} drivers={data.drivers} config={config} money={money} onSaved={saved} onConflict={load} onOpen={setOpen} blocked={blocked}/>;
  const review = native && !kitchen && (config.corePayments==='1' || config.coreManagement==='1');
  const stages = review ? [...views,['review','Payment review']] : views;
  const candidates = filters.view === 'all'
    ? [...(native ? views.slice(1,-1) : views.slice(1)), ...(!kitchen && data?.done?.length ? [['done',native?'Recent history':'Done']] : [])]
    : stages.filter(([key])=>key===filters.view);
  const columns = filters.view!=='all' || !data ? candidates : candidates.filter(([id])=>
    id==='done' ? data.done?.length : counts[id] || data.orders.some(row=>orderLane(row.stage,native)===id));
  const filtered = filters.view!=='all' || filters.service!=='all' || !!filters.branch;
  const clearFilters = () => {
    setData(null);
    setFilters({page:1, service:'all', view:'all'});
  };
  const updateFilter = (name,value) => {
    if(filters[name]===value && filters.page===1)return;
    setData(null);
    setFilters(previous=>({...previous,[name]:value,page:1}));
  };
  return (
    <section className="tm-board" aria-label="Orders">
      <dl className="tm-board-summary">
        <div data-urgent={waitingCount > 0 || undefined}><dt>To accept</dt><dd>{data ? waitingCount : '—'}</dd></div>
        <div><dt>Oldest waiting</dt><dd>{data ? (waitingCount ? waitText(oldestMinutes) : 'None') : '—'}</dd></div>
        {service && <div><dt>Prep time</dt><dd>{service?.prep_minutes ? service.prep_minutes + ' min' : '—'}</dd></div>}
        {!kitchen && !native && (config.overviewEndpoint
          ? <div><dt>Paid web sales today</dt><dd>{service?.gross != null ? money(service.gross, service.currency) : '—'}</dd></div>
          : <div><dt>Waiting for payment</dt><dd>{data ? awaitingPay.length : '—'}</dd></div>)}
      </dl>
      <div className="tm-board-filters">
        <select className="tm-service-filter" aria-label="Service" value={filters.service} onChange={e=>updateFilter('service',e.target.value)}>
          {[['all','All services'],['delivery','Delivery'],['collection','Collection'],...(native?[['counter','Counter'],['table','Table']]:[])].map(([key,label])=>
            <option key={key} value={key}>{label}</option>)}
        </select>
        <form className="tm-find" role="search" onSubmit={event => { event.preventDefault(); const id = native?lookup.trim().replace(/^#/,'').toUpperCase():parseInt(lookup.replace(/\D/g, ''), 10); if (id&&!blocked) setOpen(id); }}>
          <label className="tm-visually-hidden" htmlFor="tm-find-order">Find an order by number</label>
          <Search size={16} aria-hidden="true"/>
          <input id="tm-find-order" inputMode={native?"text":"numeric"} placeholder="Find order #" value={lookup} onChange={event => setLookup(event.target.value)}/>
        </form>
        <div className="tm-board-tools">
          <BoardAlerts waiting={data?.waiting} serverTime={data?.server_ts} stale={stale}/>
          <button type="button" className="tm-button" aria-expanded={toolsOpen} aria-controls="tm-shift" onClick={()=>setToolsOpen(v=>!v)}>{service?.busy_minutes ? 'Busy mode · Tools' : 'More tools'}</button>
          <span className="tm-updated" aria-live="off">{data ? 'Updated ' + data.checked_at.slice(0,5) : 'Loading'}</span>
          <button type="button" className="tm-icon-button" onClick={load} disabled={state.loading} aria-label="Refresh orders" title="Refresh orders (also refreshes about every 20 seconds)">
            <RefreshCw size={17} aria-hidden="true" className={state.loading ? 'tm-spin' : undefined}/>
          </button>
        </div>
        <div id="tm-shift" className="tm-utilities" hidden={!toolsOpen}>
          {!native&&!config.ticketsOnly&&<ServiceBar config={config} kitchen={kitchen} reload={load} branch={filters.branch || ''} filter={value=>updateFilter('branch',value)}/>}
          {onServiceChange && service?.can_override && <button type="button" className="tm-button" disabled={blocked||savingBusy}
            aria-pressed={!!service.busy_minutes} onClick={toggleBusy}>{savingBusy ? 'Saving…' : service.busy_minutes ? 'End busy mode' : 'Busy +15 min (1 hour)'}</button>}
          <a className="tm-button tm-kitchen-link" href={kitchen?'#orders':config.kds?'#kitchen':config.kitchenUrl}><ChefHat size={17} aria-hidden="true"/> {kitchen?'Orders':'Kitchen screen'}</a>{native&&<a className="tm-button" href="#printer">Print queue</a>}{native&&!kitchen&&config.corePayments==='1'&&<a className="tm-button" href="#cash">Counter &amp; cash shifts</a>}{native&&!kitchen&&config.corePayments==='1'&&<a className="tm-button" href="#recovery">Payment recovery</a>}
        </div>
        <div className="tm-stage" role="group" aria-label="Stage">
          <select className="tm-service-filter tm-stage-picker" aria-label="Order stage" value={filters.view} onChange={e=>updateFilter('view',e.target.value)}>
            <option disabled value="review">Order stage</option>
            {stages.filter(([key])=>key!=='review').map(([key,label])=><option key={key} value={key}>{label}{key in counts ? ' ('+counts[key]+')' : ''}</option>)}
          </select>
          {stages.map(([key,label])=><button key={key} className={key==='review' ? 'tm-review-tab' : 'tm-stage-tab'} type="button" data-review={key==='review' && !!counts.review || undefined} aria-pressed={filters.view===key} onClick={()=>updateFilter('view',key)}>
            {label}{key in counts && <span>{counts[key]}</span>}
          </button>)}
          {filtered && <button type="button" className="tm-clear" onClick={clearFilters}>Clear filters</button>}
        </div>
      </div>
      {stale && <div className="tm-message tm-offline tm-connection-lost" role="alert">
        <WifiOff size={20} aria-hidden="true"/>
        <div><strong>Connection lost — orders are out of date.</strong> {data ? 'Last verified at '+data.checked_at+'. ' : ''}Check Wi-Fi or call support. Order controls will unlock after a fresh response.</div>
      </div>}
      {!stale&&(!state.online || state.error === 'offline') && (
        <div className="tm-message tm-offline" role="alert">
          <WifiOff size={16} aria-hidden="true" />
          {data ? `Offline. These orders were last updated at ${data.checked_at} and may be out of date. The desk reconnects by itself.` : 'Offline. The desk will load when the connection is back.'}
        </div>
      )}
      {!stale && state.error && state.error !== 'offline' && <div className="tm-message" role="alert">{failureText[state.error] ?? 'Could not refresh the desk. Try again.'} {data && 'Previous orders shown.'}</div>}
      <p className="tm-visually-hidden" role="status">{notice}</p>
      {!data && state.loading && <p className="tm-empty" role="status">Loading orders…</p>}
      {data && <>
        {(data.has_more || (data.page||filters.page) > 1) && <div className="tm-board-controls">
          <span>{filters.view==='all'?'Live orders':stages.find(([key])=>key===filters.view)?.[1]} · Page {data.page||filters.page} of {Math.max(data.page||filters.page,Math.ceil(counts[filters.view] / 25))}</span>
          {[-1,1].map(delta=><button className="tm-button" key={delta} disabled={state.loading || (delta<0 ? (data.page||filters.page)===1 : !data.has_more)}
            onClick={()=>{setData(null);setFilters(f=>({...f,page:(data.page||f.page)+delta}));}}>{delta<0?'Previous':'Next'}</button>)}
        </div>}
        {!data.orders.length && !data.done?.length && !data.has_more ? <div className="tm-quiet-board" role="status">
          <h2>{blocked ? 'Last known board' : filtered ? 'No matching orders' : 'No live orders'}</h2>
          <p>{blocked ? 'New orders may be waiting. Reconnect to check.' : filtered ? 'Try a different stage or service.' : 'New tickets will appear here automatically.'}</p>
        </div> : <div className="tm-lanes" data-kitchen={kitchen} data-single={columns.length===1}>
          {columns.map(([id,label])=>{
            const done = id==='done';
            const list = done ? data.done : id==='review' ? data.orders : id === 'new' ? toAccept : data.orders.filter(order=>orderLane(order.stage,native)===id);
            return <section className="tm-lane" key={id} aria-label={label} data-empty={!counts[id] && !list?.length && !(id === 'new' && awaitingPay.length) || undefined}>
              <h2>{label}<span>{done && filters.view==='all' ? list?.length : counts[id] ?? list?.length ?? '—'}</span></h2>
              {!done && filters.view==='all' && !list.length && counts[id]>0 && <button className="tm-button" onClick={()=>updateFilter('view',id)}>View {label.toLowerCase()} ({counts[id]})</button>}
              {list?.length ? <ul>
                {list.map(order=>done ?
                  <li key={order.id} className="tm-desk-card">
                    <div className="tm-desk-top"><button type="button" className="tm-card-open" disabled={blocked} onClick={() => setOpen(order.id)} aria-label={'Order #' + order.id + ', open details'}>#{order.id}</button><span>{order.time}</span></div>
                    <div className="tm-desk-top">{order.method==='collection'?'Collection':order.method==='counter'?'Counter':order.method==='table'?'Table '+order.table_number:'Delivery'}<b>{money(order.total,order.currency)}</b></div>
                  </li> : card(order)
                )}
              </ul> : <p>{!list ? 'History unavailable' : counts[id] ? 'More tickets on another page' : done ? 'No recent completions' : id === 'new' ? 'Nothing to accept' : 'No orders here'}</p>}
              {id === 'new' && awaitingPay.length > 0 && <details className="tm-awaiting">
                <summary>Waiting for payment <span>{awaitingPay.length}</span></summary>
                <p>Online payment not finished. These move to the top when the payment goes through.</p>
                <ul>{awaitingPay.map(card)}</ul>
              </details>}
              {done && !!list?.length && <p>{native?(filters.view==='all'?'Six most recent historical orders':'Historical orders'):'Up to six recent completions today'}</p>}
            </section>;
          })}
        </div>}
      </>}
      {open && !blocked && <OrderSheet key={open} config={config} orderId={open} money={money} onClose={() => setOpen(null)} onChanged={message => { setNotice(message); load(); }}/>}
    </section>
  );
}
