import { VatAndSetupSettings } from './wp-vat-registration.jsx';
import { CommunicationsPanel } from './wp-communications.jsx';
import { MenuSuggestions,TipPolicy } from './wp-menu-suggestions.jsx';
import { LegacyReconciliation } from './wp-legacy-reconciliation.jsx';
import { OperationalHealth, MigrationBenefits, ManagerErrorBoundary } from './wp-operational-health.jsx';
import {useAlerts} from './care-shared.jsx';
import { schedulePolling } from './polling.js';
import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Addons, useAddons } from './wp-addons.jsx';
import { Drivers } from './wp-drivers.jsx';
import { LogOut, Puzzle, PanelsTopLeft, CookingPot, Store, PanelLeft, ArrowUpRight, WandSparkles, ChevronRight, Truck, ShoppingBag, ChartColumn, Settings2, MessagesSquare, RefreshCw, X, ArrowRight, Bike, BookOpen, CalendarDays, ClipboardCheck, ClipboardList, FilePenLine, Globe, Menu as MenuIcon, Moon, Sprout, Sun, Users } from 'lucide-react';
import { OrderDesk } from './wp-desk.jsx';
import { Content } from './wp-content.jsx';
import { Customers } from './wp-customers.jsx';
import { Growth } from './wp-growth.jsx';
import { ReferralProgram } from './wp-referrals.jsx';
import { RewardProgram } from './wp-reward-program.jsx';
import { LegacyArchivePanel } from './wp-legacy-archive.jsx';
import { Menu } from './wp-menu.jsx';
import { Website } from './wp-website.jsx';
import { LaunchSetup } from './wp-launch.jsx';
import { Today } from './wp-today.jsx';
import { Wizard } from './wp-wizard.jsx';
import { managerRequest, useManagerRead } from './wp-request.js';
import { Notifications,DishCosts } from './wp-core-notifications.jsx';
import { Team } from './wp-core-team.jsx';
import { Team as LegacyTeam } from './wp-care.jsx';
import {ReportDetail} from './wp-reports.jsx';
import {Commissioning} from './commissioning.jsx';
import { Locations,LocationSwitcher } from './wp-locations.jsx';
import { CoreWebsite } from './wp-core-website.jsx';
import { SquareMirror } from './wp-square.jsx';
import { DirectPilot } from './wp-direct.jsx';
import { coreManagerViews } from './core-manager.js';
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
  const [attempt, retry] = useState(0);
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(true);
  useEffect(() => {
    const controller = new AbortController();
    let active = true;
    setBusy(true);
    setError('');
    managerRequest(config.overviewEndpoint, config.nonce, null, controller, config.engine === 'core' ? 25000 : 10000)
      .then(result => { if (active) setData(result); })
      .catch(err => { if (active) setError(navigator.onLine ? (err.name === 'AbortError' ? 'The request was interrupted.' : err.message) : 'Offline. Reconnect to check your sales.'); })
      .finally(() => { if (active) setBusy(false); });
    return () => { active = false; controller.abort(); };
  }, [attempt, config]);
  const format = value => money(value, data.currency);
  const native=config.engine==='core';
  const [reportView,setReportView]=useState('Summary');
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
    {!native && data && <div className="tm-chips tm-report-tabs" role="group" aria-label="Report views">{['Summary',...(config.closeUrl?['Cash-up']:[]),...(data.insights?['Dish margins','Service times']:[])].map(name=><button className="tm-button" key={name} aria-pressed={reportView===name} onClick={()=>setReportView(name)}>{name}</button>)}</div>}
    {!native && data && reportView!=='Summary' && <ReportDetail key={reportView} config={config} view={reportView} attempt={attempt} format={format}/>}
    {data && (native||reportView==='Summary') && <>
      <dl className="tm-metrics" aria-label="Paid website orders today">
        {[[ChartColumn,'Sales (excl. tips)',format(data.today.gross - (data.today.tips || 0))],[ChartColumn,native?'Refunds':'Tips',format(native?data.today.refunds:data.today.tips || 0)],[ShoppingBag,'Paid orders',data.today.orders],[ClipboardList,'Average order',format((data.today.gross - (data.today.tips || 0)) / Math.max(1, data.today.orders))]].map(([Icon,label,value]) =>
          <div key={label}><dt><Icon size={18}/>{label} today</dt><dd>{value}</dd></div>)}
      </dl>
      {native&&config.dishCosts&&<button className="tm-button" onClick={()=>go('dish-costs')}>Dish costs</button>}
      {data.insights && <section className="tm-widget"><div className="tm-widget-heading"><h2>Last 30 days</h2>{config.closeUrl && <a href={config.closeUrl}>Daily close CSV</a>}</div>
        <div className="tm-stat"><span>{native?'Net collected after refunds':'Takings after refunds'}</span><b>{format(data.insights.net)}</b></div>
        <div className="tm-stat"><span>{native?'Refunds recorded in this period':'Refunds'}</span><b>{format(data.insights.refunds)}</b></div>
        <div className="tm-stat"><span>Busiest hour</span><b>{native&&data.insights.peak.complete===false?'Unavailable for this period':data.insights.peak.hour==null?'No paid orders':String(data.insights.peak.hour).padStart(2,'0')+':00'}</b></div>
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
          <div className="tm-widget-heading"><h2>Service</h2>{(!native||config.coreManagement==='1')&&<button onClick={() => go(native?'settings':'today')}>Manage <ChevronRight size={16}/></button>}</div>
          {Object.entries(data.service.services).map(([key, service]) => {
            const Icon = key === 'collection' ? Store : Truck;
            return <div className="tm-method" key={key}><div><Icon size={18}/><b>{key === 'collection' ? 'Collection' : 'Delivery'}</b>
              <span className="tm-tag" data-tone={service.state === 'open' ? 'ready' : 'preparing'}>{service.state}</span></div><p>{service.detail}</p></div>;
          })}
          <a className="tm-button" href={config.kitchenUrl}><CookingPot size={17}/> Kitchen tickets <ArrowUpRight size={16}/></a>
        </section>
        <section className="tm-widget">
          <div className="tm-widget-heading"><h2>Popular dishes</h2>{(config.menuEndpoint||native&&config.coreManagement==='1') && <button onClick={() => go('menu')}>Menu <ChevronRight size={16}/></button>}</div>
          <p>{native?'Units sold before refunds · Last 30 days':'Items sold in the last 30 days'}</p>
          {data.top===null ? <p className="tm-empty-dishes">Item totals require a more detailed report for this period.</p> : data.top.length ? data.top.map((item,i)=><div className="tm-stat" key={i}><span>{item.name}</span><b>{item.qty}</b></div>) : <p className="tm-empty-dishes">Your best sellers will appear after the first paid orders.</p>}
        </section>
        <section className="tm-widget">
          <div className="tm-widget-heading"><h2>Customers</h2>{(!native||config.coreManagement==='1')&&<button onClick={() => go('customers')}>Directory <ChevronRight size={16}/></button>}</div>
          <p>{native?'Last 30 days · Account-linked paid orders':'Last 30 days · Up to 500 profiles'}</p>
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
    {native&&config.legacyOrders&&<LegacyArchivePanel config={config}/>}
  </div>;
}

function Marketing({config, go}) {
  const [attempt,retry]=useState(0);
  const result=useManagerRead(config.overviewEndpoint,config.nonce,attempt,'GET',config.engine==='core'?25000:10000);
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
      <p>{config.engine==='core'?'Audience counts use current recorded preferences. Issue account discounts from a customer profile or plan an offer for a group.':'Counts cover up to 500 customer profiles. Check permissions before contacting anyone.'}</p>
      <div className="tm-actions">
        {config.growthDrafts && <button className="tm-button tm-primary" onClick={()=>go('growth')}>Plan an offer</button>}
        {config.campaignUrl && <a className="tm-button" href={config.campaignUrl}>Campaign coupons</a>}
        <button className="tm-button" onClick={()=>go('audience')}>View opted-in customers</button>
      </div>
    </section>
    {config.engine==='core'&&config.rewardProgram&&<RewardProgram config={config} onCustomers={()=>go('customers')}/>}
    {config.engine==='core'&&config.referrals&&<ReferralProgram config={config} money={money}/>}
  </div>;
}

function Manager({ config: initialConfig }) {
  const [config,setConfig]=useState(()=>({...initialConfig}));
  const coreMode = config.engine === 'core';
  const coreIcons = {orders:ClipboardList,kitchen:CookingPot,'truck-status':Truck,menu:MenuIcon,overview:ChartColumn,customers:Users,'customers/tickets':MessagesSquare,marketing:Sprout,notifications:MessagesSquare,addons:Puzzle,content:FilePenLine,settings:Settings2};
  const [truckEnabled,setTruckEnabled]=useState(config.coreTruck==='1');
  const addons=useAddons(config.addonsEndpoint,config.nonce,setConfig,coreMode,setTruckEnabled);
  const corePrimary = coreManagerViews({...config,coreTruck:truckEnabled?'1':''}).map(([id,label]) => [id,label,coreIcons[id]]);
  const primary = coreMode ? corePrimary : config.ticketsOnly ? [['kitchen','Kitchen tickets',CookingPot]] : [
    ['orders','Orders',ClipboardList],
    config.kds && ['kitchen','Kitchen display',CookingPot],
    config.menuEndpoint && ['menu','Menu',MenuIcon],
    config.customerDirectory && ['customers','Customers',Users],
    config.customerDirectory && config.care && ['customers/tickets','Tickets',MessagesSquare],
    config.overviewEndpoint && ['marketing','Marketing',Sprout],
    config.overviewEndpoint && ['overview','Reports',ChartColumn],
    config.contentEndpoint && ['content','Content',FilePenLine],
    config.addonsEndpoint && ['addons','Add-ons',Puzzle],
    ['settings','Settings',Settings2],
  ].filter(Boolean);
  const groups = coreMode || config.ticketsOnly ? [] : [
    ['Shop', [
      config.team && ['team','Team & permissions',Users],
      ['today','Trading status & pause',CalendarDays],
      config.launchFulfilmentUrl && ['delivery','Delivery & collection',Truck,config.launchFulfilmentUrl],
      config.driversEndpoint && ['drivers','Drivers',Bike],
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
  const children = coreMode ? [...(config.communicationsSettings?[['communications','Communications',MessagesSquare,'settings']]:[]),...(config.menuSuggestions?[['menu-suggestions','Menu suggestions',MenuIcon,'menu']]:[]),...(config.gratuities?[['gratuities','Voluntary tips',Settings2,'settings']]:[]),['printer','Print queue',ClipboardList,'kitchen'],...(config.corePayments==='1' ? [['finance','Finance',ChartColumn,'overview'],['recovery','Payment recovery',ClipboardList,'orders'],['cash','Counter & cash shifts',ShoppingBag,'orders'],...(config.squareEndpoint?[['square','Square sandbox',ShoppingBag,'orders']]:[])] : []),...(config.coreManagement==='1'?[['ingredients','Ingredients and recipes',MenuIcon,'menu'],['deals','Meal deals',MenuIcon,'menu'],['reviews','Menu reviews',MessagesSquare,'marketing'],['faqs','FAQ assistant',MessagesSquare,'settings'],['truck','Food truck stops',Settings2,'settings'],['reservations','Table bookings',ClipboardList,'settings'],...(config.directEndpoint?[['direct','Uber Direct sandbox',Truck,'orders']]:[])]:[]),...(config.migrationBenefits?[['migration-benefits','WooCommerce migration',Settings2,'settings']]:[]),...(config.operationalHealth?[['operational-health','Operational health',Settings2,'settings']]:[]),...(config.team?[['team','Team & permissions',Users,'settings']]:[]),...(config.coreInkfire==='1'?[['commissioning','Commissioning',Settings2,'settings'],...(config.locationEndpoint?[['locations','Locations',Store,'settings']]:[])]:[]),...(config.growthDrafts?[['growth','Offer drafts',Sprout,'marketing'],['audience','Opted-in customers',Users,'marketing']]:[]),...(config.dishCosts?[['dish-costs','Dish costs',ChartColumn,'overview']]:[])] : config.ticketsOnly ? [] : [
    config.growthDrafts && ['growth','Offer drafts',Sprout,'marketing'],
    config.customerDirectory && ['audience','Opted-in customers',Users,'marketing'],
  ].filter(Boolean);
  const internal = [...primary,...children,...groups.flatMap(([,items]) => items.filter(item => item && !item[3]))];
  const initial = () => internal.find(([id]) => location.hash === '#' + id)?.[0] || internal[0][0];
  const [view, setView] = useState(initial);
  const alerts=useAlerts(config,!coreMode||view!=='kitchen');
  useEffect(() => {
    if (!coreMode) return;
    const selectedView=initial();
    if (location.hash !== '#' + selectedView) history.replaceState(null,'','#'+selectedView);
  }, [coreMode, view]);
  const [dark, setDark] = useState(() => {
    try {
      const theme = localStorage.getItem('ttos-manager-theme');
      if (theme === 'light' || theme === 'dark') return theme === 'dark';
    } catch { /* Storage may be disabled. */ }
    return matchMedia('(prefers-color-scheme: dark)').matches;
  });
  function toggleTheme() {
    const next = !dark;
    setDark(next);
    try { localStorage.setItem('ttos-manager-theme', next ? 'dark' : 'light'); } catch { /* The current page still switches. */ }
  }
  const dialog = React.useRef(null);
  const main = React.useRef(null);
  useEffect(() => {
    function update() { setView(initial()); main.current.focus(); window.scrollTo(0,0); }
    window.addEventListener('hashchange', update);
    return () => window.removeEventListener('hashchange', update);
  }, [config,truckEnabled]);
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
      {(coreMode ? ['orders',config.coreManagement==='1'?'customers':'overview','settings'] : ['orders','customers','addons']).includes(id) && <p>{({orders:'Service',customers:'Business',overview:'Business',addons:'Shop',settings:'Shop'})[id]}</p>}
      <button type="button" aria-current={selected===id ? 'page' : undefined}
      onClick={()=>go(id)}><Icon size={18}/>{label}</button></React.Fragment>)}
  </nav>;
  const logo = <div className="tm-brand">
    {config.logo ? <img src={config.logo} alt=""/> : <span><CookingPot size={25}/></span>}
    <b>{config.shop}</b><small>Takeaway OS</small>
  </div>;
  const [service,setService] = useState(undefined);
  useEffect(()=>{
    let controller;
    const load = () => {
      if (document.hidden || controller) return;
      const request = controller = new AbortController();
      managerRequest(config.todayEndpoint,config.nonce,null,request)
        .then(next=>{ if (request===controller) setService(next); })
        .catch(()=>{ if (request===controller) setService(null); })
        .finally(()=>{ if (request===controller) controller=null; });
    };
    if (coreMode || view === 'today' || config.ticketsOnly) return;
    const stop=schedulePolling(config.todayEndpoint,60000,load);
    return ()=>{stop();controller?.abort();controller=null;};
  },[config,view]);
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
    <div className="tm-app" data-engine={coreMode?'core':'woo'} style={{'--shop': config.brand || '#253f33'}} data-theme={dark ? 'dark' : 'light'}>
       {view!=='kitchen' && <aside className="tm-side">{logo}{nav}</aside>}
      <dialog className="tm-side tm-drawer" ref={dialog} aria-label="Navigation" onClick={e=>{if(e.target===dialog.current)dialog.current.close();}}>
        <div className="tm-brand-row">{logo}<button className="tm-button" aria-label="Close navigation" onClick={()=>dialog.current.close()}><X size={19}/></button></div>{nav}
      </dialog>
      <div className="tm-workspace" data-kitchen={view==='kitchen'}>
        <header className="tm-top">
          <button className="tm-button tm-open" aria-label="Open navigation" aria-haspopup="dialog" onClick={()=>dialog.current.showModal()}><PanelLeft size={18}/></button>
          <div className="tm-page-title"><h1>{title}</h1><span>{[config.shop,config.town].filter(Boolean).join(' · ')}</span></div>
          {coreMode&&<LocationSwitcher config={config}/>}
          {coreMode ? <span className="tm-trading">Test ordering</span> : <button className="tm-trading" data-open={trading==='Taking orders'} onClick={()=>go('today')}>{trading}</button>}
          <a href={config.storefrontUrl} className="tm-visit" title="Back to website" aria-label="Back to website"><Globe size={17}/><span>Back to website</span></a>
          <button className="tm-button" title="Night mode" aria-label="Night mode" aria-pressed={dark} onClick={toggleTheme}>
            {dark ? <Sun size={17}/> : <Moon size={17}/>}
          </button>
          {config.wpContentUrl && <a href={config.wpContentUrl} className="tm-button" aria-label="Website tools" title="Website tools"><FilePenLine size={17}/><span>Website tools</span></a>}
          {config.classicUrl && <a href={config.classicUrl} className="tm-button" aria-label="WordPress admin" title="WordPress admin"><PanelsTopLeft size={17}/><span>WordPress admin</span></a>}
          <a href={config.logoutUrl} className="tm-button" aria-label="Sign out" title="Sign out"><LogOut size={17}/><span>Sign out</span></a>
        </header>
        {coreMode&&view!=='kitchen'&&alerts?.bookings_waiting>0&&view!=='reservations'&&<div className="care-notices"><button onClick={()=>go('reservations')}>{alerts.bookings_waiting} table booking requests →</button></div>}
        {coreMode&&view!=='kitchen'&&alerts?.counts?.Open>0&&view!=='customers/tickets'&&<div className="care-notices"><button onClick={()=>go('customers/tickets')}>{alerts.counts.Open} open tickets →</button></div>}
        {addons.error && view!=='addons' && <div className="tm-message" role="alert">{addons.error} <button className="tm-button" onClick={()=>go('addons')}>Review add-ons</button></div>}
        <div className="tm-main" role="region" ref={main} tabIndex={-1} aria-label={internal.find(([id])=>id===view)?.[1]}>
          {coreMode ? (view==='communications'&&config.communicationsSettings?<CommunicationsPanel config={config}/>:view==='menu-suggestions'&&config.menuSuggestions?<MenuSuggestions config={config}/>:view==='gratuities'&&config.gratuities?<TipPolicy config={config}/>:view==='migration-benefits'&&config.migrationBenefits?<><MigrationBenefits config={config}/>{config.migrationReconciliation&&<LegacyReconciliation config={config}/>}</>:view==='operational-health'&&config.operationalHealth?<OperationalHealth config={config}/>:view==='direct'&&config.directEndpoint?<DirectPilot config={config} money={money}/>:view==='square'&&config.squareEndpoint?<SquareMirror config={config} money={money}/>:view==='content'&&config.coreWebsite?<CoreWebsite config={config}/>:view==='locations'&&config.locationEndpoint?<Locations config={config}/>:view==='addons'?<Addons config={config} addons={addons}/>:view==='marketing'?<Marketing config={config} go={go}/>:view==='growth'?<Growth config={config} money={money}/>:view==='audience'?<Customers key="audience" config={config} money={money} go={go} initialSegment="marketing"/>:view==='notifications'?<Notifications config={config} go={go}/>:view==='dish-costs'?<DishCosts config={config} money={money}/>:view==='team' ? <Team config={config} go={go}/> : view==='menu' ? <Menu config={config} money={money}/> : ['orders','kitchen'].includes(view) ? <OrderDesk config={config} money={money} kitchen={view==='kitchen'}/> : view==='overview' ? <Overview config={config} go={go}/> : (view==='customers'||view==='customers/tickets') ? <Customers config={config} money={money} onOffer={config.growthDrafts?()=>go('growth'):undefined} go={go} counts={alerts?.counts} tickets={view==='customers/tickets'}/> : <>{view==='settings'&&<VatAndSetupSettings config={config}/>}{view==='settings'&&config.migrationBenefits&&<section className="tm-widget"><h2>Migration</h2><button className="tm-button" onClick={()=>go('migration-benefits')}>WooCommerce migration</button></section>}{view==='settings'&&config.operationalHealth&&<section className="tm-widget"><h2>Operational health</h2><button className="tm-button" onClick={()=>go('operational-health')}>Health and diagnostics</button></section>}{view==='settings'&&config.coreInkfire==='1'&&<section className="tm-widget"><h2>Inkfire commissioning</h2><button className="tm-button" onClick={()=>go('commissioning')}>Open checklist</button></section>}{view==='settings'&&config.coreManagement==='1'&&<section className="tm-widget"><h2>Customer help</h2><button className="tm-button" onClick={()=>go('faqs')}>Manage approved FAQs</button></section>}{view==='settings'&&config.team&&<section className="tm-widget"><h2>Shop team</h2><button className="tm-button" onClick={()=>go('team')}>Team &amp; permissions</button></section>}<takeaway-core-panel key={view} view={view}><p role="status">Loading native workspace…</p></takeaway-core-panel></>) : <>
          {view === 'team' && config.team && <LegacyTeam config={config} go={go}/>}
          {view === 'settings' && settings}
          {view === 'addons' && <Addons config={config} addons={addons}/>}
          {view === 'marketing' && <Marketing config={config} go={go}/>}
          {selected==='marketing' && view!=='marketing' && <button className="tm-button tm-back" onClick={()=>go('marketing')}>← Marketing</button>}
          {view === 'audience' && <Customers config={config} money={money} initialSegment="marketing"/>}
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
          </>}

        </div>
      </div>
    </div>
  );
}

const root = document.getElementById('ttos-manager-root');
if (root) createRoot(root).render(<ManagerErrorBoundary config={root.dataset}><Manager config={root.dataset}/></ManagerErrorBoundary>);
