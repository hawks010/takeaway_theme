import { strict as assert } from 'node:assert'
import { test } from 'node:test'
import { audienceFor, customerSegment, filterCustomers, validateDraft } from './crm.js'
import { customers } from './fixtures.js'

const draft = { name: 'Come back this weekend', segment: 'lapsed', offerType: 'fixed', amount: '5', days: '14' }

test('the 60-day lapsed boundary takes precedence over returning', () => {
  assert.equal(customerSegment({ daysSinceOrder: 59, orderCount: 4 }), 'returning')
  assert.equal(customerSegment({ daysSinceOrder: 60, orderCount: 4 }), 'lapsed')
  assert.equal(customerSegment({ daysSinceOrder: 1, orderCount: 1 }), 'new')
})

test('user search matches name and email and intersects the selected segment', () => {
  assert.deepEqual(filterCustomers(customers, 'lapsed', '  CLARKE ').map(customer => customer.id), ['c06'])
  assert.equal(filterCustomers(customers, 'returning', 'imani.clarke@example.com').length, 0)
  assert.equal(filterCustomers(customers, 'all', 'no result').length, 0)
})

test('every Growth audience excludes opt-outs and unknown consent', () => {
  assert.deepEqual(audienceFor(customers, 'lapsed').map(customer => customer.id), ['c06', 'c08'])
  assert.deepEqual(audienceFor(customers, 'returning').map(customer => customer.id), ['c01', 'c02', 'c05'])
  assert.equal(audienceFor(customers, 'optedIn').length, 5)
  assert.deepEqual(audienceFor(customers, 'all'), [])
})

test('valid drafts require an eligible audience and a nonblank name', () => {
  assert.equal(validateDraft(draft, customers), null)
  assert.match(validateDraft(draft, []), /audience/i)
  assert.match(validateDraft({ ...draft, name: '  ' }, customers), /name/i)
})

test('discount and expiry validation rejects invalid type, precision, range and duration', () => {
  assert.match(validateDraft({ ...draft, amount: '0' }, customers), /discount/i)
  assert.match(validateDraft({ ...draft, amount: '5.001' }, customers), /discount/i)
  assert.match(validateDraft({ ...draft, amount: 'Infinity' }, customers), /discount/i)
  assert.match(validateDraft({ ...draft, offerType: 'percent', amount: '101' }, customers), /discount/i)
  assert.match(validateDraft({ ...draft, offerType: 'bad' }, customers), /type/i)
  assert.match(validateDraft({ ...draft, days: 1.5 }, customers), /expiry/i)
  assert.match(validateDraft({ ...draft, days: 91 }, customers), /expiry/i)
})
