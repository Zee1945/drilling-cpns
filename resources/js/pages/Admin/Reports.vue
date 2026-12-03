<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import RichText from '@/lib/RichText.vue';

interface Row { id: number; reason: string; note: string | null; user: string; date: string; question: { id: number; code: string; body: string; is_active: boolean; topic: string } }
defineProps<{ status: string; reports: { data: Row[]; total: number; prev_page_url: string | null; next_page_url: string | null; current_page: number; last_page: number } }>();
const mark = (r: Row, done: boolean) => router.patch(`/admin/laporan/${r.id}`, { done }, { preserveScroll: true });
const toggle = (r: Row) => router.patch(`/admin/soal/${r.question.id}/status`, {}, { preserveScroll: true });
</script>

<template>
    <AppLayout title="Laporan soal" subtitle="Soal yang dilaporkan bermasalah oleh pengguna">
        <div class="mb-4 flex flex-wrap gap-2">
            <Link v-for="[v, name] in [['baru', 'Belum ditangani'], ['selesai', 'Selesai']]" :key="v" :href="`/admin/laporan?status=${v}`" class="btn" :class="{ 'btn-brand': status === v }" :aria-current="status === v ? 'page' : undefined">{{ name }}</Link>
        </div>
        <article v-for="r in reports.data" :key="r.id" class="card mb-3">
            <div class="flex flex-wrap items-center gap-2"><h2 class="min-w-48 flex-1">{{ r.reason }}</h2><span v-if="!r.question.is_active" class="tag bg-bad-soft text-bad">Soal nonaktif</span></div>
            <p class="text-sm text-muted">{{ r.user }} · {{ r.date }} WIB · {{ r.question.topic }} · {{ r.question.code }}</p>
            <p v-if="r.note" class="mt-2 break-words whitespace-pre-line">{{ r.note }}</p>
            <div class="mt-3 rounded-lg bg-page p-3"><RichText :text="r.question.body" /></div>
            <div class="mt-3 flex flex-wrap gap-2">
                <Link :href="`/admin/soal/${r.question.id}/ubah`" class="btn">Ubah soal</Link>
                <button class="btn" @click="toggle(r)">{{ r.question.is_active ? 'Nonaktifkan soal' : 'Aktifkan soal' }}</button>
                <button class="btn" :class="{ 'btn-brand': status === 'baru' }" @click="mark(r, status === 'baru')">{{ status === 'baru' ? 'Tandai selesai' : 'Buka lagi' }}</button>
            </div>
        </article>
        <p v-if="!reports.data.length" class="card">{{ status === 'baru' ? 'Tidak ada laporan baru.' : 'Belum ada laporan yang selesai.' }}</p>
        <nav v-if="reports.last_page > 1" class="mt-4 flex items-center gap-3" aria-label="Halaman">
            <Link v-if="reports.prev_page_url" :href="reports.prev_page_url" class="btn">Sebelumnya</Link>
            <span>Halaman {{ reports.current_page }} dari {{ reports.last_page }}</span>
            <Link v-if="reports.next_page_url" :href="reports.next_page_url" class="btn">Berikutnya</Link>
        </nav>
    </AppLayout>
</template>
