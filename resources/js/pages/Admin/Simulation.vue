<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

interface Subject { code: string; total: number; topics: { id: number; name: string; count: number; have: number }[] }
const props = defineProps<{ subjects: Subject[] }>();

const read = () => Object.fromEntries(props.subjects.flatMap((s) => s.topics.map((t) => [t.id, t.count]))) as Record<number, number>;
const form = useForm({ counts: read() });
const sum = (s: Subject) => s.topics.reduce((n, t) => n + (Number(form.counts[t.id]) || 0), 0);
const reset = () => router.delete('/admin/simulasi', { preserveScroll: true, onSuccess: () => { form.counts = read(); } });
</script>

<template>
    <AppLayout title="Pembagian simulasi" subtitle="Jumlah soal tiap sub-materi dalam simulasi 110 soal">
        <p class="mb-4 text-muted">Kisi-kisi hanya mengatur jumlah per tes. Pembagian per sub-materi boleh diubah di sini.</p>
        <form @submit.prevent="form.put('/admin/simulasi', { preserveScroll: true })">
            <div class="grid items-start gap-4 lg:grid-cols-3">
                <section v-for="s in subjects" :key="s.code" class="card">
                    <h2>{{ s.code }}</h2>
                    <p role="status" :class="sum(s) === s.total ? 'text-ok' : 'text-bad'">Jumlah {{ sum(s) }} dari {{ s.total }}{{ sum(s) === s.total ? '' : ', belum pas' }}</p>
                    <label v-for="t in s.topics" :key="t.id" class="flex items-center gap-3 border-b border-line py-2 last:border-0">
                        <span class="flex-1">{{ t.name }}<small class="block" :class="t.have < (form.counts[t.id] || 0) ? 'text-warn' : 'text-muted'">Tersedia {{ t.have }}{{ t.have < (form.counts[t.id] || 0) ? ', kurang' : '' }}</small></span>
                        <input v-model.number="form.counts[t.id]" type="number" min="0" max="110" required class="field w-20!" />
                    </label>
                </section>
            </div>
            <p v-for="(e, k) in form.errors" :key="k" role="alert" class="mt-3 text-bad">{{ e }}</p>
            <div class="mt-4 flex flex-wrap gap-2"><button class="btn btn-brand" :disabled="form.processing || subjects.some((s) => sum(s) !== s.total)">Simpan</button><button type="button" class="btn" @click="reset">Bagi serata mungkin</button></div>
        </form>
    </AppLayout>
</template>
