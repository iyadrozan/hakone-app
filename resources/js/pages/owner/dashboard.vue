<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { AlertTriangle, Building2, ChevronRight, DoorClosed, FileClock, ReceiptText, Users } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import renterRoutes from '@/routes/owner/properties/renters'
import transactionRoutes from '@/routes/owner/properties/transactions'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({
    layout: OwnerLayout,
})

interface Stats {
    total_properties: number
    total_units: number
    occupied_units: number
    available_units: number
    active_renters: number
    overdue_invoices: number
    overdue_renters: number
}

interface PropertyItem {
    id: number
    name: string
    city: string
    status: 'active' | 'inactive'
}

interface AttentionTransaction {
    id: number
    invoice_number: string
    amount_formatted: string
    due_date?: string | null
    status: 'pending' | 'paid' | 'overdue' | 'cancelled'
    property?: { id: number; name: string } | null
    unit?: { id: number; name: string } | null
    renter?: { id: number; name?: string | null } | null
}

interface OverdueRenter {
    id: number
    name?: string | null
    overdue_invoices_count: number
    oldest_due_date?: string | null
    property: { id: number; name: string }
    unit?: { id: number; name: string } | null
}

const props = defineProps<{
    stats: Stats
    properties: PropertyItem[]
    attention_transactions: AttentionTransaction[]
    overdue_renters: OverdueRenter[]
}>()

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
})

const formatDate = (value?: string | null) => (value ? dateFormatter.format(new Date(value)) : '-')

const statusLabel = (status: AttentionTransaction['status']) => {
    switch (status) {
        case 'pending':
            return 'Belum Dibayar'
        case 'overdue':
            return 'Terlambat'
        case 'paid':
            return 'Lunas'
        case 'cancelled':
            return 'Dibatalkan'
    }
}

const statusVariant = (status: AttentionTransaction['status']) => {
    switch (status) {
        case 'pending':
            return 'default'
        case 'overdue':
            return 'secondary'
        case 'paid':
            return 'success'
        case 'cancelled':
            return 'muted'
    }
}

const statCards = [
    {
        label: 'Total Properti',
        value: props.stats.total_properties,
        description: 'Property aktif yang sedang lo kelola',
        icon: Building2,
        accent: 'bg-ocean-50 text-ocean-600',
    },
    {
        label: 'Total Unit',
        value: props.stats.total_units,
        description: 'Semua unit dari seluruh property',
        icon: DoorClosed,
        accent: 'bg-slate-100 text-slate-700',
    },
    {
        label: 'Unit Terisi',
        value: props.stats.occupied_units,
        description: 'Unit dengan penyewa aktif saat ini',
        icon: Users,
        accent: 'bg-emerald-50 text-emerald-600',
    },
    {
        label: 'Unit Kosong',
        value: props.stats.available_units,
        description: 'Unit yang masih siap disewakan',
        icon: FileClock,
        accent: 'bg-amber-50 text-amber-700',
    },
]

const overdueInvoiceHref = () => {
    const firstOverdueTransaction = props.attention_transactions.find((transaction) => transaction.status === 'overdue' && transaction.property)

    if (! firstOverdueTransaction?.property) {
        return null
    }

    return transactionRoutes.index.url(firstOverdueTransaction.property.id, {
        query: { status: 'overdue' },
    })
}

const overdueRenterHref = () => {
    const firstOverdueRenter = props.overdue_renters[0]

    if (! firstOverdueRenter) {
        return null
    }

    return renterRoutes.show.url([firstOverdueRenter.property.id, firstOverdueRenter.id])
}
</script>

<template>
    <Head title="Dashboard Owner" />

    <section class="space-y-8">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Ringkasan Operasional</p>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Dashboard Owner</h2>
                <p class="max-w-2xl text-sm leading-6 text-slate-600">
                    Lihat kondisi property, unit, penyewa aktif, dan tagihan yang perlu segera diperhatikan dari satu tempat.
                </p>
            </div>
            <Link :href="owner.properties.index.url()">
                <Button>
                    <Building2 class="mr-2 h-4 w-4" />
                    Kelola Properties
                </Button>
            </Link>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <Card v-for="card in statCards" :key="card.label" class="p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">{{ card.label }}</p>
                        <p class="mt-3 text-3xl font-semibold text-slate-950">{{ card.value }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ card.description }}</p>
                    </div>
                    <div :class="['flex h-12 w-12 items-center justify-center rounded-2xl', card.accent]">
                        <component :is="card.icon" class="h-6 w-6" />
                    </div>
                </div>
            </Card>
        </div>

        <Card class="p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Penyewa Aktif</p>
                    <p class="mt-3 text-3xl font-semibold text-slate-950">{{ stats.active_renters }}</p>
                    <p class="mt-2 text-sm text-slate-500">Jumlah penyewa yang saat ini masih aktif menempati unit.</p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-ocean-50 text-ocean-600">
                    <Users class="h-6 w-6" />
                </div>
            </div>
        </Card>

        <div class="grid gap-4 xl:grid-cols-2">
            <Card class="p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Invoice Overdue</p>
                        <p class="mt-3 text-3xl font-semibold text-slate-950">{{ stats.overdue_invoices }}</p>
                        <p class="mt-2 text-sm text-slate-500">Invoice yang sudah lewat jatuh tempo dan perlu follow up cepat.</p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-red-50 text-red-600">
                        <ReceiptText class="h-6 w-6" />
                    </div>
                </div>
                <div class="mt-5">
                    <Link v-if="overdueInvoiceHref()" :href="overdueInvoiceHref()!">
                        <Button variant="outline">Buka Invoice Overdue</Button>
                    </Link>
                    <p v-else class="text-sm text-slate-500">Belum ada invoice overdue saat ini.</p>
                </div>
            </Card>

            <Card class="p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Penyewa Overdue</p>
                        <p class="mt-3 text-3xl font-semibold text-slate-950">{{ stats.overdue_renters }}</p>
                        <p class="mt-2 text-sm text-slate-500">Penyewa dengan minimal satu tagihan overdue yang perlu ditindaklanjuti.</p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-700">
                        <Users class="h-6 w-6" />
                    </div>
                </div>
                <div class="mt-5">
                    <Link v-if="overdueRenterHref()" :href="overdueRenterHref()!">
                        <Button variant="outline">Buka Penyewa Prioritas</Button>
                    </Link>
                    <p v-else class="text-sm text-slate-500">Belum ada penyewa overdue saat ini.</p>
                </div>
            </Card>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
            <Card class="p-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-semibold text-slate-950">Transaksi Perlu Perhatian</h3>
                        <p class="mt-2 text-sm text-slate-600">Invoice dengan status pending atau overdue yang perlu lo follow up.</p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-red-50 text-red-600">
                        <AlertTriangle class="h-6 w-6" />
                    </div>
                </div>

                <div v-if="attention_transactions.length > 0" class="mt-6 space-y-4">
                    <div
                        v-for="transaction in attention_transactions"
                        :key="transaction.id"
                        class="rounded-2xl border border-slate-200 px-4 py-4"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ transaction.invoice_number }}</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ transaction.renter?.name ?? 'Penyewa' }}<span v-if="transaction.unit"> • Unit {{ transaction.unit.name }}</span>
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ transaction.property?.name ?? 'Property' }} • Jatuh tempo {{ formatDate(transaction.due_date) }}
                                </p>
                            </div>
                            <div class="flex flex-col items-start gap-2 sm:items-end">
                                <Badge :variant="statusVariant(transaction.status)">{{ statusLabel(transaction.status) }}</Badge>
                                <p class="text-sm font-medium text-slate-900">{{ transaction.amount_formatted }}</p>
                                <Link
                                    v-if="transaction.property"
                                    :href="transactionRoutes.index.url(transaction.property.id, { query: { status: transaction.status } })"
                                >
                                    <Button variant="outline" size="sm">Lihat Tagihan</Button>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="mt-6 rounded-2xl border border-dashed border-emerald-200 bg-emerald-50 px-5 py-8 text-sm text-emerald-900">
                    Belum ada transaksi pending atau overdue. Kondisi tagihan sedang aman.
                </div>
            </Card>

            <Card class="p-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-semibold text-slate-950">Penyewa Perlu Follow Up</h3>
                        <p class="mt-2 text-sm text-slate-600">Akses cepat ke penyewa yang punya tagihan overdue.</p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-700">
                        <Users class="h-6 w-6" />
                    </div>
                </div>

                <div v-if="overdue_renters.length > 0" class="mt-6 space-y-3">
                    <Link
                        v-for="renter in overdue_renters"
                        :key="renter.id"
                        :href="renterRoutes.show.url([renter.property.id, renter.id])"
                        class="block rounded-2xl border border-slate-200 px-4 py-4 transition hover:border-ocean-200 hover:bg-ocean-50/50"
                    >
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="font-medium text-slate-900">{{ renter.name ?? 'Penyewa' }}</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ renter.property.name }}<span v-if="renter.unit"> • Unit {{ renter.unit.name }}</span>
                                </p>
                                <p class="mt-1 text-xs text-slate-500">Jatuh tempo terlama {{ formatDate(renter.oldest_due_date) }}</p>
                            </div>
                            <Badge variant="secondary">
                                {{ renter.overdue_invoices_count }} overdue
                            </Badge>
                        </div>
                    </Link>
                </div>

                <div v-else class="mt-6 rounded-2xl border border-dashed border-emerald-200 bg-emerald-50 px-5 py-8 text-sm text-emerald-900">
                    Belum ada penyewa yang perlu follow up untuk tagihan overdue.
                </div>
            </Card>

            <Card class="p-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-semibold text-slate-950">Property Lo</h3>
                        <p class="mt-2 text-sm text-slate-600">Akses cepat ke property yang sedang dikelola.</p>
                    </div>
                    <Link :href="owner.properties.index.url()" class="text-sm font-semibold text-ocean-600 hover:text-ocean-700">
                        Semua Property
                    </Link>
                </div>

                <div v-if="properties.length > 0" class="mt-6 space-y-3">
                    <Link
                        v-for="property in properties"
                        :key="property.id"
                        :href="owner.properties.show.url(property.id)"
                        class="flex items-center justify-between rounded-2xl border border-slate-200 px-4 py-4 transition hover:border-ocean-200 hover:bg-ocean-50/50"
                    >
                        <div>
                            <p class="font-medium text-slate-900">{{ property.name }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ property.city }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <Badge :variant="property.status === 'active' ? 'success' : 'muted'">
                                {{ property.status === 'active' ? 'Active' : 'Inactive' }}
                            </Badge>
                            <ChevronRight class="h-4 w-4 text-slate-400" />
                        </div>
                    </Link>
                </div>

                <div v-else class="mt-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-5 py-8 text-sm text-slate-600">
                    Belum ada property. Mulai dengan membuat property pertama lo.
                </div>
            </Card>
        </div>
    </section>
</template>
