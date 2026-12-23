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
  if (status === 'completed') return method === 'collection' ? 'Collected' : method==='counter'||method==='table'?'Served':'Delivered';
  return labels[status] ?? status;
}

export function classifyFailure(error) {
  if (error?.code === 'OUTCOME_UNKNOWN') return 'unknown';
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

export function orderLane(stage, native = false) {
  if (stage === 'scheduled') return 'scheduled';
  if (stage === 'ttos-prepping' || (!native && stage === 'ttos-accepted')) return 'cooking';
  if (stage === 'ttos-out' || stage === 'ttos-ready') return 'ready';
  return 'new';
}

// How long an order has sat at its current stage, and whether it is past the time promised.
const clockStages = {
  'ttos-prepping': ['Cooking', 'cooking'], 'ttos-ready': ['Ready', 'ready'], 'ttos-out': ['Out', 'out'], 'ttos-accepted': ['Accepted', 'accepted'],
};
export function stageClock(order, now) {
  const times = order.times || {};
  const [label, key] = clockStages[order.stage] || ['Waiting', 'placed'];
  const since = (order.stage==='processing' && times.released) || times[key] || times.placed;
  if (!since || !now) return null;
  const minutes = Math.max(0, Math.floor((now - since) / 60));
  const total = times.placed ? Math.max(0, Math.floor((now - times.placed) / 60)) : null;
  return { label, minutes, total, late: !!(order.promised_by && now > order.promised_by) };
}

export function minutesText(minutes) {
  if (minutes == null) return '';
  return minutes >= 60 ? Math.floor(minutes / 60) + ' h ' + (minutes % 60) + ' min' : minutes + ' min';
}

// Each stage with the minutes since the one before, for the order sheet.
export function timeline(times) {
  const steps = [['placed', 'Ordered'], ['accepted', 'Accepted'], ['cooking', 'Cooking'], ['ready', 'Ready'], ['out', 'Out'], ['done', 'Done']];
  const rows = [];
  let previous = null;
  for (const [key, label] of steps) {
    const at = times?.[key];
    if (at == null) continue;
    rows.push({ key, label, at, gap: previous != null ? Math.max(0, Math.round((at - previous) / 60)) : null });
    previous = at;
  }
  return rows;
}

// Server challenge prevents an HTTP cache from refreshing a native kitchen
// desk with a previous response. Legacy boards still require a valid clock.
export function verifiedBoard(response, pollKey = null) {
  return Boolean(response && Array.isArray(response.orders) && Number.isSafeInteger(response.server_ts)
    && response.server_ts > 0 && (pollKey === null || response.poll_key === pollKey));
}

export const BOARD_STALE_MS = 60000;
export function boardIsStale(last, wallNow, monotonicNow) {
  return Math.max(wallNow-last.wall, monotonicNow-last.monotonic) >= BOARD_STALE_MS;
}
