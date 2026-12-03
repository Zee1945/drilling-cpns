<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { Figure } from '@/lib/ProgressBar.vue';
import RichText from '@/lib/RichText.vue';
import ZoomImage from '@/lib/ZoomImage.vue';
import { percent } from '@/lib/chart';
import { SendError, send, type Item, type Result } from '@/lib/practice';

const props = defineProps<{
    subject: { code: string; name: string };
    topic: { slug: string; name: string; group: string | null };
    number: number; total: number;
    previous: { slug: string; name: string } | null; next: { slug: string; name: string } | null;
    lesson: { summary: string; points: string[]; steps: string[]; keywords: string[]; trap: string | null; trick: string } | null;
    example: (Item & { id: number }) | null;
    current: Figure;
}>();

const sections = computed(() => [
    ...(props.lesson ? [['inti', 'Penjelasan']] : []),
    ...(props.example ? [['contoh', 'Contoh soal']] : []),
    ...(props.lesson ? [['cara', 'Cara menjawab'], ['kata', 'Kata kunci'], ...(props.lesson.trap ? [['jebakan', 'Waspada jebakan']] : []), ['trik', 'Trik cepat']] : []),
].map(([id, name], i) => ({ id, name, number: i + 1 })));
const num = (id: string) => sections.value.find((s) => s.id === id)?.number;

// Daftar isi
const here = ref(sections.value[0]?.id);
let hold = 0;
let watcher: IntersectionObserver | undefined;
function jump(id: string) {
    here.value = id;
    hold = Date.now() + 900;
    const el = document.getElementById(`bagian-${id}`)!;
    el.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    el.focus({ preventScroll: true });
}
onMounted(() => {
    watcher = new IntersectionObserver((list) => {
        const hit = list.find((e) => e.isIntersecting);
        if (hit && Date.now() > hold) here.value = hit.target.id.slice(7);
    }, { rootMargin: '-20% 0px -70% 0px' });
    document.querySelectorAll('[id^="bagian-"]').forEach((s) => watcher!.observe(s));
});
onBeforeUnmount(() => watcher?.disconnect());

// Contoh soal
const picked = ref('');
const result = ref<Result | null>(null);
const busy = ref(false);
const problem = ref('');
const box = ref<HTMLElement>();
async function choose(label: string) {
    if (busy.value || result.value) return;
    busy.value = true;
    problem.value = '';
    picked.value = label;
    try {
        result.value = (await send(`/materi/${props.topic.slug}/contoh`, { answer: label, id: props.example!.id })) as Result;
        nextTick(() => box.value?.focus({ preventScroll: true }));
    } catch (e) {
        picked.value = '';
        problem.value = (e as SendError).status === 409 ? 'Contoh soal baru saja diganti. Muat ulang halaman ini.' : 'Jawaban belum bisa diperiksa. Coba lagi.';
    } finally { busy.value = false; }
}
const tkp = computed(() => props.subject.code === 'TKP');
const best = computed(() => Object.entries(result.value?.scores ?? {}).find(([, n]) => n === 5)?.[0].toUpperCase());
const score = computed(() => result.value?.scores[picked.value] ?? 0);
const color: Record<string, string> = { TWK: 'bg-twk', TIU: 'bg-tiu', TKP: 'bg-tkp' };
const edge: Record<string, string> = { TWK: 'border-twk', TIU: 'border-tiu', TKP: 'border-tkp' };
</script>

<template>
    <AppLayout :title="topic.name" :subtitle="`Sub-materi ${number} dari ${total} · ${current.count ? `pemahaman saat ini ${percent(current.percent)}${current.few ? ' (data masih sedikit)' : ''}` : 'belum dilatih'}`">
        <div class="mb-6 flex flex-wrap items-center gap-3 border-b-3 pb-4" :class="edge[subject.code]">
            <nav aria-label="Lokasi" class="flex-1 text-sm text-muted"><Link :href="`/materi?tes=${subject.code}`" class="underline">Materi {{ subject.code }}</Link>{{ topic.group ? ` / ${topic.group}` : '' }}</nav>
            <Link :href="`/latihan?tes=${subject.code}&topik=${topic.slug}`" class="btn btn-brand">Latih materi ini</Link>
        </div>
        <p v-if="!lesson" class="card mb-4">Materi ini belum diisi admin.</p>

        <div class="gap-8 lg:grid lg:grid-cols-[200px_minmax(0,1fr)]">
            <nav aria-label="Isi materi" class="sticky top-0 z-5 -mx-4 mb-4 flex gap-1 overflow-x-auto border-b border-line bg-page px-4 py-2 lg:top-6 lg:mx-0 lg:flex-col lg:self-start lg:border-0 lg:p-0">
                <button v-for="s in sections" :key="s.id" class="flex min-h-11 shrink-0 items-center gap-2 rounded-lg px-3 text-left hover:bg-soft" :class="here === s.id ? 'bg-soft font-semibold' : ''" :aria-current="here === s.id ? 'true' : undefined" @click="jump(s.id)"><span class="grid size-6 place-items-center rounded-full text-sm" :class="here === s.id ? [color[subject.code], 'text-card'] : 'bg-line'">{{ s.number }}</span>{{ s.name }}</button>
            </nav>

            <div class="max-w-3xl min-w-0">
                <template v-if="lesson">
                    <section id="bagian-inti" tabindex="-1" class="section"><h2>{{ num('inti') }}. Penjelasan</h2>
                        <p class="text-lg leading-relaxed"><RichText :text="lesson.summary" /></p>
                        <ul class="mt-4 grid gap-2"><li v-for="p in lesson.points" :key="p" class="rounded-lg border-l-4 bg-card p-3" :class="edge[subject.code]"><RichText :text="p" /></li></ul>
                    </section>
                </template>

                <section v-if="example" id="bagian-contoh" tabindex="-1" class="section"><h2>{{ num('contoh') }}. Contoh soal</h2>
                    <p class="text-sm text-muted">Coba jawab dulu. Pembahasan muncul setelah kamu memilih. Jawaban ini tidak masuk riwayat.</p>
                    <div class="mt-3 text-lg"><RichText :text="example.body" /></div>
                    <ZoomImage v-if="example.image" :image="example.image" />
                    <div class="mt-3 grid gap-2" role="group" aria-label="Pilihan jawaban contoh">
                        <div v-for="o in example.options" :key="o.label" class="rounded-lg border-2 bg-card" :class="picked === o.label ? 'border-brand' : 'border-line'">
                            <button class="flex min-h-12 w-full items-start gap-3 rounded-lg p-3 text-left enabled:hover:bg-soft" :aria-pressed="picked === o.label" :disabled="busy || !!result" @click="choose(o.label)">
                                <b>{{ o.label.toUpperCase() }}.</b><span class="min-w-0 flex-1"><RichText v-if="o.body" :text="o.body" /><span v-else class="text-muted">Gambar {{ o.label.toUpperCase() }}</span></span>
                                <template v-if="result"><span v-if="tkp" class="tag" :class="result.scores[o.label] === 5 ? 'bg-ok-soft text-ok' : 'bg-page'">Skor {{ result.scores[o.label] }}</span><span v-else-if="result.scores[o.label] === 5" class="tag bg-ok-soft text-ok">Kunci</span><span v-else-if="picked === o.label" class="tag bg-bad-soft text-bad">Salah</span></template>
                            </button>
                            <div v-if="o.image" class="pb-2 pl-9"><ZoomImage :image="o.image" small /></div>
                        </div>
                    </div>
                    <p v-if="problem" role="alert" class="mt-3 text-bad">{{ problem }}</p>
                    <div v-if="result" ref="box" tabindex="-1" role="status" class="mt-3 rounded-lg p-4" :class="score === 5 ? 'bg-ok-soft text-ok' : 'bg-warn-soft text-warn'">
                        <b>{{ tkp ? `Skormu ${score}. Jawaban terbaik: ${best}.` : score === 5 ? 'Benar.' : `Belum tepat. Kunci: ${best}.` }}</b> <RichText :text="result.explanation" />
                        <ZoomImage v-if="result.explanation_image" :image="result.explanation_image" />
                    </div>
                </section>

                <template v-if="lesson">
                    <section id="bagian-cara" tabindex="-1" class="section"><h2>{{ num('cara') }}. Cara menjawab</h2>
                        <ol class="grid gap-3"><li v-for="(x, i) in lesson.steps" :key="x" class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full font-bold text-card" :class="color[subject.code]">{{ i + 1 }}</span><span class="pt-1"><RichText :text="x" /></span></li></ol>
                    </section>
                    <section id="bagian-kata" tabindex="-1" class="section"><h2>{{ num('kata') }}. Kata kunci</h2>
                        <p class="mb-2 text-sm text-muted">Jika kata ini muncul di soal, ingat materi ini.</p>
                        <div class="flex flex-wrap gap-2"><span v-for="k in lesson.keywords" :key="k" class="rounded-full border border-line bg-card px-3 py-1"><RichText :text="k" /></span></div>
                    </section>
                    <section v-if="lesson.trap" id="bagian-jebakan" tabindex="-1" class="section"><h2>{{ num('jebakan') }}. Waspada jebakan</h2><p class="rounded-lg bg-warn-soft p-4 text-warn"><RichText :text="lesson.trap" /></p></section>
                    <section id="bagian-trik" tabindex="-1" class="section"><h2>{{ num('trik') }}. Trik cepat</h2><p class="rounded-lg bg-ok-soft p-4 text-ok"><RichText :text="lesson.trick" /></p></section>
                </template>

                <nav aria-label="Sub-materi lain" class="flex flex-wrap justify-between gap-2">
                    <Link v-if="previous" :href="`/materi/${previous.slug}`" class="btn">← {{ previous.name }}</Link><span v-else />
                    <Link v-if="next" :href="`/materi/${next.slug}`" class="btn">{{ next.name }} →</Link>
                </nav>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.section { margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 1px solid var(--line); scroll-margin-top: 5rem; outline: none; }
.section h2 { margin-bottom: 0.75rem; font-size: 1.25rem; }
</style>
