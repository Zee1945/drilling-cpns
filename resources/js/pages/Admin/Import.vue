<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

interface Log { id: number; filename: string; row_count: number; status: 'preview' | 'saved' | 'failed'; message: string | null; created_at: string }

defineProps<{ logs: Log[]; batches: { name: string; question_count: number; ran_at: string }[] }>();

const form = useForm<{ file: File | null }>({ file: null });
const names = { preview: 'Belum disimpan', saved: 'Disimpan', failed: 'Gagal' };
const date = (v: string) => new Date(v).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta', dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <AppLayout title="Impor soal" subtitle="Dari Excel, atau lewat seeder">
        <div class="grid items-start gap-4 lg:grid-cols-2">
            <form class="card" @submit.prevent="form.post('/admin/impor')">
                <h2 class="mb-3">Excel</h2>
                <ol class="mb-4 list-decimal space-y-2 pl-5">
                    <li><a href="/admin/impor/template" class="font-medium text-brand underline">Unduh template</a> dan isi soalnya.</li>
                    <li>Ada gambar? Buat ZIP berisi <code>soal.xlsx</code> dan folder <code>images</code>.</li>
                    <li>Unggah file, periksa hasilnya, lalu simpan.</li>
                </ol>
                <label class="mb-4 block"><span class="mb-1 block font-medium">File .xlsx atau .zip (maksimal 50 MB)</span>
                    <input type="file" accept=".xlsx,.zip" class="field" @change="form.file = ($event.target as HTMLInputElement).files?.[0] ?? null" /></label>
                <p v-if="form.errors.file" role="alert" class="mb-4 rounded-lg bg-bad-soft p-3 text-bad">{{ form.errors.file }}</p>
                <button class="btn btn-brand" :disabled="form.processing || !form.file">{{ form.processing ? 'Membaca file…' : 'Unggah dan periksa' }}</button>
            </form>
            <section class="card">
                <h2 class="mb-3">Seeder</h2>
                <p class="mb-3">Taruh paket di <code>database/soal</code>, lalu jalankan <code>php artisan soal:seed</code>. Paket yang tercatat di bawah tidak dijalankan lagi.</p>
                <p v-if="!batches.length" class="text-muted">Belum ada paket yang dijalankan.</p>
                <div v-for="b in batches" :key="b.name" class="border-b border-line py-2 last:border-0"><b class="break-all">{{ b.name }}</b><p class="text-sm text-muted">{{ b.question_count }} soal · {{ date(b.ran_at) }}</p></div>
            </section>
        </div>
        <section class="card mt-4">
            <h2 class="mb-2">Riwayat impor</h2>
            <p v-if="!logs.length" class="text-muted">Belum ada impor.</p>
            <div v-for="l in logs" :key="l.id" class="border-b border-line py-3 last:border-0">
                <b class="break-all">{{ l.filename }}</b> <span class="tag" :class="l.status === 'saved' ? 'bg-ok-soft text-ok' : l.status === 'failed' ? 'bg-bad-soft text-bad' : 'bg-warn-soft text-warn'">{{ names[l.status] }}</span>
                <p class="text-sm text-muted">{{ date(l.created_at) }} · {{ l.row_count }} soal<template v-if="l.message"> · {{ l.message }}</template></p>
            </div>
        </section>
    </AppLayout>
</template>
