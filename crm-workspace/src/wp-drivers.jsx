import React, { useEffect, useRef, useState } from 'react';
import { Copy, Mail, Phone, UserPlus } from 'lucide-react';
import { managerRequest } from './wp-request.js';
import { restChild } from './desk.js';

const blank = { name: '', email: '', phone: '' };

function DriverRow({ driver, config, onDone, busy, setBusy }) {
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
      onDone(result.message);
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
        <small>{driver.active ? driver.active + (driver.active === 1 ? ' delivery' : ' deliveries') + ' on the go' : 'No deliveries right now'} · added {driver.added}</small>
      </div>
      <div className="tm-driver-actions">
        {driver.phone && <a className="tm-button tm-quiet" href={'tel:' + driver.phone.replace(/[^\d+]/g, '')}><Phone size={15} aria-hidden="true"/> Call</a>}
        <button type="button" className="tm-button tm-quiet" onClick={() => setEdit(true)}>Edit</button>
        <button type="button" className="tm-button tm-quiet" disabled={!!busy} onClick={() => act({ action: 'resend' }, 'Sending link')}><Mail size={15} aria-hidden="true"/> Send login link</button>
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

  function done(message) { setNotice(message); load(); }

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
      <p>Your own delivery drivers. Each one gets a login for the driver page on their phone: their deliveries, directions, a call button and On my way / Delivered.</p>
    </header>
    <p role="status" className="tm-sheet-notice">{busy ? busy + '…' : notice}</p>
    {loadError && <div className="tm-message" role="alert">{loadError} <button type="button" className="tm-button" onClick={load}>Try again</button></div>}

    {data && <section className="tm-widget tm-driver-link">
      <div>
        <h3>Driver page</h3>
        <p>Send this link to your drivers. They sign in once and can add it to their home screen.</p>
        <code>{data.page_url}</code>
      </div>
      <button type="button" className="tm-button" onClick={copy}><Copy size={15} aria-hidden="true"/> {copied ? 'Copied' : 'Copy link'}</button>
    </section>}

    <section className="tm-widget">
      <h3>Add a driver</h3>
      <form className="tm-driver-add" onSubmit={add} noValidate>
        {field('name', 'Name', { required: true, maxLength: 80, autoComplete: 'off', ref: nameRef })}
        {field('email', 'Email (for their login link)', { type: 'email', required: true, maxLength: 100, autoComplete: 'off' })}
        {field('phone', 'Mobile (optional)', { type: 'tel', maxLength: 30, autoComplete: 'off' })}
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
        {data.drivers.map(driver => <DriverRow key={driver.id} driver={driver} config={config} onDone={done} busy={busy} setBusy={setBusy}/>)}
      </ul>}
    </section>
  </div>;
}
