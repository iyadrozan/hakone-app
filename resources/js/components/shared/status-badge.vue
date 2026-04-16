<script setup lang="ts">
defineProps<{
    label: string
}>()
</script>

<template>
    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
        {{ label }}
    </span>
</template>
