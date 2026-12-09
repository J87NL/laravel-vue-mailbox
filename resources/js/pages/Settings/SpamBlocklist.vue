<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import Form from '@form-builder/components/Form.vue'
import type { FormSchema } from '@form-builder/types/form-builder'
import TableBuilder from '@table-builder/components/TableBuilder.vue'
import type { TableData } from '@table-builder/types/table-builder'
import ModalDialog from '@mailbox/components/ModalDialog.vue'
import { useMailboxConfirm } from '@mailbox/confirm'
import { useMailboxPagePadding } from '@mailbox/padding'
import { useMailboxTranslations } from '@mailbox/translations'
import { ui } from '@mailbox/ui'

const props = defineProps<{
    backUrl: string
    closeUrl: string
    createUrl: string
    destroyUrl: string | null
    form: FormSchema | null
    formTitle: string
    table: TableData
}>()

const { t } = useMailboxTranslations()
const confirm = useMailboxConfirm()
const padded = useMailboxPagePadding()

function close(): void {
    router.visit(props.closeUrl, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    })
}

async function destroy(): Promise<void> {
    if (!props.destroyUrl || !(await confirm(t('spam_blocklist_delete_confirm')))) {
        return
    }

    router.delete(props.destroyUrl, { preserveScroll: true })
}
</script>

<template>
    <Head :title="t('spam_blocklist')" />

    <div class="flex h-full flex-1 flex-col gap-4" :class="{ 'p-4': padded }">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold">{{ t('spam_blocklist') }}</h1>
                <p :class="ui.muted">{{ t('spam_blocklist_intro') }}</p>
            </div>
            <div :class="ui.toolbar">
                <Link :href="backUrl" :class="ui.button">{{ t('back') }}</Link>
                <Link :href="createUrl" :class="ui.primaryButton" preserve-scroll preserve-state data-mailbox-spam-blocklist-create>{{ t('spam_blocklist_add') }}</Link>
            </div>
        </div>

        <div :class="ui.panel">
            <TableBuilder :table="table" :confirm="confirm" />
        </div>

        <ModalDialog :open="form !== null" :title="formTitle" @close="close">
            <Form v-if="form" :schema="form" />

            <template v-if="destroyUrl" #footer>
                <button type="button" :class="ui.dangerButton" data-mailbox-spam-blocklist-delete @click="destroy">{{ t('delete') }}</button>
            </template>
        </ModalDialog>
    </div>
</template>
