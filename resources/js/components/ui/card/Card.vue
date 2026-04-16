<script setup lang="ts">
import { cn } from '@/lib/utils'

defineProps<{
    class?: string
}>()
</script>

<template>
    <div :class="cn('rounded-3xl border border-slate-200 bg-white shadow-sm', $props.class)">
        <slot />
    </div>
</template>
