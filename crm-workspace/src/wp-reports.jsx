import {useState} from 'react';
import {managerRequest, useManagerRead} from './wp-request.js';
import {withParams} from './desk.js';

import {reconcile,pennies} from './settlement.js';

function Payouts({events,format}){
  const [result,set]=useState({});
  const [bank,edit]=useState({});
  async function read(e){
    const file=e.target.files[0];
    edit({});set({});
    if(!file)return;
    if(file.size>3000000)return set({error:'Choose a report smaller than 3 MB.'});
    set({busy:true});
    try{set({groups:reconcile(await file.text(),events)});}
    catch(err){set({error:err.message});}
  }
  return <details className="tm-payouts"><summary>Check Stripe payouts</summary>
    <p>Compare an itemised GBP payout CSV against web payments in this period. Include charge and payment intent IDs. Unmatched transactions need review. Nothing is uploaded or saved.</p>
    <label>Stripe CSV <input type="file" accept=".csv" onChange={read} disabled={result.busy}/></label>
    {result.error && <p role="alert">{result.error}</p>}
    {result.groups?.map(g=>{
      let difference='';
      if(bank[g.id])try{difference='Difference '+format((pennies(bank[g.id])-g.net)/100);}catch{difference='Check the amount.';}
      return <article key={g.id}>
        <h3>{g.id}</h3><p>Net {format(g.net/100)} · Fees {format(g.fee/100)} · {g.lines.filter(l=>l.review).length} to review</p>
        <label>Bank deposit (£) <input inputMode="decimal" value={bank[g.id]||''} onChange={e=>edit({...bank,[g.id]:e.target.value})}/></label>
        <output>{difference}</output>
        <details><summary>Transactions ({g.lines.length})</summary>
        {g.lines.map(l=><p key={l.tx}>{l.review?'Check · ':''}{l.order?'#'+l.order+' · ':''}{l.tx} · {l.kind} · {format(l.net/100)}</p>)}</details>
      </article>;
    })}
  </details>;
}

function CashUp({data,format,currency}) {
  const [limit,setLimit]=useState(15);
  const [review,setReview]=useState(false);
  const rows=data.events.filter(row=>!review || row.review || row.kind==='manual');
  const kinds={manual:'Manual refund · verify repayment',gateway:'Gateway refund',payments:'Payment'};
  return <>
    <p>Web orders by payment and refund date, before provider fees. Match payouts and the cash drawer separately.</p>
    {currency==='GBP' && <Payouts events={data.events} format={format}/>}
    <dl className="tm-metrics">
      {Object.entries({payments:'Payments',gateway:'Gateway refunds',manual:'Manual refunds',net:'Net recorded'}).map(([key,label])=>
        <div key={key}><dt>{label}</dt><dd>{format(data[key])}</dd></div>)}
    </dl>
    {data.unallocated>0 && <p className="tm-message">{format(data.unallocated)} in refunds need an item and tax allocation check.</p>}
    <label><input type="checkbox" checked={review} onChange={e=>setReview(e.target.checked)}/> Only show refunds to check</label>
    {!rows.length && <p>No matching activity.</p>}
    {rows.slice(0,limit).map(row=><div key={row.kind+row.id} className="tm-stat">
      <span>#{row.order} · {kinds[row.kind]}{row.review?' · Check allocation':''}<br/><small>{row.time} · {row.method} · Record {row.id}</small></span>
      <strong>{format(row.amount)}</strong>
    </div>)}
    {limit<rows.length && <button className="tm-button" onClick={()=>setLimit(limit+25)}>Show more transactions</button>}
  </>;
}

function Cost({row,config,format}) {
  const [cost,setCost]=useState(row.cost);
  const [target,setTarget]=useState(row.target);
  const [busy,setBusy]=useState(false);
  const [notice,setNotice]=useState('');
  async function save(event) {
    event.preventDefault();
    setBusy(true);
    try {
      await managerRequest(config.overviewEndpoint,config.nonce,{product:row.product,cost:Number(cost),target:Number(target)},new AbortController());
      setNotice('Saved for future orders. Menu price unchanged.');
    } catch(error) {setNotice(error.message);}
    finally {setBusy(false);}
  }
  return <details><summary>Cost and margin target</summary>
    <form className="tm-cost-editor" onSubmit={save} onChange={()=>setNotice('')}>
      <label>Unit cost incl. packaging<input type="number" min="0" max="99999" step="0.01" required value={cost} onChange={e=>setCost(e.target.value)}/></label>
      <label>Target margin (%)<input type="number" min="0" max="99.99" step="0.01" required value={target} onChange={e=>setTarget(e.target.value)}/></label>
      <button className="tm-button" disabled={busy}>{busy?'Saving…':'Save target'}</button>
    </form>
    {cost!=='' && target!=='' && target>=0 && target<100 && cost>=0 && <p>Suggested price before tax · {format(Math.ceil((cost*100)/(1-target/100)-1e-8)/100)}</p>}
    <p role="status">{notice}</p>
  </details>;
}

function Dishes({data,format,config}) {
  const [sort,setSort]=useState('qty');
  const items=[...data.menu].sort((a,b)=>(b[sort]??-Infinity)-(a[sort]??-Infinity));
  return <>
    <p>Paid web orders by order date. Units and sales exclude itemised refunds. Costs include all portions sold. Amount-only refunds need separate review.</p>
    <label>Rank by <select value={sort} onChange={e=>setSort(e.target.value)}>
      <option value="qty">Net units</option><option value="gross">Sales before tax</option><option value="estimated_margin">Contribution</option>
    </select></label>
    {!items.length && <p>No dishes sold in this period.</p>}
    {items.map(row=><div key={row.id} className="tm-stat">
      <div><strong>{row.name}</strong> · {row.qty} net units · {row.refunded} refunded
        <p>{row.estimated_cost==null?'Cost missing at time of sale':format(row.estimated_margin)+' contribution before overheads'+(row.gross>0?' · '+(100*row.estimated_margin/row.gross).toFixed(1)+'%':'')}</p>
        {data.can_edit && row.product && <Cost row={row} config={config} format={format}/>}
      </div><strong>{format(row.gross)}</strong>
    </div>)}
  </>;
}

export function ReportDetail({config,view,attempt,format}) {
  const [range,setRange]=useState('today');
  const result=useManagerRead(withParams(config.overviewEndpoint,{detail:range}),config.nonce,range+attempt,'GET');
  const data=result?.data;
  return <section className="tm-widget tm-report-detail">
    <div className="tm-widget-heading"><h2>{view}</h2>
      <select aria-label="Report period" value={range} onChange={e=>setRange(e.target.value)}>
        <option value="today">Today</option><option value="yesterday">Yesterday</option><option value="7days">Last 7 days</option><option value="30days">Last 30 days</option>
      </select>
    </div>
    {!result && <p role="status">Checking records…</p>}
    {result?.error && <p role="alert">{result.error} Use Refresh to retry.</p>}
    {data && <>
      {view==='Cash-up' && (data.money?<CashUp currency={data.currency} key={range} data={data.money} format={format}/>:<p>Accounting unavailable.</p>)}
      {view==='Dish margins' && (data.menu?<Dishes key={range} data={data} format={format} config={config}/>:<p>Menu analytics unavailable.</p>)}
      {view==='Service times' && <>
        <p>Paid web orders by creation date · {data.timezone}. Only timed orders contribute to averages.</p>
        {Object.entries({accepted:'Order to acceptance',prep:'Cooking to ready'}).map(([key,label])=>{
          const metric=data.timing?.[key];
          return <div key={key} className="tm-stat"><span>{label} · {metric?.n??0} timed</span><strong>{metric?.n?metric.minutes+' min':'No timings'}</strong></div>;
        })}
        <div className="tm-stat"><span>Delivery</span><b>{data.fulfilment.delivery}</b></div>
        <div className="tm-stat"><span>Collection</span><b>{data.fulfilment.collection}</b></div>
      </>}
    </>}
  </section>;
}
