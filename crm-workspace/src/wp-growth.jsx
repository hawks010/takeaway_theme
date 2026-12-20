import React, { useEffect, useMemo, useRef, useState } from 'react';
import { managerRequest, useManagerRead } from './wp-request.js';

const audiences = {
  marketing: 'All opted-in customers', regular: 'Regulars', vip: 'VIPs', dormant: 'Dormant customers',
};

export function Growth({ config, money }) {
  const [audienceQuery, setAudienceQuery] = useState({ segment: 'marketing' });
  const [offerType, setOfferType] = useState('percentage');
  const [listing, setListing] = useState({ page: 1 });
  const [feedback, setFeedback] = useState(null);
  const [saving, setSaving] = useState(false);
  const pending = useRef(null);
  const lastDraft = useRef(null);
  const listingUrl = useMemo(() => {
    const url = new URL(config.growthDrafts);
    url.searchParams.set('page', listing.page);
    return url.href;
  }, [config.growthDrafts, listing.page]);
  const preview = useManagerRead(config.growthAudience, config.nonce, audienceQuery);
  const drafts = useManagerRead(listingUrl, config.nonce, listing, 'GET');
  useEffect(() => () => {
    pending.current?.abort();
    pending.current = null;
  }, []);

  async function save(event) {
    event.preventDefault();
    if (pending.current) return;
    const form = event.currentTarget;
    const fields = new FormData(form);
    const values = {
      name: fields.get('name').trim(), segment: audienceQuery.segment, offer_type: offerType,
      amount: Number(fields.get('amount')), expiry_days: Number(fields.get('expiry_days')),
    };
    const key = JSON.stringify(values);
    if (lastDraft.current?.key !== key) lastDraft.current = { key, id: crypto.randomUUID() };
    const controller = new AbortController();
    pending.current = controller;
    setSaving(true);
    setFeedback(null);
    try {
      await managerRequest(config.growthDrafts, config.nonce, { id: lastDraft.current.id, ...values }, controller);
      if (pending.current !== controller) return;
      form.elements.namedItem('name').value = '';
      lastDraft.current = null;
      setListing({ page: 1 });
      setFeedback({ message: 'Draft saved.' });
    } catch (error) {
      if (pending.current !== controller) return;
      setFeedback({ error: true, message: error.name === 'AbortError' ? 'The save timed out. Try again.' : error.message });
      setAudienceQuery({ ...audienceQuery });
    } finally {
      if (pending.current === controller) {
        pending.current = null;
        setSaving(false);
      }
    }
  }

  const eligible = preview?.data?.eligible;
  const fixed = offerType === 'fixed';
  const increment = fixed ? 10 ** -Number(config.growthPriceDecimals) : 0.01;
  return (
    <section className="tm-panel" aria-labelledby="tm-growth-title">
      <div className="tm-heading-row">
        <div><h2 id="tm-growth-title">Offer drafts</h2><p>Plan offers for customers who have given marketing permission.</p></div>
      </div>
      <form className="tm-growth-form" onSubmit={save}>
        <fieldset disabled={saving} className="tm-growth-fields">
          <div>
            <label htmlFor="tm-growth-name">Draft name</label>
            <input id="tm-growth-name" name="name" required maxLength={100} />
          </div>
          <div>
            <label htmlFor="tm-growth-audience">Audience</label>
            <select id="tm-growth-audience" value={audienceQuery.segment} onChange={event => setAudienceQuery({ segment: event.target.value })}>
              {Object.entries(audiences).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
            </select>
          </div>
          <div>
            <label htmlFor="tm-growth-type">Offer type</label>
            <select id="tm-growth-type" value={offerType} onChange={event => setOfferType(event.target.value)}>
              <option value="percentage">Percentage discount</option><option value="fixed">Fixed discount</option>
            </select>
          </div>
          <div>
            <label htmlFor="tm-growth-amount">Discount amount ({fixed ? config.growthCurrency : '%'})</label>
            <input id="tm-growth-amount" name="amount" type="number" min={increment} step={increment} max={fixed ? (config.growthCampaign ? 50 : 500) : 100} required />
          </div>
          <div>
            <label htmlFor="tm-growth-expiry">Offer duration in days</label>
            <input id="tm-growth-expiry" name="expiry_days" type="number" min={1} max={90} defaultValue={14} required />
          </div>
        </fieldset>
        <div className="tm-actions">
          <p role="status">{!preview ? 'Checking marketing permission…' : eligible === 0 ? 'No eligible customers' :
            eligible != null ? eligible + (eligible === 1 ? ' eligible customer' : ' eligible customers') : ''}</p>
          {preview?.error && <p role="alert">{preview.error}</p>}
          <button type="button" className="tm-button" disabled={!preview || saving} onClick={() => setAudienceQuery({ ...audienceQuery })}>Refresh count</button>
          <button type="submit" className="tm-button tm-primary" disabled={!eligible || saving}>{saving ? 'Saving…' : 'Save draft'}</button>
          <p role={feedback?.error ? 'alert' : 'status'}>{feedback?.message}</p>
        </div>
      </form>
      <section className="tm-growth-saved" aria-labelledby="tm-growth-saved">
        <h3 id="tm-growth-saved">Saved drafts</h3>
        {!drafts && <p role="status">Loading drafts…</p>}
        {drafts?.error && <p role="alert">{drafts.error} <button type="button" className="tm-button" onClick={() => setListing({ ...listing })}>Retry</button></p>}
        {drafts?.data?.drafts.length === 0 && <p>No drafts on this page.</p>}
        {drafts?.data?.drafts.length > 0 && (
          <ul>{drafts.data.drafts.map(draft => (
            <li key={draft.id}>
              <strong>{draft.name}</strong>
              <span>{audiences[draft.segment]} · {draft.offer_type === 'fixed' ? money(draft.amount, draft.currency) : Number(draft.amount) + '%'} off · {draft.expiry_days} days</span>
              <small>{draft.eligible_at_save} eligible when saved · {new Date(draft.created * 1000).toLocaleDateString('en-GB')}</small>
              {config.growthCampaign&&<AccountCampaign draft={draft} config={config} money={money}/>}
            </li>
          ))}</ul>
        )}
        {(listing.page > 1 || drafts?.data?.pages > 1) && (
          <nav className="tm-pages" aria-label="Growth draft pages">
            <button type="button" className="tm-button" disabled={!drafts || listing.page === 1} onClick={() => setListing({ page: listing.page - 1 })}>Previous</button>
            <span>Page {listing.page}</span>
            <button type="button" className="tm-button" disabled={!(listing.page < drafts?.data?.pages)} onClick={() => setListing({ page: listing.page + 1 })}>Next</button>
          </nav>
        )}
      </section>
    </section>
  );
}

function AccountCampaign({draft,config,money}) {
  const [minimum,setMinimum]=useState(String(Math.max(15,draft.offer_type==='fixed'?draft.amount+1:0)));
  const [preview,setPreview]=useState(null);
  const [pending,setPending]=useState(false);
  const [error,setError]=useState('');
  const issued=draft.issued_count || (preview?.issued && preview.count);
  if(issued)return <p role="status">Issued to {issued} {issued===1?'account':'accounts'}</p>;

  async function submit(event) {
    event.preventDefault();
    if(pending)return;
    setPending(true);
    setError('');
    try {
      const result=await managerRequest(config.growthCampaign,config.nonce,{
        id:draft.id,minimum_pence:Math.round(Number(minimum)*100),revision:preview?.revision
      },new AbortController());
      setPreview(result);
    } catch(reason) {
      setPreview(null);
      setError(reason.message);
    } finally {setPending(false);}
  }
  return <form onSubmit={submit}>
    <fieldset className="tm-growth-fields" disabled={pending}>
      <label>Minimum food spend (£)
        <input type="number" min={draft.offer_type==='fixed'?draft.amount+0.5:0.51} max="2500" step="0.01" required
          value={minimum} onChange={event=>{setMinimum(event.target.value);setPreview(null);}}/>
      </label>
      {preview&&<p>One discount per opted-in account, up to {money(preview.cap_pence/100,'GBP')} each. Customers see it in Account discounts.</p>}
      <button type="submit" className="tm-button">{pending?'Working…':preview?'Issue to '+preview.count+(preview.count===1?' account':' accounts'):'Preview account offer'}</button>
      {error&&<p role="alert">{error}</p>}
    </fieldset>
  </form>;
}
