<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ChevronRight, LoaderCircle, Plus, Trash2 } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Textarea } from '@/components/ui/textarea'

defineOptions({ layout: OwnerLayout })

interface PropertyItem { id: number; name: string }
interface UnitItem {
    id: number
    name: string
    type?: string | null
    price: number
    status: 'available' | 'occupied' | 'maintenance'
    floor?: number | null
    description?: string | null
    facilities?: string[] | null
    photo_url?: string | null
}

const props = defineProps<{ property: PropertyItem; unit: UnitItem }>()
const statusOptions = [
    { value: 'available', label: 'Tersedia' },
    { value: 'occupied', label: 'Terisi' },
    { value: 'maintenance', label: 'Perawatan' },
] as const
const newFacility = ref('')
const photoPreview = ref<string | null>(null)
const photoInputKey = ref(0)
const existingPhoto = computed(() => props.unit.photo_url ?? null)

const form = useForm<{
    _method: 'PUT'
    name: string
    type: string
    price: string
    status: 'available' | 'occupied' | 'maintenance'
    floor: string
    description: string
    facilities: string[]
    photo: File | null
}>({
    _method: 'PUT',
    name: props.unit.name,
    type: props.unit.type ?? '',
    price: String(props.unit.price),
    status: props.unit.status,
    floor: props.unit.floor ? String(props.unit.floor) : '',
    description: props.unit.description ?? '',
    facilities: props.unit.facilities ?? [],
    photo: null,
})

const formattedPrice = computed(() => (form.price ? `Rp ${Number(form.price).toLocaleString('id-ID')}` : 'Rp 0'))
const displayPhoto = computed(() => photoPreview.value ?? existingPhoto.value)
const updatePrice = (value: string) => { form.price = value.replace(/\D/g, '') }
const facilityError = (index: number) => {
    const error = form.errors[`facilities.${index}` as keyof typeof form.errors]
    return typeof error === 'string' ? error : null
}
const addFacility = () => {
    const facility = newFacility.value.trim()
    if (!facility) return
    form.facilities.push(facility)
    newFacility.value = ''
}
const removeFacility = (index: number) => { form.facilities.splice(index, 1) }
const onPhotoChange = (event: Event) => {
    const input = event.target as HTMLInputElement
    const file = input.files?.[0] ?? null
    form.photo = file
    if (!file) { photoPreview.value = null; return }
    const reader = new FileReader()
    reader.onload = () => { photoPreview.value = typeof reader.result === 'string' ? reader.result : null }
    reader.readAsDataURL(file)
}
const clearPhotoSelection = () => {
    form.photo = null
    photoPreview.value = null
    photoInputKey.value += 1
}
const submit = () => {
    form.transform((data) => ({
        ...data,
        price: data.price ? Number(data.price) : '',
        floor: data.floor ? Number(data.floor) : null,
        facilities: data.facilities.filter((facility) => facility.trim().length > 0),
    })).post(owner.properties.units.update.url([props.property.id, props.unit.id]), { preserveScroll: true, forceFormData: true })
}
</script>

<template>
    <Head :title="`Edit Unit - ${unit.name}`" />

    <section class="space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <Link :href="owner.properties.index.url()" class="transition hover:text-ocean-600">Properties</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <Link :href="owner.properties.show.url(property.id)" class="transition hover:text-ocean-600">{{ property.name }}</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <Link :href="owner.properties.units.index.url(property.id)" class="transition hover:text-ocean-600">Units</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <span class="font-medium text-slate-900">Edit Unit</span>
        </nav>

        <div class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Update Unit</p>
            <div>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Edit {{ unit.name }}</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Perbarui tipe unit, harga, foto, dan detail operasional lainnya tanpa membuat data baru.</p>
            </div>
        </div>

        <Card class="overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">Informasi Unit</h3>
                <p class="mt-1 text-sm text-slate-500">Pastikan data unit tetap akurat sesuai kondisi lapangan.</p>
            </div>

            <form class="space-y-8 px-6 py-6" @submit.prevent="submit">
                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="space-y-2 lg:col-span-2">
                        <Label for="name">Nama Unit</Label>
                        <Input id="name" v-model="form.name" placeholder="Contoh: Unit A1 atau Kamar 101" :disabled="form.processing" />
                        <p v-if="form.errors.name" class="text-sm text-red-600">{{ form.errors.name }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="type">Tipe Unit</Label>
                        <Input id="type" v-model="form.type" placeholder="Contoh: Kamar Standar, Studio, Deluxe" :disabled="form.processing" />
                        <p v-if="form.errors.type" class="text-sm text-red-600">{{ form.errors.type }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="floor">Lantai</Label>
                        <Input id="floor" v-model="form.floor" type="number" min="1" max="99" placeholder="Contoh: 2" :disabled="form.processing" />
                        <p v-if="form.errors.floor" class="text-sm text-red-600">{{ form.errors.floor }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="price">Harga Sewa per Bulan</Label>
                        <Input id="price" :model-value="form.price" type="text" inputmode="numeric" placeholder="Contoh: 1500000" :disabled="form.processing" @update:model-value="updatePrice" />
                        <p class="text-sm text-slate-500">{{ formattedPrice }}</p>
                        <p v-if="form.errors.price" class="text-sm text-red-600">{{ form.errors.price }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="status">Status Unit</Label>
                        <Select id="status" :model-value="form.status" :disabled="form.processing" @update:model-value="form.status = $event as 'available' | 'occupied' | 'maintenance'">
                            <option v-for="status in statusOptions" :key="status.value" :value="status.value">{{ status.label }}</option>
                        </Select>
                        <p v-if="form.errors.status" class="text-sm text-red-600">{{ form.errors.status }}</p>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="photo">Foto Unit</Label>
                        <Input :key="photoInputKey" id="photo" type="file" accept="image/*" :disabled="form.processing" @change="onPhotoChange" />
                        <p v-if="form.errors.photo" class="text-sm text-red-600">{{ form.errors.photo }}</p>
                        <div v-if="displayPhoto" class="mt-3 flex items-start gap-4 rounded-2xl border border-slate-200 p-4">
                            <img :src="displayPhoto" alt="Preview foto unit" class="h-28 w-40 rounded-xl object-cover" />
                            <Button type="button" variant="outline" @click="clearPhotoSelection">Batalkan Foto Baru</Button>
                        </div>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="description">Deskripsi</Label>
                        <Textarea id="description" v-model="form.description" placeholder="Tulis catatan singkat tentang unit ini" :disabled="form.processing" :rows="5" />
                        <p v-if="form.errors.description" class="text-sm text-red-600">{{ form.errors.description }}</p>
                    </div>

                    <div class="space-y-3 lg:col-span-2">
                        <div class="space-y-2">
                            <Label for="facility-input">Fasilitas</Label>
                            <div class="flex flex-col gap-3 sm:flex-row">
                                <Input id="facility-input" v-model="newFacility" placeholder="Contoh: AC, WiFi, Kamar mandi dalam" :disabled="form.processing" @keydown.enter.prevent="addFacility" />
                                <Button type="button" class="sm:w-auto" :disabled="form.processing" @click="addFacility"><Plus class="mr-2 h-4 w-4" />Tambah Fasilitas</Button>
                            </div>
                            <p v-if="form.errors.facilities" class="text-sm text-red-600">{{ form.errors.facilities }}</p>
                        </div>

                        <div v-if="form.facilities.length > 0" class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <div v-for="(facility, index) in form.facilities" :key="`${facility}-${index}`" class="flex flex-col gap-3 rounded-2xl bg-white p-3 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-medium text-slate-900">{{ facility }}</p>
                                    <p v-if="facilityError(index)" class="mt-1 text-sm text-red-600">{{ facilityError(index) }}</p>
                                </div>
                                <Button type="button" variant="ghost" class="text-red-600 hover:bg-red-50 hover:text-red-700" @click="removeFacility(index)"><Trash2 class="mr-2 h-4 w-4" />Hapus</Button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
                    <Link :href="owner.properties.units.show.url([property.id, unit.id])" class="inline-flex"><Button type="button" variant="outline" class="w-full sm:w-auto">Batal</Button></Link>
                    <Button type="submit" :disabled="form.processing" class="w-full sm:w-auto"><LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />{{ form.processing ? 'Menyimpan Perubahan...' : 'Simpan Perubahan' }}</Button>
                </div>
            </form>
        </Card>
    </section>
</template>
