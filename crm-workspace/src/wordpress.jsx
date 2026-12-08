import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { ArrowRight, BookOpen, CalendarDays, ClipboardCheck, ClipboardList, FilePenLine, Globe, Menu as MenuIcon, Moon, Sprout, Sun, Users } from 'lucide-react';
import { OrderDesk } from './wp-desk.jsx';
import { Content } from './wp-content.jsx';
import { Customers } from './wp-customers.jsx';
import { Growth } from './wp-growth.jsx';
import { Menu } from './wp-menu.jsx';
import { Website } from './wp-website.jsx';
import { LaunchSetup } from './wp-launch.jsx';
import { Today } from './wp-today.jsx';
import './wordpress.css';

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

function Manager({ config }) {
  const [view, setView] = useState('orders');
  const [dark, setDark] = useState(() => matchMedia('(prefers-color-scheme: dark)').matches);
  return (
    <div className="tm-app" data-theme={dark ? 'dark' : 'light'}>
      <header className="tm-header">
        <h1>Takeaway Manager</h1>
        <button className="tm-button tm-icon" title="Dark mode" aria-label="Dark mode" aria-pressed={dark} onClick={() => setDark(!dark)}>
          {dark ? <Sun size={17} aria-hidden="true" /> : <Moon size={17} aria-hidden="true" />}
        </button>
      </header>
      <nav className="tm-nav" aria-label="Takeaway Manager">
        <button className="tm-button" aria-pressed={view === 'orders'} onClick={() => setView('orders')}><ClipboardList size={17} aria-hidden="true" /> Order Desk</button>
        {config.todayEndpoint && (
          <button className="tm-button" aria-pressed={view === 'today'} onClick={() => setView('today')}><CalendarDays size={17} aria-hidden="true" /> Today</button>
        )}
        {config.menuEndpoint && (
          <button className="tm-button" aria-pressed={view === 'menu'} onClick={() => setView('menu')}><MenuIcon size={17} aria-hidden="true" /> Menu</button>
        )}
        {config.websiteEndpoint && (
          <button className="tm-button" aria-pressed={view === 'website'} onClick={() => setView('website')}><Globe size={17} aria-hidden="true" /> Website</button>
        )}
        {config.contentEndpoint && (
          <button className="tm-button" aria-pressed={view === 'content'} onClick={() => setView('content')}><FilePenLine size={17} aria-hidden="true" /> Content</button>
        )}
        {config.customerDirectory && (
          <button className="tm-button" aria-pressed={view === 'customers'} onClick={() => setView('customers')}><Users size={17} aria-hidden="true" /> Customers</button>
        )}
        {config.growthDrafts && (
          <button className="tm-button" aria-pressed={view === 'growth'} onClick={() => setView('growth')}><Sprout size={17} aria-hidden="true" /> Growth</button>
        )}
        {config.launchEndpoint && (
          <button className="tm-button" aria-pressed={view === 'launch'} onClick={() => setView('launch')}><ClipboardCheck size={17} aria-hidden="true" /> Launch Setup</button>
        )}
        <button className="tm-button" aria-pressed={view === 'training'} onClick={() => setView('training')}><BookOpen size={17} aria-hidden="true" /> Training</button>
      </nav>
      {view === 'orders' && <OrderDesk config={config} money={money} />}
      {view === 'content' && <Content config={config} />}
      {view === 'today' && <Today config={config} />}
      {view === 'customers' && <Customers config={config} money={money} />}
      {view === 'menu' && <Menu config={config} money={money} />}
      {view === 'website' && <Website config={config} />}
      {view === 'launch' && <LaunchSetup config={config} />}
      {view === 'growth' && <Growth config={config} money={money} />}
      {view === 'training' && <Training links={config} />}
    </div>
  );
}

const root = document.getElementById('ttos-manager-root');
if (root) createRoot(root).render(<Manager config={root.dataset} />);
