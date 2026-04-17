<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft, CalendarDays, FilePlus2, Phone, ShieldCheck, UserRound } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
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
    type?: string | null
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
    last_unit?: { id: number; name: string; type?: string | null } | null
}
interface TransactionItem {
    id: number
    invoice_number: string
    amount_formatted: string
    status: 'pending' | 'paid' | 'overdue' | 'cancelled'
    month: number
    year: number
    due_date?: string | null
    paid_at?: string | null
    payment_method?: string | null
    unit?: { id: number; name: string } | null
}

const props = defineProps<{
    property: PropertyItem
    renter: RenterItem
    transactions: TransactionItem[]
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
const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'long' })
const formatPeriod = (month: number, year: number) => `${monthFormatter.format(new Date(year, month - 1, 1))} ${year}`
const statusLabel = (status: TransactionItem['status']) => ({ pending: 'Belum Dibayar', paid: 'Lunas', overdue: 'Terlambat', cancelled: 'Dibatalkan' }[status])
const statusVariant = (status: TransactionItem['status']) => status === 'paid' ? 'success' : status === 'cancelled' ? 'muted' : status === 'overdue' ? 'secondary' : 'default'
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
                            <p><span class="font-medium text-slate-900">Unit Saat Ini:</span> {{ renter.unit?.name ?? '-' }}</p>
                            <p><span class="font-medium text-slate-900">Unit Terakhir:</span> {{ renter.last_unit?.name ?? renter.unit?.name ?? '-' }}</p>
                            <p><span class="font-medium text-slate-900">Tipe Unit:</span> {{ renter.unit?.type ?? renter.last_unit?.type ?? '-' }}</p>
                            <p><span class="font-medium text-slate-900">Status Unit:</span> {{ renter.unit?.status ?? (renter.is_active ? '-' : 'Sudah checkout') }}</p>
                            <p><span class="font-medium text-slate-900">Harga:</span> {{ renter.unit?.price_formatted ?? '-' }}</p>
                            <div v-if="renter.last_unit" class="mt-4">
                                <Link :href="owner.properties.units.show.url([property.id, renter.last_unit.id])">
                                    <Button variant="outline">Lihat History Unit</Button>
                                </Link>
                            </div>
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

        <Card class="p-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h3 class="text-xl font-semibold text-slate-950">History Tagihan Penyewa</h3>
                    <p class="mt-2 text-sm text-slate-600">Lihat histori invoice milik penyewa ini untuk follow-up dan administrasi.</p>
                </div>
                <Link :href="transactions.index.url(property.id)">
                    <Button variant="outline">Semua Tagihan Property</Button>
                </Link>
            </div>

            <div v-if="transactions.length > 0" class="mt-6 space-y-3">
                <div v-for="transaction in transactions" :key="transaction.id" class="rounded-2xl border border-slate-200 px-4 py-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-medium text-slate-900">{{ transaction.invoice_number }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ formatPeriod(transaction.month, transaction.year) }}<span v-if="transaction.unit"> • Unit {{ transaction.unit.name }}</span></p>
                            <p class="mt-1 text-xs text-slate-500">Jatuh tempo {{ formatDate(transaction.due_date) }} • Dibayar {{ formatDate(transaction.paid_at) }}</p>
                            <p class="mt-1 text-xs text-slate-500">Metode bayar {{ transaction.payment_method ?? '-' }}</p>
                        </div>
                        <div class="flex flex-col items-start gap-2 sm:items-end">
                            <Badge :variant="statusVariant(transaction.status)">{{ statusLabel(transaction.status) }}</Badge>
                            <p class="text-sm font-medium text-slate-900">{{ transaction.amount_formatted }}</p>
                            <Link :href="owner.properties.transactions.show.url([property.id, transaction.id])">
                                <Button variant="outline" size="sm">Lihat Detail Invoice</Button>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="mt-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-5 py-8 text-sm text-slate-600">
                Belum ada histori tagihan untuk penyewa ini.
            </div>
        </Card>
    </section>
</template>
