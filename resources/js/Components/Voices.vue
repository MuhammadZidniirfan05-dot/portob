<script setup>
import { computed } from 'vue';

const props = defineProps({
    testimonials: {
        type: Array,
        default: () => [],
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const displayItems = computed(() => {
    if (!props.testimonials.length) return [];
    if (!props.compact) return props.testimonials;

    const base = props.testimonials.slice(0, 3);
    return base.length >= 2 ? [...base, ...base] : base;
});

function initials(name) {
    return (name || 'W')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((n) => n[0].toUpperCase())
        .join('');
}
</script>

<template>
    <div v-if="displayItems.length" :class="{ carousel: compact && testimonials.length >= 2 }">
        <div
            :class="
                compact && testimonials.length >= 2
                    ? 'marquee-track-left'
                    : 'grid'
            "
        >
            <figure
                v-for="(t, i) in displayItems"
                :key="`${t.id}-${i}`"
                class="voice-card quote"
                :aria-hidden="compact && i >= Math.min(3, testimonials.length) ? true : undefined"
            >
                <div class="voice-body">
                    <blockquote>{{ t.quote }}</blockquote>
                </div>

                <figcaption class="voice-footer">
                    <span class="voice-quote-mark" aria-hidden="true">“</span>

                    <div class="voice-ribbon">
                        <div class="voice-meta">
                            <strong>{{ t.name }}</strong>
                            <small v-if="t.role">{{ t.role }}</small>
                        </div>

                        <div class="voice-avatar">
                            <img
                                v-if="t.photo_url"
                                :src="t.photo_url"
                                :alt="t.name"
                                loading="lazy"
                            />
                            <span v-else>{{ initials(t.name) }}</span>
                        </div>
                    </div>
                </figcaption>
            </figure>
        </div>
    </div>

    <div v-else class="empty">
        <p>Belum ada suara warga yang dipublikasikan.</p>
    </div>
</template>
