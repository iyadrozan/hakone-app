<script setup lang="ts">
import { computed } from 'vue'
import { cn } from '@/lib/utils'

const props = withDefaults(defineProps<{
    variant?: 'default' | 'secondary' | 'success' | 'muted'
    class?: string
}>(), {
    variant: 'default',
})

const classes = computed(() => cn(
    'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold',
    {
        'bg-ocean-100 text-ocean-700': props.variant === 'default',
        'bg-slate-100 text-slate-700': props.variant === 'secondary',
        'bg-emerald-100 text-emerald-700': props.variant === 'success',
        'bg-slate-200 text-slate-600': props.variant === 'muted',
    },
    props.class,
))
</script>

<template>
    <span :class="classes">
        <slot />
    </span>
</template>
