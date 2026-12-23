import React, {useState} from 'react';
import {OrderDesk} from './wp-desk.jsx';
import {orderLane} from './desk.js';
import driverCss from '../../takeaway-os/assets/driver.css?inline';
import serviceCss from './service.css?inline';
import teamCss from './team.css?inline';

export const staffStyles = teamCss + serviceCss + `
.staff-screen{padding:clamp(12px,2vw,30px);min-height:100%;background:#111;color:#f5f5f7}
.staff-screen h1{font-size:28px;margin:0}
.staff-screen #ttos-manager-root .tm-find{display:none}
.staff-screen #ttos-manager-root .tm-chips{flex-wrap:wrap;border-radius:18px}
.staff-screen #ttos-manager-root .tm-chips button{padding-inline:10px}
.staff-screen .tm-app h1{margin:0}
.staff-screen .tm-app>p{margin:10px 0 20px}
.staff-screen #ttos-manager-root .tm-board-summary{grid-template-columns:repeat(2,minmax(0,1fr))}
.staff-screen #ttos-manager-root .tm-lanes[data-single=false]{grid-template-columns:repeat(auto-fit,minmax(min(320px,100%),1fr))}

.staff-screen .tm-board-summary dd{margin:0}
.staff-screen .tm-lane ul{padding:0}
.staff-screen :focus-visible{outline:3px solid #ffd60a;outline-offset:2px}
`;
const endpoint='https://preview.invalid/tickets';
const roles={takeaway_kitchen:'Kitchen', takeaway_manager:'Manager', ttos_driver:'Driver'};
const time=ts=>new Date(ts*1000).toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'});

function team(s,b){
  s.members??=[
    {id:1,name:'Jamie Bell',email:'jamie@example.test',roles:['takeaway_kitchen'],editable:true},
    {id:2,name:'Rae Khan',email:'rae@example.test',roles:['ttos_driver'],editable:true}
  ];
  if(b.invite||b.id){
    if(!b.roles?.length || b.roles.some(r=>!Object.hasOwn(roles,r)))throw Error('Select staff access.');
    if(b.invite){
      if(!b.name.trim() || (!b.phone?.trim()&&!b.email.trim()))throw Error('Enter a sample name and contact detail.');
      s.members.push({id:s.members.length+1,name:b.name,email:b.email,phone:b.phone,roles:b.roles,editable:true});
    }else s.members.find(m=>m.id===b.id).roles=b.roles;
    return {message:'Preview updated. No invitation or link was sent.'};
  }
  return {roles,members:s.members};
}

// Adapt the owner's fictional queue to the ticket-only response, never to a WP URL.
export function staffRequest(s,url,b){
  if(url==='team')return team(s,b);
  const params=new URL(url);
  const now=Math.floor(Date.now()/1000);
  const rows=s.owner.orders;
  function ticket(o){
    const stage=o.out?'ttos-out':o.stage==='ready'?'ttos-ready':o.stage==='cooking'?(o.started?'ttos-prepping':'ttos-accepted'):'processing';
    return {id:o.ticket,stage,method:o.mode.toLowerCase(),pay:o.paid==='Cash'?'cash':'paid',
      times:{placed:o.placed,prepping:o.started},received:time(o.placed),due:o.due,note:o.note,
      profile_allergies:o.who==='Alex Taylor'?'Sesame':'',allergy_note:/allerg/i.test(o.note),
      items:o.lines.map((l,i)=>({id:i,name:l.name,quantity:l.qty,choices:[]})),
      actions:stage==='ttos-accepted'?['ttos-prepping']:stage==='ttos-prepping'?['ttos-ready']:[]};
  }
  for(const o of rows){
    o.ticket??=Number(String(o.no).replace(/\D/g,'')) || 10000+rows.indexOf(o);
    o.placed??=now-o.mins*60;
  }
  if(b.status){
    const o=rows.find(row=>row.ticket===Number(params.pathname.split('/').pop()));
    if(!o||!ticket(o).actions.includes(b.status)) throw Error('Refresh the demo tickets.');
    if(b.status==='ttos-prepping'){o.started=now;o.due=time(now+b.prep_minutes*60);}
    else o.stage='ready';
    return {order:ticket(o),message:'Ticket updated in this demo.'};
  }
  const service=params.searchParams.get('service');
  const list=rows.filter(o=>!o.held && !(o.stage==='new' && o.paid==='Cash') && o.stage!=='done'&&(service==='all'||o.mode.toLowerCase()===service)).map(ticket);
  const waiting=list.filter(o=>o.stage==='processing').map(o=>({id:o.id,...o.times}));
  return {orders:list,waiting,drivers:[],done:[],server_ts:now,checked_at:time(now),
    counts:list.reduce((c,o)=>{c[orderLane(o.stage)]++;return c;},{all:list.length,new:0,cooking:0,ready:0})};
}

function Deliveries({data}){
  const [status,report]=useState('');
  const orders=data.orders.filter(o=>o.assigned && o.stage!=='done').sort((a,b)=>a.assigned-b.assigned);
  const total=data.orders.reduce((a,o)=>a+(o.assigned&&o.stage==='done'&&o.paid==='Cash'?o.total:0),0);
  return <div className="drv-preview">
    <style>{driverCss.replace(/:root\s*\{/g,'.drv-preview {').replace(/body\s*\{/g,'.drv-preview {')+
      '.drv-preview{max-width:610px;margin:auto}.drv-preview button{width:100%}.drv-preview .drv-problem button{margin-top:6px}'}</style>
    <header className="drv-head"><div><p className="drv-shop">{data.shop.name}</p><h1>My deliveries</h1></div></header>
    <p className="drv-status" role="status">{status || 'Sample route · Assigned deliveries only'}</p>
    {total>0 && <p>Cash to hand in today · {window.TS_DEMO.money(total)}</p>}
    {!orders.length && <p>No deliveries assigned to you right now.</p>}
    <div className="drv-list">{orders.map(o=>{
      const ready=o.stage==='ready';
      const address=o.assigned===1?'12 Sample Lane':'4 Example Court';
      const msg=text=>report(o.no+' · '+text);
      return <article className="drv-card" key={o.no}>
        <div className="drv-card-head"><strong className="drv-id">{o.no}</strong><span className="drv-stage">{o.out?'On the way':ready?'Ready to collect from the kitchen':'Waiting for the kitchen'}</span></div>
        <strong className="drv-eta">{address}, {o.zone}</strong>
        <p>{o.who} · Stop {o.assigned}</p>
        <p className="drv-money">{o.paid==='Cash'?'Collect payment · '+window.TS_DEMO.money(o.total):'Paid'}</p>
        <div className="drv-links">
          <button className="drv-btn" onClick={()=>msg('Route preview to '+address+'. Maps stay closed in the demo.')}>Navigate</button>
          <button className="drv-btn" onClick={()=>msg('07700 900123 · Demo only. No call placed.')}>Call</button>
        </div>
        {ready&&<button className="drv-btn drv-primary" onClick={()=>{
          if(o.out){o.stage='done';msg('Delivered');}else{o.out=true;msg('On the way');}
        }}>{o.out?'Delivered':'On my way'}</button>}
        <details className="drv-problem"><summary>Report a problem</summary>
          {['No answer','Can’t find address','Refused'].map(t=><button key={t} className="drv-btn" onClick={()=>{o.issue='Driver · '+t;msg(t+' recorded in this preview.');}}>{t}</button>)}
        </details>
      </article>;
    })}</div>
  </div>;
}
export function Staff({data,role}){
  return <section className="staff-screen">
    {role==='driver'?<Deliveries data={data}/>:<div id="ttos-manager-root">
      <div className="tm-app" data-theme="dark"><h1>Kitchen tickets</h1><p>{data.shop.name} · The counter accepts new orders. Start cooking accepted tickets here.</p>
        <OrderDesk kitchen config={{ticketsOnly:true,ordersEndpoint:endpoint}} service={{}} money={()=>''}/>
      </div></div>}
  </section>;
}
