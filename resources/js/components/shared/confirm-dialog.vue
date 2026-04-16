<script setup lang="ts">
defineProps<{
    title: string
    description: string
}>()
</script>

<template>
    <div class="rounded-2xl border bg-white p-5 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">
            {{ title }}
        </h3>
        <p class="mt-2 text-sm text-slate-600">
            {{ description }}
        </p>

        <div class="mt-4">
            <slot />
        </div>
    </div>
</template>
