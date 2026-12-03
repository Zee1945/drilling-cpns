<script lang="ts">
import { reactive } from 'vue';
import type { Pen } from '@/lib/scratchpad';

// Pilihan alat tetap sama saat pindah soal.
const pen = reactive<Pen>({ tool: 'pen', color: '#1e293b', width: 3 });
</script>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { padStore } from '@/lib/padStore';
import { Scratchpad, type Tool } from '@/lib/scratchpad';

const props = defineProps<{ user: number; session: number; position: number }>();

const host = ref<HTMLElement>();
const canvas = ref<HTMLCanvasElement>();
const canUndo = ref(false);
const canRedo = ref(false);
const unsaved = ref(false);
const loading = ref(true);
let pad: Scratchpad | undefined;

const tools: [Tool, string][] = [['pen', 'Pena'], ['erase', 'Penghapus'], ['hand', 'Geser']];
const colors = [['#1e293b', 'Hitam'], ['#1d4ed8', 'Biru'], ['#b91c1c', 'Merah'], ['#15803d', 'Hijau']];
const widths: [number, string][] = [[2, 'Tipis'], [3, 'Sedang'], [6, 'Tebal']];

onMounted(async () => {
    const { user, session, position } = props;
    pad = new Scratchpad(canvas.value!, host.value!, pen, (strokes) => {
        // Salinan polos, karena daftar asli terus berubah.
        padStore.write(user, session, position, [...strokes]).then(() => { unsaved.value = false; }, () => { unsaved.value = true; });
    }, (u, r) => { canUndo.value = u; canRedo.value = r; });
    const mine = pad;
    const old = await padStore.read(user, session, position).catch(() => undefined);
    if (old && pad === mine) mine.load(old);
    loading.value = false;
});
onBeforeUnmount(() => { pad?.destroy(); pad = undefined; });

function keys(e: KeyboardEvent) {
    const k = e.key.toLowerCase();
    if ((e.ctrlKey || e.metaKey) && k === 'z') { if (e.shiftKey) pad?.redo(); else pad?.undo(); }
    else if ((e.ctrlKey || e.metaKey) && k === 'y') pad?.redo();
    else if (e.shiftKey && k.startsWith('arrow')) pad?.pan(k === 'arrowleft' ? -60 : k === 'arrowright' ? 60 : 0, k === 'arrowup' ? -60 : k === 'arrowdown' ? 60 : 0);
    else return;
    e.preventDefault();
    e.stopPropagation();
}
</script>

<template>
    <section class="flex min-h-0 min-w-0 flex-col" :aria-label="`Kertas coret-coret soal ${position}`" @keydown="keys">
        <div role="toolbar" aria-label="Alat gambar" class="flex items-center gap-1.5 overflow-x-auto border-b border-line bg-card p-2 *:shrink-0 lg:flex-wrap">
            <button v-for="[t, name] in tools" :key="t" type="button" class="btn px-3" :class="{ 'btn-brand': pen.tool === t }" :aria-pressed="pen.tool === t" @click="pen.tool = t">{{ name }}</button>
            <span class="h-8 w-px bg-line" aria-hidden="true" />
            <button v-for="[c, name] in colors" :key="c" type="button" class="grid size-11 place-items-center rounded-lg border-2" :class="pen.color === c ? 'border-ink bg-soft' : 'border-transparent'" :aria-label="`Warna ${name}`" :title="name" :aria-pressed="pen.color === c" @click="pen.color = c; pen.tool = 'pen'"><span class="size-6 rounded-full border border-white" :style="{ background: c }" /></button>
            <span class="h-8 w-px bg-line" aria-hidden="true" />
            <button v-for="[w, name] in widths" :key="w" type="button" class="grid size-11 place-items-center rounded-lg border-2" :class="pen.width === w ? 'border-ink bg-soft' : 'border-transparent'" :aria-label="`Garis ${name}`" :title="name" :aria-pressed="pen.width === w" @click="pen.width = w"><span class="rounded-full bg-ink" :style="{ width: `${w * 2}px`, height: `${w * 2}px` }" /></button>
            <span class="h-8 w-px bg-line" aria-hidden="true" />
            <button type="button" class="btn px-3" :disabled="!canUndo || loading" title="Ctrl+Z" @click="pad?.undo()">Urungkan</button>
            <button type="button" class="btn px-3" :disabled="!canRedo || loading" title="Ctrl+Y" @click="pad?.redo()">Ulangi</button>
            <button type="button" class="btn px-3" :disabled="!canUndo || loading" @click="pad?.clear()">Hapus semua</button>
            <button type="button" class="btn w-11 px-0 text-lg" aria-label="Perkecil" title="Perkecil" @click="pad?.zoom(1 / 1.2)">−</button>
            <button type="button" class="btn w-11 px-0 text-lg" aria-label="Perbesar" title="Perbesar" @click="pad?.zoom(1.2)">+</button>
            <button type="button" class="btn px-3" @click="pad?.center()">Ke tengah</button>
        </div>
        <!-- Kertas selalu putih supaya warna pena sama di mode gelap. -->
        <div ref="host" class="relative min-h-0 flex-1 overflow-hidden bg-white" style="background-image: radial-gradient(#cbd5e1 1px, transparent 1.5px)">
            <canvas ref="canvas" tabindex="0" class="absolute inset-0 size-full touch-none select-none" :class="pen.tool === 'hand' ? 'cursor-grab' : 'cursor-crosshair'" style="-webkit-touch-callout: none" aria-label="Kertas coret-coret. Shift dan panah untuk menggeser." />
        </div>
        <p class="border-t border-line bg-card px-3 py-1 text-xs text-muted" role="status">
            <span v-if="unsaved" class="font-semibold text-bad">Coretan belum tersimpan dan bisa hilang saat pindah soal.</span>
            <template v-else>Geser: klik dua kali, tahan, lalu seret. Di layar sentuh bisa dengan dua jari; cubit untuk zoom.</template>
        </p>
    </section>
</template>
