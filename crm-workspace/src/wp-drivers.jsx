import React, { useEffect, useRef, useState } from 'react';
import { Copy, Mail, MessageSquare, Phone, UserPlus } from 'lucide-react';
import { managerRequest } from './wp-request.js';
import { restChild } from './desk.js';

const blank = { name: '', email: '', phone: '' };

// UK mobiles: 07700 900123 -> 447700900123 for WhatsApp; other numbers keep their digits.
export const intlNumber = phone => { const digits = String(phone || '').replace(/\D/g, ''); return digits.startsWith('0') ? '44' + digits.slice(1) : digits; };

function ShareLink({ share, onClose }) {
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
        <button type="button" className="tm-button tm-quiet" onClick={() => setEdit(true)}>Edit</button>
        <button type="button" className="tm-button tm-quiet" disabled={!!busy} onClick={() => act({ action: 'resend' }, 'Sending link')}><Mail size={15} aria-hidden="true"/> New sign-in link</button>
        <button type="button" className="tm-button tm-danger" disabled={!!busy} onClick={() => {
          const extra = driver.active ? ` Their ${driver.active} ${driver.active === 1 ? 'delivery' : 'deliveries'} will need a new driver.` : '';
          if (window.confirm(`Remove ${driver.name}? They are signed out and can no longer see deliveries.${extra}`)) act({ action: 'remove' }, 'Removing');
        }}>Remove</button>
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
export function Drivers({ config }) {
  const [data, setData] = useState(null);
  const [loadError, setLoadError] = useState('');
  const [form, setForm] = useState(blank);
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState('');
  const [notice, setNotice] = useState('');
  const [copied, setCopied] = useState(false);
  const [share, setShare] = useState(null);
  const nameRef = useRef(null);
  const dirty = form.name || form.email || form.phone;

  async function load() {
    try {
      setData(await managerRequest(config.driversEndpoint, config.nonce, null, new AbortController()));
      setLoadError('');
    } catch (failure) {
      setLoadError(failure.message);
    }
  }
  useEffect(() => { load(); }, []);
  useEffect(() => {
    if (!dirty) return;
    const warn = event => { event.preventDefault(); event.returnValue = ''; };
    addEventListener('beforeunload', warn);
    return () => removeEventListener('beforeunload', warn);
  }, [dirty]);

  async function add(event) {
    event.preventDefault();
    if (busy) return;
    setBusy('Adding driver');
    setErrors({});
    setNotice('');
    try {
      const result = await managerRequest(config.driversEndpoint, config.nonce, form, new AbortController(), 20000);
      setShare({ link: result.link, share: result.share, phone: result.phone, name: form.name });
      setForm(blank);
      setNotice(result.message);
      load();
    } catch (failure) {
      setErrors({ [failure.field || 'form']: failure.message });
      document.getElementById('tm-driver-' + (failure.field || 'name'))?.focus();
    } finally {
      setBusy('');
    }
  }

  function done(message, link) { setNotice(message); if (link) setShare(link); load(); }
  const money = value => new Intl.NumberFormat('en-GB', { style: 'currency', currency: data?.currency || 'GBP' }).format(value || 0);
  const stats = data?.stats;

  async function copy() {
    try { await navigator.clipboard.writeText(data.page_url); setCopied(true); setTimeout(() => setCopied(false), 2500); } catch { /* the link is shown anyway */ }
  }

  const field = (key, label, props) => <label className={errors[key] ? 'has-error' : undefined}>{label}
    <input id={'tm-driver-' + key} value={form[key]} aria-invalid={!!errors[key] || undefined} aria-describedby={errors[key] ? 'tm-driver-' + key + '-error' : undefined}
      onChange={event => setForm({ ...form, [key]: event.target.value })} {...props}/>
    {errors[key] && <span className="tm-field-error" id={'tm-driver-' + key + '-error'}>{errors[key]}</span>}
  </label>;

  return <div className="tm-drivers">
    <header className="tm-intro">
      <h2>Drivers</h2>
      <p>Your own delivery drivers. Add one with a mobile number or email and send them a sign-in link. On their phone they only see their deliveries: addresses, customer phone, directions, On my way, Delivered and Report a problem. They cannot open the rest of the system.</p>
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
        <p>Signed-in drivers open this page on their phone. Someone on a new phone, or signed out? Tap <b>New sign-in link</b> next to their name and send it to them.</p>
        <code>{data.page_url}</code>
      </div>
      <button type="button" className="tm-button" onClick={copy}><Copy size={15} aria-hidden="true"/> {copied ? 'Copied' : 'Copy link'}</button>
    </section>}

    <section className="tm-widget">
      <h3>Add a driver</h3>
      <form className="tm-driver-add" onSubmit={add} noValidate>
        {field('name', 'Name', { required: true, maxLength: 80, autoComplete: 'off', ref: nameRef })}
        {field('phone', 'Mobile', { type: 'tel', maxLength: 30, autoComplete: 'off', inputMode: 'tel' })}
        {field('email', 'Email (optional)', { type: 'email', maxLength: 100, autoComplete: 'off' })}
        <div className="tm-driver-actions">
          <button className="tm-button tm-primary" disabled={!!busy}><UserPlus size={16} aria-hidden="true"/> Add driver</button>
          {dirty && <button type="button" className="tm-button tm-quiet" onClick={() => { setForm(blank); setErrors({}); }}>Clear</button>}
        </div>
        {errors.form && <p className="tm-field-error" role="alert">{errors.form}</p>}
      </form>
    </section>

    <section className="tm-widget">
      <h3>Your drivers {data && <span className="tm-count">{data.drivers.length}</span>}</h3>
      {!data && !loadError && <p role="status">Loading drivers…</p>}
      {data && !data.drivers.length && <p>No drivers yet. Add one above, then assign them to delivery orders from the Orders board.</p>}
      {data && data.drivers.length > 0 && <ul className="tm-driver-list">
        {data.drivers.map(driver => <DriverRow key={driver.id} driver={driver} config={config} onDone={done} busy={busy} setBusy={setBusy} money={money}/>)}
      </ul>}
    </section>
  </div>;
}
