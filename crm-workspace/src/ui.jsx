import React, { useEffect, useRef } from 'react'
import { X } from 'lucide-react'

export function Dialog({ title, children, onClose, className = '' }) {
  const ref = useRef(null)
  useEffect(() => {
    const dialog = ref.current
    dialog.showModal()
    dialog.querySelector('[data-initial-focus]')?.focus()
    return () => { if (dialog.open) dialog.close() }
  }, [])
  return <dialog ref={ref} className={className} aria-label={title} onClose={onClose}>{children}</dialog>
}

export function CloseDialog({ label }) {
  return <form method="dialog"><button className="icon-button" title={label} aria-label={label}><X size={20} /></button></form>
}

export function Heading({ title, subtitle, children }) {
  return <div className="page-heading"><div><h1>{title}</h1>{subtitle && <p>{subtitle}</p>}</div>{children}</div>
}

export function Pill({ children, tone = 'neutral' }) {
  return <span className={'pill ' + tone}>{children}</span>
}
