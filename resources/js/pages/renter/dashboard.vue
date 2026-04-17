<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { Building2, CalendarClock, ChevronRight, CreditCard, DoorClosed, ReceiptText } from 'lucide-vue-next'
import RenterLayout from '@/layouts/renter.vue'
import renter from '@/routes/renter'
import payments from '@/routes/renter/payments'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({ layout: RenterLayout })

interface Summary {
    pending_count: number
    paid_count: number
    overdue_count: number
}

interface ActiveRenter {
    id: number
    start_date?: string | null
    end_date?: string | null
    unit?: { id: number; name: string; price_formatted?: string | null } | null
    property?: { id: number; name: string; city: string } | null
}

interface TransactionCard {
    id: number
    invoice_number: string
    amount_formatted: string
    due_date?: string | null
    paid_at?: string | null
    payment_method?: string | null
    status: 'pending' | 'paid' | 'overdue' | 'cancelled'
    month: number
    year: number
    unit?: { id: number; name: string } | null
    property?: { id: number; name: string } | null
}

const props = defineProps<{
    summary: Summary
    active_renter?: ActiveRenter | null
    next_due_transaction?: TransactionCard | null
    recent_transactions: TransactionCard[]
    payment_history: TransactionCard[]
}>()

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
})
const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'long' })
const formatDate = (value?: string | null) => (value ? dateFormatter.format(new Date(value)) : '-')
const formatPeriod = (month: number, year: number) => `${monthFormatter.format(new Date(year, month - 1, 1))} ${year}`

const statusLabel = (status: TransactionCard['status']) => {
    switch (status) {
        case 'pending':
            return 'Belum Dibayar'
        case 'paid':
            return 'Lunas'
        case 'overdue':
            return 'Terlambat'
        case 'cancelled':
            return 'Dibatalkan'
    }
}

const statusVariant = (status: TransactionCard['status']) => {
    switch (status) {
        case 'pending':
            return 'default'
        case 'paid':
            return 'success'
        case 'overdue':
            return 'secondary'
        case 'cancelled':
            return 'muted'
    }
}

const summaryCards = [
    { label: 'Belum Dibayar', value: props.summary.pending_count, icon: ReceiptText, accent: 'bg-amber-50 text-amber-700' },
    { label: 'Lunas', value: props.summary.paid_count, icon: CreditCard, accent: 'bg-emerald-50 text-emerald-600' },
    { label: 'Terlambat', value: props.summary.overdue_count, icon: CalendarClock, accent: 'bg-red-50 text-red-600' },
]
</script>

<template>
    <Head title="Dashboard Penyewa" />

    <section class="space-y-8">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Ringkasan Penyewa</p>
                <h2 class="text-3xl font-semibold tracking-tight text-stone-900">Dashboard Penyewa</h2>
                <p class="max-w-2xl text-sm leading-6 text-stone-600">Pantau tagihan aktif, lihat tempat tinggal saat ini, dan cek histori pembayaran tanpa perlu buka halaman satu per satu.</p>
            </div>
            <Link :href="renter.payments.index.url()"><Button><CreditCard class="mr-2 h-4 w-4" />Buka Tagihan Saya</Button></Link>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <Card v-for="card in summaryCards" :key="card.label" class="p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-stone-400">{{ card.label }}</p>
                        <p class="mt-3 text-3xl font-semibold text-stone-900">{{ card.value }}</p>
                    </div>
                    <div :class="['flex h-12 w-12 items-center justify-center rounded-2xl', card.accent]"><component :is="card.icon" class="h-6 w-6" /></div>
                </div>
            </Card>
        </div>

        <div class="grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
            <Card class="p-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-semibold text-stone-900">Unit yang Sedang Ditempati</h3>
                        <p class="mt-2 text-sm text-stone-600">Informasi hunian aktif lo saat ini.</p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-ocean-50 text-ocean-600"><DoorClosed class="h-6 w-6" /></div>
                </div>

                <div v-if="active_renter" class="mt-6 space-y-4 rounded-2xl border border-stone-200 px-4 py-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-400">Property</p>
                        <p class="mt-2 text-lg font-semibold text-stone-900">{{ active_renter.property?.name ?? '-' }}</p>
                        <p class="mt-1 text-sm text-stone-500">{{ active_renter.property?.city ?? '-' }}</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-400">Unit</p>
                            <p class="mt-2 text-sm font-medium text-stone-900">{{ active_renter.unit?.name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-400">Harga Sewa</p>
                            <p class="mt-2 text-sm font-medium text-stone-900">{{ active_renter.unit?.price_formatted ?? '-' }}</p>
                        </div>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-400">Mulai Sewa</p>
                        <p class="mt-2 text-sm font-medium text-stone-900">{{ formatDate(active_renter.start_date) }}</p>
                    </div>
                </div>

                <div v-else class="mt-6 rounded-2xl border border-dashed border-stone-200 bg-stone-50 px-5 py-8 text-sm text-stone-600">Belum ada data hunian aktif untuk akun ini.</div>
            </Card>

            <div class="space-y-6">
                <Card class="p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h3 class="text-xl font-semibold text-stone-900">Tagihan Terdekat</h3>
                            <p class="mt-2 text-sm text-stone-600">Invoice yang paling dekat jatuh temponya atau sudah overdue.</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-700"><CalendarClock class="h-6 w-6" /></div>
                    </div>

                    <div v-if="next_due_transaction" class="mt-6 rounded-2xl border border-stone-200 px-4 py-4">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-stone-900">{{ next_due_transaction.invoice_number }}</p>
                                <p class="mt-1 text-sm text-stone-600">{{ next_due_transaction.property?.name ?? 'Property' }}<span v-if="next_due_transaction.unit"> • Unit {{ next_due_transaction.unit.name }}</span></p>
                                <p class="mt-1 text-xs text-stone-500">Periode {{ formatPeriod(next_due_transaction.month, next_due_transaction.year) }} • Jatuh tempo {{ formatDate(next_due_transaction.due_date) }}</p>
                            </div>
                            <div class="flex flex-col items-start gap-2 sm:items-end">
                                <Badge :variant="statusVariant(next_due_transaction.status)">{{ statusLabel(next_due_transaction.status) }}</Badge>
                                <p class="text-sm font-medium text-stone-900">{{ next_due_transaction.amount_formatted }}</p>
                                <Link :href="payments.show.url(next_due_transaction.id)"><Button size="sm">Lihat Invoice</Button></Link>
                            </div>
                        </div>
                    </div>

                    <div v-else class="mt-6 rounded-2xl border border-dashed border-emerald-200 bg-emerald-50 px-5 py-8 text-sm text-emerald-900">Saat ini tidak ada tagihan pending atau overdue. Semua pembayaran lo aman.</div>
                </Card>

                <Card class="p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h3 class="text-xl font-semibold text-stone-900">History Pembayaran</h3>
                            <p class="mt-2 text-sm text-stone-600">Riwayat invoice yang sudah lunas dan bisa lo pakai sebagai referensi administrasi.</p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600"><Building2 class="h-6 w-6" /></div>
                    </div>

                    <div v-if="payment_history.length > 0" class="mt-6 space-y-3">
                        <Link v-for="transaction in payment_history" :key="transaction.id" :href="payments.show.url(transaction.id)" class="flex items-center justify-between rounded-2xl border border-stone-200 px-4 py-4 transition hover:border-ocean-200 hover:bg-ocean-50/50">
                            <div>
                                <p class="font-medium text-stone-900">{{ transaction.invoice_number }}</p>
                                <p class="mt-1 text-sm text-stone-600">{{ transaction.property?.name ?? 'Property' }}<span v-if="transaction.unit"> • Unit {{ transaction.unit.name }}</span></p>
                                <p class="mt-1 text-xs text-stone-500">{{ formatDate(transaction.paid_at) }}<span v-if="transaction.payment_method"> • {{ transaction.payment_method }}</span></p>
                            </div>
                            <div class="flex items-center gap-3">
                                <Badge :variant="statusVariant(transaction.status)">{{ statusLabel(transaction.status) }}</Badge>
                                <ChevronRight class="h-4 w-4 text-stone-400" />
                            </div>
                        </Link>
                    </div>

                    <div v-else class="mt-6 rounded-2xl border border-dashed border-stone-200 bg-stone-50 px-5 py-8 text-sm text-stone-600">Belum ada pembayaran lunas untuk akun ini.</div>
                </Card>
            </div>
        </div>
    </section>
</template>
