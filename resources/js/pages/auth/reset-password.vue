<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/auth.vue'

defineOptions({
    layout: AuthLayout,
})

const props = defineProps<{
    email: string
    token: string
}>()

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
})

const submit = () => {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    })
}
</script>

<template>
    <Head title="Reset Password" />

    <form class="space-y-5" @submit.prevent="submit">
        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="email">Email</label>
            <input id="email" v-model="form.email" type="email" class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100" required />
            <p v-if="form.errors.email" class="text-sm text-red-600">{{ form.errors.email }}</p>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="password">Password baru</label>
            <input id="password" v-model="form.password" type="password" class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100" required />
            <p v-if="form.errors.password" class="text-sm text-red-600">{{ form.errors.password }}</p>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-medium text-foreground" for="password_confirmation">Konfirmasi password baru</label>
            <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="flex h-11 w-full rounded-xl border border-input bg-background px-4 text-sm outline-none transition focus:border-ocean-500 focus:ring-4 focus:ring-ocean-100" required />
        </div>

        <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground transition hover:bg-ocean-600 disabled:cursor-not-allowed disabled:opacity-70" :disabled="form.processing">
            {{ form.processing ? 'Memproses...' : 'Simpan password baru' }}
        </button>
    </form>
</template>
