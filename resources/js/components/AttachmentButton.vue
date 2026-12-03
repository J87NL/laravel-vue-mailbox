<script setup lang="ts">
import { computed } from 'vue'
import MailboxIcon from './MailboxIcon.vue'
import { actionIcon, attachmentIcon } from '../icons'
import { useMailboxTranslations } from '../translations'
import type { MailboxAttachment, MailboxAttachmentAction } from '../types'
import { ui } from '../ui'

const props = defineProps<{
    actions: MailboxAttachmentAction[]
    attachment: MailboxAttachment
}>()

const emit = defineEmits<{
    action: [action: MailboxAttachmentAction, attachment: MailboxAttachment]
    open: [event: MouseEvent, attachment: MailboxAttachment]
}>()

const { t } = useMailboxTranslations()

const name = computed((): string => props.attachment.filename ?? t('attachment'))

const visibleActions = computed((): MailboxAttachmentAction[] => props.attachment.actions_url ? props.actions : [])

const segment = 'relative focus-visible:z-10 max-md:min-h-11'

function actionShape(index: number): string {
    return index === visibleActions.value.length - 1
        ? 'rounded-l-none border-l-0 max-md:rounded-r-full'
        : 'rounded-none border-l-0'
}
</script>

<template>
    <div class="inline-flex max-w-full min-w-0" role="group" :aria-label="name" data-mailbox-attachment-group>
        <a
            :href="attachment.url"
            :class="[ui.button, segment, 'max-w-full min-w-0 shrink!', visibleActions.length ? 'rounded-r-none max-md:rounded-l-full' : 'max-md:rounded-full']"
            :title="attachment.preview_url ? t('preview') : t('download')"
            :aria-haspopup="attachment.preview_url ? 'dialog' : undefined"
            data-mailbox-attachment
            @click="emit('open', $event, attachment)"
        >
            <MailboxIcon :name="attachmentIcon(attachment.content_type, attachment.filename)" />
            <span class="min-w-0 truncate">{{ name }}</span>
        </a>
        <button
            v-for="(action, index) in visibleActions"
            :key="action.key"
            type="button"
            :class="[ui.button, segment, 'shrink-0 px-2! max-md:min-w-11', actionShape(index)]"
            :title="action.label"
            :aria-label="`${action.label}: ${name}`"
            aria-haspopup="dialog"
            data-mailbox-attachment-action-button
            @click="emit('action', action, attachment)"
        >
            <MailboxIcon :name="actionIcon(action.icon)" />
        </button>
    </div>
</template>
