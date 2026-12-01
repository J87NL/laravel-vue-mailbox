<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import Form from '@form-builder/components/Form.vue'
import type { FormSchema } from '@form-builder/types/form-builder'
import TableBuilder from '@table-builder/components/TableBuilder.vue'
import type { TableData } from '@table-builder/types/table-builder'
import { useMailboxConfirm } from '@mailbox/confirm'
import { useMailboxPagePadding } from '@mailbox/padding'
import { useMailboxTranslations } from '@mailbox/translations'
import { ui } from '@mailbox/ui'

const props = defineProps<{
    accessForm: FormSchema | null
    accessOpen?: boolean
    accessTable: TableData | null
    backUrl: string
    destroyUrl: string | null
    form: FormSchema
    spamAllowlistForm?: FormSchema | null
    spamAllowlistTable?: TableData | null
    templateCreateUrl?: string | null
    templatesTable?: TableData | null
    title: string
}>()

const { t } = useMailboxTranslations()
const confirm = useMailboxConfirm()
const padded = useMailboxPagePadding()
const page = usePage()
const accessError = computed(() => (page.props.errors as Record<string, string> | undefined)?.accessor ?? null)

async function destroy(): Promise<void> {
    if (!props.destroyUrl || !(await confirm(t('mailbox_delete_confirm')))) {
        return
    }

    router.delete(props.destroyUrl)
}
</script>

<template>
    <Head :title="title" />

    <div class="flex h-full flex-1 flex-col gap-4" :class="{ 'p-4': padded }">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold">{{ title }}</h1>
            <div :class="ui.toolbar">
                <button v-if="destroyUrl" type="button" :class="ui.dangerButton" @click="destroy">{{ t('delete') }}</button>
                <Link :href="backUrl" :class="ui.button">{{ t('back') }}</Link>
            </div>
        </div>

        <section :class="ui.panel">
            <Form :schema="form" />
        </section>

        <section v-if="templatesTable" :class="ui.panel">
            <div class="mb-4 flex items-start justify-between gap-4">
                <div>
                    <h2 class="mb-1 text-lg font-semibold">{{ t('templates') }}</h2>
                    <p :class="ui.muted">{{ t('templates_help') }}</p>
                </div>
                <Link v-if="templateCreateUrl" :href="templateCreateUrl" :class="ui.button">{{ t('new_template') }}</Link>
            </div>
            <TableBuilder :table="templatesTable" :confirm="confirm" />
        </section>

        <section v-if="spamAllowlistTable && spamAllowlistForm" :class="ui.panel">
            <h2 class="mb-1 text-lg font-semibold">{{ t('spam_allowlist') }}</h2>
            <p :class="[ui.muted, 'mb-4']">{{ t('spam_allowlist_help') }}</p>
            <TableBuilder :table="spamAllowlistTable" :confirm="confirm" />
            <div class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-700">
                <Form :schema="spamAllowlistForm" />
            </div>
        </section>

        <section v-if="accessTable" :class="ui.panel">
            <h2 class="mb-1 text-lg font-semibold">{{ t('access') }}</h2>
            <p :class="[ui.muted, 'mb-4']">{{ t('access_help') }}</p>
            <p v-if="accessOpen" class="mb-3 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100" role="note">{{ t('access_open') }}</p>
            <p v-if="accessError" class="mb-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">{{ accessError }}</p>
            <TableBuilder :table="accessTable" :confirm="confirm" />
            <div v-if="accessForm" class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-700">
                <Form :schema="accessForm" />
            </div>
        </section>
    </div>
</template>
