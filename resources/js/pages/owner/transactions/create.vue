<script setup lang="ts">
import { computed, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { CalendarClock, ChevronRight, LoaderCircle, Sparkles } from 'lucide-vue-next'
import OwnerLayout from '@/layouts/owner.vue'
import owner from '@/routes/owner'
import transactions from '@/routes/owner/properties/transactions'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Textarea } from '@/components/ui/textarea'

defineOptions({
    layout: OwnerLayout,
})

interface PropertyItem { id: number; name: string }
interface RenterOption {
    id: number
    name?: string | null
    email?: string | null
    unit?: {
        id: number
        name: string
        type?: string | null
        price?: number
        price_formatted?: string | null
    } | null
}

const props = defineProps<{
    property: PropertyItem
    renters: RenterOption[]
    selectedRenterId?: number | null
}>()

const currentDate = new Date()
const form = useForm({
    renter_id: props.selectedRenterId ? String(props.selectedRenterId) : '',
    amount: '',
    month: String(currentDate.getMonth() + 1),
    year: String(currentDate.getFullYear()),
    due_date: new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 5).toISOString().slice(0, 10),
    notes: '',
})

const monthOptions = [
    { value: '1', label: 'Januari' },
    { value: '2', label: 'Februari' },
    { value: '3', label: 'Maret' },
    { value: '4', label: 'April' },
    { value: '5', label: 'Mei' },
    { value: '6', label: 'Juni' },
    { value: '7', label: 'Juli' },
    { value: '8', label: 'Agustus' },
    { value: '9', label: 'September' },
    { value: '10', label: 'Oktober' },
    { value: '11', label: 'November' },
    { value: '12', label: 'Desember' },
] as const

const selectedRenter = computed(() => props.renters.find((renter) => String(renter.id) === form.renter_id) ?? null)
const formattedAmount = computed(() => (form.amount ? `Rp ${Number(form.amount).toLocaleString('id-ID')}` : 'Rp 0'))
const selectedPeriodLabel = computed(() => {
    const selectedMonth = monthOptions.find((month) => month.value === form.month)
    return `${selectedMonth?.label ?? 'Bulan'} ${form.year}`
})

watch(
    () => form.renter_id,
    () => {
        if (form.amount !== '' || !selectedRenter.value?.unit?.price) {
            return
        }

        form.amount = String(selectedRenter.value.unit.price)
    },
    { immediate: true },
)

const useUnitPrice = () => {
    if (!selectedRenter.value?.unit?.price) {
        return
    }

    form.amount = String(selectedRenter.value.unit.price)
}

const setDueDatePreset = (days: number) => {
    const date = new Date()
    date.setDate(date.getDate() + days)
    form.due_date = date.toISOString().slice(0, 10)
}

const setMonthlyPreset = () => {
    const dueDate = new Date(Number(form.year), Number(form.month), 5)
    form.due_date = dueDate.toISOString().slice(0, 10)
}

const submit = () => {
    form.transform((data) => ({
        ...data,
        renter_id: Number(data.renter_id),
        amount: Number(data.amount),
        month: Number(data.month),
        year: Number(data.year),
    })).post(transactions.store.url(props.property.id), {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head :title="`Buat Tagihan - ${property.name}`" />

    <section class="space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <Link :href="owner.properties.index.url()" class="transition hover:text-ocean-600">Properties</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <Link :href="owner.properties.show.url(property.id)" class="transition hover:text-ocean-600">{{ property.name }}</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <Link :href="transactions.index.url(property.id)" class="transition hover:text-ocean-600">Tagihan</Link>
            <ChevronRight class="h-4 w-4 text-slate-300" />
            <span class="font-medium text-slate-900">Buat Tagihan</span>
        </nav>

        <div class="space-y-2">
            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Invoice Baru</p>
            <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Buat Tagihan untuk {{ property.name }}</h2>
        </div>

        <Card class="border border-ocean-200 bg-ocean-50/70 p-5">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 flex h-10 w-10 items-center justify-center rounded-2xl bg-white text-ocean-600 shadow-sm">
                    <Sparkles class="h-5 w-5" />
                </div>
                <div class="space-y-2">
                    <p class="font-semibold text-slate-900">Helper pembuatan invoice</p>
                    <p class="text-sm leading-6 text-slate-600">Pilih penyewa dulu, lalu gunakan harga unit sebagai nominal dasar kalau mau bikin tagihan bulanan standar. Periode invoice sekarang: <span class="font-medium text-slate-900">{{ selectedPeriodLabel }}</span>.</p>
                </div>
            </div>
        </Card>

        <Card class="p-6">
            <form class="space-y-6" @submit.prevent="submit">
                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="space-y-2 lg:col-span-2">
                        <Label for="renter_id">Pilih Penyewa</Label>
                        <Select id="renter_id" v-model="form.renter_id">
                            <option value="">Pilih penyewa aktif</option>
                            <option v-for="renter in renters" :key="renter.id" :value="String(renter.id)">
                                {{ renter.name }}<span v-if="renter.unit"> - {{ renter.unit.name }}</span>
                            </option>
                        </Select>
                        <p v-if="selectedRenter" class="text-sm text-slate-500">
                            {{ selectedRenter.email }}<span v-if="selectedRenter.unit"> • Unit {{ selectedRenter.unit.name }}<span v-if="selectedRenter.unit.type"> ({{ selectedRenter.unit.type }})</span><span v-if="selectedRenter.unit.price_formatted"> • {{ selectedRenter.unit.price_formatted }}</span></span>
                        </p>
                        <p v-if="form.errors.renter_id" class="text-sm text-red-600">{{ form.errors.renter_id }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="amount">Jumlah Tagihan</Label>
                        <Input id="amount" v-model="form.amount" type="number" min="0" placeholder="1500000" />
                        <div class="flex flex-wrap items-center gap-3">
                            <p class="text-sm text-slate-500">{{ formattedAmount }}</p>
                            <Button v-if="selectedRenter?.unit?.price" type="button" variant="outline" size="sm" @click="useUnitPrice">
                                Gunakan Harga Unit
                            </Button>
                        </div>
                        <p v-if="form.errors.amount" class="text-sm text-red-600">{{ form.errors.amount }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="due_date">Jatuh Tempo</Label>
                        <Input id="due_date" v-model="form.due_date" type="date" />
                        <p class="text-sm text-slate-500 inline-flex items-center gap-2"><CalendarClock class="h-4 w-4" />Atur tanggal jatuh tempo yang realistis buat follow-up pembayaran.</p>
                        <div class="flex flex-wrap gap-2">
                            <Button type="button" variant="outline" size="sm" @click="setDueDatePreset(7)">+7 Hari</Button>
                            <Button type="button" variant="outline" size="sm" @click="setDueDatePreset(14)">+14 Hari</Button>
                            <Button type="button" variant="outline" size="sm" @click="setDueDatePreset(30)">+30 Hari</Button>
                            <Button type="button" variant="outline" size="sm" @click="setMonthlyPreset">Tgl 5 Periode Ini</Button>
                        </div>
                        <p v-if="form.errors.due_date" class="text-sm text-red-600">{{ form.errors.due_date }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="month">Bulan Tagihan</Label>
                        <Select id="month" v-model="form.month">
                            <option v-for="month in monthOptions" :key="month.value" :value="month.value">{{ month.label }}</option>
                        </Select>
                        <p v-if="form.errors.month" class="text-sm text-red-600">{{ form.errors.month }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label for="year">Tahun Tagihan</Label>
                        <Input id="year" v-model="form.year" type="number" min="2024" step="1" />
                        <p v-if="form.errors.year" class="text-sm text-red-600">{{ form.errors.year }}</p>
                    </div>

                    <div class="space-y-2 lg:col-span-2">
                        <Label for="notes">Catatan</Label>
                        <Textarea id="notes" v-model="form.notes" placeholder="Opsional" :rows="4" />
                        <p v-if="form.errors.notes" class="text-sm text-red-600">{{ form.errors.notes }}</p>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:justify-end">
                    <Link :href="transactions.index.url(property.id)"><Button type="button" variant="outline">Batal</Button></Link>
                    <Button type="submit" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Tagihan' }}
                    </Button>
                </div>
            </form>
        </Card>
    </section>
</template>
