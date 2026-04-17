<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { AlertCircle, ArrowLeft, Building2, CalendarClock, CreditCard, LoaderCircle, MapPinned, ReceiptText } from 'lucide-vue-next'
import RenterLayout from '@/layouts/renter.vue'
import payments from '@/routes/renter/payments'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({ layout: RenterLayout })

interface TransactionItem {
    id: number
    invoice_number: string
    amount_formatted: string
    amount: number
    month: number
    year: number
    due_date?: string | null
    paid_at?: string | null
    status: 'pending' | 'paid' | 'overdue' | 'cancelled'
    payment_method?: string | null
    notes?: string | null
    midtrans_order_id?: string | null
    property?: { id: number; name: string } | null
    unit?: { id: number; name: string } | null
}

declare global {
    interface Window {
        snap?: {
            pay: (token: string, callbacks?: {
                onSuccess?: (result: unknown) => void
                onPending?: (result: unknown) => void
                onError?: (result: unknown) => void
                onClose?: () => void
            }) => void
        }
    }
}

const props = defineProps<{ transaction: TransactionItem; snapToken?: string | null }>()
const page = usePage<{ snap_url?: string | null; midtrans_client_key?: string | null }>()
const isLoading = ref(false)
const feedback = ref<{ type: 'success' | 'warning' | 'error'; message: string } | null>(null)
let snapScriptPromise: Promise<void> | null = null
const snapUrl = computed(() => page.props.snap_url ?? null)
const clientKey = computed(() => page.props.midtrans_client_key ?? null)
const canPay = computed(() => props.transaction.status === 'pending' || props.transaction.status === 'overdue')
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'long' })
const formatDate = (value?: string | null) => (value ? dateFormatter.format(new Date(value)) : '-')
const formatPeriod = (month: number, year: number) => `${monthFormatter.format(new Date(year, month - 1, 1))} ${year}`
const statusLabel = (status: TransactionItem['status']) => ({ pending: 'Belum Dibayar', paid: 'Lunas', overdue: 'Terlambat', cancelled: 'Dibatalkan' }[status])
const statusVariant = (status: TransactionItem['status']) => status === 'paid' ? 'success' : status === 'cancelled' ? 'muted' : status === 'overdue' ? 'secondary' : 'default'
const printInvoice = () => {
    if (typeof window !== 'undefined') {
        window.print()
    }
}
const resolveCsrfToken = () => document.head.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
const showFeedback = (type: 'success' | 'warning' | 'error', message: string) => { feedback.value = { type, message } }
const loadSnapScript = async () => {
    if (window.snap) return
    if (!snapUrl.value || !clientKey.value) throw new Error('Konfigurasi Midtrans belum lengkap.')
    if (!snapScriptPromise) {
        snapScriptPromise = new Promise<void>((resolve, reject) => {
            const existingScript = document.querySelector<HTMLScriptElement>('script[data-midtrans-snap="true"]')
            if (existingScript) {
                existingScript.addEventListener('load', () => resolve(), { once: true })
                existingScript.addEventListener('error', () => reject(new Error('Gagal memuat Snap.js Midtrans.')), { once: true })
                return
            }
            const script = document.createElement('script')
            script.src = snapUrl.value
            script.dataset.clientKey = clientKey.value
            script.dataset.midtransSnap = 'true'
            script.async = true
            script.onload = () => resolve()
            script.onerror = () => reject(new Error('Gagal memuat Snap.js Midtrans.'))
            document.head.appendChild(script)
        })
    }
    await snapScriptPromise
}
const syncTransactionStatus = async () => {
    const response = await fetch(payments.syncStatus.url(props.transaction.id), {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': resolveCsrfToken() },
        credentials: 'same-origin',
        body: JSON.stringify({}),
    })
    if (!response.ok) throw new Error('Gagal menyinkronkan status pembayaran.')
}
const openPayment = async () => {
    if (!canPay.value) return
    isLoading.value = true
    feedback.value = null
    try {
        await loadSnapScript()
        let token = props.snapToken ?? null
        if (!token) {
            const response = await fetch(payments.snapToken.url(props.transaction.id), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            if (!response.ok) throw new Error('Gagal mengambil Snap Token.')
            const payload = await response.json() as { token?: string }
            token = payload.token ?? null
        }
        if (!token || !window.snap) throw new Error('Snap Token tidak tersedia.')
        window.snap.pay(token, {
            onSuccess: async () => {
                try {
                    await syncTransactionStatus()
                    showFeedback('success', 'Pembayaran berhasil diverifikasi.')
                } catch (error) {
                    showFeedback('warning', error instanceof Error ? error.message : 'Gagal menyinkronkan status pembayaran.')
                } finally {
                    router.reload({ preserveScroll: true })
                }
            },
            onPending: () => showFeedback('warning', 'Pembayaran sedang diproses'),
            onError: (result) => {
                console.error('Payment error:', result)
                showFeedback('error', 'Terjadi kesalahan saat memproses pembayaran.')
            },
        })
    } catch (error) {
        showFeedback('error', error instanceof Error ? error.message : 'Terjadi kesalahan saat membuka pembayaran.')
    } finally {
        isLoading.value = false
    }
}
</script>

<template>
    <Head :title="`Detail Tagihan - ${transaction.invoice_number}`" />

    <section class="space-y-6 print:space-y-4">
        <div class="flex flex-col gap-4 print:hidden lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Detail Tagihan</p>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-3xl font-semibold tracking-tight text-stone-900">{{ transaction.invoice_number }}</h2>
                    <Badge :variant="statusVariant(transaction.status)">{{ statusLabel(transaction.status) }}</Badge>
                </div>
                <p class="text-sm text-stone-500">Periode {{ formatPeriod(transaction.month, transaction.year) }}</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <Link :href="payments.index.url()"><Button variant="outline"><ArrowLeft class="mr-2 h-4 w-4" />Kembali</Button></Link>
                <Button variant="outline" @click="printInvoice"><ReceiptText class="mr-2 h-4 w-4" />Cetak Invoice</Button>
                <Button v-if="canPay" :disabled="isLoading" @click="openPayment"><LoaderCircle v-if="isLoading" class="mr-2 h-4 w-4 animate-spin" /><CreditCard v-else class="mr-2 h-4 w-4" />{{ isLoading ? 'Membuka Pembayaran...' : 'Bayar Sekarang' }}</Button>
            </div>
        </div>

        <div class="hidden print:block">
            <div class="space-y-2 border-b border-stone-300 pb-4">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-stone-500">Invoice Hakone</p>
                <div class="flex items-center gap-3">
                    <h2 class="text-3xl font-semibold tracking-tight text-stone-900">{{ transaction.invoice_number }}</h2>
                    <Badge :variant="statusVariant(transaction.status)">{{ statusLabel(transaction.status) }}</Badge>
                </div>
                <p class="text-sm text-stone-500">Periode {{ formatPeriod(transaction.month, transaction.year) }}</p>
            </div>
        </div>

        <Card v-if="feedback" :class="['border px-5 py-4 print:hidden', feedback.type === 'success' && 'border-emerald-200 bg-emerald-50 text-emerald-900', feedback.type === 'warning' && 'border-amber-200 bg-amber-50 text-amber-900', feedback.type === 'error' && 'border-red-200 bg-red-50 text-red-900']">
            <div class="flex items-start gap-3"><AlertCircle class="mt-0.5 h-5 w-5 shrink-0" /><p class="text-sm leading-6">{{ feedback.message }}</p></div>
        </Card>

        <div class="grid gap-6 print:gap-4 lg:grid-cols-2">
            <Card class="p-6 print:border-stone-300 print:shadow-none">
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-stone-400">Nomor Invoice</p>
                        <p class="mt-2 text-base font-medium text-stone-900">{{ transaction.invoice_number }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-stone-400">Jumlah</p>
                        <p class="mt-2 text-2xl font-semibold text-stone-900">{{ transaction.amount_formatted }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-stone-400">Jatuh Tempo</p>
                        <p class="mt-2 text-base font-medium text-stone-900">{{ formatDate(transaction.due_date) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-stone-400">Status</p>
                        <p class="mt-2 text-base font-medium text-stone-900">{{ statusLabel(transaction.status) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-stone-400">Property</p>
                        <p class="mt-2 text-base font-medium text-stone-900">{{ transaction.property?.name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-stone-400">Unit</p>
                        <p class="mt-2 text-base font-medium text-stone-900">{{ transaction.unit?.name ?? '-' }}</p>
                    </div>
                </div>
            </Card>

            <Card class="p-6 print:border-stone-300 print:shadow-none">
                <div class="space-y-5">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-ocean-50 text-ocean-600"><ReceiptText class="h-5 w-5" /></div>
                        <div>
                            <p class="font-medium text-stone-900">Midtrans Order</p>
                            <p class="mt-1 text-sm text-stone-600">{{ transaction.midtrans_order_id ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600"><Building2 class="h-5 w-5" /></div>
                        <div>
                            <p class="font-medium text-stone-900">Status Pembayaran</p>
                            <p class="mt-1 text-sm text-stone-600">{{ statusLabel(transaction.status) }}</p>
                            <p class="mt-1 text-xs text-stone-500">Dibayar pada {{ formatDate(transaction.paid_at) }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-100 text-slate-600"><MapPinned class="h-5 w-5" /></div>
                        <div>
                            <p class="font-medium text-stone-900">Metode Pembayaran</p>
                            <p class="mt-1 text-sm text-stone-600">{{ transaction.payment_method ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-50 text-amber-700"><CalendarClock class="h-5 w-5" /></div>
                        <div>
                            <p class="font-medium text-stone-900">Catatan</p>
                            <p class="mt-1 text-sm leading-6 text-stone-600">{{ transaction.notes || 'Tidak ada catatan tambahan.' }}</p>
                        </div>
                    </div>
                </div>
            </Card>
        </div>
    </section>
</template>
