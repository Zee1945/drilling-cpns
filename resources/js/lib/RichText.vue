<script setup lang="ts">
import katex from 'katex';
import { computed } from 'vue';

/** Teks biasa. Bagian \( ... \) ditampilkan sebagai rumus. HTML tidak pernah dijalankan. */
const props = defineProps<{ text: string | null }>();

const parts = computed(() =>
    (props.text ?? '').split(/(\\\([\s\S]+?\\\)|\\\[[\s\S]+?\\\])/).map((part) => {
        const math = /^\\([([])([\s\S]+)\\[)\]]$/.exec(part);
        return math ? { html: katex.renderToString(math[2], { displayMode: math[1] === '[', throwOnError: false, trust: false, maxExpand: 200 }) } : { text: part };
    }),
);
</script>

<template><span class="break-words whitespace-pre-line"><template v-for="(p, i) in parts" :key="i"><span v-if="p.html" v-html="p.html" /><template v-else>{{ p.text }}</template></template></span></template>
