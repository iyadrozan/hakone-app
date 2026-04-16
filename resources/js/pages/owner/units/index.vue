<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { ChevronRight, DoorClosed, Home, Layers3, Pencil, Plus, Trash2, UserRound } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({
    layout: OwnerLayout,
})

interface PropertyItem {
    id: number
    name: string
    city?: string | null
}

interface RenterItem {
    id: number
    name?: string | null
}

interface UnitItem {
    id: number
    name: string
    price_formatted: string
    status: 'available' | 'occupied' | 'maintenance'
    floor?: number | null
    facilities?: string[] | null
    renter?: RenterItem | null
}

const props = defineProps<{
    property: PropertyItem
    units: UnitItem[]
}>()

const unitToDelete = ref<UnitItem | null>(null)

const hasUnits = computed(() => props.units.length > 0)

const visibleFacilities = (unit: UnitItem) => unit.facilities?.slice(0, 3) ?? []
const hiddenFacilitiesCount = (unit: UnitItem) => Math.max((unit.facilities?.length ?? 0) - 3, 0)

const statusLabel = (status: UnitItem['status']) => {
    switch (status) {
        case 'available':
            return 'Tersedia'
        case 'occupied':
            return 'Terisi'
        case 'maintenance':
            return 'Perawatan'
    }
}

const statusVariant = (status: UnitItem['status']) => {
    if (status === 'available') {
        return 'success'
    }

    if (status === 'occupied') {
        return 'default'
    }

    return 'secondary'
}

const statusClass = (status: UnitItem['status']) => {
    if (status === 'maintenance') {
        return 'bg-amber-100 text-amber-700'
    }

    return ''
}

const confirmDelete = () => {
    if (! unitToDelete.value) {
        return
    }

    router.delete(owner.properties.units.destroy.url([props.property.id, unitToDelete.value.id]), {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            unitToDelete.value = null
        },
    })
}
</script>

<template>
    <Head :title="`Units - ${property.name}`" />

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
            <span class="font-medium text-slate-900">Units</span>
        </nav>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">
                    Inventaris Unit
                </p>
                <div>
                    <h2 class="text-3xl font-semibold tracking-tight text-slate-950">
                        Units — {{ property.name }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                        Kelola kamar atau ruang yang ada di property ini, lengkap dengan status sewa, harga bulanan, dan fasilitas utama.
                        <span v-if="property.city"> Lokasi: {{ property.city }}.</span>
                    </p>
                </div>
            </div>

            <Link :href="owner.properties.units.create.url(property.id)" class="inline-flex">
                <Button class="w-full lg:w-auto">
                    <Plus class="mr-2 h-4 w-4" />
                    Tambah Unit
                </Button>
            </Link>
        </div>

        <div v-if="hasUnits" class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            <Card
                v-for="unit in units"
                :key="unit.id"
                class="overflow-hidden border border-slate-200 p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="space-y-2">
                        <h3 class="text-xl font-semibold text-slate-950">
                            {{ unit.name }}
                        </h3>
                        <Badge :variant="statusVariant(unit.status)" :class="statusClass(unit.status)">
                            {{ statusLabel(unit.status) }}
                        </Badge>
                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-ocean-50 text-ocean-600">
                        <Home class="h-5 w-5" />
                    </div>
                </div>

                <div class="mt-6 space-y-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                            Harga Sewa
                        </p>
                        <p class="mt-2 text-2xl font-semibold text-slate-950">
                            {{ unit.price_formatted }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-sm text-slate-600">
                        <span v-if="unit.floor" class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 font-medium text-slate-700">
                            <Layers3 class="h-4 w-4 text-slate-500" />
                            Lantai {{ unit.floor }}
                        </span>
                        <span v-if="unit.status === 'occupied' && unit.renter?.name" class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1.5 font-medium text-blue-700">
                            <UserRound class="h-4 w-4" />
                            {{ unit.renter.name }}
                        </span>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                            Fasilitas
                        </p>
                        <div v-if="(unit.facilities?.length ?? 0) > 0" class="flex flex-wrap gap-2">
                            <span
                                v-for="facility in visibleFacilities(unit)"
                                :key="facility"
                                class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700"
                            >
                                {{ facility }}
                            </span>
                            <span
                                v-if="hiddenFacilitiesCount(unit) > 0"
                                class="rounded-full bg-ocean-50 px-3 py-1 text-xs font-medium text-ocean-700"
                            >
                                +{{ hiddenFacilitiesCount(unit) }} lagi
                            </span>
                        </div>
                        <p v-else class="text-sm text-slate-500">
                            Belum ada fasilitas yang dicatat.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex gap-3 border-t border-slate-100 pt-5">
                    <Link :href="owner.properties.units.edit.url([property.id, unit.id])" class="inline-flex flex-1">
                        <Button variant="outline" class="w-full">
                            <Pencil class="mr-2 h-4 w-4" />
                            Edit
                        </Button>
                    </Link>
                    <Button variant="destructive" class="flex-1" @click="unitToDelete = unit">
                        <Trash2 class="mr-2 h-4 w-4" />
                        Hapus
                    </Button>
                </div>
            </Card>
        </div>

        <Card v-else class="border border-dashed border-ocean-200 bg-ocean-50/60 px-8 py-14 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-ocean-500 shadow-sm">
                <DoorClosed class="h-8 w-8" />
            </div>
            <h3 class="mt-6 text-xl font-semibold text-slate-900">
                Belum ada unit di property ini
            </h3>
            <p class="mt-3 mx-auto max-w-lg text-sm leading-6 text-slate-600">
                Tambahkan unit pertama untuk mulai mengelola kamar, harga sewa bulanan, dan status okupansi di {{ property.name }}.
            </p>
            <div class="mt-8 flex justify-center">
                <Link :href="owner.properties.units.create.url(property.id)">
                    <Button>
                        <Plus class="mr-2 h-4 w-4" />
                        Tambah Unit Pertama
                    </Button>
                </Link>
            </div>
        </Card>
    </section>

    <div
        v-if="unitToDelete"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 px-6 backdrop-blur-sm"
        @click.self="unitToDelete = null"
    >
        <Card class="w-full max-w-md p-6">
            <div class="space-y-3">
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-red-500">
                    Konfirmasi Hapus
                </p>
                <h3 class="text-2xl font-semibold text-slate-950">
                    Hapus {{ unitToDelete.name }}?
                </h3>
                <p class="text-sm leading-6 text-slate-600">
                    Unit ini akan dihapus dari {{ property.name }}. Pastikan unit tidak lagi dipakai atau dibutuhkan sebelum lanjut.
                </p>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <Button variant="outline" @click="unitToDelete = null">
                    Batal
                </Button>
                <Button variant="destructive" @click="confirmDelete">
                    Ya, hapus unit
                </Button>
            </div>
        </Card>
    </div>
</template>
