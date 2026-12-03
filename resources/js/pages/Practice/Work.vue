<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import type { Account } from '@/types';
import RichText from '@/lib/RichText.vue';
import ScratchPad from '@/lib/ScratchPad.vue';
import ZoomImage from '@/lib/ZoomImage.vue';
import { padStore } from '@/lib/padStore';
import { AnswerQueue, SendError, clock, duration, send, toChange, type Change, type Item } from '@/lib/practice';

const props = defineProps<{ id: number; title: string; feedback: 'akhir' | 'langsung'; limit: number | null; deadline: number | null; now: number; bookmarks: number[]; items: Item[] }>();

const url = `/latihan/${props.id}`;
const userId = usePage<{ user: Account }>().props.user.id;
const queue = new AnswerQueue(userId, props.id);
const items = ref<Item[]>([]);
const marked = reactive(new Set<number>());
const pos = ref(0);
const loaded = ref(false);
const state = ref<'saved' | 'saving' | 'offline' | 'login' | 'error'>('saved');
const message = ref('');
const busy = ref(false);
const left = ref<number | null>(null);
const finishDialog = ref<HTMLDialogElement>();
const exitDialog = ref<HTMLDialogElement>();
const panel = ref<HTMLElement>();
const scroller = ref<HTMLElement>();
const split = ref(false);

const item = computed(() => items.value[pos.value]);
const empty = computed(() => items.value.filter((i) => !i.answer).length);
const unsure = computed(() => items.value.filter((i) => i.flagged).length);
const low = computed(() => left.value !== null && left.value <= Math.max(30, (props.limit ?? 0) * 0.1));
const spent = computed(() => items.value.reduce((n, i) => n + i.ms, 0) / 1000);
const stateText = { saved: 'Tersimpan', saving: 'Menyimpan…', offline: 'Koneksi putus. Jawaban aman di browser ini.', login: 'Kamu sudah keluar. Muat ulang lalu masuk lagi.', error: 'Belum tersimpan, akan dicoba lagi.' };

let offset = 0;
let last = 0;
let hidden = document.hidden;
let ended = false;
let active = true;
let ticks = 0;
let timer: ReturnType<typeof setInterval> | undefined;
let saveTimer: ReturnType<typeof setTimeout> | undefined;
let flying: Promise<boolean> | null = null;

const serverNow = () => Date.now() + offset;

function load() {
    offset = props.now - Date.now();
    items.value = props.items.map((i) => ({ ...i }));
    props.bookmarks.forEach((b) => marked.add(b));
    // Jawaban di antrean browser yang lebih baru daripada data server.
    for (const c of queue.all()) {
        const i = items.value[c.position - 1];
        if (!i || i.locked) continue;
        i.ms = Math.max(i.ms, c.ms);
        if (c.at > i.at) Object.assign(i, { answer: c.answer, flagged: c.flagged, at: c.at });
    }
    const first = items.value.findIndex((i) => !i.answer);
    pos.value = Math.max(0, first);
    last = serverNow();
    loaded.value = true;
    timer = setInterval(tick, 1000);
    tick();
    if (queue.all().length) flush();
}

function tick() {
    if (ended || !loaded.value) return;
    const now = serverNow();
    const until = props.deadline ? Math.min(now, props.deadline) : now;
    let gap = Math.max(0, until - last);
    // Tanpa timer mundur, waktu saat tab disembunyikan atau laptop tidur tidak dihitung.
    if (!props.deadline && (hidden || gap > 5000)) gap = 0;
    if (!item.value.locked) item.value.ms += gap;
    last = now;
    if (props.deadline) {
        left.value = Math.ceil((props.deadline - now) / 1000);
        if (now >= props.deadline) return void finish();
    }
    ticks++;
    if (ticks % 10 === 0) keep();
    // Jika gagal terkirim, coba lagi tiap 3 detik.
    if (ticks % (state.value === 'offline' || state.value === 'error' ? 3 : 10) === 0) flush();
}

/** Catat soal yang sedang dibuka ke antrean browser. */
function keep() {
    if (item.value && !item.value.locked) queue.put(toChange(item.value));
}

function changed() {
    const i = item.value;
    i.at = Math.max(Math.round(serverNow()), i.at + 1);
    keep();
    state.value = 'saving';
    clearTimeout(saveTimer);
    saveTimer = setTimeout(flush, 300);
}

/** Kirim antrean. Satu kiriman dalam satu waktu. */
function flush(): Promise<boolean> {
    if (ended) return Promise.resolve(false);
    flying ??= push().finally(() => { flying = null; });
    return flying;
}

async function push(): Promise<boolean> {
    while (!ended) {
        const changes = queue.all();
        if (!changes.length) { state.value = 'saved'; return true; }
        try {
            await send(`${url}/simpan`, { items: changes });
            queue.done(changes);
        } catch (e) { failed(e as SendError); return false; }
    }
    return false;
}

function failed(e: SendError) {
    if (e.status === 409) return leave(e.data.status);
    state.value = e.status === 0 ? 'offline' : e.status === 401 || e.status === 419 ? 'login' : 'error';
}

function leave(status?: string) {
    if (ended) return;
    ended = true;
    clearInterval(timer);
    queue.clear();
    padStore.drop(userId, props.id);
    if (active) router.visit(status === 'cancelled' ? '/latihan' : `${url}/hasil`, { replace: true });
}

async function finish() {
    if (busy.value || ended) return;
    busy.value = true;
    message.value = '';
    keep();
    try {
        const r = await send(`${url}/kumpul`, { items: queue.all() });
        finishDialog.value?.close();
        leave(r.status);
    } catch (e) {
        failed(e as SendError);
        if (!ended) message.value = 'Belum terkumpul. Periksa koneksi, lalu coba lagi. Jawabanmu tetap ada di browser ini.';
    } finally { busy.value = false; }
}

function goTo(n: number) {
    if (n < 0 || n >= items.value.length || n === pos.value) return;
    tick();
    if (ended) return;
    keep();
    pos.value = n;
    nextTick(() => { panel.value?.focus({ preventScroll: true }); scrollTo({ top: 0 }); scroller.value?.scrollTo({ top: 0 }); });
}

function choose(label: string) {
    if (busy.value || item.value.locked || item.value.answer === label) return;
    item.value.answer = label;
    changed();
}

function flag() {
    if (busy.value || item.value.locked) return;
    item.value.flagged = !item.value.flagged;
    changed();
}

async function check() {
    const i = item.value;
    if (!i.answer || busy.value) return;
    tick();
    if (ended) return;
    busy.value = true;
    message.value = '';
    keep();
    const sent: Change[] = queue.all();
    try {
        const r = await send(`${url}/soal/${i.position}/periksa`, { items: sent });
        queue.done(sent);
        Object.assign(i, { locked: true, answer: r.answer, result: r.result });
        queue.done(queue.all().filter((c) => c.position === i.position));
    } catch (e) {
        failed(e as SendError);
        if (!ended) message.value = 'Pembahasan belum bisa dibuka. Periksa koneksi, lalu coba lagi.';
    } finally { busy.value = false; }
}

async function bookmark() {
    const i = item.value;
    try {
        const r = await send(`${url}/soal/${i.position}/tandai`, { on: !marked.has(i.question_id) });
        r.on ? marked.add(i.question_id) : marked.delete(i.question_id);
        message.value = '';
    } catch { message.value = 'Tanda belum tersimpan. Coba lagi.'; }
}

async function saveAndExit() {
    tick();
    keep();
    exitDialog.value?.close();
    if (await flush()) router.visit('/latihan');
    else if (!ended) message.value = 'Belum semua jawaban terkirim. Jawaban aman di browser ini, dan terkirim saat latihan dibuka lagi.';
}

function cancel() {
    if (busy.value) return;
    busy.value = true;
    router.post(`${url}/batal`, {}, {
        replace: true,
        onSuccess: () => { ended = true; queue.clear(); padStore.drop(userId, props.id); },
        onError: () => { message.value = 'Latihan belum dibatalkan. Coba lagi.'; },
        onFinish: () => { busy.value = false; },
    });
}

function keys(e: KeyboardEvent) {
    const el = e.target as HTMLElement;
    if (!loaded.value || busy.value || e.repeat || e.ctrlKey || e.metaKey || e.altKey || e.shiftKey || document.querySelector('dialog[open]') || el.closest('input,select,textarea')) return;
    const k = e.key.toLowerCase();
    if (/^[a-e]$/.test(k)) choose(k);
    else if (k === 'r') flag();
    else if (k === 'arrowleft') goTo(pos.value - 1);
    else if (k === 'arrowright') goTo(pos.value + 1);
    else return;
    e.preventDefault();
}

/** Kiriman terakhir saat tab ditutup atau disembunyikan. */
function parting() {
    if (ended || !loaded.value) return;
    keep();
    const changes = queue.all();
    if (changes.length) send(`${url}/simpan`, { items: changes }, true).then(() => queue.done(changes)).catch(() => {});
}
function visibility() {
    tick();
    hidden = document.hidden;
    last = serverNow();
    if (hidden) parting();
    else flush();
}

onMounted(() => {
    document.addEventListener('keydown', keys);
    document.addEventListener('visibilitychange', visibility);
    addEventListener('pagehide', parting);
    addEventListener('online', flush);
    // Tombol kembali di browser bisa menampilkan data lama, jadi ambil data terbaru dulu.
    router.reload({ onFinish: () => { if (active && !loaded.value && location.pathname === url) load(); } });
});
onBeforeUnmount(() => {
    if (!ended) tick();
    parting();
    active = false;
    clearInterval(timer);
    clearTimeout(saveTimer);
    document.removeEventListener('keydown', keys);
    document.removeEventListener('visibilitychange', visibility);
    removeEventListener('pagehide', parting);
    removeEventListener('online', flush);
});

const isTkp = computed(() => item.value.subject === 'TKP');
</script>

<template>
    <Head :title="title" />
    <p v-if="!loaded" class="p-8 text-center text-muted" role="status">Memuat latihan…</p>
    <div v-else :class="split ? 'flex h-dvh flex-col overflow-hidden' : 'min-h-screen'">
        <header class="sticky top-0 z-10 flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line bg-card px-4 py-2">
            <div class="min-w-0 flex-1 basis-40">
                <h1 class="truncate text-base">{{ title }}</h1>
                <p class="text-sm" role="status" :class="state === 'saved' || state === 'saving' ? 'text-muted' : 'font-semibold text-bad'">{{ stateText[state] }}</p>
            </div>
            <div role="timer" class="rounded-lg px-3 py-1 text-center tabular-nums" :class="low ? 'bg-bad-soft text-bad' : 'bg-soft'">
                <span class="block text-xs">{{ left === null ? 'Waktu terpakai' : low ? 'Hampir habis' : 'Sisa waktu' }}</span>
                <b class="text-xl">{{ clock(left ?? spent) }}</b>
            </div>
            <div class="flex gap-2 max-sm:w-full max-sm:*:flex-1 max-sm:*:px-2">
                <button class="btn" :aria-pressed="split" :class="{ 'border-brand bg-soft': split }" @click="split = !split">Coret-coret</button>
                <button class="btn" @click="exitDialog?.showModal()">Keluar</button>
                <button class="btn btn-brand" @click="message = ''; finishDialog?.showModal()">Kumpulkan</button>
            </div>
        </header>
        <p v-if="low" class="sr-only" role="alert">Waktu hampir habis.</p>

        <div :class="split ? 'grid min-h-0 flex-1 grid-rows-2 md:grid-cols-2 md:grid-rows-1' : ''">
        <div ref="scroller" :class="{ 'min-h-0 min-w-0 overflow-y-auto': split }">
        <main class="mx-auto max-w-3xl p-4 pb-10">
            <section ref="panel" tabindex="-1" class="outline-none" :aria-label="`Soal ${item.position} dari ${items.length}`">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <b>Soal {{ item.position }} dari {{ items.length }}</b>
                    <span class="tag bg-soft">{{ item.subject }} · {{ item.topic }}</span>
                    <span class="text-sm tabular-nums" :class="item.ms / 1000 > item.target_seconds ? 'font-semibold text-bad' : 'text-muted'">Lama soal ini {{ clock(item.ms / 1000) }} · target {{ clock(item.target_seconds) }}<template v-if="item.ms / 1000 > item.target_seconds"> (lewat)</template></span>
                </div>
                <div class="mt-4 text-lg leading-relaxed"><RichText :text="item.body" /></div>
                <ZoomImage v-if="item.image" :key="item.image.url" :image="item.image" />

                <div class="mt-4 grid gap-2" role="group" aria-label="Pilihan jawaban" :class="{ 'sm:grid-cols-2': item.options.every((o) => o.image && !o.body) }">
                    <div v-for="o in item.options" :key="item.position + o.label" class="rounded-lg border-2" :class="item.answer === o.label ? 'border-brand bg-soft' : 'border-line bg-card'">
                        <button class="flex min-h-12 w-full items-start gap-3 rounded-lg p-3 text-left disabled:cursor-default" :class="{ 'hover:bg-soft': !item.locked }" :aria-pressed="item.answer === o.label" :disabled="item.locked || busy" @click="choose(o.label)">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full border-2 font-bold" :class="item.answer === o.label ? 'border-brand bg-brand text-on-brand' : 'border-muted'">{{ o.label.toUpperCase() }}</span>
                            <span class="min-w-0 flex-1 pt-0.5"><RichText v-if="o.body" :text="o.body" /><span v-else class="text-muted">Gambar {{ o.label.toUpperCase() }}</span></span>
                            <template v-if="item.result">
                                <span v-if="isTkp" class="tag" :class="item.result.scores[o.label] === 5 ? 'bg-ok-soft text-ok' : 'bg-page'">Skor {{ item.result.scores[o.label] }}</span>
                                <span v-else-if="item.result.scores[o.label] === 5" class="tag bg-ok-soft text-ok">Kunci</span>
                                <span v-else-if="item.answer === o.label" class="tag bg-bad-soft text-bad">Salah</span>
                            </template>
                        </button>
                        <div v-if="o.image" class="pb-2 pl-13"><ZoomImage :image="o.image" small /></div>
                    </div>
                </div>

                <div v-if="item.result" class="mt-4 rounded-lg bg-ok-soft p-4" role="status">
                    <b>Pembahasan</b>
                    <div class="mt-1"><RichText :text="item.result.explanation" /></div>
                    <ZoomImage v-if="item.result.explanation_image" :image="item.result.explanation_image" />
                </div>
                <button v-else-if="feedback === 'langsung'" class="btn mt-4" :disabled="!item.answer || busy" @click="check">Periksa dan lihat pembahasan</button>

                <p v-if="message" role="alert" class="mt-4 rounded-lg bg-warn-soft p-3 text-warn">{{ message }}</p>

                <div class="mt-5 flex flex-wrap gap-2">
                    <button class="btn" :disabled="pos === 0" @click="goTo(pos - 1)">← Sebelumnya</button>
                    <button class="btn btn-brand" :disabled="pos === items.length - 1" @click="goTo(pos + 1)">Berikutnya →</button>
                    <button class="btn" :aria-pressed="item.flagged" :class="{ 'border-warn bg-warn-soft text-warn': item.flagged }" :disabled="item.locked" @click="flag">{{ item.flagged ? 'Batal ragu' : 'Ragu-ragu' }}</button>
                    <button class="btn" :aria-pressed="marked.has(item.question_id)" @click="bookmark">{{ marked.has(item.question_id) ? '★ Ditandai' : '☆ Tandai' }}</button>
                </div>
            </section>

            <nav class="mt-6" aria-label="Nomor soal">
                <div class="flex flex-wrap gap-2">
                    <button v-for="(x, n) in items" :key="x.position" class="relative size-11 rounded-lg border-2 font-semibold tabular-nums" :class="[x.answer ? 'border-brand bg-brand text-on-brand' : 'border-line bg-card', n === pos ? 'outline-3 outline-offset-2 outline-ink' : '']" :aria-current="n === pos ? 'true' : undefined" :aria-label="`Soal ${x.position}${x.answer ? ', terjawab' : ', kosong'}${x.flagged ? ', ragu-ragu' : ''}`" @click="goTo(n)">
                        {{ x.position }}<span v-if="x.flagged" class="absolute -top-2 -right-2 grid size-5 place-items-center rounded-full border border-warn bg-warn-soft text-xs font-bold text-warn" aria-hidden="true">?</span>
                    </button>
                </div>
                <p class="mt-3 text-sm text-muted">Warna penuh = terjawab. Tanda ? = ragu-ragu.<span class="hidden md:inline"> Pintasan: A–E menjawab, panah kiri/kanan pindah soal, R ragu-ragu.</span></p>
            </nav>
        </main>
        </div>
        <ScratchPad v-if="split" :key="item.position" :user="userId" :session="id" :position="item.position" class="border-brand max-md:border-t-2 md:border-l" />
        </div>

        <dialog ref="finishDialog" class="m-auto w-[min(92vw,440px)] rounded-xl bg-card p-5 text-ink backdrop:bg-black/60" aria-labelledby="fd">
            <h2 id="fd">Kumpulkan jawaban?</h2>
            <p class="mt-2">{{ empty ? `${empty} soal belum dijawab.` : 'Semua soal sudah dijawab.' }}{{ unsure ? ` ${unsure} soal ditandai ragu.` : '' }}</p>
            <p v-if="message" role="alert" class="mt-3 text-bad">{{ message }}</p>
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <button class="btn" @click="finishDialog?.close()">Periksa lagi</button>
                <button class="btn btn-brand" :disabled="busy" @click="tick(); finish()">{{ busy ? 'Mengumpulkan…' : 'Ya, kumpulkan' }}</button>
            </div>
        </dialog>
        <dialog ref="exitDialog" class="m-auto w-[min(92vw,440px)] rounded-xl bg-card p-5 text-ink backdrop:bg-black/60" aria-labelledby="xd">
            <h2 id="xd">Keluar dari latihan?</h2>
            <p class="mt-2">{{ deadline ? `Timer tetap berjalan. Sisa ${duration(left ?? 0)}.` : 'Kamu bisa melanjutkannya nanti.' }} Latihan yang dibatalkan tidak dihitung.</p>
            <div class="mt-4 grid gap-2">
                <button class="btn btn-brand" @click="saveAndExit">Simpan dan keluar</button>
                <button class="btn" @click="exitDialog?.close()">Tetap di sini</button>
                <button class="btn text-bad" :disabled="busy" @click="cancel">Batalkan latihan</button>
            </div>
        </dialog>
    </div>
</template>
