import React, { useEffect, useRef, useState } from 'react'
import { ArrowLeft, ArrowRight, Check, CircleAlert, CircleCheck, ClipboardCheck } from 'lucide-react'
import { Heading, Pill } from './ui.jsx'
import { ContentFields } from './WebsiteContent.jsx'
import { businessReady, launchReadiness, sections } from './website.js'

const steps = ['Business details', 'Ordering', 'Readiness']
const businessFields = sections.find(section => section.id === 'business_info').fields
  .filter(field => field.required || ['address_2', 'town'].includes(field.key))

export default function LaunchSetup({ content, setContent, menu, setup, setSetup }) {
  const [business, setBusiness] = useState(() => content.business_info ?? {})
  const [methods, setMethods] = useState(() => ({ collection: setup.collection, delivery: setup.delivery }))
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const titleRef = useRef(null)
  const step = setup.step ?? 0
  const readiness = launchReadiness(content, menu, setup)

  useEffect(() => {
    titleRef.current?.focus({ preventScroll: true })
  }, [step])

  const go = next => {
    setError('')
    setNotice('')
    setSetup(current => ({ ...current, step: next }))
  }
  const continueStep = event => {
    event.preventDefault()
    if (step === 0) {
      if (!businessReady(business)) { setError('Enter a business name, valid email, phone, street address and postcode.'); return }
      setContent(current => ({ ...current, business_info: business }))
      go(1)
    } else if (step === 1) {
      if (!methods.collection && !methods.delivery) { setError('Choose delivery, collection, or both.'); return }
      setSetup(current => ({ ...current, ...methods, step: 2, orderingSaved: true, reviewSaved: false }))
      setError('')
    }
  }
  return <>
    <Heading title="Launch Setup" subtitle="Prepare a new takeaway website for review."><Pill tone="amber">Setup draft</Pill></Heading>
    <div className="builder-layout launch-layout">
      <nav aria-label="Launch steps" className="panel launch-steps">
        <div className="panel-head"><h2>Setup checklist</h2></div>
        <ol>{steps.map((label, index) => <li key={label}><button type="button" aria-current={step === index ? 'step' : undefined} onClick={() => go(index)}>
          <span className="step-number">{(index === 0 && readiness.business) || (index === 1 && readiness.ordering) ? <Check size={16} /> : index + 1}</span>
          <strong>{label}</strong>
        </button></li>)}</ol>
      </nav>
      <section className="panel" aria-labelledby="step-title">
        <div className="panel-head"><h2 ref={titleRef} tabIndex={-1} id="step-title">{steps[step]}</h2><span className="field-meta">Step {step + 1} of 3</span></div>
        {step < 2 ? <form className="editor-form section-form" onSubmit={continueStep}>
          {step === 0 ? <ContentFields fields={businessFields} values={business} onChange={(key, value) => setBusiness(current => ({ ...current, [key]: value }))} /> :
            <fieldset className="setup-methods"><legend>How will customers get their orders?</legend>
              <label className="checkbox-field"><input type="checkbox" checked={methods.collection} onChange={event => setMethods(current => ({ ...current, collection: event.target.checked }))} />Collection</label>
              <label className="checkbox-field"><input type="checkbox" checked={methods.delivery} onChange={event => setMethods(current => ({ ...current, delivery: event.target.checked }))} />Delivery</label>
            </fieldset>}
          {error && <p role="alert" className="form-error">{error}</p>}
          <div className="editor-actions">
            {step > 0 && <button className="button secondary" type="button" onClick={() => go(step - 1)}><ArrowLeft size={16} />Back</button>}
            <button className="button primary" type="submit">Save and continue<ArrowRight size={16} /></button>
          </div>
        </form> : <div className="section-form editor-form">
          <ul className="readiness-list">
            <ReadinessCheck passed={readiness.business} label="Business and contact details"><button className="text-button" onClick={() => go(0)}>Edit details</button></ReadinessCheck>
            <ReadinessCheck passed={readiness.ordering} label="Delivery or collection selected"><button className="text-button" onClick={() => go(1)}>Edit ordering</button></ReadinessCheck>
            <ReadinessCheck passed={readiness.dishes} label="At least one available dish"><a className="text-button" href="#menu">Open Menu Builder</a></ReadinessCheck>
          </ul>
          <p className="launch-boundary">Domain, checkout and payments still need staging checks. This preview cannot publish a site.</p>
          <div className="editor-actions">
            <button className="button secondary" onClick={() => go(1)}><ArrowLeft size={16} />Back</button>
            <button className="button primary" disabled={!readiness.ready} onClick={() => {
              setSetup(current => ({ ...current, reviewSaved: true }))
              setNotice('Review saved in this tab. Nothing was published.')
            }}><ClipboardCheck size={17} />Save review</button>
            <span role="status">{notice || (setup.reviewSaved && readiness.ready ? 'Setup review saved.' : '')}</span>
          </div>
        </div>}
      </section>
    </div>
  </>
}

function ReadinessCheck({ passed, label, children }) {
  const Icon = passed ? CircleCheck : CircleAlert
  return <li><span className={'metric-icon ' + (passed ? 'mint' : 'amber')}><Icon size={17} /></span>
    <div><strong>{label}</strong><small>{passed ? 'Complete' : 'Needs attention'}</small></div>{children}</li>
}
