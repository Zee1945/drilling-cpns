<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ name: string }>();

// Semua ikon digambar dalam kotak 24x24.
const paths: Record<string, string> = {
    dashboard: 'M4 4h6v9H4zM14 4h6v5h-6zM14 13h6v7h-6zM4 17h6v3H4z',
    practice: 'M4 20l1-4L16 5l3 3L8 19zM14 7l3 3M13 20h7',
    lesson: 'M12 6v14M12 6c-2-1.6-5-2-9-2v14c4 0 7 .4 9 2 2-1.6 5-2 9-2V4c-4 0-7 .4-9 2',
    mistake: 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18M9 9l6 6M15 9l-6 6',
    history: 'M3 4v5h5M3.5 9a9 9 0 1 1-.5 4M12 7v5l3 2',
    bank: 'M4 6c0-4 16-4 16 0s-16 4-16 0v12c0 4 16 4 16 0V6M4 12c0 4 16 4 16 0',
    report: 'M5 21V4M5 4h13l-3 4.5L18 13H5',
    import: 'M12 3v12M7 10l5 5l5-5M4 17v4h16v-4',
    manage: 'M14 3H6v18h12V7zM14 3v4h4M9 12h6M9 16h6',
    calendar: 'M4 6h16v15H4zM4 10h16M8 3v4M16 3v4',
    settings: 'M4 7h8M16 7h4M4 17h4M12 17h8M14 5a2 2 0 1 0 0 4a2 2 0 1 0 0-4M10 15a2 2 0 1 0 0 4a2 2 0 1 0 0-4',
    users: 'M9 4a4 4 0 1 0 0 8a4 4 0 1 0 0-8M2 21c0-8 14-8 14 0M16 4a4 4 0 0 1 0 8M18 15c3 .8 4 3 4 6',
    account: 'M12 3a4.5 4.5 0 1 0 0 9a4.5 4.5 0 1 0 0-9M4 21c0-8 16-8 16 0',
    sun: 'M12 8a4 4 0 1 0 0 8a4 4 0 1 0 0-8M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.4 1.4M17.6 17.6L19 19M5 19l1.4-1.4M17.6 6.4L19 5',
    moon: 'M20 14A8.5 8.5 0 1 1 10 4a7 7 0 0 0 10 10z',
    logout: 'M10 4H5v16h5M15 8l4 4l-4 4M19 12H9',
    menu: 'M4 6h16M4 12h16M4 18h16',
    close: 'M6 6l12 12M18 6L6 18',
};
const path = computed(() => paths[props.name]);
</script>

<template>
    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="path" /></svg>
</template>
