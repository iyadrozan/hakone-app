<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import type { Auth } from '@/types'
import owner from '@/routes/owner'
import FlashMessage from '@/components/shared/FlashMessage.vue'

defineProps<{
    title?: string
}>()

const page = usePage<{
    auth: Auth
}>()

const user = computed(() => page.props.auth.user)
const navigationItems = [
    {
        label: 'Dashboard',
        href: owner.dashboard.url(),
    },
    {
        label: 'Properties',
        href: owner.properties.index.url(),
    },
]
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <FlashMessage />

        <div class="border-b bg-white px-6 py-4">
            <div class="mx-auto flex max-w-7xl flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-slate-500">
                        Area Owner
                    </p>
                    <h1 class="mt-1 text-2xl font-semibold text-slate-900">
                        {{ title ?? 'Hakone Owner Portal' }}
                    </h1>
                    <p v-if="user" class="mt-2 text-sm text-slate-600">
                        Login sebagai {{ user.name }} · {{ user.email }}
                    </p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <nav class="flex flex-wrap items-center gap-2">
                        <Link
                            v-for="item in navigationItems"
                            :key="item.href"
                            :href="item.href"
                            class="inline-flex h-11 items-center justify-center rounded-xl border border-ocean-100 bg-ocean-50 px-4 text-sm font-semibold text-ocean-700 transition hover:border-ocean-200 hover:bg-ocean-100"
                        >
                            {{ item.label }}
                        </Link>
                    </nav>

                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                    >
                        Logout
                    </Link>
                </div>
            </div>
        </div>

        <main class="mx-auto max-w-7xl px-6 py-8">
            <slot />
        </main>
    </div>
</template>
