<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft, CalendarClock, CircleAlert, CreditCard, Eye, ReceiptText, UserRound } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import transactionRoutes from '@/routes/owner/properties/transactions'
import renterRoutes from '@/routes/owner/properties/renters'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({ layout: OwnerLayout })

interface PropertyItem { id: number; name: string }
interface TransactionItem {
    id: number
    invoice_number: string
    amount_formatted: string
    month: number
    year: number
    due_date?: string | null
    paid_at?: string | null
    status: 'pending' | 'paid' | 'overdue' | 'cancelled'
    payment_method?: string | null
    midtrans_order_id?: string | null
    midtrans_transaction_id?: string | null
    notes?: string | null
    renter?: { id: number; name?: string | null; email?: string | null; phone?: string | null } | null
    unit?: { id: number; name: string; type?: string | null } | null
}
const props = defineProps<{ property: PropertyItem; transaction: TransactionItem }>()
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'long' })
const formatDate = (value?: string | null) => (value ? dateFormatter.format(new Date(value)) : '-')
const formatPeriod = (month: number, year: number) => `${monthFormatter.format(new Date(year, month - 1, 1))} ${year}`
const statusLabel = (status: TransactionItem['status']) => ({ pending: 'Belum Dibayar', paid: 'Lunas', overdue: 'Terlambat', cancelled: 'Dibatalkan' }[status])
const statusVariant = (status: TransactionItem['status']) => status === 'paid' ? 'success' : status === 'cancelled' ? 'muted' : status === 'overdue' ? 'secondary' : 'default'
const whatsappHref = computed(() => {
    const rawPhone = props.transaction.renter?.phone?.replace(/\D/g, '') ?? ''
    const phone = rawPhone.startsWith('0') ? `62${rawPhone.slice(1)}` : rawPhone
    const message = [
        `Halo ${props.transaction.renter?.name ?? 'Penyewa'},`,
        `Ini pengingat untuk invoice ${props.transaction.invoice_number}.`,
        `Property: ${props.property.name}`,
        `Unit: ${props.transaction.unit?.name ?? '-'}`,
        `Periode: ${formatPeriod(props.transaction.month, props.transaction.year)}`,
        `Jumlah: ${props.transaction.amount_formatted}`,
        `Jatuh tempo: ${formatDate(props.transaction.due_date)}`,
    ].join('\n')

    const encodedMessage = encodeURIComponent(message)

    if (phone.length > 0) {
        return `https://wa.me/${phone}?text=${encodedMessage}`
    }

    return `https://wa.me/?text=${encodedMessage}`
})
const followUp = computed(() => {
    switch (props.transaction.status) {
        case 'pending':
            return {
                title: 'Invoice ini masih menunggu pembayaran',
                description: 'Pantau jatuh tempo dan arahkan penyewa untuk membuka detail tagihan di akun mereka.',
                filter: 'pending' as const,
            }
        case 'overdue':
            return {
                title: 'Invoice ini sudah melewati jatuh tempo',
                description: 'Prioritaskan follow-up ke penyewa karena tagihan sudah overdue dan perlu segera ditindaklanjuti.',
                filter: 'overdue' as const,
            }
        case 'paid':
            return {
                title: 'Invoice ini sudah lunas',
                description: 'Pembayaran sudah diterima. Lo bisa cek metode bayar dan histori invoice untuk administrasi.',
                filter: 'paid' as const,
            }
        case 'cancelled':
            return {
                title: 'Invoice ini dibatalkan',
                description: 'Cek histori invoice lain milik penyewa ini kalau lo perlu membuat tagihan pengganti.',
                filter: 'cancelled' as const,
            }
    }
})
</script>

<template>
    <Head :title="`Detail Tagihan - ${transaction.invoice_number}`" />

    <section class="space-y-6 print:space-y-4">
        <div class="flex flex-col gap-4 print:hidden lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Detail Tagihan</p>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-3xl font-semibold tracking-tight text-slate-950">{{ transaction.invoice_number }}</h2>
                    <Badge :variant="statusVariant(transaction.status)">{{ statusLabel(transaction.status) }}</Badge>
                </div>
                <p class="text-sm text-slate-500">Periode {{ formatPeriod(transaction.month, transaction.year) }}</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <Link :href="transactionRoutes.index.url(property.id)"><Button variant="outline"><ArrowLeft class="mr-2 h-4 w-4" />Kembali</Button></Link>
                <Link :href="transactionRoutes.export.url([property.id, transaction.id], { query: { autoprint: '1' } })" target="_blank">
                    <Button variant="outline"><ReceiptText class="mr-2 h-4 w-4" />Unduh PDF</Button>
                </Link>
                <Link v-if="transaction.renter" :href="renterRoutes.show.url([property.id, transaction.renter.id])"><Button variant="secondary"><UserRound class="mr-2 h-4 w-4" />Lihat Penyewa</Button></Link>
            </div>
        </div>

        <div class="hidden print:block">
            <div class="space-y-2 border-b border-slate-300 pb-4">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-slate-500">Invoice Hakone</p>
                <div class="flex items-center gap-3">
                    <h2 class="text-3xl font-semibold tracking-tight text-slate-950">{{ transaction.invoice_number }}</h2>
                    <Badge :variant="statusVariant(transaction.status)">{{ statusLabel(transaction.status) }}</Badge>
                </div>
                <p class="text-sm text-slate-500">Periode {{ formatPeriod(transaction.month, transaction.year) }}</p>
            </div>
        </div>

        <Card class="border border-ocean-200 bg-ocean-50/70 p-5 print:hidden">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 flex h-10 w-10 items-center justify-center rounded-2xl bg-white text-ocean-600 shadow-sm"><CircleAlert class="h-5 w-5" /></div>
                <div class="space-y-2">
                    <p class="font-semibold text-slate-900">{{ followUp.title }}</p>
                    <p class="text-sm leading-6 text-slate-600">{{ followUp.description }}</p>
                    <div class="flex flex-wrap gap-3 pt-1">
                        <Link :href="transactionRoutes.index.url(property.id, { query: { status: followUp.filter } })"><Button variant="outline"><Eye class="mr-2 h-4 w-4" />Lihat Status Serupa</Button></Link>
                        <Link v-if="transaction.renter" :href="renterRoutes.show.url([property.id, transaction.renter.id])"><Button><UserRound class="mr-2 h-4 w-4" />Buka Detail Penyewa</Button></Link>
                        <a
                            v-if="transaction.renter && (transaction.status === 'pending' || transaction.status === 'overdue')"
                            :href="whatsappHref"
                            target="_blank"
                            rel="noreferrer"
                            class="inline-flex"
                        >
                            <Button variant="outline">WhatsApp</Button>
                        </a>
                    </div>
                </div>
            </div>
        </Card>

        <div class="grid gap-6 print:gap-4 lg:grid-cols-2">
            <Card class="p-6 print:border-slate-300 print:shadow-none">
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Jumlah</p>
                        <p class="mt-2 text-2xl font-semibold text-slate-950">{{ transaction.amount_formatted }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Jatuh Tempo</p>
                        <p class="mt-2 text-base font-medium text-slate-900">{{ formatDate(transaction.due_date) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Penyewa</p>
                        <p class="mt-2 text-base font-medium text-slate-900">{{ transaction.renter?.name ?? '-' }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ transaction.renter?.email ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Unit</p>
                        <p class="mt-2 text-base font-medium text-slate-900">{{ transaction.unit?.name ?? '-' }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ transaction.unit?.type ?? '-' }}</p>
                    </div>
                </div>
            </Card>

            <Card class="p-6 print:border-slate-300 print:shadow-none">
                <div class="space-y-5">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-ocean-50 text-ocean-600"><ReceiptText class="h-5 w-5" /></div>
                        <div>
                            <p class="font-medium text-slate-900">Midtrans Order</p>
                            <p class="mt-1 text-sm text-slate-600">{{ transaction.midtrans_order_id ?? '-' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Transaction ID {{ transaction.midtrans_transaction_id ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600"><CreditCard class="h-5 w-5" /></div>
                        <div>
                            <p class="font-medium text-slate-900">Metode Pembayaran</p>
                            <p class="mt-1 text-sm text-slate-600">{{ transaction.payment_method ?? '-' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Dibayar pada {{ formatDate(transaction.paid_at) }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-100 text-slate-600"><CalendarClock class="h-5 w-5" /></div>
                        <div>
                            <p class="font-medium text-slate-900">Catatan</p>
                            <p class="mt-1 text-sm leading-6 text-slate-600">{{ transaction.notes || 'Tidak ada catatan tambahan.' }}</p>
                        </div>
                    </div>
                </div>
            </Card>
        </div>
    </section>
</template>
