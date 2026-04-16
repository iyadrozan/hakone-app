<script setup lang="ts">
import FlashMessage from '@/components/shared/FlashMessage.vue'

defineProps<{
    title?: string
    description?: string
}>()
</script>

<template>
    <div class="min-h-screen bg-background">
        <FlashMessage />
        <div class="mx-auto flex min-h-screen w-full max-w-6xl items-center justify-center px-6 py-12">
            <div class="grid w-full overflow-hidden rounded-3xl border border-border bg-card shadow-xl lg:grid-cols-[1.1fr_0.9fr]">
                <div class="hidden bg-gradient-to-br from-ocean-600 via-ocean-500 to-ocean-700 p-10 text-white lg:flex lg:flex-col lg:justify-between">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.3em] text-white/70">
                            Hakone
                        </p>
                        <h1 class="mt-6 max-w-sm text-4xl font-semibold leading-tight">
                            Platform manajemen properti dan kos untuk operasional harian.
                        </h1>
                    </div>

                    <p class="max-w-sm text-sm leading-6 text-white/80">
                        Akses owner dan renter dalam satu sistem yang rapi, cepat, dan fokus ke operasional.
                    </p>
                </div>

                <div class="p-6 sm:p-10">
                    <div class="mx-auto w-full max-w-md">
                        <p class="text-sm font-semibold uppercase tracking-[0.3em] text-ocean-600">
                            Hakone
                        </p>
                        <h2 class="mt-4 text-3xl font-semibold text-foreground">
                            {{ title }}
                        </h2>
                        <p v-if="description" class="mt-2 text-sm text-muted-foreground">
                            {{ description }}
                        </p>

                        <div class="mt-8">
                            <slot />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
