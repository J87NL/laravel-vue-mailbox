<script lang="ts">
const openModals: symbol[] = []
</script>

<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import { useMailboxTranslations } from '../translations'
import { ui } from '../ui'

const props = withDefaults(defineProps<{
    open: boolean
    title: string
    size?: 'small' | 'large'
}>(), {
    size: 'small',
})

const emit = defineEmits<{
    close: []
}>()

const { t } = useMailboxTranslations()

const overlay = ref<HTMLElement | null>(null)
const panel = ref<HTMLElement | null>(null)
const titleId = useId()

const id = Symbol('modal')

let active = false
let opener: HTMLElement | null = null
let previousOverflow = ''
let inerted: HTMLElement[] = []

function inertOutside(root: HTMLElement): void {
    inerted = Array.from(document.body.children)
        .filter((element): element is HTMLElement => element instanceof HTMLElement && element !== root && !element.inert)

    inerted.forEach((element) => {
        element.inert = true
    })
}

function releaseOutside(): void {
    inerted.forEach((element) => {
        element.inert = false
    })
    inerted = []
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Escape' || openModals[openModals.length - 1] !== id) {
        return
    }

    event.preventDefault()
    event.stopPropagation()
    emit('close')
}

async function activate(): Promise<void> {
    if (active) {
        return
    }

    active = true
    openModals.push(id)
    document.addEventListener('keydown', onKeydown, true)
    opener = document.activeElement instanceof HTMLElement ? document.activeElement : null
    previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'

    await nextTick()

    if (!active) {
        return
    }

    if (overlay.value) {
        inertOutside(overlay.value)
    }

    ;(panel.value?.querySelector<HTMLElement>('[data-autofocus]') ?? panel.value)?.focus()
}

function deactivate(): void {
    if (!active) {
        return
    }

    active = false
    openModals.splice(openModals.indexOf(id), 1)
    document.removeEventListener('keydown', onKeydown, true)
    document.body.style.overflow = previousOverflow
    releaseOutside()
    opener?.focus()
    opener = null
}

watch(() => props.open, (open) => {
    if (open) {
        void activate()

        return
    }

    deactivate()
}, { immediate: true })

onBeforeUnmount(deactivate)
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            ref="overlay"
            class="fixed inset-0 z-50 flex items-center justify-center p-2 md:p-6"
            data-mailbox-modal
        >
            <button type="button" class="absolute inset-0 bg-black/50" :aria-label="t('close')" tabindex="-1" @click="emit('close')" />
            <div
                ref="panel"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="titleId"
                tabindex="-1"
                :class="[ui.panel, 'relative flex max-h-full w-full flex-col gap-4 shadow-xl focus:outline-none', size === 'large' ? 'h-full max-w-5xl' : 'max-w-md']"
            >
                <div class="flex items-start justify-between gap-4">
                    <h2 :id="titleId" class="min-w-0 truncate text-lg font-semibold">{{ title }}</h2>
                    <button type="button" :class="[ui.button, 'shrink-0 px-2']" :aria-label="t('close')" :title="t('close')" @click="emit('close')">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
                    </button>
                </div>
                <div class="flex min-h-0 flex-1 flex-col">
                    <slot />
                </div>
                <div v-if="$slots.footer" :class="[ui.toolbar, 'justify-end']">
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
