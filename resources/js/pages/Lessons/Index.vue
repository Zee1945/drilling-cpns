<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { Figure } from '@/lib/ProgressBar.vue';
import { percent } from '@/lib/chart';

interface Topic { slug: string; name: string; group: string | null; summary: string; keywords: string[]; current: Figure }
const props = defineProps<{ subjects: { code: string; name: string; topics: Topic[] }[] }>();

const tab = ref(new URLSearchParams(location.search).get('tes') ?? 'TWK');
const search = ref('');
const text: Record<string, string> = { TWK: 'text-twk', TIU: 'text-tiu', TKP: 'text-tkp' };
const edge: Record<string, string> = { TWK: 'border-twk', TIU: 'border-tiu', TKP: 'border-tkp' };

const groups = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.subjects.filter((s) => q || s.code === tab.value).flatMap((s) => {
        const rows = s.topics.map((t, i) => ({ ...t, number: i + 1 })).filter((t) => !q || [t.name, t.group, t.summary, ...t.keywords].join(' ').toLowerCase().includes(q));
        return [...new Set(rows.map((t) => t.group))].map((g) => ({ subject: s.code, title: g ? `Kemampuan ${g.toLowerCase()}` : s.name, rows: rows.filter((t) => t.group === g) }));
    });
});
function open(code: string) { tab.value = code; search.value = ''; }
</script>

<template>
    <AppLayout title="Materi" subtitle="Pilih tes, lalu buka sub-materi yang ingin dipelajari">
        <div class="grid grid-cols-3 gap-2 sm:gap-3" role="group" aria-label="Pilih tes">
            <button v-for="s in subjects" :key="s.code" class="rounded-xl border-2 bg-card p-3 text-left sm:p-4" :class="!search && tab === s.code ? edge[s.code] : 'border-line'" :aria-pressed="!search && tab === s.code" @click="open(s.code)">
                <b class="block text-lg" :class="text[s.code]">{{ s.code }}</b>
                <span class="hidden sm:block">{{ s.name }}</span>
                <small class="text-muted">{{ s.topics.length }} sub-materi</small>
            </button>
        </div>
        <input v-model="search" type="search" class="field mt-3" placeholder="Cari di semua materi" aria-label="Cari materi" />

        <div aria-live="polite">
            <section v-for="g in groups" :key="g.subject + g.title" class="mt-6">
                <h2 :class="text[g.subject]">{{ g.title }}</h2>
                <div class="mt-2 overflow-hidden rounded-xl border border-line bg-card">
                    <Link v-for="t in g.rows" :key="t.slug" :href="`/materi/${t.slug}`" class="flex items-center gap-4 border-b border-line p-4 last:border-0 hover:bg-soft">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-page font-bold tabular-nums" :class="text[g.subject]">{{ t.number }}</span>
                        <span class="min-w-0 flex-1"><b class="block">{{ t.name }}</b><span class="line-clamp-2 text-sm text-muted">{{ t.summary }}</span></span>
                        <span class="shrink-0 text-right text-sm"><template v-if="t.current.count"><b class="block text-base tabular-nums">{{ percent(t.current.percent) }}</b><span class="text-muted">{{ t.current.few ? 'data sedikit' : 'pemahaman' }}</span></template><span v-else class="text-muted">Belum dilatih</span></span>
                        <span aria-hidden="true" class="text-muted">›</span>
                    </Link>
                </div>
            </section>
            <p v-if="!groups.length" class="card mt-4">Materi tidak ditemukan. Coba kata lain.</p>
        </div>
    </AppLayout>
</template>
