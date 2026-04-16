<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Eye, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'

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
    city: string
    status: 'active' | 'inactive'
    units_count?: number | null
    units?: Array<unknown>
    property_type?: PropertyTypeOption | null
    propertyType?: PropertyTypeOption | null
}

interface PaginationLink {
    url: string | null
    label: string
    active: boolean
}

interface PaginationMeta {
    current_page: number
    last_page: number
    total: number
}

interface PaginatedProperties {
    data: PropertyItem[]
    links: PaginationLink[]
    meta: PaginationMeta
}

const props = defineProps<{
    properties: PaginatedProperties
    filters: {
        search: string | null
    }
}>()

const search = ref(props.filters.search ?? '')
const propertyToDelete = ref<PropertyItem | null>(null)
let searchDebounce: ReturnType<typeof setTimeout> | null = null

watch(
    () => props.filters.search,
    (value) => {
        search.value = value ?? ''
    },
)

watch(search, (value) => {
    if (searchDebounce) {
        clearTimeout(searchDebounce)
    }

    searchDebounce = setTimeout(() => {
        router.get(
            owner.properties.index.url({
                query: {
                    search: value || undefined,
                },
            }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        )
    }, 300)
})

onBeforeUnmount(() => {
    if (searchDebounce) {
        clearTimeout(searchDebounce)
    }
})

const hasProperties = computed(() => props.properties.data.length > 0)

const paginationSummary = computed(() => {
    const { current_page, last_page, total } = props.properties.meta

    return `Halaman ${current_page} dari ${last_page} · ${total} property`
})

const confirmDelete = () => {
    if (! propertyToDelete.value) {
        return
    }

    router.delete(owner.properties.destroy.url(propertyToDelete.value.id), {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            propertyToDelete.value = null
        },
    })
}

const propertyTypeName = (property: PropertyItem) => {
    return property.propertyType?.name ?? property.property_type?.name ?? 'Belum dipilih'
}

const unitCount = (property: PropertyItem) => {
    if (typeof property.units_count === 'number') {
        return property.units_count
    }

    if (Array.isArray(property.units)) {
        return property.units.length
    }

    return 0
}

const paginationLabel = (label: string) => {
    return label
        .replace('&laquo; Previous', 'Sebelumnya')
        .replace('Next &raquo;', 'Berikutnya')
}
</script>

<template>
    <Head title="Properties Saya" />

    <section class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="space-y-2">
                <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">
                    Portofolio Properti
                </p>
                <div>
                    <h2 class="text-3xl font-semibold tracking-tight text-slate-950">
                        Properties Saya
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                        Kelola semua properti milik lo, pantau statusnya, dan masuk ke detail unit atau operasional dari satu tempat.
                    </p>
                </div>
            </div>

            <Link :href="owner.properties.create.url()" class="inline-flex">
                <Button class="w-full lg:w-auto">
                    <Plus class="mr-2 h-4 w-4" />
                    Tambah Property
                </Button>
            </Link>
        </div>

        <Card class="overflow-hidden">
            <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">
                        Daftar Property
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ paginationSummary }}
                    </p>
                </div>

                <div class="relative w-full lg:max-w-sm">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama property atau kota..."
                        class="h-11 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-ocean-400 focus:ring-4 focus:ring-ocean-100"
                    >
                </div>
            </div>

            <div v-if="hasProperties">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nama</TableHead>
                            <TableHead>Kota</TableHead>
                            <TableHead>Tipe</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-center">Jumlah Unit</TableHead>
                            <TableHead class="text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="property in properties.data" :key="property.id">
                            <TableCell>
                                <div class="space-y-1">
                                    <p class="font-semibold text-slate-900">
                                        {{ property.name }}
                                    </p>
                                    <p class="text-xs uppercase tracking-[0.2em] text-slate-400">
                                        /{{ property.slug }}
                                    </p>
                                </div>
                            </TableCell>
                            <TableCell>
                                {{ property.city }}
                            </TableCell>
                            <TableCell>
                                {{ propertyTypeName(property) }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="property.status === 'active' ? 'success' : 'muted'">
                                    {{ property.status === 'active' ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-center font-medium text-slate-900">
                                {{ unitCount(property) }}
                            </TableCell>
                            <TableCell>
                                <div class="flex justify-end gap-2">
                                    <Link :href="owner.properties.show.url(property.id)">
                                        <Button variant="outline" size="sm">
                                            <Eye class="mr-2 h-4 w-4" />
                                            Lihat
                                        </Button>
                                    </Link>
                                    <Link :href="owner.properties.edit.url(property.id)">
                                        <Button variant="secondary" size="sm">
                                            <Pencil class="mr-2 h-4 w-4" />
                                            Edit
                                        </Button>
                                    </Link>
                                    <Button variant="destructive" size="sm" @click="propertyToDelete = property">
                                        <Trash2 class="mr-2 h-4 w-4" />
                                        Hapus
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>

                <div class="flex flex-col gap-4 border-t border-slate-200 px-6 py-5 lg:flex-row lg:items-center lg:justify-between">
                    <p class="text-sm text-slate-500">
                        {{ paginationSummary }}
                    </p>

                    <div class="flex flex-wrap justify-end gap-2">
                        <template v-for="link in properties.links" :key="`${link.label}-${link.url}`">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="inline-flex"
                                preserve-scroll
                                preserve-state
                            >
                                <Button :variant="link.active ? 'default' : 'outline'" size="sm">
                                    {{ paginationLabel(link.label) }}
                                </Button>
                            </Link>
                            <Button v-else variant="outline" size="sm" disabled>
                                {{ paginationLabel(link.label) }}
                            </Button>
                        </template>
                    </div>
                </div>
            </div>

            <div v-else class="px-6 py-16">
                <div class="mx-auto max-w-lg rounded-3xl border border-dashed border-ocean-200 bg-ocean-50/60 px-8 py-12 text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-ocean-500 shadow-sm">
                        <Search class="h-7 w-7" />
                    </div>
                    <h3 class="mt-6 text-xl font-semibold text-slate-900">
                        Belum ada property yang tampil
                    </h3>
                    <p class="mt-3 text-sm leading-6 text-slate-600">
                        Mulai tambahkan property pertama lo atau ubah kata kunci pencarian kalau data yang dicari belum muncul.
                    </p>
                    <div class="mt-8 flex justify-center">
                        <Link :href="owner.properties.create.url()">
                            <Button>
                                <Plus class="mr-2 h-4 w-4" />
                                Tambah Property Pertama
                            </Button>
                        </Link>
                    </div>
                </div>
            </div>
        </Card>
    </section>

    <div
        v-if="propertyToDelete"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 px-6 backdrop-blur-sm"
        @click.self="propertyToDelete = null"
    >
        <Card class="w-full max-w-md p-6">
            <div class="space-y-3">
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-red-500">
                    Konfirmasi Hapus
                </p>
                <h3 class="text-2xl font-semibold text-slate-950">
                    Hapus {{ propertyToDelete.name }}?
                </h3>
                <p class="text-sm leading-6 text-slate-600">
                    Tindakan ini akan menghapus property dari daftar. Pastikan lo memang yakin sebelum lanjut.
                </p>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <Button variant="outline" @click="propertyToDelete = null">
                    Batal
                </Button>
                <Button variant="destructive" @click="confirmDelete">
                    Ya, hapus property
                </Button>
            </div>
        </Card>
    </div>
</template>
