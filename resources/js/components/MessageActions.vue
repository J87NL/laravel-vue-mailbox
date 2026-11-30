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

function move(): void {
    if (moveTarget.value === '') {
        return
    }

    act('move', { folder_id: moveTarget.value })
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
        items.push({ key: 'reply_all', label: t('reply_all'), href: replyUrl('reply_all') })
    }

    if (props.actionsUrl) {
        if (junkAction.value) {
            const action = junkAction.value

            items.push({ key: action, label: t(action === 'junk' ? 'mark_junk' : 'mark_not_junk'), onSelect: () => act(action) })
        }

        if (props.spamSuggested && junkAction.value === 'junk') {
            items.push({ key: 'not_junk', label: t('mark_not_junk'), onSelect: () => act('not_junk') })
        }

        items.push({ key: 'unread', label: t('mark_unread'), onSelect: () => act('unread') })
        items.push({
            key: 'flag',
            label: props.message.is_flagged ? t('unflag') : t('flag'),
            onSelect: () => act(props.message.is_flagged ? 'unflag' : 'flag'),
        })
    }

    if (props.contactUrl) {
        items.push({ key: 'add_contact', label: t('add_contact'), onSelect: addContact })
    }

    return [...items, ...(props.extraItems ?? [])]
})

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
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 17 4 12 9 7" /><path d="M20 18v-2a4 4 0 0 0-4-4H4" /></svg>
                <span class="max-w-full truncate">{{ t('reply') }}</span>
            </Link>
            <Link :href="replyUrl('forward')" :class="barButton" data-action="forward">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 17 20 12 15 7" /><path d="M4 18v-2a4 4 0 0 1 4-4h12" /></svg>
                <span class="max-w-full truncate">{{ t('forward') }}</span>
            </Link>
        </template>
        <template v-if="actionsUrl">
            <button type="button" :class="barButton" data-action="archive" @click="archive">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="5" x="2" y="3" rx="1" /><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8" /><path d="M10 12h4" /></svg>
                <span class="max-w-full truncate">{{ t('archive') }}</span>
            </button>
            <button type="button" :class="[barButton, 'text-red-700 dark:text-red-300']" data-action="delete" @click="remove">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18" /><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" /><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" /></svg>
                <span class="max-w-full truncate">{{ t('delete') }}</span>
            </button>
        </template>
        <div v-if="barMenu.length" class="flex shrink-0 items-center [&>div>div[role=menu]]:bottom-full [&>div>div[role=menu]]:mb-1 [&>div>div[role=menu]]:mt-0">
            <OverflowMenu :items="barMenu" />
        </div>
    </div>
    <div v-else class="contents">
        <template v-if="composeUrl">
            <Link :href="replyUrl('reply')" :class="ui.primaryButton">{{ t('reply') }}</Link>
            <Link :href="replyUrl('reply_all')" :class="ui.button">{{ t('reply_all') }}</Link>
            <Link :href="replyUrl('forward')" :class="ui.button">{{ t('forward') }}</Link>
        </template>
        <template v-if="actionsUrl">
            <button type="button" :class="ui.button" @click="archive">{{ t('archive') }}</button>
            <label class="inline-flex items-center gap-1.5 text-sm" :title="t('open_next_after_archive_hint')">
                <input
                    type="checkbox"
                    class="rounded border-gray-300 dark:border-gray-600"
                    :checked="openNext"
                    @change="setOpenNext(($event.target as HTMLInputElement).checked)"
                >
                {{ t('open_next_after_archive') }}
            </label>
            <button v-if="junkAction" type="button" :class="ui.button" @click="act(junkAction)">{{ t(junkAction === 'junk' ? 'mark_junk' : 'mark_not_junk') }}</button>
            <button v-if="spamSuggested && junkAction === 'junk'" type="button" :class="ui.button" @click="act('not_junk')">{{ t('mark_not_junk') }}</button>
            <button type="button" :class="ui.dangerButton" @click="remove">{{ t('delete') }}</button>
            <button type="button" :class="ui.button" @click="act('unread')">{{ t('mark_unread') }}</button>
            <button type="button" :class="ui.button" @click="act(message.is_flagged ? 'unflag' : 'flag')">
                {{ message.is_flagged ? t('unflag') : t('flag') }}
            </button>
            <select v-model="moveTarget" :class="ui.select" :aria-label="t('move_placeholder')" @change="move">
                <option value="">{{ t('move_placeholder') }}</option>
                <option v-for="folder in folders" :key="folder.id" :value="folder.id">{{ "\u00a0".repeat(folder.depth * 2) }}{{ folder.label }}</option>
            </select>
        </template>
        <button v-if="contactUrl" type="button" :class="ui.button" @click="addContact">{{ t('add_contact') }}</button>
    </div>
</template>
