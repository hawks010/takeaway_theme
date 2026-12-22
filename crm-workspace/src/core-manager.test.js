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

test('VAT settings bind the authorized location for both REST URL forms',()=>{
  const payload={registered:true,vat_number:'GB 123456789',branch_id:99};
  for(const url of ['https://shop.test/wp-json/takeaway-os/v1/management/vat-registration?branch_id=2','https://shop.test/?rest_route=%2Ftakeaway-os%2Fv1%2Fmanagement%2Fvat-registration&branch_id=2']) assert.deepEqual(JSON.parse(managerBody(url,payload)),{...payload,branch_id:2});
});

test('Van status is available to permitted kitchen staff only when Food truck is enabled',()=>{
  assert.deepEqual(coreManagerViews({corePayments:'0',coreManagement:'',coreTruck:'1'}),[['kitchen','Kitchen tickets'],['truck-status','Van status']]);
  assert.ok(coreManagerViews({corePayments:'1',coreManagement:'1',coreTruck:'1'}).some(([id])=>id==='truck-status'));
  assert.ok(!coreManagerViews({corePayments:'1',coreManagement:'1',coreTruck:''}).some(([id])=>id==='truck-status'));
});
