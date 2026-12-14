import React, { useEffect, useRef, useState } from 'react';
import { ExternalLink, ImagePlus, Plus, RotateCcw, Trash2 } from 'lucide-react';
import { managerRequest } from './wp-request.js';
import { changedKeys, classifyFailure, withParams } from './desk.js';
import { pickImage } from './wp-menu.jsx';
import { contentMode, externalStatus } from './content.js';

function Field({ field, value, onChange, images, setImage, id }) {
  const common = { id, value: value ?? '', onChange: event => onChange(event.target.value) };
  switch (field.type) {
    case 'textarea':
      return <label htmlFor={id}>{field.label}<textarea rows={3} {...common} /></label>;
    case 'toggle':
      return <label className="tm-check"><input id={id} type="checkbox" checked={value === '1'} onChange={event => onChange(event.target.checked ? '1' : '0')} /> {field.label}</label>;
    case 'choice':
      return <label htmlFor={id}>{field.label}<select {...common}>{Object.entries(field.options).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label>;
    case 'datetime':
      return <label htmlFor={id}>{field.label}<input type="datetime-local" {...common} /></label>;
    case 'url':
      return <label htmlFor={id}>{field.label}<input type="url" inputMode="url" placeholder="https://" {...common} /></label>;
    case 'link':
      return <label htmlFor={id}>{field.label}<input placeholder="/menu/, tel: or https://" {...common} /></label>;
    case 'image': {
      const url = images[value];
      return (
        <div className="tm-content-image">
          <span>{field.label}</span>
          {url ? <img src={url} alt="" width="120" height="80" /> : <p className="tm-help">No photo chosen.</p>}
          <div className="tm-actions">
            <button type="button" className="tm-button" onClick={() => pickImage(picked => { setImage(picked.id, picked.url); onChange(picked.id); })}>
              <ImagePlus size={16} aria-hidden="true" /> {value ? 'Change photo' : 'Choose photo'}
            </button>
            {!!value && <button type="button" className="tm-button" onClick={() => onChange(0)}>Remove</button>}
          </div>
        </div>
      );
    }
    default:
      return <label htmlFor={id}>{field.label}<input {...common} /></label>;
  }
}

function ListField({ field, value, onChange, images, setImage }) {
  const rows = Array.isArray(value) ? value : [];
  const blank = Object.fromEntries(field.item.map(item => [item.key, item.type === 'toggle' ? '1' : item.type === 'image' ? 0 : '']));
  return (
    <fieldset className="tm-content-list">
      <legend>{field.label}</legend>
      {rows.map((row, index) => (
        <div className="tm-content-row" key={index}>
          <div className="tm-content-fields">
            {field.item.map(item => (
              <Field key={item.key} id={`tm-${field.key}-${index}-${item.key}`} field={item} value={row[item.key]} images={images} setImage={setImage}
                onChange={next => onChange(rows.map((r, i) => i === index ? { ...r, [item.key]: next } : r))} />
            ))}
          </div>
          <button type="button" className="tm-button" onClick={() => onChange(rows.filter((_, i) => i !== index))}><Trash2 size={16} aria-hidden="true" /> Remove</button>
        </div>
      ))}
      {rows.length < (field.max ?? 12) && (
        <button type="button" className="tm-button" onClick={() => onChange([...rows, blank])}><Plus size={16} aria-hidden="true" /> Add</button>
      )}
    </fieldset>
  );
}

// One line per section so owners know what each part of the site is before opening it.
const sectionHelp = {
  storefront: 'Your homepage look: words, photos and sections, changed on the page itself.',
  opening_times: 'The weekly opening hours customers see.',
  homepage: 'The main heading, photos and buttons on your homepage.',
  banner: 'A strip across the top of the site for news, closures or a short offer.',
  offers: 'Deals shown on your homepage.',
  business_info: 'Address, phone number and email shown on the site.',
  social_links: 'Links to your Instagram, Facebook and other pages.',
  footer: 'Text and links at the bottom of every page.',
};

export function Content({ config }) {
  // '' asks the server for the first section offered: Homepage, or Storefront on look sites.
  const [section, setSection] = useState('');
  const loaded = useRef('');
  const [data, setData] = useState(null);
  const [values, setValues] = useState(null);
  const [images, setImages] = useState({});
  const [busy, setBusy] = useState('');
  const [notice, setNotice] = useState(null);
  const controller = useRef(null);

  function accept(next) {
    if (next.section && next.section !== section) { loaded.current = next.section; setSection(next.section); }
    setData(next);
    setValues(next.draft ?? next.published);
    setImages(next.images ?? {});
  }

  async function call(body, label) {
    controller.current?.abort();
    const current = new AbortController();
    controller.current = current;
    setBusy(label);
    setNotice(null);
    try {
      const next = await managerRequest(body ? config.contentEndpoint : withParams(config.contentEndpoint, { section }), config.nonce, body, current);
      if (controller.current !== current) return null;
      accept(next);
      return next;
    } catch (error) {
      if (controller.current !== current) return null;
      const kind = classifyFailure(error);
      setNotice({ error: true, text: kind === 'conflict' ? 'This content changed on another screen. Reload to see it.' : kind === 'offline' ? 'Not saved. The connection dropped. Try again.' : error.message, conflict: kind === 'conflict' });
      return null;
    } finally {
      if (controller.current === current) { controller.current = null; setBusy(''); }
    }
  }

  useEffect(() => {
    if (section !== '' && section === loaded.current) { loaded.current = ''; return undefined; }
    setData(null); call(null, 'Loading');
    return () => controller.current?.abort();
  }, [section]);

  const mode = contentMode(data);
  const base = data ? (data.draft ?? data.published) : {};
  const dirty = mode === 'form' && values ? changedKeys(base, values).length > 0 : false;
  const status = mode === 'external' ? externalStatus(data) : null;
  const write = (action, extra = {}) => call({ section, action, revision: data.revision, ...extra }, {
    save_draft: 'Saving draft', publish: 'Publishing', discard: 'Discarding draft', restore: 'Restoring',
  }[action]);

  async function saveDraft() {
    if (await write('save_draft', { values })) setNotice({ text: 'Draft saved. Visitors still see the published version.' });
  }

  return (
    <section className="tm-panel" aria-labelledby="tm-content-title">
      <div className="tm-heading-row">
        <div>
          <h2 id="tm-content-title">Website content</h2>
          <p>Change text and photos as a draft, preview it, then publish.</p>
        </div>
      </div>
      {data?.sections && (
        <div className="tm-content-picker">
          <div className="tm-chips" role="group" aria-label="Part of the website">
            {Object.entries(data.sections).map(([key, label]) => (
              <button key={key} type="button" aria-pressed={key === section} disabled={!!busy && busy !== 'Loading'} onClick={() => {
                if (key === section) return;
                if (dirty && !window.confirm('You have unsaved changes. Leave this section without saving?')) return;
                setSection(key);
              }}>{label}</button>
            ))}
          </div>
          {sectionHelp[section] && <p className="tm-help">{sectionHelp[section]}</p>}
        </div>
      )}
      {!data && !notice && <p className="tm-empty" role="status">Loading content…</p>}
      {notice?.error && !data && <p className="tm-message" role="alert">{notice.text} <button type="button" className="tm-button" onClick={() => call(null, 'Loading')}>Try again</button></p>}
      {mode === 'external' && data.editor_only && (
        <div className="tm-content-form">
          <p className="tm-content-state"><span className="tm-tag" data-tone={status.tone}>{status.label}</span></p>
          <p className="tm-help">{section === 'opening_times'
            ? 'Set regular opening hours in Shop details. Preview the schedule before publishing.'
            : 'Click the words or photos on your site to change them. Preview and publish from the editor. Inkfire manages the layout.'}</p>
          <div className="tm-actions tm-content-actions">
            <a className="tm-button tm-primary" href={status.editorUrl}>{section === 'opening_times' ? 'Edit weekly hours' : 'Edit site'}</a>
          </div>
        </div>
      )}
      {mode === 'external' && !data.editor_only && (
        <div className="tm-content-form">
          <p className="tm-content-state">
            <span className="tm-tag" data-tone={status.tone}>{status.label}</span>
            <span> {status.detail || (status.canPublish ? '' : 'No unpublished changes. Customers see what is on your site now.')}</span>
          </p>
          <ol className="tm-content-steps">
            <li><b>Edit on the storefront</b> opens your website in a new tab with editing switched on. Click any words or photo to change them.</li>
            <li>Your changes are kept as a draft. Customers cannot see them yet.</li>
            <li>Come back here to <b>Preview draft</b>, then <b>Publish</b> it or throw it away.</li>
          </ol>
          <div className="tm-actions tm-content-actions">
            <a className="tm-button tm-primary" href={status.editorUrl} target="_blank" rel="noopener">
              <ExternalLink size={16} aria-hidden="true" /> Edit on the storefront
            </a>
            <a className={'tm-button' + (status.canPublish ? '' : ' tm-disabled')} aria-disabled={!status.canPublish} href={status.canPublish ? data.preview_url : undefined}
              target="_blank" rel="noopener" onClick={event => { if (!status.canPublish) event.preventDefault(); }}>
              <ExternalLink size={16} aria-hidden="true" /> Preview draft
            </a>
            <button type="button" className="tm-button" disabled={!!busy || !status.canPublish}
              onClick={async () => { if (await write('publish')) setNotice({ text: 'Published. Visitors now see these changes.' }); }}>Publish</button>
            {status.canPublish && <button type="button" className="tm-button" disabled={!!busy}
              onClick={() => { if (window.confirm('Throw this draft away? The published version stays as it is.')) write('discard'); }}>Discard draft</button>}
            <button type="button" className="tm-button" disabled={!!busy} onClick={() => call(null, 'Loading')}>Refresh</button>
            {notice?.conflict && <button type="button" className="tm-button" onClick={() => call(null, 'Loading')}>Reload</button>}
          </div>
          <p role="status">{busy && busy !== 'Loading' ? busy + '…' : !notice?.error && notice?.text}</p>
          {notice?.error && <p role="alert" className="tm-error-text">{notice.text}</p>}
        </div>
      )}
      {mode === 'form' && values && (
        <form className="tm-content-form" onSubmit={event => { event.preventDefault(); saveDraft(); }}>
          <p className="tm-content-state">
            <span className="tm-tag" data-tone={data.draft ? 'preparing' : 'ready'}>{data.draft ? 'Draft not published' : 'Published'}</span>
            {data.draft && <span> Draft saved {data.draft_saved_at}</span>}
            {dirty && <span> · Unsaved changes</span>}
          </p>
          <p className="tm-help">Save draft keeps your changes private. Customers see them only after you press Publish.</p>
          <fieldset className="tm-content-fields" disabled={!!busy}>
            <legend className="tm-visually-hidden">{data.label}</legend>
            {data.fields.map(field => field.type === 'list' ? (
              <ListField key={field.key} field={field} value={values[field.key]} images={images}
                setImage={(id, url) => setImages(previous => ({ ...previous, [id]: url }))}
                onChange={next => setValues(previous => ({ ...previous, [field.key]: next }))} />
            ) : (
              <Field key={field.key} id={'tm-content-' + field.key} field={field} value={values[field.key]} images={images}
                setImage={(id, url) => setImages(previous => ({ ...previous, [id]: url }))}
                onChange={next => setValues(previous => ({ ...previous, [field.key]: next }))} />
            ))}
          </fieldset>
          <div className="tm-actions tm-content-actions">
            <button className="tm-button" disabled={!!busy || !dirty}>Save draft</button>
            <a className={'tm-button' + (data.draft && !dirty ? '' : ' tm-disabled')} aria-disabled={!data.draft || dirty} href={data.draft && !dirty ? data.preview_url : undefined}
              target="_blank" rel="noopener" onClick={event => { if (!data.draft || dirty) event.preventDefault(); }}>
              <ExternalLink size={16} aria-hidden="true" /> Preview draft
            </a>
            <button type="button" className="tm-button tm-primary" disabled={!!busy || !data.draft || dirty}
              onClick={async () => { if (await write('publish')) setNotice({ text: 'Published. Visitors now see these changes.' }); }}>Publish</button>
            {data.draft && <button type="button" className="tm-button" disabled={!!busy}
              onClick={() => { if (window.confirm('Throw this draft away? The published version stays as it is.')) write('discard'); }}>Discard draft</button>}
            {notice?.conflict && <button type="button" className="tm-button" onClick={() => call(null, 'Loading')}>Reload</button>}
          </div>
          {dirty && <p className="tm-help">Save the draft before you preview or publish.</p>}
          <p role="status">{busy && busy !== 'Loading' ? busy + '…' : !notice?.error && notice?.text}</p>
          {notice?.error && <p role="alert" className="tm-error-text">{notice.text}</p>}
        </form>
      )}
      {data && !data.editor_only && (
        <section className="tm-content-history" aria-labelledby="tm-content-history">
          <h3 id="tm-content-history">Earlier versions</h3>
          {data.history.length ? (
            <ul>
              {data.history.map(entry => (
                <li key={entry.id}>
                  <span>Replaced {entry.published_at}{entry.author && ` by ${entry.author}`}</span>
                  <button type="button" className="tm-button" disabled={!!busy} onClick={async () => {
                    if (dirty && !window.confirm('Restoring replaces your unsaved changes. Continue?')) return;
                    if (await write('restore', { history_id: entry.id })) setNotice({ text: 'That version is now your draft. Preview it, then publish to bring it back.' });
                  }}><RotateCcw size={16} aria-hidden="true" /> Restore as draft</button>
                </li>
              ))}
            </ul>
          ) : <p className="tm-help">Each time you publish, the version it replaces is kept here. The last ten are kept.</p>}
        </section>
      )}
    </section>
  );
}
