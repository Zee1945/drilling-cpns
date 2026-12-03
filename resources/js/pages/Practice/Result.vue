<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, nextTick, ref, shallowReactive } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Chart from '@/lib/Chart.vue';
import QuestionTools from '@/lib/QuestionTools.vue';
import RichText from '@/lib/RichText.vue';
import ZoomImage from '@/lib/ZoomImage.vue';
import { percent, tooltip, type ChartColors } from '@/lib/chart';
import { clock, duration, type Item, type Result } from '@/lib/practice';

type Row = Omit<Item, 'result'> & { score: number; cause: string | null; reported: boolean; result: Result };
interface Stats { count: number; score: number; max: number; percent: number; right: number; wrong: number; empty: number; tkp_scored: number; seconds: number; average_seconds: number; few: boolean }
type Topic = Stats & { id: number; subject: string; name: string; target_seconds: number };
type Subject = Stats & { code: string; name: string; min_score: number; full_score: number; min_percent: number; passed: boolean | null };

const props = defineProps<{ id: number; title: string; expired: boolean; items: Row[]; report: { total: Stats; is_simulation: boolean; subjects: Subject[]; topics: Topic[] } }>();

const t = computed(() => props.report.total);
const seconds = (i: Row) => Math.round(i.ms / 1000);
const isTkp = (i: Row) => i.subject === 'TKP';
const onlyTkp = computed(() => props.items.every(isTkp));
const wrongCount = computed(() => props.items.filter((i) => i.score < 5).length);
const passed = computed(() => props.report.subjects.every((s) => s.passed));
const busy = ref(false);
// Disimpan di sini supaya tidak hilang saat daftar soal disaring.
const causes = shallowReactive(new Map(props.items.map((i) => [i.position, i.cause])));
const reports = shallowReactive(new Set(props.items.filter((i) => i.reported).map((i) => i.position)));
const filled = computed(() => [...causes.values()].filter(Boolean).length);

// Saringan daftar soal
const kind = ref('');
const topic = ref('');
const kinds = computed(() => [['', 'Semua hasil'], ['benar', onlyTkp.value ? 'Skor 5' : 'Benar / skor 5'], ['salah', onlyTkp.value ? 'Skor di bawah 5' : 'Salah / skor di bawah 5'], ['kosong', 'Kosong'], ['ragu', 'Ragu-ragu'], ['lambat', 'Melewati target waktu'],
    ...(props.items.some(isTkp) ? [1, 2, 3, 4].map((n) => [`skor${n}`, `TKP skor ${n}`]) : [])]);
const shown = computed(() => props.items.filter((i) => (!topic.value || i.topic === topic.value) && matches(i)));
function matches(i: Row) {
    switch (kind.value) {
        case '': return true;
        case 'benar': return i.score === 5;
        case 'salah': return i.answer !== null && i.score < 5;
        case 'kosong': return i.answer === null;
        case 'ragu': return i.flagged;
        case 'lambat': return seconds(i) > i.target_seconds;
        default: return isTkp(i) && i.answer !== null && `skor${i.score}` === kind.value;
    }
}
const list = ref<HTMLElement>();
function filterBy(k: string, name = '') {
    kind.value = k;
    topic.value = name;
    nextTick(() => list.value?.scrollIntoView({ block: 'start' }));
}
async function openItem(index: number) {
    const i = props.items[index];
    kind.value = '';
    topic.value = '';
    await nextTick();
    const d = document.getElementById(`soal-${i.position}`) as HTMLDetailsElement;
    d.open = true;
    d.scrollIntoView({ block: 'start' });
    d.querySelector('summary')?.focus({ preventScroll: true });
}

function verdict(i: Row): [string, string] {
    if (!i.answer) return ['Kosong', 'bg-warn-soft text-warn'];
    if (isTkp(i)) return [`Skor ${i.score}`, i.score === 5 ? 'bg-ok-soft text-ok' : 'bg-page'];
    return i.score === 5 ? ['Benar', 'bg-ok-soft text-ok'] : ['Salah', 'bg-bad-soft text-bad'];
}
const stats = computed(() => [
    ['Nilai', `${t.value.score} dari ${t.value.max}`],
    ['Pemahaman', percent(t.value.percent)],
    ...(onlyTkp.value ? [['Dijawab / kosong', `${t.value.tkp_scored} / ${t.value.empty}`]] : [['Benar / salah / kosong', `${t.value.right} / ${t.value.wrong} / ${t.value.empty}`]]),
    ['Total waktu', duration(t.value.seconds)],
    ['Rata-rata per soal', `${t.value.average_seconds} detik`],
]);

// Grafik
const outcomes = computed(() => {
    const count = (f: (i: Row) => boolean) => props.items.filter((i) => i.answer !== null && f(i)).length;
    return [
        ...(onlyTkp.value ? [] : [{ name: 'Benar', kind: 'benar', n: t.value.right }, { name: 'Salah', kind: 'salah', n: t.value.wrong }]),
        ...(props.items.some(isTkp) ? [5, 4, 3, 2, 1].map((n) => ({ name: `TKP skor ${n}`, kind: n === 5 ? 'benar' : `skor${n}`, n: count((i) => isTkp(i) && i.score === n) })) : []),
        { name: 'Kosong', kind: 'kosong', n: t.value.empty },
    ];
});
const bars = (c: ChartColors, names: string[], data: any[], label: (p: any) => string, max?: number) => ({
    grid: { left: 128, right: 62, top: 4, bottom: 4 },
    tooltip: { ...tooltip(c), trigger: 'item', formatter: (p: any) => `${p.name}: ${label(p)}` },
    xAxis: { type: 'value', max, show: false },
    yAxis: { type: 'category', data: names, inverse: true, axisLine: { show: false }, axisTick: { show: false }, axisLabel: { color: c.ink, width: 118, lineHeight: 14, overflow: 'break' } },
    series: [{ type: 'bar', data, barMaxWidth: 18, itemStyle: { color: c.main, borderRadius: [0, 4, 4, 0] }, label: { show: true, position: 'right', color: c.ink, formatter: label }, showBackground: max !== undefined, backgroundStyle: { color: c.line, opacity: 0.4, borderRadius: 4 } }],
});
const outcomeChart = computed(() => { const o = outcomes.value; return (c: ChartColors) => bars(c, o.map((x) => x.name), o.map((x) => x.n), (p) => `${p.value} soal`); });
const topicChart = computed(() => {
    const ts = props.report.topics;
    return (c: ChartColors) => bars(c, ts.map((x) => x.name), ts.map((x) => x.percent), (p) => `${percent(p.value)}${ts[p.dataIndex].few ? '*' : ''}`, 100);
});
const timeChart = computed(() => {
    const items = props.items;
    const series = (name: string, color: string, slow: boolean) => ({
        name, type: 'bar', stack: 'waktu', barMaxWidth: 22, itemStyle: { color, borderRadius: [4, 4, 0, 0] },
        data: items.map((i) => ((seconds(i) > i.target_seconds) === slow ? seconds(i) : null)),
    });
    return (c: ChartColors) => ({
        grid: { left: 4, right: 8, top: 36, bottom: 4, containLabel: true },
        legend: { top: 0, left: 0, textStyle: { color: c.ink } },
        tooltip: { ...tooltip(c), trigger: 'axis', axisPointer: { type: 'shadow' }, formatter: (p: any) => { const i = items[p[0].dataIndex]; return `Soal ${i.position}: ${seconds(i)} detik<br>Target: ${i.target_seconds} detik`; } },
        xAxis: { type: 'category', data: items.map((i) => i.position), axisLine: { lineStyle: { color: c.line } }, axisTick: { show: false }, axisLabel: { color: c.muted } },
        yAxis: { type: 'value', minInterval: 1, splitLine: { lineStyle: { color: c.line } }, axisLabel: { color: c.muted } },
        series: [
            series('Sesuai target', c.main, false), series('Melewati target', c.alert, true),
            { name: 'Target', type: 'line', step: 'middle', symbol: 'none', data: items.map((i) => i.target_seconds), color: c.ink, lineStyle: { color: c.ink, width: 2, type: 'dashed' }, silent: true },
        ],
    });
});

function repeat(part: 'semua' | 'salah') {
    router.post(`/latihan/${props.id}/ulang`, { soal: part }, { onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; } });
}
</script>

<template>
    <AppLayout title="Laporan latihan" :subtitle="title">
        <div class="mb-4 flex flex-wrap gap-2">
            <a :href="`/latihan/${id}/pdf`" class="btn btn-brand" download>Unduh PDF</a>
            <a :href="`/latihan/${id}/json`" class="btn" download>Unduh JSON</a>
            <button class="btn" :disabled="busy" @click="repeat('semua')">Ulangi soal yang sama</button>
            <button v-if="wrongCount" class="btn" :disabled="busy" @click="repeat('salah')">{{ onlyTkp ? 'Latih yang skornya di bawah 5' : 'Latih yang salah' }} ({{ wrongCount }})</button>
            <Link href="/riwayat" class="btn">Riwayat</Link>
        </div>
        <p v-if="expired" class="mb-4 rounded-lg bg-warn-soft p-4 text-warn">Waktu habis. Jawaban dikumpulkan otomatis.</p>
        <p v-if="t.few" class="mb-4 rounded-lg bg-warn-soft p-4 text-warn">Data masih sedikit: kurang dari 5 soal.</p>
        <p v-if="report.is_simulation" class="mb-4 rounded-lg p-4 font-semibold" :class="passed ? 'bg-ok-soft text-ok' : 'bg-bad-soft text-bad'">{{ passed ? 'Lulus: semua nilai minimal tercapai.' : 'Belum lulus: ada nilai minimal yang belum tercapai.' }}</p>

        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-5">
            <div v-for="[k, v] in stats" :key="k" class="card p-4!"><dt class="text-sm text-muted">{{ k }}</dt><dd class="text-xl font-bold">{{ v }}</dd></div>
        </dl>

        <section class="card mt-4 overflow-x-auto">
            <h2>Dibanding nilai minimal</h2>
            <table class="mt-2 w-full text-left">
                <thead class="text-sm text-muted"><tr><th class="py-2 pr-4">Tes</th><th class="pr-4">Nilai kamu</th><th class="pr-4">Pemahaman</th><th class="pr-4">Nilai minimal</th><th v-if="report.is_simulation">Hasil</th></tr></thead>
                <tbody><tr v-for="s in report.subjects" :key="s.code" class="border-t border-line"><td class="py-2 pr-4 font-semibold">{{ s.code }}</td><td class="pr-4">{{ s.score }} dari {{ s.max }}</td><td class="pr-4">{{ percent(s.percent) }}</td><td class="pr-4">{{ s.min_score }} dari {{ s.full_score }} ({{ percent(s.min_percent) }})</td><td v-if="report.is_simulation"><span class="tag" :class="s.passed ? 'bg-ok-soft text-ok' : 'bg-bad-soft text-bad'">{{ s.passed ? 'Tercapai' : 'Belum' }}</span></td></tr></tbody>
            </table>
            <p v-if="!report.is_simulation" class="mt-2 text-sm text-muted">Lulus atau tidak hanya dinilai pada simulasi penuh. Di sini cukup bandingkan persentasenya.</p>
        </section>

        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <section class="card"><h2>Hasil jawaban</h2><p class="text-sm text-muted">Klik batang untuk menyaring daftar soal.</p><Chart :label="`Hasil jawaban: ${outcomes.map((o) => `${o.name} ${o.n}`).join(', ')}`" :height="outcomes.length * 38 + 12" :option="outcomeChart" class="mt-2" @pick="filterBy(outcomes[$event].kind)" /></section>
            <section class="card"><h2>Pemahaman per sub-materi</h2><p class="text-sm text-muted">Klik batang untuk melihat soalnya.<template v-if="report.topics.some((x) => x.few)"> Tanda * = data masih sedikit.</template></p><Chart label="Pemahaman per sub-materi. Angkanya ada di tabel di bawah." :height="report.topics.length * 38 + 12" :option="topicChart" class="mt-2" @pick="filterBy('', report.topics[$event].name)" /></section>
        </div>
        <section class="card mt-4"><h2>Waktu per soal (detik)</h2><p class="text-sm text-muted">Klik batang untuk membuka soalnya.</p><Chart label="Waktu per soal. Angkanya ada di daftar soal." :height="260" :option="timeChart" class="mt-2" @pick="openItem" /></section>

        <details class="card mt-4 p-0!">
            <summary class="min-h-14 cursor-pointer p-4 font-semibold">Tabel angka per sub-materi</summary>
            <div class="overflow-x-auto border-t border-line p-4">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="text-muted"><tr><th class="py-2 pr-4">Sub-materi</th><th class="pr-4">Soal</th><th class="pr-4">Nilai</th><th class="pr-4">Pemahaman</th><th class="pr-4">Rata-rata waktu</th><th>Target</th></tr></thead>
                    <tbody><tr v-for="x in report.topics" :key="x.id" class="border-t border-line"><td class="py-2 pr-4">{{ x.subject }} · {{ x.name }}</td><td class="pr-4">{{ x.count }}</td><td class="pr-4">{{ x.score }} dari {{ x.max }}</td><td class="pr-4">{{ percent(x.percent) }}{{ x.few ? ' (data masih sedikit)' : '' }}</td><td class="pr-4">{{ x.average_seconds }} detik</td><td>{{ x.target_seconds }} detik</td></tr></tbody>
                </table>
            </div>
        </details>

        <div ref="list" class="mt-6 mb-3 flex scroll-mt-4 flex-wrap items-center gap-2">
            <h2 class="min-w-40 flex-1">Setiap soal <span class="font-normal text-muted" role="status">({{ shown.length }} dari {{ items.length }})</span></h2>
            <select v-model="kind" class="field w-auto!" aria-label="Saring hasil"><option v-for="[v, name] in kinds" :key="v" :value="v">{{ name }}</option></select>
            <select v-model="topic" class="field w-auto! max-w-full" aria-label="Saring sub-materi"><option value="">Semua sub-materi</option><option v-for="x in report.topics" :key="x.id">{{ x.name }}</option></select>
        </div>
        <p v-if="wrongCount" class="mb-3 text-sm text-muted" role="status">Penyebab salah sudah diisi untuk {{ filled }} dari {{ wrongCount }} soal. Isinya ikut masuk PDF dan JSON.</p>
        <p v-if="!shown.length" class="card">Tidak ada soal yang cocok.</p>
        <details v-for="i in shown" :id="`soal-${i.position}`" :key="i.position" class="card mb-2 scroll-mt-4 p-0!">
            <summary class="flex min-h-14 cursor-pointer items-center gap-3 p-4">
                <b class="tabular-nums">{{ i.position }}</b>
                <span class="line-clamp-1 min-w-0 flex-1"><RichText :text="i.body" /></span>
                <span v-if="i.flagged" class="tag hidden bg-warn-soft text-warn sm:inline-block">Ragu</span>
                <span class="hidden text-sm text-muted tabular-nums sm:inline">{{ clock(seconds(i)) }}</span>
                <span class="tag" :class="verdict(i)[1]">{{ verdict(i)[0] }}</span>
            </summary>
            <div class="border-t border-line p-4">
                <p class="mb-2 text-sm text-muted">{{ i.subject }} · {{ i.topic }} · waktu {{ clock(seconds(i)) }}, target {{ clock(i.target_seconds) }} · skor {{ i.score }} dari 5{{ i.flagged ? ' · ragu-ragu' : '' }}</p>
                <RichText :text="i.body" />
                <ZoomImage v-if="i.image" :image="i.image" />
                <ul class="mt-3 grid gap-2">
                    <li v-for="o in i.options" :key="o.label" class="rounded-lg border p-3" :class="i.answer === o.label ? 'border-brand bg-soft' : 'border-line'">
                        <div class="flex flex-wrap items-start gap-2">
                            <b>{{ o.label.toUpperCase() }}.</b><span class="min-w-0 flex-1"><RichText :text="o.body" /></span>
                            <span v-if="i.answer === o.label" class="tag bg-card">Jawabanmu</span>
                            <span v-if="isTkp(i)" class="tag" :class="i.result.scores[o.label] === 5 ? 'bg-ok-soft text-ok' : 'bg-page'">Skor {{ i.result.scores[o.label] }}</span>
                            <span v-else-if="i.result.scores[o.label] === 5" class="tag bg-ok-soft text-ok">Kunci</span>
                        </div>
                        <ZoomImage v-if="o.image" :image="o.image" small />
                    </li>
                </ul>
                <div class="mt-3 rounded-lg bg-page p-4"><b>Pembahasan</b><div class="mt-1"><RichText :text="i.result.explanation" /></div><ZoomImage v-if="i.result.explanation_image" :image="i.result.explanation_image" /></div>
                <QuestionTools :session-id="id" :position="i.position" :question-id="i.question_id" :wrong="i.score < 5" :cause="causes.get(i.position) ?? null" :reported="reports.has(i.position)" @cause="causes.set(i.position, $event)" @reported="reports.add(i.position)" />
            </div>
        </details>
    </AppLayout>
</template>
