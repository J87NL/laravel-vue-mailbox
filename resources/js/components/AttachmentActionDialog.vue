<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed, useId, watch } from 'vue'
import ModalDialog from './ModalDialog.vue'
import { useMailboxTranslations } from '../translations'
import type { MailboxAttachment, MailboxAttachmentAction } from '../types'
import { ui } from '../ui'

const props = defineProps<{
    action: MailboxAttachmentAction | null
    attachment: MailboxAttachment | null
}>()

const emit = defineEmits<{
    close: []
}>()

const { t } = useMailboxTranslations()

const selectId = useId()
const errorId = useId()

const form = useForm({
    action: '',
    target: '',
})

const open = computed((): boolean => props.action !== null && props.attachment?.actions_url != null)

watch(open, (isOpen) => {
    if (!isOpen || !props.action) {
        return
    }

    form.clearErrors()
    form.action = props.action.key
    form.target = props.action.targets[0]?.value ?? ''
})

function submit(): void {
    const url = props.attachment?.actions_url

    if (!url) {
        return
    }

    form.post(url, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit('close'),
    })
}
</script>

<template>
    <ModalDialog :open="open" :title="action?.label ?? ''" @close="emit('close')">
        <form v-if="action && attachment" class="flex flex-col gap-3" data-mailbox-attachment-action @submit.prevent="submit">
            <p :class="[ui.muted, 'break-words [overflow-wrap:anywhere]']">{{ attachment.filename ?? t('attachment') }}</p>
            <label :for="selectId" class="text-sm font-medium">{{ action.target_label }}</label>
            <select
                :id="selectId"
                v-model="form.target"
                :class="[ui.select, 'w-full']"
                :aria-invalid="form.errors.target ? 'true' : undefined"
                :aria-describedby="form.errors.target ? errorId : undefined"
                data-autofocus
            >
                <option v-for="target in action.targets" :key="target.value" :value="target.value">{{ target.label }}</option>
            </select>
            <p v-if="form.errors.target" :id="errorId" class="text-sm text-red-600 dark:text-red-400">{{ form.errors.target }}</p>
            <div :class="[ui.toolbar, 'justify-end']">
                <button type="button" :class="ui.button" @click="emit('close')">{{ t('cancel') }}</button>
                <button type="submit" :class="ui.primaryButton" :disabled="form.processing || form.target === ''">{{ action.label }}</button>
            </div>
        </form>
    </ModalDialog>
</template>
