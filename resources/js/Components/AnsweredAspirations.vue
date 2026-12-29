<script setup>
import { computed, ref } from 'vue';
import { CheckCircle2, MessageSquareQuote, CornerDownRight, CalendarDays } from 'lucide-vue-next';

const props = defineProps({
    items: { type: Array, default: () => [] },
    responderName: { type: String, default: 'Bambang Supradono' },
});

const selectedCategory = ref('Semua');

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
</script>

<template>
    <div v-if="items.length">
        <div v-if="availableCategories.length" class="filters" role="tablist" aria-label="Filter bidang aspirasi">
            <button
                type="button"
                role="tab"
                :aria-selected="selectedCategory === 'Semua'"
                :class="{ active: selectedCategory === 'Semua' }"
                @click="selectedCategory = 'Semua'"
            >
                Semua
            </button>
            <button
                v-for="cat in availableCategories"
                :key="cat"
                type="button"
                role="tab"
                :aria-selected="selectedCategory === cat"
                :class="{ active: selectedCategory === cat }"
                @click="selectedCategory = cat"
            >
                {{ cat }}
            </button>
        </div>

        <div class="answered-aspirations-grid">
            <article v-for="item in filteredItems" :key="item.id" class="card aspiration-card shadow-ambient">
                <div class="aspiration-card-top">
                    <span class="aspiration-cat">{{ item.category || 'Aspirasi' }}</span>
                    <span class="aspiration-status">
                        <CheckCircle2 />
                        Terjawab
                    </span>
                </div>

                <div class="aspiration-question">
                    <h3>{{ item.subject }}</h3>
                    <p class="aspiration-msg">{{ item.message }}</p>
                    <div class="aspiration-sender">
                        <MessageSquareQuote />
                        <span>{{ item.sender_name }}</span>
                        <template v-if="item.responded_at">
                            <span class="aspiration-dot">&middot;</span>
                            <CalendarDays />
                            <span>{{ item.responded_at }}</span>
                        </template>
                    </div>
                </div>

                <div class="aspiration-reply">
                    <div class="aspiration-reply-head">
                        <CornerDownRight />
                        <span>Tanggapan {{ responderName }}</span>
                    </div>
                    <p>{{ item.response }}</p>
                </div>
            </article>
        </div>
    </div>
    <div v-else class="empty">
        <p>Belum ada aspirasi terjawab yang ditampilkan.</p>
    </div>
</template>
