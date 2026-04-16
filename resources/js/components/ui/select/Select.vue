<script setup lang="ts">
import { cn } from '@/lib/utils'

defineProps<{
    class?: string
    disabled?: boolean
    modelValue?: string | number | null
}>()

defineEmits<{
    'update:modelValue': [value: string]
}>()
</script>

<template>
    <select
        :disabled="disabled"
        :value="modelValue ?? ''"
        :class="cn('flex h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-ocean-400 focus:ring-4 focus:ring-ocean-100 disabled:cursor-not-allowed disabled:bg-slate-50', $props.class)"
        @change="$emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
    >
        <slot />
    </select>
</template>
