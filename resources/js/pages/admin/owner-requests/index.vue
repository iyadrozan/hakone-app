<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/admin.vue'
import admin from '@/routes/admin'
import ownerRequests from '@/routes/admin/owner-requests'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Textarea } from '@/components/ui/textarea'

defineOptions({
    layout: AdminLayout,
})

interface OwnerRequestItem {
    id: number
    status: 'pending' | 'contacted' | 'approved' | 'rejected'
    submitted_at?: string | null
    contacted_at?: string | null
    approved_at?: string | null
    rejected_at?: string | null
    rejection_reason?: string | null
    notes?: string | null
    contacted_by_name?: string | null
    approved_by_name?: string | null
    rejected_by_name?: string | null
    user?: {
        id: number
        name: string
        email: string
        phone?: string | null
    } | null
}

const props = defineProps<{
    filters: { status: string | null; search: string | null }
    summary: {
        pending: number
        contacted: number
        approved: number
        rejected: number
    }
    ownerRequests: OwnerRequestItem[]
}>()

const search = ref(props.filters.search ?? '')
const dialogMode = ref<'contact' | 'reject' | null>(null)
const selectedRequest = ref<OwnerRequestItem | null>(null)
const dialogNotes = ref('')
const dialogRejectReason = ref('')

const statusLabel = {
    pending: 'Belum Dihubungi',
    contacted: 'Sudah Dihubungi',
    approved: 'Disetujui',
    rejected: 'Ditolak',
} as const

const statusVariant = (status: OwnerRequestItem['status']) => (
    status === 'approved'
        ? 'success'
        : status === 'rejected'
            ? 'secondary'
            : status === 'contacted'
                ? 'default'
                : 'muted'
)

const totalRequests = computed(() => props.summary.pending + props.summary.contacted + props.summary.approved + props.summary.rejected)

const applyStatusFilter = (status: string | null) => {
    router.get(ownerRequests.index.url({
        query: {
            status: status ?? undefined,
            search: search.value || undefined,
        },
    }))
}

const applySearch = () => {
    router.get(ownerRequests.index.url({
        query: {
            status: props.filters.status ?? undefined,
            search: search.value || undefined,
        },
    }))
}

const approveRequest = (requestId: number) => {
    router.post(ownerRequests.approve.url(requestId))
}

const openContactDialog = (request: OwnerRequestItem) => {
    selectedRequest.value = request
    dialogMode.value = 'contact'
    dialogNotes.value = request.notes ?? ''
    dialogRejectReason.value = ''
}

const openRejectDialog = (request: OwnerRequestItem) => {
    selectedRequest.value = request
    dialogMode.value = 'reject'
    dialogNotes.value = request.notes ?? ''
    dialogRejectReason.value = request.rejection_reason ?? ''
}

const closeDialog = () => {
    dialogMode.value = null
    selectedRequest.value = null
    dialogNotes.value = ''
    dialogRejectReason.value = ''
}

const submitDialog = () => {
    if (selectedRequest.value === null || dialogMode.value === null) {
        return
    }

    if (dialogMode.value === 'contact') {
        router.post(ownerRequests.contact.url(selectedRequest.value.id), {
            notes: dialogNotes.value || null,
        }, {
            onSuccess: closeDialog,
        })

        return
    }

    router.post(ownerRequests.reject.url(selectedRequest.value.id), {
        rejection_reason: dialogRejectReason.value || null,
    }, {
        onSuccess: closeDialog,
    })
}
</script>

<template>
    <Head title="Request Owner" />

    <section class="space-y-6">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-slate-500">Approval Owner</p>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Request Owner</h2>
            </div>
            <Link :href="admin.dashboard.url()"><Button variant="outline">Kembali ke Dashboard</Button></Link>
        </div>

        <div class="flex flex-wrap gap-3">
            <Button :variant="!filters.status ? 'default' : 'outline'" type="button" @click="applyStatusFilter(null)">Semua ({{ totalRequests }})</Button>
            <Button :variant="filters.status === 'pending' ? 'default' : 'outline'" type="button" @click="applyStatusFilter('pending')">Belum Dihubungi ({{ summary.pending }})</Button>
            <Button :variant="filters.status === 'contacted' ? 'default' : 'outline'" type="button" @click="applyStatusFilter('contacted')">Sudah Dihubungi ({{ summary.contacted }})</Button>
            <Button :variant="filters.status === 'approved' ? 'default' : 'outline'" type="button" @click="applyStatusFilter('approved')">Disetujui ({{ summary.approved }})</Button>
            <Button :variant="filters.status === 'rejected' ? 'default' : 'outline'" type="button" @click="applyStatusFilter('rejected')">Ditolak ({{ summary.rejected }})</Button>
        </div>

        <Card class="p-5">
            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto_auto]">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-slate-900">Cari Calon Owner</p>
                    <Input v-model="search" placeholder="Cari nama, email, atau telepon" @keyup.enter="applySearch" />
                </div>
                <div class="flex items-end">
                    <Button class="w-full lg:w-auto" @click="applySearch">Terapkan Search</Button>
                </div>
                <div class="flex items-end">
                    <Link :href="admin.dashboard.url()" class="w-full lg:w-auto"><Button variant="outline" class="w-full lg:w-auto">Kembali ke Dashboard</Button></Link>
                </div>
            </div>
        </Card>

        <Card class="overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Calon Owner</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>Dikirim</TableHead>
                        <TableHead>Progress</TableHead>
                        <TableHead>Aksi</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="request in ownerRequests" :key="request.id">
                        <TableCell>
                            <div>
                                <p class="font-medium text-slate-900">{{ request.user?.name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ request.user?.email ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ request.user?.phone ?? '-' }}</p>
                            </div>
                        </TableCell>
                        <TableCell><Badge :variant="statusVariant(request.status)">{{ statusLabel[request.status] }}</Badge></TableCell>
                        <TableCell class="text-sm text-slate-500">{{ request.submitted_at ?? '-' }}</TableCell>
                        <TableCell>
                            <div class="space-y-2 text-xs leading-5 text-slate-500">
                                <p v-if="request.contacted_at"><span class="font-medium text-slate-700">Dihubungi:</span> {{ request.contacted_at }}<span v-if="request.contacted_by_name"> oleh {{ request.contacted_by_name }}</span></p>
                                <p v-if="request.approved_at"><span class="font-medium text-slate-700">Disetujui:</span> {{ request.approved_at }}<span v-if="request.approved_by_name"> oleh {{ request.approved_by_name }}</span></p>
                                <p v-if="request.rejected_at"><span class="font-medium text-slate-700">Ditolak:</span> {{ request.rejected_at }}<span v-if="request.rejected_by_name"> oleh {{ request.rejected_by_name }}</span></p>
                                <p v-if="request.notes"><span class="font-medium text-slate-700">Catatan:</span> {{ request.notes }}</p>
                                <p v-if="request.rejection_reason"><span class="font-medium text-slate-700">Alasan tolak:</span> {{ request.rejection_reason }}</p>
                                <p v-if="!request.notes && !request.rejection_reason && !request.contacted_at && !request.approved_at && !request.rejected_at">Belum ada progress lanjutan.</p>
                            </div>
                        </TableCell>
                        <TableCell>
                            <div class="flex flex-wrap gap-2">
                                <a
                                    v-if="request.user?.phone"
                                    :href="`https://wa.me/${String(request.user.phone).replace(/^0/, '62').replace(/[^0-9]/g, '')}`"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <Button size="sm" variant="outline">WhatsApp</Button>
                                </a>
                                <Button v-if="request.status === 'pending'" size="sm" variant="outline" @click="openContactDialog(request)">Mark Contacted</Button>
                                <Button v-if="request.status !== 'approved'" size="sm" @click="approveRequest(request.id)">Approve</Button>
                                <Button v-if="request.status !== 'rejected'" size="sm" variant="outline" @click="openRejectDialog(request)">Reject</Button>
                            </div>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>

        <div v-if="dialogMode && selectedRequest" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 px-4 py-6">
            <Card class="w-full max-w-2xl space-y-6 p-6 shadow-2xl">
                <div class="space-y-2">
                    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-500">
                        {{ dialogMode === 'contact' ? 'Follow Up Owner' : 'Tolak Request Owner' }}
                    </p>
                    <div>
                        <h3 class="text-2xl font-semibold text-slate-950">{{ selectedRequest.user?.name ?? '-' }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ selectedRequest.user?.email ?? '-' }}<span v-if="selectedRequest.user?.phone"> • {{ selectedRequest.user.phone }}</span></p>
                    </div>
                </div>

                <div v-if="dialogMode === 'contact'" class="space-y-3">
                    <p class="text-sm leading-6 text-slate-600">Tandai calon owner ini sudah dihubungi. Simpan ringkasan percakapan atau langkah berikutnya supaya admin lain bisa lanjut follow up tanpa kehilangan konteks.</p>
                    <Textarea v-model="dialogNotes" :rows="5" placeholder="Contoh: Sudah dihubungi via WhatsApp, minta kirim dokumen pendukung." />
                </div>

                <div v-else class="space-y-3">
                    <p class="text-sm leading-6 text-slate-600">Jelaskan alasan penolakan dengan jelas. Pesan ini nanti akan terlihat di halaman status calon owner saat mereka login.</p>
                    <Textarea v-model="dialogRejectReason" :rows="5" placeholder="Contoh: Data usaha belum lengkap, silakan ajukan ulang setelah melengkapi dokumen." />
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Button variant="outline" @click="closeDialog">Batal</Button>
                    <Button @click="submitDialog">{{ dialogMode === 'contact' ? 'Simpan Status Contacted' : 'Tolak Request Ini' }}</Button>
                </div>
            </Card>
        </div>
    </section>
</template>
