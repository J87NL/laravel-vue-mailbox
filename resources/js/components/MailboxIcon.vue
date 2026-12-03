<script setup lang="ts">
import { computed, h } from 'vue'
import { mailboxIcons } from '../icons'

const props = withDefaults(defineProps<{
    name: string
    size?: number
}>(), {
    size: 16,
})

const nodes = computed(() => (mailboxIcons[props.name] ?? mailboxIcons.file).map(([tag, attributes]) => h(tag, attributes)))
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        :width="size"
        :height="size"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="shrink-0"
        aria-hidden="true"
        :data-mailbox-icon="name"
    >
        <component :is="node" v-for="(node, index) in nodes" :key="index" />
    </svg>
</template>
