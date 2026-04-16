<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import OwnerLayout from '@/layouts/owner.vue'

defineOptions({
    layout: OwnerLayout,
})
</script>

<template>
    <Head title="Tambah Penyewa" />

    <section class="space-y-3">
        <h2 class="text-xl font-semibold text-slate-900">Tambah Penyewa</h2>
        <p class="text-sm text-slate-600">Stub form pembuatan penyewa.</p>
    </section>
</template>
