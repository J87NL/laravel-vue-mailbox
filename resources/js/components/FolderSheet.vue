<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import Form from '@form-builder/components/Form.vue'
import type { FormSchema } from '@form-builder/types/form-builder'
import FolderList from './FolderList.vue'
import { useMailboxTranslations } from '../translations'
import type { MailboxFolder, MailboxSummary } from '../types'
import { ui } from '../ui'

const props = defineProps<{
    activeId?: number
    contactsUrl: string
    folderForm: FormSchema | null
    folders: MailboxFolder[]
    label: string
    mailbox: MailboxSummary
}>()

const { t } = useMailboxTranslations()

const open = ref(false)
const panel = ref<HTMLElement | null>(null)
const trigger = ref<HTMLButtonElement | null>(null)

async function show(): Promise<void> {
    open.value = true
    document.body.style.overflow = 'hidden'

    await nextTick()
    panel.value?.querySelector<HTMLElement>('a[aria-current="page"], a')?.focus()
}

function close(focusTrigger = true): void {
    if (!open.value) {
        return
    }

    open.value = false
    document.body.style.overflow = ''

    if (focusTrigger) {
        trigger.value?.focus()
    }
}

watch(() => props.activeId, () => close(false))

onBeforeUnmount(() => {
    if (open.value) {
        document.body.style.overflow = ''
    }
})
</script>

<template>
    <button
        ref="trigger"
        type="button"
        class="flex min-h-10 max-w-full min-w-0 items-center gap-1 text-left text-xl font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-400"
        aria-haspopup="dialog"
        :aria-expanded="open ? 'true' : 'false'"
        data-mailbox-folder-sheet-toggle
        @click="show"
    >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-500 dark:text-gray-400" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" /></svg>
        <span class="truncate">{{ label }}</span>
        <span class="shrink-0 text-base" aria-hidden="true">▾</span>
    </button>

    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-40 flex" @keydown.esc.stop="close()">
            <button type="button" class="absolute inset-0 bg-black/40" :aria-label="t('close')" tabindex="-1" @click="close()" />
            <div
                ref="panel"
                role="dialog"
                aria-modal="true"
                :aria-label="t('folders')"
                class="relative flex h-full w-[85vw] max-w-xs flex-col gap-4 overflow-y-auto bg-white px-3 pt-[max(1rem,env(safe-area-inset-top))] pb-[max(1rem,env(safe-area-inset-bottom))] text-gray-900 shadow-xl dark:bg-gray-900 dark:text-gray-100"
                data-mailbox-folder-sheet
            >
                <div class="flex items-start justify-between gap-2 px-2">
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ mailbox.name }}</p>
                        <p :class="[ui.muted, 'truncate']">{{ mailbox.email }}</p>
                    </div>
                    <button type="button" :class="[ui.button, 'min-h-10 min-w-10 px-2']" :aria-label="t('close')" @click="close()">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
                    </button>
                </div>

                <FolderList :folders="folders" :active-id="activeId" class="[&_a]:min-h-11 [&_a]:text-base" @click="close(false)" />

                <Link :href="contactsUrl" class="flex min-h-11 items-center rounded-md px-2 text-base text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800" @click="close(false)">
                    {{ t('contacts') }}
                </Link>

                <details v-if="folderForm" class="px-2 text-sm">
                    <summary class="flex min-h-11 cursor-pointer items-center text-gray-500 dark:text-gray-400">{{ t('add_folder') }}</summary>
                    <div class="mt-2">
                        <Form :schema="folderForm" />
                    </div>
                </details>
            </div>
        </div>
    </Teleport>
</template>
