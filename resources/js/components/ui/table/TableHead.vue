<script setup lang="ts">
import { cn } from '@/lib/utils'

defineProps<{ class?: string }>()
</script>

<template>
    <th :class="cn('px-6 py-4 text-left text-xs font-semibold uppercase tracking-[0.2em] text-slate-500', $props.class)">
        <slot />
    </th>
</template>
