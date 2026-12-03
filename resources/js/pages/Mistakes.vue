<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import QuestionTools from '@/lib/QuestionTools.vue';
import ReviewCard, { type Review } from '@/lib/ReviewCard.vue';
import RichText from '@/lib/RichText.vue';
import ZoomImage from '@/lib/ZoomImage.vue';
import type { Item, Result } from '@/lib/practice';

type Row = Omit<Item, 'result'> & { score: number; wrong_count: number; session_id: number; cause: string | null; reported: boolean; result: Result };
const props = defineProps<{
    filters: { tes: string; topik: string; status: 'masih' | 'semua' };
    subjects: { code: string; count: number; topics: { slug: string; name: string }[] }[];
    trainable: number;
    review: Review;
    mistakes: { data: Row[]; total: number; prev_page_url: string | null; next_page_url: string | null; current_page: number; last_page: number };
}>();

const f = reactive({ ...props.filters });
const topics = computed(() => props.subjects.find((s) => s.code === f.tes)?.topics ?? []);
const apply = () => router.get('/soal-salah', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true, preserveScroll: true, replace: true });
function open(code: string) { f.tes = code; f.topik = ''; apply(); }
const train = computed(() => `/latihan?tes=${f.tes}${f.topik ? `&topik=${f.topik}` : ''}&sumber=${f.status === 'masih' ? 'masih' : 'salah'}`);
const last = (i: Row) => (i.answer === null ? 'Terakhir kosong' : i.subject === 'TKP' ? `Terakhir skor ${i.score}` : i.score === 5 ? 'Terakhir benar' : 'Terakhir salah');
</script>

<template>
    <AppLayout title="Bank soal salah" subtitle="Soal yang salah, kosong, atau TKP dengan skor di bawah 5">
        <ReviewCard :review="review" class="mb-4" />
        <div class="mb-3 grid grid-cols-3 gap-2" role="group" aria-label="Pilih tes">
            <button v-for="s in subjects" :key="s.code" class="btn flex-col gap-0!" :class="{ 'btn-brand': f.tes === s.code }" :aria-pressed="f.tes === s.code" @click="open(s.code)">{{ s.code }}<small>{{ s.count }} masih salah</small></button>
        </div>
        <div class="mb-4 flex flex-wrap gap-2">
            <select v-model="f.topik" class="field w-auto! max-w-full" aria-label="Sub-materi" @change="apply"><option value="">Semua sub-materi {{ f.tes }}</option><option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }}</option></select>
            <select v-model="f.status" class="field w-auto!" aria-label="Status" @change="apply"><option value="masih">Masih salah</option><option value="semua">Pernah salah</option></select>
            <Link v-if="trainable" :href="train" class="btn btn-brand sm:ml-auto">Latih soal ini ({{ trainable }})</Link>
        </div>
        <p class="mb-3 text-sm text-muted" role="status">{{ mistakes.total }} soal. "Masih salah" dilihat dari jawaban terakhirmu.</p>

        <details v-for="i in mistakes.data" :key="i.question_id" class="card mb-2 p-0!">
            <summary class="flex min-h-14 cursor-pointer flex-wrap items-center gap-x-3 gap-y-1 p-4">
                <span class="line-clamp-2 min-w-48 flex-1"><RichText :text="i.body" /></span>
                <span class="text-sm text-muted">{{ i.topic }} · salah {{ i.wrong_count }}×</span>
                <span class="tag" :class="i.score === 5 ? 'bg-ok-soft text-ok' : 'bg-bad-soft text-bad'">{{ last(i) }}</span>
            </summary>
            <div class="border-t border-line p-4">
                <RichText :text="i.body" />
                <ZoomImage v-if="i.image" :image="i.image" />
                <ul class="mt-3 grid gap-2">
                    <li v-for="o in i.options" :key="o.label" class="rounded-lg border p-3" :class="i.answer === o.label ? 'border-brand bg-soft' : 'border-line'">
                        <div class="flex flex-wrap items-start gap-2"><b>{{ o.label.toUpperCase() }}.</b><span class="min-w-0 flex-1"><RichText :text="o.body" /></span>
                            <span v-if="i.answer === o.label" class="tag bg-card">Jawaban terakhir</span>
                            <span v-if="i.subject === 'TKP'" class="tag" :class="i.result.scores[o.label] === 5 ? 'bg-ok-soft text-ok' : 'bg-page'">Skor {{ i.result.scores[o.label] }}</span>
                            <span v-else-if="i.result.scores[o.label] === 5" class="tag bg-ok-soft text-ok">Kunci</span></div>
                        <ZoomImage v-if="o.image" :image="o.image" small />
                    </li>
                </ul>
                <div class="mt-3 rounded-lg bg-page p-4"><b>Pembahasan</b><div class="mt-1"><RichText :text="i.result.explanation" /></div><ZoomImage v-if="i.result.explanation_image" :image="i.result.explanation_image" /></div>
                <QuestionTools :session-id="i.session_id" :position="i.position" :question-id="i.question_id" :wrong="i.score < 5" :cause="i.cause" :reported="i.reported" />
            </div>
        </details>
        <div v-if="!mistakes.data.length" class="card"><p>Tidak ada soal salah di sini.</p><Link href="/latihan" class="btn mt-3">Ke latihan</Link></div>

        <nav v-if="mistakes.last_page > 1" class="mt-4 flex items-center gap-3" aria-label="Halaman">
            <Link v-if="mistakes.prev_page_url" :href="mistakes.prev_page_url" class="btn">Sebelumnya</Link>
            <span>Halaman {{ mistakes.current_page }} dari {{ mistakes.last_page }}</span>
            <Link v-if="mistakes.next_page_url" :href="mistakes.next_page_url" class="btn">Berikutnya</Link>
        </nav>
    </AppLayout>
</template>
