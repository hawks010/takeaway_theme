import React, { useState } from 'react';
import { managerRequest, useManagerRead } from './wp-request.js';

const providerStates={fixture_ready:'Test configuration present',evidence_recorded:'Commissioning evidence recorded',missing_configuration:'Configuration required',disabled:'Disabled'};
const countLabels = {
  accounts:'Verified customer accounts', points:'Opening loyalty points', stamps:'Opening stamps',
  suppressed:'Marketing suppressions', fresh_consent_required:'Legacy opt-ins requiring fresh consent',
  unmapped:'Identities requiring review', stamp_reward_references:'Previously issued stamp rewards requiring review',
  notes_to_copy:'Private notes to copy', notes_preserved:'Existing notes to preserve', tags_to_copy:'Tags to copy', tags_preserved:'Existing tags to preserve',
  contact_matched:'Contact numbers matched', contact_review:'Contact numbers requiring verification', contact_conflict:'Conflicting contact numbers',
  other_profile_fields_review:'Other profile fields requiring review', metadata_review:'Invalid or suppressed profile metadata',
};
const issueLabels = {
  legacy_source_invalid_or_history_limit:'The legacy source is malformed or may have truncated history. Reconcile it offline before transfer.',
  identity_not_uniquely_verified:'One or more identities could not be verified against exactly one local customer account.',
  negative_opening_balance:'One or more loyalty balances are negative and require manual reconciliation.',
  both_order_engines_must_be_offline:'Retire the old order engine, disable new native checkout and pause this location before applying.',
  native_orders_require_manual_review:'Native orders already exist, including possible unsettled orders. Reconcile their historical reward obligations manually before migration.',
  native_reward_activity_requires_manual_review:'Native reward movements exist. Verify that opening units cannot duplicate them.',
  source_already_reconciled_to_another_branch:'This installation already has a sealed opening reconciliation for another location.',
  sealed_source_changed:'The frozen source differs from the sealed reconciliation. Review the discrepancy manually.',
  no_verified_opening_records:'No verified opening records are available.',
};
const addressLabels={
  address_accounts_assessed:'Local customer accounts assessed',address_copy_candidates:'Potential reusable delivery addresses',address_candidate_accounts:'Customers with potential addresses',
  address_native_preserved:'Existing native address books preserved',address_deleted_history_preserved:'Prior address deletions preserved',
  address_privacy_review:'Personal data request history',address_invalid_or_unrepresentable:'Addresses with unsupported or invalid fields',
  address_duplicate_candidates:'Duplicate addresses found',address_billing_only_review:'Distinct billing addresses requiring review',
  address_over_limit_review:'Address books beyond native capacity',address_source_review:'Ambiguous legacy address metadata',address_accounts_requiring_review:'Accounts with manual review items',
};

export function LegacyReconciliation({config}) {
  const [revision,setRevision] = useState(0);
  const result=useManagerRead(config.migrationReconciliation,config.nonce,revision,'GET');
  const [frozen,setFrozen]=useState(false);
  const [policy,setPolicy]=useState(false);
  const [pending,setPending]=useState(false);
  const [message,setMessage]=useState('');
  const [error,setError]=useState('');
  const data=result?.data;
  function reload(){setFrozen(false);setPolicy(false);setError('');setRevision(value=>value+1);}
  async function apply(event){
    event.preventDefault();if(pending||!data?.can_apply||!frozen||!policy)return;
    setPending(true);setError('');setMessage('');
    try {
      const saved=await managerRequest(config.migrationReconciliation,config.nonce,{branch_id:Number(config.coreBranch),expected_revision:data.revision,confirmed:true,confirm_source_frozen:true,confirm_opening_units:true,confirm_profile_copy:true},new AbortController(),30000);
      setMessage(saved.applied?`Opening reconciliation sealed. Batch ${saved.batch_id}.`:'Review the reconciliation result.');
    } catch(failure){setError(failure.message||'Check the current reconciliation before retrying.');}
    finally{setFrozen(false);setPolicy(false);setPending(false);setRevision(value=>value+1);}
  }
  return <section className="tm-widget">
    <div className="tm-health-heading"><div><h2>Customer opening reconciliation</h2><p>Match outstanding reward units to verified local customer accounts and carry forward marketing suppressions.</p></div><button className="tm-button" disabled={pending} onClick={reload}>Recheck source</button></div>
    {!result?<p role="status">Matching customer identities…</p>:result.error?<p role="alert">{result.error}</p>:<>
      <dl className="tm-health-grid">{Object.entries(countLabels).map(([key,label])=><div key={key}><dt>{label}</dt><dd>{data.counts[key]??0}</dd></div>)}</dl>
      {data.address_review&&<section aria-label="Saved address migration review"><h3>Saved address migration review</h3>
        {data.address_review.limited?<p role="alert">The source exceeds the preview limit or could not be read. Review the complete address source before cutover.</p>:<dl className="tm-health-grid">{Object.entries(addressLabels).map(([key,label])=><div key={key}><dt>{label}</dt><dd>{data.address_review.counts[key]??0}</dd></div>)}</dl>}
        <p>Address review leaves the source and native address books intact. Customers can confirm their current delivery addresses in their account. Existing addresses, past deletions, privacy requests and distinct billing details require individual review before any transfer.</p>
      </section>}
      {data.issues.length>0&&<ul>{data.issues.map(issue=><li key={issue}>{issueLabels[issue]||issue.replaceAll('_',' ')}</li>)}</ul>}
      {data.applied?<p role="status">Opening reconciliation sealed. Batch {data.batch_id}.</p>:<form className="tm-health-form" onSubmit={apply}>
        <label><input type="checkbox" checked={frozen} disabled={!data.can_apply||pending} onChange={e=>setFrozen(e.target.checked)}/> I have verified that the legacy source is complete and frozen, with outstanding coupon and referral obligations recorded separately.</label>
        <label><input type="checkbox" checked={policy} disabled={!data.can_apply||pending} onChange={e=>setPolicy(e.target.checked)}/> I approve these opening units, private notes and tags for empty native records. Legacy marketing permission requires fresh consent and existing contact information stays in place.</label>
        <button className="tm-button tm-primary" disabled={!data.can_apply||!frozen||!policy||pending}>{pending?'Recording opening reconciliation…':'Seal opening reconciliation'}</button>
      </form>}
      <p>Existing coupons, referrals and saved payment methods require a separate ownership review. Customers re-enter payment details through secure checkout.</p>
    </>}
    {message&&<p role="status">{message}</p>}{error&&<p role="alert">{error}</p>}
  </section>;
}

export function NativeSetupReadiness({config}) {
  const [revision,setRevision]=useState(0);
  const result=useManagerRead(config.nativeSetupReadiness,config.nonce,revision,'GET');
  const data=result?.data;
  return <section className="tm-widget">
    <div className="tm-health-heading"><div><h2>Commercial setup</h2><p>Review the software configuration and merchant commissioning before opening a location.</p></div><button className="tm-button" disabled={!result} onClick={()=>setRevision(value=>value+1)}>Refresh</button></div>
    {!result?<p role="status">Checking configuration…</p>:result.error?<p role="alert">{result.error}</p>:<>
      <dl className="tm-health-grid">
        <div><dt>Order engine</dt><dd>{data.single_engine?'Native only':'Legacy engine present'}</dd></div>
        <div><dt>{data.checkout_mode==='live'?'Live checkout':'Test checkout'}</dt><dd>{(data.checkout_ready??data.test_checkout_enabled)?'Configured':'Inactive or unconfigured'}</dd></div>
        <div><dt>Payment commissioning</dt><dd>{data.payment_commissioning.replaceAll('_',' ')}</dd></div>
        <div><dt>Order email</dt><dd>{data.order_email_enabled?'Enabled':'Inactive'}</dd></div>
        <div><dt>SMTP2GO commissioning</dt><dd>{data.mail_commissioning.replaceAll('_',' ')}</dd></div>
        <div><dt>VAT</dt><dd>{data.vat_registered?(data.vat_number_recorded?'Registered · number recorded':'Registered · number missing'):'Unregistered'}</dd></div>
        <div><dt>Accounting commissioning</dt><dd>{data.accounting_commissioning.replaceAll('_',' ')}</dd></div>
        <div><dt>Checkout terms acknowledgement</dt><dd>{data.commercial_terms_status==='configured'?'Version configured · review required':'Needs review'}</dd></div>
        <div><dt>Privacy policy</dt><dd>{data.privacy_published?'Published · review required':'Needs review'}</dd></div>
        <div><dt>Refund policy</dt><dd>{data.native_refunds_published?'Published · review required':'Needs review'}</dd></div>
        <div><dt>Account requirement</dt><dd>{data.required_accounts?'Required':'Optional'}</dd></div>
        <div><dt>Saved cards</dt><dd>{data.saved_cards_enabled?'Enabled · re-entry required':'Disabled'}</dd></div>
      </dl>
      {data.providers?.length>0&&<><h3>Provider readiness</h3><ul>{data.providers.map(provider=><li key={provider.key}><strong>{provider.label} · {providerStates[provider.state]||provider.state}</strong><p>{provider.scope}</p></li>)}</ul></>}
      {data.legacy_gateways?.methods?.length>0&&<><h3>Legacy payment method candidates</h3><ul>{data.legacy_gateways.methods.map(method=><li key={method.id}>{method.id} · {method.enabled===true?'Previously enabled':method.enabled===false?'Disabled':'Review required'}</li>)}</ul></>}
      <p>Confirm merchant tax treatment, published policies, payment configuration and actual email delivery using the commissioning checklist. Supported native rates are 0% and 20%.</p>
    </>}
  </section>;
}
