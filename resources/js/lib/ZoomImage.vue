<script setup lang="ts">
import { ref } from 'vue';
import type { Picture } from '@/lib/practice';

defineProps<{ image: Picture; small?: boolean }>();
const dialog = ref<HTMLDialogElement>();
</script>

<template>
    <!-- Gambar soal selalu di atas putih, supaya garis gelap tetap terlihat di mode gelap. -->
    <button type="button" class="my-2 block w-fit max-w-full cursor-zoom-in rounded-lg border border-line bg-white p-2" :aria-label="`Perbesar gambar: ${image.description}`" @click.stop="dialog?.showModal()">
        <img loading="lazy" :src="image.url" :alt="image.description" :class="small ? 'max-h-28' : 'max-h-72'" class="max-w-full" />
    </button>
    <Teleport to="body">
        <dialog ref="dialog" class="m-auto max-h-[94vh] w-[min(94vw,1000px)] rounded-xl bg-card p-4 text-ink backdrop:bg-black/60" aria-label="Gambar diperbesar" @click.self="dialog?.close()">
            <div class="overflow-auto rounded-lg bg-white p-2"><img loading="lazy" :src="image.url" :alt="image.description" class="mx-auto max-h-[74vh] w-full object-contain" /></div>
            <button type="button" class="btn mt-3" @click="dialog?.close()">Tutup</button>
        </dialog>
    </Teleport>
</template>
