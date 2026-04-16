<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/auth.vue'

defineOptions({
    layout: AuthLayout,
})

const page = usePage<{ flash?: { status?: string | null } }>()

const form = useForm({
    email: '',
})

const submit = () => {
    form.post('/forgot-password')
}
</script>

<template>
    <Head title="Lupa Password" />

    <form class="space-y-5" @submit.prevent="submit">
        <div v-if="page.props.flash?.status" class="rounded-2xl border border-ocean-200 bg-ocean-50 px-4 py-3 text-sm text-ocean-700">
            {{ page.props.flash.status }}
        </div>

        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="email">Email</label>
            <input id="email" v-model="form.email" type="email" class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100" required />
            <p v-if="form.errors.email" class="text-sm text-red-600">{{ form.errors.email }}</p>
        </div>

        <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground transition hover:bg-ocean-600 disabled:cursor-not-allowed disabled:opacity-70" :disabled="form.processing">
            {{ form.processing ? 'Mengirim...' : 'Kirim link reset' }}
        </button>

        <Link href="/login" class="inline-flex text-sm font-semibold text-ocean-600 hover:text-ocean-700">
            Kembali ke login
        </Link>
    </form>
</template>
