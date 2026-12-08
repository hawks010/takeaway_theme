import React, { useState } from 'react'
import { Check, ChevronRight, Plus, Save, Trash2 } from 'lucide-react'
import { Heading, Pill } from './ui.jsx'
import { sections, weekdays } from './website.js'

const sectionGroups = [...new Set(sections.map(section => section.group))]
const homepageBlocks = [
  ['Hero', /^(hero_|primary_cta_|secondary_cta_)/],
  ['Featured dishes', /^featured_/],
  ['About and reasons to order direct', /^(about_|why_direct_)/],
  ['Closing call to action', /^bottom_cta_/],
  ['Booking', /booking/],
  ['Newsletter', /newsletter/],
  ['Visibility', /^show_(?!booking|newsletter)/],
]

function Field({ field, value, onChange }) {
  const { label, type, required } = field
  if (type === 'checkbox') {
    return <label className="checkbox-field"><input type="checkbox" checked={!!value} onChange={event => onChange(event.target.checked)} />{label}</label>
  }
  if (type === 'textarea') {
    return <label className="wide-field">{label}<textarea rows="3" value={value ?? ''} onChange={event => onChange(event.target.value)} maxLength={10000} /></label>
  }
  if (type === 'hours') {
    const hours = value ?? {}
    return <fieldset className="hours wide-field"><legend>{label}</legend>
      {weekdays.map(day => {
        const entry = hours[day] ?? {}
        const set = (key, next) => onChange({ ...hours, [day]: { ...entry, [key]: next } })
        return <fieldset key={day} className="hours-row"><legend>{day}</legend>
          <label className="checkbox-field"><input type="checkbox" checked={!!entry.closed} onChange={event => set('closed', event.target.checked)} />Closed</label>
          <label>Opens<input type="time" disabled={!!entry.closed} value={entry.open ?? ''} onChange={event => set('open', event.target.value)} /></label>
          <label>Closes<input type="time" disabled={!!entry.closed} value={entry.close ?? ''} onChange={event => set('close', event.target.value)} /></label>
        </fieldset>
      })}
    </fieldset>
  }
  if (type === 'list') {
    const items = value ?? []
    return <fieldset className="repeat-field wide-field"><legend>{label}</legend>
      {items.map((item, index) => <fieldset className="repeat-item" key={item.id}><legend>Entry {index + 1}</legend>
        <div className="fields-grid">{field.fields.map(child => <Field key={child.key} field={child} value={item[child.key]} onChange={next => onChange(items.map((other, i) => i === index ? { ...other, [child.key]: next } : other))} />)}</div>
        <button className="button quiet" type="button" onClick={() => onChange(items.filter((_, i) => i !== index))}><Trash2 size={16} />Remove entry {index + 1}</button>
      </fieldset>)}
      {items.length === 0 && <p>No entries yet.</p>}
      <button className="button secondary" type="button" onClick={() => onChange([...items, { id: crypto.randomUUID() }])}><Plus size={16} />Add entry</button>
    </fieldset>
  }
  return <label>{label}<input type={type} value={value ?? (type === 'color' ? '#222222' : '')} required={required} maxLength={500} onChange={event => onChange(event.target.value)} /></label>
}

export function ContentFields({ fields, values, onChange }) {
  return <div className="fields-grid">
    {fields.map(field => <Field key={field.key} field={field} value={values[field.key]} onChange={value => onChange(field.key, value)} />)}
  </div>
}

export default function WebsiteContent({ content, setContent }) {
  const [id, setId] = useState('homepage')
  const [drafts, setDrafts] = useState({})
  const [notice, setNotice] = useState('')
  const section = sections.find(item => item.id === id)
  const values = drafts[id] ?? content[id] ?? {}
  const changeSection = key => { setId(key); setNotice('') }
  const onChange = (key, value) => {
    setDrafts(current => ({ ...current, [id]: { ...values, [key]: value } }))
    setNotice('')
  }
  return <>
    <Heading title="Website Content" subtitle="Pages, business details and storefront content." />
    <div className="builder-layout content-layout">
      <aside className="panel content-nav">
        <div className="panel-head"><h2>Website sections</h2></div>
        {sectionGroups.map(group => <div className="content-group" key={group}>
          <h3>{group}</h3>
          {sections.filter(item => item.group === group).map(item => <button key={item.id} aria-current={id === item.id ? 'true' : undefined} onClick={() => changeSection(item.id)}>
            <span>{item.label}</span>{drafts[item.id] && <span className="unsaved-dot" aria-label="Unsaved edits" />}<ChevronRight size={15} />
          </button>)}
        </div>)}
      </aside>
      <div className="content-select"><label htmlFor="website-section">Website section</label><select id="website-section" value={id} onChange={event => changeSection(event.target.value)}>
        {sectionGroups.map(group => <optgroup key={group} label={group}>{sections.filter(item => item.group === group).map(item => <option key={item.id} value={item.id}>{item.label}{drafts[item.id] ? ' (unsaved)' : ''}</option>)}</optgroup>)}
      </select></div>
      <section className="panel" aria-labelledby="section-title">
        <div className="panel-head"><h2 id="section-title">{section.label}</h2><Pill tone={drafts[id] ? 'amber' : 'neutral'}>{drafts[id] ? 'Unsaved edits' : 'Website draft'}</Pill></div>
        <form className="editor-form section-form" onSubmit={event => {
          event.preventDefault()
          setContent(current => ({ ...current, [id]: values }))
          setDrafts(current => Object.fromEntries(Object.entries(current).filter(([key]) => key !== id)))
          setNotice(section.label + ' saved in this tab.')
        }}>
          {id === 'homepage' ? homepageBlocks.map(([title, keys]) => <fieldset className="content-block" key={title}>
            <legend>{title}</legend><ContentFields fields={section.fields.filter(field => keys.test(field.key))} values={values} onChange={onChange} />
          </fieldset>) : <ContentFields fields={section.fields} values={values} onChange={onChange} />}
          <div className="editor-actions"><button className="button primary"><Save size={16} />Save section</button>
            {drafts[id] && <button type="button" className="button secondary" onClick={() => {
              setDrafts(current => Object.fromEntries(Object.entries(current).filter(([key]) => key !== id)))
              setNotice('Unsaved changes discarded.')
            }}>Discard changes</button>}
            <span role="status">{notice && <><Check size={15} /> {notice}</>}</span>
          </div>
        </form>
      </section>
    </div>
  </>
}
