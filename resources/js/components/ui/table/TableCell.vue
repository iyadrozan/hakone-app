<script setup lang="ts">
import { cn } from '@/lib/utils'

defineProps<{ class?: string }>()
</script>

<template>
    <td :class="cn('px-6 py-4 align-middle text-sm text-slate-700', $props.class)">
        <slot />
    </td>
</template>
