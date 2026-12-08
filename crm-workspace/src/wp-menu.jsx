import React, { useEffect, useRef, useState } from 'react';
import { ArrowLeft, ArrowRight } from 'lucide-react';
import { managerRequest, useManagerRead } from './wp-request.js';

function menuUrl(endpoint, params) {
  const url = new URL(endpoint);
  for (const [key, value] of Object.entries(params)) url.searchParams.set(key, String(value));
  return url.href;
}

function itemDraft(item) {
  return { name: item.name, price: item.price, available: item.stock === 'instock' };
}

function MenuItem({ initial, config, currency, money }) {
  const [item, setItem] = useState(initial);
  const [draft, setDraft] = useState(() => itemDraft(initial));
  const [pending, setPending] = useState('');
  const [notice, setNotice] = useState(null);
  const [conflict, setConflict] = useState(false);
  const request = useRef(null);
  const noticeId = 'tm-menu-notice-' + item.id;
  useEffect(() => () => {
    request.current?.abort();
    request.current = null;
  }, []);

  const fields = itemDraft(item);
  const changes = {};
  if (draft.name !== fields.name) changes.name = draft.name;
  if (item.price_editable && draft.price !== fields.price) changes.price = draft.price;
  if (item.availability_editable && draft.available !== fields.available) changes.available = draft.available;
  const nativeLink = menuUrl(config.menuUrl, { product_id: item.id });

  function change(key, value) {
    setDraft(previous => ({ ...previous, [key]: value }));
    if (!conflict) setNotice(null);
  }

  async function update(reload = false) {
    if (request.current) return;
    const controller = new AbortController();
    request.current = controller;
    setPending(reload ? 'Loading saved item…' : 'Saving item…');
    setNotice(null);
    try {
      const endpoint = reload ? menuUrl(config.menuEndpoint, { id: item.id }) : config.menuEndpoint;
      const body = reload ? null : { id: item.id, revision: item.revision, ...changes };
      const data = await managerRequest(endpoint, config.nonce, body, controller);
      if (request.current !== controller) return;
      setItem(data.item);
      setDraft(itemDraft(data.item));
      setConflict(false);
      setNotice({ message: reload ? 'Saved item loaded.' : 'Menu item saved.' });
    } catch (error) {
      if (request.current !== controller) return;
      if (error.status === 409) setConflict(true);
      setNotice({
        error: true,
        field: error.field,
        message: error.name === 'AbortError' ? 'The request timed out. Reload the saved item to check its current values.' : error.message,
      });
    } finally {
      if (request.current === controller) {
        request.current = null;
        setPending('');
      }
    }
  }

  function fieldError(key) {
    return notice?.field === key ? { 'aria-invalid': true, 'aria-describedby': noticeId } : {};
  }

  const stock = { instock: 'Available', outofstock: 'Sold out', onbackorder: 'On backorder' };
  return (
    <li>
      <details className="tm-menu-item">
        <summary>
          <strong>{item.name || 'Untitled product'}</strong>
          <span>{item.current_price !== '' && money(item.current_price, currency)}</span>
          <span className="tm-tag">{item.published ? stock[item.stock] || 'Check stock' : 'Draft'}</span>
        </summary>
        {item.editable ? (
          <form className="tm-menu-form" aria-label={'Edit ' + item.name} onSubmit={event => { event.preventDefault(); update(); }}>
            <fieldset className="tm-menu-fields" disabled={!!pending}>
              <legend>Edit menu item</legend>
              <label>
                Display name
                <input value={draft.name} required maxLength={200} {...fieldError('name')}
                  onChange={event => change('name', event.target.value)} />
              </label>
              {item.price_editable ? (
                <label>
                  Base price ({currency})
                  <input value={draft.price} inputMode="decimal" maxLength={32} {...fieldError('price')}
                    onChange={event => change('price', event.target.value)} />
                </label>
              ) : <p>Manage sale pricing in the native Menu Builder.</p>}
              {item.availability_editable ? (
                <label>
                  Availability
                  <select value={draft.available ? 'available' : 'sold-out'} {...fieldError('available')}
                    onChange={event => change('available', event.target.value === 'available')}>
                    <option value="available">Available</option>
                    <option value="sold-out">Sold out</option>
                  </select>
                </label>
              ) : <p>Availability follows the product’s WooCommerce stock and backorder settings.</p>}
            </fieldset>
            <div className="tm-actions">
              <button className="tm-button tm-primary" disabled={!!pending || conflict || !Object.keys(changes).length}>Save item</button>
              <button className="tm-button" type="button" disabled={!!pending} onClick={() => update(true)}>Reload saved item</button>
              <a href={nativeLink}>Open in native Menu Builder</a>
            </div>
            <p role="status">{pending || (!notice?.error && notice?.message)}</p>
            {notice?.error && <p role="alert" id={noticeId}>{notice.message}</p>}
          </form>
        ) : (
          <p className="tm-menu-form">This product type is managed in the WooCommerce product editor.</p>
        )}
      </details>
    </li>
  );
}

export function Menu({ config, money }) {
  const [target, setTarget] = useState({ page: 1 });
  const result = useManagerRead(menuUrl(config.menuEndpoint, { page: target.page }), config.nonce, target, 'GET');
  const data = result?.data;
  return (
    <section className="tm-panel" aria-labelledby="tm-menu-title">
      <div className="tm-heading-row">
        <div>
          <h2 id="tm-menu-title">Menu Builder</h2>
          <p>Update item details in your WooCommerce catalogue.</p>
        </div>
        <a className="tm-button" href={config.menuUrl}>Native Menu Builder</a>
      </div>
      {!result && <p role="status" className="tm-empty">Loading menu…</p>}
      {result?.error && <p role="alert" className="tm-message">
        {result.error} <button type="button" className="tm-button" onClick={() => setTarget({ ...target })}>Try again</button>
      </p>}
      {data && (
        <>
          {data.items.length ? (
            <ul className="tm-menu-list" aria-label="Menu items">
              {data.items.map(item => <MenuItem key={item.id} initial={item} config={config} currency={data.currency} money={money} />)}
            </ul>
          ) : <p className="tm-empty">No menu items on this page.</p>}
          {(data.page > 1 || data.has_more) && (
            <nav className="tm-pages" aria-label="Menu pages">
              <button className="tm-button" disabled={data.page === 1} onClick={() => setTarget({ page: data.page - 1 })}>
                <ArrowLeft size={16} aria-hidden="true" /> Previous
              </button>
              <span>Page {data.page}</span>
              <button className="tm-button" disabled={!data.has_more} onClick={() => setTarget({ page: data.page + 1 })}>
                Next <ArrowRight size={16} aria-hidden="true" />
              </button>
            </nav>
          )}
        </>
      )}
    </section>
  );
}
