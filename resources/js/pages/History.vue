<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { percent } from '@/lib/chart';
import { duration } from '@/lib/practice';

interface Row { id: number; title: string; kind: string; status: 'active' | 'done' | 'cancelled'; repeat: boolean; date: string; topics: string[]; count: number; seconds: number; score: number | null; max: number; percent: number | null; wrong: number }

const props = defineProps<{
    sessions: { data: Row[]; total: number; prev_page_url: string | null; next_page_url: string | null; current_page: number; last_page: number };
    filters: Record<string, string | null>;
    subjects: { code: string; topics: { slug: string; name: string }[] }[];
}>();

const status = { done: ['Selesai', 'bg-ok-soft text-ok'], active: ['Belum selesai', 'bg-warn-soft text-warn'], cancelled: ['Dibatalkan', 'bg-page text-muted'] } as const;
const f = reactive({ dari: props.filters.dari ?? '', sampai: props.filters.sampai ?? '', tes: props.filters.tes ?? '', topik: props.filters.topik ?? '', status: props.filters.status ?? '' });
const filtered = computed(() => Object.values(f).some(Boolean));
const topics = computed(() => props.subjects.filter((s) => !f.tes || s.code === f.tes));
const apply = () => router.get('/riwayat', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true, preserveScroll: true, replace: true });
function changeSubject() {
    if (!topics.value.some((s) => s.topics.some((t) => t.slug === f.topik))) f.topik = '';
    apply();
}
function reset() { Object.assign(f, { dari: '', sampai: '', tes: '', topik: '', status: '' }); apply(); }

// Laporan gabungan: yang dicentang, atau semua yang cocok dengan saringan.
const picked = ref<number[]>([]);
const finished = computed(() => props.sessions.data.some((s) => s.status === 'done'));
function combined(format: string) {
    const q = new URLSearchParams();
    if (picked.value.length) picked.value.forEach((id) => q.append('id[]', String(id)));
    else for (const k of ['dari', 'sampai', 'tes', 'topik'] as const) if (f[k]) q.append(k, f[k]);
    return `/riwayat/gabungan/${format}?${q}`;
}

const busy = ref(false);
const lock = { onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; } };
const repeat = (id: number, soal: string) => router.post(`/latihan/${id}/ulang`, { soal }, lock);

const dialog = ref<HTMLDialogElement>();
const target = ref<Row>();
function ask(row: Row) { target.value = row; dialog.value?.showModal(); }
function remove() { router.delete(`/latihan/${target.value!.id}`, { ...lock, preserveScroll: true, onSuccess: () => dialog.value?.close() }); }
</script>

<template>
    <AppLayout title="Riwayat latihan" :subtitle="`${sessions.total} latihan`">
        <div class="card mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <label class="text-sm">Dari<input v-model="f.dari" type="date" class="field mt-1" :max="f.sampai || undefined" @change="apply" /></label>
            <label class="text-sm">Sampai<input v-model="f.sampai" type="date" class="field mt-1" :min="f.dari || undefined" @change="apply" /></label>
            <label class="text-sm">Tes<select v-model="f.tes" class="field mt-1" @change="changeSubject"><option value="">Semua tes</option><option v-for="s in subjects" :key="s.code">{{ s.code }}</option></select></label>
            <label class="text-sm">Sub-materi<select v-model="f.topik" class="field mt-1" @change="apply"><option value="">Semua sub-materi</option><optgroup v-for="s in topics" :key="s.code" :label="s.code"><option v-for="t in s.topics" :key="t.slug" :value="t.slug">{{ t.name }}</option></optgroup></select></label>
            <label class="text-sm">Status<select v-model="f.status" class="field mt-1" @change="apply"><option value="">Semua status</option><option v-for="(v, k) in status" :key="k" :value="k">{{ v[0] }}</option></select></label>
            <button v-if="filtered" class="btn sm:w-fit" @click="reset">Hapus saringan</button>
        </div>

        <section v-if="finished" class="card mb-4 flex flex-wrap items-center gap-3">
            <div class="min-w-60 flex-1">
                <h2>Laporan gabungan</h2>
                <p class="text-sm text-muted" role="status">{{ picked.length ? `${picked.length} latihan dicentang.` : 'Isinya semua latihan selesai yang cocok dengan saringan (paling banyak 30 terbaru). Centang latihan untuk memilih sendiri.' }}</p>
            </div>
            <button v-if="picked.length" class="btn" @click="picked = []">Hapus centang</button>
            <a :href="combined('pdf')" class="btn">Unduh PDF</a>
            <a :href="combined('json')" class="btn">Unduh JSON</a>
        </section>

        <article v-for="s in sessions.data" :key="s.id" class="card mb-3">
            <div class="flex flex-wrap items-start gap-x-3 gap-y-1">
                <label v-if="s.status === 'done'" class="-m-2 grid size-11 cursor-pointer place-items-center"><input v-model="picked" type="checkbox" :value="s.id" class="size-5 accent-brand" :aria-label="`Masukkan ${s.title}, ${s.date} ke laporan gabungan`" /></label>
                <div class="min-w-48 flex-1">
                    <h2>{{ s.title }}</h2>
                    <p class="text-sm text-muted">{{ s.date }} WIB · {{ s.kind === 'simulasi' ? 'Simulasi' : 'Latihan' }}{{ s.repeat ? ' ulang' : '' }}</p>
                </div>
                <span class="tag" :class="status[s.status][1]">{{ status[s.status][0] }}</span>
            </div>
            <p v-if="s.topics.length > 1" class="mt-1 line-clamp-2 text-sm text-muted">{{ s.topics.join(', ') }}</p>
            <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-2">
                <div><dt class="text-sm text-muted">Soal</dt><dd class="font-semibold">{{ s.count }}</dd></div>
                <div v-if="s.percent !== null"><dt class="text-sm text-muted">Nilai</dt><dd class="font-semibold">{{ s.score }} dari {{ s.max }}</dd></div>
                <div v-if="s.percent !== null"><dt class="text-sm text-muted">Pemahaman</dt><dd class="font-semibold">{{ percent(s.percent) }}{{ s.count < 5 ? ' (data masih sedikit)' : '' }}</dd></div>
                <div><dt class="text-sm text-muted">Lama mengerjakan</dt><dd class="font-semibold">{{ duration(s.seconds) }}</dd></div>
            </dl>
            <div class="mt-4 flex flex-wrap gap-2">
                <template v-if="s.status === 'done'">
                    <Link :href="`/latihan/${s.id}/hasil`" class="btn btn-brand">Buka laporan</Link>
                    <a :href="`/latihan/${s.id}/pdf`" class="btn" download>Unduh PDF</a>
                    <a :href="`/latihan/${s.id}/json`" class="btn" download>JSON</a>
                    <button class="btn" :disabled="busy" @click="repeat(s.id, 'semua')">Ulangi</button>
                    <button v-if="s.wrong" class="btn" :disabled="busy" @click="repeat(s.id, 'salah')">Latih yang belum tepat ({{ s.wrong }})</button>
                </template>
                <Link v-else-if="s.status === 'active'" :href="`/latihan/${s.id}`" class="btn btn-brand">Lanjutkan</Link>
                <button class="btn text-bad" @click="ask(s)">Hapus</button>
            </div>
        </article>
        <div v-if="!sessions.data.length" class="card"><p>{{ filtered ? 'Tidak ada latihan yang cocok.' : 'Belum ada latihan.' }}</p><Link v-if="!filtered" href="/latihan" class="btn btn-brand mt-3">Mulai latihan pertama</Link></div>

        <nav v-if="sessions.last_page > 1" class="mt-4 flex items-center gap-3" aria-label="Halaman">
            <Link v-if="sessions.prev_page_url" :href="sessions.prev_page_url" class="btn">Sebelumnya</Link>
            <span>Halaman {{ sessions.current_page }} dari {{ sessions.last_page }}</span>
            <Link v-if="sessions.next_page_url" :href="sessions.next_page_url" class="btn">Berikutnya</Link>
        </nav>

        <dialog ref="dialog" class="m-auto w-[min(92vw,440px)] rounded-xl bg-card p-5 text-ink backdrop:bg-black/60" aria-labelledby="hd">
            <h2 id="hd">Hapus riwayat ini?</h2>
            <p class="mt-2">{{ target?.title }}, {{ target?.date }}. Data tidak bisa dikembalikan, dan angka perkembanganmu ikut dihitung ulang.</p>
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <button class="btn" @click="dialog?.close()">Jangan hapus</button>
                <button class="btn text-bad" :disabled="busy" @click="remove">Ya, hapus</button>
            </div>
        </dialog>
    </AppLayout>
</template>
