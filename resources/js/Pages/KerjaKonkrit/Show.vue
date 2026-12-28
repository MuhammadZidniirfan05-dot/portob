<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, CalendarDays } from 'lucide-vue-next';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import SafeHtml from '../../Components/SafeHtml.vue';
import WorkGrid from '../../Components/WorkGrid.vue';

defineProps({
    item: { type: Object, required: true },
    related: { type: Array, default: () => [] },
});
</script>

<template>
    <Head :title="item.title" />
    <PublicLayout>
        <article class="detail wrap hero-enter">
            <Link href="/kerja-konkrit" class="back">
                <ChevronLeft />
                Kembali ke Kerja Konkrit
            </Link>

            <div class="meta">
                <span v-if="item.category" class="badge">{{ item.category }}</span>
                <span v-if="item.published_at">
                    <CalendarDays />
                    {{ item.published_at }}
                </span>
            </div>

            <h1>{{ item.title }}</h1>
            <p v-if="item.summary" class="lead">{{ item.summary }}</p>

            <img
                v-if="item.image_url"
                class="main-photo"
                :src="item.image_url"
                :alt="item.title"
            />

            <SafeHtml :html="item.content" />

            <div class="article-feedback">
                <Link
                    class="btn secondary"
                    :href="item.category ? `/aspirasi?bidang=${encodeURIComponent(item.category)}` : '/aspirasi'"
                >
                    Sampaikan Aspirasi Terkait
                </Link>
            </div>
        </article>

        <section v-if="related.length" class="section mist">
            <div class="wrap">
                <div class="eyebrow">Kerja Konkrit</div>
                <h2>Program <em>Terkait</em></h2>
                <WorkGrid :items="related" />
            </div>
        </section>
    </PublicLayout>
</template>
