<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps<{ subjects: { code: string; topics: { slug: string; name: string; filled: boolean }[] }[] }>();
</script>

<template>
    <AppLayout title="Kelola materi" subtitle="Pilih sub-materi yang ingin diubah">
        <div class="grid items-start gap-4 lg:grid-cols-3">
            <section v-for="s in subjects" :key="s.code" class="card">
                <h2>{{ s.code }}</h2>
                <div v-for="t in s.topics" :key="t.slug" class="flex items-center gap-2 border-b border-line py-2 last:border-0">
                    <span class="flex-1">{{ t.name }}</span>
                    <span v-if="!t.filled" class="tag bg-warn-soft text-warn">Kosong</span>
                    <Link :href="`/admin/materi/${t.slug}`" class="btn" :aria-label="`Ubah ${t.name}`">Ubah</Link>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
