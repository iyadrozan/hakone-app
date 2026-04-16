<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import OwnerLayout from '@/layouts/owner.vue'

defineOptions({
    layout: OwnerLayout,
})
</script>

<template>
    <Head title="Dashboard Owner" />

    <section class="space-y-3">
        <h2 class="text-xl font-semibold text-slate-900">Dashboard Owner</h2>
        <p class="text-sm text-slate-600">
            Stub halaman dashboard untuk pemilik properti.
        </p>
    </section>
</template>
