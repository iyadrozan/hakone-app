<script setup lang="ts">
defineProps<{
    title: string
    description: string
}>()
</script>

<template>
    <div class="rounded-2xl border border-dashed bg-white px-6 py-10 text-center">
        <p class="text-lg font-semibold text-slate-900">
            {{ title }}
        </p>
        <p class="mt-2 text-sm text-slate-600">
            {{ description }}
        </p>

        <div class="mt-4">
            <slot />
        </div>
    </div>
</template>
