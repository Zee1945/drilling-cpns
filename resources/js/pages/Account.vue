<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TextField from '@/lib/TextField.vue';

const props = defineProps<{ target: { exam_date: string; daily_target: number | '' }; today: string }>();
const page = usePage();
const goal = useForm({ ...props.target });
const form = useForm({ current_password: '', password: '', password_confirmation: '' });
</script>

<template>
    <AppLayout title="Akun saya" :subtitle="page.props.user?.email">
        <p v-if="page.props.user?.must_change_password" class="mb-4 rounded-lg bg-warn-soft p-4 text-warn">Ganti password dulu sebelum memakai aplikasi.</p>
        <form class="card max-w-md" @submit.prevent="form.put('/akun/password', { onFinish: () => form.reset() })">
            <h2 class="mb-4">Ganti password</h2>
            <TextField v-model="form.current_password" label="Password lama" type="password" autocomplete="current-password" :error="form.errors.current_password" />
            <TextField v-model="form.password" label="Password baru (minimal 8 karakter)" type="password" autocomplete="new-password" :error="form.errors.password" />
            <TextField v-model="form.password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" />
            <button class="btn btn-brand" :disabled="form.processing">Simpan password</button>
        </form>
        <form v-if="!page.props.user?.must_change_password" class="card mt-4 max-w-md" @submit.prevent="goal.put('/akun/target', { preserveScroll: true })">
            <h2 class="mb-4">Target belajar</h2>
            <label class="mb-4 block"><span class="mb-1 block font-medium">Target soal per hari (boleh kosong)</span><input v-model="goal.daily_target" class="field" type="number" min="1" max="500" /></label>
            <p v-if="goal.errors.daily_target" role="alert" class="mb-4 text-sm text-bad">{{ goal.errors.daily_target }}</p>
            <label class="mb-4 block"><span class="mb-1 block font-medium">Tanggal ujian (boleh kosong)</span><input v-model="goal.exam_date" class="field" type="date" :min="today" /></label>
            <p v-if="goal.errors.exam_date" role="alert" class="mb-4 text-sm text-bad">{{ goal.errors.exam_date }}</p>
            <button class="btn btn-brand" :disabled="goal.processing">Simpan target</button>
        </form>
    </AppLayout>
</template>
