import test from 'node:test';
import assert from 'node:assert/strict';
import {coreManagerViews} from './core-manager.js';

test('Core owner uses the same manager navigation for available native features',()=>{
  assert.deepEqual(coreManagerViews({corePayments:'1',coreManagement:'1'}).map(([id])=>id),['orders','kitchen','menu','overview','settings']);
});
test('Core kitchen staff cannot open finance or management tabs',()=>{
  assert.deepEqual(coreManagerViews({corePayments:'0',coreManagement:''}),[['kitchen','Kitchen tickets']]);
});
test('Management without finance excludes reports',()=>{
  assert.deepEqual(coreManagerViews({coreManagement:'1'}).map(([id])=>id),['orders','kitchen','menu','settings']);
});
