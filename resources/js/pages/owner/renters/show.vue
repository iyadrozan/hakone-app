<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft, CalendarDays, FilePlus2, Phone, ShieldCheck, UserRound } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import transactions from '@/routes/owner/properties/transactions'
import renterRoutes from '@/routes/owner/properties/renters'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({
    layout: OwnerLayout,
})

interface PropertyItem {
    id: number
    name: string
}

interface UserItem {
    id: number
    name: string
    email: string
    phone?: string | null
}

interface UnitItem {
    id: number
    name: string
    status: 'available' | 'occupied' | 'maintenance'
    price_formatted?: string
}

interface RenterItem {
    id: number
    id_card_number?: string | null
    start_date?: string | null
    end_date?: string | null
    is_active: boolean
    notes?: string | null
    emergency_contact_name?: string | null
    emergency_contact_phone?: string | null
    user: UserItem | null
    unit: UnitItem | null
}

const props = defineProps<{
    property: PropertyItem
    renter: RenterItem
}>()

const formatDate = (value?: string | null) => {
    if (!value) {
        return '-'
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(new Date(value))
}
</script>

<template>
    <Head :title="`Detail Penyewa: ${renter.user?.name ?? 'Penyewa'}`" />

    <section class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">
                    Detail Penyewa
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-3xl font-semibold tracking-tight text-slate-950">
                        {{ renter.user?.name ?? 'Penyewa' }}
                    </h2>
                    <Badge :variant="renter.is_active ? 'success' : 'muted'">
                        {{ renter.is_active ? 'Aktif' : 'Sudah Keluar' }}
                    </Badge>
                </div>
                <p class="text-sm text-slate-600">
                    {{ renter.user?.email ?? '-' }}
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <Link :href="renterRoutes.index.url(property.id)">
                    <Button variant="outline">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Kembali
                    </Button>
                </Link>
                <Link :href="transactions.create.url(property.id, { query: { renter_id: renter.id } })">
                    <Button :disabled="!renter.is_active">
                        <FilePlus2 class="mr-2 h-4 w-4" />
                        Buat Tagihan
                    </Button>
                </Link>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <Card class="p-6">
                <div class="space-y-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Informasi Akun</p>
                        <div class="mt-3 space-y-3 text-sm text-slate-700">
                            <p><span class="font-medium text-slate-900">Nama:</span> {{ renter.user?.name ?? '-' }}</p>
                            <p><span class="font-medium text-slate-900">Email:</span> {{ renter.user?.email ?? '-' }}</p>
                            <p><span class="font-medium text-slate-900">Telepon:</span> {{ renter.user?.phone ?? '-' }}</p>
                            <p><span class="font-medium text-slate-900">Nomor KTP:</span> {{ renter.id_card_number || '-' }}</p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Unit yang Ditempati</p>
                        <div class="mt-3 rounded-2xl bg-slate-50 p-4 text-sm text-slate-700">
                            <p><span class="font-medium text-slate-900">Unit:</span> {{ renter.unit?.name ?? '-' }}</p>
                            <p><span class="font-medium text-slate-900">Status Unit:</span> {{ renter.unit?.status ?? '-' }}</p>
                            <p><span class="font-medium text-slate-900">Harga:</span> {{ renter.unit?.price_formatted ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </Card>

            <Card class="p-6">
                <div class="space-y-5">
                    <div class="flex items-start gap-3">
                        <CalendarDays class="mt-1 h-5 w-5 text-ocean-500" />
                        <div class="text-sm text-slate-700">
                            <p class="font-medium text-slate-900">Periode Sewa</p>
                            <p class="mt-2">Mulai: {{ formatDate(renter.start_date) }}</p>
                            <p>Selesai: {{ formatDate(renter.end_date) }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <Phone class="mt-1 h-5 w-5 text-ocean-500" />
                        <div class="text-sm text-slate-700">
                            <p class="font-medium text-slate-900">Kontak Darurat</p>
                            <p class="mt-2">Nama: {{ renter.emergency_contact_name || '-' }}</p>
                            <p>Telepon: {{ renter.emergency_contact_phone || '-' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <ShieldCheck class="mt-1 h-5 w-5 text-ocean-500" />
                        <div class="text-sm text-slate-700">
                            <p class="font-medium text-slate-900">Catatan Owner</p>
                            <p class="mt-2 leading-6">{{ renter.notes || 'Belum ada catatan khusus untuk penyewa ini.' }}</p>
                        </div>
                    </div>
                </div>
            </Card>
        </div>
    </section>
</template>
