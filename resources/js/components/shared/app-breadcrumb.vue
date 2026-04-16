<script setup lang="ts">
type BreadcrumbItem = {
    label: string
    href?: string
}

defineProps<{
    items: BreadcrumbItem[]
}>()
</script>

<template>
    <nav class="flex items-center gap-2 text-sm text-slate-500">
        <template v-for="(item, index) in items" :key="`${item.label}-${index}`">
            <a v-if="item.href" :href="item.href" class="hover:text-slate-900">
                {{ item.label }}
            </a>
            <span v-else class="font-medium text-slate-900">
                {{ item.label }}
            </span>
            <span v-if="index < items.length - 1">/</span>
        </template>
    </nav>
</template>
