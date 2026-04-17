<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/auth.vue'

defineOptions({
    layout: AuthLayout,
})

const intents = [
    {
        value: 'renter',
        label: 'Daftar sebagai Penyewa',
        description: 'Akun langsung aktif dan bisa dipakai untuk melihat tagihan.',
    },
    {
        value: 'owner_request',
        label: 'Ajukan sebagai Owner',
        description: 'Admin akan review dulu lalu menghubungi via WhatsApp sebelum akun owner aktif.',
    },
] as const

const form = useForm({
    intent: 'renter',
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
})

const submit = () => {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    })
}
</script>

<template>
    <Head title="Register" />

    <form class="space-y-5" @submit.prevent="submit">
        <div class="grid gap-3">
            <button
                v-for="intent in intents"
                :key="intent.value"
                type="button"
                :class="[
                    'rounded-2xl border px-4 py-4 text-left transition',
                    form.intent === intent.value
                        ? 'border-ocean-300 bg-ocean-50'
                        : 'border-slate-200 bg-white hover:border-ocean-200',
                ]"
                @click="form.intent = intent.value"
            >
                <p class="font-semibold text-slate-900">{{ intent.label }}</p>
                <p class="mt-1 text-sm leading-6 text-slate-600">{{ intent.description }}</p>
            </button>
        </div>

        <div
            v-if="form.intent === 'owner_request'"
            class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900"
        >
            Pengajuan owner tidak langsung aktif. Setelah submit, admin akan review dan menghubungi lo via WhatsApp untuk langkah berikutnya.
        </div>

        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="name">Nama lengkap</label>
            <input id="name" v-model="form.name" type="text" class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100" required />
            <p v-if="form.errors.name" class="text-sm text-red-600">{{ form.errors.name }}</p>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="email">Email</label>
            <input id="email" v-model="form.email" type="email" class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100" required />
            <p v-if="form.errors.email" class="text-sm text-red-600">{{ form.errors.email }}</p>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="phone">Nomor HP</label>
            <input id="phone" v-model="form.phone" type="text" class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100" />
            <p v-if="form.errors.phone" class="text-sm text-red-600">{{ form.errors.phone }}</p>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="password">Password</label>
            <input id="password" v-model="form.password" type="password" class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100" required />
            <p v-if="form.errors.password" class="text-sm text-red-600">{{ form.errors.password }}</p>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="password_confirmation">Konfirmasi password</label>
            <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100" required />
        </div>

        <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground transition hover:bg-ocean-600 disabled:cursor-not-allowed disabled:opacity-70" :disabled="form.processing">
            {{ form.processing ? 'Memproses...' : form.intent === 'owner_request' ? 'Kirim Pengajuan Owner' : 'Daftar' }}
        </button>

        <p class="text-sm text-muted-foreground">
            Sudah punya akun?
            <Link href="/login" class="font-semibold text-ocean-600 hover:text-ocean-700">
                Masuk
            </Link>
        </p>
    </form>
</template>
