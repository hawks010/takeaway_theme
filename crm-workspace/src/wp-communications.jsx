import React, { useEffect, useState } from 'react';
import { managerRequest } from './wp-request.js';

const events = {
  ORDER_PAID: 'Payment confirmed', PAYMENT_REVIEW: 'Payment review',
  ORDER_READY: 'Ready for collection or dispatch', ORDER_DISPATCHED: 'Out for delivery',
  ORDER_COMPLETED: 'Order completed', ORDER_REFUNDED: 'Refund confirmed',
  REFUND_FAILED: 'Refund needs attention', TICKET_REPLY: 'Ticket reply',
  KITCHEN_MISSED: 'Kitchen reminder', KITCHEN_PAUSED: 'Ordering paused after unanswered ticket', KITCHEN_PAUSED_BACKUP: 'Ordering pause backup email', RETENTION_EMAIL: 'Win-back offer', SHOP_ORDER_PAID: 'New paid order – shop', SHOP_PAYMENT_REVIEW: 'Payment review – shop', SHOP_REFUND_FAILED: 'Refund review – shop', TRUCK_CONFIRM:'Van alert confirmation', TRUCK_ARRIVAL:'Van arrival alert',
};

const checkboxStyle = { width: 18, height: 18, minHeight: 18, margin: 0, padding: 0, flexShrink: 0, appearance: 'auto' };
const checkboxLabel = { display: 'flex', alignItems: 'center', gap: 10, alignContent: 'center' };

const stateNames = {
  QUEUED: 'Queued', SENDING: 'Sending', HANDED_OFF: 'Accepted by mail transport',
  ACCEPTED: 'Accepted by mail transport', DELIVERED: 'Delivered', PENDING: 'Awaiting transport result',
  REVIEW: 'Needs review', UNKNOWN: 'Delivery unknown', FAILED: 'Provider rejected send',
  REJECTED: 'Rejected by provider', SOFT_BOUNCE: 'Temporary bounce', HARD_BOUNCE: 'Permanent bounce',
  SPAM: 'Spam complaint', SUPPRESSED: 'Suppressed recipient', UNSUBSCRIBED: 'Unsubscribed', SKIPPED: 'Skipped',
};

export function CommunicationsPanel({ config }) {
  const [settings, setSettings] = useState(null);
  const [queue, setQueue] = useState(null);
  const [page, setPage] = useState(1);
  const [revision, setRevision] = useState(0);
  const [event, setEvent] = useState('ORDER_PAID');
  const [preview, setPreview] = useState(null);
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState('');
  const [notice, setNotice] = useState('');
  const [confirm, setConfirm] = useState(null);
  const report = (key, error) => setErrors(previous => ({ ...previous, [key]: error || '' }));

  useEffect(() => {
    const controller = new AbortController();
    setSettings(null);
    setQueue(null);
    setPreview(null);
    managerRequest(config.communicationsSettings, config.nonce, null, controller)
      .then(data => { if (!controller.signal.aborted) { setSettings(data); report('settings', ''); } })
      .catch(error => { if (!controller.signal.aborted) report('settings', error.message); });
    return () => controller.abort();
  }, [config.communicationsSettings, config.nonce, revision]);

  useEffect(() => {
    const controller = new AbortController();
    const url = new URL(config.communicationsQueue, window.location.href);
    url.searchParams.set('page', String(page));
    managerRequest(url.href, config.nonce, null, controller)
      .then(data => { if (!controller.signal.aborted) { setQueue(data); report('queue', ''); } })
      .catch(error => { if (!controller.signal.aborted) report('queue', error.message); });
    return () => controller.abort();
  }, [config.communicationsQueue, config.nonce, page, revision]);

  async function save(submit) {
    submit.preventDefault();
    if (!settings || busy) return;
    const data = new FormData(submit.currentTarget);
    const payload = {
      version: settings.version, transport: data.get('transport'), sender_name: data.get('sender_name'),
      sender_email: data.get('sender_email'), reply_to: data.get('reply_to'), shop_inbox: data.get('shop_inbox'),
      accent: data.get('accent'), legal_name: data.get('legal_name'), trading_address: data.get('trading_address'),
      retention_enabled: data.has('retention_enabled'), retention_days: Number(data.get('retention_days')),
      retention_offer: data.has('retention_offer'),
    };
    setBusy('settings'); report('settings', ''); setNotice('');
    try {
      const saved = await managerRequest(config.communicationsSettings, config.nonce, payload, new AbortController());
      setSettings(saved); setPreview(null); setNotice('Communication settings saved.');
    } catch (error) { report('settings', error.message); }
    finally { setBusy(''); }
  }

  async function showPreview() {
    if (busy) return;
    setBusy('preview'); report('preview', '');
    try {
      const result = await managerRequest(config.communicationsPreview, config.nonce, { event_type: event }, new AbortController());
      setPreview(result);
    } catch (error) { report('preview', error.message); }
    finally { setBusy(''); }
  }

  async function resend(id) {
    if (busy) return;
    setBusy('resend'); report('queue', ''); setNotice('');
    try {
      await managerRequest(config.outboxRetry, config.nonce, { id, confirmed: true }, new AbortController());
      setConfirm(null); setNotice('The permitted retry has been processed. Check the delivery status.');
      setRevision(value => value + 1);
    } catch (error) { report('queue', error.message); }
    finally { setBusy(''); }
  }

  return <section className="tm-widget" aria-label="Customer email and retention">
    <div className="tm-widget-heading"><h3>Customer email and retention</h3><button className="tm-button" disabled={!!busy} onClick={() => setRevision(value => value + 1)}>Refresh</button></div>
    {notice && <p role="status">{notice}</p>}
    {!settings && !errors.settings && <p role="status">Loading communication settings…</p>}
    {errors.settings && <p role="alert">{errors.settings}</p>}
    {settings && <>
      <p>{settings.transport_enabled ? 'The system email switch is enabled.' : 'Provider sending is inactive. Inkfire can commission it for this business.'} {settings.order_emails_enabled ? 'Order emails are enabled for this location.' : 'Order email updates are paused for this location.'}</p>
      <form key={settings.version} onSubmit={save}>
        <fieldset disabled={!!busy} className="tm-growth-fields tm-account-offer-fields">
          <label>Transport<select name="transport" defaultValue={settings.configured ? settings.transport : 'off'}><option value="off">Off</option><option value="wordpress">WordPress mail</option><option value="smtp2go">SMTP2GO</option></select></label>
          <label>Sender name<input name="sender_name" maxLength={160} defaultValue={settings.sender_name}/></label>
          <label>Sender email<input name="sender_email" type="email" defaultValue={settings.sender_email}/></label>
          <label>Reply-to email<input name="reply_to" type="email" defaultValue={settings.reply_to}/></label>
          <label>Shop order alerts (optional)<input name="shop_inbox" type="email" defaultValue={settings.shop_inbox}/></label>
          <label>Email brand colour<input name="accent" type="color" defaultValue={settings.accent}/></label>
          <label>Registered trading name<input name="legal_name" maxLength={160} defaultValue={settings.legal_name}/></label>
          <label>Trading address<input name="trading_address" maxLength={500} defaultValue={settings.trading_address}/></label>
          <label>VAT registration number<input readOnly value={settings.vat_number || 'Not provided'}/></label>
          <label style={checkboxLabel}><input style={checkboxStyle} type="checkbox" name="retention_enabled" defaultChecked={settings.retention_enabled}/> Send win-back reminders to customers who have opted into marketing</label>
          <label>Remind after (days)<input name="retention_days" type="number" min="7" max="180" defaultValue={settings.retention_days} required/></label>
          <label style={checkboxLabel}><input style={checkboxStyle} type="checkbox" name="retention_offer" defaultChecked={settings.retention_offer}/> Include a 10% coupon, capped at £5, on a minimum £10 food spend for 14 days</label>
          <button className="tm-button tm-primary">{busy === 'settings' ? 'Saving…' : 'Save communication settings'}</button>
        </fieldset>
      </form>
      <p>SMTP2GO credentials and webhook authentication are {settings.smtp2go_configured ? 'configured' : 'awaiting commissioning'}. Saved seller details apply to newly created orders.</p>
      <div className="tm-widget-heading"><h4>Email preview</h4></div>
      <div className="tm-actions">
        <label>Template <select style={{ maxWidth: "100%", color: "var(--tm-ink)", background: "var(--tm-surface)", borderColor: "var(--tm-line)" }} value={event} onChange={e => { setEvent(e.target.value); setPreview(null); }}>{Object.entries(events).filter(([key])=>config.engine==='core'||!key.startsWith('TRUCK_')).map(([key, label]) => <option value={key} key={key}>{label}</option>)}</select></label>
        <button className="tm-button" onClick={showPreview} disabled={!!busy}>{busy === 'preview' ? 'Loading…' : 'Preview saved template'}</button>
      </div>
      {errors.preview && <p role="alert">{errors.preview}</p>}
      {preview && <>
        <p>Example data · {preview.subject}</p>
        <iframe title="Example customer email" sandbox="" srcDoc={preview.html} loading="eager" style={{ width: '100%', height: 550, background: '#f2f3f5', border: '1px solid currentColor', borderRadius: 8 }}/>
      </>}
    </>}
    <div className="tm-widget-heading"><h4>Delivery queue</h4>{queue && <p>{queue.total} messages</p>}</div>
    {errors.queue && <p role="alert">{errors.queue}</p>}
    {!queue && !errors.queue && <p role="status">Loading delivery queue…</p>}
    {queue && queue.events.length === 0 && <p>No email messages have been queued yet.</p>}
    {queue && queue.events.map(row => <div className="tm-stat" key={row.id}>
      <div><strong>{events[row.event_type] || row.event_type}</strong><p>{row.public_code || 'Shop message'} · {row.created_at} UTC</p></div>
      <div><strong>{stateNames[row.delivery_state || row.state] || row.state}</strong><p>{row.attempts} attempts{row.transport ? ' · ' + row.transport : ''}</p></div>
      {row.can_retry && (confirm === row.id ? <div><p>Retry this message? Only a known failed or skipped eligible message can be sent.</p>
        <button className="tm-button tm-primary" disabled={!!busy} onClick={() => resend(row.id)}>Retry email</button>
        <button className="tm-button" disabled={!!busy} onClick={() => setConfirm(null)}>Cancel</button></div> : <button className="tm-button" disabled={!!busy} onClick={() => setConfirm(row.id)}>Review retry</button>)}
    </div>)}
    {queue && queue.total > queue.page_size && <div className="tm-actions">
      <button className="tm-button" disabled={page <= 1 || !!busy} onClick={() => setPage(value => value - 1)}>Previous</button>
      <span>Page {queue.page} of {Math.ceil(queue.total / queue.page_size)}</span>
      <button className="tm-button" disabled={page >= Math.ceil(queue.total / queue.page_size) || !!busy} onClick={() => setPage(value => value + 1)}>Next</button>
    </div>}
  </section>;
}
