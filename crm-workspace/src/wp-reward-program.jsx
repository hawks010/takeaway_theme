import React, { useEffect, useState } from 'react';
import { managerRequest } from './wp-request.js';

const fields = [
  { name: 'points_cost', label: 'Points needed for a reward', min: 1, max: 10000 },
  { name: 'stamps_cost', label: 'Stamps needed for a reward', min: 2, max: 20 },
  { name: 'stamp_minimum', label: 'Minimum retained order for a stamp (£)', min: .5, max: 2500, money: true },
  { name: 'discount_pence', label: 'Reward discount (£)', min: .01, max: 50, money: true },
  { name: 'minimum_pence', label: 'Minimum food order for reward (£)', min: .51, max: 2500, money: true },
  { name: 'validity_days', label: 'Reward validity (days)', min: 1, max: 365 },
];

export function RewardProgram({ config, onCustomers }) {
  const [program, setProgram] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [revision, refresh] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    managerRequest(config.rewardProgram, config.nonce, null, controller)
      .then(value => { if (!controller.signal.aborted) { setProgram(value); setError(''); } })
      .catch(failure => { if (!controller.signal.aborted) setError(failure.message); });
    return () => controller.abort();
  }, [config, revision]);

  async function save(event) {
    event.preventDefault();
    if (!program || busy) return;
    const form = new FormData(event.currentTarget);
    const terms = {};
    for (const field of fields) {
      const value = String(form.get(field.name) ?? '');
      if (field.money) {
        const match = /^(\d{1,4})(?:\.(\d{1,2}))?$/.exec(value);
        terms[field.name] = match ? Number(match[1])*100 + Number((match[2] ?? '').padEnd(2,'0')) : NaN;
      } else {
        terms[field.name] = /^\d+$/.test(value) ? Number(value) : NaN;
      }
      if (!Number.isInteger(terms[field.name])) { setError('Enter valid whole numbers or monetary amounts.'); return; }
    }
    if (terms.minimum_pence < terms.discount_pence + 50) {
      setError('The minimum food order must leave at least 50p to pay.');
      return;
    }
    setBusy(true);
    setError('');
    setNotice('');
    try {
      setProgram(await managerRequest(config.rewardProgram, config.nonce, { ...terms, version: program.version }, new AbortController()));
      setNotice('Reward terms saved.');
    } catch (failure) {
      setError(failure.message);
    } finally {
      setBusy(false);
    }
  }

  return <section className="tm-widget" aria-label="Reward programme">
    <div className="tm-widget-heading"><h3>Reward programme</h3><button className="tm-button" disabled={busy} onClick={()=>refresh(n=>n+1)}>Refresh</button></div>
    <p>Customers earn one point per retained pound on completed orders. Stamp eligibility is recorded when the order is completed. New settings apply to future stamps and exchanges. Issued coupons keep their original terms. Inkfire controls module availability in Add-ons, and the Promo engine enables redemption.</p>
    <button className="tm-button" onClick={onCustomers}>View customer rewards</button>
    {!program&&!error&&<p role="status">Loading reward terms…</p>}
    {program&&<form key={program.version} onSubmit={save}>
      <fieldset className="tm-growth-fields tm-account-offer-fields" disabled={busy}>
        {fields.map(field=><label key={field.name}>{field.label}<input required name={field.name} type="number" step={field.money?'0.01':'1'} min={field.min} max={field.max} defaultValue={field.money?(program[field.name]/100).toFixed(2):program[field.name]}/></label>)}
      </fieldset>
      <button className="tm-button tm-primary" disabled={busy}>{busy?'Saving…':'Save reward terms'}</button>
    </form>}
    {error&&<p role="alert">{error}</p>}{notice&&<p role="status">{notice}</p>}
  </section>;
}
