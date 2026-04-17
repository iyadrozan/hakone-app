<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import admin from '@/routes/admin'
import AdminLayout from '@/layouts/admin.vue'
import adminUsers from '@/routes/admin/users'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Select } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<{
    filters: {
        search: string | null
        role: 'admin' | 'owner' | 'renter' | null
        request_status: 'pending' | 'contacted' | 'approved' | 'rejected' | null
    }
    users: Array<{
        id: number
        name: string
        email: string
        phone?: string | null
        role: 'admin' | 'owner' | 'renter'
        owner_request_status?: string | null
        deleted_at?: string | null
    }>
}>()

const filters = computed(() => ({
    search: props.filters.search ?? '',
    role: props.filters.role ?? '',
    request_status: props.filters.request_status ?? '',
}))

const applyFilters = (partial: Partial<{ search: string; role: string; request_status: string }>) => {
    const nextFilters = {
        ...filters.value,
        ...partial,
    }

    router.get(adminUsers.index.url({
        query: {
            search: nextFilters.search || undefined,
            role: nextFilters.role || undefined,
            request_status: nextFilters.request_status || undefined,
        },
    }))
}

const destroyUser = (userId: number) => {
    router.delete(adminUsers.destroy.url(userId))
}
</script>

<template>
    <Head title="Kelola Users" />

    <section class="space-y-6">
        <div class="flex items-end justify-between gap-4">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-slate-500">User Management</p>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Kelola Users</h2>
            </div>
            <Link :href="adminUsers.create.url()"><Button>Tambah User</Button></Link>
        </div>

        <Card class="space-y-4 p-5">
            <div class="grid gap-4 lg:grid-cols-[minmax(0,1.5fr)_220px_220px_auto]">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-slate-900">Cari User</p>
                    <Input :model-value="filters.search" placeholder="Cari nama, email, atau telepon" @update:model-value="applyFilters({ search: String($event) })" />
                </div>
                <div class="space-y-2">
                    <p class="text-sm font-medium text-slate-900">Role</p>
                    <Select :model-value="filters.role" @update:model-value="applyFilters({ role: String($event) })">
                        <option value="">Semua role</option>
                        <option value="admin">Admin</option>
                        <option value="owner">Owner</option>
                        <option value="renter">Renter</option>
                    </Select>
                </div>
                <div class="space-y-2">
                    <p class="text-sm font-medium text-slate-900">Owner Request</p>
                    <Select :model-value="filters.request_status" @update:model-value="applyFilters({ request_status: String($event) })">
                        <option value="">Semua status</option>
                        <option value="pending">Pending</option>
                        <option value="contacted">Contacted</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </Select>
                </div>
                <div class="flex items-end">
                    <Link :href="admin.dashboard.url()" class="w-full"><Button variant="outline" class="w-full">Kembali ke Dashboard</Button></Link>
                </div>
            </div>
        </Card>

        <Card class="overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Nama</TableHead>
                        <TableHead>Email</TableHead>
                        <TableHead>Telepon</TableHead>
                        <TableHead>Role</TableHead>
                        <TableHead>Status Owner Request</TableHead>
                        <TableHead>Aksi</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="user in users" :key="user.id">
                        <TableCell class="font-medium text-slate-900">{{ user.name }}</TableCell>
                        <TableCell>{{ user.email }}</TableCell>
                        <TableCell>{{ user.phone ?? '-' }}</TableCell>
                        <TableCell><Badge variant="outline">{{ user.role }}</Badge></TableCell>
                        <TableCell><Badge :variant="user.owner_request_status === 'rejected' ? 'secondary' : user.owner_request_status === 'approved' ? 'success' : user.owner_request_status ? 'default' : 'outline'">{{ user.owner_request_status ?? '-' }}</Badge></TableCell>
                        <TableCell>
                            <div class="flex flex-wrap gap-2">
                                <Link :href="adminUsers.edit.url(user.id)"><Button size="sm" variant="outline">Edit</Button></Link>
                                <Button size="sm" variant="outline" @click="destroyUser(user.id)">Hapus</Button>
                            </div>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </section>
</template>
