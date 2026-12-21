<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { onBeforeUnmount, ref } from 'vue'
import { carriesDraggedRows, readDraggedRowKeys, type DraggedRowKey } from '@table-builder/lib/row-drag'
import { useMailboxTranslations } from '../translations'
import type { MailboxFolder } from '../types'

const props = defineProps<{
    folders: MailboxFolder[]
    activeId?: number
    acceptsDrop?: boolean
}>()

const emit = defineEmits<{
    navigate: []
    drop: [{ folder: MailboxFolder; ids: DraggedRowKey[] }]
}>()

const { t } = useMailboxTranslations()

const dropTargetId = ref<number | null>(null)

function highlight(folder: MailboxFolder): void {
    if (dropTargetId.value === null) {
        window.addEventListener('dragend', clearHighlight)
        window.addEventListener('drop', clearHighlight)
    }

    dropTargetId.value = folder.id
}

function clearHighlight(): void {
    dropTargetId.value = null
    window.removeEventListener('dragend', clearHighlight)
    window.removeEventListener('drop', clearHighlight)
}

onBeforeUnmount(clearHighlight)

function navigate(event: MouseEvent): void {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
        return
    }

    emit('navigate')
}

function takesDrop(folder: MailboxFolder, event: DragEvent): boolean {
    return Boolean(props.acceptsDrop) && folder.id !== props.activeId && carriesDraggedRows(event.dataTransfer)
}

function dragOver(folder: MailboxFolder, event: DragEvent): void {
    if (!takesDrop(folder, event)) {
        return
    }

    event.preventDefault()

    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move'
    }

    highlight(folder)
}

function dragLeave(folder: MailboxFolder, event: DragEvent): void {
    const target = event.currentTarget as HTMLElement | null

    if (target?.contains(event.relatedTarget as Node | null) || dropTargetId.value !== folder.id) {
        return
    }

    clearHighlight()
}

function drop(folder: MailboxFolder, event: DragEvent): void {
    if (!takesDrop(folder, event)) {
        return
    }

    event.preventDefault()
    clearHighlight()

    const ids = readDraggedRowKeys(event.dataTransfer)

    if (ids.length > 0) {
        emit('drop', { folder, ids })
    }
}
</script>

<template>
    <nav class="flex flex-col gap-0.5 text-sm">
        <Link
            v-for="folder in folders"
            :key="folder.id"
            :href="folder.url"
            @click="navigate"
            @dragenter="dragOver(folder, $event)"
            @dragover="dragOver(folder, $event)"
            @dragleave="dragLeave(folder, $event)"
            @drop="drop(folder, $event)"
            class="flex items-center justify-between rounded-md px-2 py-1.5 transition-colors"
            :class="[
                folder.id === activeId
                    ? 'bg-gray-900/10 font-medium text-gray-900 dark:bg-white/15 dark:text-white'
                    : 'text-gray-700 hover:bg-gray-900/5 hover:text-gray-900 dark:text-gray-200 dark:hover:bg-white/10 dark:hover:text-white',
                { 'bg-blue-50 ring-2 ring-blue-500 ring-inset dark:bg-blue-950': folder.id === dropTargetId },
            ]"
            :aria-current="folder.id === activeId ? 'page' : undefined"
            :title="folder.syncs ? undefined : t('not_synced_hint')"
            :data-mailbox-drop-target="folder.id === dropTargetId ? '' : undefined"
            :style="{ paddingLeft: `${0.5 + folder.depth * 0.75}rem` }"
        >
            <span class="truncate" :class="{ 'text-gray-500 dark:text-gray-400': !folder.syncs }">{{ folder.label }}</span>
            <span v-if="!folder.syncs" class="ml-2 shrink-0 rounded bg-gray-100 px-1.5 text-[10px] uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">{{ t('not_synced') }}</span>
            <span v-if="folder.unseen > 0" class="ml-2 text-xs tabular-nums text-gray-500">{{ folder.unseen }}</span>
        </Link>
    </nav>
</template>
