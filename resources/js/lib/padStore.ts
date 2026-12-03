import type { Stroke } from '@/lib/scratchpad';

/**
 * Coretan disimpan di IndexedDB, terpisah dari antrean jawaban di localStorage.
 * Jadi coretan yang banyak tidak pernah menghabiskan tempat untuk jawaban.
 */
const STORE = 'kertas';
const closed = new Set<string>();
let opening: Promise<IDBDatabase> | null = null;

function open(): Promise<IDBDatabase> {
    opening ??= new Promise<IDBDatabase>((resolve, reject) => {
        const r = indexedDB.open('coretan', 1);
        r.onupgradeneeded = () => r.result.createObjectStore(STORE);
        r.onsuccess = () => resolve(r.result);
        r.onerror = () => reject(r.error);
    }).catch((e) => { opening = null; throw e; });
    return opening;
}

async function run<T>(mode: IDBTransactionMode, action: (s: IDBObjectStore) => IDBRequest<T>): Promise<T> {
    const db = await open();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, mode);
        const r = action(tx.objectStore(STORE));
        tx.oncomplete = () => resolve(r.result);
        tx.onabort = tx.onerror = () => reject(tx.error);
    });
}

export const padStore = {
    read: (user: number, session: number, position: number) => run<Stroke[] | undefined>('readonly', (s) => s.get([user, session, position])),

    async write(user: number, session: number, position: number, strokes: Stroke[]) {
        if (closed.has(`${user}/${session}`)) return;
        await run('readwrite', (s) => s.put(strokes, [user, session, position]));
    },

    /** Hapus semua coretan satu latihan. Kiriman yang datang belakangan diabaikan. */
    async drop(user: number, session: number) {
        closed.add(`${user}/${session}`);
        await run('readwrite', (s) => s.delete(IDBKeyRange.bound([user, session], [user, session, []]))).catch(() => {});
    },

    /** Hapus coretan dari latihan yang sudah tidak berjalan, misalnya karena waktunya habis saat browser ditutup. */
    async keepOnly(user: number, active: number[]) {
        const keys = await run('readonly', (s) => s.getAllKeys(IDBKeyRange.bound([user], [user, []]))).catch(() => []);
        const gone = new Set((keys as [number, number, number][]).map((k) => k[1]).filter((id) => !active.includes(id)));
        for (const id of gone) await run('readwrite', (s) => s.delete(IDBKeyRange.bound([user, id], [user, id, []]))).catch(() => {});
    },
};
