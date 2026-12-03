<script lang="ts">
export interface Figure { count: number; score: number; max: number; percent: number; few: boolean }
</script>

<script setup lang="ts">
import { percent } from '@/lib/chart';

defineProps<{ name: string; current: Figure; average?: Figure; subject: string }>();
const fill: Record<string, string> = { TWK: 'bg-twk', TIU: 'bg-tiu', TKP: 'bg-tkp' };
</script>

<template>
    <div class="py-2">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
            <span>{{ name }}<small v-if="current.count && current.few" class="ml-2 text-muted">data masih sedikit</small></span>
            <span class="tabular-nums"><b>{{ current.count ? percent(current.percent) : 'Belum dilatih' }}</b><span v-if="average" class="ml-2 text-sm text-muted">rata-rata {{ average.count ? percent(average.percent) : '-' }}</span></span>
        </div>
        <div class="relative mt-1 h-2.5 rounded-full bg-line" aria-hidden="true">
            <div class="h-full rounded-full" :class="fill[subject]" :style="{ width: `${current.percent}%` }" />
            <span v-if="average?.count" class="absolute -top-1 h-4.5 w-1 -translate-x-1/2 rounded bg-ink ring-2 ring-card" :style="{ left: `${average.percent}%` }" />
        </div>
    </div>
</template>
