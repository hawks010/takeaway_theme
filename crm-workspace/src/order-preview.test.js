import assert from 'node:assert/strict';
import test from 'node:test';
import { loadOrders, OrderAccessError } from './order-preview.js';

const endpoint = 'https://fixture.invalid/?rest_route=%2Fttos%2Fv1%2Fmanager%2Forders';

test('loads a page with a WordPress nonce, preserving a query-string REST route', async () => {
  const data = { orders: [], page: 2, has_more: false };
  const signal = new AbortController().signal;
  const result = await loadOrders(endpoint, 'fixture-nonce', 2, signal, (url, options) => {
    assert.equal(url.searchParams.get('rest_route'), '/ttos/v1/manager/orders');
    assert.equal(url.searchParams.get('page'), '2');
    assert.equal(options.credentials, 'same-origin');
    assert.equal(options.cache, 'no-store');
    assert.equal(options.headers['X-WP-Nonce'], 'fixture-nonce');
    assert.equal(options.signal, signal);
    return { ok: true, json: () => data };
  });
  assert.deepEqual(result, data);
});

test('lost authorization is not represented as an empty queue', async () => {
  for (const status of [401, 403]) {
    await assert.rejects(loadOrders(endpoint, '', 1, undefined, () => ({ status })), OrderAccessError);
  }
});

test('service errors and malformed data fail visibly', async () => {
  await assert.rejects(loadOrders(endpoint, '', 1, undefined, () => ({ status: 503 })), /request failed/);
  await assert.rejects(loadOrders(endpoint, '', 1, undefined, () => ({
    ok: true, json: () => ({ orders: [], page: 2, has_more: false }),
  })), /Unexpected order response/);
});
