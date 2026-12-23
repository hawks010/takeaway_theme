// Read an itemised Stripe payout report locally. Do not upload customer columns.
function csv(text){
  const rows=[];
  let row=[],value='',quoted=false;
  for(let i=0;i<text.length;i++){
    const c=text[i];
    if(c==='"'){
      if(quoted && text[i+1]==='"'){value+='"';i++;}
      else quoted=!quoted;
    }else if(!quoted && (c===','||c==='\n')){
      row.push(value.trim());value='';
      if(c==='\n'){
        if(row.some(Boolean))rows.push(row);
        row=[];
      }
    }else value+=c;
  }
  if(quoted)throw Error('Incomplete CSV. Export the report again.');
  return rows;
}
export function pennies(s){
  if(!/^-?\d{1,9}(\.\d{1,2})?$/.test(s))throw Error('Use amounts in pounds with up to two decimal places.');
  return Math.round(Number(s)*100);
}
export function reconcile(text,events){
  const [header,...rows]=csv(text.replace(/^\uFEFF/,'')+'\n');
  const keys=['automatic_payout_id','balance_transaction_id','currency','gross','fee','net','reporting_category'];
  if(!rows.length || rows.length>10000 || keys.some(k=>!header.includes(k)) || new Set(header).size!==header.length)
    throw Error('Choose an itemised Stripe report with payout and balance transaction IDs, category, currency, gross, fee and net. Limit 10,000 rows.');
  const index=new Map(),seen=new Set(),groups=new Map(),used=new Set();
  for(const event of events)for(const id of event.refs||[]){
    if(!index.has(id))index.set(id,[]);
    index.get(id).push(event);
  }
  for(const values of rows){
    if(values.length!==header.length)throw Error('Invalid row width.');
    const read=k=>values[header.indexOf(k)];
    const id=read('automatic_payout_id'),tx=read('balance_transaction_id');
    if(!/^po_[a-zA-Z0-9]+$/.test(id)||!/^txn_[a-zA-Z0-9]+$/.test(tx)||read('currency').toUpperCase()!=='GBP'||seen.has(tx))
      throw Error('Check for duplicate transactions, missing IDs or non-GBP rows.');
    seen.add(tx);
    const gross=pennies(read('gross')),fee=pennies(read('fee')),net=pennies(read('net'));
    if(gross-fee!==net)throw Error('Gross less fees does not match net for '+tx);
    if(!groups.has(id))groups.set(id,{id,net:0,fee:0,lines:[]});
    const g=groups.get(id);
    g.net+=net;g.fee+=fee;
    const kind=read('reporting_category');
    const candidates=new Set(['charge_id','payment_intent_id','source_id'].flatMap(k=>index.get(read(k))||[]));
    const matches=[...candidates].filter(e=>(kind==='charge' && e.kind==='payments'||kind==='refund' && e.kind==='gateway') && Math.round(e.amount*100)===gross);
    const matched=matches.length===1 && !used.has(matches[0].id)?matches[0]:null;
    if(matched)used.add(matched.id);
    g.lines.push({tx,kind,net,order:matched?.order,review:!matched||matched.review});
  }
  return [...groups.values()];
}
