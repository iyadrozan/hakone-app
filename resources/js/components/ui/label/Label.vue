<script setup lang="ts">
import { cn } from '@/lib/utils'

defineProps<{
    class?: string
    for?: string
}>()
</script>

<template>
    <label :for="for" :class="cn('text-sm font-semibold text-slate-800', $props.class)">
        <slot />
    </label>
</template>
