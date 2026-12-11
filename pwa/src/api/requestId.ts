// Request id per API call (docs/api/logging.md): sent as X-Request-Id, returned by the server in the response
// header and in every error body (requestId). With it, an error the user reports can be found in the server logs,
// the nginx access log and the audit log.

export const REQUEST_ID_HEADER = 'X-Request-Id';

/** UUID v4. crypto.randomUUID exists only in secure contexts (https, localhost), not on http://<LAN-IP>. */
export function newRequestId(): string {
  if (typeof crypto.randomUUID === 'function') return crypto.randomUUID();
  const bytes = crypto.getRandomValues(new Uint8Array(16));
  bytes[6] = ((bytes[6] ?? 0) & 0x0f) | 0x40;
  bytes[8] = ((bytes[8] ?? 0) & 0x3f) | 0x80;
  const hex = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

/** Failed calls go to the console with the request id, so a screenshot of the console is enough to find them. */
export function logFailedCall(method: string, path: string, requestId: string, status?: number): void {
  console.warn(`[api] ${method} ${path} failed`, { requestId, status });
}
