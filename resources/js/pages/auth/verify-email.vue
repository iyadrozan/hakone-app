<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/auth.vue'

defineOptions({
    layout: AuthLayout,
})

const page = usePage<{ flash?: { status?: string | null } }>()

const resendForm = useForm({})
const logoutForm = useForm({})

const resend = () => resendForm.post('/email/verification-notification')
const logout = () => logoutForm.post('/logout')
</script>

<template>
    <Head title="Verifikasi Email" />

    <div class="space-y-5">
        <div v-if="page.props.flash?.status" class="rounded-2xl border border-ocean-200 bg-ocean-50 px-4 py-3 text-sm text-ocean-700">
            Link verifikasi baru sudah dikirim ke email kamu.
        </div>

        <p class="text-sm leading-6 text-muted-foreground">
            Sebelum melanjutkan, cek email kamu untuk link verifikasi. Kalau belum masuk, kirim ulang dari tombol di bawah.
        </p>

        <button type="button" class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground transition hover:bg-ocean-600 disabled:cursor-not-allowed disabled:opacity-70" :disabled="resendForm.processing" @click="resend">
            {{ resendForm.processing ? 'Mengirim...' : 'Kirim ulang email verifikasi' }}
        </button>

        <button type="button" class="inline-flex h-11 w-full items-center justify-center rounded-xl border border-border bg-background px-4 text-sm font-semibold text-foreground transition hover:bg-muted disabled:cursor-not-allowed disabled:opacity-70" :disabled="logoutForm.processing" @click="logout">
            Keluar
        </button>

        <Link href="/login" class="inline-flex text-sm font-semibold text-ocean-600 hover:text-ocean-700">
            Kembali ke login
        </Link>
    </div>
</template>
