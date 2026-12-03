export interface Picture { url: string; description: string }
export interface Option { label: string; body: string | null; image: Picture | null }
export interface Result { scores: Record<string, number>; explanation: string; explanation_image: Picture | null }
export interface Item {
    position: number; question_id: number; subject: string; topic: string; target_seconds: number; body: string; image: Picture | null; options: Option[];
    answer: string | null; flagged: boolean; locked: boolean; ms: number; at: number; result: Result | null;
}
export interface Change { position: number; answer: string | null; flagged: boolean; ms: number; at: number }

export const toChange = (i: Item): Change => ({ position: i.position, answer: i.answer, flagged: i.flagged, ms: Math.round(i.ms), at: i.at });

/** "2026-12-03" → "3 Des 2026" */
export const dayText = (date: string) => new Date(`${date}T00:00:00Z`).toLocaleDateString('id-ID', { timeZone: 'UTC', day: 'numeric', month: 'short', year: 'numeric' });

/** 546 → "9:06" */
export function clock(seconds: number): string {
    const s = Math.max(0, Math.floor(seconds));
    const h = Math.floor(s / 3600);
    const mm = Math.floor((s % 3600) / 60);
    return `${h ? `${h}:${String(mm).padStart(2, '0')}` : mm}:${String(s % 60).padStart(2, '0')}`;
}

/** 546 → "9 menit 6 detik" */
export function duration(seconds: number): string {
    const s = Math.max(0, Math.round(seconds));
    return [[Math.floor(s / 3600), 'jam'], [Math.floor((s % 3600) / 60), 'menit'], [s % 60, 'detik']].filter(([n]) => n).map(([n, u]) => `${n} ${u}`).join(' ') || '0 detik';
}

/** Antrean jawaban di browser. Isinya baru dihapus setelah server menyimpannya. */
export class AnswerQueue {
    private key: string;
    private memory: Record<number, Change> = {};

    constructor(userId: number, sessionId: number) {
        this.key = `jawaban-${userId}-${sessionId}`;
        try { this.memory = JSON.parse(localStorage.getItem(this.key) ?? '{}'); } catch { /* penyimpanan browser tidak bisa dipakai */ }
    }

    all(): Change[] { return Object.values(this.memory); }

    put(change: Change) { this.memory[change.position] = change; this.write(); }

    /** Buang yang sudah tersimpan, kecuali yang berubah lagi setelah dikirim. */
    done(sent: Change[]) {
        for (const c of sent) {
            const now = this.memory[c.position];
            if (now && now.at === c.at && now.ms === c.ms) delete this.memory[c.position];
        }
        this.write();
    }

    clear() { this.memory = {}; this.write(); }

    private write() {
        try {
            if (Object.keys(this.memory).length) localStorage.setItem(this.key, JSON.stringify(this.memory));
            else localStorage.removeItem(this.key);
        } catch { /* tetap ada di memori selama halaman terbuka */ }
    }
}

export class SendError extends Error {
    constructor(public status: number, public data: Record<string, any> = {}) { super(`HTTP ${status}`); }
}

/** Kirim ke server. status 0 berarti koneksi putus. */
export async function send(url: string, body: unknown, keepalive = false): Promise<Record<string, any>> {
    const token = /(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1] ?? '';
    let res: Response;
    try {
        res = await fetch(url, {
            method: 'POST', keepalive, body: JSON.stringify(body), signal: keepalive ? undefined : AbortSignal.timeout(15000),
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': decodeURIComponent(token) },
        });
    } catch { throw new SendError(0); }
    if (res.redirected) throw new SendError(401);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new SendError(res.status, data);
    return data;
}
