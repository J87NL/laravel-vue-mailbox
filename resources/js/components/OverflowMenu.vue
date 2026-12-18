<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import type { MailboxMenuItem } from '../menu'
import { useMailboxTranslations } from '../translations'
import { ui } from '../ui'
import MailboxIcon from './MailboxIcon.vue'

defineProps<{
    items: MailboxMenuItem[]
}>()

const { t } = useMailboxTranslations()

const open = ref(false)
const root = ref<HTMLElement | null>(null)
const trigger = ref<HTMLButtonElement | null>(null)
const menu = ref<HTMLElement | null>(null)

function menuItems(): HTMLElement[] {
    return Array.from(menu.value?.querySelectorAll<HTMLElement>('[role^="menuitem"]:not([aria-disabled="true"])') ?? [])
}

function close(focusTrigger = false): void {
    open.value = false

    if (focusTrigger) {
        trigger.value?.focus()
    }
}

async function toggle(): Promise<void> {
    open.value = !open.value

    if (open.value) {
        await nextTick()
        menuItems()[0]?.focus()
    }
}

function select(item: MailboxMenuItem): void {
    if (item.disabled) {
        return
    }

    close(true)

    const result = item.onSelect?.()

    if (result instanceof Promise) {
        result.catch((error: unknown) => {
            console.error(error)
        })
    }
}

function focusAt(position: 'first' | 'last'): void {
    const items = menuItems()

    items[position === 'first' ? 0 : items.length - 1]?.focus()
}

function onEscape(event: KeyboardEvent): void {
    if (!open.value) {
        return
    }

    event.stopPropagation()
    close(true)
}

function onFocusOut(event: FocusEvent): void {
    const next = event.relatedTarget

    if (open.value && next instanceof Node && root.value && !root.value.contains(next)) {
        close()
    }
}

async function openWithKeyboard(): Promise<void> {
    if (!open.value) {
        await toggle()
    }
}

function move(step: number): void {
    const items = menuItems()
    const index = items.indexOf(document.activeElement as HTMLElement)

    items[(index + step + items.length) % items.length]?.focus()
}

function onDocumentPointer(event: PointerEvent): void {
    if (root.value && !root.value.contains(event.target as Node)) {
        close()
    }
}

watch(open, (value) => {
    if (value) {
        document.addEventListener('pointerdown', onDocumentPointer)

        return
    }

    document.removeEventListener('pointerdown', onDocumentPointer)
})

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDocumentPointer)
})
</script>

<template>
    <div v-if="items.length" ref="root" class="relative" @keydown.esc="onEscape" @focusout="onFocusOut">
        <button
            ref="trigger"
            type="button"
            :class="[ui.button, 'min-h-10 min-w-10 px-2']"
            aria-haspopup="menu"
            :aria-expanded="open ? 'true' : 'false'"
            :aria-label="t('more_actions')"
            :title="t('more_actions')"
            data-mailbox-overflow
            @click="toggle"
            @keydown.down.prevent="openWithKeyboard"
        >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
        </button>
        <div
            v-if="open"
            ref="menu"
            role="menu"
            :aria-label="t('more_actions')"
            class="absolute right-0 z-30 mt-1 min-w-52 max-w-[calc(100vw-2rem)] overflow-hidden rounded-md border border-gray-200 bg-white py-1 text-sm text-gray-900 shadow-lg dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
            @keydown.down.prevent="move(1)"
            @keydown.up.prevent="move(-1)"
            @keydown.home.prevent="focusAt('first')"
            @keydown.end.prevent="focusAt('last')"
        >
            <template v-for="item in items" :key="item.key">
                <a
                    v-if="item.href && item.external && !item.disabled"
                    :href="item.href"
                    target="_blank"
                    rel="noopener noreferrer"
                    role="menuitem"
                    tabindex="-1"
                    class="flex min-h-11 items-center gap-2 px-4 py-3 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none dark:hover:bg-gray-800 dark:focus:bg-gray-800"
                    :title="item.title"
                    :data-menu-item="item.key"
                    @click="close()"
                >
                    <MailboxIcon v-if="item.icon" :name="item.icon" />
                    {{ item.label }}
                </a>
                <Link
                    v-else-if="item.href && !item.disabled"
                    :href="item.href"
                    role="menuitem"
                    tabindex="-1"
                    class="flex min-h-11 items-center gap-2 px-4 py-3 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none dark:hover:bg-gray-800 dark:focus:bg-gray-800"
                    :title="item.title"
                    :data-menu-item="item.key"
                    @click="close()"
                >
                    <MailboxIcon v-if="item.icon" :name="item.icon" />
                    {{ item.label }}
                </Link>
                <button
                    v-else
                    type="button"
                    :role="item.checked === undefined ? 'menuitem' : 'menuitemcheckbox'"
                    tabindex="-1"
                    class="flex min-h-11 w-full items-center gap-2 px-4 py-3 text-left hover:bg-gray-100 focus:bg-gray-100 focus:outline-none disabled:opacity-50 dark:hover:bg-gray-800 dark:focus:bg-gray-800"
                    :disabled="item.disabled"
                    :aria-disabled="item.disabled ? 'true' : undefined"
                    :aria-checked="item.checked === undefined ? undefined : (item.checked ? 'true' : 'false')"
                    :title="item.title"
                    :data-menu-item="item.key"
                    @click="select(item)"
                >
                    <MailboxIcon v-if="item.checked !== undefined" :name="item.checked ? 'square-check' : 'square'" />
                    <MailboxIcon v-else-if="item.icon" :name="item.icon" />
                    {{ item.label }}
                </button>
            </template>
        </div>
    </div>
</template>
