<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ImagePlus, LoaderCircle, Upload, X } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Textarea } from '@/components/ui/textarea'
import { Select } from '@/components/ui/select'
import { Label } from '@/components/ui/label'

defineOptions({
    layout: OwnerLayout,
})

interface PropertyTypeOption {
    id: number
    name: string
}

const props = defineProps<{
    propertyTypes: PropertyTypeOption[]
}>()

const coverImagePreview = ref<string | null>(null)
const fileInput = ref<HTMLInputElement | null>(null)
let previewReader: FileReader | null = null

const form = useForm<{
    name: string
    property_type_id: string
    address: string
    city: string
    description: string
    cover_image: File | null
    status: 'active' | 'inactive'
}>({
    name: '',
    property_type_id: '',
    address: '',
    city: '',
    description: '',
    cover_image: null,
    status: 'active',
})

const hasPropertyTypes = computed(() => props.propertyTypes.length > 0)

const updateCoverImage = (event: Event) => {
    const target = event.target as HTMLInputElement
    const file = target.files?.[0] ?? null

    form.cover_image = file

    if (! file) {
        coverImagePreview.value = null
        return
    }

    if (previewReader?.readyState === FileReader.LOADING) {
        previewReader.abort()
    }

    previewReader = new FileReader()
    previewReader.onload = () => {
        coverImagePreview.value = typeof previewReader?.result === 'string' ? previewReader.result : null
    }
    previewReader.readAsDataURL(file)
}

const clearCoverImage = () => {
    form.cover_image = null
    coverImagePreview.value = null

    if (fileInput.value) {
        fileInput.value.value = ''
    }
}

const submit = () => {
    form.post(owner.properties.store.url(), {
        forceFormData: true,
        preserveScroll: true,
    })
}

onBeforeUnmount(() => {
    if (previewReader?.readyState === FileReader.LOADING) {
        previewReader.abort()
    }
})
</script>

<template>
    <Head title="Tambah Property" />

    <section class="space-y-6">
        <div class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">
                Property Baru
            </p>
            <div>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">
                    Tambah Property
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                    Isi informasi dasar property dulu. Detail unit dan operasional lain bisa lo lengkapi setelah property berhasil dibuat.
                </p>
            </div>
        </div>

        <Card class="overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">
                    Informasi Property
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    Semua label dan validasi sudah menyesuaikan kebutuhan operasional Hakone.
                </p>
            </div>

            <form class="space-y-8 px-6 py-6" @submit.prevent="submit">
                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="space-y-2 lg:col-span-2">
                        <Label for="name">Nama Property</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            placeholder="Contoh: Kos Angga Bandung"
                            :disabled="form.processing"
                        />
                        <p v-if="form.errors.name" class="text-sm text-red-600">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="property_type_id">Tipe Property</Label>
                        <Select
                            id="property_type_id"
                            :model-value="form.property_type_id"
                            :disabled="form.processing"
                            @update:model-value="form.property_type_id = $event"
                        >
                            <option value="">
                                Pilih tipe property
                            </option>
                            <option v-for="propertyType in propertyTypes" :key="propertyType.id" :value="propertyType.id">
                                {{ propertyType.name }}
                            </option>
                        </Select>
                        <p v-if="!hasPropertyTypes" class="text-sm text-amber-600">
                            Belum ada tipe property. Lo masih bisa lanjut tanpa memilih tipe.
                        </p>
                        <p v-if="form.errors.property_type_id" class="text-sm text-red-600">
                            {{ form.errors.property_type_id }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="city">Kota</Label>
                        <Input
                            id="city"
                            v-model="form.city"
                            placeholder="Contoh: Bandung"
                            :disabled="form.processing"
                        />
                        <p v-if="form.errors.city" class="text-sm text-red-600">
                            {{ form.errors.city }}
                        </p>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="address">Alamat Lengkap</Label>
                        <Textarea
                            id="address"
                            v-model="form.address"
                            placeholder="Tulis alamat lengkap property di sini"
                            :disabled="form.processing"
                            :rows="5"
                        />
                        <p v-if="form.errors.address" class="text-sm text-red-600">
                            {{ form.errors.address }}
                        </p>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="description">Deskripsi</Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            placeholder="Jelaskan singkat keunggulan atau catatan penting property"
                            :disabled="form.processing"
                            :rows="5"
                        />
                        <p class="text-sm text-slate-500">
                            Opsional. Cocok buat catatan singkat tentang lokasi, fasilitas, atau segmentasi penyewa.
                        </p>
                        <p v-if="form.errors.description" class="text-sm text-red-600">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="status">Status Property</Label>
                        <Select
                            id="status"
                            :model-value="form.status"
                            :disabled="form.processing"
                            @update:model-value="form.status = $event as 'active' | 'inactive'"
                        >
                            <option value="active">
                                Active
                            </option>
                            <option value="inactive">
                                Inactive
                            </option>
                        </Select>
                        <p v-if="form.errors.status" class="text-sm text-red-600">
                            {{ form.errors.status }}
                        </p>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="cover_image">Cover Image</Label>
                        <div class="rounded-3xl border border-dashed border-slate-300 bg-slate-50/80 p-5">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div class="space-y-2">
                                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-ocean-500 shadow-sm">
                                        <ImagePlus class="h-6 w-6" />
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-900">
                                            Upload cover property
                                        </p>
                                        <p class="mt-1 text-sm leading-6 text-slate-500">
                                            Format yang didukung: JPG, PNG, atau WEBP. Maksimal 2 MB.
                                        </p>
                                    </div>
                                </div>

                                <label class="inline-flex cursor-pointer">
                                    <input
                                        ref="fileInput"
                                        type="file"
                                        accept="image/jpeg,image/jpg,image/png,image/webp"
                                        class="hidden"
                                        :disabled="form.processing"
                                        @change="updateCoverImage"
                                    >
                                    <Button type="button" variant="outline" :disabled="form.processing">
                                        <Upload class="mr-2 h-4 w-4" />
                                        Pilih Gambar
                                    </Button>
                                </label>
                            </div>

                            <div v-if="coverImagePreview" class="mt-5 space-y-3">
                                <img :src="coverImagePreview" alt="Preview cover property" class="h-56 w-full rounded-2xl object-cover shadow-sm">
                                <Button type="button" variant="ghost" size="sm" @click="clearCoverImage">
                                    <X class="mr-2 h-4 w-4" />
                                    Hapus Preview
                                </Button>
                            </div>
                        </div>
                        <p v-if="form.errors.cover_image" class="text-sm text-red-600">
                            {{ form.errors.cover_image }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
                    <Link :href="owner.properties.index.url()" class="inline-flex">
                        <Button type="button" variant="outline" class="w-full sm:w-auto">
                            Cancel
                        </Button>
                    </Link>
                    <Button type="submit" :disabled="form.processing" class="w-full sm:w-auto">
                        <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ form.processing ? 'Menyimpan Property...' : 'Simpan Property' }}
                    </Button>
                </div>
            </form>
        </Card>
    </section>
</template>
