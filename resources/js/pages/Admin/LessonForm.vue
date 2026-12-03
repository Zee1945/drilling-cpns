<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps<{
    subject: string;
    topic: { slug: string; name: string };
    lesson: { summary: string; points: string[]; steps: string[]; keywords: string[]; trap: string | null; trick: string; example_question_id: number | null } | null;
    questions: { id: number; label: string }[];
}>();

const l = props.lesson;
const form = useForm({
    summary: l?.summary ?? '', points: l?.points.join('\n') ?? '', steps: l?.steps.join('\n') ?? '', keywords: l?.keywords.join('\n') ?? '',
    trap: l?.trap ?? '', trick: l?.trick ?? '',
    example_question_id: (l?.example_question_id && props.questions.some((q) => q.id === l.example_question_id) ? l.example_question_id : '') as number | '',
});
const lines = (s: string) => s.split('\n').map((x) => x.trim()).filter(Boolean);
const fields = [
    ['summary', 'Penjelasan', '', 4], ['points', 'Poin inti', 'Satu poin per baris', 5], ['steps', 'Langkah menjawab', 'Satu langkah per baris', 5],
    ['keywords', 'Kata kunci', 'Satu kata kunci per baris', 4], ['trap', 'Jebakan', 'Boleh kosong', 3], ['trick', 'Trik cepat', '', 3],
] as const;
// Error per baris (points.2) ditampilkan di kolomnya.
const errors = computed(() => Object.fromEntries(Object.entries(form.errors).map(([k, v]) => [k.split('.')[0], v])) as Record<string, string>);
const save = () => form.transform((d) => ({ ...d, points: lines(d.points), steps: lines(d.steps), keywords: lines(d.keywords), trap: d.trap || null, example_question_id: d.example_question_id || null })).put(`/admin/materi/${props.topic.slug}`);
</script>

<template>
    <AppLayout :title="`Ubah materi: ${topic.name}`" :subtitle="subject">
        <form class="card max-w-3xl" @submit.prevent="save">
            <p class="mb-4 text-sm text-muted">Tulis rumus di antara \( dan \).</p>
            <label v-for="[name, label, help, rows] in fields" :key="name" class="mb-4 block">
                <span class="font-medium">{{ label }}</span><span v-if="help" class="ml-2 text-sm text-muted">{{ help }}</span>
                <textarea v-model="form[name]" class="field mt-1" :rows="rows" :required="name !== 'trap'" :aria-invalid="!!errors[name]" />
                <span v-if="errors[name]" role="alert" class="text-sm text-bad">{{ errors[name] }}</span>
            </label>
            <label class="mb-4 block"><span class="font-medium">Contoh soal</span>
                <select v-model="form.example_question_id" class="field mt-1"><option value="">Otomatis: soal aktif pertama</option><option v-for="q in questions" :key="q.id" :value="q.id">{{ q.label }}</option></select>
                <span v-if="errors.example_question_id" role="alert" class="text-sm text-bad">{{ errors.example_question_id }}</span>
            </label>
            <div class="flex flex-wrap gap-2"><button class="btn btn-brand" :disabled="form.processing">Simpan materi</button><Link href="/admin/materi" class="btn">Batal</Link></div>
        </form>
    </AppLayout>
</template>
