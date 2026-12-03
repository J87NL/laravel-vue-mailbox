<script setup lang="ts">
import { computed } from 'vue'
import ModalDialog from './ModalDialog.vue'
import { useMailboxTranslations } from '../translations'
import type { MailboxAttachment } from '../types'
import { ui } from '../ui'

const props = defineProps<{
    attachment: MailboxAttachment | null
}>()

const emit = defineEmits<{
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
            <a v-if="attachment" :href="attachment.url" :class="ui.primaryButton" data-autofocus>{{ t('download') }}</a>
            <button type="button" :class="ui.button" @click="emit('close')">{{ t('close') }}</button>
        </template>
    </ModalDialog>
</template>
