import assert from 'node:assert/strict';
import test from 'node:test';
import {pollPhase, schedulePolling} from './polling.js';

test('stable per-venue phases distribute the first scheduled reads',()=>{
  const venues=Array.from({length:25},(_,i)=>`https://shop-${i+1}.test/wp-json/manager/orders`);
  const phases=venues.map(key=>pollPhase(key));
  assert.ok(new Set(phases).size>=24);
  assert.ok(phases.every(value=>value>=0&&value<4000));
  assert.deepEqual(venues.map(key=>pollPhase(key)),phases);
});

test('optional polling pauses while hidden, refreshes on return and cleans up',t=>{
  t.mock.timers.enable({apis:['Date','setTimeout'],now:10000});
  const prior=globalThis.document;
  globalThis.document=Object.assign(new EventTarget(),{hidden:false});
  let calls=0;
  const stop=schedulePolling('shop:notifications',30000,()=>{calls++;});
  try {
    assert.equal(calls,1);
    document.hidden=true;
    t.mock.timers.tick(40000);
    assert.equal(calls,1);
    document.hidden=false;
    document.dispatchEvent(new Event('visibilitychange'));
    assert.equal(calls,2);
    document.dispatchEvent(new Event('visibilitychange'));
    assert.equal(calls,2);
    t.mock.timers.tick(30000);
    assert.equal(calls,3);
    stop();
    t.mock.timers.tick(90000);
    assert.equal(calls,3);
  } finally {stop();globalThis.document=prior;}
});

test('dedicated order board continues urgent reads while hidden',t=>{
  t.mock.timers.enable({apis:['Date','setTimeout'],now:10000});
  const prior=globalThis.document;
  globalThis.document=Object.assign(new EventTarget(),{hidden:true});
  let calls=0;
  const stop=schedulePolling('shop:orders',20000,()=>{calls++;},{visibleOnly:false});
  try {
    assert.equal(calls,1);
    t.mock.timers.tick(20000);
    assert.equal(calls,2);
    t.mock.timers.tick(20000);
    assert.equal(calls,3);
  } finally {stop();globalThis.document=prior;}
});
