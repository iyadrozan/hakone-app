<script setup lang="ts">
import { computed } from 'vue'
import { cn } from '@/lib/utils'

const props = withDefaults(defineProps<{
    variant?: 'default' | 'outline' | 'secondary' | 'ghost' | 'destructive'
    size?: 'default' | 'sm' | 'lg' | 'icon'
    class?: string
    type?: 'button' | 'submit' | 'reset'
    disabled?: boolean
}>(), {
    variant: 'default',
    size: 'default',
    type: 'button',
    disabled: false,
})

const classes = computed(() => cn(
    'inline-flex items-center justify-center whitespace-nowrap rounded-xl text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-400 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 ring-offset-white',
    {
        'bg-ocean-500 text-white hover:bg-ocean-600 shadow-sm': props.variant === 'default',
        'border border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50': props.variant === 'outline',
        'bg-slate-100 text-slate-800 hover:bg-slate-200': props.variant === 'secondary',
        'text-slate-700 hover:bg-slate-100': props.variant === 'ghost',
        'bg-red-500 text-white hover:bg-red-600 shadow-sm': props.variant === 'destructive',
        'h-10 px-4 py-2': props.size === 'default',
        'h-9 rounded-lg px-3': props.size === 'sm',
        'h-11 px-5': props.size === 'lg',
        'h-10 w-10': props.size === 'icon',
    },
    props.class,
))
</script>

<template>
    <button :type="type" :disabled="disabled" :class="classes">
        <slot />
    </button>
</template>
