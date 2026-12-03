<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Icon from '@/lib/Icon.vue';
import type { Account, Notice } from '@/types';

defineProps<{ title: string; subtitle?: string }>();

const page = usePage<{ user: Account; notice: Notice | null; open_reports: number }>();
const user = computed(() => page.props.user);
const notice = computed(() => page.props.notice);
const open = ref(false);
const dark = ref(document.documentElement.classList.contains('dark'));

const links = computed(() => [
    ...(user.value.must_change_password ? [] : [{ href: '/dashboard', icon: 'dashboard', label: 'Dashboard' }, { href: '/latihan', icon: 'practice', label: 'Latihan' }, { href: '/materi', icon: 'lesson', label: 'Materi' }, { href: '/soal-salah', icon: 'mistake', label: 'Soal salah' }, { href: '/riwayat', icon: 'history', label: 'Riwayat' }]),
    ...(user.value.is_admin && !user.value.must_change_password ? [{ href: '/admin/soal', icon: 'bank', label: 'Bank soal' }, { href: '/admin/tanggal-soal', icon: 'calendar', label: 'Tanggal soal' }, { href: '/admin/laporan', icon: 'report', label: page.props.open_reports ? `Laporan soal (${page.props.open_reports})` : 'Laporan soal' }, { href: '/admin/impor', icon: 'import', label: 'Impor soal' }, { href: '/admin/materi', icon: 'manage', label: 'Kelola materi' }, { href: '/admin/simulasi', icon: 'settings', label: 'Atur simulasi' }, { href: '/admin/pengguna', icon: 'users', label: 'Pengguna' }] : []),
    { href: '/akun', icon: 'account', label: 'Akun saya' },
]);

function toggleTheme() {
    dark.value = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', dark.value ? 'dark' : 'light');
}
</script>

<template>
    <Head :title="title" />
    <div class="min-h-screen lg:grid lg:grid-cols-[232px_minmax(0,1fr)]">
        <div class="flex items-center justify-between border-b border-line bg-card px-4 py-2 lg:hidden">
            <span class="text-lg font-bold text-brand">Drilling CPNS</span>
            <button class="btn" :aria-expanded="open" aria-controls="menu" @click="open = !open"><Icon :name="open ? 'close' : 'menu'" />Menu</button>
        </div>

        <nav id="menu" aria-label="Menu utama" class="flex-col gap-1 border-line bg-card p-3 max-lg:border-b lg:sticky lg:top-0 lg:flex lg:h-screen lg:overflow-y-auto lg:border-r lg:pt-5" :class="open ? 'flex' : 'hidden'">
            <span class="mb-3 hidden px-3 text-lg font-bold text-brand lg:block">Drilling CPNS</span>
            <Link v-for="link in links" :key="link.href" :href="link.href" class="flex min-h-11 items-center gap-3 rounded-lg px-3 hover:bg-soft" :class="{ 'bg-soft font-semibold text-brand': page.url.startsWith(link.href) }" :aria-current="page.url.startsWith(link.href) ? 'page' : undefined"><Icon :name="link.icon" />{{ link.label }}</Link>
            <div class="mt-auto grid gap-2 pt-4">
                <span class="truncate px-3 text-sm text-muted">{{ user.name }}</span>
                <button class="btn" @click="toggleTheme"><Icon :name="dark ? 'sun' : 'moon'" />{{ dark ? 'Mode terang' : 'Mode gelap' }}</button>
                <button class="btn" @click="router.post('/logout')"><Icon name="logout" />Keluar</button>
            </div>
        </nav>

        <main class="mx-auto w-full max-w-6xl p-4 lg:p-7">
            <h1>{{ title }}</h1>
            <p v-if="subtitle" class="text-muted">{{ subtitle }}</p>
            <div v-if="notice" role="status" class="mt-4 rounded-lg bg-ok-soft p-4 text-ok">
                {{ notice.text }}
                <p v-if="notice.password" class="mt-1">
                    Password sementara: <code class="font-bold select-all">{{ notice.password }}</code><br />
                    Catat sekarang. Password ini hanya tampil sekali.
                </p>
            </div>
            <div class="mt-5"><slot /></div>
        </main>
    </div>
</template>
