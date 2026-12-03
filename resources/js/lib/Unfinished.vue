<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { onMounted } from 'vue';
import type { Account } from '@/types';
import { padStore } from '@/lib/padStore';
import { duration } from '@/lib/practice';

const props = defineProps<{ list: { id: number; title: string; total: number; answered: number; seconds_left: number | null }[] }>();

const user = usePage<{ user: Account }>().props.user.id;
// Bersihkan coretan dari latihan yang sudah selesai. Daftar diambil ulang dulu, karena tombol kembali bisa menampilkan daftar lama.
onMounted(() => router.reload({ only: ['unfinished'], onSuccess: () => padStore.keepOnly(user, props.list.map((s) => s.id)) }));
</script>

<template>
    <section v-if="list.length" class="card mb-4">
        <h2>Lanjutkan latihan</h2>
        <div v-for="s in list" :key="s.id" class="flex flex-wrap items-center gap-3 border-b border-line py-3 last:border-0">
            <div class="min-w-48 flex-1">
                <b>{{ s.title }}</b>
                <p class="text-sm text-muted">{{ s.answered }} dari {{ s.total }} soal terjawab · {{ s.seconds_left === null ? 'tanpa timer mundur' : `sisa ${duration(s.seconds_left)}, waktu terus berjalan` }}</p>
            </div>
            <Link :href="`/latihan/${s.id}`" class="btn btn-brand">Lanjutkan</Link>
        </div>
    </section>
</template>
