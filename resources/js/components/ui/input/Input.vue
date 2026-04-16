<script setup lang="ts">
import { cn } from '@/lib/utils'

defineProps<{
    class?: string
    type?: string
    accept?: string
    disabled?: boolean
    placeholder?: string
    modelValue?: string | number | null
}>()

defineEmits<{
    'update:modelValue': [value: string]
}>()
</script>

<template>
    <input
        :type="type ?? 'text'"
        :accept="accept"
        :disabled="disabled"
        :placeholder="placeholder"
        :value="modelValue ?? ''"
        :class="cn('flex h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-ocean-400 focus:ring-4 focus:ring-ocean-100 disabled:cursor-not-allowed disabled:bg-slate-50', $props.class)"
        @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
    >
</template>
