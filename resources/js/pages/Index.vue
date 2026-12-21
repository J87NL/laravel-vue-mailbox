<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Form from '@form-builder/components/Form.vue'
import type { FormSchema } from '@form-builder/types/form-builder'
import TableBuilder from '@table-builder/components/TableBuilder.vue'
import { DEFAULT_ROW_ACTION_ICONS } from '@table-builder/lib/row-action-icons'
import type { DraggedRowKey } from '@table-builder/lib/row-drag'
import { useMailboxConfirm } from '@mailbox/confirm'
import type { TableData } from '@table-builder/types/table-builder'
import FolderList from '@mailbox/components/FolderList.vue'
import FolderSheet from '@mailbox/components/FolderSheet.vue'
import NotificationToggle from '@mailbox/components/NotificationToggle.vue'
import OverflowMenu from '@mailbox/components/OverflowMenu.vue'
import { useMailboxMenu, type MailboxMenuItem } from '@mailbox/menu'
import { useMailboxNotifications } from '@mailbox/notifications'
import { useMailboxTranslations } from '@mailbox/translations'
import type { MailboxFolder, MailboxSummary } from '@mailbox/types'
import { ui } from '@mailbox/ui'

const confirm = useMailboxConfirm()

const props = defineProps<{
    composeUrl: string | null
    contactsUrl: string
    folder: { id: number; label: string; name: string; role: string; syncs: boolean } | null
    folderDestroyUrl?: string | null
    folderForm: FormSchema | null
    folders: MailboxFolder[]
    mailbox: MailboxSummary
    mailboxes: MailboxSummary[]
    moveUrl?: string | null
    olderMessagesUrl?: string | null
    refreshUrl?: string | null
    settingsUrl: string | null
    syncNotice: string | null
    syncing: string | null
    table: TableData | null
}>()

const { t } = useMailboxTranslations()

const page = usePage()

const folderError = computed(() => (page.props.errors as Record<string, string> | undefined)?.folder ?? null)

async function deleteFolder(): Promise<void> {
    if (!props.folderDestroyUrl || !props.folder || !(await confirm(t('folder_delete_confirm', { name: props.folder.label })))) {
        return
    }

    router.delete(props.folderDestroyUrl)
}

const refreshing = ref(false)

function refresh(): void {
    if (!props.refreshUrl || refreshing.value) {
        return
    }

    router.post(props.refreshUrl, {}, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => {
            refreshing.value = true
        },
        onFinish: () => {
            refreshing.value = false
        },
    })
}

const OLDER_RELOAD_DELAY = 5000

const OLDER_RELOAD_ATTEMPTS = 4

const fetchingOlder = ref(false)

let olderReload: ReturnType<typeof setTimeout> | undefined

let olderRequest = 0

function stopFetchingOlder(): void {
    olderRequest++
    clearTimeout(olderReload)
    olderReload = undefined
    fetchingOlder.value = false
}

function fetchOlder(): void {
    if (!props.olderMessagesUrl || fetchingOlder.value) {
        return
    }

    fetchingOlder.value = true

    const request = ++olderRequest

    router.post(props.olderMessagesUrl, {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            if (request !== olderRequest) {
                return
            }

            scheduleOlderReload(request, OLDER_RELOAD_ATTEMPTS, props.table?.pagination?.total, props.olderMessagesUrl)
        },
        onError: () => {
            if (request !== olderRequest) {
                return
            }

            stopFetchingOlder()
        },
    })
}

function scheduleOlderReload(request: number, attempts: number, total: number | undefined, olderUrl: string | null | undefined): void {
    olderReload = setTimeout(() => {
        router.reload({
            only: ['table', 'folders', 'olderMessagesUrl'],
            onSuccess: () => {
                if (request !== olderRequest) {
                    return
                }

                const changed = props.table?.pagination?.total !== total || props.olderMessagesUrl !== olderUrl

                if (changed || attempts <= 1) {
                    stopFetchingOlder()

                    return
                }

                scheduleOlderReload(request, attempts - 1, total, olderUrl)
            },
            onError: () => {
                if (request !== olderRequest) {
                    return
                }

                stopFetchingOlder()
            },
        })
    }, OLDER_RELOAD_DELAY)
}

watch(() => props.folder?.id, () => {
    stopFetchingOlder()
})

onBeforeUnmount(() => {
    clearTimeout(olderReload)
})

const MOBILE_QUERY = '(width < 48rem)'

const LONG_PRESS_MS = 500

const LONG_PRESS_SLOP = 10

const SHORT_DATE = 'received_short'

const hostMenu = useMailboxMenu()

const notifications = useMailboxNotifications({
    folderId: () => props.folder?.id ?? null,
    mailboxId: () => props.mailbox.id,
})

const list = ref<HTMLElement | null>(null)
const mobile = ref(false)
const selecting = ref(false)
const tableKey = ref(0)

let media: MediaQueryList | null = null
let pressTimer: ReturnType<typeof setTimeout> | undefined
let pressStart: { x: number, y: number } | null = null
let suppressClick = false

const canSelect = computed(() => (props.table?.bulkActions?.length ?? 0) > 0 && (props.table?.data?.length ?? 0) > 0)

const dragsMessages = computed(() => !mobile.value && Boolean(props.moveUrl))

function moveDropped({ folder, ids }: { folder: MailboxFolder; ids: DraggedRowKey[] }): void {
    if (!props.moveUrl || !dragsMessages.value) {
        return
    }

    router.post(`${props.moveUrl}${window.location.search}`, { action: 'move_listed', ids, folder_id: folder.id }, {
        only: ['table', 'folders'],
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            tableKey.value++
        },
    })
}

const otherMailboxes = computed(() => props.mailboxes.filter((item) => item.id !== props.mailbox.id && item.url))

const menuItems = computed((): MailboxMenuItem[] => {
    const items: MailboxMenuItem[] = []

    if (props.olderMessagesUrl || fetchingOlder.value) {
        items.push({ key: 'older', label: fetchingOlder.value ? t('fetching_older') : t('fetch_older'), disabled: fetchingOlder.value, onSelect: fetchOlder })
    }

    if (canSelect.value) {
        items.push({ key: 'select', label: t('select_messages'), onSelect: startSelecting })
    }

    items.push({ key: 'contacts', label: t('contacts'), href: props.contactsUrl })

    if (props.settingsUrl) {
        items.push({ key: 'settings', label: t('settings'), href: props.settingsUrl })
    }

    if (props.folderDestroyUrl) {
        items.push({ key: 'delete-folder', label: t('folder_delete'), onSelect: deleteFolder })
    }

    if (notifications.state.value !== 'unavailable') {
        items.push({ key: 'notifications', label: notifications.label.value, disabled: notifications.state.value === 'blocked', onSelect: notifications.toggle })
    }

    items.push(...hostMenu())

    otherMailboxes.value.forEach((item) => {
        items.push({ key: `mailbox-${item.id}`, label: t('open_mailbox', { name: item.name }), href: item.url })
    })

    return items
})

function isUnread(row: Record<string, unknown>): boolean {
    return !row.is_seen || Number(row.thread_unseen ?? 0) > 0
}

function shortDate(row: Record<string, unknown>): string {
    return String(row[SHORT_DATE] ?? '')
}

function checkboxOf(tile: Element): HTMLElement | null {
    return tile.querySelector<HTMLElement>('[data-tile-checkbox]')
}

function tileOf(target: EventTarget | null): Element | null {
    return target instanceof Element ? target.closest('[data-testid="table-tile"]') : null
}

async function startSelecting(): Promise<void> {
    selecting.value = true

    await nextTick()
    document.querySelector<HTMLElement>('[data-mailbox-selection-done]')?.focus()
}

function hasSelection(): boolean {
    return Boolean(list.value?.querySelector('[data-bulk-actions-bar]:not([data-selected-count="0"])'))
}

async function stopSelecting(): Promise<void> {
    if (hasSelection()) {
        tableKey.value++
    }

    selecting.value = false

    await nextTick()
    document.querySelector<HTMLElement>('[data-mailbox-folder-sheet-toggle]')?.focus()
}

function cancelPress(): void {
    clearTimeout(pressTimer)
    pressTimer = undefined
    pressStart = null
}

function onPointerDown(event: PointerEvent): void {
    cancelPress()
    suppressClick = false

    const tile = tileOf(event.target)

    if (!mobile.value || !canSelect.value || selecting.value || event.pointerType === 'mouse' || !tile) {
        return
    }

    pressStart = { x: event.clientX, y: event.clientY }
    pressTimer = setTimeout(() => {
        pressTimer = undefined
        selecting.value = true

        const checkbox = checkboxOf(tile)

        if (checkbox && checkbox.getAttribute('data-state') !== 'checked') {
            checkbox.click()
        }

        suppressClick = true
    }, LONG_PRESS_MS)
}

function onPointerMove(event: PointerEvent): void {
    if (pressStart && Math.hypot(event.clientX - pressStart.x, event.clientY - pressStart.y) > LONG_PRESS_SLOP) {
        cancelPress()
    }
}

function onListClick(event: MouseEvent): void {
    if (suppressClick) {
        suppressClick = false
        event.preventDefault()
        event.stopPropagation()

        return
    }

    const tile = tileOf(event.target)

    if (!selecting.value || !tile || (event.target as Element).closest('[data-tile-checkbox]')) {
        return
    }

    event.preventDefault()
    event.stopPropagation()
    checkboxOf(tile)?.click()
}

function onContextMenu(event: MouseEvent): void {
    if (mobile.value && canSelect.value && tileOf(event.target)) {
        event.preventDefault()
    }
}

function onMediaChange(): void {
    mobile.value = media?.matches ?? false
    selecting.value = mobile.value && hasSelection()
}

onMounted(() => {
    media = window.matchMedia(MOBILE_QUERY)
    onMediaChange()
    media.addEventListener('change', onMediaChange)
})

onBeforeUnmount(() => {
    media?.removeEventListener('change', onMediaChange)
    cancelPress()
})

watch(() => props.folder?.id, () => {
    selecting.value = false
})

function switchMailbox(event: Event): void {
    const id = Number((event.target as HTMLSelectElement).value)
    const target = props.mailboxes.find((item) => item.id === id)

    if (target?.url) {
        router.visit(target.url)
    }
}
</script>

<template>
    <Head :title="folder ? `${folder.label} · ${mailbox.name}` : mailbox.name" />

    <div class="flex h-full flex-1 gap-4 p-4 max-md:h-auto max-md:min-h-full">
        <aside class="hidden w-60 shrink-0 flex-col gap-4 md:flex">
            <Link v-if="composeUrl" :href="composeUrl" :class="[ui.primaryButton, 'w-full']">{{ t('compose') }}</Link>

            <FolderList :folders="folders" :active-id="folder?.id" :accepts-drop="dragsMessages" @drop="moveDropped" />

            <Link :href="contactsUrl" class="rounded-md px-2 py-1.5 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                {{ t('contacts') }}
            </Link>

            <details v-if="folderForm" class="text-sm">
                <summary class="cursor-pointer text-gray-500 dark:text-gray-400">{{ t('add_folder') }}</summary>
                <div class="mt-2">
                    <Form :schema="folderForm" />
                </div>
            </details>
        </aside>

        <main class="flex min-w-0 flex-1 flex-col gap-4">
            <div class="sticky top-0 z-20 -mx-4 -mt-4 flex min-w-0 items-center gap-2 border-b border-gray-200 bg-white px-4 py-2 md:hidden dark:border-gray-700 dark:bg-gray-900" data-mailbox-mobile-header>
                <template v-if="selecting">
                    <h1 class="min-w-0 flex-1 truncate text-xl font-semibold">{{ t('select_messages') }}</h1>
                    <button type="button" :class="[ui.primaryButton, 'min-h-10']" data-mailbox-selection-done @click="stopSelecting">{{ t('cancel_selection') }}</button>
                </template>
                <template v-else>
                    <div class="min-w-0 flex-1">
                        <h1 class="min-w-0">
                            <FolderSheet
                                :active-id="folder?.id"
                                :contacts-url="contactsUrl"
                                :folder-form="folderForm"
                                :folders="folders"
                                :label="folder?.label ?? mailbox.name"
                                :mailbox="mailbox"
                            />
                        </h1>
                        <p :class="[ui.muted, 'truncate']">{{ mailbox.email }}</p>
                    </div>
                    <button
                        v-if="refreshUrl"
                        type="button"
                        :class="[ui.button, 'min-h-10 min-w-10 px-2']"
                        :disabled="refreshing"
                        :aria-label="refreshing ? t('refreshing') : t('refresh')"
                        :title="t('refresh')"
                        data-mailbox-refresh
                        @click="refresh"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" :class="{ 'animate-spin': refreshing }" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8" /><path d="M21 3v5h-5" /><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16" /><path d="M8 16H3v5" /></svg>
                    </button>
                    <OverflowMenu :items="menuItems" />
                    <Link v-if="composeUrl" :href="composeUrl" :class="[ui.primaryButton, 'min-h-10']">{{ t('new') }}</Link>
                </template>
            </div>

            <div class="hidden items-center justify-between md:flex">
                <div>
                    <h1 class="text-2xl font-semibold">{{ folder?.label ?? mailbox.name }}</h1>
                    <p :class="ui.muted">{{ mailbox.email }}</p>
                </div>
                <div :class="ui.toolbar">
                    <select
                        v-if="mailboxes.length > 1"
                        :value="mailbox.id"
                        :class="ui.select"
                        :aria-label="t('switch_mailbox')"
                        @change="switchMailbox"
                    >
                        <option v-for="item in mailboxes" :key="item.id" :value="item.id">
                            {{ item.unseen ? `${item.name} (${item.unseen})` : item.name }}
                        </option>
                    </select>
                    <button v-if="refreshUrl" type="button" :class="ui.button" :disabled="refreshing" @click="refresh">
                        {{ refreshing ? t('refreshing') : t('refresh') }}
                    </button>
                    <button v-if="olderMessagesUrl || fetchingOlder" type="button" :class="ui.button" :disabled="fetchingOlder" @click="fetchOlder">
                        {{ fetchingOlder ? t('fetching_older') : t('fetch_older') }}
                    </button>
                    <NotificationToggle :folder-id="folder?.id ?? null" :mailbox-id="mailbox.id" />
                    <Link v-if="settingsUrl" :href="settingsUrl" :class="ui.button">{{ t('settings') }}</Link>
                    <button v-if="folderDestroyUrl" type="button" :class="ui.dangerButton" data-mailbox-delete-folder @click="deleteFolder">{{ t('folder_delete') }}</button>
                </div>
            </div>

            <p v-if="folderError" class="rounded-md bg-red-50 px-3 py-2 text-sm text-red-800 dark:bg-red-950 dark:text-red-200" role="alert">{{ folderError }}</p>

            <div v-if="syncNotice" :class="[ui.panel, 'bg-amber-50 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100']" role="note">
                {{ syncNotice }}
            </div>

            <div v-if="syncing" :class="[ui.panel, 'text-center']">
                <p :class="ui.muted">{{ syncing }}</p>
            </div>

            <div
                v-else-if="table"
                ref="list"
                :class="[ui.panel, 'vue-mailbox-list min-w-0 max-md:border-0 max-md:bg-transparent max-md:p-0 max-md:shadow-none', { 'is-selecting': selecting }]"
                @click.capture="onListClick"
                @pointerdown="onPointerDown"
                @pointermove="onPointerMove"
                @pointerup="cancelPress"
                @pointercancel="cancelPress"
                @contextmenu="onContextMenu"
            >
                <TableBuilder :key="tableKey" :table="table" :only="['table', 'folders']" :confirm="confirm" :row-action-icons="DEFAULT_ROW_ACTION_ICONS" :draggable-rows="dragsMessages" grid-class="grid-cols-1">
                    <template #tile="{ row }">
                        <div class="flex min-w-0 items-center gap-2" data-mailbox-row-top>
                            <span
                                class="size-2 shrink-0 rounded-full"
                                :class="isUnread(row) ? 'bg-blue-600 dark:bg-blue-400' : 'bg-transparent'"
                                aria-hidden="true"
                            />
                            <span v-if="isUnread(row)" class="sr-only">{{ t('unread') }}</span>
                            <span class="min-w-0 flex-1 truncate" :class="isUnread(row) ? 'font-semibold' : 'font-normal'" data-mailbox-row-sender v-html="row.from_name" />
                            <span class="shrink-0 text-xs font-normal text-gray-500 dark:text-gray-400" data-mailbox-row-date>{{ shortDate(row) }}</span>
                        </div>
                        <div class="mt-0.5 flex min-w-0 items-center pl-4 text-sm" data-mailbox-row-subject>
                            <span class="min-w-0 flex-1 truncate font-normal" v-html="row.subject" />
                        </div>
                    </template>
                </TableBuilder>
            </div>
        </main>
    </div>
</template>

<style>
@media (width < 48rem) {
    .vue-mailbox-list [data-testid="table-columns"],
    .vue-mailbox-list [data-table-sort] {
        display: none;
    }

    .vue-mailbox-list [data-table-grid] > .grid {
        gap: 0;
    }

    .vue-mailbox-list [data-testid="table-tile"] {
        min-height: 3.5rem;
        padding: 0.625rem 0.25rem;
        border-width: 0 0 1px;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
        -webkit-touch-callout: none;
        -webkit-user-select: none;
        user-select: none;
    }

    .vue-mailbox-list.is-selecting [data-testid="table-tile"] {
        padding-right: 2.5rem;
    }

    .vue-mailbox-list:not(.is-selecting) [data-tile-checkbox],
    .vue-mailbox-list:not(.is-selecting) [data-table-grid] > div:first-child:has([data-select-all]) {
        display: none;
    }

    .vue-mailbox-list:not(.is-selecting) [data-bulk-actions-bar][data-selected-count="0"] {
        display: none;
    }

    .vue-mailbox-list [data-bulk-actions-bar] {
        position: fixed;
        right: 0;
        bottom: 0;
        left: 0;
        z-index: 30;
        margin: 0;
        border-width: 1px 0 0;
        border-radius: 0;
        padding-bottom: calc(0.5rem + env(safe-area-inset-bottom));
    }

    .vue-mailbox-list.is-selecting:has([data-bulk-actions-bar]),
    .vue-mailbox-list:has([data-bulk-actions-bar]:not([data-selected-count="0"])) {
        padding-bottom: calc(5rem + env(safe-area-inset-bottom));
    }
}
</style>
