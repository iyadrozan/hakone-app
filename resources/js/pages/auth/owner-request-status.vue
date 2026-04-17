<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/auth.vue'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'

defineOptions({
    layout: AuthLayout,
})

interface RequestStatus {
    status: 'pending' | 'contacted' | 'rejected'
    reason?: string | null
    rejected_at?: string | null
    rejection_seen_at?: string | null
}

const props = defineProps<{
    requestStatus: RequestStatus
    followupWhatsapp: string
}>()

const whatsappHref = `https://wa.me/${props.followupWhatsapp.replace(/\\D/g, '')}`

const titleMap = {
    pending: 'Pengajuan Masih Ditinjau',
    contacted: 'Admin Sudah Menghubungi Tahap Awal',
    rejected: 'Pengajuan Owner Ditolak',
} as const

const descriptionMap = {
    pending: 'Akun ini masih dalam tahap peninjauan. Admin akan segera menghubungi lo via WhatsApp untuk langkah selanjutnya.',
    contacted: 'Admin sudah menandai pengajuan ini dalam proses follow-up. Kalau belum ada WhatsApp yang masuk, lo bisa follow up ke nomor di bawah.',
    rejected: 'Pengajuan owner untuk akun ini ditolak. Akun akan dihapus 24 jam setelah pesan ini lo lihat, dan setelah itu email ini bisa dipakai lagi.',
} as const
</script>

<template>
    <Head title="Status Pengajuan Owner" />

    <Card class="space-y-5 border border-slate-200 p-6">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.28em] text-ocean-600">Status Pengajuan</p>
            <h3 class="mt-3 text-3xl font-semibold text-slate-900">
                {{ titleMap[requestStatus.status] }}
            </h3>
            <p class="mt-3 text-sm leading-6 text-slate-600">
                {{ descriptionMap[requestStatus.status] }}
            </p>
        </div>

        <div
            class="rounded-2xl border border-ocean-200 bg-ocean-50 px-4 py-4 text-sm leading-6 text-ocean-900"
        >
            <p>Nomor follow up admin:</p>
            <p class="mt-1 font-semibold">{{ followupWhatsapp }}</p>
        </div>

        <div
            v-if="requestStatus.reason"
            class="rounded-2xl border border-red-200 bg-red-50 px-4 py-4 text-sm leading-6 text-red-900"
        >
            <p class="font-semibold">Alasan penolakan</p>
            <p class="mt-1">{{ requestStatus.reason }}</p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row">
            <a :href="whatsappHref" target="_blank" rel="noreferrer" class="inline-flex">
                <Button class="w-full sm:w-auto">Hubungi WhatsApp Admin</Button>
            </a>
            <Link href="/logout" method="post" as="button" class="inline-flex">
                <Button variant="outline" class="w-full sm:w-auto">Logout</Button>
            </Link>
        </div>

        <p class="text-xs text-slate-400">
            Halaman ini khusus untuk akun owner request yang belum aktif. Kalau status sudah disetujui, login ulang dan lo akan masuk seperti biasa.
        </p>
    </Card>
</template>
