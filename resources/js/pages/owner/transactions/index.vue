<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { ChevronRight, Eye, FilePlus2, ReceiptText } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import renterRoutes from '@/routes/owner/properties/renters'
import transactionRoutes from '@/routes/owner/properties/transactions'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'

defineOptions({ layout: OwnerLayout })

interface PropertyItem { id: number; name: string }
interface Summary { pending: number; paid: number; overdue: number; cancelled: number }
interface Filters {
    status?: 'pending' | 'paid' | 'overdue' | 'cancelled' | null
    month?: number | null
    year?: number | null
    due_date_from?: string | null
    due_date_to?: string | null
}
interface TransactionItem {
    id: number
    invoice_number: string
    amount_formatted: string
    month: number
    year: number
    due_date?: string | null
    status: 'pending' | 'paid' | 'overdue' | 'cancelled'
    payment_method?: string | null
    renter?: { id: number; name?: string | null; email?: string | null; phone?: string | null } | null
    unit?: { id: number; name: string } | null
}

const props = defineProps<{ property: PropertyItem; summary: Summary; filters: Filters; transactions: TransactionItem[]; availableYears: number[] }>()
const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'long' })
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
const formatPeriod = (month: number, year: number) => `${monthFormatter.format(new Date(year, month - 1, 1))} ${year}`
const formatDate = (value?: string | null) => (value ? dateFormatter.format(new Date(value)) : '-')
const statusLabel = (status: TransactionItem['status']) => ({ pending: 'Belum Dibayar', paid: 'Lunas', overdue: 'Terlambat', cancelled: 'Dibatalkan' }[status])
const statusClass = (status: TransactionItem['status']) => ({ pending: 'bg-amber-100 text-amber-800', paid: 'bg-emerald-100 text-emerald-800', overdue: 'bg-red-100 text-red-800', cancelled: 'bg-slate-100 text-slate-700' }[status])
const monthOptions = Array.from({ length: 12 }, (_, index) => ({
    value: index + 1,
    label: monthFormatter.format(new Date(2026, index, 1)),
}))
const summaryCards = [
    { key: 'pending', label: 'Belum Dibayar', value: props.summary.pending, class: 'bg-amber-50 text-amber-700' },
    { key: 'paid', label: 'Lunas', value: props.summary.paid, class: 'bg-emerald-50 text-emerald-700' },
    { key: 'overdue', label: 'Terlambat', value: props.summary.overdue, class: 'bg-red-50 text-red-700' },
    { key: 'cancelled', label: 'Dibatalkan', value: props.summary.cancelled, class: 'bg-slate-100 text-slate-700' },
] as const
const activeFilterLabel = computed(() => props.filters.status ? statusLabel(props.filters.status) : 'Semua Status')
const selectedMonth = ref(props.filters.month ? String(props.filters.month) : '')
const selectedYear = ref(props.filters.year ? String(props.filters.year) : '')
const dueDateFrom = ref(props.filters.due_date_from ?? '')
const dueDateTo = ref(props.filters.due_date_to ?? '')

watch(() => props.filters.month, (value) => { selectedMonth.value = value ? String(value) : '' })
watch(() => props.filters.year, (value) => { selectedYear.value = value ? String(value) : '' })
watch(() => props.filters.due_date_from, (value) => { dueDateFrom.value = value ?? '' })
watch(() => props.filters.due_date_to, (value) => { dueDateTo.value = value ?? '' })

const applyFilters = (status?: SummaryCardKey | '') => {
    router.get(transactionRoutes.index.url(props.property.id, {
        query: {
            status: status === '' ? undefined : (status ?? props.filters.status ?? undefined),
            month: selectedMonth.value || undefined,
            year: selectedYear.value || undefined,
            due_date_from: dueDateFrom.value || undefined,
            due_date_to: dueDateTo.value || undefined,
        },
    }))
}

const resetFilters = () => {
    selectedMonth.value = ''
    selectedYear.value = ''
    dueDateFrom.value = ''
    dueDateTo.value = ''

    router.get(transactionRoutes.index.url(props.property.id))
}

type SummaryCardKey = typeof summaryCards[number]['key']

const formatWhatsAppUrl = (transaction: TransactionItem) => {
    const rawPhone = transaction.renter?.phone?.replace(/\D/g, '') ?? ''
    const phone = rawPhone.startsWith('0') ? `62${rawPhone.slice(1)}` : rawPhone
    const message = [
        `Halo ${transaction.renter?.name ?? 'Penyewa'},`,
        `Ini pengingat untuk invoice ${transaction.invoice_number}.`,
        `Property: ${props.property.name}`,
        `Unit: ${transaction.unit?.name ?? '-'}`,
        `Periode: ${formatPeriod(transaction.month, transaction.year)}`,
        `Jumlah: ${transaction.amount_formatted}`,
        `Jatuh tempo: ${formatDate(transaction.due_date)}`,
    ].join('\n')

    const encodedMessage = encodeURIComponent(message)

    if (phone.length > 0) {
        return `https://wa.me/${phone}?text=${encodedMessage}`
    }

    return `https://wa.me/?text=${encodedMessage}`
}
</script>

<template>
    <Head :title="`Tagihan - ${property.name}`" />

    <section class="space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <Link :href="owner.properties.index.url()" class="transition hover:text-ocean-600">Properties</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <Link :href="owner.properties.show.url(property.id)" class="transition hover:text-ocean-600">{{ property.name }}</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <span class="font-medium text-slate-900">Tagihan</span>
        </nav>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Billing</p>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Tagihan — {{ property.name }}</h2>
                <p class="text-sm text-slate-500">Filter aktif: {{ activeFilterLabel }}</p>
            </div>
            <Link :href="transactionRoutes.create.url(property.id)"><Button><FilePlus2 class="mr-2 h-4 w-4" />Buat Tagihan</Button></Link>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <Card v-for="card in summaryCards" :key="card.label" class="p-5">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">{{ card.label }}</p>
                        <p class="mt-3 text-3xl font-semibold text-slate-950">{{ card.value }}</p>
                    </div>
                    <div :class="['flex h-12 w-12 items-center justify-center rounded-2xl', card.class]">
                        <ReceiptText class="h-6 w-6" />
                    </div>
                </div>
            </Card>
        </div>

        <div class="flex flex-wrap gap-3">
            <Button :variant="!filters.status ? 'default' : 'outline'" type="button" @click="applyFilters('')">Semua</Button>
            <Button
                v-for="card in summaryCards"
                :key="card.key"
                :variant="filters.status === card.key ? 'default' : 'outline'"
                type="button"
                @click="applyFilters(card.key)"
            >
                {{ card.label }}
            </Button>
        </div>

        <Card class="p-5">
            <div class="grid gap-4 lg:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
                <select v-model="selectedMonth" class="h-11 rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-ocean-400 focus:ring-4 focus:ring-ocean-100">
                    <option value="">Semua Bulan</option>
                    <option v-for="month in monthOptions" :key="month.value" :value="String(month.value)">{{ month.label }}</option>
                </select>
                <select v-model="selectedYear" class="h-11 rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-ocean-400 focus:ring-4 focus:ring-ocean-100">
                    <option value="">Semua Tahun</option>
                    <option v-for="year in availableYears" :key="year" :value="String(year)">{{ year }}</option>
                </select>
                <input v-model="dueDateFrom" type="date" class="h-11 rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-ocean-400 focus:ring-4 focus:ring-ocean-100">
                <input v-model="dueDateTo" type="date" class="h-11 rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-ocean-400 focus:ring-4 focus:ring-ocean-100">
                <div class="flex gap-2">
                    <Button type="button" variant="outline" @click="resetFilters">Reset</Button>
                    <Button type="button" @click="applyFilters()">Terapkan</Button>
                </div>
            </div>
        </Card>

        <Card v-if="transactions.length > 0" class="overflow-hidden border border-slate-200 shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Invoice</TableHead>
                        <TableHead>Penyewa</TableHead>
                        <TableHead>Unit</TableHead>
                        <TableHead>Periode</TableHead>
                        <TableHead>Jumlah</TableHead>
                        <TableHead>Jatuh Tempo</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>Aksi</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="transaction in transactions" :key="transaction.id">
                        <TableCell class="font-medium text-slate-900">{{ transaction.invoice_number }}</TableCell>
                        <TableCell><div><p class="font-medium text-slate-900">{{ transaction.renter?.name ?? '-' }}</p><p class="text-xs text-slate-500">{{ transaction.renter?.email ?? '-' }}</p></div></TableCell>
                        <TableCell class="text-slate-600">{{ transaction.unit?.name ?? '-' }}</TableCell>
                        <TableCell class="text-slate-600">{{ formatPeriod(transaction.month, transaction.year) }}</TableCell>
                        <TableCell class="text-slate-900">{{ transaction.amount_formatted }}</TableCell>
                        <TableCell class="text-slate-600">{{ formatDate(transaction.due_date) }}</TableCell>
                        <TableCell><Badge :class="statusClass(transaction.status)">{{ statusLabel(transaction.status) }}</Badge></TableCell>
                        <TableCell>
                            <div class="flex flex-wrap gap-2">
                                <Link :href="transactionRoutes.show.url([property.id, transaction.id])"><Button variant="outline" size="sm"><Eye class="mr-2 h-4 w-4" />Detail</Button></Link>
                                <Link v-if="transaction.renter && (transaction.status === 'pending' || transaction.status === 'overdue')" :href="renterRoutes.show.url([property.id, transaction.renter.id])"><Button size="sm">Follow Up</Button></Link>
                                <a
                                    v-if="transaction.renter && (transaction.status === 'pending' || transaction.status === 'overdue')"
                                    :href="formatWhatsAppUrl(transaction)"
                                    target="_blank"
                                    rel="noreferrer"
                                    class="inline-flex"
                                >
                                    <Button variant="outline" size="sm">WhatsApp</Button>
                                </a>
                            </div>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>

        <Card v-else class="border border-dashed border-ocean-200 bg-ocean-50/60 px-8 py-14 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-ocean-500 shadow-sm"><ReceiptText class="h-8 w-8" /></div>
            <h3 class="mt-6 text-xl font-semibold text-slate-900">Tidak ada tagihan untuk filter ini</h3>
            <p class="mx-auto mt-3 max-w-lg text-sm leading-6 text-slate-600">Ubah filter status atau buat tagihan baru untuk penyewa aktif di property ini.</p>
            <div class="mt-8 flex justify-center gap-3">
                <Link :href="transactionRoutes.index.url(property.id)"><Button variant="outline">Reset Filter</Button></Link>
                <Link :href="transactionRoutes.create.url(property.id)"><Button><FilePlus2 class="mr-2 h-4 w-4" />Buat Tagihan</Button></Link>
            </div>
        </Card>
    </section>
</template>
