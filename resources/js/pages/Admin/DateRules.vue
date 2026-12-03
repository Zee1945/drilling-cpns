<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { dayText } from '@/lib/practice';

interface DateRule { mode: string; from: string; to: string; months: number }
interface Subject { code: string; name: string; need: number; topics: { id: number; name: string }[]; rule: DateRule }

const props = defineProps<{
    subjects: Subject[];
    counts: { topic: number; date: string; n: number }[];
    starts: { months: number; from: string }[];
}>();

const modes = [['semua', 'Semua tanggal', 'Tidak dibatasi'], ['bulan', 'Beberapa bulan terakhir', 'Batasnya maju sendiri setiap hari'], ['sejak', 'Sejak tanggal', 'Soal baru otomatis ikut'], ['rentang', 'Dari tanggal sampai tanggal', 'Hanya soal di antara dua tanggal']];
const colors: Record<string, string> = { TWK: 'border-t-twk', TIU: 'border-t-tiu', TKP: 'border-t-tkp' };
const form = useForm({ rules: Object.fromEntries(props.subjects.map((s) => [s.code, { ...s.rule }])) as Record<string, DateRule> });
const dialog = ref<HTMLDialogElement>();

function problem(r: DateRule): string {
    if (r.mode === 'sejak' && !r.from) return 'Isi tanggal mulai.';
    if (r.mode === 'rentang' && (!r.from || !r.to)) return 'Isi kedua tanggal.';
    if (r.mode === 'rentang' && r.from > r.to) return 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.';
    return '';
}
function range(r: DateRule): { from: string; to: string } {
    if (r.mode === 'bulan') return { from: props.starts.find((s) => s.months === r.months)?.from ?? '', to: '' };
    return { from: r.mode === 'semua' ? '' : r.from, to: r.mode === 'rentang' ? r.to : '' };
}
function text(r: DateRule): string {
    const { from, to } = range(r);
    return !from ? 'Semua tanggal' : to ? `${dayText(from)} – ${dayText(to)}` : `Sejak ${dayText(from)}`;
}
const results = computed(() => props.subjects.map((s) => {
    const rule = form.rules[s.code];
    const { from, to } = range(rule);
    const topics = s.topics.map((t) => {
        const rows = props.counts.filter((c) => c.topic === t.id);
        const sum = (list: typeof rows) => list.reduce((n, c) => n + c.n, 0);
        return { name: t.name, all: sum(rows), used: sum(rows.filter((c) => (!from || c.date >= from) && (!to || c.date <= to))) };
    });
    return { ...s, rule, problem: problem(rule), topics, all: topics.reduce((n, t) => n + t.all, 0), used: topics.reduce((n, t) => n + t.used, 0), empty: topics.filter((t) => !t.used) };
}));
const invalid = computed(() => results.value.some((r) => r.problem));
const none = computed(() => results.value.filter((r) => !r.problem && !r.used).map((r) => r.code));

function save() {
    dialog.value?.close();
    form.put('/admin/tanggal-soal', { preserveScroll: true, onSuccess: () => form.defaults() });
}
const submit = () => (none.value.length ? dialog.value?.showModal() : save());
</script>

<template>
    <AppLayout title="Tanggal soal" subtitle="Pilih soal yang dipakai untuk latihan dan simulasi baru">
        <p class="mb-4 rounded-lg bg-warn-soft p-4 text-warn">Soal di luar tanggal tidak dihapus. Riwayat, latihan yang sedang berjalan, soal salah, soal ditandai, dan contoh di materi tidak berubah.</p>
        <form @submit.prevent="submit">
            <div class="grid items-start gap-4 xl:grid-cols-3">
                <section v-for="s in results" :key="s.code" class="card border-t-4" :class="colors[s.code]">
                    <h2>{{ s.code }}</h2>
                    <p class="mb-3 text-sm text-muted">{{ s.name }}. Berlaku untuk semua sub-materi.</p>
                    <fieldset class="grid gap-2">
                        <legend class="sr-only">Tanggal soal {{ s.code }}</legend>
                        <label v-for="[value, label, help] in modes" :key="value" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-line p-3 hover:bg-soft has-checked:border-brand has-checked:bg-soft">
                            <input v-model="s.rule.mode" type="radio" :name="`mode-${s.code}`" :value="value" class="size-5 accent-brand" />
                            <span>{{ label }}<small class="block text-muted">{{ help }}</small></span>
                        </label>
                    </fieldset>
                    <label v-if="s.rule.mode === 'bulan'" class="mt-3 block"><span class="mb-1 block font-medium">Lama</span><select v-model.number="s.rule.months" class="field"><option v-for="m in starts" :key="m.months" :value="m.months">{{ m.months }} bulan terakhir</option></select></label>
                    <label v-if="s.rule.mode === 'sejak' || s.rule.mode === 'rentang'" class="mt-3 block"><span class="mb-1 block font-medium">{{ s.rule.mode === 'sejak' ? 'Mulai tanggal' : 'Dari tanggal' }}</span><input v-model="s.rule.from" type="date" class="field" /></label>
                    <label v-if="s.rule.mode === 'rentang'" class="mt-3 block"><span class="mb-1 block font-medium">Sampai tanggal</span><input v-model="s.rule.to" type="date" class="field" /></label>

                    <div role="status" class="mt-4">
                        <p v-if="s.problem" class="rounded-lg bg-bad-soft p-3 text-bad">{{ s.problem }}</p>
                        <template v-else>
                            <p><b class="text-2xl">{{ s.used }}</b> dari {{ s.all }} soal dipakai</p>
                            <p class="text-sm text-muted">{{ text(s.rule) }}</p>
                            <p v-if="s.used < s.need" class="mt-2 rounded-lg bg-warn-soft p-3 text-warn">Simulasi butuh {{ s.need }} soal. Kurang {{ s.need - s.used }}.</p>
                            <p v-if="s.empty.length" class="mt-2 rounded-lg bg-bad-soft p-3 text-bad">{{ s.empty.length }} sub-materi tanpa soal: {{ s.empty.map((t) => t.name).join(', ') }}.</p>
                        </template>
                    </div>
                    <details v-if="!s.problem" class="mt-3"><summary class="cursor-pointer py-2 text-sm text-muted">Jumlah per sub-materi</summary><p v-for="t in s.topics" :key="t.name" class="flex justify-between gap-3 py-1"><span>{{ t.name }}</span><b class="whitespace-nowrap">{{ t.used }} dari {{ t.all }}</b></p></details>
                </section>
            </div>
            <p v-for="(e, k) in form.errors" :key="k" role="alert" class="mt-3 text-bad">{{ e }}</p>
            <div class="card mt-4 flex flex-wrap items-center gap-2">
                <span class="min-w-52 flex-1 text-sm text-muted">{{ invalid ? 'Lengkapi tanggal sebelum menyimpan.' : form.isDirty ? 'Ada perubahan yang belum disimpan.' : 'Semua perubahan sudah disimpan.' }}</span>
                <button type="button" class="btn" :disabled="!form.isDirty" @click="form.reset()">Batalkan perubahan</button>
                <button class="btn btn-brand" :disabled="invalid || !form.isDirty || form.processing">Simpan</button>
            </div>
        </form>
        <dialog ref="dialog" class="m-auto w-[min(92vw,440px)] rounded-xl bg-card p-5 text-ink backdrop:bg-black/60" aria-labelledby="nd">
            <h2 id="nd">Tidak ada soal yang cocok</h2>
            <p class="mt-2">{{ none.join(' dan ') }} tidak punya soal untuk latihan dan simulasi baru. Soal lama tidak akan dipakai sebagai pengganti.</p>
            <div class="mt-4 flex flex-wrap justify-end gap-2"><button class="btn" @click="dialog?.close()">Batal</button><button class="btn btn-brand" @click="save">Tetap simpan</button></div>
        </dialog>
    </AppLayout>
</template>
