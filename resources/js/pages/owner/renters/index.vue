<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { ChevronRight, LogOut, Pencil, Plus, Users } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import renterRoutes from '@/routes/owner/properties/renters'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'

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
    price?: number
    price_formatted?: string
}

interface RenterItem {
    id: number
    start_date?: string | null
    end_date?: string | null
    is_active: boolean
    user: UserItem | null
    unit: UnitItem | null
}

const props = defineProps<{
    property: PropertyItem
    renters: RenterItem[]
}>()

const renterToCheckout = ref<RenterItem | null>(null)

const hasRenters = computed(() => props.renters.length > 0)

const formatDate = (value?: string | null) => {
    if (! value) {
        return '-'
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(new Date(value))
}

const openCheckoutDialog = (renter: RenterItem) => {
    renterToCheckout.value = renter
}

const confirmCheckout = () => {
    if (! renterToCheckout.value) {
        return
    }

    router.post(renterRoutes.checkout.url([props.property.id, renterToCheckout.value.id]), {}, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            renterToCheckout.value = null
        },
    })
}
</script>

<template>
    <Head :title="`Penyewa - ${property.name}`" />

    <section class="space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <Link :href="owner.properties.index.url()" class="transition hover:text-ocean-600">
                Properties
            </Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <Link :href="owner.properties.show.url(property.id)" class="transition hover:text-ocean-600">
                {{ property.name }}
            </Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <span class="font-medium text-slate-900">Renters</span>
        </nav>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">
                    Penghuni Property
                </p>
                <div>
                    <h2 class="text-3xl font-semibold tracking-tight text-slate-950">
                        Penyewa — {{ property.name }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                        Pantau siapa saja yang sedang tinggal di property ini, unit yang ditempati, dan status sewanya secara rapi.
                    </p>
                </div>
            </div>

            <Link :href="renterRoutes.create.url(property.id)" class="inline-flex">
                <Button class="w-full lg:w-auto">
                    <Plus class="mr-2 h-4 w-4" />
                    Tambah Penyewa
                </Button>
            </Link>
        </div>

        <Card v-if="hasRenters" class="overflow-hidden border border-slate-200 shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Nama</TableHead>
                        <TableHead>Email</TableHead>
                        <TableHead>Unit</TableHead>
                        <TableHead>Tanggal Mulai</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead class="text-right">
                            Aksi
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="renter in renters" :key="renter.id">
                        <TableCell>
                            <div>
                                <p class="font-medium text-slate-900">
                                    {{ renter.user?.name ?? '-' }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    ID Penyewa #{{ renter.id }}
                                </p>
                            </div>
                        </TableCell>
                        <TableCell class="text-slate-600">
                            {{ renter.user?.email ?? '-' }}
                        </TableCell>
                        <TableCell class="text-slate-600">
                            {{ renter.unit?.name ?? '-' }}
                        </TableCell>
                        <TableCell class="text-slate-600">
                            {{ formatDate(renter.start_date) }}
                        </TableCell>
                        <TableCell>
                            <Badge :variant="renter.is_active ? 'success' : 'muted'">
                                {{ renter.is_active ? 'Aktif' : 'Sudah Keluar' }}
                            </Badge>
                        </TableCell>
                        <TableCell>
                            <div class="flex flex-wrap justify-end gap-2">
                                <Link :href="renterRoutes.show.url([property.id, renter.id])">
                                    <Button variant="outline" size="sm" class="h-9 px-3 text-xs">
                                        Lihat
                                    </Button>
                                </Link>
                                <Link :href="renterRoutes.edit.url([property.id, renter.id])">
                                    <Button variant="outline" size="sm" class="h-9 px-3 text-xs">
                                        <Pencil class="mr-1.5 h-3.5 w-3.5" />
                                        Edit
                                    </Button>
                                </Link>
                                <Button
                                    v-if="renter.is_active"
                                    size="sm"
                                    class="h-9 bg-amber-500 px-3 text-xs text-white hover:bg-amber-600"
                                    @click="openCheckoutDialog(renter)"
                                >
                                    <LogOut class="mr-1.5 h-3.5 w-3.5" />
                                    Checkout
                                </Button>
                            </div>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>

        <Card v-else class="border border-dashed border-ocean-200 bg-ocean-50/60 px-8 py-14 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-ocean-500 shadow-sm">
                <Users class="h-8 w-8" />
            </div>
            <h3 class="mt-6 text-xl font-semibold text-slate-900">
                Belum ada penyewa di property ini
            </h3>
            <p class="mx-auto mt-3 max-w-lg text-sm leading-6 text-slate-600">
                Tambahkan penyewa pertama untuk mulai menghubungkan akun renter ke unit yang tersedia di {{ property.name }}.
            </p>
            <div class="mt-8 flex justify-center">
                <Link :href="renterRoutes.create.url(property.id)">
                    <Button>
                        <Plus class="mr-2 h-4 w-4" />
                        Tambah Penyewa Pertama
                    </Button>
                </Link>
            </div>
        </Card>
    </section>

    <div
        v-if="renterToCheckout"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 px-6 backdrop-blur-sm"
        @click.self="renterToCheckout = null"
    >
        <Card class="w-full max-w-lg p-6">
            <div class="space-y-3">
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-amber-500">
                    Konfirmasi Checkout
                </p>
                <h3 class="text-2xl font-semibold text-slate-950">
                    Keluarkan {{ renterToCheckout.user?.name ?? 'penyewa ini' }}?
                </h3>
                <p class="text-sm leading-6 text-slate-600">
                    Penyewa {{ renterToCheckout.user?.name ?? '-' }} akan dikeluarkan dari unit {{ renterToCheckout.unit?.name ?? '-' }}.
                    Unit akan kembali tersedia. Lanjutkan?
                </p>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <Button variant="outline" @click="renterToCheckout = null">
                    Batal
                </Button>
                <Button class="bg-amber-500 text-white hover:bg-amber-600" @click="confirmCheckout">
                    Ya, checkout sekarang
                </Button>
            </div>
        </Card>
    </div>
</template>
