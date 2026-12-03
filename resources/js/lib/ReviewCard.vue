<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

export interface Review { due: number; next: string | null; next_count: number; limit: number; active: boolean }
defineProps<{ review: Review }>();
const busy = ref(false);
const start = () => router.post('/ulang-berkala', {}, { onStart: () => { busy.value = true; }, onFinish: () => { busy.value = false; } });
</script>

<template>
    <section class="card flex flex-wrap items-center gap-4">
        <div class="min-w-60 flex-1">
            <h2>Ulang berkala</h2>
            <p v-if="review.due">{{ review.due }} soal perlu diulang hari ini.<template v-if="review.due > review.limit"> Dikerjakan {{ review.limit }} soal sekali jalan.</template></p>
            <p v-else-if="review.next">Hari ini tidak ada. Berikutnya {{ review.next_count }} soal pada {{ review.next }}.</p>
            <p v-else>Belum ada jadwal. Soal yang salah otomatis masuk ke sini.</p>
            <p class="mt-1 text-sm text-muted">Soal salah muncul lagi setelah 1, 3, 7, dan 14 hari. Salah lagi, mulai dari 1 hari.</p>
        </div>
        <button v-if="review.due || review.active" class="btn btn-brand" :disabled="busy" @click="start">{{ review.active ? 'Lanjutkan ulang berkala' : 'Mulai ulang' }}</button>
    </section>
</template>
