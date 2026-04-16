<script setup lang="ts">
defineProps<{
    title?: string
}>()
</script>

<template>
    <aside class="rounded-2xl border bg-white p-4 shadow-sm">
        <p class="text-sm font-semibold text-slate-900">
            {{ title ?? 'Hakone Navigation' }}
        </p>

        <slot />
    </aside>
</template>
