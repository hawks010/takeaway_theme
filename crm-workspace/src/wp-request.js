import { useEffect, useState } from 'react';
import { managerBody } from './core-manager.js';

export async function managerRequest(endpoint, nonce, body, controller, timeoutMs = 10000) {
  const timeout = setTimeout(() => controller.abort(), timeoutMs);
  try {
    const encoded=managerBody(endpoint,body);
    let response;
    try { response = await fetch(endpoint, {
      method: body === null ? 'GET' : 'POST', credentials: 'same-origin', mode: 'same-origin', cache: 'no-store',
      headers: { 'X-WP-Nonce': nonce, 'Content-Type': 'application/json', Accept: 'application/json' },
      body: encoded, signal: controller.signal,
    }); } catch (failure) {
      if(body===null) throw failure;
      const error=new Error('The response was interrupted. Check the latest order or payment status before trying again.');
      error.code='OUTCOME_UNKNOWN'; throw error;
    }
    if (response.status === 401 || response.status === 403) {
      const denied = new Error('Access is unavailable. Reload the page and try again.');
      denied.status = response.status;
      throw denied;
    }
    let data;
    try { data = await response.json(); }
    catch (parseError) {
      if((body===null&&response.status<500)||(response.status>=400&&response.status<500)) throw parseError;
      const error = new Error(body===null?'The service is temporarily unavailable. Refresh and try again.':'The response was interrupted. Check the latest order or payment status before trying again.');
      error.status=response.status;
      error.code=body===null?'UPSTREAM_UNAVAILABLE':'OUTCOME_UNKNOWN';
      throw error;
    }
    if(body!==null&&response.status>=500) {
      const error=new Error('The response was interrupted. Check the latest order or payment status before trying again.');
      error.status=response.status;error.code='OUTCOME_UNKNOWN';throw error;
    }
    if (!response.ok) {
      const reference = typeof data.data?.reference === 'string' && /^[a-f0-9]{16}$/.test(data.data.reference) ? ' Support reference '+data.data.reference+'.' : '';
      const error = new Error((data.message || 'The request could not be completed. Try again.')+reference);
      error.status = response.status;
      error.code = data.code;
      error.field = data.data?.field;
      throw error;
    }
    return data;
  } finally {
    clearTimeout(timeout);
  }
}

export function useManagerRead(endpoint, nonce, query, method = 'POST', timeoutMs = 10000) {
  const [settled, setSettled] = useState(null);
  useEffect(() => {
    const controller = new AbortController();
    let unmounted = false;
    managerRequest(endpoint, nonce, method === 'GET' ? null : query, controller, timeoutMs)
      .then(data => {
        if (!unmounted) setSettled({ query, data });
      })
      .catch(error => {
        if (!unmounted) setSettled({ query, status: error.status, error: error.name === 'AbortError' || error.code === 'OUTCOME_UNKNOWN' ? 'The request was interrupted. Try again.' : error.message });
      });
    return () => {
      unmounted = true;
      controller.abort();
    };
  }, [endpoint, nonce, query, method, timeoutMs]);
  return settled?.query === query ? settled : null;
}
