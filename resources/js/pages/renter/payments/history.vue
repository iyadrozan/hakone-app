<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import RenterLayout from '@/layouts/renter.vue'

defineOptions({
    layout: RenterLayout,
})
</script>

<template>
    <Head title="Riwayat Pembayaran" />

    <section class="space-y-3">
        <h2 class="text-xl font-semibold text-stone-900">Riwayat Pembayaran</h2>
        <p class="text-sm text-stone-600">
            Stub halaman riwayat pembayaran penyewa.
        </p>
    </section>
</template>
