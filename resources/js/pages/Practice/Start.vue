<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ReviewCard, { type Review } from '@/lib/ReviewCard.vue';
import Unfinished from '@/lib/Unfinished.vue';
import { duration } from '@/lib/practice';

interface Subject { code: string; name: string; target_seconds: number; dates: string; topics: { slug: string; group: string | null; name: string }[] }

const props = defineProps<{
    unfinished: { id: number; title: string; total: number; answered: number; seconds_left: number | null }[];
    subjects: Subject[];
    counts: Record<string, Record<string, Record<string, number>>>;
    simulation: { ready: boolean; subjects: { code: string; need: number; have: number }[]; short: string[] };
    review: Review;
    examSeconds: number; examQuestions: number;
}>();

const step = ref(1);
const heading = ref<HTMLElement>();
const form = useForm({ subject: '', topics: [] as string[], count: 10, source: 'acak', difficulty: 'campur', timer: 'mundur', basis: 'resmi', minutes: '' as number | '', feedback: 'akhir' });

// Tombol "Latih" di halaman lain mengisi pilihan lewat alamat: ?tes=TIU&topik=berhitung&sumber=masih
const query = new URLSearchParams(location.search);
const from = props.subjects.find((s) => s.code === query.get('tes'));
if (from) {
    form.subject = from.code;
    form.topics = from.topics.filter((t) => !query.get('topik') || t.slug === query.get('topik')).map((t) => t.slug);
    if (['baru', 'masih', 'salah', 'tanda'].includes(query.get('sumber') ?? '')) form.source = query.get('sumber')!;
    if (form.topics.length) step.value = 3;
}

const dialog = ref<HTMLDialogElement>();
const starting = ref(false);
const simulate = () => router.post('/simulasi', {}, { onStart: () => { starting.value = true; }, onFinish: () => { starting.value = false; } });

const colors: Record<string, string> = { TWK: 'border-t-twk', TIU: 'border-t-tiu', TKP: 'border-t-tkp' };
const subject = computed(() => props.subjects.find((s) => s.code === form.subject));
const groups = computed(() => [...new Set(subject.value?.topics.map((t) => t.group) ?? [])]);

function total(topics: string[], source = 'acak', difficulty = 'campur') {
    return topics.reduce((sum, slug) => sum + Object.entries(props.counts[source]?.[slug] ?? {}).reduce((n, [d, v]) => n + (difficulty === 'campur' || d === difficulty ? v : 0), 0), 0);
}
const available = computed(() => total(form.topics, form.source, form.difficulty));
const wanted = computed(() => Math.min(props.examQuestions, Math.max(1, Math.floor(Number(form.count)) || 1)));
const ready = computed(() => Math.min(wanted.value, available.value));
const seconds = computed(() => {
    if (form.minutes) return Number(form.minutes) * 60;
    return form.basis === 'strategi' ? ready.value * (subject.value?.target_seconds ?? 0) : Math.ceil((ready.value * props.examSeconds) / props.examQuestions);
});
const badMinutes = computed(() => form.timer === 'mundur' && form.minutes !== '' && !(Number.isInteger(form.minutes) && form.minutes >= 1 && form.minutes <= 300));

async function go(to: number) {
    step.value = to;
    await nextTick();
    heading.value?.focus();
    scrollTo({ top: 0 });
}
function pickSubject(code: string) {
    if (form.subject !== code) form.topics = [];
    form.subject = code;
    go(2);
}
const start = () => form.transform((d) => ({ ...d, count: ready.value, minutes: d.timer === 'mundur' ? d.minutes || null : null })).post('/latihan', { preserveScroll: true });

const choices = {
    source: [['acak', 'Acak', ''], ['baru', 'Belum pernah dikerjakan', ''], ['masih', 'Masih salah', 'Dilihat dari jawaban terakhirmu. Tidak dibatasi tanggal'], ['salah', 'Pernah salah', 'Termasuk TKP dengan skor di bawah 5. Tidak dibatasi tanggal'], ['tanda', 'Ditandai', 'Tidak dibatasi tanggal']],
    difficulty: [['campur', 'Campur', ''], ['mudah', 'Mudah', ''], ['sedang', 'Sedang', ''], ['sulit', 'Sulit', '']],
    timer: [['mundur', 'Timer mundur', 'Waktu habis, jawaban langsung dikumpulkan'], ['tanpa', 'Tanpa timer mundur', 'Lama pengerjaan tetap dicatat']],
    feedback: [['akhir', 'Di akhir', ''], ['langsung', 'Setelah tiap soal', 'Jawaban terkunci setelah pembahasan dibuka']],
} as const;
const sections = [['source', 'Sumber soal'], ['difficulty', 'Kesulitan'], ['timer', 'Timer'], ['feedback', 'Pembahasan']] as const;
</script>

<template>
    <AppLayout title="Latihan" subtitle="Mau latihan apa hari ini?">
        <Unfinished v-if="step === 1" :list="unfinished" />
        <ol class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="Langkah">
            <li v-for="(name, i) in ['Pilih tes', 'Pilih sub-materi', 'Atur latihan']" :key="name" class="tag border border-line" :class="step === i + 1 ? 'bg-brand text-on-brand' : 'bg-card text-muted'" :aria-current="step === i + 1 ? 'step' : undefined">{{ i + 1 }}. {{ name }}</li>
        </ol>

        <template v-if="step === 1">
            <h2 ref="heading" tabindex="-1" class="mb-3 outline-none!">Pilih tes</h2>
            <div class="grid gap-4 md:grid-cols-3">
                <button v-for="s in subjects" :key="s.code" class="card border-t-4 text-left transition-colors hover:bg-soft" :class="colors[s.code]" @click="pickSubject(s.code)">
                    <span class="block text-xl font-bold">{{ s.code }}</span>
                    <span class="block">{{ s.name }}</span>
                    <span class="mt-2 block text-sm text-muted">{{ s.topics.length }} sub-materi · {{ total(s.topics.map((t) => t.slug)) }} soal</span>
                    <span class="block text-sm text-muted">{{ s.dates }}</span>
                </button>
            </div>
            <section class="card mt-4 flex flex-wrap items-center gap-4">
                <div class="min-w-60 flex-1">
                    <h2>Simulasi penuh</h2>
                    <p class="text-muted">{{ examQuestions }} soal, {{ examSeconds / 60 }} menit, pembahasan di akhir.</p>
                    <p v-if="!simulation.ready" class="mt-2 text-warn">Soal belum cukup: {{ simulation.subjects.filter((s) => s.have < s.need).map((s) => `${s.code} baru ${s.have} dari ${s.need}`).join(', ') }}.</p>
                    <p v-else-if="simulation.short.length" class="mt-2 text-sm text-muted">{{ simulation.short.join(', ') }} kurang soal. Sisanya diambil dari sub-materi lain di tes yang sama.</p>
                </div>
                <button class="btn btn-brand" :disabled="!simulation.ready" @click="dialog?.showModal()">Mulai simulasi</button>
            </section>
            <ReviewCard :review="review" class="mt-4" />
            <dialog ref="dialog" class="m-auto w-[min(92vw,440px)] rounded-xl bg-card p-5 text-ink backdrop:bg-black/60" aria-labelledby="sd">
                <h2 id="sd">Mulai simulasi?</h2>
                <p class="mt-2">Waktu {{ examSeconds / 60 }} menit langsung berjalan dan tidak bisa dijeda.</p>
                <div class="mt-4 flex flex-wrap justify-end gap-2"><button class="btn" @click="dialog?.close()">Nanti saja</button><button class="btn btn-brand" :disabled="starting" @click="simulate">{{ starting ? 'Menyiapkan…' : 'Ya, mulai' }}</button></div>
            </dialog>
        </template>

        <div v-else-if="step === 2" class="card">
            <h2 ref="heading" tabindex="-1" class="outline-none!">Pilih sub-materi {{ form.subject }}</h2>
            <p class="text-sm text-muted">Boleh lebih dari satu.</p>
            <fieldset v-for="g in groups" :key="g ?? ''" class="mt-4">
                <legend v-if="g" class="mb-2 font-semibold">{{ g }}</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label v-for="t in subject?.topics.filter((x) => x.group === g)" :key="t.slug" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-line p-3 hover:bg-soft has-checked:border-brand has-checked:bg-soft">
                        <input v-model="form.topics" type="checkbox" :value="t.slug" class="size-5 accent-brand" />
                        <span class="flex-1">{{ t.name }}</span><span class="text-sm text-muted">{{ total([t.slug]) }} soal</span>
                    </label>
                </div>
            </fieldset>
            <div class="mt-5 flex flex-wrap gap-2">
                <button class="btn" @click="go(1)">Kembali</button>
                <button class="btn" @click="form.topics = subject!.topics.map((t) => t.slug)">Pilih semua</button>
                <button class="btn btn-brand" :disabled="!form.topics.length" @click="go(3)">Lanjut</button>
            </div>
        </div>

        <form v-else class="card" @submit.prevent="start">
            <h2 ref="heading" tabindex="-1" class="outline-none!">Atur latihan</h2>
            <p class="text-muted">{{ form.subject }}: {{ subject?.topics.filter((t) => form.topics.includes(t.slug)).map((t) => t.name).join(', ') }}</p>

            <fieldset class="mt-5">
                <legend class="mb-2 font-semibold">Jumlah soal</legend>
                <div class="flex flex-wrap items-center gap-2">
                    <button v-for="n in [5, 10, 20, 30]" :key="n" type="button" class="btn" :class="{ 'btn-brand': form.count === n }" :aria-pressed="form.count === n" @click="form.count = n">{{ n }}</button>
                    <label class="flex items-center gap-2">Angka sendiri <input v-model.number="form.count" class="field w-24" type="number" min="1" :max="examQuestions" required /></label>
                </div>
            </fieldset>

            <fieldset v-for="[name, label] in sections" :key="name" class="mt-5">
                <legend class="mb-2 font-semibold">{{ label }}</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label v-for="[value, text, help] in choices[name]" :key="value" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-line p-3 hover:bg-soft has-checked:border-brand has-checked:bg-soft">
                        <input v-model="form[name]" type="radio" :name="name" :value="value" class="size-5 accent-brand" />
                        <span>{{ text }}<small v-if="help" class="block text-muted">{{ help }}</small></span>
                    </label>
                </div>
                <div v-if="name === 'timer' && form.timer === 'mundur'" class="mt-3 grid gap-2 rounded-lg bg-page p-3">
                    <label class="flex items-center gap-3"><input v-model="form.basis" type="radio" value="resmi" class="size-5 accent-brand" />Rata-rata ujian: {{ examSeconds / 60 }} menit untuk {{ examQuestions }} soal</label>
                    <label class="flex items-center gap-3"><input v-model="form.basis" type="radio" value="strategi" class="size-5 accent-brand" />Target strategi: {{ subject?.target_seconds }} detik per soal {{ form.subject }} (bukan aturan resmi)</label>
                    <label class="mt-1 block">Ubah total waktu dalam menit (boleh kosong)<input v-model.number="form.minutes" class="field mt-1 block max-w-40" type="number" min="1" max="300" /></label>
                </div>
            </fieldset>

            <p role="status" class="mt-5 rounded-lg p-4" :class="available >= wanted ? 'bg-ok-soft text-ok' : 'bg-warn-soft text-warn'">
                <template v-if="available >= wanted">{{ ready }} soal siap.</template>
                <template v-else-if="available">Hanya tersedia {{ available }} soal. Kamu bisa lanjut dengan {{ available }} soal.</template>
                <template v-else>Tidak ada soal yang cocok. Ubah pilihanmu.</template>
                <template v-if="ready && form.timer === 'mundur' && !badMinutes"> Waktu: {{ duration(seconds) }}.</template>
            </p>
            <p v-for="(e, k) in form.errors" :key="k" role="alert" class="mt-3 text-bad">{{ e }}</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" class="btn" @click="go(2)">Kembali</button>
                <button class="btn btn-brand" :disabled="!ready || form.processing">{{ form.processing ? 'Menyiapkan…' : ready && ready < wanted ? `Mulai dengan ${ready} soal` : 'Mulai latihan' }}</button>
            </div>
        </form>
    </AppLayout>
</template>
