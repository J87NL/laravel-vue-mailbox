<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import AttachmentActionDialog from '@mailbox/components/AttachmentActionDialog.vue'
import AttachmentButton from '@mailbox/components/AttachmentButton.vue'
import AttachmentPreview from '@mailbox/components/AttachmentPreview.vue'
import MessageSource from '@mailbox/components/MessageSource.vue'
import FolderList from '@mailbox/components/FolderList.vue'
import MailboxIcon from '@mailbox/components/MailboxIcon.vue'
import MessageActions from '@mailbox/components/MessageActions.vue'
import MessageFrame from '@mailbox/components/MessageFrame.vue'
import OverflowMenu from '@mailbox/components/OverflowMenu.vue'
import { useMessageHotkeys } from '@mailbox/hotkeys'
import { useMailboxMenu, type MailboxMenuItem } from '@mailbox/menu'
import { useMailboxNotifications } from '@mailbox/notifications'
import type { AuditEntry, ConversationEntry, MailAddress, MailboxAttachment, MailboxAttachmentAction, MailboxFolder, MailboxSummary, SpamBadge } from '@mailbox/types'
import { useMailboxTranslations } from '@mailbox/translations'
import { ui } from '@mailbox/ui'

const props = defineProps<{
    actionsUrl: string | null
    attachmentActions?: MailboxAttachmentAction[]
    attachments: MailboxAttachment[]
    backUrl: string
    composeUrl: string | null
    confirmDelete?: boolean
    contactUrl: string | null
    conversation?: ConversationEntry[]
    folderRole?: MailboxFolder['role']
    folders: MailboxFolder[]
    hasRemoteImages: boolean
    history: AuditEntry[]
    html: string
    imageOrigin: string
    remoteImages: boolean
    mailbox: MailboxSummary
    message: {
        id: number
        subject: string | null
        from_email: string | null
        from_name: string | null
        to: MailAddress[] | null
        cc: MailAddress[] | null
        sent_at: string | null
        is_flagged: boolean
        is_answered: boolean
    }
    nextUrl?: string | null
    previousUrl?: string | null
    sourceUrl?: string
    spam?: SpamBadge | null
    spamSuggested?: boolean
}>()

const { t } = useMailboxTranslations()
const page = usePage()

useMessageHotkeys({
    next: () => props.nextUrl ?? null,
    previous: () => props.previousUrl ?? null,
})

const dialog = ref<HTMLElement | null>(null)
const fullscreen = ref(false)

let opener: HTMLElement | null = null
let inerted: HTMLElement[] = []

function inertOutside(overlay: HTMLElement): void {
    inerted = Array.from(document.body.children)
        .filter((element): element is HTMLElement => element instanceof HTMLElement && element !== overlay && !element.inert)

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

async function openFullscreen(): Promise<void> {
    opener = document.activeElement instanceof HTMLElement ? document.activeElement : null
    fullscreen.value = true
    document.body.style.overflow = 'hidden'

    await nextTick()

    if (dialog.value) {
        inertOutside(dialog.value)
        dialog.value.focus()
    }
}

function closeFullscreen(): void {
    if (!fullscreen.value) {
        return
    }

    fullscreen.value = false
    document.body.style.overflow = ''
    releaseOutside()
    opener?.focus()
}

onBeforeUnmount(() => {
    if (fullscreen.value) {
        document.body.style.overflow = ''
        releaseOutside()
    }
})

function imagesUrl(): string {
    const url = new URL(page.url, window.location.origin)

    url.searchParams.set('images', '1')

    return `${url.pathname}${url.search}`
}

const hostMenu = useMailboxMenu()

const notifications = useMailboxNotifications({
    mailboxId: () => props.mailbox.id,
})

const topMenu = computed((): MailboxMenuItem[] => {
    const items: MailboxMenuItem[] = []

    if (props.previousUrl) {
        items.push({ key: 'previous', label: t('previous_message'), icon: 'chevron-left', href: props.previousUrl })
    }

    if (props.nextUrl) {
        items.push({ key: 'next', label: t('next_message'), icon: 'chevron-right', href: props.nextUrl })
    }

    return [...items, ...sourceItems(), ...notificationItems(), ...hostMenu()]
})

const toolbarMenu = computed((): MailboxMenuItem[] => [
    { key: 'fullscreen', label: t('open_fullscreen'), icon: 'maximize-2', onSelect: openFullscreen },
    ...sourceItems(),
    ...notificationItems(),
])

function sourceItems(): MailboxMenuItem[] {
    return props.sourceUrl ? [{ key: 'source', label: t('show_original'), title: t('show_original_hint'), icon: 'file-code', onSelect: openSource }] : []
}

function notificationItems(): MailboxMenuItem[] {
    if (notifications.state.value === 'unavailable') {
        return []
    }

    return [{
        key: 'notifications',
        label: notifications.label.value,
        title: notifications.hint.value,
        icon: notifications.state.value === 'on' ? 'bell-off' : 'bell',
        disabled: notifications.state.value === 'blocked',
        onSelect: notifications.toggle,
    }]
}

const MOBILE_QUERY = '(width < 48rem)'

const mobile = ref(false)

let media: MediaQueryList | null = null

function onMediaChange(): void {
    mobile.value = media?.matches ?? false
}

onMounted(() => {
    media = window.matchMedia(MOBILE_QUERY)
    onMediaChange()
    media.addEventListener('change', onMediaChange)
})

onBeforeUnmount(() => {
    media?.removeEventListener('change', onMediaChange)
})

const previewed = ref<MailboxAttachment | null>(null)
const acting = ref<{ action: MailboxAttachmentAction, attachment: MailboxAttachment } | null>(null)
const sourceOpen = ref(false)
const sourceGone = ref(false)

function openSource(): void {
    sourceGone.value = false
    sourceOpen.value = true
}

// The server forgot a message that is gone, so its page is dead: go back to the folder once the user has read why.
function closeSource(): void {
    sourceOpen.value = false

    if (sourceGone.value) {
        router.visit(props.backUrl)
    }
}

function preview(event: MouseEvent, attachment: MailboxAttachment): void {
    if (!attachment.preview_url || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
        return
    }

    event.preventDefault()
    previewed.value = attachment
}

function runAction(action: MailboxAttachmentAction, attachment: MailboxAttachment): void {
    acting.value = { action, attachment }
}

const moveTarget = ref<number | ''>('')

function move(): void {
    if (!props.actionsUrl || moveTarget.value === '') {
        return
    }

    router.post(props.actionsUrl, { action: 'move', ids: [props.message.id], folder_id: moveTarget.value }, { preserveScroll: true, preserveState: true })
}

function sentAt(value: string | null): string {
    return value ? new Date(value).toLocaleString() : ''
}

function sender(): string {
    return props.message.from_name || props.message.from_email || ''
}

function addresses(list: MailAddress[] | null): string {
    return (list ?? []).map((address) => address.name ? `${address.name} <${address.email}>` : address.email).join(', ')
}
</script>

<template>
    <Head :title="message.subject ?? t('no_subject')" />

    <div class="flex h-full flex-1 gap-4 p-4" :class="{ 'max-md:pb-[calc(4.5rem+env(safe-area-inset-bottom))]': composeUrl || actionsUrl || contactUrl }">
        <aside class="hidden w-60 shrink-0 md:block">
            <FolderList :folders="folders" />
        </aside>

        <main class="flex min-w-0 flex-1 flex-col gap-4">
            <div class="flex min-w-0 items-center gap-2 md:hidden" data-mailbox-mobile-header>
                <Link :href="backUrl" :class="[ui.button, 'min-h-10 min-w-10 px-2']" :aria-label="t('back')" :title="t('back')" data-mailbox-back>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                </Link>
                <span class="min-w-0 flex-1 truncate text-sm text-gray-500 dark:text-gray-400">{{ mailbox.name }}</span>
                <OverflowMenu :items="topMenu" />
            </div>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 max-md:hidden" data-mailbox-toolbar>
                <div :class="ui.toolbar" data-mailbox-action-group="navigation">
                    <Link :href="backUrl" :class="ui.button" data-action="back">
                        <MailboxIcon name="arrow-left" />
                        {{ t('back') }}
                    </Link>
                    <Link
                        v-if="previousUrl"
                        :href="previousUrl"
                        :class="ui.button"
                        :aria-label="t('previous_message')"
                        :title="t('previous_message_hint')"
                        aria-keyshortcuts="K"
                        data-action="previous"
                    ><MailboxIcon name="chevron-left" /></Link>
                    <button v-else type="button" :class="ui.button" :aria-label="t('previous_message')" :title="t('previous_message')" disabled><MailboxIcon name="chevron-left" /></button>
                    <Link
                        v-if="nextUrl"
                        :href="nextUrl"
                        :class="ui.button"
                        :aria-label="t('next_message')"
                        :title="t('next_message_hint')"
                        aria-keyshortcuts="J"
                        data-action="next"
                    ><MailboxIcon name="chevron-right" /></Link>
                    <button v-else type="button" :class="ui.button" :aria-label="t('next_message')" :title="t('next_message')" disabled><MailboxIcon name="chevron-right" /></button>
                </div>
                <MessageActions
                    :actions-url="actionsUrl"
                    :compose-url="composeUrl"
                    :confirm-delete="confirmDelete"
                    :contact-url="contactUrl"
                    :conversation-count="conversation?.length ?? 0"
                    :extra-items="toolbarMenu"
                    :folder-role="folderRole"
                    :folders="folders"
                    :message="message"
                    :spam-suggested="spamSuggested"
                >
                    <slot v-if="!mobile" name="actions" />
                </MessageActions>
            </div>

            <nav v-if="conversation?.length" :class="[ui.panel, 'p-0 max-md:order-last']" :aria-label="t('conversation')">
                <h2 class="border-b border-gray-200 px-4 py-2 text-sm font-medium dark:border-gray-700">{{ t('conversation') }} ({{ conversation.length }})</h2>
                <ol class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <li v-for="entry in conversation" :key="entry.id">
                        <span v-if="entry.current" class="flex flex-wrap gap-x-3 px-4 py-2 font-semibold" aria-current="true">
                            <span class="min-w-0 flex-1 truncate">{{ entry.from }}</span>
                            <span :class="ui.muted">{{ entry.folder }}</span>
                            <span :class="ui.muted">{{ entry.sent_at ? new Date(entry.sent_at).toLocaleString() : '' }}</span>
                        </span>
                        <Link v-else :href="entry.url" class="flex flex-wrap gap-x-3 px-4 py-2 hover:bg-gray-50 dark:hover:bg-gray-800">
                            <span class="min-w-0 flex-1 truncate">{{ entry.from }}</span>
                            <span :class="ui.muted">{{ entry.folder }}</span>
                            <span :class="ui.muted">{{ entry.sent_at ? new Date(entry.sent_at).toLocaleString() : '' }}</span>
                        </Link>
                    </li>
                </ol>
            </nav>

            <article :class="[ui.panel, 'min-w-0 max-md:border-0 max-md:bg-transparent max-md:p-0 max-md:shadow-none']">
                <header class="mb-4 border-b border-gray-200 pb-3 dark:border-gray-700">
                    <h1 class="flex items-center gap-2 text-xl font-semibold break-words [overflow-wrap:anywhere]">
                        <span v-if="message.is_flagged" class="shrink-0 text-amber-500" role="img" :aria-label="t('flagged')" :title="t('flagged')">⚑</span>
                        {{ message.subject ?? t('no_subject') }}
                        <span
                            v-if="spam"
                            class="shrink-0 rounded bg-amber-100 px-1.5 py-0.5 text-xs font-medium text-amber-900 dark:bg-amber-900 dark:text-amber-100"
                            :title="spam.detail || undefined"
                        >{{ spam.label }}</span>
                    </h1>
                    <p v-if="spam?.detail" :class="[ui.muted, 'mt-1']">{{ spam.detail }}</p>
                    <details class="mt-2 text-sm text-gray-600 md:hidden dark:text-gray-300" data-mailbox-mobile-details>
                        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 [&::-webkit-details-marker]:hidden">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-medium text-gray-900 dark:text-gray-100">{{ sender() }}</span>
                                <span class="block truncate text-xs">{{ sentAt(message.sent_at) }}</span>
                            </span>
                            <span class="shrink-0 text-xs underline">{{ t('details') }}</span>
                        </summary>
                        <dl class="mt-2 grid grid-cols-[4rem_minmax(0,1fr)] gap-x-2 [overflow-wrap:anywhere]">
                            <dt>{{ t('from') }}</dt>
                            <dd>{{ message.from_name ? `${message.from_name} <${message.from_email}>` : message.from_email }}</dd>
                            <dt>{{ t('to') }}</dt>
                            <dd>{{ addresses(message.to) }}</dd>
                            <template v-if="message.cc?.length">
                                <dt>{{ t('cc') }}</dt>
                                <dd>{{ addresses(message.cc) }}</dd>
                            </template>
                            <dt>{{ t('date') }}</dt>
                            <dd>{{ sentAt(message.sent_at) }}</dd>
                        </dl>
                    </details>
                    <dl class="mt-2 hidden grid-cols-[4rem_1fr] gap-x-2 text-sm text-gray-600 md:grid dark:text-gray-300">
                        <dt>{{ t('from') }}</dt>
                        <dd>{{ message.from_name ? `${message.from_name} <${message.from_email}>` : message.from_email }}</dd>
                        <dt>{{ t('to') }}</dt>
                        <dd>{{ addresses(message.to) }}</dd>
                        <template v-if="message.cc?.length">
                            <dt>{{ t('cc') }}</dt>
                            <dd>{{ addresses(message.cc) }}</dd>
                        </template>
                        <dt>{{ t('date') }}</dt>
                        <dd>{{ message.sent_at ? new Date(message.sent_at).toLocaleString() : '' }}</dd>
                    </dl>
                </header>

                <div v-if="$slots.actions && mobile" :class="[ui.toolbar, 'mb-4 md:hidden']" data-mailbox-mobile-host-actions>
                    <slot name="actions" />
                </div>

                <p v-if="hasRemoteImages" class="mb-3 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">
                    {{ t('remote_images_blocked') }}
                    <Link :href="imagesUrl()" class="underline" preserve-scroll>{{ t('load_images') }}</Link>
                </p>

                <MessageFrame :html="html" :image-origin="imageOrigin" :remote-images="remoteImages" />

                <ul v-if="attachments.length" class="mt-4 flex flex-wrap gap-2" :aria-label="t('attachments')">
                    <li v-for="attachment in attachments" :key="attachment.url" class="flex max-w-full min-w-0">
                        <AttachmentButton :actions="attachmentActions ?? []" :attachment="attachment" @action="runAction" @open="preview" />
                    </li>
                </ul>

                <AttachmentPreview :actions="attachmentActions ?? []" :attachment="previewed" @action="runAction" @close="previewed = null" />
                <MessageSource v-if="sourceUrl" :open="sourceOpen" :url="sourceUrl" @close="closeSource" @gone="sourceGone = true" />
                <AttachmentActionDialog :action="acting?.action ?? null" :attachment="acting?.attachment ?? null" @close="acting = null" />

                <label v-if="actionsUrl" class="mt-4 block md:hidden">
                    <span class="sr-only">{{ t('move_placeholder') }}</span>
                    <select v-model="moveTarget" :class="[ui.select, 'w-full min-h-10 max-md:text-base']" data-mailbox-mobile-move @change="move">
                        <option value="">{{ t('move_placeholder') }}</option>
                        <option v-for="folder in folders" :key="folder.id" :value="folder.id">{{ "\u00a0".repeat(folder.depth * 2) }}{{ folder.label }}</option>
                    </select>
                </label>
            </article>

            <div
                v-if="composeUrl || actionsUrl || contactUrl"
                class="fixed inset-x-0 bottom-0 z-30 border-t border-gray-200 bg-white px-2 pt-1 pb-[calc(0.25rem+env(safe-area-inset-bottom))] md:hidden dark:border-gray-700 dark:bg-gray-900"
            >
                <MessageActions
                    variant="bar"
                    :actions-url="actionsUrl"
                    :compose-url="composeUrl"
                    :confirm-delete="confirmDelete"
                    :contact-url="contactUrl"
                    :conversation-count="conversation?.length ?? 0"
                    :folder-role="folderRole"
                    :folders="folders"
                    :message="message"
                    :spam-suggested="spamSuggested"
                />
            </div>

            <Teleport to="body">
                <div
                    v-if="fullscreen"
                    ref="dialog"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="message.subject ?? t('no_subject')"
                    tabindex="-1"
                    class="fixed inset-0 z-40 flex flex-col gap-3 bg-white p-4 text-gray-900 focus:outline-none dark:bg-gray-900 dark:text-gray-100"
                    @keydown.esc.stop="closeFullscreen"
                >
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="min-w-0 truncate text-lg font-semibold">{{ message.subject ?? t('no_subject') }}</h2>
                        <button type="button" :class="ui.button" @click="closeFullscreen">{{ t('close') }}</button>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                        <MessageActions
                            :actions-url="actionsUrl"
                            :compose-url="composeUrl"
                            :confirm-delete="confirmDelete"
                            :contact-url="contactUrl"
                            :conversation-count="conversation?.length ?? 0"
                            :folder-role="folderRole"
                            :folders="folders"
                            :message="message"
                            :spam-suggested="spamSuggested"
                        >
                            <slot name="actions" />
                        </MessageActions>
                    </div>
                    <MessageFrame :html="html" :image-origin="imageOrigin" :remote-images="remoteImages" fill @escape="closeFullscreen" />
                </div>
            </Teleport>

            <section v-if="history.length" :class="ui.muted">
                <h2 class="mb-1 font-medium text-gray-700 dark:text-gray-300">{{ t('history') }}</h2>
                <ul>
                    <li v-for="(entry, index) in history" :key="index">
                        {{ entry.at ? new Date(entry.at).toLocaleString() : '' }} — {{ entry.user ?? t('system') }}: {{ t(`audit_${entry.action}`) }}<span v-if="entry.target"> → {{ entry.target }}</span>
                    </li>
                </ul>
            </section>
        </main>
    </div>
</template>
