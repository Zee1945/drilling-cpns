<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TextField from '@/lib/TextField.vue';

interface Row { id: number; name: string; email: string; role: string; is_active: boolean; must_change_password: boolean }

defineProps<{ users: Row[] }>();

const page = usePage();
const form = useForm({ name: '', email: '', role: 'peserta' });

function toggle(u: Row) {
    if (!u.is_active || confirm(`Nonaktifkan ${u.name}? Akun ini langsung keluar dari semua perangkat.`)) router.patch(`/admin/pengguna/${u.id}/status`, {}, { preserveScroll: true });
}
function reset(u: Row) {
    if (confirm(`Reset password ${u.name}? Password lama tidak bisa dipakai lagi.`)) router.post(`/admin/pengguna/${u.id}/reset-password`);
}
</script>

<template>
    <AppLayout title="Pengguna" subtitle="Akun hanya dibuat oleh admin">
        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
            <section class="card">
                <h2>Daftar akun</h2>
                <div v-for="u in users" :key="u.id" class="border-b border-line py-4 last:border-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="min-w-48 flex-1"><b>{{ u.name }}</b><p class="text-sm break-all text-muted">{{ u.email }} · {{ u.role }}</p></div>
                        <span class="tag" :class="u.is_active ? 'bg-ok-soft text-ok' : 'bg-bad-soft text-bad'">{{ u.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        <span v-if="u.must_change_password" class="tag bg-warn-soft text-warn">Wajib ganti password</span>
                    </div>
                    <div v-if="u.id !== page.props.user?.id" class="mt-2 flex flex-wrap gap-2">
                        <button class="btn" @click="toggle(u)">{{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        <button class="btn" @click="reset(u)">Reset password</button>
                    </div>
                </div>
            </section>
            <form class="card" @submit.prevent="form.post('/admin/pengguna', { onSuccess: () => form.reset() })">
                <h2 class="mb-4">Buat akun</h2>
                <TextField v-model="form.name" label="Nama" :error="form.errors.name" />
                <TextField v-model="form.email" label="Email" type="email" :error="form.errors.email" />
                <label class="mb-4 block"><span class="mb-1 block font-medium">Peran</span>
                    <select v-model="form.role" class="field"><option value="peserta">Peserta</option><option value="admin">Admin</option></select></label>
                <p class="mb-4 text-sm text-muted">Password sementara dibuat otomatis.</p>
                <button class="btn btn-brand" :disabled="form.processing">Buat akun</button>
            </form>
        </div>
    </AppLayout>
</template>
