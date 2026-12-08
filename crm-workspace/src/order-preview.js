export class OrderAccessError extends Error {}

export async function loadOrders(endpoint, nonce, page, signal, request = fetch) {
  const url = new URL(endpoint);
  url.searchParams.set('page', String(page));
  const response = await request(url, {
    credentials: 'same-origin',
    mode: 'same-origin',
    cache: 'no-store',
    headers: { 'X-WP-Nonce': nonce, Accept: 'application/json' },
    signal,
  });
  if (response.status === 401 || response.status === 403) throw new OrderAccessError();
  if (!response.ok) throw new Error('Order request failed');
  const data = await response.json();
  if (!Array.isArray(data?.orders) || data.page !== page || typeof data.has_more !== 'boolean') {
    throw new Error('Unexpected order response');
  }
  return data;
}
