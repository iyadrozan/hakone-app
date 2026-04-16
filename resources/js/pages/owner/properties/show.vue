<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft, Building2, DoorClosed, MapPinned, Pencil, ReceiptText, UserRound, Users } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import transactions from '@/routes/owner/properties/transactions'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'

defineOptions({
    layout: OwnerLayout,
})

interface PropertyTypeOption {
    id: number
    name: string
}

interface PropertyItem {
    id: number
    name: string
    slug: string
    address: string
    city: string
    description: string | null
    cover_image: string | null
    status: 'active' | 'inactive'
    propertyType?: PropertyTypeOption | null
    property_type?: PropertyTypeOption | null
}

const props = defineProps<{
    property: PropertyItem
}>()

const propertyTypeName = computed(() => {
    return props.property.propertyType?.name ?? props.property.property_type?.name ?? 'Belum dipilih'
})

const coverImageUrl = computed(() => {
    if (! props.property.cover_image) {
        return null
    }

    if (props.property.cover_image.startsWith('http://') || props.property.cover_image.startsWith('https://') || props.property.cover_image.startsWith('/')) {
        return props.property.cover_image
    }

    return `/storage/${props.property.cover_image}`
})
</script>

<template>
    <Head :title="`Detail Property: ${property.name}`" />

    <section class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-3">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">
                    Detail Property
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-3xl font-semibold tracking-tight text-slate-950">
                        {{ property.name }}
                    </h2>
                    <Badge :variant="property.status === 'active' ? 'success' : 'muted'">
                        {{ property.status === 'active' ? 'Active' : 'Inactive' }}
                    </Badge>
                </div>
                <p class="text-sm uppercase tracking-[0.22em] text-slate-400">
                    /{{ property.slug }}
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:justify-end">
                <Link :href="owner.properties.index.url()" class="inline-flex">
                    <Button variant="outline" class="w-full sm:w-auto">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Kembali
                    </Button>
                </Link>
                <Link :href="owner.properties.units.index.url(property.id)" class="inline-flex">
                    <Button variant="secondary" class="w-full sm:w-auto">
                        <DoorClosed class="mr-2 h-4 w-4" />
                        Kelola Units
                    </Button>
                </Link>
                <Link :href="owner.properties.renters.index.url(property.id)" class="inline-flex">
                    <Button variant="secondary" class="w-full sm:w-auto">
                        <UserRound class="mr-2 h-4 w-4" />
                        Kelola Penyewa
                    </Button>
                </Link>
                <Link :href="transactions.index.url(property.id)" class="inline-flex">
                    <Button variant="secondary" class="w-full sm:w-auto">
                        <ReceiptText class="mr-2 h-4 w-4" />
                        Kelola Tagihan
                    </Button>
                </Link>
                <Link :href="owner.properties.edit.url(property.id)" class="inline-flex">
                    <Button class="w-full sm:w-auto">
                        <Pencil class="mr-2 h-4 w-4" />
                        Edit
                    </Button>
                </Link>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
            <Card class="p-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <div class="space-y-6 md:col-span-2">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                                Nama Property
                            </p>
                            <p class="mt-2 text-xl font-semibold text-slate-950">
                                {{ property.name }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                            Tipe Property
                        </p>
                        <p class="mt-2 text-base font-medium text-slate-900">
                            {{ propertyTypeName }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                            Kota
                        </p>
                        <p class="mt-2 text-base font-medium text-slate-900">
                            {{ property.city }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                            Alamat
                        </p>
                        <p class="mt-2 text-sm leading-7 text-slate-700">
                            {{ property.address }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                            Deskripsi
                        </p>
                        <p class="mt-2 text-sm leading-7 text-slate-700">
                            {{ property.description || 'Belum ada deskripsi untuk property ini.' }}
                        </p>
                    </div>
                </div>
            </Card>

            <Card class="overflow-hidden">
                <div v-if="coverImageUrl" class="h-full">
                    <img :src="coverImageUrl" :alt="`Cover ${property.name}`" class="h-full min-h-[320px] w-full object-cover">
                </div>
                <div v-else class="flex min-h-[320px] flex-col items-center justify-center bg-slate-100 px-8 py-10 text-center">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-ocean-500 shadow-sm">
                        <MapPinned class="h-8 w-8" />
                    </div>
                    <h3 class="mt-5 text-lg font-semibold text-slate-900">
                        Belum ada cover image
                    </h3>
                    <p class="mt-2 max-w-xs text-sm leading-6 text-slate-500">
                        Upload foto cover saat edit property supaya halaman detail terlihat lebih informatif.
                    </p>
                </div>
            </Card>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <Card class="p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                            Jumlah Unit
                        </p>
                        <p class="mt-3 text-3xl font-semibold text-slate-950">
                            -
                        </p>
                        <p class="mt-2 text-sm text-slate-500">
                            Placeholder untuk jumlah unit aktif di property ini.
                        </p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-ocean-50 text-ocean-600">
                        <Building2 class="h-6 w-6" />
                    </div>
                </div>
            </Card>

            <Card class="p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                            Jumlah Renter
                        </p>
                        <p class="mt-3 text-3xl font-semibold text-slate-950">
                            -
                        </p>
                        <p class="mt-2 text-sm text-slate-500">
                            Placeholder untuk jumlah renter aktif yang terkait dengan property ini.
                        </p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-600">
                        <Users class="h-6 w-6" />
                    </div>
                </div>
            </Card>
        </div>
    </section>
</template>
