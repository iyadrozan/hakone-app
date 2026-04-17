<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/admin.vue'
import adminUsers from '@/routes/admin/users'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<{
    user: {
        id: number
        name: string
        email: string
        phone?: string | null
        role: 'admin' | 'owner' | 'renter'
    }
}>()

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    phone: props.user.phone ?? '',
    role: props.user.role,
    password: '',
    password_confirmation: '',
})

const submit = () => {
    form.put(adminUsers.update.url(props.user.id))
}
</script>

<template>
    <Head :title="`Edit User - ${user.name}`" />

    <Card class="max-w-3xl p-6">
        <form class="space-y-4" @submit.prevent="submit">
            <div class="grid gap-4 md:grid-cols-2">
                <input v-model="form.name" type="text" placeholder="Nama lengkap" class="h-11 rounded-xl border border-slate-200 px-4 text-sm">
                <input v-model="form.email" type="email" placeholder="Email" class="h-11 rounded-xl border border-slate-200 px-4 text-sm">
                <input v-model="form.phone" type="text" placeholder="Nomor HP" class="h-11 rounded-xl border border-slate-200 px-4 text-sm">
                <select v-model="form.role" class="h-11 rounded-xl border border-slate-200 px-4 text-sm">
                    <option value="admin">Admin</option>
                    <option value="owner">Owner</option>
                    <option value="renter">Renter</option>
                </select>
                <input v-model="form.password" type="password" placeholder="Password baru opsional" class="h-11 rounded-xl border border-slate-200 px-4 text-sm">
                <input v-model="form.password_confirmation" type="password" placeholder="Konfirmasi password baru" class="h-11 rounded-xl border border-slate-200 px-4 text-sm">
            </div>

            <div class="flex gap-3">
                <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan...' : 'Update User' }}</Button>
                <Link :href="adminUsers.index.url()"><Button variant="outline" type="button">Batal</Button></Link>
            </div>
        </form>
    </Card>
</template>
