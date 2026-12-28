<script setup>
import { computed } from 'vue';
import { Clock3, MapPin } from 'lucide-vue-next';

const props = defineProps({
    schedules: {
        type: Array,
        default: () => [],
    },
    compact: {
        type: Boolean,
        default: false,
    },
    filter: {
        type: String,
        default: 'Semua',
    },
});

function statusLabel(status) {
    if (status === 'upcoming') return 'Mendatang';
    if (status === 'completed') return 'Selesai';
    if (status === 'cancelled') return 'Dibatalkan';
    return status || 'Mendatang';
}

function dayNumber(isoDate) {
    if (!isoDate) return '--';
    return isoDate.slice(-2);
}

function monthYear(isoDate) {
    if (!isoDate) return '';
    try {
        return new Intl.DateTimeFormat('id-ID', { month: 'short', year: 'numeric' }).format(
            new Date(`${isoDate}T00:00:00`),
        );
    } catch {
        return isoDate;
    }
}

const items = computed(() => {
    const mapped = props.schedules.map((s) => ({
        ...s,
        statusLabel: statusLabel(s.status),
    }));

    if (props.compact) {
        return mapped.filter((s) => s.statusLabel === 'Mendatang').slice(0, 3);
    }

    return mapped.filter((s) => props.filter === 'Semua' || s.statusLabel === props.filter);
});
</script>

<template>
    <div class="agenda">
        <article v-for="s in items" :key="s.id" class="card event">
            <time :datetime="s.event_date_iso">
                <b>{{ dayNumber(s.event_date_iso) }}</b>
                <span>{{ monthYear(s.event_date_iso) }}</span>
            </time>
            <div class="event-text">
                <h3>{{ s.title }}</h3>
                <div class="meta">
                    <span v-if="s.start_time">
                        <Clock3 />
                        {{ s.start_time }}<template v-if="s.end_time"> – {{ s.end_time }}</template> WIB
                    </span>
                    <span v-if="s.location">
                        <MapPin />
                        {{ s.location }}
                    </span>
                </div>
                <p v-if="!compact && s.description">{{ s.description }}</p>
            </div>
            <span :class="['badge', s.statusLabel]">{{ s.statusLabel }}</span>
        </article>

        <p v-if="!items.length" class="empty">
            Belum ada kegiatan {{ filter === 'Selesai' ? 'yang selesai' : 'mendatang' }}.
        </p>
    </div>
</template>
