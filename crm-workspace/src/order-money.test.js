import test from 'node:test';
import assert from 'node:assert/strict';
import { refundAmount } from './order-money.js';

const items = [{ id: 1, unit: 4.95 }, { id: 2, unit: 1.5 }];

test('item refunds add up in pennies', () => {
  assert.equal(refundAmount({ mode: 'items', lines: { 1: 2, 2: 1 } }, items, 20), 11.4);
});

test('whole order refunds what is left', () => {
  assert.equal(refundAmount({ mode: 'all', lines: {} }, items, 8.45), 8.45);
});

test('custom amount is capped at what is left', () => {
  assert.equal(refundAmount({ mode: 'custom', custom: '50', lines: {} }, items, 8.45), 8.45);
  assert.equal(refundAmount({ mode: 'custom', custom: '', lines: {} }, items, 8.45), 0);
  assert.equal(refundAmount({ mode: 'custom', custom: 'abc', lines: {} }, items, 8.45), 0);
});

 test('native item refunds use server penny schedules for discounted quantities',()=>{
  const items=[{id:1,unit:4.50,refund_amounts_pence:[0,399,799]},{id:2,unit:2,refund_amounts_pence:[0,175]}];
  assert.equal(refundAmount({mode:'items',lines:{1:2,2:1}},items,20),9.74);
 });
