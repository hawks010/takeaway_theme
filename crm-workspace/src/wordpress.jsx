import {ReportDetail} from './wp-reports.jsx';
import {useAlerts} from './care-shared.jsx';
import {Team} from './wp-care.jsx';
import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Addons, useAddons } from './wp-addons.jsx';
import { Drivers } from './wp-drivers.jsx';
import { LogOut, Puzzle, PanelsTopLeft, CookingPot, Store, PanelLeft, ArrowUpRight, WandSparkles, ChevronRight, Truck, ShoppingBag, ChartColumn, Settings2, MessagesSquare, RefreshCw, X, ArrowRight, Bike, BookOpen, CalendarDays, ClipboardCheck, ClipboardList, FilePenLine, Globe, Menu as MenuIcon, Moon, Sprout, Sun, Users } from 'lucide-react';
import { OrderDesk } from './wp-desk.jsx';
import { Content } from './wp-content.jsx';
import { Customers } from './wp-customers.jsx';
import { Growth } from './wp-growth.jsx';
import { Menu } from './wp-menu.jsx';
import { Website } from './wp-website.jsx';
import { LaunchSetup } from './wp-launch.jsx';
import { Today } from './wp-today.jsx';
import { Commissioning } from './commissioning.jsx';
import { Wizard } from './wp-wizard.jsx';
import { managerRequest, useManagerRead } from './wp-request.js';
import './wordpress.css';
import './manager-shell.css';

function money(total, currency) {
  const amount = Number(total);
  if (total === '' || !Number.isFinite(amount)) return '-';
  try {
    return new Intl.NumberFormat('en-GB', { style: 'currency', currency }).format(amount);
  } catch {
    return '-';
  }
}

const guides = [
  ['Receive an order', 'Open the Order Desk before service. Check the order, requested time and payment method before accepting it. If a payment is pending, verify it before preparing the order.', 'ordersUrl', 'Open Order Desk'],
  ['Run the kitchen', 'Open Kitchen tickets on the kitchen screen. Mark orders preparing and ready when the team reaches those steps. Use out for delivery only when the order has left with a driver.', 'kitchenUrl', 'Open Kitchen tickets'],
  ['Rehearse before launch', 'In the test site, place a collection order and a delivery order. Have a second person run the kitchen screen. Test a declined payment and what the team does if the screen stops updating. Use test payment credentials and fictional details.', 'ordersUrl', 'Open Order Desk'],
];

function Training({ links }) {
  return (
    <section className="tm-panel" aria-labelledby="tm-training-title">
      <div className="tm-heading-row"><h2 id="tm-training-title">Training</h2></div>
      <div className="tm-guides">
        {guides.map(([title, copy, link, label]) => (
          <article key={title}>
            <h3>{title}</h3>
            <p>{copy}</p>
            <a className="tm-button" href={links[link]}>{label}<ArrowRight size={16} aria-hidden="true" /></a>
          </article>
        ))}
      </div>
    </section>
  );
}

function Overview({config, go}) {
  const [view,setView] = useState('Summary');
  const [attempt, retry] = useState(0);
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(true);
  useEffect(() => {
    const controller = new AbortController();
    let active = true;
    setBusy(true);
    setError('');
    managerRequest(config.overviewEndpoint, config.nonce, null, controller)
      .then(result => { if (active) setData(result); })
      .catch(err => { if (active) setError(navigator.onLine ? err.message : 'Offline. Reconnect to check your sales.'); })
      .finally(() => { if (active) setBusy(false); });
    return () => { active = false; controller.abort(); };
  }, [attempt, config]);
  const format = value => money(value, data.currency);
  const high = data && Math.max(1, ...data.week.map(d => d.gross));
  return <div className="tm-overview">
    <div className="tm-intro">
      <div><h2>Sales overview</h2><p role="status">{data ? data.service.date + ' · Checked ' + data.service.checked_at : busy ? 'Checking your shop…' : 'Shop overview unavailable'}</p></div>
      <div className="tm-actions">
        <button type="button" className="tm-button" onClick={() => retry(n => n + 1)} disabled={busy}><RefreshCw size={16}/>{busy ? 'Checking…' : 'Refresh'}</button>
        <button type="button" className="tm-button tm-primary" onClick={() => go('orders')}>Open orders <ArrowRight size={16}/></button>
      </div>
    </div>
    {error && <p className="tm-message" role="alert">{error} {data && 'Showing the previous figures.'} Use Refresh to retry.</p>}
    {!data && busy && <div className="tm-loading" aria-busy="true" />}
    {data && <div className="tm-chips tm-report-tabs" role="group" aria-label="Report views">
      {['Summary',...(config.closeUrl?['Cash-up']:[]),...(data.insights?['Dish margins','Service times']:[])].map(name=>
        <button key={name} aria-pressed={view===name} onClick={()=>setView(name)}>{name}</button>)}
    </div>}
    {data && view!=='Summary' && <ReportDetail key={view} config={config} view={view} attempt={attempt} format={format}/>}
    {data && view==='Summary' && <>
      <dl className="tm-metrics" aria-label="Paid website orders today">
        {[[ChartColumn,'Sales (excl. tips)',format(data.today.gross - (data.today.tips || 0))],[ChartColumn,'Tips',format(data.today.tips || 0)],[ShoppingBag,'Paid orders',data.today.orders],[ClipboardList,'Average order',format((data.today.gross - (data.today.tips || 0)) / Math.max(1, data.today.orders))]].map(([Icon,label,value]) =>
          <div key={label}><dt><Icon size={18}/>{label} today</dt><dd>{value}</dd></div>)}
      </dl>
      {data.insights && <section className="tm-widget"><div className="tm-widget-heading"><h2>Last 30 days</h2>{config.closeUrl && <a href={config.closeUrl}>Daily close CSV</a>}</div>
        <div className="tm-stat"><span>Order value after refunds</span><b>{format(data.insights.net)}</b></div>
        <div className="tm-stat"><span>Refunds against these orders</span><b>{format(data.insights.refunds)}</b></div>
        <div className="tm-stat"><span>Busiest hour</span><b>{data.insights.peak.hour==null?'No paid orders':String(data.insights.peak.hour).padStart(2,'0')+':00'}</b></div>
      </section>}
      {!data.insights && config.closeUrl && <a className="tm-button" href={config.closeUrl}>Daily close CSV</a>}
      <div className="tm-grid-home">
        <section className="tm-widget">
          <div className="tm-widget-heading"><h2>Web sales</h2><a href={config.todayReportsUrl}>Detailed reports <ArrowUpRight size={15}/></a></div>
          <p>Last 7 days · Before refunds, excluding tips</p>
          <strong className="tm-total">{format(data.week.reduce((sum, d) => sum + d.gross, 0))}</strong>
          {data.week.some(d => d.gross > 0) ?
            <ol className="tm-bars">{data.week.map(d => <li key={d.date} title={d.date + ' · ' + format(d.gross)}>
              <div><i style={{height:(100 * d.gross / high) + '%'}}/></div>
              <span>{d.label}</span><small>{format(d.gross)}</small></li>)}</ol> :
            <div className="tm-zero"><ChartColumn size={25}/><span>No paid web orders in the last seven days.</span></div>}
        </section>
        <section className="tm-widget">
          <div className="tm-widget-heading"><h2>Service</h2><button onClick={() => go('today')}>Manage <ChevronRight size={16}/></button></div>
          {Object.entries(data.service.services).map(([key, service]) => {
            const Icon = key === 'collection' ? Store : Truck;
            return <div className="tm-method" key={key}><div><Icon size={18}/><b>{key === 'collection' ? 'Collection' : 'Delivery'}</b>
              <span className="tm-tag" data-tone={service.state === 'open' ? 'ready' : 'preparing'}>{service.state}</span></div><p>{service.detail}</p></div>;
          })}
          <a className="tm-button" href={config.kitchenUrl}><CookingPot size={17}/> Kitchen tickets <ArrowUpRight size={16}/></a>
        </section>
        <section className="tm-widget">
          <div className="tm-widget-heading"><h2>Popular dishes</h2>{config.menuEndpoint && <button onClick={() => go('menu')}>Menu <ChevronRight size={16}/></button>}</div>
          <p>Net units after item refunds · Last 30 days</p>
          {data.top.length ? data.top.map((item,i)=><div className="tm-stat" key={i}><span>{item.name}</span><b>{item.qty}</b></div>) : <p className="tm-empty-dishes">Your best sellers will appear after the first paid orders.</p>}
        </section>
        <section className="tm-widget">
          <div className="tm-widget-heading"><h2>Customers</h2><button onClick={() => go('customers')}>Directory <ChevronRight size={16}/></button></div>
          <p>Last 30 days · Up to 500 profiles</p>
          <div className="tm-stat"><span>New customers</span><b>{data.new}</b></div>
          <div className="tm-stat"><span>Returning customers</span><b>{data.repeat}</b></div>
        </section>
        <section className="tm-widget">
          <h2>Payment split</h2><p>Paid web orders · Last 7 days, including tips</p>
          {Object.entries(data.payments || {}).map(([label,method])=><div className="tm-stat" key={label}><span>{label} · {method.orders}</span><b>{format(method.gross)}</b></div>)}
          <div className="tm-stat"><span>Recorded tax after refunds</span><b>{format(data.tax)}</b></div>
          {data.tips > 0 && <div className="tm-stat"><span>Tips for staff (not sales)</span><b>{format(data.tips)}</b></div>}
        </section>
      </div>
    </>}
  </div>;
}

function Marketing({config, go}) {
  const [attempt,retry]=useState(0);
  const result=useManagerRead(config.overviewEndpoint,config.nonce,attempt,'GET');
  const data=result?.data;
  return <div className="tm-overview">
    <div className="tm-intro"><div><h2>Customer offers</h2><p>Only customers who opted in are included. No messages are sent here.</p></div></div>
    {!result && <p role="status">Checking customers…</p>}
    {result?.error && <p className="tm-message" role="alert">{result.error} <button className="tm-button" onClick={()=>retry(n=>n+1)}>Retry</button></p>}
    {data && <dl className="tm-metrics">
      <div><dt>Opted in</dt><dd>{data.audience}</dd></div>
      <div><dt>New in 30 days</dt><dd>{data.new}</dd></div>
      <div><dt>Returning in 30 days</dt><dd>{data.repeat}</dd></div>
    </dl>}
    <section className="tm-widget"><h2>Marketing tools</h2>
      <p>Counts cover up to 500 customer profiles. Check permissions before contacting anyone.</p>
      <div className="tm-actions">
        {config.growthDrafts && <button className="tm-button tm-primary" onClick={()=>go('growth')}>Plan an offer</button>}
        {config.campaignUrl && <button className="tm-button" onClick={()=>go('customers')}>Customer tools and coupons</button>}
        <button className="tm-button" onClick={()=>go('audience')}>View opted-in customers</button>
      </div>
    </section>
  </div>;
}

function Manager({ config: initialConfig }) {
  const [config,setConfig] = useState(()=>({...initialConfig}));
  const alerts=useAlerts(config);
  const addons = useAddons(config.addonsEndpoint,config.nonce,setConfig);
  const primary = config.ticketsOnly ? [['kitchen','Kitchen tickets',CookingPot]] : [
    ['orders','Orders',ClipboardList],
    config.kds && ['kitchen','Kitchen display',CookingPot],
    config.menuEndpoint && ['menu','Menu',MenuIcon],
    config.customerDirectory && ['customers','Customers',Users],
    config.customerDirectory && ['customers/tickets','Tickets',MessagesSquare],
    config.overviewEndpoint && ['marketing','Marketing',Sprout],
    config.overviewEndpoint && ['overview','Reports',ChartColumn],
    config.contentEndpoint && ['content','Content',FilePenLine],
    config.addonsEndpoint && ['addons','Add-ons',Puzzle],
    ['settings','Settings',Settings2],
  ].filter(Boolean);
  const groups = config.ticketsOnly ? [] : [
    ['Shop', [
      config.team && ['team','Team & permissions',Users],
      ['today','Trading status & pause',CalendarDays],
      config.launchFulfilmentUrl && ['delivery','Delivery & collection',Truck,config.launchFulfilmentUrl],
      config.driversEndpoint && ['drivers','Driver operations',Bike],
      config.editUrl && ['edit','Edit shop details',Store,config.editUrl+'#shop-details'],
      config.websiteEndpoint && ['website','Branding & homepage',Globe],
      ['training','Help',BookOpen],
    ]],
    ['Ordering & notifications', [
      config.ordersUrl && config.operationsUrl && ['tickets','Order alerts & tickets',ClipboardList,config.ordersUrl],
      config.operationsUrl && ['checkout','Checkout & preorders',ShoppingBag,config.operationsUrl],
      config.paymentStatusUrl && ['payments','Payment status',ClipboardCheck,config.paymentStatusUrl],
      config.emailsUrl && ['emails','Order emails & log',MessagesSquare,config.emailsUrl],
    ]],
    ['Inkfire setup', [
      config.intakeUrl && ['intake','Client intake',FilePenLine,config.intakeUrl],
      config.setupEndpoint && ['setup','Guided setup',WandSparkles],
      config.launchpadUrl && ['manual','Shop setup',Settings2,config.launchpadUrl],
      config.builderUrl && ['builder','Layout builder',PanelsTopLeft,config.builderUrl],
      config.launchEndpoint && ['launch','Launch checks',ClipboardCheck],
      config.healthUrl && ['health','Setup health',Settings2,config.healthUrl],
      config.goLiveUrl && ['golive','Go live',ClipboardList,config.goLiveUrl],
      config.productionUrl && ['production','Production tools',Settings2,config.productionUrl],
    ]],
  ];
  const children = config.ticketsOnly ? [] : [
    config.growthDrafts && ['growth','Offer drafts',Sprout,'marketing'],
    config.customerDirectory && ['audience','Opted-in customers',Users,'marketing'],

  ].filter(Boolean);
  const internal = [...primary,...children,...groups.flatMap(([,items]) => items.filter(item => item && !item[3]))];
  const initial = () => internal.find(([id]) => location.hash === '#' + id)?.[0] || internal[0][0];
  const [view, setView] = useState(initial);
  const [dark, setDark] = useState(() => matchMedia('(prefers-color-scheme: dark)').matches);
  const dialog = React.useRef(null);
  const main = React.useRef(null);
  useEffect(() => {
    function update() { setView(initial()); main.current.focus(); window.scrollTo(0,0); }
    window.addEventListener('hashchange', update);
    return () => window.removeEventListener('hashchange', update);
  }, [config]);
  function go(id) {
    if (dialog.current.open) dialog.current.close();
    location.hash = id;
    setView(id);
    main.current.focus();
    window.scrollTo(0,0);
  }
  const title = internal.find(([id])=>id===view)?.[1];
  const selected = children.find(([id])=>id===view)?.[3] || (primary.some(([id])=>id===view) ? view : 'settings');
  const nav = <nav aria-label="Takeaway Manager">
    {primary.map(([id,label,Icon]) => <React.Fragment key={id}>
      {['orders','customers','addons'].includes(id) && <p>{({orders:'Service',customers:'Business',addons:'Shop'})[id]}</p>}
      <button type="button" aria-current={selected===id ? 'page' : undefined}
      onClick={()=>go(id)}><Icon size={18}/>{label}
        {id==='customers/tickets' && alerts?.counts?.Open>0 && <span className="care-count">{alerts.counts.Open} open</span>}
      </button></React.Fragment>)}
  </nav>;
  const logo = <div className="tm-brand">
    {config.logo ? <img src={config.logo} alt=""/> : <span><CookingPot size={25}/></span>}
    <b>{config.shop}</b><small>Takeaway OS</small>
  </div>;
  const [service,setService] = useState(undefined);
  useEffect(()=>{
    let controller;
    const load = () => {
      if (document.hidden) return;
      controller?.abort();
      const request = controller = new AbortController();
      managerRequest(config.todayEndpoint,config.nonce,null,request)
        .then(next=>{ if (request===controller) setService(next); })
        .catch(()=>{ if (request===controller) setService(null); });
    };
    if (view === 'today' || config.ticketsOnly) return;
    load();
    const timer = setInterval(load,60000);
    document.addEventListener('visibilitychange',load);
    return ()=>{clearInterval(timer);document.removeEventListener('visibilitychange',load);controller?.abort();controller=null;};
  },[config.todayEndpoint,config.nonce,view]);
  const states = Object.values(service?.services || {}).map(s=>s.state);
  const trading = service === undefined ? 'Checking…' : !service ? 'Status unavailable' : service.paused ? 'Paused' : states.includes('open') ? 'Taking orders' : states.includes('preorder') ? 'Preorders' : 'Closed';
  const settings = <div className="tm-tools-grid">
    {groups.map(([name,items])=>items.some(Boolean) && <section className="tm-widget" key={name}>
      <h2>{name}</h2>
      {items.filter(Boolean).map(([id,label,Icon,url])=>url ?
        <a key={id} href={url}><Icon size={18}/>{label}<ArrowUpRight size={16}/></a> :
        <button key={id} onClick={()=>go(id)}><Icon size={18}/>{label}<ChevronRight size={16}/></button>)}
    </section>)}
  </div>;
  return (
    <div className="tm-app" style={{'--shop': config.brand || '#253f33'}} data-theme={dark ? 'dark' : 'light'}>
       {view!=='kitchen' && <aside className="tm-side">{logo}{nav}</aside>}
      <dialog className="tm-side tm-drawer" ref={dialog} aria-label="Navigation" onClick={e=>{if(e.target===dialog.current)dialog.current.close();}}>
        <div className="tm-brand-row">{logo}<button className="tm-button" aria-label="Close navigation" onClick={()=>dialog.current.close()}><X size={19}/></button></div>{nav}
      </dialog>
      <div className="tm-workspace" data-kitchen={view==='kitchen'}>
        <header className="tm-top">
          <button className="tm-button tm-open" aria-label="Open navigation" aria-haspopup="dialog" onClick={()=>dialog.current.showModal()}><PanelLeft size={18}/></button>
          <div className="tm-page-title"><h1>{title}</h1><span>{[config.shop,config.town].filter(Boolean).join(' · ')}</span></div>
          {!config.ticketsOnly&&<button className="tm-trading" data-open={trading==='Taking orders'} onClick={()=>go('today')}>{trading}</button>}
          {config.driverPage
            ? <a href={config.driverPage} className="tm-visit" title="My deliveries" aria-label="My deliveries"><Bike size={17}/><span>My deliveries</span></a>
            : <a href={config.storefrontUrl} className="tm-visit" title="Back to website" aria-label="Back to website"><Globe size={17}/><span>Back to website</span></a>}
          <button className="tm-button" title="Dark mode" aria-label="Dark mode" aria-pressed={dark} onClick={() => setDark(!dark)}>
            {dark ? <Sun size={17}/> : <Moon size={17}/>}
          </button>
          <a href={config.classicUrl||config.logoutUrl} className="tm-button" aria-label={config.classicUrl?'Exit to WordPress':'Sign out'} title={config.classicUrl?'Exit to WordPress':'Sign out'}><LogOut size={17}/><span>{config.classicUrl?'Exit':'Sign out'}</span></a>
        </header>
        {view!=='kitchen'&&<div className="care-notices" role="status" aria-live="polite">
          {alerts?.waiting>0&&view!=='orders'&&<button onClick={()=>go('orders')}>{alerts.waiting} new {alerts.waiting===1?'order':'orders'} awaiting review →</button>}
          {alerts?.counts?.Open>0&&view!=='customers/tickets'&&<button onClick={()=>go('customers/tickets')}>{alerts.counts.Open} open {alerts.counts.Open===1?'ticket':'tickets'} →</button>}
        </div>}
        <div className="tm-main" role="region" ref={main} tabIndex={-1} aria-label={internal.find(([id])=>id===view)?.[1]}>
          {view === 'team' && config.team && <Team config={config} go={go}/>}
          {view === 'settings' && settings}
          {view === 'addons' && <Addons config={config} addons={addons}/>}
          {view === 'marketing' && <Marketing config={config} go={go}/>}
          {selected==='marketing' && view!=='marketing' && <button className="tm-button tm-back" onClick={()=>go('marketing')}>← Marketing</button>}
          {view === 'audience' && <Customers config={config} money={money} counts={alerts?.counts} initialSegment="marketing"/>}
          {view === 'kitchen' && <OrderDesk kitchen service={service} config={config} money={money}/>}
          {selected === 'settings' && view !== 'settings' && <button className="tm-button tm-back" onClick={()=>go('settings')}>← Settings</button>}
          {view === 'overview' && <Overview config={config} go={go}/>}
          {view === 'setup' && config.setupEndpoint && <Wizard config={config}/>}
          {view === 'orders' && <OrderDesk service={service} config={config} money={money} onServiceChange={setService} />}
          {view === 'content' && <Content config={config} />}
          {view === 'today' && <Today config={config} onServiceChange={setService} />}
          {(view === 'customers'||view==='customers/tickets') && <>
            <Customers config={config} money={money} go={go} counts={alerts?.counts} tickets={view==='customers/tickets'} onOffer={config.growthDrafts ? ()=>go('growth') : undefined} />
          </>}
          {view === 'menu' && <Menu config={config} money={money} />}
          {view === 'website' && <Website config={config.editUrl?{...config,websiteBrandingUrl:config.editUrl,websiteContentUrl:config.editUrl}:config} />}
          {view === 'launch' && <>{config.commissionEndpoint && <Commissioning config={config}/>}<LaunchSetup config={config} /></>}
          {view === 'growth' && <Growth config={config} money={money} />}
          {view === 'training' && <Training links={config} />}
          {view === 'drivers' && config.driversEndpoint && <Drivers config={config} go={go} />}
        </div>
      </div>
    </div>
  );
}

const root = document.getElementById('ttos-manager-root');
if (root) createRoot(root).render(<Manager config={root.dataset} />);
