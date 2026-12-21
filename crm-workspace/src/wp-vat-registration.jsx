import React, { useState } from 'react';
import { managerRequest, useManagerRead } from './wp-request.js';
import { NativeSetupReadiness } from './wp-legacy-reconciliation.jsx';

function RegistrationForm({config, data, reload}) {
  const [registered,setRegistered]=useState(data.registered);
  const [saving,setSaving]=useState(false);
  const [error,setError]=useState('');
  async function save(event) {
    event.preventDefault();
    if (saving || !data.paused) return;
    const values=new FormData(event.currentTarget);
    setSaving(true);setError('');
    try {
      await managerRequest(config.vatRegistration,config.nonce,{
        revision:data.revision,registered,vat_number:registered ? values.get('vat_number') : '',reason:values.get('reason'),
      },new AbortController());
      reload('Registration saved for future orders.');
    } catch (e) { setError(e.message); }
    finally { setSaving(false); }
  }
  return <>
    <p>{data.paused ? 'Ordering is paused. Confirm your registration information before saving.' : 'Pause ordering in Trading settings before changing your registration.'} Existing receipts and financial records retain their recorded tax and seller information.</p>
    <form onSubmit={save}>
      <fieldset className="tm-growth-fields tm-account-offer-fields" disabled={saving||!data.paused}>
        <label>VAT registration<select value={registered?'registered':'not-registered'} onChange={e=>setRegistered(e.target.value==='registered')}><option value="not-registered">Not registered</option><option value="registered">Registered</option></select></label>
        {registered&&<label>VAT registration number<input name="vat_number" defaultValue={data.vat_number} maxLength={32} required autoComplete="off"/></label>}
        <label>Reason for change<input name="reason" required minLength={5} maxLength={250} placeholder="Confirmed registration details"/></label>
      </fieldset>
      <button className="tm-button primary" type="submit" disabled={saving||!data.paused}>{saving?'Saving…':'Save VAT registration'}</button>
      {error&&<p role="alert">{error}</p>}
    </form>
    {data.last_change&&<p>Last change {data.last_change.recorded_at} UTC · {data.last_change.reason}</p>}
  </>;
}

function VatRegistration({config,onSaved}) {
  const [revision,setRevision]=useState(0);
  const [notice,setNotice]=useState('');
  const state=useManagerRead(config.vatRegistration,config.nonce,revision,'GET');
  function reload(message='') { setNotice(message);setRevision(value=>value+1);if(message) onSaved(); }
  return <section className="tm-widget" aria-label="VAT registration">
    <div className="tm-widget-heading"><h3>VAT registration</h3><button className="tm-button" onClick={()=>reload()}>Refresh</button></div>
    {notice&&<p role="status">{notice}</p>}
    {!state&&<p role="status">Loading registration settings…</p>}
    {state?.error&&<p role="alert">{state.error}</p>}
    {state?.data&&<RegistrationForm key={`${state.data.revision}:${state.data.paused}`} config={config} data={state.data} reload={reload}/>}
  </section>;
}

export function VatAndSetupSettings({config}) {
  const [revision,setRevision]=useState(0);
  return <>
    {config.vatRegistration&&<VatRegistration config={config} onSaved={()=>setRevision(value=>value+1)}/>}
    {config.nativeSetupReadiness&&<NativeSetupReadiness key={revision} config={config}/>}
  </>;
}
