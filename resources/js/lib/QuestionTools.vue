<script setup lang="ts">
import { ref, useId } from 'vue';
import { send, SendError } from '@/lib/practice';

const props = defineProps<{ sessionId: number; position: number; questionId: number; wrong: boolean; cause: string | null; reported: boolean }>();
const emit = defineEmits<{ cause: [value: string | null]; reported: [] }>();

const causes = [['konsep', 'Belum paham konsep'], ['teliti', 'Kurang teliti'], ['waktu', 'Kurang waktu'], ['menebak', 'Menebak']] as const;
const reasons = [['kunci', 'Kunci salah'], ['soal', 'Soal tidak jelas'], ['gambar', 'Gambar bermasalah'], ['pembahasan', 'Pembahasan salah'], ['lain', 'Lainnya']] as const;
const id = useId();
const picked = ref(props.cause);
const done = ref(props.reported);
const open = ref(false);
const reason = ref('kunci');
const note = ref('');
const busy = ref(false);
const error = ref('');

async function run(job: () => Promise<void>) {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try { await job(); } catch (e) {
        const x = e as SendError;
        error.value = x.status === 422 ? x.data.message : x.status === 401 || x.status === 419 ? 'Sesi login habis. Muat ulang halaman, lalu masuk lagi.' : 'Belum tersimpan. Periksa koneksi, lalu coba lagi.';
    } finally { busy.value = false; }
}
const choose = (value: string) => run(async () => {
    const cause = picked.value === value ? null : value;
    await send(`/latihan/${props.sessionId}/soal/${props.position}/penyebab`, { cause });
    picked.value = cause;
    emit('cause', cause);
});
const report = () => run(async () => {
    await send(`/soal/${props.questionId}/lapor`, { reason: reason.value, note: note.value || null });
    done.value = true;
    open.value = false;
    emit('reported');
});
</script>

<template>
    <div class="mt-4 grid gap-3">
        <div v-if="wrong" role="group" :aria-labelledby="`${id}-c`">
            <p :id="`${id}-c`" class="mb-2 font-semibold">Kenapa belum tepat? <span class="font-normal text-muted">Klik lagi untuk menghapus pilihan.</span></p>
            <div class="flex flex-wrap gap-2"><button v-for="[v, name] in causes" :key="v" class="btn" :class="{ 'btn-brand': picked === v }" :aria-pressed="picked === v" :disabled="busy" @click="choose(v)">{{ name }}</button></div>
        </div>
        <p v-if="done && !open" class="text-sm text-muted" role="status">Laporanmu sudah terkirim ke admin. <button class="min-h-11 underline" @click="open = true">Ubah laporan</button></p>
        <button v-else-if="!open" class="btn w-fit" @click="open = true">Laporkan soal ini</button>
        <form v-if="open" class="grid gap-3 rounded-lg bg-page p-4" @submit.prevent="report">
            <label>Masalahnya<select v-model="reason" class="field mt-1"><option v-for="[v, name] in reasons" :key="v" :value="v">{{ name }}</option></select></label>
            <label>Penjelasan {{ reason === 'lain' ? '' : '(boleh kosong)' }}<textarea v-model="note" class="field mt-1" rows="3" maxlength="1000" :required="reason === 'lain'" /></label>
            <div class="flex flex-wrap gap-2"><button type="button" class="btn" @click="open = false">Batal</button><button class="btn btn-brand" :disabled="busy">Kirim laporan</button></div>
        </form>
        <p v-if="error" role="alert" class="text-bad">{{ error }}</p>
    </div>
</template>
