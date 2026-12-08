import React, { useEffect, useState } from 'react'
import { createRoot } from 'react-dom/client'
import {
  ArrowDown, ArrowRight, ArrowUp, ChevronRight, CircleCheck,
  Clock3, FilePenLine, FlaskConical, LayoutDashboard, Mail, Menu, Moon, NotebookPen, ReceiptText, Rocket, Search,
  ShoppingBag, Sparkles, Sun, Tag, UsersRound, Utensils, X,
} from 'lucide-react'
import { audienceFor, audiences, customerSegment, dateLabel, filterCustomers, money, segments, validateDraft } from './crm.js'
import { customers, orders, reviewDate } from './fixtures.js'
import { starterContent, starterMenu } from './website.js'
import { Dialog, Heading, Pill } from './ui.jsx'
import MenuBuilder from './MenuBuilder.jsx'
import WebsiteContent from './WebsiteContent.jsx'
import LaunchSetup from './LaunchSetup.jsx'
import './styles.css'

const groups = [
  { label: 'Takeaway', views: [
    { id: 'today', label: 'Today', icon: LayoutDashboard },
    { id: 'customers', label: 'Customers', icon: UsersRound },
    { id: 'growth', label: 'Growth', icon: Sparkles },
  ] },
  { label: 'Website', views: [
    { id: 'menu', label: 'Menu Builder', icon: Utensils },
    { id: 'content', label: 'Website Content', icon: FilePenLine },
  ] },
  { label: 'Launch', views: [{ id: 'launch', label: 'Launch Setup', icon: Rocket }] },
]
const views = groups.flatMap(group => group.views)
const currentView = () => views.find(item => '#' + item.id === location.hash)?.id ?? 'today'
const initials = name => name.split(' ').map(part => part[0]).slice(0, 2).join('')
const consentLabels = { 'opted-in': 'Opted in', 'opted-out': 'Opted out', unknown: 'Not recorded' }
const seedDraft = { name: '', segment: 'lapsed', offerType: 'fixed', amount: '5', days: '14' }

function useTabDraft(key, initial) {
  const storageKey = 'ttos-preview-v2:' + key
  const [value, setValue] = useState(() => {
    try { return JSON.parse(sessionStorage.getItem(storageKey)) ?? initial }
    catch { return initial }
  })
  useEffect(() => {
    try { sessionStorage.setItem(storageKey, JSON.stringify(value)) }
    catch { /* Storage may be unavailable; keep this draft in memory. */ }
  }, [storageKey, value])
  return [value, setValue]
}

function Shell({ view, children }) {
  const [menuOpen, setMenuOpen] = useState(false)
  const [theme, setTheme] = useState(() => {
    try { return localStorage.getItem('ttos-manager-theme') === 'dark' ? 'dark' : 'light' }
    catch { return 'light' }
  })
  useEffect(() => {
    document.documentElement.dataset.theme = theme
    try { localStorage.setItem('ttos-manager-theme', theme) }
    catch { /* The current theme remains usable without storage. */ }
  }, [theme])
  const themeAction = theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'
  const links = groups.map(group => <div className="workspace-nav-group" key={group.label}>
    <span className="workspace-nav-label">{group.label}</span>
    {group.views.map(({ id, label, icon: Icon }) => (
      <a key={id} href={'#' + id} aria-current={view === id ? 'page' : undefined} onClick={() => setMenuOpen(false)}>
        <Icon size={18} />{label}{id === 'growth' && <span className="plan-label">Add-on</span>}
      </a>
    ))}
  </div>)
  return <>
    <a className="skip-link" href="#workspace-content" onClick={event => {
      event.preventDefault()
      document.getElementById('workspace-content').focus()
    }}>Skip to workspace</a>
    <aside className="sidebar">
      <a className="brand" href="#today"><span className="brand-mark"><ShoppingBag size={20} /></span><span>Takeaway<span className="brand-subtitle">MANAGER</span></span></a>
      <div className="sidebar-location"><span className="location-mark">BK</span><span><strong>Blueprint Kitchen</strong><small>Demo restaurant</small></span></div>
      <nav aria-label="Workspace">{links}</nav>
      <div className="sidebar-foot"><span className="staff-mark">O</span><span><strong>Owner view</strong><small>Store workspace</small></span></div>
    </aside>
    <div className="workspace">
      <header className="topbar">
        <div className="crumb">
          <button className="icon-button mobile-menu" type="button" title="Open workspace menu" aria-label="Open workspace menu" onClick={() => setMenuOpen(true)}><Menu size={20} /></button>
          <span className="crumb-store">Blueprint Kitchen</span><ChevronRight size={15} className="crumb-arrow" />
          <strong>{views.find(item => item.id === view).label}</strong>
        </div>
        <div className="topbar-tools"><span className="demo-label"><FlaskConical size={15} />Sample data</span>
          <button className="icon-button theme-button" title={themeAction} aria-label={themeAction} onClick={() => setTheme(current => current === 'dark' ? 'light' : 'dark')}>
            {theme === 'dark' ? <Sun size={18} /> : <Moon size={18} />}
          </button>
        </div>
      </header>
      <main id="workspace-content" tabIndex={-1}>{children}</main>
    </div>
    {menuOpen && <Dialog title="Workspace menu" className="mobile-nav" onClose={() => setMenuOpen(false)}>
      <div className="dialog-head"><h2>Blueprint Kitchen</h2><form method="dialog"><button className="icon-button" title="Close menu" aria-label="Close menu"><X size={20} /></button></form></div>
      <nav aria-label="Workspace">{links}</nav>
    </Dialog>}
  </>
}

function Metric({ icon: Icon, tone, label, value, hint }) {
  return <div className="metric"><span className={'metric-icon ' + tone}><Icon size={19} /></span><div><span className="metric-label">{label}</span><strong>{value}</strong><small>{hint}</small></div></div>
}

function Customers({ segment, setSegment, onCustomer, onGrowth }) {
  const [query, setQuery] = useState('')
  const [descending, setDescending] = useState(true)
  const rows = filterCustomers(customers, segment, query).sort((a, b) =>
    descending ? b.lastOrder.localeCompare(a.lastOrder) : a.lastOrder.localeCompare(b.lastOrder),
  )
  const counts = Object.fromEntries(Object.keys(segments).map(key => [key, filterCustomers(customers, key).length]))
  const clear = () => { setQuery(''); setSegment('all') }
  return <>
    <Heading title="Customers" subtitle="Order history, internal notes and marketing preferences.">
      <button className="button primary" onClick={onGrowth}><Sparkles size={17} />Open Growth</button>
    </Heading>
    <div className="metric-grid">
      <Metric icon={UsersRound} tone="mint" label="Customers" value={counts.all} hint="Across all segments" />
      <Metric icon={ReceiptText} tone="blue" label="Returning" value={counts.returning} hint="2+ orders, active" />
      <Metric icon={Clock3} tone="amber" label="Lapsed" value={counts.lapsed} hint="60+ days since last order" />
      <Metric icon={Mail} tone="mint" label="Email opted in" value={counts.optedIn} hint="Across all segments" />
    </div>
    <section className="panel" aria-labelledby="directory-title">
      <div className="panel-head"><div><h2 id="directory-title">Customer directory</h2></div>
        <div className="search"><Search size={17} /><input type="search" aria-label="Search customers" placeholder="Search name or email" value={query} onChange={event => setQuery(event.target.value)} /></div>
      </div>
      <div className="filters" role="group" aria-label="Customer segment">
        {Object.entries(segments).map(([key, label]) => <button className="filter" key={key} aria-pressed={key === segment} onClick={() => setSegment(key)}>{label}<span>{counts[key]}</span></button>)}
      </div>
      <table className="data-table">
        <thead><tr><th scope="col">Customer</th><th className="optional" scope="col">Segment</th><th className="numeric optional order-count" scope="col">Orders</th><th className="optional" scope="col" aria-sort={descending ? 'descending' : 'ascending'}><button className="sort" onClick={() => setDescending(value => !value)}>Last order {descending ? <ArrowDown size={14} /> : <ArrowUp size={14} />}</button></th><th className="numeric" scope="col">Total spend</th><th className="optional" scope="col">Email consent</th></tr></thead>
        <tbody>{rows.map(customer => (
          <tr key={customer.id}>
            <td><button className="person" onClick={() => onCustomer(customer)}>
              <span className={'avatar ' + customerSegment(customer)} aria-hidden="true">{initials(customer.name)}</span>
              <span><strong>{customer.name}</strong><small>{customer.email}</small></span>
            </button></td>
            <td className="optional"><Pill tone={customerSegment(customer)}>{segments[customerSegment(customer)]}</Pill></td>
            <td className="numeric optional order-count">{customer.orderCount}</td>
            <td className="optional last-order">{dateLabel(customer.lastOrder)}</td>
            <td className="numeric spend">{money(customer.spend)}</td>
            <td className="optional"><span className={'consent ' + customer.consent}><i />{consentLabels[customer.consent]}</span></td>
          </tr>
        ))}</tbody>
      </table>
      {!rows.length && <div className="empty"><Search size={21} /><h3>{customers.length ? 'No matching customers' : 'No customers yet'}</h3>{customers.length > 0 && <button className="button secondary" onClick={clear}>Clear filters</button>}</div>}
      <div className="panel-foot" role="status">Showing {rows.length} of {customers.length} customers</div>
    </section>
  </>
}

function CustomerDrawer({ customer, note, onSave, onClose }) {
  const [draft, setDraft] = useState(note)
  const [saved, setSaved] = useState(false)
  const history = orders.filter(order => order.customerId === customer.id)
  return <Dialog title={customer.name} className="drawer" onClose={onClose}>
    <div className="dialog-head"><strong>Customer profile</strong><form method="dialog"><button className="icon-button" title="Close profile" aria-label="Close profile"><X size={21} /></button></form></div>
    <div className="drawer-body">
      <div className="profile"><span className={'avatar ' + customerSegment(customer)}>{initials(customer.name)}</span><div><h2>{customer.name}</h2><p>{customer.email}</p></div></div>
      <div className="profile-badges"><Pill tone={customerSegment(customer)}>{segments[customerSegment(customer)]}</Pill><Pill tone={customer.consent === 'opted-in' ? 'mint' : 'neutral'}>Email: {consentLabels[customer.consent]}</Pill></div>
      <dl className="profile-stats"><div><dt>Orders</dt><dd>{customer.orderCount}</dd></div><div><dt>Total spend</dt><dd>{money(customer.spend)}</dd></div><div><dt>Last order</dt><dd>{dateLabel(customer.lastOrder)}</dd></div></dl>
      <section className="drawer-section"><h3><ReceiptText size={18} />Recent orders</h3>
        {history.length ? <ul className="history">{history.map(order => <li key={order.id}><div><strong>#{order.id} · {order.method}</strong><small>{dateLabel(order.date)} · {order.payment}</small></div><strong>{money(order.total)}</strong></li>)}</ul> : <p>No order details in the sample history.</p>}
      </section>
      <form className="drawer-section" onSubmit={event => { event.preventDefault(); onSave(draft.trim()); setSaved(true) }}>
        <h3><NotebookPen size={18} /><label htmlFor="internal-note">Internal note</label></h3>
        <textarea id="internal-note" rows="4" maxLength={1000} value={draft} onChange={event => { setDraft(event.target.value); setSaved(false) }} />
        <div className="inline-actions"><button className="button primary" disabled={draft.trim() === note}>Save note</button><span role="status">{saved ? 'Note saved for this session.' : ''}</span></div>
      </form>
    </div>
  </Dialog>
}

function Growth({ draft, setDraft, drafts, onSave }) {
  const [notice, setNotice] = useState(null)
  const eligible = audienceFor(customers, draft.segment).length
  const segmentTotal = filterCustomers(customers, draft.segment === 'optedIn' ? 'all' : draft.segment).length
  const edit = (key, value) => { setDraft(current => ({ ...current, [key]: value })); setNotice(null) }
  return <>
    <Heading title="Growth" subtitle="Customer audiences, offers and campaign drafts."><Pill tone="amber"><Sparkles size={14} />Proposed add-on</Pill></Heading>
    <div className="growth-grid">
      <section className="panel" aria-labelledby="campaign-title">
        <div className="panel-head"><div className="panel-title"><span className="metric-icon mint"><Mail size={18} /></span><div><h2 id="campaign-title">New email campaign</h2><p>Draft only. No email sent or coupon created.</p></div></div></div>
        <form className="form" onSubmit={event => {
          event.preventDefault()
          const error = validateDraft(draft, customers)
          if (error) { setNotice({ error }); return }
          onSave({ ...draft, name: draft.name.trim(), amount: Number(draft.amount), days: Number(draft.days), eligible })
          setNotice({ success: 'Draft saved for this session.' })
        }}>
          <label>Campaign name<input required maxLength={80} placeholder="e.g. Come back this weekend" value={draft.name} onChange={event => edit('name', event.target.value)} /></label>
          <div className="field"><label htmlFor="campaign-audience">Audience</label><select id="campaign-audience" aria-describedby="audience-count" value={draft.segment} onChange={event => edit('segment', event.target.value)}>{Object.entries(audiences).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select><small id="audience-count" role="status">{eligible} eligible for email</small></div>
          <div className="form-row">
            <label>Offer type<select value={draft.offerType} onChange={event => edit('offerType', event.target.value)}><option value="fixed">Fixed amount (£)</option><option value="percent">Percentage (%)</option></select></label>
            <label>Discount<input type="number" required min="0.01" max={draft.offerType === 'percent' ? 100 : 500} step="0.01" value={draft.amount} onChange={event => edit('amount', event.target.value)} /></label>
          </div>
          <label>Expires after (days)<input type="number" required min="1" max="90" value={draft.days} onChange={event => edit('days', event.target.value)} /></label>
          {notice?.error && <p role="alert" className="form-error">{notice.error}</p>}
          <div className="inline-actions"><button className="button primary" disabled={!eligible}><NotebookPen size={16} />Save draft</button><span role="status">{notice?.success}</span></div>
        </form>
      </section>
      <section className="panel audience" aria-labelledby="audience-title">
        <div className="panel-head"><h2 id="audience-title">Audience preview</h2></div>
        <div className="audience-body"><p>{audiences[draft.segment]}</p><strong>{eligible}</strong><span>eligible for email</span>
          <dl><div><dt>Customers considered</dt><dd>{segmentTotal}</dd></div><div><dt>Opted out or not recorded</dt><dd>{segmentTotal - eligible}</dd></div></dl>
        </div>
      </section>
    </div>
    <section className="panel draft-panel" aria-labelledby="drafts-title"><div className="panel-head"><h2 id="drafts-title">Campaign drafts</h2></div>
      {drafts.length ? <ul className="drafts">{drafts.map(item => <li key={item.id}><span className="metric-icon amber"><Tag size={17} /></span><div><strong>{item.name}</strong><small>{audiences[item.segment]} · {item.eligible} eligible · {item.offerType === 'fixed' ? money(item.amount) : item.amount + '%'} off · {item.days} days</small></div><Pill>Draft</Pill></li>)}</ul> : <p className="draft-empty">No drafts yet.</p>}
    </section>
  </>
}

function Today({ onCustomers }) {
  const [selected, setSelected] = useState(null)
  const queue = orders.filter(order => order.stage !== 'Completed')
  return <>
    <Heading title="Today" subtitle={reviewDate}><Pill tone="mint"><CircleCheck size={15} />Accepting orders · Sample</Pill></Heading>
    <div className="metric-grid">
      <Metric icon={ShoppingBag} tone="mint" label="Open orders" value={queue.length} hint="In the current queue" />
      <Metric icon={Clock3} tone="amber" label="Preparing" value={queue.filter(order => order.stage === 'Preparing').length} hint="In the kitchen" />
      <Metric icon={ReceiptText} tone="blue" label="Ready" value={queue.filter(order => order.stage === 'Ready').length} hint="Awaiting handover" />
      <Metric icon={UsersRound} tone="mint" label="Returning customers" value={filterCustomers(customers, 'returning').length} hint="Active, with 2+ orders" />
    </div>
    <section className="panel" aria-labelledby="queue-title"><div className="panel-head"><h2 id="queue-title">Order queue</h2><button className="button secondary" onClick={onCustomers}>Customers<ArrowRight size={16} /></button></div>
      {queue.length ? <ul className="queue">{queue.map(order => <li key={order.id}><button onClick={() => setSelected(order)}><span className="metric-icon mint"><ReceiptText size={18} /></span><span><strong>#{order.id} · {order.method}</strong><small>{order.time} · {order.payment}</small></span><Pill tone={order.stage === 'Ready' ? 'mint' : order.stage === 'Preparing' ? 'blue' : 'amber'}>{order.stage}</Pill><strong>{money(order.total)}</strong><ChevronRight className="queue-arrow" size={18} /></button></li>)}</ul> : <p className="draft-empty">No orders in the queue.</p>}
    </section>
    {selected && <Dialog title={'Order #' + selected.id} className="drawer" onClose={() => setSelected(null)}>
      <div className="dialog-head"><strong>Order #{selected.id}</strong><form method="dialog"><button className="icon-button" title="Close order" aria-label="Close order"><X size={20} /></button></form></div>
      <div className="drawer-body"><h2>{selected.method}</h2><p>{dateLabel(selected.date)} · {selected.time}</p>
        <dl className="profile-stats"><div><dt>Kitchen</dt><dd>{selected.stage}</dd></div><div><dt>Payment</dt><dd>{selected.payment}</dd></div><div><dt>Total</dt><dd>{money(selected.total)}</dd></div></dl>
        <div className="drawer-section"><h3>Items</h3><ul className="order-items">{selected.items.map(item => <li key={item}>{item}</li>)}</ul></div>
      </div>
    </Dialog>}
  </>
}

function App() {
  const [view, setView] = useState(currentView)
  const [segment, setSegment] = useState('all')
  const [customer, setCustomer] = useState(null)
  const [notes, setNotes] = useState({})
  const [draft, setDraft] = useState(seedDraft)
  const [drafts, setDrafts] = useState([])
  const [menu, setMenu] = useTabDraft('menu', starterMenu)
  const [content, setContent] = useTabDraft('content', starterContent)
  const [setup, setSetup] = useTabDraft('setup', { step: 0, collection: true, delivery: false, orderingSaved: false })
  const invalidateReview = () => setSetup(current => current.reviewSaved ? { ...current, reviewSaved: false } : current)
  const updateMenu = next => { setMenu(next); invalidateReview() }
  const updateContent = next => { setContent(next); invalidateReview() }
  useEffect(() => {
    const navigate = () => {
      setView(currentView())
      setCustomer(null)
      window.scrollTo(0, 0)
      document.getElementById('workspace-content').focus({ preventScroll: true })
    }
    window.addEventListener('hashchange', navigate)
    return () => window.removeEventListener('hashchange', navigate)
  }, [])
  const openView = id => { location.hash = id }
  return <Shell view={view}>
    {view === 'today' && <Today onCustomers={() => openView('customers')} />}
    {view === 'customers' && <Customers segment={segment} setSegment={setSegment} onCustomer={setCustomer} onGrowth={() => openView('growth')} />}
    {view === 'growth' && <Growth draft={draft} setDraft={setDraft} drafts={drafts} onSave={item => {
      setDrafts(items => [{ ...item, id: crypto.randomUUID() }, ...items])
      setDraft(current => ({ ...current, name: '' }))
    }} />}
    {view === 'menu' && <MenuBuilder menu={menu} setMenu={updateMenu} />}
    {view === 'content' && <WebsiteContent content={content} setContent={updateContent} />}
    {view === 'launch' && <LaunchSetup content={content} setContent={updateContent} menu={menu} setup={setup} setSetup={setSetup} />}
    {customer && <CustomerDrawer customer={customer} note={notes[customer.id] ?? customer.note} onSave={note => setNotes(values => ({ ...values, [customer.id]: note }))} onClose={() => setCustomer(null)} />}
  </Shell>
}

createRoot(document.getElementById('root')).render(<App />)
