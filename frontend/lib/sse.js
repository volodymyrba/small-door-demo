/**
 * Subscribe to a slot's SSE stream. Calls onUpdate() whenever the server
 * emits a `slot.updated` (or initial `sync`) event. Returns an unsubscribe fn.
 *
 * The Laravel SSE controller caps each connection at ~60s and the browser
 * EventSource auto-reconnects, so the stream stays warm without us doing
 * anything special.
 */
export function subscribeToSlot(slotId, apiBase, onUpdate) {
  if (typeof window === 'undefined' || !slotId) return () => {};

  const url = `${apiBase}/api/v1/slots/${slotId}/sse`;
  const es = new EventSource(url);

  const handler = (evt) => {
    try {
      const payload = JSON.parse(evt.data);
      console.log('[DEBUG] sse', { slotId, event: evt.type, payload });
      onUpdate(payload);
    } catch (e) {
      console.warn('[DEBUG] sse parse failed', e);
    }
  };

  es.addEventListener('sync', handler);
  es.addEventListener('slot.updated', handler);
  es.onerror = (e) => {
    console.warn('[DEBUG] sse error', e);
  };

  return () => es.close();
}
