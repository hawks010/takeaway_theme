import React, { useEffect, useState } from 'react';
import { Copy, Mail, MessageSquare, Phone, UserPlus } from 'lucide-react';
import { managerRequest } from './wp-request.js';
import { restChild } from './desk.js';



// UK mobiles: 07700 900123 -> 447700900123 for WhatsApp; other numbers keep their digits.
export const intlNumber = phone => { const digits = String(phone || '').replace(/\D/g, ''); return digits.startsWith('0') ? '44' + digits.slice(1) : digits; };

export function ShareLink({ share, onClose }) {
  const [copied, setCopied] = useState(false);
  const number = String(share.phone || '').replace(/[^\d+]/g, '');
  return <section className="tm-widget tm-share" aria-labelledby="tm-share-title">
    <h3 id="tm-share-title">Send {share.name} their sign-in link</h3>
    <p>It works once and lasts 7 days. They stay signed in afterwards.</p>
    <code>{share.link}</code>
    <div className="tm-driver-actions">
      {number && <a className="tm-button tm-primary" href={'sms:' + number + '?&body=' + encodeURIComponent(share.share)}><MessageSquare size={15} aria-hidden="true"/> Text it</a>}
      {number && <a className="tm-button" href={'https://wa.me/' + intlNumber(number) + '?text=' + encodeURIComponent(share.share)} target="_blank" rel="noopener">WhatsApp</a>}
      <button type="button" className="tm-button" onClick={async () => { try { await navigator.clipboard.writeText(share.share); setCopied(true); } catch { /* shown above */ } }}><Copy size={15} aria-hidden="true"/> {copied ? 'Copied' : 'Copy message'}</button>
      <button type="button" className="tm-button tm-quiet" onClick={onClose}>Done</button>
    </div>
  </section>;
}

function DriverRow({ driver, config, onDone, busy, setBusy, money }) {
  const [edit, setEdit] = useState(false);
  const [form, setForm] = useState({ name: driver.name, phone: driver.phone });
  const [error, setError] = useState('');
  const dirty = form.name !== driver.name || form.phone !== driver.phone;

  async function act(body, label) {
    if (busy) return;
    setBusy(label);
    setError('');
    try {
      const result = await managerRequest(restChild(config.driversEndpoint, driver.id), config.nonce, body, new AbortController(), 20000);
      setEdit(false);
      onDone(result.message, result.link ? { link: result.link, share: result.share, phone: result.phone, name: driver.name } : null);
    } catch (failure) {
      setError(failure.message);
    } finally {
      setBusy('');
    }
  }

  return <li className="tm-driver">
    {!edit ? <>
      <div className="tm-driver-main">
        <b>{driver.name}</b>
        <span>{driver.email}{driver.phone && ' · ' + driver.phone}</span>
        <small>{driver.active ? driver.active + (driver.active === 1 ? ' delivery' : ' deliveries') + ' on the go' : 'No deliveries right now'}
          {driver.week && <> · {driver.week.count} this week, about {driver.week.road} min on the road each</>}</small>
        {driver.cash_orders > 0 && <small className="tm-cash">Cash to hand in today: {money(driver.cash_today)} ({driver.cash_orders} order{driver.cash_orders > 1 ? 's' : ''})</small>}
      </div>
      <div className="tm-driver-actions">
        {driver.phone && <a className="tm-button tm-quiet" href={'tel:' + driver.phone.replace(/[^\d+]/g, '')}><Phone size={15} aria-hidden="true"/> Call</a>}
        {driver.standalone === false ? <small>Staff password required</small> : <>
        <button type="button" className="tm-button tm-quiet" onClick={() => setEdit(true)}>Edit</button>
        <button type="button" className="tm-button tm-quiet" disabled={!!busy} onClick={() => act({ action: 'resend' }, 'Sending link')}><Mail size={15} aria-hidden="true"/> New sign-in link</button>
        <button type="button" className="tm-button tm-danger" disabled={!!busy} onClick={() => {
          const extra = driver.active ? ` Their ${driver.active} ${driver.active === 1 ? 'delivery' : 'deliveries'} will need a new driver.` : '';
          if (window.confirm(`Remove ${driver.name}? They are signed out and can no longer see deliveries.${extra}`)) act({ action: 'remove' }, 'Removing');
        }}>Remove</button></>}
      </div>
    </> : <form className="tm-driver-edit" onSubmit={event => { event.preventDefault(); act({ action: 'save', ...form }, 'Saving'); }}>
      <label>Name<input value={form.name} maxLength={80} required onChange={event => setForm({ ...form, name: event.target.value })}/></label>
      <label>Mobile<input type="tel" value={form.phone} maxLength={30} onChange={event => setForm({ ...form, phone: event.target.value })}/></label>
      <div className="tm-driver-actions">
        <button className="tm-button tm-primary" disabled={!dirty || !!busy}>Save</button>
        <button type="button" className="tm-button tm-quiet" onClick={() => { setEdit(false); setForm({ name: driver.name, phone: driver.phone }); setError(''); }}>Cancel</button>
        {dirty && <span className="tm-dirty">Unsaved changes</span>}
      </div>
    </form>}
    {error && <p className="tm-field-error" role="alert">{error}</p>}
  </li>;
}

/** Settings > Drivers: the shop's own delivery drivers and their phone logins. */
export function Drivers({ config, go }) {
  const [data, setData] = useState(null);
  const [loadError, setLoadError] = useState('');
  const [busy, setBusy] = useState('');
  const [notice, setNotice] = useState('');
  const [copied, setCopied] = useState(false);
  const [share, setShare] = useState(null);
  async function load() {
    try {
      setData(await managerRequest(config.driversEndpoint, config.nonce, null, new AbortController()));
      setLoadError('');
    } catch (failure) {
      setLoadError(failure.message);
    }
  }
  useEffect(() => { load(); }, []);
  function done(message, link) { setNotice(message); if (link) setShare(link); load(); }
  const money = value => new Intl.NumberFormat('en-GB', { style: 'currency', currency: data?.currency || 'GBP' }).format(value || 0);
  const stats = data?.stats;

  async function copy() {
    try { await navigator.clipboard.writeText(data.page_url); setCopied(true); setTimeout(() => setCopied(false), 2500); } catch { /* the link is shown anyway */ }
  }

  return <div className="tm-drivers">
    <header className="tm-intro">
      <h2>Driver operations</h2>
      <p>Review deliveries, cash and driver contact details. Add staff and change access in Team &amp; permissions.</p>
      {config.team && <button className="tm-button tm-primary" onClick={()=>go('team')}><UserPlus size={16} aria-hidden="true"/>Invite staff</button>}
    </header>
    <p role="status" className="tm-sheet-notice">{busy ? busy + '…' : notice}</p>
    {loadError && <div className="tm-message" role="alert">{loadError} <button type="button" className="tm-button" onClick={load}>Try again</button></div>}

    {share && <ShareLink share={share} onClose={() => setShare(null)}/>}

    {stats && stats.delivered > 0 && <section className="tm-widget" aria-labelledby="tm-drv-stats">
      <h3 id="tm-drv-stats">Deliveries, last 7 days</h3>
      <dl className="tm-drv-stats">
        <div><dt>Delivered</dt><dd>{stats.delivered}</dd></div>
        <div><dt>Order to door</dt><dd>{stats.total != null ? stats.total + ' min' : '—'}</dd></div>
        <div><dt>In the kitchen</dt><dd>{stats.kitchen != null ? stats.kitchen + ' min' : '—'}</dd></div>
        <div><dt>On the road</dt><dd>{stats.road != null ? stats.road + ' min' : '—'}</dd></div>
        {stats.promised > 0 && <div><dt>Arrived late</dt><dd>{stats.late} of {stats.promised}</dd></div>}
      </dl>
    </section>}

    {data && <section className="tm-widget tm-driver-link">
      <div>
        <h3>Driver page</h3>
        <p>Drivers can sign in here with a password. One-time links are available to staff whose only role is Driver.</p>
        <code>{data.page_url}</code>
      </div>
      <button type="button" className="tm-button" onClick={copy}><Copy size={15} aria-hidden="true"/> {copied ? 'Copied' : 'Copy link'}</button>
    </section>}

    <section className="tm-widget">
      <h3>Your drivers {data && <span className="tm-count">{data.drivers.length}</span>}</h3>
      {!data && !loadError && <p role="status">Loading drivers…</p>}
      {data && !data.drivers.length && <p>No drivers yet. Invite a driver in Team & permissions, then assign them to delivery orders from the Orders board.</p>}
      {data && data.drivers.length > 0 && <ul className="tm-driver-list">
        {data.drivers.map(driver => <DriverRow key={driver.id} driver={driver} config={config} onDone={done} busy={busy} setBusy={setBusy} money={money}/>)}
      </ul>}
    </section>
  </div>;
}
