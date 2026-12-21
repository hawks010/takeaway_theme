/** Stable per-shop/endpoint offset to spread scheduled reads across venues.
 * Initial critical reads remain immediate. Later reads keep their full cadence. */
export function pollPhase(key, windowMs = 4000) {
  let hash = 2166136261;
  for (const char of key) hash = Math.imul(hash ^ char.charCodeAt(0), 16777619);
  return (hash >>> 0) % windowMs;
}

/** Schedule one recurring read. Optional reads are paused while hidden; a
 * visible return triggers a fresh read without creating a second interval. */
const tabPhase = Math.floor(Math.random() * 2000);
export function schedulePolling(key, interval, load, { visibleOnly = true, immediate = true, initialDelay = 0 } = {}) {
  let timer, stopped = false, last = -Infinity;
  const phase = pollPhase(key) + tabPhase;
  function run() {
    if (stopped || (visibleOnly && document.hidden)) return;
    last = Date.now();
    return load();
  }
  function schedule(delay) {
    clearTimeout(timer);
    timer = setTimeout(() => {
      run();
      if (!stopped) schedule(interval);
    }, delay);
  }
  function visible() {
    if (document.hidden || stopped || Date.now() - last < 2000) return;
    run();
    schedule(interval + phase);
  }
  if (immediate && initialDelay === 0) run();
  schedule(immediate && initialDelay > 0 ? initialDelay + phase : interval + phase);
  document.addEventListener('visibilitychange', visible);
  return () => {
    stopped = true;
    clearTimeout(timer);
    document.removeEventListener('visibilitychange', visible);
  };
}
