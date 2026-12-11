// Typed access to the Tempo API.
// The types in ./generated are generated from the OpenAPI schema: npm run api:types
// (do not edit by hand).
//
// Default is the same origin as the PWA (locally via nginx, see ADR 0001): no base URL, no CORS.
// If the API lives on another domain (VITE_API_URL at build time), requests go there;
// the API must then allow the origin of the PWA via CORS_ALLOW_ORIGIN.
import createClient, { type Middleware } from 'openapi-fetch';
import type { paths } from './generated/schema';
import { logFailedCall, newRequestId, REQUEST_ID_HEADER } from './requestId';

const baseUrl = (import.meta.env.VITE_API_URL ?? '').replace(/\/+$/, '');

export const api = createClient<paths>({
  baseUrl,
  credentials: baseUrl ? 'include' : 'same-origin',
  headers: { Accept: 'application/json' },
});

// Every call carries its own request id (docs/api/logging.md); failures are logged with it.
const requestIds: Middleware = {
  onRequest({ request }) {
    request.headers.set(REQUEST_ID_HEADER, newRequestId());
    return request;
  },
  onResponse({ request, response }) {
    if (!response.ok) logFailedCall(request.method, new URL(request.url).pathname, request.headers.get(REQUEST_ID_HEADER) ?? '', response.status);
    return response;
  },
};
api.use(requestIds);
