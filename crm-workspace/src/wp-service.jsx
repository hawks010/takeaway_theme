import { useEffect, useRef, useState } from 'react';
import qrCode from 'qrcode-generator';
import { managerRequest } from './wp-request.js';
import { withParams, orderLane } from './desk.js';
import './service.css';

const names = {
  square_test:'Square pilot',
  xero_test:'Xero pilot',
  direct_test:'Uber Direct pilot',
  terminal_test:'Stripe Terminal pilot',
  advanced_zones:'Delivery boundaries',
  truck:'Food truck',
  driver_feedback:'Driver feedback',
  ingredients:'Shared ingredients',
  counter_orders:'New order',stock_holds:'Pause items',reservations:'Bookings',shift_close:'Cash shifts',
  printer:'Kitchen tickets',order_watch:'Missed orders',service_slots:'Capacity',table_service:'Table codes',multi_location:'Branches'
};
const currency=document.getElementById('ttos-manager-root')?.dataset.serviceCurrency || 'GBP';
const money = n => new Intl.NumberFormat('en-GB',{style:'currency',currency}).format(n);
const time = n => new Date(n*1000).toLocaleString('en-GB',{dateStyle:'short',timeStyle:'short',timeZone:'Europe/London'});
const fields = e => Object.fromEntries(new FormData(e.currentTarget));

export function TicketInfo({order,now}) {
  const d=order.desk;
  if (!d) return null;
  const source=[d.branch,d.table,d.source].filter(Boolean).join(' · ');
  return <>
    {source && <strong>{source}</strong>}
    {d.capacity_review && <p className="tm-allergy">Reservation expired. Check stock, timing and payment before contacting the customer to rebook or refund.</p>}
    {d.escalated && orderLane(order.stage)==='new' && <p className="tm-allergy">Overdue · respond now</p>}
    {d.start && ['new','cooking'].includes(orderLane(order.stage)) && <p>Prep {d.start>now ? 'from '+time(d.start) : 'due'} · for {order.requested_time.replace('T',' ')}</p>}
    {d.print && <p className={d.print==='Failed'?'tm-allergy':''}>Ticket · {d.print}</p>}
  </>;
}

export function ServiceBar({config,kitchen,reload,filter,branch}) {
  const modules=(config.serviceModules||'').split(',').filter(k=>names[k]);
  const [tool,open]=useState('');
  const [branches,setBranches]=useState([]);
  const multiple=modules.includes('multi_location');
  useEffect(()=>{
    if(!multiple || tool) return;
    const controller=new AbortController();
    managerRequest(withParams(config.serviceEndpoint,{tool:'multi_location'}),config.nonce,null,controller)
      .then(d=>setBranches(d.branches)).catch(()=>setBranches([]));
    return ()=>controller.abort();
  },[config,multiple,tool]);
  if (!modules.length) return null;
  const tools=kitchen ? modules.filter(k=>k==='printer') : modules;
  return <div className="tm-service">
    {branches.length>0 && <select aria-label="Filter branch" value={branch} onChange={e=>filter(e.target.value)}>
      <option value="">All branches</option><option value="-">Unassigned</option>{branches.map(v=><option key={v}>{v}</option>)}
    </select>}
    {['counter_orders','stock_holds','reservations'].filter(k=>tools.includes(k)).map(k=>
      <button key={k} className={'tm-button '+(k==='counter_orders'?'tm-primary':'')} onClick={()=>open(k)}>{names[k]}</button>)}
    {tools.some(k=>!['counter_orders','stock_holds','reservations'].includes(k)) &&
      <select aria-label="Shift tools" value="" onChange={e=>open(e.target.value)}><option value="">Shift tools</option>
        {tools.filter(k=>!['counter_orders','stock_holds','reservations'].includes(k)).map(k=><option key={k} value={k}>{names[k]}</option>)}
      </select>}
    {tool && <Tool config={config} tool={tool} close={()=>open('')} refresh={()=>{if(tool==='multi_location')filter('');else reload();}}/>}
  </div>;
}

function Tool({config,tool,close,refresh}) {
  const dialog=useRef(null);
  const [data,setData]=useState(null);
  const [error,fail]=useState('');
  const [busy,setBusy]=useState(true);
  const [notice,setNotice]=useState('');
  const endpoint=withParams(config.serviceEndpoint,{tool});
  useEffect(()=>{
    dialog.current.showModal();
    const controller=new AbortController();
    managerRequest(endpoint,config.nonce,null,controller).then(setData).catch(e=>fail(e.message)).finally(()=>setBusy(false));
    return ()=>controller.abort();
  },[endpoint,config]);
  async function save(body){
    if(busy)return;
    setBusy(true);fail('');setNotice('');
    try {
      const next=await managerRequest(endpoint,config.nonce,{...body,tool},new AbortController(),40000);
      setData(next);
      setNotice(next.order?'Order #'+next.order+(next.terminal?' pending. Open Stripe Terminal pilot in Shift tools.':' added to the board. Cash due on collection.'):next.state || 'Saved');
      refresh();
    } catch(e){fail(e.name==='AbortError'?'Response delayed. Check the board before retrying.':e.message);}
    finally {setBusy(false);}
  }
  return <dialog className="tm-service-modal" ref={dialog} aria-label={names[tool]} onCancel={e=>{e.preventDefault();if(!busy)close();}}>
    <header><h2>{names[tool]}</h2><button disabled={busy} className="tm-button" onClick={close}>Close</button></header>
    {busy && <p role="status">Working…</p>}
    {data && !data.order && <fieldset disabled={busy}><Panel tool={tool} d={data} save={save}/></fieldset>}
    {error && <p role="alert">{error}</p>}{notice && <p role="status">{notice}</p>}
  </dialog>;
}

function Field({label,name,type='text',value,...props}) {
  return <label>{label}<input name={name} required type={type} defaultValue={value} {...props}/></label>;
}
function Branch({d}) {
  return d.branches.length ? <label>Branch<select required name="branch"><option value="">Select branch</option>{d.branches.map(v=><option key={v}>{v}</option>)}</select></label> : null;
}
function Form({save,children,button='Save'}) {
  return <form onSubmit={e=>{e.preventDefault();save(fields(e));}}>{children}<button className="tm-button tm-primary">{button}</button></form>;
}
function Panel({tool,d,save}) {
  switch(tool){
    case 'terminal_test':case 'direct_test':case 'square_test':case 'xero_test':
      return <><p>Test orders only. {d.connected?'Use synthetic data only.':'Ask Inkfire to configure a test account on a development site.'}</p>
        {tool==='terminal_test' && <p>WooCommerce Stripe test mode {d.online?'enabled':'unconfirmed'} · express checkout {d.express?'enabled':'unconfirmed'}. Verify wallet availability on a supported device.</p>}
        {d.connected && <Form save={save} button={tool==='square_test'?'Create sandbox order':tool==='xero_test'?'Save draft':'Run test'}>
          <Field label="Test order number" name="id" type="number" min="1"/>
          {tool==='terminal_test' && <label>Reader action<select name="operation"><option value="check">Check payment</option><option value="start">Start reader</option></select></label>}
          {tool==='direct_test' && <><label>Delivery action<select name="operation"><option value="quote">Get quote or check dispatch</option><option value="book">Book test delivery</option></select></label><Field label="Confirm quote ID to book" required={false} name="quote"/></>}
          {tool==='xero_test' && <Field label="Refund ID for credit note (leave blank for invoice)" required={false} name="refund" type="number" min="1"/>}
        </Form>}</>;
    case 'advanced_zones':return <>
      <p>Exclude streets or sectors from the existing UK delivery area. These rules take priority over allowed postcodes.</p>
      <Form save={save}><label>Excluded postcodes, one per line<textarea name="exclude" placeholder="MK18 1AA" defaultValue={d.exclude}/></label></Form>
      <Form save={save} button="Check saved rules"><Field label="Test postcode" name="postcode"/></Form>
    </>;
    case 'driver_feedback':return <><p>Feedback from the last 100 completed orders</p>{!d.ratings.length && <p>No ratings yet.</p>}{d.ratings.map(r=><article key={r.order}>#{r.order} · {r.driver} · {r.score}/5</article>)}</>;
    case 'truck':return <>
      <p>Publish the schedule with [ttos_truck]. Times use {d.zone}.</p>
      <button className="tm-button" onClick={()=>save({popup:!d.popup})}>{d.popup?'Hide':'Show'} homepage pop-up</button>
      {Object.entries(d.stops).map(([key,s])=><article key={key}>{s.name} · {time(s.start)} – {time(s.end)} <button className="tm-button" onClick={()=>save({remove:key})}>Remove</button></article>)}
      <Form save={save} button="Publish stop"><Field name="name" label="Location and postcode"/><Field type="datetime-local" name="start" label="Opens"/><Field type="datetime-local" name="end" label="Closes"/></Form>
    </>;
    case 'ingredients':return <Ingredients key={d.revision} d={d} save={body=>save({...body,revision:d.revision})}/>;
    case 'counter_orders':return <Counter d={d} save={save}/>;
    case 'shift_close':return <Drawer d={d} save={save}/>;
    case 'stock_holds':return <>
      {Object.entries(d.holds).map(([id,h])=><article key={id}>{h.name} · until {time(h.until)} <button className="tm-button" onClick={()=>save({resume:id})}>Resume</button></article>)}
      <form onSubmit={e=>{e.preventDefault();save({...fields(e),dishes:new FormData(e.target).getAll('dishes')});}}>
        <Field label="Dish or ingredient name" name="name"/>
        <Field label="Minutes" type="number" name="minutes" min="1" max="1440" value="30"/>
        <label>Extra across the menu<select name="extra"><option value="">No extra</option>
          {[...new Set(d.menu.flatMap(p=>Object.values(p.groups).flatMap(g=>g.options.map(o=>o.label))))].map(x=><option key={x}>{x}</option>)}
        </select></label>
        <strong>Pause every dish using this ingredient</strong>
        <div className="tm-hold-list">{d.menu.map(p=><label key={p.id}><input type="checkbox" name="dishes" value={p.id}/>{p.name}</label>)}</div>
        <button className="tm-button tm-primary">Start pause</button>
      </form>
    </>;
    case 'order_watch':return <Form save={save}>
      <p>Flag new unanswered orders on the board. Email needs a working mail provider and scheduled tasks.</p>
      <Field label="Minutes before escalation" name="minutes" type="number" min="1" max="60" value={d.minutes}/>
      <Field label="Duty email (optional)" type="email" name="email" required={false} value={d.email}/>
      <Field label="Backup email for pauses (optional)" type="email" name="backup" required={false} value={d.backup}/>
      <Field label="Pause new orders after this many minutes (0 disables)" type="number" min="0" max="120" name="pause_after" value={d.pause_after??0}/>
      <p>Choose a time later than the first alert. Accepted orders stay on the board. Check the queue and resume manually in Today.</p>
    </Form>;
    case 'service_slots':return <Form save={save}>
      <p>Require a 15-minute slot at checkout. A channel limit of zero uses only the shared limit.</p>
      {Object.entries({slot_limit:'Total orders per slot',collection_limit:'Collection limit',delivery_limit:'Delivery limit',lead_time_collection:'Collection prep (minutes)',lead_time_delivery:'Delivery prep (minutes)',max_days_ahead:'Days ahead (up to 14)'}).map(([k,v])=>
        <Field key={k} type="number" name={k} label={v} value={d.settings[k]??0} min={k==='slot_limit'?1:0}/>)}
      <label><input type="checkbox" name="preorder_enabled" defaultChecked={d.settings.preorder_enabled==='1'}/>Accept advance orders when closed</label>
    </Form>;
    case 'multi_location':return d.manager ? <Form save={save}>
      <label>Branch names, one per line<textarea rows="6" name="names" defaultValue={d.branches.join('\n')}/></label>
      <p>All branches share the menu, stock, opening hours, team and cash drawer. Keep names stable for existing orders.</p>
    </Form>:<p>{d.branches.join(', ')||'No branches configured.'}</p>;
    case 'printer':return <Form save={b=>{if(window.confirm('Update ticket for #'+b.order+'?'))save(b);}} button="Update ticket">
      <p>A relay response alone does not confirm printing. Use the kitchen screen during a printer outage.</p>
      <Field label="Order number" name="order" type="number" min="1"/>
      <label>Action<select name="action"><option value="retry">Retry failed ticket</option><option value="copy">Print marked copy</option><option value="confirm">Confirm physical print</option></select></label>
    </Form>;
    default:return <Venue d={d} save={save}/>;
  }
}

function Counter({d,save}) {
  const [lines,set]=useState([]);
  const [token]=useState(()=>crypto.randomUUID());
  const [id,choose]=useState('');
  const dish=d.menu.find(p=>p.id===Number(id));
  return <>
    <form onSubmit={e=>{
      e.preventDefault();
      const form=new FormData(e.target);
      const qty=Number(form.get('qty'));
      const options={};
      let price=Number(dish.price);
      for(const [i,g] of Object.entries(dish.groups)){
        options[i]=form.getAll(i);
        for(const opt of g.options)if(options[i].includes(opt.label))price+=Number(opt.price);
      }
      set([...lines,{id:dish.id,name:dish.name,qty,options,price}]);choose('');e.target.reset();
    }}>
      <label>Menu<select required value={id} onChange={e=>choose(e.target.value)}><option value="">Choose a dish</option>
        {d.menu.map(p=><option key={p.id} value={p.id} disabled={!p.available}>{p.name} · {money(p.price)}{!p.available && ' · unavailable'}</option>)}
      </select></label>
      {dish && <div key={id}>{Object.entries(dish.groups).map(([i,g])=><fieldset key={i}><legend>{g.name}</legend>
        {g.options.map(o=><label key={o.label}><input name={i} type={g.type==='single'?'radio':'checkbox'} disabled={o.sold_out} defaultChecked={!o.sold_out && !!o.default} value={o.label}/>{o.label} · {money(o.price||0)}</label>)}
      </fieldset>)}<Field label="Quantity" name="qty" type="number" min="1" max="99" value="1"/></div>}
      <button className="tm-button" disabled={!dish}>Add dish</button>
    </form>
    {lines.map((l,i)=><article key={i}>{l.qty} × {l.name} {Object.values(l.options).flat().join(', ')} · {money(l.qty*l.price)}
      <button className="tm-button" onClick={()=>set(lines.filter((_,j)=>i!==j))}>Remove</button></article>)}
    {!!lines.length && <Form save={b=>save({...b,lines,token})} button={d.terminal?'Create order':'Place order · cash on collection'}>
      {d.terminal && <label>Payment<select name="payment"><option value="cash">Cash on collection</option><option value="terminal">Test reader · walk-in named TEST only</option></select></label>}
      <strong>Estimated total {money(lines.reduce((v,l)=>v+l.qty*l.price,0))}</strong>
      <label>Source<select name="source"><option>Walk-in</option><option>Phone</option></select></label>
      <Branch d={d}/><Field label="Collection name" name="name"/><Field label="Phone (required for phone orders)" type="tel" name="phone" required={false}/>
      <label>Collection time<select name="slot" required>{Object.entries(d.slots).map(([k,v])=><option key={k} value={k}>{v}</option>)}</select></label>
      <label>Kitchen or allergy note<textarea name="note"/></label>
    </Form>}
  </>;
}

function Drawer({d,save}) {
  const s=d.open;
  const last=s?.entries.at(-1);
  return <>
    {s && <><strong>Open since {time(s.start.time)} · {s.entries.length} movements</strong>
      {last && <p>Last order #{last.order} · {money(last.amount/100)} · Change {money((last.change||0)/100)}</p>}</>}
    <Form key={s?.entries.length??'closed'} save={b=>{if(b.action!=='close'||window.confirm('Sign off this cash count?'))save({...b,id:s?.id,revision:s?.entries.length});}} button={s?'Record movement':'Open shift'}>
      {s ? <><label>Cash action<select name="action"><option value="receive">Receive cash</option><option value="refund">Pay recorded Woo refund</option><option value="close">Count and close</option></select></label>
        <Field label="Order number (except close)" name="order" type="number" min="1" required={false}/>
        <Field label="Reason for difference at close" name="reason" required={false}/></>:<input type="hidden" name="action" value="open"/>}
      <Field label={(s?'Cash tendered, refunded or counted':'Opening float')+' ('+currency+')'} type="number" name="amount" min="0" step=".01"/>
    </Form>
    <h3>Recent closes</h3>{d.recent.map(r=><article key={r.id}>{time(r.end.time)} · Staff #{r.end.operator}<br/>Expected {money(r.expected/100)} · Counted {money(r.counted/100)} · Difference {money(r.difference/100)} {r.reason}</article>)}
  </>;
}

function Venue({d,save}) {
  return <>
    {d.records && <><p>90-minute sittings during collection hours. Call guests to confirm changes. No automatic messages.</p>
      {!Object.keys(d.records).length && <p>No requests yet.</p>}
      {Object.entries(d.records).sort((a,b)=>a[1].start-b[1].start).map(([id,r])=><article key={id}>
        <strong>{r.slot.replace('T',' ')} · {r.branch} {r.label} · {r.party} guests</strong>
        <p>{r.name} · <a href={'tel:'+r.phone}>{r.phone}</a> · {r.status}</p>
        {({Requested:['Confirmed','Declined'],Confirmed:['Seated','No-show','Cancelled'],Seated:['Finished']}[r.status]||[]).map(status=>
          <button key={status} className="tm-button" onClick={()=>save({id,status})}>{status}</button>)}
      </article>)}</>}
    {d.manager && <>
      <h3>Tables</h3>
      {Object.values(d.tables).map(t=><article key={t.key}>
        <strong>{t.branch} {t.name} · seats {t.seats}</strong>
        {t.link && <Code table={t}/>}
        <button className="tm-button" onClick={()=>window.confirm('Remove this table and disable its code?')&&save({remove:t.key})}>Remove</button>
      </article>)}
      <Form save={save} button="Add table"><Branch d={d}/><Field label="Table name" name="name"/><Field label="Seats" name="seats" type="number" min="1" max="30"/></Form>
    </>}
  </>;
}

function Code({table}) {
  const qr=qrCode(0,'M');
  qr.addData(table.link);qr.make();
  const src=qr.createDataURL(6,4);
  return <a download={table.name+'.gif'} href={src}><img width="180" height="180" alt={'Download QR code for '+table.name} src={src}/>Download code</a>;
}

function Ingredients({d,save}) {
  return <>
    <p>Count in whole units, such as portions or grams. Include the unit in the name. Dish costs use the recipe unless a manual cost is set.</p>
    {Object.entries(d.rows).map(([id,row])=><article key={id}>
      <h3>{row.name} · {row.qty} available</h3>
      {row.qty<=row.low && <p role="status" className="tm-allergy">{row.qty?'Low stock':'Sold out'} · reorder at {row.low}</p>}
      <p>{money(row.cost)} per unit · Waste {row.waste} ({money(row.cost*row.waste)})</p>
      <Form save={b=>save({...b,ingredient:id})} button="Update stock">
        <label>Movement<select name="operation"><option value="receive">Delivery received</option><option value="waste">Waste</option></select></label>
        <Field name="qty" label="Units" type="number" min="1"/>
      </Form>
      <details><summary>Recipes · {Object.keys(row.recipe).length} dishes and extras</summary>
        {d.products.filter(p=>row.recipe[p.id]).map(p=><p key={p.id}>{p.name} · {row.recipe[p.id]} units · recipe {p.cost==null?'unavailable':money(p.cost)}</p>)}
        <Form save={b=>save({...b,ingredient:id,operation:'recipe'})} button="Set recipe">
          <label>Dish or extra<select name="product" required><option value="">Choose dish or extra</option>{d.products.map(p=><option key={p.id} value={p.id}>{p.name}</option>)}</select></label>
          <Field name="qty" label="Units per serving (0 removes)" type="number" min="0"/>
        </Form>
      </details>
    </article>)}
    <h3>Add ingredient</h3>
    <Form save={b=>save({...b,operation:'create'})} button="Add ingredient">
      <Field name="name" label="Ingredient and unit" placeholder="Chicken breast (portion)" maxLength="90"/>
      <Field name="qty" label="Available units" type="number" min="0"/>
      <Field name="cost" label={'Unit cost before tax ('+currency+')'} type="number" min="0" step="0.0001"/>
      <Field name="low" label="Low stock at" type="number" min="0"/>
    </Form>
  </>;
}
