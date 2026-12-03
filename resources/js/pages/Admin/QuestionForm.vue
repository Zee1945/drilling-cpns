<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ImageField, { type ImageValue } from '@/lib/ImageField.vue';
import RichText from '@/lib/RichText.vue';

interface Subject { code: string; name: string; topics: { slug: string; name: string }[] }
interface Saved {
    id: number; code: string; topic: string; difficulty: string; date: string; body: string; explanation: string; source: string;
    options: Record<string, { body: string; score: number }>;
    images: Record<string, { url: string; description: string }>;
}

const props = defineProps<{ subjects: Subject[]; question: Saved | null; today: string }>();
const labels = ['a', 'b', 'c', 'd', 'e'];
const old = props.question;

const form = useForm({
    code: old?.code ?? '', topic: old?.topic ?? props.subjects[0].topics[0].slug, difficulty: old?.difficulty ?? 'sedang', date: old?.date ?? props.today,
    body: old?.body ?? '', explanation: old?.explanation ?? '', source: old?.source ?? '',
    key: labels.find((l) => old?.options[l]?.score === 5) ?? '',
});
const options = reactive(Object.fromEntries(labels.map((l, i) => [l, { body: old?.options[l]?.body ?? '', score: old?.options[l]?.score || 5 - i }])));
const images = reactive<Record<string, ImageValue | null>>(Object.fromEntries(['soal', ...labels, 'pembahasan'].map((s) => [s, old?.images[s] ? { file: null, ...old.images[s] } : null])));
const subject = computed(() => props.subjects.find((s) => s.topics.some((t) => t.slug === form.topic))!);
const tkp = computed(() => subject.value.code === 'TKP');
const errors = computed(() => form.errors as Record<string, string>);

function save() {
    form.transform((data) => ({
        ...data,
        ...(old ? { _method: 'put' } : {}),
        options,
        images: Object.fromEntries(Object.entries(images).filter(([, v]) => v).map(([slot, v]) => [slot, { description: v!.description, ...(v!.file ? { file: v!.file } : {}) }])),
    })).post(old ? `/admin/soal/${old.id}` : '/admin/soal', { forceFormData: true, onError: () => scrollTo({ top: 0 }) });
}
</script>

<template>
    <AppLayout :title="old ? 'Ubah soal' : 'Buat soal'" :subtitle="old?.code">
        <div v-if="form.hasErrors" role="alert" class="mb-4 rounded-lg bg-bad-soft p-4 text-bad"><b>Soal belum disimpan:</b><ul class="list-disc pl-5"><li v-for="e in errors" :key="e">{{ e }}</li></ul></div>
        <div class="grid items-start gap-4 lg:grid-cols-2">
            <form class="card" @submit.prevent="save">
                <label class="mb-4 block"><span class="mb-1 block font-medium">Kode unik</span><input v-model="form.code" class="field" /></label>
                <label class="mb-4 block"><span class="mb-1 block font-medium">Sub-materi</span><select v-model="form.topic" class="field"><optgroup v-for="s in subjects" :key="s.code" :label="s.code"><option v-for="t in s.topics" :key="t.slug" :value="t.slug">{{ t.name }}</option></optgroup></select></label>
                <label class="mb-4 block"><span class="mb-1 block font-medium">Kesulitan</span><select v-model="form.difficulty" class="field"><option v-for="d in ['mudah', 'sedang', 'sulit']" :key="d">{{ d }}</option></select></label>
                <label class="mb-4 block"><span class="mb-1 block font-medium">Tanggal soal</span><input v-model="form.date" type="date" required class="field" /></label>
                <label class="mb-4 block"><span class="mb-1 block font-medium">Soal</span><textarea v-model="form.body" rows="4" class="field" /><span class="text-sm text-muted">Rumus: \(\frac{1}{2}\)</span></label>
                <ImageField v-model="images.soal" label="Gambar soal (boleh kosong)" :error="errors.image_soal" />

                <h2 class="mb-2">{{ tkp ? 'Pilihan dan skor 1–5' : 'Pilihan dan kunci' }}</h2>
                <div v-for="l in labels" :key="l" class="mb-3">
                    <div class="flex items-center gap-2">
                        <b class="uppercase">{{ l }}</b>
                        <input v-model="options[l].body" class="field min-w-0 flex-1" :aria-label="`Pilihan ${l.toUpperCase()}`" />
                        <select v-if="tkp" v-model.number="options[l].score" class="field !w-20" :aria-label="`Skor ${l.toUpperCase()}`"><option v-for="n in 5" :key="n" :value="n">{{ n }}</option></select>
                        <label v-else class="flex min-h-11 items-center gap-2"><input v-model="form.key" type="radio" name="key" :value="l" class="size-5 accent-brand" /> Kunci</label>
                    </div>
                    <details class="mt-1" :open="!!images[l]"><summary class="cursor-pointer py-2 text-sm text-muted">Gambar pilihan {{ l.toUpperCase() }}</summary><ImageField v-model="images[l]" :label="`Gambar pilihan ${l.toUpperCase()}`" :error="errors[`image_${l}`]" /></details>
                </div>

                <label class="mb-4 block"><span class="mb-1 block font-medium">Pembahasan</span><textarea v-model="form.explanation" rows="4" class="field" /></label>
                <ImageField v-model="images.pembahasan" label="Gambar pembahasan (boleh kosong)" :error="errors.image_pembahasan" />
                <label class="mb-4 block"><span class="mb-1 block font-medium">Sumber (boleh kosong)</span><input v-model="form.source" class="field" /></label>
                <div class="flex flex-wrap gap-2"><button class="btn btn-brand" :disabled="form.processing">Simpan soal</button><Link href="/admin/soal" class="btn">Batal</Link></div>
            </form>

            <section class="card lg:sticky lg:top-5" aria-label="Pratinjau">
                <h2 class="mb-3">Pratinjau</h2>
                <p class="mb-3 text-sm text-muted">{{ subject.code }} · {{ subject.topics.find((t) => t.slug === form.topic)?.name }} · {{ form.difficulty }}</p>
                <img v-if="images.soal" :src="images.soal.url" :alt="images.soal.description" class="mb-3 max-h-60 max-w-full rounded bg-white" />
                <p class="mb-3 text-lg"><RichText :text="form.body || 'Soal akan tampil di sini.'" /></p>
                <div v-for="l in labels" :key="l" class="mb-2 flex items-start gap-2 rounded-lg border border-line p-3">
                    <b class="uppercase">{{ l }}.</b>
                    <div class="min-w-0 flex-1"><RichText :text="options[l].body" /><img v-if="images[l]" :src="images[l]!.url" :alt="images[l]!.description" class="max-h-24 max-w-full rounded bg-white" /></div>
                    <span v-if="tkp" class="tag bg-soft">Skor {{ options[l].score }}</span><span v-else-if="form.key === l" class="tag bg-ok-soft text-ok">Kunci</span>
                </div>
                <h3 class="mt-3 font-semibold">Pembahasan</h3>
                <RichText :text="form.explanation" />
                <img v-if="images.pembahasan" :src="images.pembahasan.url" :alt="images.pembahasan.description" class="mt-2 max-h-60 max-w-full rounded bg-white" />
            </section>
        </div>
    </AppLayout>
</template>
