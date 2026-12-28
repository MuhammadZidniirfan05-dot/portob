<script setup>
defineProps({
    tag: { type: String, default: '' },
    title: { type: String, required: true },
    accent: { type: String, default: '' },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <div class="page-header bg-micro-grid">
        <div class="wrap hero-enter">
            <div v-if="tag" class="eyebrow">{{ tag }}</div>
            <h1>
                {{ title }} <em v-if="accent">{{ accent }}</em>
            </h1>
            <p v-if="subtitle">{{ subtitle }}</p>
        </div>
    </div>
</template>
