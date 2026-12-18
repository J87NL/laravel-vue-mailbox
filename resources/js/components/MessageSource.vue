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
    gone: []
}>()

// Several megabytes of attachments in one text node make a phone slow; the download has everything.
const MAX_SHOWN = 500_000

const { t } = useMailboxTranslations()

const source = ref<string | null>(null)
const truncated = ref(false)
const failure = ref<string | null>(null)
// A web app on the home screen of an iPhone cannot hand a download to the system, so it gets no download link.
const standalone = typeof window !== 'undefined'
    && (window.matchMedia('(display-mode: standalone)').matches || (navigator as Navigator & { standalone?: boolean }).standalone === true)
let request: AbortController | null = null

function downloadUrl(): string {
    const url = new URL(props.url, window.location.href)

    url.searchParams.set('download', '1')

    return url.toString()
}

async function load(): Promise<void> {
    request?.abort()
    const controller = new AbortController()
    request = controller
    source.value = null
    truncated.value = false
    failure.value = null

    try {
        const response = await fetch(props.url, {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/plain',
                'X-Requested-With': 'XMLHttpRequest',
            },
            signal: controller.signal,
        })
        const text = await response.text()

        // A newer load or a close took over while this one was reading.
        if (request !== controller) {
            return
        }

        if (!(response.headers.get('Content-Type') ?? '').startsWith('text/plain')) {
            failure.value = t('show_original_failed')
        } else if (response.status === 410) {
            failure.value = text
            emit('gone')
        } else if (!response.ok) {
            failure.value = t('show_original_failed')
        } else {
            truncated.value = text.length > MAX_SHOWN
            source.value = truncated.value ? text.slice(0, MAX_SHOWN) : text
        }
    } catch (error) {
        if (request === controller && !(error instanceof DOMException && error.name === 'AbortError')) {
            failure.value = t('show_original_failed')
        }
    }
}

watch(() => [props.open, props.url] as const, ([open]) => {
    if (open) {
        void load()
    } else {
        request?.abort()
        request = null
    }
}, { immediate: true })
</script>

<template>
    <ModalDialog :open="open" :title="t('show_original')" size="large" @close="emit('close')">
        <p v-if="failure" class="text-sm text-red-700 dark:text-red-400" role="alert" data-mailbox-source-failure>{{ failure }}</p>
        <p v-else-if="source === null" class="text-sm text-gray-600 dark:text-gray-300" role="status">{{ t('show_original_loading') }}</p>
        <p v-if="truncated" class="mb-2 text-sm text-gray-600 dark:text-gray-300" data-mailbox-source-truncated>{{ t('show_original_truncated') }}</p>
        <pre
            v-if="!failure && source !== null"
            class="min-h-0 flex-1 overflow-auto rounded-md border border-gray-200 bg-gray-50 p-3 font-mono text-xs whitespace-pre-wrap text-gray-900 [overflow-wrap:anywhere] dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100"
            tabindex="0"
            data-mailbox-source
        >{{ source }}</pre>

        <template #footer>
            <a v-if="!standalone" :href="downloadUrl()" :class="ui.button" download data-mailbox-source-download>{{ t('show_original_download') }}</a>
            <button type="button" :class="ui.primaryButton" data-autofocus @click="emit('close')">{{ t('close') }}</button>
        </template>
    </ModalDialog>
</template>
