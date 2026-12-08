export const reviewDate = '4 December 2026'

export const customers = [
  ['c01', 'Amelia Reed', 12, 248.90, '2026-12-04', 0, 'opted-in', 'Usually orders for collection.'],
  ['c02', 'Daniel Brooks', 8, 173.40, '2026-12-03', 1, 'opted-in', ''],
  ['c03', 'Priya Shah', 1, 24.50, '2026-12-02', 2, 'unknown', ''],
  ['c04', 'Ellie Morgan', 5, 118.70, '2026-11-29', 5, 'opted-out', ''],
  ['c05', 'Noah Patel', 2, 43.80, '2026-11-27', 7, 'opted-in', ''],
  ['c06', 'Imani Clarke', 4, 91.25, '2026-09-28', 67, 'opted-in', ''],
  ['c07', 'Jamie Ellis', 6, 144.60, '2026-09-19', 76, 'opted-out', ''],
  ['c08', 'Sofia Ahmed', 3, 57.60, '2026-09-11', 84, 'opted-in', ''],
].map(([id, name, orderCount, spend, lastOrder, daysSinceOrder, consent, note]) => ({
  id, name, orderCount, spend, lastOrder, daysSinceOrder, consent, note,
  email: name.toLowerCase().replace(' ', '.') + '@example.com',
}))

export const orders = [
  { id: '1048', customerId: 'c01', date: '2026-12-04', time: '18:42', method: 'Collection', stage: 'New', payment: 'Paid', total: 21.90, items: ['Classic Burger meal', 'Halloumi fries'] },
  { id: '1047', customerId: null, date: '2026-12-04', time: '18:37', method: 'Delivery', stage: 'Preparing', payment: 'Paid', total: 33.60, items: ['Chicken wrap meal × 2', 'Seasoned fries'] },
  { id: '1046', customerId: null, date: '2026-12-04', time: '18:29', method: 'Collection', stage: 'Ready', payment: 'Pay on collection', total: 18.40, items: ['Smash burger', 'Chicken bites'] },
  { id: '1041', customerId: 'c02', date: '2026-12-03', time: '19:03', method: 'Delivery', stage: 'Completed', payment: 'Paid', total: 27.80, items: ['Chicken shish wrap', 'Chicken bites', 'Seasoned fries'] },
  { id: '1037', customerId: 'c03', date: '2026-12-02', time: '18:51', method: 'Collection', stage: 'Completed', payment: 'Paid', total: 24.50, items: ['Classic Burger meal', 'Loaded fries'] },
  { id: '1030', customerId: 'c01', date: '2026-11-28', time: '19:12', method: 'Collection', stage: 'Completed', payment: 'Paid', total: 19.40, items: ['Halloumi wrap meal', 'Seasoned fries'] },
]
