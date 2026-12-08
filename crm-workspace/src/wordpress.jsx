import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { ArrowLeft, ArrowRight, BookOpen, CalendarDays, ChefHat, ClipboardCheck, ClipboardList, Globe, Menu as MenuIcon, Moon, RefreshCw, Sprout, Sun, Users } from 'lucide-react';
import { loadOrders, OrderAccessError } from './order-preview.js';
import { Customers } from './wp-customers.jsx';
import { Growth } from './wp-growth.jsx';
import { Menu } from './wp-menu.jsx';
import { Website } from './wp-website.jsx';
import { LaunchSetup } from './wp-launch.jsx';
import { Today } from './wp-today.jsx';
import './wordpress.css';

const stages = {
  'ttos-accepted': ['Accepted', 'accepted'],
  'ttos-prepping': ['Preparing', 'preparing'],
  'ttos-ready': ['Ready', 'ready'],
  'ttos-out': ['Out for delivery', 'accepted'],
};
const service = { collection: 'Collection', delivery: 'Delivery' };

function money(total, currency) {
  const amount = Number(total);
  if (total === '' || !Number.isFinite(amount)) return '-';
  try {
    return new Intl.NumberFormat('en-GB', { style: 'currency', currency }).format(amount);
  } catch {
    return '-';
  }
}

function KitchenStage({ stage }) {
  const [label, tone] = stages[stage] ?? ['Not started', undefined];
  return <span className="tm-tag" data-tone={tone}>{label}</span>;
}

function OrderTable({ orders }) {
  return (
    <div className="tm-table" role="region" aria-label="Order list" tabIndex={0}>
      <table aria-label="Active orders">
        <thead>
          <tr>
            {['Order', 'Received', 'Requested service', 'WooCommerce status', 'Kitchen', 'Order total'].map(label => (
              <th scope="col" key={label}>{label}</th>
            ))}
          </tr>
        </thead>
        <tbody>
          {orders.map(order => (
            <tr key={order.id}>
              <th scope="row">#{order.id}</th>
              <td>{order.received || '-'}</td>
              <td>{service[order.service_preference] || 'Not recorded'}</td>
              <td>{order.woo_status}</td>
              <td><KitchenStage stage={order.kitchen_stage} /></td>
              <td>{money(order.total, order.currency)}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function CompactOrders({ orders }) {
  return (
    <ul className="tm-compact" role="list" aria-label="Active orders">
      {orders.map(order => (
        <li key={order.id}>
          <div className="tm-compact-summary">
            <h3>Order #{order.id}</h3>
            <span>{money(order.total, order.currency)}</span>
          </div>
          {order.received && <p>{order.received}</p>}
          <dl>
            <div><dt>Requested service</dt><dd>{service[order.service_preference] || 'Not recorded'}</dd></div>
            <div><dt>WooCommerce</dt><dd>{order.woo_status}</dd></div>
            <div><dt>Kitchen</dt><dd><KitchenStage stage={order.kitchen_stage} /></dd></div>
          </dl>
        </li>
      ))}
    </ul>
  );
}

function Orders({ endpoint, nonce, ordersUrl, kitchenUrl }) {
  const [target, setTarget] = useState({ page: 1, attempt: 0 });
  const [result, setResult] = useState(null);
  const pending = target !== result?.target;
  const active = result?.data;
  const error = pending ? null : result?.error;
  useEffect(() => {
    const controller = new AbortController();
    let disposed = false;
    const timeout = setTimeout(() => controller.abort(), 10000);
    loadOrders(endpoint, nonce, target.page, controller.signal)
      .then(data => {
        if (!disposed) setResult({ target, data, received: new Date() });
      })
      .catch(reason => {
        if (disposed) return;
        if (reason instanceof OrderAccessError) setResult({ target, error: 'access' });
        else setResult(previous => ({ ...previous, target, error: 'load' }));
      })
      .finally(() => clearTimeout(timeout));
    return () => {
      disposed = true;
      clearTimeout(timeout);
      controller.abort();
    };
  }, [endpoint, nonce, target]);

  function openPage(page) {
    setTarget(previous => ({ page, attempt: previous.attempt + 1 }));
  }

  return (
    <section className="tm-panel" aria-labelledby="tm-orders-title">
      <div className="tm-heading-row">
        <div>
          <h2 id="tm-orders-title">Active orders</h2>
          <p>Read-only preview</p>
        </div>
        <div className="tm-actions">
          <a className="tm-button" href={kitchenUrl}><ChefHat size={16} aria-hidden="true" /> Kitchen tickets</a>
          <a className="tm-button tm-primary" href={ordersUrl}><ClipboardList size={16} aria-hidden="true" /> Order Desk</a>
        </div>
      </div>
      <div className="tm-toolbar">
        <p role="status">
          {pending ? (active ? 'Refreshing orders...' : 'Loading orders...') : (
            active ? `Last updated ${result.received.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}` : ''
          )}
        </p>
        <button className="tm-button" disabled={pending || error === 'access'} onClick={() => openPage(target.page)}>
          <RefreshCw size={16} aria-hidden="true" /> Refresh
        </button>
      </div>
      {error === 'access' && <div className="tm-message" role="alert">Order access expired or is unavailable. Reload the page to sign in again.</div>}
      {error === 'load' && <div className="tm-message" role="alert">
        {active ? 'Could not refresh orders. These are not current. Use the Order Desk for service.' : 'Could not load orders. Try refreshing or use the Order Desk.'}
      </div>}
      {active && (
        <>
          {active.orders.length ? (
            <>
              <OrderTable orders={active.orders} />
              <CompactOrders orders={active.orders} />
            </>
          ) : (
            <p className="tm-empty">{active.page > 1 ? 'No orders on this page.' : 'No active orders.'}</p>
          )}
          {(active.page > 1 || active.has_more) && (
            <nav className="tm-pages" aria-label="Order pages">
              <button className="tm-button" disabled={pending || active.page === 1} onClick={() => openPage(active.page - 1)}>
                <ArrowLeft size={16} aria-hidden="true" /> Previous
              </button>
              <span>Page {active.page}</span>
              <button className="tm-button" disabled={pending || !active.has_more} onClick={() => openPage(active.page + 1)}>
                Next <ArrowRight size={16} aria-hidden="true" />
              </button>
            </nav>
          )}
        </>
      )}
    </section>
  );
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
        <button className="tm-button" aria-pressed={view === 'orders'} onClick={() => setView('orders')}><ClipboardList size={17} aria-hidden="true" /> Orders</button>
        {config.todayEndpoint && (
          <button className="tm-button" aria-pressed={view === 'today'} onClick={() => setView('today')}><CalendarDays size={17} aria-hidden="true" /> Today</button>
        )}
        {config.menuEndpoint && (
          <button className="tm-button" aria-pressed={view === 'menu'} onClick={() => setView('menu')}><MenuIcon size={17} aria-hidden="true" /> Menu</button>
        )}
        {config.websiteEndpoint && (
          <button className="tm-button" aria-pressed={view === 'website'} onClick={() => setView('website')}><Globe size={17} aria-hidden="true" /> Website</button>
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
      {view === 'orders' && (
        <Orders endpoint={config.ordersEndpoint} nonce={config.nonce} ordersUrl={config.ordersUrl} kitchenUrl={config.kitchenUrl} />
      )}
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
