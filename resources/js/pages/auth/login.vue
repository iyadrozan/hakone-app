<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/auth.vue'

defineOptions({
    layout: AuthLayout,
})

const page = usePage<{ flash?: { error?: string | null; status?: string | null } }>()

const form = useForm({
    email: '',
    password: '',
    remember: false,
})

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    })
}
</script>

<template>
    <Head title="Login" />

    <form class="space-y-5" @submit.prevent="submit">
        <div v-if="page.props.flash?.error" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ page.props.flash.error }}
        </div>

        <div v-if="page.props.flash?.status" class="rounded-2xl border border-ocean-200 bg-ocean-50 px-4 py-3 text-sm text-ocean-700">
            {{ page.props.flash.status }}
        </div>

        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="email">Email</label>
            <input
                id="email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm text-foreground outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100"
                required
            />
            <p v-if="form.errors.email" class="text-sm text-red-600">{{ form.errors.email }}</p>
        </div>

        <div class="space-y-2">
            <div class="flex items-center justify-between gap-4">
                <label class="text-sm font-medium text-foreground" for="password">Password</label>
                <Link href="/forgot-password" class="text-sm font-medium text-ocean-600 hover:text-ocean-700">
                    Lupa password?
                </Link>
            </div>
            <input
                id="password"
                v-model="form.password"
                type="password"
                autocomplete="current-password"
                class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm text-foreground outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100"
                required
            />
            <p v-if="form.errors.password" class="text-sm text-red-600">{{ form.errors.password }}</p>
        </div>

        <label class="flex items-center gap-3 text-sm text-muted-foreground">
            <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-border text-ocean-600 focus:ring-ocean-500" />
            Tetap masuk di perangkat ini
        </label>

        <button
            type="submit"
            class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground transition hover:bg-ocean-600 disabled:cursor-not-allowed disabled:opacity-70"
            :disabled="form.processing"
        >
            {{ form.processing ? 'Memproses...' : 'Masuk' }}
        </button>

        <p class="text-sm text-muted-foreground">
            Belum punya akun?
            <Link href="/register" class="font-semibold text-ocean-600 hover:text-ocean-700">
                Daftar sekarang
            </Link>
        </p>
    </form>
</template>
