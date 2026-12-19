import test from 'node:test';
import assert from 'node:assert/strict';
import {coreManagerViews,managerBody} from './core-manager.js';

test('Core owner uses the same manager navigation for available native features',()=>{
  assert.deepEqual(coreManagerViews({corePayments:'1',coreManagement:'1'}).map(([id])=>id),['orders','kitchen','menu','customers','customers/tickets','overview','settings']);
});
test('Core kitchen staff cannot open finance or management tabs',()=>{
  assert.deepEqual(coreManagerViews({corePayments:'0',coreManagement:''}),[['kitchen','Kitchen tickets']]);
});
test('Management without finance excludes reports',()=>{
  assert.deepEqual(coreManagerViews({coreManagement:'1'}).map(([id])=>id),['orders','kitchen','menu','customers','customers/tickets','settings']);
});

test('Native manager writes use the selected server branch, legacy writes retain their body',()=>{
  assert.deepEqual(JSON.parse(managerBody('https://shop.test/wp-json/takeaway-os/v1/manager/customer?branch_id=2',{customer_id:'u:10',branch_id:99})),{customer_id:'u:10',branch_id:2});
  assert.deepEqual(JSON.parse(managerBody('https://shop.test/?rest_route=%2Ftakeaway-os%2Fv1%2Fmanager%2Fcustomer&branch_id=2',{customer_id:'u:10'})),{customer_id:'u:10',branch_id:2});
  assert.equal(managerBody('https://shop.test/wp-json/ttos/v1/manager/customer',{email:'test@example.invalid'}),'{"email":"test@example.invalid"}');
});
