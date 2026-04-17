<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/admin.vue'
import admin from '@/routes/admin'
import adminOwnerRequests from '@/routes/admin/owner-requests'
import adminUsers from '@/routes/admin/users'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({
    layout: AdminLayout,
})

defineProps<{
    stats: {
        pending_requests: number
        contacted_requests: number
        approved_requests: number
        rejected_requests: number
        total_users: number
        total_admins: number
        total_owners: number
        total_renters: number
        expired_rejected_ready: number
    }
}>()
</script>

<template>
    <Head title="Dashboard Admin" />

    <section class="space-y-6">
        <div class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-slate-500">Kontrol Sistem</p>
            <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Dashboard Admin</h2>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <Link :href="adminOwnerRequests.index.url({ query: { status: 'pending' } })">
                <Card class="p-5 transition hover:border-slate-300 hover:shadow-sm"><p class="text-sm text-slate-500">Request Pending</p><p class="mt-2 text-3xl font-semibold text-slate-950">{{ stats.pending_requests }}</p><p class="mt-2 text-xs text-slate-500">Buka list yang belum dihubungi</p></Card>
            </Link>
            <Link :href="adminOwnerRequests.index.url({ query: { status: 'contacted' } })">
                <Card class="p-5 transition hover:border-slate-300 hover:shadow-sm"><p class="text-sm text-slate-500">Request Dihubungi</p><p class="mt-2 text-3xl font-semibold text-slate-950">{{ stats.contacted_requests }}</p><p class="mt-2 text-xs text-slate-500">Pantau progress follow up admin</p></Card>
            </Link>
            <Link :href="adminOwnerRequests.index.url({ query: { status: 'approved' } })">
                <Card class="p-5 transition hover:border-slate-300 hover:shadow-sm"><p class="text-sm text-slate-500">Request Disetujui</p><p class="mt-2 text-3xl font-semibold text-slate-950">{{ stats.approved_requests }}</p><p class="mt-2 text-xs text-slate-500">Lihat calon owner yang sudah aktif</p></Card>
            </Link>
            <Link :href="adminOwnerRequests.index.url({ query: { status: 'rejected' } })">
                <Card class="p-5 transition hover:border-slate-300 hover:shadow-sm"><p class="text-sm text-slate-500">Request Ditolak</p><p class="mt-2 text-3xl font-semibold text-slate-950">{{ stats.rejected_requests }}</p><p class="mt-2 text-xs text-slate-500">Audit penolakan dan alasan</p></Card>
            </Link>
            <Link :href="adminUsers.index.url()">
                <Card class="p-5 transition hover:border-slate-300 hover:shadow-sm"><p class="text-sm text-slate-500">Total User</p><p class="mt-2 text-3xl font-semibold text-slate-950">{{ stats.total_users }}</p><p class="mt-2 text-xs text-slate-500">Kelola seluruh akun sistem</p></Card>
            </Link>
            <Link :href="adminUsers.index.url({ query: { role: 'admin' } })">
                <Card class="p-5 transition hover:border-slate-300 hover:shadow-sm"><p class="text-sm text-slate-500">Total Admin</p><p class="mt-2 text-3xl font-semibold text-slate-950">{{ stats.total_admins }}</p><p class="mt-2 text-xs text-slate-500">Kontrol akses level tertinggi</p></Card>
            </Link>
            <Link :href="adminUsers.index.url({ query: { role: 'owner' } })">
                <Card class="p-5 transition hover:border-slate-300 hover:shadow-sm"><p class="text-sm text-slate-500">Total Owner</p><p class="mt-2 text-3xl font-semibold text-slate-950">{{ stats.total_owners }}</p><p class="mt-2 text-xs text-slate-500">Lihat akun owner aktif</p></Card>
            </Link>
            <Link :href="adminUsers.index.url({ query: { role: 'renter' } })">
                <Card class="p-5 transition hover:border-slate-300 hover:shadow-sm"><p class="text-sm text-slate-500">Total Renter</p><p class="mt-2 text-3xl font-semibold text-slate-950">{{ stats.total_renters }}</p><p class="mt-2 text-xs text-slate-500">Pantau akun penyewa</p></Card>
            </Link>
        </div>

        <Card class="flex flex-col gap-4 border border-amber-200 bg-amber-50 p-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-1">
                <p class="text-sm font-semibold text-amber-900">Cleanup Otomatis Rejected Owner</p>
                <p class="text-sm text-amber-800">
                    Ada <span class="font-semibold">{{ stats.expired_rejected_ready }}</span> akun rejected yang sudah melewati masa tunggu 24 jam dan siap dibersihkan oleh scheduler.
                </p>
            </div>
            <Link :href="admin.ownerRequests.index.url({ query: { status: 'rejected' } })"><Button variant="outline">Audit Request Ditolak</Button></Link>
        </Card>

        <div class="flex flex-wrap gap-3">
            <Link :href="admin.ownerRequests.index.url()"><Button>Lihat Request Owner</Button></Link>
            <Link :href="admin.users.index.url()"><Button variant="outline">Kelola Users</Button></Link>
        </div>
    </section>
</template>
