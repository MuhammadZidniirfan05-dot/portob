<script setup>
import { CheckCircle2, MessageSquareQuote, CornerDownRight, CalendarDays } from 'lucide-vue-next';

defineProps({
    items: { type: Array, default: () => [] },
    responderName: { type: String, default: 'Bambang Supradono' },
});
</script>

<template>
    <div v-if="items.length" class="answered-aspirations-grid">
        <article v-for="item in items" :key="item.id" class="card aspiration-card shadow-ambient">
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
    <div v-else class="empty">
        <p>Belum ada aspirasi terjawab yang ditampilkan.</p>
    </div>
</template>
