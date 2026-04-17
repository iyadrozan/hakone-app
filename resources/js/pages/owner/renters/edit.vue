<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ChevronRight, LoaderCircle } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import renterRoutes from '@/routes/owner/properties/renters'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Textarea } from '@/components/ui/textarea'

defineOptions({ layout: OwnerLayout })

interface PropertyItem { id: number; name: string }
interface RenterItem {
    id: number
    id_card_number?: string | null
    emergency_contact_name?: string | null
    emergency_contact_phone?: string | null
    start_date?: string | null
    end_date?: string | null
    is_active: boolean
    notes?: string | null
    user?: { name?: string | null; phone?: string | null } | null
}

const props = defineProps<{ property: PropertyItem; renter: RenterItem }>()

const form = useForm({
    _method: 'PUT',
    name: props.renter.user?.name ?? '',
    phone: props.renter.user?.phone ?? '',
    id_card_number: props.renter.id_card_number ?? '',
    emergency_contact_name: props.renter.emergency_contact_name ?? '',
    emergency_contact_phone: props.renter.emergency_contact_phone ?? '',
    start_date: props.renter.start_date ?? '',
    end_date: props.renter.end_date ?? '',
    notes: props.renter.notes ?? '',
    is_active: props.renter.is_active ? '1' : '0',
})

const submit = () => {
    form.post(renterRoutes.update.url([props.property.id, props.renter.id]), {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head :title="`Edit Penyewa - ${renter.user?.name ?? 'Penyewa'}`" />

    <section class="space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <Link :href="owner.properties.index.url()" class="transition hover:text-ocean-600">Properties</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <Link :href="owner.properties.show.url(property.id)" class="transition hover:text-ocean-600">{{ property.name }}</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <Link :href="renterRoutes.index.url(property.id)" class="transition hover:text-ocean-600">Renters</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <span class="font-medium text-slate-900">Edit Penyewa</span>
        </nav>

        <div class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Update Penyewa</p>
            <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Edit {{ renter.user?.name ?? 'Penyewa' }}</h2>
        </div>

        <Card class="p-6">
            <form class="space-y-6" @submit.prevent="submit">
                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="space-y-2 lg:col-span-2">
                        <Label for="name">Nama Lengkap</Label>
                        <Input id="name" v-model="form.name" :disabled="form.processing" />
                        <p v-if="form.errors.name" class="text-sm text-red-600">{{ form.errors.name }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="phone">Nomor Telepon</Label>
                        <Input id="phone" v-model="form.phone" :disabled="form.processing" />
                        <p v-if="form.errors.phone" class="text-sm text-red-600">{{ form.errors.phone }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="id_card_number">Nomor KTP</Label>
                        <Input id="id_card_number" v-model="form.id_card_number" :disabled="form.processing" />
                        <p v-if="form.errors.id_card_number" class="text-sm text-red-600">{{ form.errors.id_card_number }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="start_date">Tanggal Mulai Sewa</Label>
                        <Input id="start_date" v-model="form.start_date" type="date" :disabled="form.processing" />
                        <p v-if="form.errors.start_date" class="text-sm text-red-600">{{ form.errors.start_date }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="end_date">Tanggal Selesai</Label>
                        <Input id="end_date" v-model="form.end_date" type="date" :disabled="form.processing" />
                        <p v-if="form.errors.end_date" class="text-sm text-red-600">{{ form.errors.end_date }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="emergency_contact_name">Nama Kontak Darurat</Label>
                        <Input id="emergency_contact_name" v-model="form.emergency_contact_name" :disabled="form.processing" />
                        <p v-if="form.errors.emergency_contact_name" class="text-sm text-red-600">{{ form.errors.emergency_contact_name }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="emergency_contact_phone">Nomor Kontak Darurat</Label>
                        <Input id="emergency_contact_phone" v-model="form.emergency_contact_phone" :disabled="form.processing" />
                        <p v-if="form.errors.emergency_contact_phone" class="text-sm text-red-600">{{ form.errors.emergency_contact_phone }}</p>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="is_active">Status Penyewa</Label>
                        <Select id="is_active" v-model="form.is_active" :disabled="form.processing">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </Select>
                        <p v-if="form.errors.is_active" class="text-sm text-red-600">{{ form.errors.is_active }}</p>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="notes">Catatan</Label>
                        <Textarea id="notes" v-model="form.notes" :rows="5" :disabled="form.processing" />
                        <p v-if="form.errors.notes" class="text-sm text-red-600">{{ form.errors.notes }}</p>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
                    <Link :href="renterRoutes.show.url([property.id, renter.id])"><Button type="button" variant="outline">Batal</Button></Link>
                    <Button type="submit" :disabled="form.processing"><LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />{{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</Button>
                </div>
            </form>
        </Card>
    </section>
</template>
