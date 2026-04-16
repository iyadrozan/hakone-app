<script setup lang="ts">
import { cn } from '@/lib/utils'

defineProps<{
    class?: string
    disabled?: boolean
    placeholder?: string
    rows?: number
    modelValue?: string | null
}>()

defineEmits<{
    'update:modelValue': [value: string]
}>()
</script>

<template>
    <textarea
        :disabled="disabled"
        :placeholder="placeholder"
        :rows="rows ?? 4"
        :value="modelValue ?? ''"
        :class="cn('flex min-h-[120px] w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-ocean-400 focus:ring-4 focus:ring-ocean-100 disabled:cursor-not-allowed disabled:bg-slate-50', $props.class)"
        @input="$emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
    />
</template>
