<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import type { MailboxFolder } from '../types'
import { useOpenNextAfterArchive } from '../archiveNext'
import { useMailboxChoice } from '../choice'
import { useMailboxConfirm } from '../confirm'
import type { MailboxMenuItem } from '../menu'
import { useMailboxTranslations } from '../translations'
import { ui } from '../ui'
import MailboxIcon from './MailboxIcon.vue'
import OverflowMenu from './OverflowMenu.vue'

const props = defineProps<{
    actionsUrl: string | null
    composeUrl: string | null
    confirmDelete?: boolean
    contactUrl: string | null
    conversationCount?: number
    folderRole?: MailboxFolder['role']
    folders: MailboxFolder[]
    message: {
        id: number
        is_flagged: boolean
    }
    spamSuggested?: boolean
    variant?: 'toolbar' | 'bar'
    extraItems?: MailboxMenuItem[]
}>()

const { t } = useMailboxTranslations()
const confirm = useMailboxConfirm()
const choose = useMailboxChoice()
const { openNext, setOpenNext } = useOpenNextAfterArchive()

const moveTarget = ref<number | ''>('')

const junkAction = computed((): 'junk' | 'not_junk' | null => {
    if (props.folderRole === 'junk') {
        return 'not_junk'
    }

    if (props.folderRole === 'sent' || props.folderRole === 'drafts') {
        return null
    }

    return 'junk'
})

function act(action: string, extra: Record<string, unknown> = {}): void {
    if (!props.actionsUrl) {
        return
    }

    router.post(props.actionsUrl, { action, ids: [props.message.id], ...extra }, { preserveScroll: true, preserveState: true })
}

async function deleteAction(): Promise<string | null> {
    if (choose && (props.conversationCount ?? 0) > 1) {
        const choice = await choose({
            title: t('delete_conversation_title'),
            choices: [
                { value: 'delete', label: t('delete_this_message') },
                { value: 'delete_conversation', label: t('delete_whole_conversation'), destructive: true },
                { value: 'cancel', label: t('cancel') },
            ],
        })

        return choice === 'delete' || choice === 'delete_conversation' ? choice : null
    }

    if (props.confirmDelete && !(await confirm(t('message_delete_confirm')))) {
        return null
    }

    return 'delete'
}

async function remove(): Promise<void> {
    const action = await deleteAction()

    if (action) {
        act(action)
    }
}

function archive(): void {
    if (!openNext.value || !props.actionsUrl) {
        act('archive')

        return
    }

    router.post(props.actionsUrl, { action: 'archive', ids: [props.message.id], open_next: true })
}

async function moveAction(): Promise<string | null> {
    if (!choose || (props.conversationCount ?? 0) <= 1) {
        return 'move'
    }

    const choice = await choose({
        title: t('move_conversation_title'),
        choices: [
            { value: 'move', label: t('move_this_message') },
            { value: 'move_conversation', label: t('move_whole_conversation') },
            { value: 'cancel', label: t('cancel') },
        ],
    })

    return choice === 'move' || choice === 'move_conversation' ? choice : null
}

async function move(): Promise<void> {
    if (moveTarget.value === '') {
        return
    }

    const folderId = moveTarget.value
    const action = await moveAction()

    if (!action) {
        moveTarget.value = ''

        return
    }

    act(action, { folder_id: folderId })
}

function addContact(): void {
    if (props.contactUrl) {
        router.post(props.contactUrl, {}, { preserveScroll: true })
    }
}

const barButton = 'flex min-h-12 min-w-0 flex-1 flex-col items-center justify-center gap-0.5 rounded-md px-1 text-xs font-medium text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-400 dark:text-gray-200 dark:hover:bg-gray-800'

const barMenu = computed((): MailboxMenuItem[] => {
    const items: MailboxMenuItem[] = []

    if (props.composeUrl) {
        items.push({ key: 'reply_all', label: t('reply_all'), icon: 'reply-all', href: replyUrl('reply_all') })
    }

    if (props.actionsUrl) {
        if (junkAction.value) {
            const action = junkAction.value

            items.push({ key: action, label: t(junkLabel(action)), icon: junkIcon(action), onSelect: () => act(action) })
        }

        if (props.spamSuggested && junkAction.value === 'junk') {
            items.push({ key: 'not_junk', label: t('mark_not_junk'), icon: 'shield-check', onSelect: () => act('not_junk') })
        }

        items.push({ key: 'unread', label: t('mark_unread'), icon: 'mail', onSelect: () => act('unread') })
        items.push({ key: 'flag', label: flagLabel.value, icon: flagIcon.value, onSelect: toggleFlag })
    }

    if (props.contactUrl) {
        items.push(contactItem())
    }

    return [...items, ...(props.extraItems ?? [])]
})

const toolbarMenu = computed((): MailboxMenuItem[] => {
    const items: MailboxMenuItem[] = props.contactUrl ? [contactItem()] : []

    items.push(...(props.extraItems ?? []))

    if (props.actionsUrl) {
        items.push({
            key: 'open_next',
            label: t('open_next_after_archive'),
            title: t('open_next_after_archive_hint'),
            checked: openNext.value,
            onSelect: () => setOpenNext(!openNext.value),
        })
    }

    return items
})

const flagLabel = computed((): string => props.message.is_flagged ? t('unflag') : t('flag'))

const flagIcon = computed((): string => props.message.is_flagged ? 'flag-off' : 'flag')

function toggleFlag(): void {
    act(props.message.is_flagged ? 'unflag' : 'flag')
}

function junkLabel(action: 'junk' | 'not_junk'): string {
    return action === 'junk' ? 'mark_junk' : 'mark_not_junk'
}

function junkIcon(action: 'junk' | 'not_junk'): string {
    return action === 'junk' ? 'shield-alert' : 'shield-check'
}

function contactItem(): MailboxMenuItem {
    return { key: 'add_contact', label: t('add_contact'), icon: 'user-plus', onSelect: addContact }
}

function replyUrl(mode: string): string {
    const url = new URL(props.composeUrl ?? '', window.location.origin)

    url.searchParams.set('reply', String(props.message.id))
    url.searchParams.set('mode', mode)

    return `${url.pathname}${url.search}`
}
</script>

<template>
    <div v-if="variant === 'bar'" class="flex w-full min-w-0 items-stretch gap-1" data-mailbox-action-bar>
        <template v-if="composeUrl">
            <Link :href="replyUrl('reply')" :class="barButton" data-action="reply">
                <MailboxIcon name="reply" :size="20" />
                <span class="max-w-full truncate">{{ t('reply') }}</span>
            </Link>
            <Link :href="replyUrl('forward')" :class="barButton" data-action="forward">
                <MailboxIcon name="forward" :size="20" />
                <span class="max-w-full truncate">{{ t('forward') }}</span>
            </Link>
        </template>
        <template v-if="actionsUrl">
            <button type="button" :class="barButton" data-action="archive" @click="archive">
                <MailboxIcon name="archive" :size="20" />
                <span class="max-w-full truncate">{{ t('archive') }}</span>
            </button>
            <button type="button" :class="[barButton, 'text-red-700 dark:text-red-300']" data-action="delete" @click="remove">
                <MailboxIcon name="trash-2" :size="20" />
                <span class="max-w-full truncate">{{ t('delete') }}</span>
            </button>
        </template>
        <div v-if="barMenu.length" class="flex shrink-0 items-center [&>div>div[role=menu]]:bottom-full [&>div>div[role=menu]]:mb-1 [&>div>div[role=menu]]:mt-0">
            <OverflowMenu :items="barMenu" />
        </div>
    </div>
    <div v-else class="contents">
        <div v-if="composeUrl" :class="[ui.toolbar, 'min-w-0']" data-mailbox-action-group="reply">
            <Link :href="replyUrl('reply')" :class="ui.primaryButton" data-action="reply">
                <MailboxIcon name="reply" />
                {{ t('reply') }}
            </Link>
            <Link :href="replyUrl('reply_all')" :class="ui.button" data-action="reply_all">
                <MailboxIcon name="reply-all" />
                {{ t('reply_all') }}
            </Link>
            <Link :href="replyUrl('forward')" :class="ui.button" data-action="forward">
                <MailboxIcon name="forward" />
                {{ t('forward') }}
            </Link>
        </div>
        <div :class="[ui.toolbar, 'ml-auto min-w-0']" data-mailbox-action-group="organise">
            <template v-if="actionsUrl">
                <button type="button" :class="ui.button" data-action="archive" @click="archive">
                    <MailboxIcon name="archive" />
                    {{ t('archive') }}
                </button>
                <button type="button" :class="ui.button" data-action="unread" @click="act('unread')">
                    <MailboxIcon name="mail" />
                    {{ t('mark_unread') }}
                </button>
                <button type="button" :class="ui.button" data-action="flag" @click="toggleFlag">
                    <MailboxIcon :name="flagIcon" />
                    {{ flagLabel }}
                </button>
                <label class="inline-flex min-w-0 max-w-full items-center gap-1.5 text-gray-500 dark:text-gray-400">
                    <MailboxIcon name="folder-input" />
                    <select v-model="moveTarget" :class="[ui.select, 'min-w-0 max-w-full']" :aria-label="t('move_placeholder')" data-action="move" @change="move">
                        <option value="">{{ t('move_placeholder') }}</option>
                        <option v-for="folder in folders" :key="folder.id" :value="folder.id">{{ "\u00a0".repeat(folder.depth * 2) }}{{ folder.label }}</option>
                    </select>
                </label>
                <button v-if="junkAction" type="button" :class="ui.button" :data-action="junkAction" @click="act(junkAction)">
                    <MailboxIcon :name="junkIcon(junkAction)" />
                    {{ t(junkLabel(junkAction)) }}
                </button>
                <button v-if="spamSuggested && junkAction === 'junk'" type="button" :class="ui.button" data-action="not_junk" @click="act('not_junk')">
                    <MailboxIcon name="shield-check" />
                    {{ t('mark_not_junk') }}
                </button>
                <button type="button" :class="ui.dangerButton" data-action="delete" @click="remove">
                    <MailboxIcon name="trash-2" />
                    {{ t('delete') }}
                </button>
            </template>
            <slot />
            <OverflowMenu :items="toolbarMenu" />
        </div>
    </div>
</template>
