<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ChevronRight, Eye, EyeOff, Info, LoaderCircle, Plus, Trash2, Users } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import renters from '@/routes/owner/properties/renters'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Textarea } from '@/components/ui/textarea'

defineOptions({
    layout: OwnerLayout,
})

interface PropertyItem {
    id: number
    name: string
}

interface UnitItem {
    id: number
    name: string
    price: number
    price_formatted: string
    floor?: number | null
}

const props = defineProps<{
    property: PropertyItem
    availableUnits: UnitItem[]
}>()

const showPassword = ref(false)
const showPasswordConfirmation = ref(false)
const showEmergencySection = ref(false)

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    phone: '',
    unit_id: '',
    id_card_number: '',
    start_date: '',
    emergency_contact_name: '',
    emergency_contact_phone: '',
    notes: '',
})

const selectedUnit = computed(() => props.availableUnits.find((unit) => unit.id === Number(form.unit_id)) ?? null)
const canSubmit = computed(() => props.availableUnits.length > 0)

const submit = () => {
    form.post(renters.store.url(props.property.id), {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head :title="`Tambah Penyewa - ${property.name}`" />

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
            <Link :href="renters.index.url(property.id)" class="transition hover:text-ocean-600">
                Renters
            </Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <span class="font-medium text-slate-900">Tambah Penyewa</span>
        </nav>

        <div class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">
                Renter Baru
            </p>
            <div>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-950">
                    Tambah Penyewa untuk {{ property.name }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                    Buat akun renter baru, hubungkan ke unit yang masih tersedia, lalu catat informasi sewanya dalam satu alur yang rapi.
                </p>
            </div>
        </div>

        <Card class="border border-ocean-200 bg-ocean-50/70 p-5">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 flex h-10 w-10 items-center justify-center rounded-2xl bg-white text-ocean-600 shadow-sm">
                    <Info class="h-5 w-5" />
                </div>
                <div class="space-y-1">
                    <p class="font-semibold text-slate-900">
                        Sistem akan otomatis membuat akun untuk penyewa ini.
                    </p>
                    <p class="text-sm leading-6 text-slate-600">
                        Informasikan email dan password kepada penyewa setelah berhasil ditambahkan.
                    </p>
                </div>
            </div>
        </Card>

        <Card v-if="canSubmit" class="overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h3 class="text-lg font-semibold text-slate-900">
                    Informasi Penyewa
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    Semua data di bawah ini akan langsung dikaitkan ke property {{ property.name }}.
                </p>
            </div>

            <form class="space-y-8 px-6 py-6" @submit.prevent="submit">
                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="space-y-2 lg:col-span-2">
                        <Label for="name">Nama Lengkap</Label>
                        <Input id="name" v-model="form.name" placeholder="Contoh: Shayna Putri" :disabled="form.processing" />
                        <p v-if="form.errors.name" class="text-sm text-red-600">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="email">Email</Label>
                        <Input id="email" v-model="form.email" type="email" placeholder="nama@hakone.id" :disabled="form.processing" />
                        <p class="text-sm text-slate-500">
                            Email ini akan dipakai penyewa untuk login.
                        </p>
                        <p v-if="form.errors.email" class="text-sm text-red-600">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="phone">Nomor Telepon</Label>
                        <Input id="phone" v-model="form.phone" placeholder="08xxxxxxxxxx" :disabled="form.processing" />
                        <p v-if="form.errors.phone" class="text-sm text-red-600">
                            {{ form.errors.phone }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="password">Password</Label>
                        <div class="relative">
                            <Input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                placeholder="Minimal 8 karakter"
                                :disabled="form.processing"
                                class="pr-12"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-slate-600"
                                @click="showPassword = !showPassword"
                            >
                                <EyeOff v-if="showPassword" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="text-sm text-red-600">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="password_confirmation">Konfirmasi Password</Label>
                        <div class="relative">
                            <Input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showPasswordConfirmation ? 'text' : 'password'"
                                placeholder="Ulangi password"
                                :disabled="form.processing"
                                class="pr-12"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-slate-600"
                                @click="showPasswordConfirmation = !showPasswordConfirmation"
                            >
                                <EyeOff v-if="showPasswordConfirmation" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.password_confirmation" class="text-sm text-red-600">
                            {{ form.errors.password_confirmation }}
                        </p>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="unit_id">Pilih Unit</Label>
                        <Select id="unit_id" v-model="form.unit_id" :disabled="form.processing">
                            <option value="">
                                Pilih unit yang tersedia
                            </option>
                            <option v-for="unit in availableUnits" :key="unit.id" :value="String(unit.id)">
                                {{ unit.name }} - {{ unit.price_formatted }}<span v-if="unit.floor"> (Lantai {{ unit.floor }})</span>
                            </option>
                        </Select>
                        <p v-if="selectedUnit" class="text-sm text-slate-500">
                            Unit terpilih: {{ selectedUnit.name }} • {{ selectedUnit.price_formatted }}
                        </p>
                        <p v-if="form.errors.unit_id" class="text-sm text-red-600">
                            {{ form.errors.unit_id }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="id_card_number">Nomor KTP</Label>
                        <Input id="id_card_number" v-model="form.id_card_number" placeholder="Opsional" :disabled="form.processing" />
                        <p v-if="form.errors.id_card_number" class="text-sm text-red-600">
                            {{ form.errors.id_card_number }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Label for="start_date">Tanggal Mulai Sewa</Label>
                        <Input id="start_date" v-model="form.start_date" type="date" :disabled="form.processing" />
                        <p v-if="form.errors.start_date" class="text-sm text-red-600">
                            {{ form.errors.start_date }}
                        </p>
                    </div>

                    <div class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 lg:col-span-2">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="font-medium text-slate-900">
                                    Kontak Darurat
                                </p>
                                <p class="text-sm text-slate-500">
                                    Opsional. Isi kalau lo punya data kontak yang bisa dihubungi saat darurat.
                                </p>
                            </div>
                            <Button type="button" variant="outline" class="shrink-0" @click="showEmergencySection = !showEmergencySection">
                                {{ showEmergencySection ? 'Sembunyikan' : 'Isi Sekarang' }}
                            </Button>
                        </div>

                        <div v-if="showEmergencySection" class="grid gap-4 lg:grid-cols-2">
                            <div class="space-y-2">
                                <Label for="emergency_contact_name">Nama Kontak Darurat</Label>
                                <Input
                                    id="emergency_contact_name"
                                    v-model="form.emergency_contact_name"
                                    placeholder="Contoh: Ibu Shayna"
                                    :disabled="form.processing"
                                />
                                <p v-if="form.errors.emergency_contact_name" class="text-sm text-red-600">
                                    {{ form.errors.emergency_contact_name }}
                                </p>
                            </div>

                            <div class="space-y-2">
                                <Label for="emergency_contact_phone">Nomor Kontak Darurat</Label>
                                <Input
                                    id="emergency_contact_phone"
                                    v-model="form.emergency_contact_phone"
                                    placeholder="08xxxxxxxxxx"
                                    :disabled="form.processing"
                                />
                                <p v-if="form.errors.emergency_contact_phone" class="text-sm text-red-600">
                                    {{ form.errors.emergency_contact_phone }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="notes">Catatan</Label>
                        <Textarea
                            id="notes"
                            v-model="form.notes"
                            placeholder="Tambahkan catatan internal untuk owner jika diperlukan"
                            :disabled="form.processing"
                            :rows="5"
                        />
                        <p v-if="form.errors.notes" class="text-sm text-red-600">
                            {{ form.errors.notes }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
                    <Link :href="renters.index.url(property.id)" class="inline-flex">
                        <Button type="button" variant="outline" class="w-full sm:w-auto">
                            Batal
                        </Button>
                    </Link>
                    <Button type="submit" :disabled="form.processing || !canSubmit" class="w-full sm:w-auto">
                        <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ form.processing ? 'Menyimpan Penyewa...' : 'Simpan Penyewa' }}
                    </Button>
                </div>
            </form>
        </Card>

        <Card v-else class="border border-dashed border-ocean-200 bg-ocean-50/60 px-8 py-14 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-ocean-500 shadow-sm">
                <Users class="h-8 w-8" />
            </div>
            <h3 class="mt-6 text-xl font-semibold text-slate-900">
                Belum ada unit yang tersedia
            </h3>
            <p class="mx-auto mt-3 max-w-lg text-sm leading-6 text-slate-600">
                Tambahkan unit baru atau checkout penyewa aktif lebih dulu supaya ada unit tersedia untuk ditempati penyewa baru.
            </p>
            <div class="mt-8 flex justify-center">
                <Link :href="owner.properties.units.create.url(property.id)">
                    <Button>
                        <Plus class="mr-2 h-4 w-4" />
                        Tambah Unit
                    </Button>
                </Link>
            </div>
        </Card>
    </section>
</template>
