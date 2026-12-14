// IndexedDB of the sync (docs/pwa/offline.md, section 3): outbox (events not yet confirmed by the server),
// rejected (events the server did not take, shown until seen) and the read model (last state from the server).
// Own small database without a library, like auth/storage.ts. An update may rewrite the outbox, never drop it.

const DB_NAME = 'tempo-sync';
const DB_VERSION = 1;
export const OUTBOX = 'outbox';
export const REJECTED = 'rejected';
export const READ_MODEL = 'readModel';

let opening: Promise<IDBDatabase> | undefined;

function database(): Promise<IDBDatabase> {
  opening ??= new Promise((resolve, reject) => {
    const request = indexedDB.open(DB_NAME, DB_VERSION);
    request.onupgradeneeded = () => {
      const db = request.result;
      if (!db.objectStoreNames.contains(OUTBOX)) db.createObjectStore(OUTBOX, { keyPath: 'eventId' });
      if (!db.objectStoreNames.contains(REJECTED)) db.createObjectStore(REJECTED, { keyPath: 'eventId' });
      if (!db.objectStoreNames.contains(READ_MODEL)) db.createObjectStore(READ_MODEL);
    };
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => { opening = undefined; reject(request.error); };
  });
  return opening;
}

function run<T>(store: string, mode: IDBTransactionMode, action: (s: IDBObjectStore) => IDBRequest): Promise<T> {
  return database().then((db) => new Promise<T>((resolve, reject) => {
    const t = db.transaction(store, mode);
    const request = action(t.objectStore(store));
    t.oncomplete = () => resolve(request.result as T);
    t.onerror = () => reject(t.error);
    t.onabort = () => reject(t.error);
  }));
}

export const all = <T>(store: string) => run<T[]>(store, 'readonly', (s) => s.getAll());
export const get = <T>(store: string, key: string) => run<T | undefined>(store, 'readonly', (s) => s.get(key));
export const put = (store: string, value: unknown, key?: string) => run<IDBValidKey>(store, 'readwrite', (s) => (key === undefined ? s.put(value) : s.put(value, key)));
export const del = (store: string, key: string) => run<undefined>(store, 'readwrite', (s) => s.delete(key));
export const clear = (store: string) => run<undefined>(store, 'readwrite', (s) => s.clear());
