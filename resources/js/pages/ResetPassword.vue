<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import TextField from '@/lib/TextField.vue';

const props = defineProps<{ token: string; email: string }>();
const form = useForm({ ...props, password: '', password_confirmation: '' });
</script>

<template>
    <Head title="Ganti password" />
    <div class="grid min-h-screen place-items-center p-5">
        <form class="card w-full max-w-sm" @submit.prevent="form.post('/ganti-password', { onError: () => form.reset('password', 'password_confirmation') })">
            <p class="text-lg font-bold text-brand">Drilling CPNS</p>
            <h1 class="mb-5">Ganti password</h1>
            <TextField v-model="form.email" label="Email akun" type="email" autocomplete="username" :error="form.errors.email" />
            <TextField v-model="form.password" label="Password baru (minimal 8 karakter)" type="password" autocomplete="new-password" :error="form.errors.password" />
            <TextField v-model="form.password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" />
            <button class="btn btn-brand w-full" :disabled="form.processing">Simpan password</button>
            <Link href="/login" class="mt-3 inline-flex min-h-11 items-center text-brand underline">Kembali ke halaman masuk</Link>
        </form>
    </div>
</template>
