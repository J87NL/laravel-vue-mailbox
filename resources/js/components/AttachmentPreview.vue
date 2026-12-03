<script setup lang="ts">
import { computed } from 'vue'
import ModalDialog from './ModalDialog.vue'
import { useMailboxTranslations } from '../translations'
import type { MailboxAttachment, MailboxAttachmentAction } from '../types'
import { ui } from '../ui'

const props = defineProps<{
    actions: MailboxAttachmentAction[]
    attachment: MailboxAttachment | null
}>()

const emit = defineEmits<{
    action: [action: MailboxAttachmentAction, attachment: MailboxAttachment]
    close: []
}>()

const { t } = useMailboxTranslations()

const name = computed((): string => props.attachment?.filename ?? t('attachment'))

const isPdf = computed((): boolean => (props.attachment?.content_type ?? '').toLowerCase().startsWith('application/pdf'))
</script>

<template>
    <ModalDialog :open="attachment?.preview_url != null" :title="name" size="large" @close="emit('close')">
        <template v-if="attachment?.preview_url">
            <iframe
                v-if="isPdf"
                :src="attachment.preview_url"
                :title="name"
                class="min-h-0 w-full flex-1 rounded-md border border-gray-200 dark:border-gray-700"
                data-mailbox-attachment-preview
            />
            <div v-else class="flex min-h-0 flex-1 items-center justify-center overflow-auto">
                <img :src="attachment.preview_url" :alt="name" class="max-h-full max-w-full object-contain" data-mailbox-attachment-preview>
            </div>
        </template>

        <template #footer>
            <template v-if="attachment?.actions_url">
                <button
                    v-for="action in actions"
                    :key="action.key"
                    type="button"
                    :class="ui.button"
                    @click="emit('action', action, attachment)"
                >{{ action.label }}</button>
            </template>
            <a v-if="attachment" :href="attachment.url" :class="ui.primaryButton" data-autofocus>{{ t('download') }}</a>
            <button type="button" :class="ui.button" @click="emit('close')">{{ t('close') }}</button>
        </template>
    </ModalDialog>
</template>
