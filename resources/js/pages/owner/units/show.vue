<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft, CalendarDays, DoorClosed, ImageOff, Pencil, UserPlus, Users } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import renterRoutes from '@/routes/owner/properties/renters'
import transactionRoutes from '@/routes/owner/properties/transactions'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({ layout: OwnerLayout })

interface PropertyItem { id: number; name: string; city?: string | null }
interface HistoryItem {
    id: number
    name?: string | null
    email?: string | null
    start_date?: string | null
    end_date?: string | null
    is_active: boolean
}
interface UnitItem {
    id: number
    name: string
    type?: string | null
    description?: string | null
    price_formatted: string
    status: 'available' | 'occupied' | 'maintenance'
    floor?: number | null
    facilities?: string[] | null
    photo_url?: string | null
    current_renter?: { id: number; name?: string | null; email?: string | null; start_date?: string | null } | null
    renter_history: HistoryItem[]
}

const props = defineProps<{ property: PropertyItem; unit: UnitItem }>()
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
const formatDate = (value?: string | null) => (value ? dateFormatter.format(new Date(value)) : '-')
const statusLabel = (status: UnitItem['status']) => ({ available: 'Tersedia', occupied: 'Terisi', maintenance: 'Perawatan' }[status])
const statusVariant = (status: UnitItem['status']) => status === 'available' ? 'success' : status === 'occupied' ? 'default' : 'secondary'
</script>

<template>
    <Head :title="`Detail Unit - ${unit.name}`" />

    <section class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Detail Unit</p>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-3xl font-semibold tracking-tight text-slate-950">{{ unit.name }}</h2>
                    <Badge :variant="statusVariant(unit.status)">{{ statusLabel(unit.status) }}</Badge>
                </div>
                <p class="text-sm text-slate-500">{{ property.name }}<span v-if="property.city"> • {{ property.city }}</span><span v-if="unit.type"> • {{ unit.type }}</span></p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <Link :href="owner.properties.units.index.url(property.id)"><Button variant="outline"><ArrowLeft class="mr-2 h-4 w-4" />Kembali</Button></Link>
                <Link v-if="unit.status === 'available'" :href="renterRoutes.create.url(property.id, { query: { unit_id: unit.id } })"><Button><UserPlus class="mr-2 h-4 w-4" />Tambah Penyewa</Button></Link>
                <Link :href="owner.properties.units.edit.url([property.id, unit.id])"><Button variant="secondary"><Pencil class="mr-2 h-4 w-4" />Edit</Button></Link>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1fr_1fr]">
            <Card class="overflow-hidden">
                <div v-if="unit.photo_url" class="h-full"><img :src="unit.photo_url" :alt="unit.name" class="h-full min-h-[320px] w-full object-cover" /></div>
                <div v-else class="flex min-h-[320px] flex-col items-center justify-center bg-slate-100 px-8 py-10 text-center text-slate-500"><ImageOff class="h-8 w-8" /><p class="mt-3">Belum ada foto unit</p></div>
            </Card>
            <Card class="p-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Tipe Unit</p>
                        <p class="mt-2 text-base font-medium text-slate-900">{{ unit.type || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Harga Sewa</p>
                        <p class="mt-2 text-base font-medium text-slate-900">{{ unit.price_formatted }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Lantai</p>
                        <p class="mt-2 text-base font-medium text-slate-900">{{ unit.floor ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Status</p>
                        <p class="mt-2 text-base font-medium text-slate-900">{{ statusLabel(unit.status) }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Deskripsi</p>
                        <p class="mt-2 text-sm leading-7 text-slate-700">{{ unit.description || 'Belum ada deskripsi untuk unit ini.' }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Fasilitas</p>
                        <div v-if="(unit.facilities?.length ?? 0) > 0" class="mt-3 flex flex-wrap gap-2">
                            <span v-for="facility in unit.facilities" :key="facility" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ facility }}</span>
                        </div>
                        <p v-else class="mt-2 text-sm text-slate-500">Belum ada fasilitas yang dicatat.</p>
                    </div>
                </div>
            </Card>
        </div>

        <div class="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
            <Card class="p-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-semibold text-slate-950">Penyewa Aktif</h3>
                        <p class="mt-2 text-sm text-slate-600">Penghuni yang sedang menempati unit ini saat ini.</p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-ocean-50 text-ocean-600"><Users class="h-6 w-6" /></div>
                </div>
                <div v-if="unit.current_renter" class="mt-6 rounded-2xl border border-slate-200 px-4 py-4">
                    <p class="font-semibold text-slate-900">{{ unit.current_renter.name ?? '-' }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ unit.current_renter.email ?? '-' }}</p>
                    <p class="mt-2 text-xs text-slate-500">Mulai sewa {{ formatDate(unit.current_renter.start_date) }}</p>
                    <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                        <Link :href="renterRoutes.show.url([property.id, unit.current_renter.id])"><Button variant="outline">Lihat Penyewa</Button></Link>
                        <Link :href="transactionRoutes.create.url(property.id, { query: { renter_id: unit.current_renter.id } })"><Button>Buat Tagihan</Button></Link>
                    </div>
                </div>
                <div v-else class="mt-6 rounded-2xl border border-dashed border-emerald-200 bg-emerald-50 px-5 py-8 text-sm text-emerald-900">Unit ini sedang kosong dan siap ditempati penyewa baru.</div>
            </Card>

            <Card class="p-6">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-semibold text-slate-950">History Penyewa per Unit</h3>
                        <p class="mt-2 text-sm text-slate-600">Riwayat penghuni yang pernah terkait dengan unit ini.</p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-600"><CalendarDays class="h-6 w-6" /></div>
                </div>
                <div v-if="unit.renter_history.length > 0" class="mt-6 space-y-3">
                    <div v-for="history in unit.renter_history" :key="history.id" class="rounded-2xl border border-slate-200 px-4 py-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="font-medium text-slate-900">{{ history.name ?? '-' }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ history.email ?? '-' }}</p>
                                <p class="mt-2 text-xs text-slate-500">{{ formatDate(history.start_date) }} - {{ history.is_active ? 'Sekarang' : formatDate(history.end_date) }}</p>
                            </div>
                            <Badge :variant="history.is_active ? 'success' : 'muted'">{{ history.is_active ? 'Aktif' : 'History' }}</Badge>
                        </div>
                    </div>
                </div>
                <div v-else class="mt-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-5 py-8 text-sm text-slate-600">Belum ada history penyewa untuk unit ini.</div>
            </Card>
        </div>
    </section>
</template>
