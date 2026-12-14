import test from 'node:test';
import assert from 'node:assert/strict';
import { stageClock, timeline, minutesText } from './desk.js';

test('clock counts from the start of the current stage', () => {
  const order = { stage: 'ttos-out', times: { placed: 1000, out: 2200 }, promised_by: 3000 };
  assert.deepEqual(stageClock(order, 2800), { label: 'Out', minutes: 10, total: 30, late: false });
  assert.equal(stageClock(order, 3100).late, true);
});

test('new orders count from when they were placed', () => {
  assert.equal(stageClock({ stage: 'processing', times: { placed: 0 + 60 } }, 660).minutes, 10);
  assert.equal(stageClock({ stage: 'processing', times: {} }, 660), null);
});

test('timeline skips missing stages and shows gaps', () => {
  const rows = timeline({ placed: 0, accepted: 120, cooking: null, ready: 960, out: 1080, done: 1980 });
  assert.deepEqual(rows.map(r => [r.label, r.gap]), [['Ordered', null], ['Accepted', 2], ['Ready', 14], ['Out', 2], ['Done', 15]]);
});

test('minutes read naturally', () => {
  assert.equal(minutesText(75), '1 h 15 min');
  assert.equal(minutesText(9), '9 min');
});
