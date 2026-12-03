<script setup lang="ts">
import { ref, useId, watch } from 'vue';

export interface ImageValue { file: File | null; url: string; description: string }

defineProps<{ label: string; error?: string }>();
const model = defineModel<ImageValue | null>({ required: true });
const id = useId();
const over = ref(false);
const problem = ref('');

function pick(file?: File | null) {
    if (!file) return;
    problem.value = !['image/png', 'image/jpeg', 'image/webp'].includes(file.type) ? 'Pakai PNG, JPG, atau WebP.' : file.size > 2 * 1024 * 1024 ? 'Ukuran gambar maksimal 2 MB.' : '';
    if (!problem.value) model.value = { file, url: URL.createObjectURL(file), description: model.value?.description ?? '' };
}
function chosen(e: Event) {
    const input = e.target as HTMLInputElement;
    pick(input.files?.[0]);
    input.value = '';
}
function paste(e: ClipboardEvent) {
    const file = e.clipboardData?.files[0];
    if (file) { e.preventDefault(); pick(file); }
}
watch(() => model.value?.url, (_, old) => { if (old?.startsWith('blob:')) URL.revokeObjectURL(old); });
</script>

<template>
    <div class="mb-4 rounded-lg border-2 border-dashed border-muted p-3" :class="{ 'bg-soft': over }" tabindex="0" :aria-label="`${label}. Tempel gambar dengan Ctrl+V`" @paste="paste" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; pick($event.dataTransfer?.files[0])">
        <label :for="id" class="block font-medium">{{ label }}</label>
        <p class="mb-2 text-sm text-muted">Pilih, seret, atau klik kotak ini lalu Ctrl+V</p>
        <input :id="id" type="file" accept="image/png,image/jpeg,image/webp" class="max-w-full" @change="chosen" />
        <template v-if="model">
            <img :src="model.url" alt="Pratinjau gambar" class="my-3 max-h-40 max-w-full rounded bg-white" />
            <label class="block"><span class="mb-1 block font-medium">Deskripsi gambar (wajib)</span><input v-model="model.description" class="field" /></label>
            <button type="button" class="btn mt-2 text-bad" @click="model = null">Hapus gambar</button>
        </template>
        <p v-if="problem || error" role="alert" class="mt-2 text-sm text-bad">{{ problem || error }}</p>
    </div>
</template>
