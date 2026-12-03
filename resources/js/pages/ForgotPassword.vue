<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import TextField from '@/lib/TextField.vue';

const page = usePage();
const form = useForm({ email: '' });
</script>

<template>
    <Head title="Lupa password" />
    <div class="grid min-h-screen place-items-center p-5">
        <form class="card w-full max-w-sm" @submit.prevent="form.post('/lupa-password')">
            <p class="text-lg font-bold text-brand">Drilling CPNS</p>
            <h1 class="mb-5">Lupa password</h1>
            <p v-if="page.props.notice" role="status" class="mb-4 rounded-lg bg-ok-soft p-3 text-ok">{{ page.props.notice.text }}</p>
            <TextField v-model="form.email" label="Email akun" type="email" autocomplete="username" :error="form.errors.email" />
            <button class="btn btn-brand w-full" :disabled="form.processing">Kirim tautan</button>
            <Link href="/login" class="mt-3 inline-flex min-h-11 items-center text-brand underline">Kembali ke halaman masuk</Link>
        </form>
    </div>
</template>
