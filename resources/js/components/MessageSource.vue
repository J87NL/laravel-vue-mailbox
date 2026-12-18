<script setup lang="ts">
import { ref, watch } from 'vue'
import ModalDialog from './ModalDialog.vue'
import { useMailboxTranslations } from '../translations'
import { ui } from '../ui'

// Shown inside the app rather than in a new tab: a web app on a phone's home screen cannot open a new tab, and
// a browser offers a text response with a file name as a download.
const props = defineProps<{
    open: boolean
    url: string
}>()

const emit = defineEmits<{
    close: []
}>()

const { t } = useMailboxTranslations()

const source = ref<string | null>(null)
const failure = ref<string | null>(null)
let request: AbortController | null = null

function downloadUrl(): string {
    const url = new URL(props.url, window.location.href)

    url.searchParams.set('download', '1')

    return url.toString()
}

async function load(): Promise<void> {
    request?.abort()
    request = new AbortController()
    source.value = null
    failure.value = null

    try {
        const response = await fetch(props.url, {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/plain',
                'X-Requested-With': 'XMLHttpRequest',
            },
            signal: request.signal,
        })
        const text = await response.text()

        if (!response.ok || !(response.headers.get('Content-Type') ?? '').startsWith('text/plain')) {
            failure.value = response.status === 410 && text !== '' ? text : t('show_original_failed')

            return
        }

        source.value = text
    } catch (error) {
        if (!(error instanceof DOMException && error.name === 'AbortError')) {
            failure.value = t('show_original_failed')
        }
    }
}

watch(() => [props.open, props.url] as const, ([open]) => {
    if (open) {
        void load()
    } else {
        request?.abort()
    }
}, { immediate: true })
</script>

<template>
    <ModalDialog :open="open" :title="t('show_original')" size="large" @close="emit('close')">
        <p v-if="failure" class="text-sm text-red-700 dark:text-red-400" role="alert" data-mailbox-source-failure>{{ failure }}</p>
        <p v-else-if="source === null" class="text-sm text-gray-600 dark:text-gray-300" role="status">{{ t('show_original_loading') }}</p>
        <pre
            v-else
            class="min-h-0 flex-1 overflow-auto rounded-md border border-gray-200 bg-gray-50 p-3 font-mono text-xs break-all whitespace-pre-wrap text-gray-900 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100"
            tabindex="0"
            data-mailbox-source
        >{{ source }}</pre>

        <template #footer>
            <a :href="downloadUrl()" :class="ui.button" download data-mailbox-source-download>{{ t('show_original_download') }}</a>
            <button type="button" :class="ui.primaryButton" data-autofocus @click="emit('close')">{{ t('close') }}</button>
        </template>
    </ModalDialog>
</template>
