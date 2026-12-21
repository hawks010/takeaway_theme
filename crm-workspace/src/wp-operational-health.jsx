import React, { useState } from 'react';
import { managerRequest, useManagerRead } from './wp-request.js';
import { DownloadMenuMapping, LegacyMenuMapping } from './wp-legacy-menu-mapping.jsx';
import './operational-health.css';

const labels = {
  healthy: 'Maintenance up to date',
  attention: 'Maintenance needs attention',
  running: 'Maintenance running',
  stale: 'Maintenance has not reported recently',
  stalled: 'Maintenance may be interrupted',
};
const queueLabels = {
  outbox_due:'Background tasks due',
  outbox_oldest_due_seconds:'Oldest due background task (seconds)',
  outbox_review:'Communications and publication review',
  outbox_interrupted:'Interrupted background tasks',
  printer_review:'Print jobs to review',
  connection_review:'Business connection reviews',
};
const surfaces = [
  ['orders','Orders'], ['checkout','Checkout and payment'], ['menu','Menu and stock'],
  ['account','Customer accounts'], ['communications','Messages'], ['finance','Reports and finance'],
  ['integrations','Integrations'], ['manager','Dashboard'], ['other','Something else'],
];
const utc = value => value ? new Date(value*1000).toLocaleString('en-GB',{timeZone:'UTC'})+' UTC' : 'No observation';

export function OperationalHealth({config}) {
  const [revision,setRevision] = useState(0);
  const state = useManagerRead(config.operationalHealth,config.nonce,revision,'GET');
  const [surface,setSurface] = useState('orders');
  const [pending,setPending] = useState(false);
  const [message,setMessage] = useState('');
  const [error,setError] = useState('');
  const [actionType,setActionType] = useState('report');
  const branch = Number(config.coreBranch);
  async function act(endpoint,body,success) {
    setActionType(endpoint===config.incidentAck?'ack':'report');
    setPending(true);
    setMessage('');
    setError('');
    try {
      const data = await managerRequest(endpoint,config.nonce,{...body,branch_id:branch},new AbortController());
      setMessage(success(data));
      setRevision(value=>value+1);
    } catch (failure) {
      setError(failure.message || 'The request failed. Please retry.');
    } finally { setPending(false); }
  }
  const data=state?.data;
  return <div className="tm-health">
    <section className="tm-widget">
      <div className="tm-health-heading">
        <div><h2>System activity</h2><p>Monitor background work and check whether the shop needs attention.</p></div>
        <button className="tm-button" disabled={!state || pending} onClick={()=>setRevision(value=>value+1)}>Refresh</button>
      </div>
      {!state ? <p role="status">Checking the system…</p> : state.error ? <p role="alert">{state.error}</p> : <>
        <p className="tm-health-status" data-health={data.maintenance.state}><strong>{labels[data.maintenance.state] || 'Health unknown'}</strong></p>
        <dl className="tm-health-grid">
          <div><dt>Last run</dt><dd>{utc(data.maintenance.last_run)}</dd></div>
          <div><dt>Last successful run</dt><dd>{utc(data.maintenance.last_success)}</dd></div>
          <div><dt>Software version</dt><dd>{data.version} · schema {data.schema}</dd>{data.manager_ref&&<details><summary>Manager revision</summary><code>{data.manager_ref}</code></details>}</div>
        </dl>
        {data.maintenance.recovered_interrupted && <p role="status">The last maintenance run recovered an interrupted invocation.</p>}
        {!!data.maintenance.failed.length && <p role="alert">Steps to investigate: {data.maintenance.failed.map(v=>v.replaceAll('_',' ')).join(', ')}.</p>}
        {data.maintenance_lanes && <details>
          <summary>Maintenance work</summary>
          <dl className="tm-health-grid">
            {Object.entries({critical:'Orders and kitchen',recovery:'Payment recovery',background:'Background services'}).map(([key,label])=>{
              const lane=data.maintenance_lanes[key];
              return lane&&<div key={key}><dt>{label}</dt><dd>{labels[lane.state]||'Health unknown'}</dd><dd>{utc(lane.last_run)}</dd>
                {!!lane.failed.length&&<dd role="alert">{lane.failed.map(v=>v.replaceAll('_',' ')).join(', ')}</dd>}
              </div>;
            })}
          </dl>
        </details>}
        {data.database_connections && <details>
          <summary>Database connection pressure</summary>
          <p>Recorded Core PDO handshakes for this installation.</p>
          {data.database_connections.admission_mode==='shared_bootstrap_experimental'&&<p>Bootstrap admission is {data.database_connections.wordpress_bootstrap_admitted?'active for this check':'unavailable for this check'}. Other sites may use the same hosting connection allowance.</p>}
          <dl className="tm-health-grid">
            <div><dt>Connection admission</dt><dd>{data.database_connections.admission_mode==='shared_bootstrap_experimental'?'Shared bootstrap (experimental) · '+data.database_connections.admission_rate+' permits / sec':data.database_connections.admission_enabled?'Core only · '+data.database_connections.admission_rate+' permits / sec':'Standard connection handling'}</dd></div>
            {data.database_connections.window && <>
              <div><dt>Observation window</dt><dd>{utc(data.database_connections.window.started_at)}</dd></div>
              <div><dt>Connection attempts</dt><dd>{data.database_connections.window.attempts}</dd></div>
              <div><dt>Successful handshakes</dt><dd>{data.database_connections.window.connected}</dd></div>
              <div><dt>Host connection refusals</dt><dd>{data.database_connections.window.refusals}</dd></div>
              <div><dt>Other handshake failures</dt><dd>{data.database_connections.window.failures}</dd></div>
              <div><dt>Bounded retries</dt><dd>{data.database_connections.window.retries}</dd></div>
              <div><dt>Local admission denials</dt><dd>{data.database_connections.window.admission_denied}</dd></div>
              <div><dt>Recorded peak attempts / sec</dt><dd>{data.database_connections.window.peak_attempts_per_second}</dd></div>
            </>}
          </dl>
          <p className="tm-tip">{data.database_connections.configured?'Current 15-minute window. Idle time and busy telemetry locks may reduce recorded counts.':'Shared connection diagnostics await private storage configuration.'}</p>
        </details>}
        <h3>Queues for this location</h3>
        <dl className="tm-health-grid">
          {Object.entries(queueLabels).map(([key,label])=><div key={key}><dt>{label}</dt><dd>{data.queues[key] ?? 'Unknown'}</dd></div>)}
        </dl>
        <p className="tm-tip">Use the related Orders, Finance or Settings tools to review failed jobs. Payment exceptions require a verified outcome.</p>
      </>}
    </section>
    <section className="tm-widget">
      <h2>Report a technical issue</h2>
      <p>Create a diagnostic reference for Inkfire support. Use customer tickets for order-specific conversations.</p>
      <form className="tm-health-form" onSubmit={e=>{ e.preventDefault(); void act(config.incidentEndpoint,{surface},result=>'Report recorded. Support reference '+result.reference); }}>
        <label>Where is the problem?<select value={surface} onChange={e=>setSurface(e.target.value)}>{surfaces.map(([key,label])=><option key={key} value={key}>{label}</option>)}</select></label>
        <button type="submit" className="tm-button tm-primary" disabled={pending}>Record report</button>
      </form>
      {actionType==='report' && message && <p role="status">{message}</p>}
      {actionType==='report' && error && <p role="alert">{error}</p>}
      {!!data?.reports?.length && <details className="tm-health-report-history"><summary>Recent reports for this shop ({data.reports.length})</summary>
        <ul className="tm-health-incidents">{data.reports.map(report=><li key={report.reference}><div>
          <b>{surfaces.find(([key])=>key===report.surface)?.[1] ?? report.surface}</b>
          <p>Reference {report.reference} · {report.acknowledged?'Acknowledged':'Awaiting review'}</p><p>Last reported {report.last_seen} UTC</p>
        </div></li>)}</ul>
      </details>}
    </section>
    {data?.incidents && <section className="tm-widget">
      <div className="tm-health-heading"><div><h2>Inkfire diagnostics</h2><p>{data.incidents.open} open groups · last 50 recent groups across this installation.</p></div></div>
      {actionType==='ack' && message && <p role="status">{message}</p>}{actionType==='ack' && error && <p role="alert">{error}</p>}
      {!data.incidents.recent.length ? <p role="status">No recorded incidents.</p> : <ul className="tm-health-incidents">
        {data.incidents.recent.map(item=><li key={item.fingerprint}>
          <div><b>{item.category === 'reported' ? 'Reported issue' : item.category === 'browser' ? 'Browser failure' : item.category+' error'} · {item.operation}</b>
            <p>{item.branch_id ? 'Location '+item.branch_id : 'Installation'} · {item.occurrences} occurrence{item.occurrences===1?'':'s'} · {item.acknowledged_at?'Acknowledged':'Open'}</p>
            <p>Last seen {item.last_seen} UTC · {item.release_version}</p>
            <details><summary>Technical details</summary><p>Reference {item.last_reference}<br/>Origin {item.origin} · SQL {item.sql_state} · Driver {item.driver_code} · Schema {item.schema_version}</p></details>
          </div>
          {!item.acknowledged_at && config.incidentAck && <button className="tm-button" disabled={pending} onClick={()=>act(config.incidentAck,{fingerprint:item.fingerprint,occurrences:item.occurrences},result=>result.message)}>Acknowledge</button>}
        </li>)}
      </ul>}
    </section>}
  </div>;
}

function LegacyBenefits({config}) {
  const [revision,setRevision] = useState(0);
  const result = useManagerRead(config.migrationBenefits,config.nonce,revision,'GET');
  const data=result?.data;
  return <section className="tm-widget tm-health-migration">
    <div className="tm-health-heading"><div><h2>Legacy customer benefits</h2><p>Read-only assessment of historical WooCommerce loyalty, coupons and payment-method candidates.</p></div>
      <button className="tm-button" disabled={!result} onClick={()=>setRevision(value=>value+1)}>Recheck source</button></div>
    {!result ? <p role="status">Checking legacy source…</p> : result.error ? <p role="alert">{result.error}</p> : !data.available ?
      <p role="status">WooCommerce source unavailable. Run the legacy benefits assessment on the original WooCommerce installation before migration.</p> :
      <><p role="status">{data.complete?'Source scan completed.':'Source scan incomplete.'} Opening balances and identity matching still require verification.</p>
        <dl className="tm-health-grid">{Object.entries(data.counts).map(([key,value])=><div key={key}><dt>{key.replaceAll('_',' ')}</dt><dd>{value}</dd></div>)}</dl>
        {!!data.issues.length&&<ul>{data.issues.map((issue,index)=><li key={index}>{issue.replaceAll('_',' ')}</li>)}</ul>}
      </>}
    <p>Migration acceptance requires matching outstanding benefits and payment-method ownership against the original source.</p>
  </section>;
}

const photoStates={READY:'Ready for photo review',EXISTING_PHOTO:'Current photo preserved',SKU_REVIEW:'Check native SKU',SOURCE_REVIEW:'Source product requires review',NO_FEATURED_PHOTO:'No featured photo',MEDIA_REVIEW:'Local image requires manual review',NOT_DRAFT:'Current dish requires review'};

function LegacyPhotoReview({config,review,setPage,recheck}) {
  const [selected,setSelected]=useState(null),[confirmed,setConfirmed]=useState(false),[pending,setPending]=useState(false),[error,setError]=useState(''),[notice,setNotice]=useState('');
  function reset(){setSelected(null);setConfirmed(false);setError('');}
  async function apply(row){
    if(!confirmed||pending||!review.can_apply||row.state!=='READY')return;
    setPending(true);setError('');setNotice('');
    try{
      const result=await managerRequest(config.mappingPhoto,config.nonce,{branch_id:Number(config.coreBranch),catalog_id:row.catalog_id,sku:row.sku,revision:row.revision,confirmed:true,confirm_source_frozen:true},new AbortController(),30000);
      setNotice(result.published?'Reviewed photo saved.':'Reviewed photo saved. Menu publication is queued.');reset();recheck();
    } catch(failure){setError(failure.message||'Recheck the current draft and source photo before retrying.');}
    finally{setPending(false);}
  }
  return <section aria-label="Legacy featured photo review" className="tm-widget">
    <div className="tm-health-heading"><div><h3>Legacy featured photo review</h3><p>Match an imported draft SKU to an existing local product photo. Review the dish and image before saving.</p></div></div>
    {!review.can_apply&&<p>Pause this location, retire WooCommerce and disable native checkout before copying a reviewed image.</p>}
    {notice&&<p role="status">{notice}</p>}{error&&<p role="alert">{error}</p>}
    {review.rows.length===0?<p>Import your reviewed draft menu to find matching local featured photos.</p>:<ul className="tm-health-incidents">{review.rows.map(row=><li key={row.catalog_id}>
      <div><strong>{row.name} · {row.sku||'Missing SKU'}</strong>{row.source_name&&<p>Legacy source: {row.source_name}</p>}<p>{photoStates[row.state]||row.state}</p>
        {row.image_path&&<img src={row.image_path} alt={'Legacy featured photo for '+row.source_name} width="120" height="90" style={{objectFit:'contain',maxWidth:'100%',borderRadius:8}}/>}
        {row.state==='READY'&&review.can_apply&&<div>{selected===row.catalog_id?<><label><input type="checkbox" checked={confirmed} disabled={pending} onChange={e=>setConfirmed(e.target.checked)}/> I have checked the dish, SKU and photo, and confirmed the legacy source is frozen.</label><div className="tm-actions"><button className="tm-button tm-primary" disabled={!confirmed||pending} onClick={()=>apply(row)}>Use reviewed photo</button><button className="tm-button" disabled={pending} onClick={reset}>Cancel</button></div></>:<button className="tm-button" disabled={pending} onClick={()=>{setSelected(row.catalog_id);setConfirmed(false);setError('');}}>Review photo</button>}</div>}
      </div>
    </li>)}</ul>}
    {review.total>review.page_size&&<div className="tm-actions"><button className="tm-button" disabled={pending||review.page<=1} onClick={()=>{reset();setPage(review.page-1);}}>Previous</button><span>Page {review.page} of {Math.ceil(review.total/review.page_size)}</span><button className="tm-button" disabled={pending||review.page>=Math.ceil(review.total/review.page_size)} onClick={()=>{reset();setPage(review.page+1);}}>Next</button></div>}
  </section>;
}

function LegacyMenu({config}) {
  const [revision,setRevision] = useState(0);
  const [photoPage,setPhotoPage]=useState(1);
  const endpoint=new URL(config.migrationMenu,window.location.href);
  if(config.mappingPhoto)endpoint.searchParams.set('photo_page',String(photoPage));
  const result=useManagerRead(endpoint.href,config.nonce,revision,'GET');
  const data=result?.data;
  function download(batch,index) {
    const url=URL.createObjectURL(new Blob([batch.csv],{type:'text/csv;charset=utf-8'}));
    const link=document.createElement('a');
    link.href=url;link.download='native-menu-batch-'+(index+1)+'.csv';
    link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
  }
  return <section className="tm-widget">
    <div className="tm-health-heading"><div><h2>Legacy menu assessment</h2><p>Extract supported basic dishes for review and identify products needing manual mapping.</p></div>
      <button className="tm-button" disabled={!result} onClick={()=>setRevision(value=>value+1)}>Recheck menu</button>
    </div>
    {!result ? <p role="status">Scanning source menu…</p> : result.error ? <p role="alert">{result.error}</p> : !data.available ?
      <p role="status">WooCommerce menu source unavailable. Assess the original shop before migration.</p> :
      <><p role="status">{data.complete?'Source scan completed.':'Source scan incomplete.'} Review tax, options, images and allergens before publishing.</p>
        <dl className="tm-health-grid">{Object.entries(data.counts).map(([key,value])=><div key={key}><dt>{key.replaceAll('_',' ')}</dt><dd>{value}</dd></div>)}</dl>
        {!!data.issues.length&&<ul>{data.issues.map((issue,index)=><li key={index}>{issue.replaceAll('_',' ')}</li>)}</ul>}
        {!!data.batches.length&&<div className="tm-health-downloads">
          <p>Import these CSV batches from the native Menu page while the location is paused. Dishes remain hidden until reviewed and enabled.</p>
          {data.batches.map((batch,index)=><button key={index} className="tm-button" onClick={()=>download(batch,index)}>Download batch {index+1} · {batch.rows} rows</button>)}
        </div>}
        {data.complete&&data.mapping_manifest&&<DownloadMenuMapping manifest={data.mapping_manifest}/>}
        {!!data.rows.length&&<details><summary>Product review ({data.rows.length} shown)</summary><ul className="tm-health-incidents">{data.rows.map(row=><li key={row.id}><div><strong>{row.name} · {row.sku||'No SKU'}</strong><p>{row.product_type} · {row.status} · {row.candidate?'Basic import candidate':'Manual mapping required'}</p>{row.issues.length>0&&<p>{row.issues.map(issue=>issue.replaceAll('_',' ')).join(' · ')}</p>}</div></li>)}</ul></details>}
      </>}
    {config.mappingPhoto&&data?.photo_review&&<LegacyPhotoReview config={config} review={data.photo_review} setPage={setPhotoPage} recheck={()=>setRevision(value=>value+1)}/>}
  </section>;
}

export function MigrationBenefits({config}) {
  return <div className="tm-health">
    {config.migrationBenefits&&<LegacyBenefits config={config}/>}
    {config.migrationMenu&&<LegacyMenu config={config}/>}
    {config.migrationMenuMapping&&<LegacyMenuMapping config={config}/>}
  </div>;
}

export class ManagerErrorBoundary extends React.Component {
  state = { failed:false, reference:'' };
  static getDerivedStateFromError() { return {failed:true}; }
  componentDidCatch() {
    const config=this.props.config;
    if (!config.browserIncident || !config.nonce) return;
    void managerRequest(config.browserIncident,config.nonce,{branch_id:Number(config.coreBranch),surface:'manager'},new AbortController(),5000)
      .then(data=>{ if (/^[a-f0-9]{16}$/.test(data.reference || '')) this.setState({reference:data.reference}); })
      .catch(()=>{});
  }
  render() {
    if (!this.state.failed) return this.props.children;
    return <div className="tm-health-fallback tm-widget" role="alert"><h2>Manager temporarily unavailable</h2><p>Refresh and review the order status before repeating any payment or refund.</p>{this.state.reference && <p>Support reference {this.state.reference}</p>}<button className="tm-button" onClick={()=>location.reload()}>Reload manager</button></div>;
  }
}
