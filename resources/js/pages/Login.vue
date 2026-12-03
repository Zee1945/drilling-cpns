<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import TextField from '@/lib/TextField.vue';

defineProps<{ canReset: boolean }>();
const page = usePage();
const form = useForm({ email: '', password: '', remember: false });
</script>

<template>
    <Head title="Masuk" />
    <div class="grid min-h-screen place-items-center p-5">
        <form class="card w-full max-w-sm" @submit.prevent="form.post('/login', { onError: () => form.reset('password') })">
            <p class="text-lg font-bold text-brand">Drilling CPNS</p>
            <h1 class="mb-5">Masuk</h1>
            <p v-if="page.props.notice" role="status" class="mb-4 rounded-lg bg-ok-soft p-3 text-ok">{{ page.props.notice.text }}</p>
            <TextField v-model="form.email" label="Email" type="email" autocomplete="username" :error="form.errors.email" />
            <TextField v-model="form.password" label="Password" type="password" autocomplete="current-password" :error="form.errors.password" />
            <label class="mb-4 flex min-h-11 items-center gap-2"><input v-model="form.remember" type="checkbox" class="size-5 accent-brand" /> Tetap masuk di perangkat ini</label>
            <button class="btn btn-brand w-full" :disabled="form.processing">Masuk</button>
            <Link v-if="canReset" href="/lupa-password" class="mt-3 inline-flex min-h-11 items-center text-brand underline">Lupa password?</Link>
            <p class="mt-2 text-sm text-muted">{{ canReset ? 'Belum punya akun? Hubungi admin.' : 'Belum punya akun atau lupa password? Hubungi admin.' }}</p>
        </form>
    </div>
</template>
