<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import RichText from '@/lib/RichText.vue';
import { dayText } from '@/lib/practice';

const props = defineProps<{ import: { id: number; filename: string }; rows: { line: number; code: string; topic: string; date: string; body: string; images: number; errors: string[] }[] }>();
const form = useForm<{ file?: string }>({});
const bad = computed(() => props.rows.filter((r) => r.errors.length).length);
</script>

<template>
    <AppLayout title="Periksa impor" :subtitle="props.import.filename">
        <p class="mb-4 rounded-lg p-4" :class="bad ? 'bg-bad-soft text-bad' : 'bg-ok-soft text-ok'">
            {{ bad ? `${bad} dari ${rows.length} baris salah. Tidak ada soal yang disimpan. Perbaiki file, lalu unggah lagi.` : `${rows.length} soal siap disimpan.` }}
        </p>
        <p v-if="form.errors.file" role="alert" class="mb-4 text-bad">{{ form.errors.file }}</p>
        <div class="mb-4 flex flex-wrap gap-2">
            <button v-if="!bad" class="btn btn-brand" :disabled="form.processing" @click="form.post(`/admin/impor/${props.import.id}`)">Simpan {{ rows.length }} soal</button>
            <Link href="/admin/impor" class="btn">Unggah file lain</Link>
        </div>
        <section class="card">
            <div v-for="r in rows" :key="r.line" class="border-b border-line py-3 last:border-0">
                <p class="text-sm text-muted">Baris {{ r.line }} · <b>{{ r.code || 'tanpa kode' }}</b> · {{ r.topic }}<template v-if="!r.errors.length"> · {{ dayText(r.date) }}</template><template v-if="r.images"> · {{ r.images }} gambar</template></p>
                <RichText :text="r.body" />
                <ul v-if="r.errors.length" class="mt-1 list-disc pl-5 text-bad"><li v-for="e in r.errors" :key="e">{{ e }}</li></ul>
            </div>
        </section>
    </AppLayout>
</template>
