<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { AlertCircle, AlertTriangle, CheckCircle2, X } from 'lucide-vue-next'

interface FlashPayload {
    success?: string | null
    error?: string | null
    warning?: string | null
}

const page = usePage<{ flash?: FlashPayload }>()
const visible = ref(false)
const message = ref<string | null>(null)
const variant = ref<'success' | 'error' | 'warning'>('success')
let dismissTimer: ReturnType<typeof setTimeout> | null = null

const currentFlash = computed<FlashPayload>(() => page.props.flash ?? {})

const variantStyles = computed(() => {
    if (variant.value === 'error') {
        return {
            wrapper: 'border-red-200 bg-red-50 text-red-900 shadow-red-100/70',
            icon: 'text-red-500',
            progress: 'bg-red-400',
            button: 'text-red-500 hover:bg-red-100/80',
            title: 'Terjadi kesalahan',
        }
    }

    if (variant.value === 'warning') {
        return {
            wrapper: 'border-amber-200 bg-amber-50 text-amber-950 shadow-amber-100/70',
            icon: 'text-amber-500',
            progress: 'bg-amber-400',
            button: 'text-amber-500 hover:bg-amber-100/80',
            title: 'Perlu perhatian',
        }
    }

    return {
        wrapper: 'border-emerald-200 bg-emerald-50 text-emerald-950 shadow-emerald-100/70',
        icon: 'text-emerald-500',
        progress: 'bg-emerald-400',
        button: 'text-emerald-500 hover:bg-emerald-100/80',
        title: 'Berhasil',
    }
})

const showToast = (type: 'success' | 'error' | 'warning', content: string) => {
    if (dismissTimer) {
        clearTimeout(dismissTimer)
    }

    variant.value = type
    message.value = content
    visible.value = true

    dismissTimer = setTimeout(() => {
        visible.value = false
    }, 4000)
}

watch(
    currentFlash,
    (flash) => {
        if (flash.success) {
            showToast('success', flash.success)
            return
        }

        if (flash.error) {
            showToast('error', flash.error)
            return
        }

        if (flash.warning) {
            showToast('warning', flash.warning)
        }
    },
    { immediate: true, deep: true },
)

onBeforeUnmount(() => {
    if (dismissTimer) {
        clearTimeout(dismissTimer)
    }
})
</script>

<template>
    <div class="pointer-events-none fixed right-4 top-4 z-[100] flex w-full max-w-sm justify-end sm:right-6 sm:top-6">
        <Transition
            enter-active-class="transform-gpu transition duration-300 ease-out"
            enter-from-class="translate-x-8 opacity-0"
            enter-to-class="translate-x-0 opacity-100"
            leave-active-class="transform-gpu transition duration-200 ease-in"
            leave-from-class="translate-x-0 opacity-100"
            leave-to-class="translate-x-8 opacity-0"
        >
            <div
                v-if="visible && message"
                :class="['pointer-events-auto relative w-full overflow-hidden rounded-2xl border p-4 shadow-lg backdrop-blur-sm', variantStyles.wrapper]"
                role="status"
                aria-live="polite"
            >
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 shrink-0">
                        <CheckCircle2 v-if="variant === 'success'" :class="['h-5 w-5', variantStyles.icon]" />
                        <AlertCircle v-else-if="variant === 'error'" :class="['h-5 w-5', variantStyles.icon]" />
                        <AlertTriangle v-else :class="['h-5 w-5', variantStyles.icon]" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold">
                            {{ variantStyles.title }}
                        </p>
                        <p class="mt-1 text-sm leading-6">
                            {{ message }}
                        </p>
                    </div>

                    <button
                        type="button"
                        :class="['inline-flex h-8 w-8 items-center justify-center rounded-full transition', variantStyles.button]"
                        @click="visible = false"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-4 h-1 overflow-hidden rounded-full bg-white/60">
                    <div :class="['h-full w-full origin-left animate-[flash-progress_4s_linear_forwards]', variantStyles.progress]" />
                </div>
            </div>
        </Transition>
    </div>
</template>
