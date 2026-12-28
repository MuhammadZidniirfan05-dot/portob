<script setup>
import { computed } from 'vue';
import DOMPurify from 'dompurify';

const props = defineProps({
    html: {
        type: String,
        default: '',
    },
});

const sanitizedHtml = computed(() => {
    if (!props.html) {
        return '';
    }

    return DOMPurify.sanitize(props.html, {
        USE_PROFILES: { html: true },
        ADD_ATTR: ['target', 'rel'],
    });
});
</script>

<template>
    <div class="rich" v-html="sanitizedHtml" />
</template>
