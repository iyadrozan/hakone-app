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

interface PropertyItem {
    id: number
    name: string
    property_type_id: number | null
    address: string
    city: string
    description: string | null
    cover_image: string | null
    status: 'active' | 'inactive'
}

const props = defineProps<{
    property: PropertyItem
    propertyTypes: PropertyTypeOption[]
}>()

const coverImagePreview = ref<string | null>(null)
const fileInput = ref<HTMLInputElement | null>(null)
let previewReader: FileReader | null = null

const form = useForm<{
    _method: 'PUT'
    name: string
    property_type_id: string
    address: string
    city: string
    description: string
    cover_image: File | null
    status: 'active' | 'inactive'
}>({
    _method: 'PUT',
    name: props.property.name,
    property_type_id: props.property.property_type_id ? String(props.property.property_type_id) : '',
    address: props.property.address,
    city: props.property.city,
    description: props.property.description ?? '',
    cover_image: null,
    status: props.property.status,
})

const hasPropertyTypes = computed(() => props.propertyTypes.length > 0)

const existingCoverImageUrl = computed(() => {
    if (! props.property.cover_image) {
        return null
    }

    if (props.property.cover_image.startsWith('http://') || props.property.cover_image.startsWith('https://') || props.property.cover_image.startsWith('/')) {
        return props.property.cover_image
    }

    return `/storage/${props.property.cover_image}`
})

const activeCoverPreview = computed(() => coverImagePreview.value ?? existingCoverImageUrl.value)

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

const clearNewCoverImage = () => {
    form.cover_image = null
    coverImagePreview.value = null

    if (fileInput.value) {
        fileInput.value.value = ''
    }
}

const submit = () => {
    form.post(owner.properties.update.url(props.property.id), {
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
    <Head :title="`Edit Property: ${property.name}`" />

    <section class="space-y-6">
        <div class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">
                Update Property
            </p>
            <div>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">
                    Edit Property: {{ property.name }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                    Perbarui informasi property tanpa mengubah asset lama kalau lo tidak upload cover image baru.
                </p>
            </div>
        </div>

        <Card class="overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">
                    Informasi Property
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    Semua perubahan akan disimpan ke property yang sedang lo edit sekarang.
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
                            Belum ada tipe property. Lo masih bisa simpan tanpa memilih tipe.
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
                            Opsional. Lo bisa pakai bagian ini buat update positioning, fasilitas, atau catatan operasional property.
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
                                            Update cover property
                                        </p>
                                        <p class="mt-1 text-sm leading-6 text-slate-500">
                                            Kalau lo tidak upload gambar baru, cover image lama akan tetap dipakai.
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
                                        Pilih Gambar Baru
                                    </Button>
                                </label>
                            </div>

                            <div v-if="activeCoverPreview" class="mt-5 space-y-3">
                                <img :src="activeCoverPreview" alt="Preview cover property" class="h-56 w-full rounded-2xl object-cover shadow-sm">
                                <div class="flex flex-wrap gap-2">
                                    <Button v-if="coverImagePreview" type="button" variant="ghost" size="sm" @click="clearNewCoverImage">
                                        <X class="mr-2 h-4 w-4" />
                                        Batal Gambar Baru
                                    </Button>
                                    <p v-else class="text-sm text-slate-500">
                                        Ini cover image yang sedang aktif untuk property ini.
                                    </p>
                                </div>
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
                        {{ form.processing ? 'Menyimpan Perubahan...' : 'Update Property' }}
                    </Button>
                </div>
            </form>
        </Card>
    </section>
</template>
