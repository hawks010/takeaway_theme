export const segments = {
  all: 'All customers',
  new: 'New',
  returning: 'Returning',
  lapsed: 'Lapsed',
  optedIn: 'Email opted in',
}

export const audiences = {
  lapsed: 'Lapsed customers',
  returning: 'Returning customers',
  optedIn: 'All email subscribers',
}

export function customerSegment(customer) {
  if (customer.daysSinceOrder >= 60) return 'lapsed'
  return customer.orderCount > 1 ? 'returning' : 'new'
}

export function filterCustomers(customers, segment, query = '') {
  const search = query.trim().toLowerCase()
  return customers.filter(customer =>
    (segment === 'all' ||
      (segment === 'optedIn' ? customer.consent === 'opted-in' : customerSegment(customer) === segment)) &&
    (customer.name.toLowerCase().includes(search) || customer.email.toLowerCase().includes(search)),
  )
}

export function audienceFor(customers, segment) {
  if (!Object.hasOwn(audiences, segment)) return []
  return filterCustomers(customers, segment).filter(customer => customer.consent === 'opted-in')
}

export function validateDraft({ name, segment, offerType, amount, days }, customers) {
  if (!name.trim() || name.trim().length > 80) return 'Enter a campaign name of up to 80 characters.'
  if (!Object.hasOwn(audiences, segment) || !audienceFor(customers, segment).length) {
    return 'Choose an audience with at least one customer opted in to email.'
  }
  if (offerType !== 'fixed' && offerType !== 'percent') return 'Choose a discount type.'
  const offer = Number(amount)
  if (!/^\d+(\.\d{1,2})?$/.test(String(amount)) || offer <= 0 || offer > (offerType === 'percent' ? 100 : 500)) {
    return offerType === 'percent' ? 'Enter a discount above 0 and up to 100%.' : 'Enter a discount above £0 and up to £500.'
  }
  if (!Number.isInteger(Number(days)) || Number(days) < 1 || Number(days) > 90) {
    return 'Enter an expiry from 1 to 90 days.'
  }
  return null
}

export const money = new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' }).format
const formatDate = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' })
export const dateLabel = iso => formatDate.format(new Date(iso))
