<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import OwnerLayout from '@/layouts/owner.vue'

defineOptions({
    layout: OwnerLayout,
})
</script>

<template>
    <Head title="Invoice" />

    <section class="space-y-3">
        <h2 class="text-xl font-semibold text-slate-900">Invoice</h2>
        <p class="text-sm text-slate-600">Stub daftar invoice.</p>
    </section>
</template>
