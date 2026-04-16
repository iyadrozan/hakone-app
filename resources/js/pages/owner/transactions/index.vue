<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { ChevronRight, FilePlus2, ReceiptText } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import transactionRoutes from '@/routes/owner/properties/transactions'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'

defineOptions({
    layout: OwnerLayout,
})

interface PropertyItem { id: number; name: string }
interface TransactionItem {
    id: number
    invoice_number: string
    amount_formatted: string
    month: number
    year: number
    due_date?: string | null
    status: 'pending' | 'paid' | 'overdue' | 'cancelled'
    payment_method?: string | null
    renter?: { id: number; name?: string | null; email?: string | null } | null
    unit?: { id: number; name: string } | null
}

const props = defineProps<{ property: PropertyItem; transactions: TransactionItem[] }>()

const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'long' })
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
const formatPeriod = (month: number, year: number) => `${monthFormatter.format(new Date(year, month - 1, 1))} ${year}`
const formatDate = (value?: string | null) => (value ? dateFormatter.format(new Date(value)) : '-')
const statusLabel = (status: TransactionItem['status']) => ({ pending: 'Belum Dibayar', paid: 'Lunas', overdue: 'Terlambat', cancelled: 'Dibatalkan' }[status])
const statusClass = (status: TransactionItem['status']) => ({ pending: 'bg-amber-100 text-amber-800', paid: 'bg-emerald-100 text-emerald-800', overdue: 'bg-red-100 text-red-800', cancelled: 'bg-slate-100 text-slate-700' }[status])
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
            </div>
            <Link :href="transactionRoutes.create.url(property.id)"><Button><FilePlus2 class="mr-2 h-4 w-4" />Buat Tagihan</Button></Link>
        </div>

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
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="transaction in transactions" :key="transaction.id">
                        <TableCell class="font-medium text-slate-900">{{ transaction.invoice_number }}</TableCell>
                        <TableCell>
                            <div>
                                <p class="font-medium text-slate-900">{{ transaction.renter?.name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ transaction.renter?.email ?? '-' }}</p>
                            </div>
                        </TableCell>
                        <TableCell class="text-slate-600">{{ transaction.unit?.name ?? '-' }}</TableCell>
                        <TableCell class="text-slate-600">{{ formatPeriod(transaction.month, transaction.year) }}</TableCell>
                        <TableCell class="text-slate-900">{{ transaction.amount_formatted }}</TableCell>
                        <TableCell class="text-slate-600">{{ formatDate(transaction.due_date) }}</TableCell>
                        <TableCell><Badge :class="statusClass(transaction.status)">{{ statusLabel(transaction.status) }}</Badge></TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>

        <Card v-else class="border border-dashed border-ocean-200 bg-ocean-50/60 px-8 py-14 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-ocean-500 shadow-sm">
                <ReceiptText class="h-8 w-8" />
            </div>
            <h3 class="mt-6 text-xl font-semibold text-slate-900">Belum ada tagihan</h3>
            <p class="mx-auto mt-3 max-w-lg text-sm leading-6 text-slate-600">Buat invoice pertama untuk penyewa aktif di property ini agar pembayaran bisa ditagihkan lewat Midtrans.</p>
            <div class="mt-8 flex justify-center">
                <Link :href="transactionRoutes.create.url(property.id)"><Button><FilePlus2 class="mr-2 h-4 w-4" />Buat Tagihan Pertama</Button></Link>
            </div>
        </Card>
    </section>
</template>
