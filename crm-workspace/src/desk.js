// Helpers shared by the Manager screens. Kept free of React so node --test can cover them.

export function restChild(endpoint, suffix) {
  const url = new URL(endpoint);
  const route = url.searchParams.get('rest_route');
  if (route !== null) {
    url.searchParams.set('rest_route', route.replace(/\/$/, '') + '/' + suffix);
  } else {
    url.pathname = url.pathname.replace(/\/$/, '') + '/' + suffix;
  }
  return url.href;
}

export function withParams(endpoint, params) {
  const url = new URL(endpoint);
  for (const [key, value] of Object.entries(params)) url.searchParams.set(key, String(value));
  return url.href;
}

const labels = {
  'ttos-accepted': 'Accept',
  'ttos-prepping': 'Start cooking',
  'ttos-ready': 'Mark ready',
  'ttos-out': 'Out for delivery',
  cancelled: 'Cancel order',
};

export function actionLabel(status, method = 'delivery') {
  if (status === 'completed') return method === 'collection' ? 'Collected' : 'Delivered';
  return labels[status] ?? status;
}

export function classifyFailure(error) {
  if (!error || error.name === 'AbortError' || error instanceof TypeError || error.status === undefined) return 'offline';
  if (error.status === 409) return 'conflict';
  if (error.status === 423) return 'busy';
  if (error.status === 401 || error.status === 403) return 'denied';
  return 'invalid';
}

export function nextPrepMinutes(value) {
  if (value === '' || value === undefined || value === null) return 15;
  const minutes = Number.parseInt(value, 10);
  if (!Number.isFinite(minutes)) return 15;
  return Math.min(600, Math.max(1, minutes));
}

function same(a, b) {
  if (Array.isArray(a) && Array.isArray(b)) return a.length === b.length && a.every((value, index) => same(value, b[index]));
  if (a && b && typeof a === 'object' && typeof b === 'object') return JSON.stringify(a) === JSON.stringify(b);
  return String(a ?? '') === String(b ?? '');
}

export function changedKeys(before, after) {
  return Object.keys(after).filter(key => !same(before[key], after[key]));
}

export function orderLane(stage) {
  if (stage === 'ttos-prepping') return 'cooking';
  if (stage === 'ttos-out' || stage === 'ttos-ready') return 'ready';
  return 'new';
}
