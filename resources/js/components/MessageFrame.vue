<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useMailboxTranslations } from '../translations'

const props = withDefaults(defineProps<{
    html: string
    imageOrigin: string
    remoteImages: boolean
    fill?: boolean
}>(), {
    fill: false,
})

const emit = defineEmits<{
    escape: []
}>()

const { t } = useMailboxTranslations()

const MOBILE_QUERY = '(width < 48rem)'

const frame = ref<HTMLIFrameElement | null>(null)

const height = ref(400)

let observer: ResizeObserver | null = null

const imageSources = computed(() => props.remoteImages ? '* data:' : `data: ${props.imageOrigin}`)

const srcdoc = computed(() => `<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; img-src ${imageSources.value}; style-src 'unsafe-inline'; font-src data:">
<base target="_blank">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>html{-webkit-text-size-adjust:100%}body{margin:0;font-family:system-ui,sans-serif;font-size:14px;line-height:1.5;color:#111;word-wrap:break-word;overflow-wrap:break-word;word-break:break-word}img{max-width:100%!important;height:auto}table{max-width:100%!important}td,th{word-break:break-word}pre{white-space:pre-wrap}</style>
</head>
<body>${props.html}<style>html,body{height:auto!important;min-height:0!important;max-height:none!important}</style></body>
</html>`)

function availableHeight(): number {
    // On a phone the page scrolls and a fixed action bar covers the bottom, so stretching the frame to the
    // viewport would push the attachments and the controls below it out of sight.
    if (!frame.value || window.matchMedia(MOBILE_QUERY).matches) {
        return 0
    }

    const top = frame.value.getBoundingClientRect().top + window.scrollY

    return window.innerHeight - top - 24
}

function resize(): void {
    const body = frame.value?.contentDocument?.body
    const view = frame.value?.contentWindow

    if (!body || !view) {
        return
    }

    const content = body.scrollHeight
    const overflowing = content > view.innerHeight
    const needed = overflowing ? content + 24 : Math.min(height.value, content + 24)

    height.value = Math.max(320, needed, availableHeight())
}

function onWindowResize(): void {
    resize()
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        emit('escape')
    }
}

function observe(): void {
    frame.value?.contentDocument?.addEventListener('keydown', onKeydown)
    observer?.disconnect()
    observer = null

    if (props.fill) {
        return
    }

    resize()

    const body = frame.value?.contentDocument?.body

    if (!body || typeof ResizeObserver === 'undefined') {
        return
    }

    observer = new ResizeObserver(() => resize())
    observer.observe(body)
}

onMounted(() => {
    window.addEventListener('resize', onWindowResize)
})

onBeforeUnmount(() => {
    window.removeEventListener('resize', onWindowResize)
    observer?.disconnect()
})
</script>

<template>
    <iframe
        ref="frame"
        :srcdoc="srcdoc"
        sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
        referrerpolicy="no-referrer"
        class="w-full rounded-md border-0 bg-white"
        :class="{ 'h-full min-h-0 flex-1': fill }"
        :style="fill ? undefined : { height: `${height}px` }"
        :title="t('message_frame_title')"
        @load="observe"
    />
</template>
