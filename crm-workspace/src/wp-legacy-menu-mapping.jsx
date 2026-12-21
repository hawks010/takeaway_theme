import React, {useState} from 'react';
import {managerRequest} from './wp-request.js';

const labels={ready:'Ready for merchant approval',mapped:'Already mapped',missing:'SKU missing from this native menu',ambiguous:'Duplicate or inconsistent SKU',unreviewed:'Current dish needs allergen review',conflict:'Existing mapping requires manual review'};
const issues={both_order_engines_must_be_offline:'Pause the location and take both order engines offline before applying.',archive_source_missing:'No frozen archive for this signed source and location.'};

export function LegacyMenuMapping({config}) {
  const [manifest,setManifest]=useState(''),[plan,setPlan]=useState(null),[frozen,setFrozen]=useState(false),[reviewed,setReviewed]=useState(false),[pending,setPending]=useState(false),[error,setError]=useState(''),[message,setMessage]=useState('');
  async function upload(event){
    const file=event.target.files?.[0];setPlan(null);setManifest('');setFrozen(false);setReviewed(false);setError('');setMessage('');
    if(!file)return;
    if(file.size>250000){setError('The mapping manifest is too large.');return;}
    try{setManifest(await file.text());}catch{setError('The mapping file could not be read.');}
  }
  async function send(action){
    if(pending||!manifest||(action==='apply'&&(!plan?.can_apply||!frozen||!reviewed)))return;
    setPending(true);setError('');setMessage('');
    try{
      const body={branch_id:Number(config.coreBranch),action,manifest};
      if(action==='apply')Object.assign(body,{expected_revision:plan.revision,confirmed:true,confirm_source_frozen:true,confirm_merchant_review:true});
      const next=await managerRequest(config.migrationMenuMapping,config.nonce,body,new AbortController(),30000);
      setPlan(next);setFrozen(false);setReviewed(false);
      if(action==='apply')setMessage('Reviewed source-to-menu mappings recorded.');
    }catch(e){setError(e.message||'Review the current mapping before retrying.');setPlan(null);}
    finally{setPending(false);}
  }
  return <section className="tm-widget">
    <h2>Match archived dishes</h2><p>Import the signed identity manifest saved from the frozen Woo menu assessment. It matches unique source SKUs to existing reviewed dishes at this location.</p>
    <label>Signed menu identity manifest <input type="file" accept="application/json,.json" disabled={pending} onChange={e=>void upload(e)}/></label>
    <button className="tm-button" disabled={!manifest||pending} onClick={()=>void send('preview')}>{pending?'Checking…':'Preview dish mappings'}</button>
    {plan&&<><dl className="tm-health-grid">{Object.entries(plan.counts).map(([key,value])=><div key={key}><dt>{labels[key]||key}</dt><dd>{value}</dd></div>)}</dl>
      {plan.issues.length>0&&<ul>{plan.issues.map(issue=><li key={issue}>{issues[issue]||issue.replaceAll('_',' ')}</li>)}</ul>}
      <details><summary>Review each source dish ({plan.rows.length})</summary><ul className="tm-health-incidents">{plan.rows.map(row=><li key={`${row.product_id}:${row.variation_id}`}><div><strong>{row.name} · {row.sku}</strong><p>{row.current_name||'No matching current dish'} · {labels[row.status]||row.status}</p></div></li>)}</ul></details>
      <div className="tm-health-form"><label><input type="checkbox" checked={frozen} disabled={!plan.can_apply||pending} onChange={e=>setFrozen(e.target.checked)}/> I confirm the archived order source and signed source menu were frozen and reconciled for this location.</label><label><input type="checkbox" checked={reviewed} disabled={!plan.can_apply||pending} onChange={e=>setReviewed(e.target.checked)}/> I have reviewed and approved these current dish identities with the merchant.</label><button className="tm-button tm-primary" disabled={!plan.can_apply||!frozen||!reviewed||pending} onClick={()=>void send('apply')}>Apply reviewed mappings</button></div>
    </>}
    {message&&<p role="status">{message}</p>}{error&&<p role="alert">{error}</p>}
    <p>Customers can open a currently available mapped dish from their archived receipt. They choose its current options and review current allergens before ordering. Unmatched dishes require manual selection.</p>
  </section>;
}

export function DownloadMenuMapping({manifest}) {
  if(!manifest)return null;
  function download(){const url=URL.createObjectURL(new Blob([manifest],{type:'application/json;charset=utf-8'}));const link=document.createElement('a');link.href=url;link.download='legacy-menu-identity.json';link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
  return <button className="tm-button" onClick={download}>Download signed dish identity manifest</button>;
}
