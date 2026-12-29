<script setup>
import { computed, ref } from 'vue';
import { CheckCircle2, ChevronDown, CalendarDays, MessageSquareText } from 'lucide-vue-next';

const props = defineProps({
    items: { type: Array, default: () => [] },
    responderName: { type: String, default: 'Bambang Supradono' },
});

const selectedCategory = ref('Semua');
const openIds = ref({});

const availableCategories = computed(() => {
    const seen = new Set();
    for (const item of props.items) {
        const cat = (item.category || '').trim();
        if (cat) {
            seen.add(cat);
        }
    }
    return Array.from(seen);
});

const filteredItems = computed(() => {
    if (selectedCategory.value === 'Semua') {
        return props.items;
    }
    return props.items.filter((item) => (item.category || '').trim() === selectedCategory.value);
});

function toggleResponse(id) {
    openIds.value = {
        ...openIds.value,
        [id]: !openIds.value[id],
    };
}

function initials(name) {
    return (name || 'W')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}
</script>

<template>
    <div v-if="items.length">
        <div v-if="availableCategories.length" class="chips" role="group" aria-label="Filter bidang aspirasi">
            <button
                type="button"
                :aria-pressed="selectedCategory === 'Semua'"
                @click="selectedCategory = 'Semua'"
            >
                Semua
            </button>
            <button
                v-for="cat in availableCategories"
                :key="cat"
                type="button"
                :aria-pressed="selectedCategory === cat"
                @click="selectedCategory = cat"
            >
                {{ cat }}
            </button>
        </div>

        <div class="answered-aspirations-grid">
            <article
                v-for="item in filteredItems"
                :key="item.id"
                :class="['card', 'aspiration-card', 'shadow-ambient', { 'is-open': !!openIds[item.id] }]"
            >
                <div class="aspiration-card-top">
                    <span class="aspiration-cat">{{ item.category || 'Aspirasi' }}</span>
                    <span class="aspiration-status">
                        <CheckCircle2 />
                        Terjawab
                    </span>
                </div>

                <div class="aspiration-question">
                    <h3>{{ item.subject }}</h3>
                    <p class="aspiration-msg">&ldquo;{{ item.message }}&rdquo;</p>
                </div>

                <div class="aspiration-sender">
                    <span class="aspiration-avatar" aria-hidden="true">{{ initials(item.sender_name) }}</span>
                    <div class="aspiration-sender-info">
                        <strong>{{ item.sender_name }}</strong>
                        <small v-if="item.responded_at">
                            <CalendarDays />
                            {{ item.responded_at }}
                        </small>
                    </div>
                </div>

                <div class="aspiration-footer">
                    <button
                        type="button"
                        class="aspiration-toggle"
                        :aria-expanded="!!openIds[item.id]"
                        @click="toggleResponse(item.id)"
                    >
                        <span class="aspiration-toggle-label">
                            <MessageSquareText />
                            {{ openIds[item.id] ? 'Tutup Tanggapan' : 'Lihat Tanggapan' }}
                        </span>
                        <ChevronDown class="aspiration-chevron" />
                    </button>

                    <div v-if="openIds[item.id]" class="aspiration-reply">
                        <div class="aspiration-reply-head">
                            <img src="/logo-bs.webp" alt="" class="aspiration-reply-logo" />
                            <div>
                                <span class="aspiration-reply-tag">Tanggapan Resmi</span>
                                <strong>{{ responderName }}</strong>
                            </div>
                        </div>
                        <p>{{ item.response }}</p>
                    </div>
                </div>
            </article>
        </div>
    </div>
    <div v-else class="empty">
        <p>Belum ada aspirasi terjawab yang ditampilkan.</p>
    </div>
</template>
