import assert from 'node:assert/strict';
import test from 'node:test';
import { managerRequest } from './wp-request.js';
import { orderLane, restChild, withParams, actionLabel, classifyFailure, nextPrepMinutes, changedKeys } from './desk.js';

test('restChild extends a pretty REST path', () => {
  assert.equal(restChild('https://shop.test/wp-json/ttos/v1/manager/orders', '12'), 'https://shop.test/wp-json/ttos/v1/manager/orders/12');
});
test('restChild extends a query-string REST route and keeps other params', () => {
  const url = new URL(restChild('https://shop.test/?rest_route=%2Fttos%2Fv1%2Fmanager%2Forders&x=1', '12'));
  assert.equal(url.searchParams.get('rest_route'), '/ttos/v1/manager/orders/12');
  assert.equal(url.searchParams.get('x'), '1');
});
test('withParams adds query values without dropping the REST route', () => {
  const url = new URL(withParams('https://shop.test/?rest_route=%2Fttos%2Fv1%2Fmanager%2Forders', { view: 'new', page: 2 }));
  assert.equal(url.searchParams.get('rest_route'), '/ttos/v1/manager/orders');
  assert.equal(url.searchParams.get('view'), 'new');
  assert.equal(url.searchParams.get('page'), '2');
});
test('actionLabel names each stage change in kitchen words', () => {
  assert.equal(actionLabel('ttos-accepted'), 'Accept');
  assert.equal(actionLabel('ttos-prepping'), 'Start cooking');
  assert.equal(actionLabel('ttos-ready'), 'Mark ready');
  assert.equal(actionLabel('ttos-out'), 'Out for delivery');
  assert.equal(actionLabel('completed', 'collection'), 'Collected');
  assert.equal(actionLabel('completed', 'delivery'), 'Delivered');
  assert.equal(actionLabel('cancelled'), 'Cancel order');
});
test('classifyFailure tells offline from conflict, busy and access problems', () => {
  assert.equal(classifyFailure({ name: 'AbortError' }), 'offline');
  assert.equal(classifyFailure(new TypeError('Failed to fetch')), 'offline');
  assert.equal(classifyFailure({ status: 409 }), 'conflict');
  assert.equal(classifyFailure({status:502,code:'OUTCOME_UNKNOWN'}),'unknown');
  assert.equal(classifyFailure({ status: 423 }), 'busy');
  assert.equal(classifyFailure({ status: 403 }), 'denied');
  assert.equal(classifyFailure({ status: 400 }), 'invalid');
});
test('an empty error response to a staff mutation preserves an unknown outcome',async()=>{
  const original=globalThis.fetch;
  globalThis.fetch=async()=>new Response('',{status:500});
  try {
    await assert.rejects(managerRequest('http://127.0.0.1/wp-json/takeaway-os/v1/manager/orders/T-DUMMY?branch_id=1','fixture',{status:'ttos-accepted'},new AbortController()),error=>error.code==='OUTCOME_UNKNOWN'&&classifyFailure(error)==='unknown');
  } finally {globalThis.fetch=original;}
});
test('all ambiguous mutation replies require checking the latest server state',async()=>{
  const original=globalThis.fetch;
  const endpoint='http://127.0.0.1/wp-json/takeaway-os/v1/manager/orders/T-DUMMY/refund?branch_id=1';
  try {
    for(const reply of [()=>new Response(JSON.stringify({code:'INTERNAL_ERROR'}),{status:500}),()=>new Response('truncated',{status:200}),()=>{throw new TypeError('Connection lost');}]) {
      globalThis.fetch=async()=>reply();
      await assert.rejects(managerRequest(endpoint,'fixture',{amount_pence:200,request_key:'fixture'},new AbortController()),error=>error.code==='OUTCOME_UNKNOWN');
    }
    globalThis.fetch=async()=>new Response(JSON.stringify({code:'ORDER_CHANGED'}),{status:409});
    await assert.rejects(managerRequest(endpoint,'fixture',{amount_pence:200},new AbortController()),error=>error.code==='ORDER_CHANGED'&&error.status===409);
  } finally {globalThis.fetch=original;}
});
test('nextPrepMinutes keeps a sensible default and bounds', () => {
  assert.equal(nextPrepMinutes(''), 15);
  assert.equal(nextPrepMinutes('0'), 1);
  assert.equal(nextPrepMinutes('900'), 600);
  assert.equal(nextPrepMinutes('20'), 20);
});
test('changedKeys compares values including lists', () => {
  assert.deepEqual(changedKeys({ a: '1', b: [1, 2], c: 'x' }, { a: '1', b: [2, 1], c: 'y' }), ['b', 'c']);
  assert.deepEqual(changedKeys({ a: '1' }, { a: '1' }), []);
});

test('the live board keeps accepted tickets visible until cooking starts', () => {
  for (const stage of ['pending','processing','on-hold']) assert.equal(orderLane(stage),'new');
  assert.equal(orderLane('ttos-accepted'),'cooking');
  assert.equal(orderLane('ttos-prepping'),'cooking');
  for (const stage of ['ttos-ready','ttos-out']) assert.equal(orderLane(stage),'ready');
});

test('scheduled tickets start the wait clock on kitchen release and retain original elapsed time', async () => {
  const { stageClock } = await import('./desk.js');
  const clock=stageClock({stage:'processing',times:{placed:60,released:3600}},3720);
  assert.equal(clock.minutes,2);
  assert.equal(clock.total,61);
});

test('only a matching native poll challenge confirms the board is fresh', async () => {
  const {verifiedBoard}=await import('./desk.js');
  const board={orders:[],server_ts:1700000000,poll_key:'previous'};
  assert.equal(verifiedBoard(board,'current'),false);
  assert.equal(verifiedBoard({...board,poll_key:'current'},'current'),true);
  assert.equal(verifiedBoard({...board,server_ts:undefined},'current'),false);
  assert.equal(verifiedBoard({...board,orders:null},'previous'),false);
  assert.equal(verifiedBoard(board),true);
});

test('watchdog expires at 60 elapsed seconds including device sleep and clock shifts', async () => {
  const {boardIsStale}=await import('./desk.js');
  const last={wall:1000000,monotonic:1000};
  assert.equal(boardIsStale(last,1059999,60999),false);
  assert.equal(boardIsStale(last,1060000,1200),true);
  assert.equal(boardIsStale(last,999000,61000),true);
  assert.equal(boardIsStale({wall:1060000,monotonic:61000},1061000,62000),false);
});
