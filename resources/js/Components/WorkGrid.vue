<script setup>
import { Link } from '@inertiajs/vue3';
import { CalendarDays, Tag } from 'lucide-vue-next';

defineProps({
    items: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <div class="grid">
        <Link
            v-for="p in items"
            :key="p.slug"
            :href="`/kerja-konkrit/${p.slug}`"
            class="card work shadow-ambient"
        >
            <div class="cover">
                <img
                    :src="p.image_url || '/foto/jateng-lawang-sewu.webp'"
                    :alt="p.title"
                    loading="lazy"
                    width="678"
                    height="372"
                />
                <span v-if="p.category" class="badge">{{ p.category }}</span>
            </div>
            <div class="work-text">
                <div class="meta">
                    <span v-if="p.published_at">
                        <CalendarDays />
                        {{ p.published_at }}
                    </span>
                    <template v-if="p.published_at && p.category">
                        <span class="divider"></span>
                    </template>
                    <span v-if="p.category">
                        <Tag />
                        {{ p.category }}
                    </span>
                </div>
                <h3>{{ p.title }}</h3>
                <p v-if="p.summary">{{ p.summary }}</p>
            </div>
        </Link>
    </div>
</template>
