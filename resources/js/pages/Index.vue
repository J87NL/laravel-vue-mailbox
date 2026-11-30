<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Form from '@form-builder/components/Form.vue'
import type { FormSchema } from '@form-builder/types/form-builder'
import TableBuilder from '@table-builder/components/TableBuilder.vue'
import { useMailboxConfirm } from '@mailbox/confirm'
import type { TableData } from '@table-builder/types/table-builder'
import FolderList from '@mailbox/components/FolderList.vue'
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
    folderForm: FormSchema | null
    folders: MailboxFolder[]
    mailbox: MailboxSummary
    mailboxes: MailboxSummary[]
    olderMessagesUrl?: string | null
    refreshUrl?: string | null
    settingsUrl: string | null
    syncNotice: string | null
    syncing: string | null
    table: TableData | null
}>()

const { t } = useMailboxTranslations()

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

const MOBILE_QUERY = '(max-width: 767.98px)'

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

let media: MediaQueryList | null = null
let pressTimer: ReturnType<typeof setTimeout> | undefined
let pressStart: { x: number, y: number } | null = null
let suppressClick = false

const canSelect = computed(() => (props.table?.bulkActions?.length ?? 0) > 0)

const otherMailboxes = computed(() => props.mailboxes.filter((item) => item.id !== props.mailbox.id && item.url))

const menuItems = computed((): MailboxMenuItem[] => {
    const items: MailboxMenuItem[] = []

    if (props.refreshUrl) {
        items.push({ key: 'refresh', label: refreshing.value ? t('refreshing') : t('refresh'), disabled: refreshing.value, onSelect: refresh })
    }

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

    if (notifications.state.value === 'on' || notifications.state.value === 'off') {
        items.push({ key: 'notifications', label: notifications.label.value, onSelect: notifications.toggle })
    }

    items.push(...hostMenu())

    otherMailboxes.value.forEach((item) => {
        items.push({ key: `mailbox-${item.id}`, label: t('open_mailbox', { name: item.name }), href: item.url })
    })

    return items
})

function folderOption(item: MailboxFolder): string {
    const label = `${'\u00a0'.repeat(item.depth * 2)}${item.label}`

    return item.unseen > 0 ? `${label} (${item.unseen})` : label
}

function switchFolder(event: Event): void {
    const id = Number((event.target as HTMLSelectElement).value)
    const target = props.folders.find((item) => item.id === id)

    if (target?.url) {
        router.visit(target.url)
    }
}

function isUnread(row: Record<string, unknown>): boolean {
    if (row.thread_unseen !== null && row.thread_unseen !== undefined) {
        return Number(row.thread_unseen) > 0
    }

    return !row.is_seen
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

function startSelecting(): void {
    selecting.value = true
}

function stopSelecting(): void {
    list.value?.querySelectorAll<HTMLElement>('[data-tile-checkbox][data-state="checked"]').forEach((checkbox) => checkbox.click())
    selecting.value = false
}

function cancelPress(): void {
    clearTimeout(pressTimer)
    pressTimer = undefined
    pressStart = null
}

function onPointerDown(event: PointerEvent): void {
    suppressClick = false

    const tile = tileOf(event.target)

    if (!mobile.value || !canSelect.value || selecting.value || event.pointerType === 'mouse' || !tile) {
        return
    }

    pressStart = { x: event.clientX, y: event.clientY }
    pressTimer = setTimeout(() => {
        pressTimer = undefined
        suppressClick = true
        selecting.value = true

        const checkbox = checkboxOf(tile)

        if (checkbox && checkbox.getAttribute('data-state') !== 'checked') {
            checkbox.click()
        }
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

    if (!mobile.value) {
        selecting.value = false
    }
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

    <div class="flex h-full flex-1 gap-4 p-4">
        <aside class="hidden w-60 shrink-0 flex-col gap-4 md:flex">
            <Link v-if="composeUrl" :href="composeUrl" :class="[ui.primaryButton, 'w-full']">{{ t('compose') }}</Link>

            <FolderList :folders="folders" :active-id="folder?.id" />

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
            <div class="flex min-w-0 items-center gap-2 md:hidden" data-mailbox-mobile-header>
                <template v-if="selecting">
                    <h1 class="min-w-0 flex-1 truncate text-xl font-semibold">{{ t('select_messages') }}</h1>
                    <button type="button" :class="[ui.primaryButton, 'min-h-10']" data-mailbox-selection-done @click="stopSelecting">{{ t('cancel_selection') }}</button>
                </template>
                <template v-else>
                    <div class="min-w-0 flex-1">
                        <h1 class="min-w-0 text-xl font-semibold">
                            <label v-if="folder && folders.length" class="relative flex min-w-0 items-center">
                                <span class="sr-only">{{ t('folder') }}</span>
                                <select
                                    :value="folder.id"
                                    class="min-w-0 max-w-full appearance-none truncate border-0 bg-transparent py-0 pr-6 pl-0 text-xl font-semibold text-inherit focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-400"
                                    data-mailbox-folder-select
                                    @change="switchFolder"
                                >
                                    <option v-for="item in folders" :key="item.id" :value="item.id">{{ folderOption(item) }}</option>
                                </select>
                                <span class="pointer-events-none -ml-5 text-base" aria-hidden="true">▾</span>
                            </label>
                            <span v-else class="block truncate">{{ folder?.label ?? mailbox.name }}</span>
                        </h1>
                        <p :class="[ui.muted, 'truncate']">{{ mailbox.email }}</p>
                    </div>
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
                </div>
            </div>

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
                <TableBuilder :table="table" :only="['table', 'folders']" :confirm="confirm" grid-class="grid-cols-1">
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
                            <span class="min-w-0 flex-1 truncate" v-html="row.subject" />
                        </div>
                    </template>
                </TableBuilder>
            </div>
        </main>
    </div>
</template>

<style>
@media (max-width: 767.98px) {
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

    .vue-mailbox-list:not(:has([data-tile-checkbox][data-state="checked"])) [data-bulk-actions-bar] {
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
        padding-bottom: calc(0.75rem + env(safe-area-inset-bottom));
    }

    .vue-mailbox-list:has([data-tile-checkbox][data-state="checked"]) {
        padding-bottom: 5rem;
    }
}
</style>
