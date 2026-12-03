<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { reactive, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import RichText from '@/lib/RichText.vue';
import { dayText } from '@/lib/practice';

interface Row { id: number; code: string; body: string; difficulty: string; is_active: boolean; date: string; in_date: boolean; topic: string; subject: string }
interface Subject { code: string; name: string; topics: { slug: string; name: string }[] }

const props = defineProps<{
    questions: { data: Row[]; total: number; prev_page_url: string | null; next_page_url: string | null; current_page: number; last_page: number };
    filters: Record<string, string | null>;
    subjects: Subject[];
    today: string;
}>();

const f = reactive({ cari: props.filters.cari ?? '', topik: props.filters.topik ?? '', kesulitan: props.filters.kesulitan ?? '', status: props.filters.status ?? '', tanggal: props.filters.tanggal ?? '', dari: props.filters.dari ?? '', sampai: props.filters.sampai ?? '' });
const apply = () => router.get('/admin/soal', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true, preserveScroll: true });
function clear() {
    Object.assign(f, { cari: '', topik: '', kesulitan: '', status: '', tanggal: '', dari: '', sampai: '' });
    apply();
}

const picked = ref<number[]>([]);
const date = ref(props.today);
watch(() => props.questions, () => { picked.value = []; });
const pickAll = (e: Event) => { picked.value = (e.target as HTMLInputElement).checked ? props.questions.data.map((q) => q.id) : []; };
const changeDates = () => {
    if (confirm(`Ubah tanggal ${picked.value.length} soal menjadi ${dayText(date.value)}?`)) router.patch('/admin/soal/tanggal', { ids: picked.value, date: date.value }, { preserveScroll: true });
};
</script>

<template>
    <AppLayout title="Bank soal" :subtitle="`${questions.total} soal`">
        <div class="mb-4 flex flex-wrap gap-2"><Link href="/admin/soal/baru" class="btn btn-brand">Buat soal</Link><Link href="/admin/impor" class="btn">Impor Excel</Link></div>
        <form class="card mb-4 grid gap-3 items-end sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="apply">
            <input v-model="f.cari" class="field" type="search" placeholder="Cari kode atau soal" aria-label="Cari kode atau soal" />
            <select v-model="f.topik" class="field" aria-label="Sub-materi" @change="apply"><option value="">Semua sub-materi</option><optgroup v-for="s in subjects" :key="s.code" :label="s.code"><option v-for="t in s.topics" :key="t.slug" :value="t.slug">{{ t.name }}</option></optgroup></select>
            <select v-model="f.kesulitan" class="field" aria-label="Kesulitan" @change="apply"><option value="">Semua kesulitan</option><option v-for="d in ['mudah', 'sedang', 'sulit']" :key="d">{{ d }}</option></select>
            <select v-model="f.status" class="field" aria-label="Status" @change="apply"><option value="">Semua status</option><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select>
            <select v-model="f.tanggal" class="field" aria-label="Tanggal soal" @change="apply"><option value="">Semua tanggal</option><option value="dipakai">Tanggalnya dipakai</option><option value="luar">Di luar tanggal</option></select>
            <label class="text-sm">Dari tanggal<input v-model="f.dari" type="date" class="field" @change="apply" /></label>
            <label class="text-sm">Sampai tanggal<input v-model="f.sampai" type="date" class="field" @change="apply" /></label>
            <div class="flex gap-2"><button class="btn flex-1">Cari</button><button type="button" class="btn" @click="clear">Hapus filter</button></div>
        </form>
        <section v-if="questions.data.length" class="card">
            <div class="flex flex-wrap items-center gap-3 border-b border-line pb-4">
                <label class="flex min-h-11 items-center gap-3"><input type="checkbox" class="size-5 accent-brand" :checked="picked.length === questions.data.length" @change="pickAll" />Pilih semua di halaman ini</label>
                <form v-if="picked.length" class="flex flex-1 flex-wrap items-center justify-end gap-2" @submit.prevent="changeDates">
                    <b role="status">{{ picked.length }} soal dipilih</b>
                    <input v-model="date" type="date" required class="field w-auto!" aria-label="Tanggal baru" /><button class="btn btn-brand">Ubah tanggal</button>
                </form>
            </div>
            <div v-for="q in questions.data" :key="q.id" class="flex flex-wrap items-center gap-3 border-b border-line py-4 last:border-0">
                <input v-model="picked" type="checkbox" :value="q.id" class="size-5 accent-brand" :aria-label="`Pilih ${q.code}`" />
                <div class="min-w-60 flex-1">
                    <p class="text-sm text-muted"><b>{{ q.code }}</b> · {{ q.subject }} · {{ q.topic }} · {{ q.difficulty }} · {{ dayText(q.date) }}</p>
                    <div class="line-clamp-2"><RichText :text="q.body" /></div>
                </div>
                <span class="tag" :class="q.is_active ? 'bg-ok-soft text-ok' : 'bg-bad-soft text-bad'">{{ q.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                <span v-if="!q.in_date" class="tag bg-warn-soft text-warn">Di luar tanggal</span>
                <Link :href="`/admin/soal/${q.id}/ubah`" class="btn">Ubah</Link>
                <button class="btn" @click="router.patch(`/admin/soal/${q.id}/status`, {}, { preserveScroll: true })">{{ q.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </div>
        </section>
        <p v-else class="card">Tidak ada soal yang cocok.</p>
        <nav v-if="questions.last_page > 1" class="mt-4 flex items-center gap-3" aria-label="Halaman">
            <Link v-if="questions.prev_page_url" :href="questions.prev_page_url" class="btn">Sebelumnya</Link>
            <span>Halaman {{ questions.current_page }} dari {{ questions.last_page }}</span>
            <Link v-if="questions.next_page_url" :href="questions.next_page_url" class="btn">Berikutnya</Link>
        </nav>
    </AppLayout>
</template>
