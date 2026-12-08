import { strict as assert } from 'node:assert'
import { test } from 'node:test'
import { businessReady, dishError, launchReadiness, moveDish, sections, starterMenu } from './website.js'

const classic = starterMenu[0].items[0]
const complete = { business_name: 'Test Kitchen', phone: '020 0000 0000', email: 'test@example.com', address_1: 'Test Street', postcode: 'E1 1AA' }

test('a category move preserves dish identity, fields and unrelated categories', () => {
  const moved = moveDish(starterMenu, 'burgers', 'sides', classic)
  assert.equal(moved[0].items.some(item => item.id === classic.id), false)
  assert.equal(moved[2].items.at(-1), classic)
  assert.equal(moved[1], starterMenu[1])
  assert.equal(starterMenu[0].items[0], classic)
  assert.equal(moveDish(starterMenu, 'burgers', 'missing', classic), starterMenu)
})

test('editing a dish in place leaves its position and updates only that row', () => {
  const updated = moveDish(starterMenu, 'burgers', 'burgers', { ...classic, available: false })
  assert.equal(updated[0].items.length, 3)
  assert.equal(updated[0].items[0].available, false)
  assert.equal(updated[0].items[1], starterMenu[0].items[1])
})

test('dish validation accepts sample groups and rejects malformed charges and selection rules', () => {
  assert.equal(dishError(classic), '')
  assert.match(dishError({ ...classic, name: '   ' }), /name/i)
  assert.match(dishError({ ...classic, price: '4.005' }), /price/i)
  assert.match(dishError({ ...classic, groups: [{ ...classic.groups[0], minimum: 2 }] }), /limits/i)
  assert.match(dishError({ ...classic, groups: [{ ...classic.groups[0], maximum: 2 }] }), /limits/i)
  assert.match(dishError({ ...classic, groups: [{ ...classic.groups[0], choices: [{ name: 'Extra', price: '-1' }] }] }), /charge/i)
})

test('launch review requires saved business details, a service mode and a valid available dish', () => {
  const content = { business_info: complete }
  const setup = { collection: true, delivery: false, orderingSaved: true }
  assert.equal(businessReady(complete), true)
  assert.equal(businessReady({ ...complete, email: 'invalid' }), false)
  assert.equal(launchReadiness(content, starterMenu, setup).ready, true)
  assert.equal(launchReadiness(content, [], setup).ready, false)
  assert.equal(launchReadiness(content, [{ items: [{ ...classic, available: false }] }], setup).ready, false)
  assert.equal(launchReadiness(content, starterMenu, { ...setup, orderingSaved: false }).ready, false)
  assert.equal(launchReadiness(content, starterMenu, { ...setup, collection: false }).ready, false)
  assert.equal(launchReadiness({}, starterMenu, setup).ready, false)
})

test('each website section has distinct fields and includes all 13 backend content groups', () => {
  const expected = ['homepage', 'menu_page', 'business_info', 'opening_times', 'delivery_collection', 'contact_map', 'reviews', 'offers', 'social_links', 'footer', 'policies', 'banner', 'popup']
  assert.equal(new Set(sections.map(section => section.id)).size, sections.length)
  expected.forEach(id => assert.ok(sections.some(section => section.id === id)))
  sections.forEach(section => assert.equal(new Set(section.fields.map(field => field.key)).size, section.fields.length))
})
