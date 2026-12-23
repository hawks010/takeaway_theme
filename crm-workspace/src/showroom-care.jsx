import React,{useState} from 'react';
import {createRoot} from 'react-dom/client';
import {Customers} from './wp-customers.jsx';
import {Preferences,Visits,Inbox,useAlerts} from './care-shared.jsx';
import {Team} from './wp-care.jsx';
import {Staff,staffRequest,staffStyles} from './showroom-staff.jsx';
import base from './wordpress.css?inline';
import shell from './manager-shell.css?inline';
import care from './care.css?inline';

const shops=new Map();
const now=()=>Math.round(Date.now()/1000);
const demo=()=>window.TS_DEMO;
function store(){
  const key=demo().preset();
  if(!shops.has(key)){
    const alex={email:'alex@example.test',name:'Alex Taylor'};
    shops.set(key,{alex,people:[],offers:[],campaigns:[],alcohol:key==='pub',tickets:[
      {...alex,id:1,topic:'Collection time',linked:true,status:'Open',revision:1,
        messages:[{by:'Customer',text:'Can I collect at six instead?',time:now()}]}
    ]});
  }
  return shops.get(key);
}
export function contact(linked,text){
  const s=store();
  s.tickets.unshift({...(linked?s.alex:{name:'Sample guest',email:'guest@example.test'}),id:s.tickets.length+1,
    topic:'Website enquiry',linked,status:'Open',revision:1,messages:[{by:'Customer',text:text.slice(0,4000),time:now()}]});
}
function setup(s,data){
  if(data)s.owner=data;
  if(!s.people.length || (data&&s.people.length===1)){
    const first=s.people[0];
    s.people=(data?.customers||[{}]).map((c,i)=>{
      if(i===0&&first)return first;
      const who=i?{name:c.name,email:c.email.replace('@','+'+i+'@')}:s.alex;
      return {...who,phone:'07700 900'+(123+i),postcode:'LS1 2AB',orders:i?c.orders:2,currency:'GBP',
        paid_spend:i?c.spend/100:demo().orders().reduce((a,o)=>a+o.total/100,0),marketing:i?c.offers:true,
        segment:['regular','new','vip','dormant'][i%4],points:i?c.points:window.TS_APP.state.points[demo().preset()],
        note:{text:'',audit:[],revision:0},last_order:i?c.last+' days ago':'27 November',
        preferences:{allergies:i?'':'Sesame',dob:'',version:1},canEdit:true,linked:true,
        addresses:[(12+i)+' Sample Lane, LS1 2AB'],methods:['Visa •••• 4242'],bookings:i?[]:[{slot:'Friday · 18:30',status:'Confirmed',party:3}]};
    });
  }
}
function orders(s,p){
  const isAlex=p===s.people[0];
  const live=[],history=[];
  const add=(o,active)=>{
    const summary=o.lines.map(l=>l.qty+' × '+(l.name||demo().shop().items.find(d=>d.id===l.id)?.name||'Dish')).join(', ');
    (active?live:history).push({id:o.no,number:o.no,date:o.date||'Today',method:o.mode,stage:o.stage||o.status,woo_status:o.stage||o.status,
      total:o.total/100,currency:'GBP',summary,payment:o.paid||o.payment||'Card',pay:'Paid'});
  };
  if(isAlex) demo().orders().filter(o=>o.date!=='Today').forEach(o=>add(o,false));
  for(const o of s.owner?.orders||[]) if(o.who===p.name||(isAlex&&o.who==='You (test order)'))add(o,o.stage!=='done');
  return {live,history,more:false};
}
function handle(endpoint,b){
  const s=store(),staff=endpoint!=='account';
  const p=s.people.find(c=>c.email===(staff?b.email:s.alex.email));
  const match=(v,q)=>v.toLowerCase().replaceAll(' ','').includes(q.toLowerCase().replaceAll(' ',''));
  if(endpoint==='directory'){
    const customers=s.people.filter(c=>{
      const list=orders(s,c);
      return (b.segment==='all'||(b.segment==='marketing'?c.marketing:c.segment===b.segment)) &&
        match([c.name,c.email,c.phone,c.postcode,c.tags,...list.live.concat(list.history).map(o=>'#'+o.number)].join(' '),b.search);
    });
    return {customers,total:customers.length,page:1};
  }
  if(endpoint==='note'){
    p.note.text=b.note;
    p.note.audit.push({time:now(),revision:++p.note.revision,actor_name:'Demo owner',source:'manager'});
    return {note:p.note};
  }
  if(endpoint==='detail')return {customer:p,note:p.note};
  switch(b.action){
    case 'contact':
      if(p.marketing!==!!b.marketing&&!b.confirmed)throw Error('Confirm the change first.');
      p.marketing=!!b.marketing;p.tags=b.tags;return {};
    case 'promotion':
      if(b.promotion_id)s.offers.find(o=>o.id===b.promotion_id).paused=b.pause;
      else s.offers.push({...b,id:s.offers.length+1,window:b.start+' – '+b.end});
      return {};
    case 'tools':return {offers:s.offers,zone:'Europe/London',settings:true,alcohol:s.alcohol,campaigns:s.campaigns};
    case 'alcohol':s.alcohol=b.enabled;return {};
    case 'profile':return {...p,preferences:{...p.preferences,alcohol:s.alcohol}};
    case 'orders':return orders(s,p);
    case 'preferences':
      if(b.allergies&&!b.consent)throw Error('Confirm permission to save allergy details.');
      return p.preferences={allergies:b.allergies,dob:b.dob,alcohol:s.alcohol,version:p.preferences.version+1};
    case 'points':
      if(p.points+Number(b.amount)<0)throw Error('Check the available points.');
      p.points+=Number(b.amount);
      p.ledger=[{date:'Today',note:b.reason,points:b.amount},...p.ledger||[]];
      if(p===s.people[0])window.TS_APP.state.points[demo().preset()]=p.points;
      return {points:p.points};
    case 'coupon':case 'campaign':{
      const code='SAMPLE'+(s.coupons=(s.coupons||0)+1);
      if(b.action==='campaign')s.campaigns.unshift({name:b.name,code,email_count:s.people.filter(c=>c.marketing&&(b.segment==='marketing'||c.segment===b.segment)).length});
      return {code};
    }
    case 'alerts':return {counts:Object.fromEntries(['Open','Answered','Closed'].map(status=>[status,s.tickets.filter(t=>t.status===status).length]))};
    case 'log_call':{
      if(!staff)throw Error('Staff only.');
      const id=s.tickets.length+1;
      s.tickets.unshift({email:b.email,name:p?.name||'Guest',linked:!!p&&b.attach,id,topic:b.topic,status:'Open',revision:1,
        messages:[{by:'Shop · phone enquiry',text:b.text,time:now()}]});
      return {id};
    }
    case 'tickets':return {tickets:s.tickets.filter(t=>(staff?(!b.email||t.email===b.email):t.linked&&t.email===s.alex.email)&&
      (!b.status||b.status===t.status)&&match([t.name,t.email,t.topic,'#'+t.id].join(' '),b.search||''))};
    case 'reply':{
      const t=s.tickets.find(t=>t.id===b.id);
      t.status=b.status||(staff?'Answered':'Open');
      if(b.text)t.messages.push({by:staff?'Shop':'Customer',text:b.text,time:now()});
      t.revision++;return {};
    }
    default:throw Error('Unavailable in the preview.');
  }
}
export async function request(endpoint,options){
  if(options.body instanceof FormData)throw Error('Preview only. No file was read or uploaded.');
  const body=JSON.parse(options.body||'{}');
  const result=endpoint==='team'||endpoint.startsWith('https://preview.invalid/tickets')
    ?staffRequest(store(),endpoint,body):handle(endpoint,body);
  return {ok:true,json:async()=>structuredClone(result)};
}
const money=v=>'£'+Number(v).toFixed(2);
const config={care:'staff',customerDirectory:'directory',customersEndpoint:'detail',customerNote:'note',segments:true,campaignUrl:true,exportCustomers:'#'};
function Account({person,alcohol}){
  const cfg={care:'account',contact:'#/contact'};
  return <div id="ttos-care" className="care-grid"><Inbox config={cfg}/>
    <Preferences config={cfg} profile={{...person,preferences:{...person.preferences,alcohol}}}/>
    <Visits items={person.bookings}/></div>;
}
function Service({data}){
  const s=store();
  const [tab,select]=useState('Tickets');
  const [active,set]=useState(s.actions||{});
  const actions={
    Tickets:['Kitchen display · Screen only',data.orders.filter(o=>!o.held && o.stage!=='done' && !(o.stage==='new' && o.paid==='Cash')).length+' open orders · Confirm allergy notes before preparation.','Simulate a printer outage','Tickets stay on screen. Retry the original ticket when the printer reconnects.'],
    Counter:['Counter orders & shift close','Cash and card totals, cash drawer and signed differences.','Count the sample drawer','Expected £120 · Counted £120 · Difference £0'],
    Capacity:['Kitchen capacity & order watch','Check delayed orders and limit the next collection slot.','Pause the next slot','18:00 paused · 18:15 available'],
    Stock:['Stock & timed menu pauses',data.shop.items[0]?.name||'First dish','Pause for 15 minutes','Paused in this example'],
    Tables:['Table ordering & reservations','Table 4 · Party of 3 · Friday 18:30','Check in','Table 4 · Seated'],
    Locations:['Branches & delivery','Central · Local delivery zones and driver assignments','Preview second branch','Riverside · Collection only'],
    Ingredients:['Shared ingredients','Two dishes use the last portion of a shared ingredient.','Reserve the last portion','Both dishes paused until more stock is available.'],
    Truck:['Food truck','Friday · Market Square · 17:00–21:00','Preview next stop','Saturday · Riverside · 12:00–16:00'],
    Feedback:['Driver feedback','Delivered orders can receive one rating each.','View example','4 out of 5 · Friendly handover'],
    Terminal:['Stripe Terminal','Simulated card payment · £18.50','Simulate disconnection','Waiting for payment confirmation. Kitchen ticket held.'],
    Square:['Square','Sample till order · No till connected','Replay handoff','Existing till order found. No duplicate created.'],
    Xero:['Xero','Example accounting draft · £24 sale','Preview partial refund','£6 credit · £18 net before fees'],
    Courier:['Uber Direct','Example delivery quote · £4.50','Simulate expired quote','Get a fresh quote before dispatch. No driver booked.'],
    Connections:['Printer, SMS & POS','A real shop needs printer, messaging and till credentials.','Show sample handoff','Demo order · One delivery ID for retries · No external connection']
  };
  const [title,desc,start,done]=actions[tab];
  return <section className="tm-panel"><h2>Service examples</h2><div className="care-tabs">{Object.keys(actions).map(k=>
    <button className="tm-button" aria-pressed={tab===k} key={k} onClick={()=>select(k)}>{k}</button>)}</div>
    <div className="care-body"><h3>{title}</h3><p>{desc}</p><button className="tm-button" onClick={()=>set(s.actions={...active,[tab]:!active[tab]})}>{active[tab]?'Reset example':start}</button>
      <p role="status">{active[tab]?done:''}</p></div></section>;
}
export function mount(host,data,role){
  if(!host)return;
  const s=store();
  setup(s,data);
  const shadow=host.attachShadow({mode:'open'});
  shadow.innerHTML='<style>'+base+shell+care+staffStyles+
    ':host{display:block;min-width:0;line-height:1.5;font:16px/1.5 system-ui}*{box-sizing:border-box}#ttos-manager-root .tm-app{min-height:0}#ttos-manager-root .tm-panel{margin:0}#ttos-care{--tm-base:var(--surface,#fff);--tm-ink:var(--ink,#18181b)}.sample{margin:0 0 12px;font-size:14px}button,textarea,input,select{font:inherit;max-width:100%}button,summary{cursor:pointer}</style><div id="mount"></div>';
  const upload=shadow.querySelector('#mount');
  // A public preview should never invite a real customer file into the browser.
  const lockFiles=()=>upload.querySelectorAll('input[type=file]').forEach(field=>{
    field.disabled=true;
    field.form.querySelector('button').disabled=true;
    field.closest('label').firstChild.textContent='Import disabled in the public preview';
  });
  const observer=new MutationObserver(lockFiles);
  observer.observe(upload,{childList:true,subtree:true});
  shadow.addEventListener('click',e=>{
    const link=e.target.closest('a');
    if(!link||link.getAttribute('href')==='#/contact')return;
    e.preventDefault();
    if(link.getAttribute('href')==='#'){
      const csv='name,email\n'+s.people.map(c=>c.name+','+c.email).join('\n');
      const a=document.createElement('a');
      a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));
      a.download='sample-customers.csv';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),5000);
    }
  });
  const root=createRoot(shadow.getElementById('mount'));
  root.render(role?<Staff role={role} data={data}/>:<><p className="sample">Preview only. Use fictional details. Changes reset on reload.</p>
    {data?<div id="ttos-manager-root"><div className="tm-app" data-theme="light" style={{'--shop':'var(--ow-brand,#096c60)','--tm-solid':'color-mix(in srgb,var(--shop) 36%,#121217)'}}>{['customers','tickets'].includes(data.tab)?<DemoCustomers tickets={data.tab==='tickets'} go={path=>document.querySelector(path==='customers/tickets'?'#ownerView [data-tab=tickets]':'#ownerView [data-tab=customers]')?.click()} config={config} money={money}/>:data.tab==='team'?<Team config={{team:'team'}}/>:<Service data={data}/>}</div></div>
    :<Account person={s.people[0]} alcohol={s.alcohol}/>}</>);
  return ()=>{observer.disconnect();root.unmount();};
}

function DemoCustomers(props){
  const alerts=useAlerts(props.config);
  return <Customers {...props} counts={alerts?.counts}/>;
}
