<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { AlertCircle, Building2, CalendarClock, CreditCard, LoaderCircle, MapPinned } from 'lucide-vue-next'
import RenterLayout from '@/layouts/renter.vue'
import payments from '@/routes/renter/payments'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({
    layout: RenterLayout,
})

interface UnitItem {
    id: number
    name: string
}

interface PropertyItem {
    id: number
    name: string
}

interface TransactionItem {
    id: number
    invoice_number: string
    amount: number
    amount_formatted: string
    month: number
    year: number
    due_date?: string | null
    paid_at?: string | null
    status: 'pending' | 'paid' | 'overdue' | 'cancelled'
    payment_method?: string | null
    notes?: string | null
    midtrans_order_id?: string | null
    unit: UnitItem | null
    property: PropertyItem | null
}

declare global {
    interface Window {
        snap?: {
            pay: (
                token: string,
                callbacks?: {
                    onSuccess?: (result: unknown) => void
                    onPending?: (result: unknown) => void
                    onError?: (result: unknown) => void
                    onClose?: () => void
                },
            ) => void
        }
    }
}

const props = defineProps<{
    transactions: TransactionItem[]
}>()

const page = usePage<{ snap_url?: string | null; midtrans_client_key?: string | null }>()
const isLoading = ref<number | null>(null)
const feedback = ref<{ type: 'success' | 'warning' | 'error'; message: string } | null>(null)
let snapScriptPromise: Promise<void> | null = null

const hasTransactions = computed(() => props.transactions.length > 0)
const snapUrl = computed(() => page.props.snap_url ?? null)
const clientKey = computed(() => page.props.midtrans_client_key ?? null)

const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'long' })
const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
})

const formatPeriod = (month: number, year: number) => `${monthFormatter.format(new Date(year, month - 1, 1))} ${year}`

const formatDate = (value?: string | null) => {
    if (! value) {
        return '-'
    }

    return dateFormatter.format(new Date(value))
}

const statusLabel = (status: TransactionItem['status']) => {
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

const statusClass = (status: TransactionItem['status']) => {
    switch (status) {
        case 'pending':
            return 'bg-amber-100 text-amber-800'
        case 'paid':
            return 'bg-emerald-100 text-emerald-800'
        case 'overdue':
            return 'bg-red-100 text-red-800'
        case 'cancelled':
            return 'bg-slate-100 text-slate-700'
    }
}

const canPay = (transaction: TransactionItem) => transaction.status === 'pending' || transaction.status === 'overdue'

const showFeedback = (type: 'success' | 'warning' | 'error', message: string) => {
    feedback.value = { type, message }
}

const resolveCsrfToken = () => document.head.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''

const loadSnapScript = async () => {
    if (window.snap) {
        return
    }

    if (! snapUrl.value || ! clientKey.value) {
        throw new Error('Konfigurasi Midtrans belum lengkap.')
    }

    if (! snapScriptPromise) {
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

const syncTransactionStatus = async (transactionId: number) => {
    const response = await fetch(payments.syncStatus.url(transactionId), {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': resolveCsrfToken(),
        },
        credentials: 'same-origin',
        body: JSON.stringify({}),
    })

    if (! response.ok) {
        throw new Error('Gagal menyinkronkan status pembayaran.')
    }
}

const bayar = async (transaction: TransactionItem) => {
    if (! canPay(transaction)) {
        return
    }

    isLoading.value = transaction.id
    feedback.value = null

    try {
        await loadSnapScript()

        const response = await fetch(payments.snapToken.url(transaction.id), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        })

        if (! response.ok) {
            throw new Error('Gagal mengambil Snap Token.')
        }

        const payload = (await response.json()) as { token?: string }

        if (! payload.token) {
            throw new Error('Snap Token tidak tersedia.')
        }

        if (! window.snap) {
            throw new Error('Snap.js Midtrans belum siap.')
        }

        window.snap.pay(payload.token, {
            onSuccess: async () => {
                try {
                    await syncTransactionStatus(transaction.id)
                    showFeedback('success', 'Pembayaran berhasil diverifikasi.')
                } catch (error) {
                    const message = error instanceof Error ? error.message : 'Gagal menyinkronkan status pembayaran.'
                    showFeedback('warning', message)
                } finally {
                    router.reload({ preserveScroll: true })
                }
            },
            onPending: () => {
                showFeedback('warning', 'Pembayaran sedang diproses')
            },
            onError: (result) => {
                console.error('Payment error:', result)
                showFeedback('error', 'Terjadi kesalahan saat memproses pembayaran.')
            },
        })
    } catch (error) {
        const message = error instanceof Error ? error.message : 'Terjadi kesalahan saat membuka pembayaran.'
        showFeedback('error', message)
    } finally {
        isLoading.value = null
    }
}
</script>

<template>
    <Head title="Tagihan Saya" />

    <section class="space-y-6">
        <div class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">
                Pembayaran Sewa
            </p>
            <div>
                <h2 class="text-3xl font-semibold tracking-tight text-stone-900">
                    Tagihan Saya
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-stone-600">
                    Lihat semua tagihan aktif dan histori pembayaran sewa, lalu bayar langsung lewat Midtrans tanpa keluar dari aplikasi.
                </p>
            </div>
        </div>

        <Card
            v-if="feedback"
            :class="[
                'border px-5 py-4',
                feedback.type === 'success' && 'border-emerald-200 bg-emerald-50 text-emerald-900',
                feedback.type === 'warning' && 'border-amber-200 bg-amber-50 text-amber-900',
                feedback.type === 'error' && 'border-red-200 bg-red-50 text-red-900',
            ]"
        >
            <div class="flex items-start gap-3">
                <AlertCircle class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="text-sm leading-6">
                    {{ feedback.message }}
                </p>
            </div>
        </Card>

        <div v-if="hasTransactions" class="grid gap-5">
            <Card
                v-for="transaction in transactions"
                :key="transaction.id"
                class="border border-stone-200 p-6 shadow-sm"
            >
                <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.22em] text-ocean-600">
                                {{ transaction.invoice_number }}
                            </p>
                            <h3 class="mt-2 text-2xl font-semibold text-stone-900">
                                {{ transaction.property?.name ?? 'Property' }}
                            </h3>
                            <p class="mt-1 text-sm text-stone-600">
                                Unit {{ transaction.unit?.name ?? '-' }}
                            </p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="space-y-1">
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">
                                    Periode
                                </p>
                                <p class="text-sm font-medium text-stone-800">
                                    {{ formatPeriod(transaction.month, transaction.year) }}
                                </p>
                            </div>
                            <div class="space-y-1">
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">
                                    Jumlah
                                </p>
                                <p class="text-sm font-medium text-stone-800">
                                    {{ transaction.amount_formatted }}
                                </p>
                            </div>
                            <div class="space-y-1">
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">
                                    Jatuh Tempo
                                </p>
                                <p class="text-sm font-medium text-stone-800">
                                    {{ formatDate(transaction.due_date) }}
                                </p>
                            </div>
                            <div class="space-y-1">
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">
                                    Status
                                </p>
                                <Badge :class="statusClass(transaction.status)">
                                    {{ statusLabel(transaction.status) }}
                                </Badge>
                            </div>
                        </div>
                    </div>

                    <div class="flex min-w-[220px] flex-col gap-3 lg:items-end">
                        <div class="flex items-center gap-2 text-sm text-stone-500">
                            <Building2 class="h-4 w-4" />
                            <span>{{ transaction.property?.name ?? '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-stone-500">
                            <MapPinned class="h-4 w-4" />
                            <span>Unit {{ transaction.unit?.name ?? '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-stone-500">
                            <CalendarClock class="h-4 w-4" />
                            <span>Jatuh tempo {{ formatDate(transaction.due_date) }}</span>
                        </div>

                        <Button
                            v-if="canPay(transaction)"
                            class="mt-2 w-full lg:w-auto"
                            :disabled="isLoading === transaction.id"
                            @click="bayar(transaction)"
                        >
                            <LoaderCircle v-if="isLoading === transaction.id" class="mr-2 h-4 w-4 animate-spin" />
                            <CreditCard v-else class="mr-2 h-4 w-4" />
                            {{ isLoading === transaction.id ? 'Membuka Pembayaran...' : 'Bayar Sekarang' }}
                        </Button>
                    </div>
                </div>
            </Card>
        </div>

        <Card v-else class="border border-dashed border-ocean-200 bg-ocean-50/60 px-8 py-14 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-ocean-500 shadow-sm">
                <CreditCard class="h-8 w-8" />
            </div>
            <h3 class="mt-6 text-xl font-semibold text-stone-900">Belum ada tagihan</h3>
            <p class="mx-auto mt-3 max-w-lg text-sm leading-6 text-stone-600">
                Semua tagihan sewa Anda akan muncul di sini setelah dibuat oleh owner property.
            </p>
        </Card>
    </section>
</template>
