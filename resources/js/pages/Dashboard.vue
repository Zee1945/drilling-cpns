<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Chart from '@/lib/Chart.vue';
import ProgressBar, { type Figure } from '@/lib/ProgressBar.vue';
import ReviewCard, { type Review } from '@/lib/ReviewCard.vue';
import Unfinished from '@/lib/Unfinished.vue';
import { percent, tooltip, type ChartColors } from '@/lib/chart';
import { duration } from '@/lib/practice';

interface Topic { slug: string; name: string; group: string | null; current: Figure; average: Figure }
interface Subject { code: string; name: string; target_seconds: number; current: Figure; average: Figure; average_seconds: number | null; topics: Topic[] }

const props = defineProps<{
    filters: { hari: string; tes: string };
    unfinished: { id: number; title: string; total: number; answered: number; seconds_left: number | null }[];
    review: Review;
    target: { goal: number | null; done: number; days_left: number | null; exam_date: string | null };
    progress: {
        has_data: boolean;
        summary: { sessions: number; questions: number; seconds: number; streak: number };
        subjects: Subject[];
        weak: (Topic & { subject: string })[];
        trend: { weekly: boolean; points: (Figure & { label: string })[] };
        causes: { total: number; rows: { label: string; count: number }[] };
        simulations: { id: number; date: string; repeat: boolean; score: number; max: number; passed: boolean; subjects: { code: string; score: number; min: number; max: number; passed: boolean }[] }[];
    };
}>();

const f = reactive({ ...props.filters });
const apply = () => router.get('/dashboard', { hari: f.hari, ...(f.tes ? { tes: f.tes } : {}) }, { preserveState: true, preserveScroll: true, replace: true });
const period = computed(() => ({ 7: '7 hari terakhir', 30: '30 hari terakhir', 0: 'semua waktu' })[f.hari]);
const border: Record<string, string> = { TWK: 'border-t-twk', TIU: 'border-t-tiu', TKP: 'border-t-tkp' };

const stats = computed(() => [
    ['Latihan selesai', `${props.progress.summary.sessions}`], ['Soal dikerjakan', `${props.progress.summary.questions}`],
    ['Total waktu', duration(props.progress.summary.seconds)], ['Hari beruntun', `${props.progress.summary.streak} hari`],
]);
const trendChart = computed(() => {
    const points = props.progress.trend.points;
    return (c: ChartColors) => ({
        grid: { left: 44, right: 20, top: 20, bottom: 28 },
        tooltip: { ...tooltip(c), trigger: 'axis', formatter: (p: any) => { const x = points[p[0].dataIndex]; return `${x.label}: ${percent(x.percent)}<br>${x.count} soal`; } },
        xAxis: { type: 'category', data: points.map((p) => p.label), axisLine: { lineStyle: { color: c.line } }, axisTick: { show: false }, axisLabel: { color: c.muted, hideOverlap: true } },
        yAxis: { type: 'value', min: 0, max: 100, interval: 25, splitLine: { lineStyle: { color: c.line } }, axisLabel: { color: c.muted, formatter: '{value}%' } },
        series: [{ type: 'line', data: points.map((p) => p.percent), symbol: 'circle', symbolSize: 9, color: c.main, lineStyle: { width: 2, color: c.main }, itemStyle: { color: c.main, borderColor: c.card, borderWidth: 2 } }],
    });
});
</script>

<template>
    <AppLayout title="Dashboard" subtitle="Perkembangan belajarmu">
        <Unfinished :list="unfinished" />

        <div class="mb-4 grid gap-4 md:grid-cols-2">
            <section class="card">
                <h2>Target hari ini</h2>
                <template v-if="target.goal">
                    <p>{{ target.done }} dari {{ target.goal }} soal dijawab. <b v-if="target.done >= target.goal" class="text-ok">Target tercapai.</b></p>
                    <div class="my-2 h-2.5 overflow-hidden rounded-full bg-line" role="progressbar" aria-label="Target hari ini" aria-valuemin="0" :aria-valuenow="Math.min(target.done, target.goal)" :aria-valuemax="target.goal"><div class="h-full rounded-full bg-brand" :style="{ width: `${Math.min(100, (target.done / target.goal) * 100)}%` }" /></div>
                    <p class="text-sm text-muted">Dihitung setelah latihan dikumpulkan.</p>
                </template>
                <p v-else>Belum ada target. Hari ini kamu menjawab {{ target.done }} soal.</p>
                <Link href="/akun" class="btn mt-3">{{ target.goal ? 'Ubah target' : 'Buat target' }}</Link>
            </section>
            <section class="card">
                <h2>Hitung mundur ujian</h2>
                <template v-if="target.days_left !== null && target.days_left >= 0"><p class="text-2xl font-bold">{{ target.days_left ? `${target.days_left} hari lagi` : 'Hari ini' }}</p><p class="text-muted">{{ target.exam_date }}</p></template>
                <p v-else-if="target.days_left !== null">Tanggal ujian ({{ target.exam_date }}) sudah lewat.</p>
                <p v-else>Tanggal ujian belum diisi.</p>
                <Link href="/akun" class="btn mt-3">{{ target.exam_date ? 'Ubah tanggal' : 'Isi tanggal ujian' }}</Link>
            </section>
        </div>
        <ReviewCard v-if="progress.has_data" :review="review" class="mb-4" />

        <div v-if="!progress.has_data" class="card text-center">
            <h2>Belum ada data</h2>
            <p class="mt-1 text-muted">Kerjakan satu latihan, lalu perkembanganmu muncul di sini.</p>
            <Link href="/latihan" class="btn btn-brand mt-4">Mulai latihan pertama</Link>
        </div>

        <template v-else>
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <select v-model="f.hari" class="field w-auto!" aria-label="Periode" @change="apply"><option value="7">7 hari</option><option value="30">30 hari</option><option value="0">Semua waktu</option></select>
                <select v-model="f.tes" class="field w-auto!" aria-label="Tes" @change="apply"><option value="">Semua tes</option><option v-for="c in ['TWK', 'TIU', 'TKP']" :key="c">{{ c }}</option></select>
                <Link href="/latihan" class="btn btn-brand sm:ml-auto">Mulai latihan</Link>
            </div>

            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div v-for="[k, v] in stats" :key="k" class="card p-4!"><dt class="text-sm text-muted">{{ k }}</dt><dd class="text-xl font-bold">{{ v }}</dd></div>
            </dl>
            <p class="mt-2 text-sm text-muted">Angka di atas untuk {{ period }}. Hari beruntun selalu dihitung dari semua latihan.</p>

            <section v-if="progress.weak.length" class="card mt-4">
                <h2>Perlu dilatih</h2>
                <div v-for="w in progress.weak" :key="w.slug" class="flex flex-wrap items-center gap-3 border-b border-line py-3 last:border-0">
                    <div class="min-w-48 flex-1"><ProgressBar :name="`${w.subject} · ${w.name}`" :current="w.current" :subject="w.subject" /></div>
                    <Link :href="`/materi/${w.slug}`" class="btn">Baca materi</Link>
                    <Link :href="`/latihan?tes=${w.subject}&topik=${w.slug}`" class="btn btn-brand">Latih sekarang</Link>
                </div>
            </section>

            <section class="mt-6">
                <h2>Pemahaman</h2>
                <p class="text-sm text-muted"><b>Batang dan angka tebal</b> = pemahaman saat ini, dari jawaban pertama pada paling banyak 20 soal berbeda terbaru tiap sub-materi. <b>Garis tegak</b> = rata-rata semua jawaban dalam {{ period }}.</p>
                <div class="mt-3 grid items-start gap-4 lg:grid-cols-3">
                    <div v-for="s in progress.subjects" :key="s.code" class="card border-t-4" :class="border[s.code]">
                        <ProgressBar :name="s.code" :current="s.current" :average="s.average" :subject="s.code" class="text-lg font-semibold" />
                        <p class="text-sm" :class="s.average_seconds !== null && s.average_seconds > s.target_seconds ? 'text-bad' : 'text-muted'">{{ s.average_seconds === null ? 'Kecepatan: belum ada data' : `Kecepatan: ${s.average_seconds} detik per soal, target ${s.target_seconds} detik${s.average_seconds > s.target_seconds ? ' (terlalu lama)' : ''}` }}</p>
                        <div class="mt-3 border-t border-line pt-2">
                            <template v-for="(t, i) in s.topics" :key="t.slug">
                                <h3 v-if="t.group && t.group !== s.topics[i - 1]?.group" class="mt-3 text-sm font-semibold text-muted">{{ t.group }}</h3>
                                <ProgressBar :name="t.name" :current="t.current" :average="t.average" :subject="s.code" />
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card mt-4">
                <h2>Tren pemahaman per {{ progress.trend.weekly ? 'minggu' : 'hari' }}</h2>
                <template v-if="progress.trend.points.length">
                    <Chart label="Tren pemahaman. Angkanya ada di tabel di bawah grafik." :height="260" :option="trendChart" class="mt-2" />
                    <details class="mt-2"><summary class="min-h-11 cursor-pointer py-2">Tabel angka</summary><table class="text-left text-sm"><thead class="text-muted"><tr><th class="pr-6">{{ progress.trend.weekly ? 'Minggu mulai' : 'Tanggal' }}</th><th class="pr-6">Pemahaman</th><th>Soal</th></tr></thead><tbody><tr v-for="p in progress.trend.points" :key="p.label"><td class="py-1 pr-6">{{ p.label }}</td><td class="pr-6">{{ percent(p.percent) }}</td><td>{{ p.count }}</td></tr></tbody></table></details>
                </template>
                <p v-else class="mt-2 text-muted">Belum ada latihan dalam {{ period }}.</p>
            </section>

            <section class="card mt-4">
                <h2>Penyebab salah</h2>
                <p class="text-sm text-muted">Dalam {{ period }}: {{ progress.causes.rows.reduce((n, x) => n + x.count, 0) }} dari {{ progress.causes.total }} jawaban yang belum tepat sudah diberi penyebab.</p>
                <ul v-if="progress.causes.rows.length" class="mt-2"><li v-for="x in progress.causes.rows" :key="x.label" class="flex justify-between gap-4 border-b border-line py-2 last:border-0"><span>{{ x.label }}</span><b>{{ x.count }}</b></li></ul>
                <p v-else class="mt-2">Isi penyebabnya di laporan latihan, lewat pertanyaan "Kenapa belum tepat?".</p>
            </section>

            <section class="card mt-4">
                <h2>Simulasi penuh</h2>
                <p v-if="!progress.simulations.length" class="mt-1 text-muted">Belum pernah simulasi. Mulainya dari halaman Latihan.</p>
                <div v-for="s in progress.simulations" :key="s.id" class="flex flex-wrap items-center gap-3 border-b border-line py-3 last:border-0">
                    <div class="min-w-48 flex-1">
                        <b>{{ s.score }} dari {{ s.max }}</b> <span class="tag" :class="s.passed ? 'bg-ok-soft text-ok' : 'bg-bad-soft text-bad'">{{ s.passed ? 'Lulus semua' : 'Belum lulus' }}</span>
                        <p class="text-sm text-muted">{{ s.date }} WIB{{ s.repeat ? ' · ulang' : '' }}</p>
                        <p class="flex flex-wrap gap-x-4 text-sm"><span v-for="j in s.subjects" :key="j.code">{{ j.code }} {{ j.score }} (minimal {{ j.min }}) {{ j.passed ? '✓' : '✗ belum' }}</span></p>
                    </div>
                    <Link :href="`/latihan/${s.id}/hasil`" class="btn">Buka laporan</Link>
                </div>
            </section>
        </template>
    </AppLayout>
</template>
