<script setup lang="ts">
defineProps<{
    columns?: string[]
}>()
</script>

<template>
    <div class="overflow-hidden rounded-2xl border bg-white shadow-sm">
        <div class="border-b px-4 py-3 text-sm font-medium text-slate-700">
            Data Table
        </div>

        <div class="p-4">
            <p v-if="columns?.length" class="text-sm text-slate-500">
                Kolom: {{ columns.join(', ') }}
            </p>

            <slot />
        </div>
    </div>
</template>
