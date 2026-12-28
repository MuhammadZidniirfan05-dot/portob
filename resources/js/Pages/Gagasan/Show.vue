<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, CalendarDays, Clock3 } from 'lucide-vue-next';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import SafeHtml from '../../Components/SafeHtml.vue';

defineProps({
    item: { type: Object, required: true },
    related: { type: Array, default: () => [] },
});
</script>

<template>
    <Head :title="item.title" />
    <PublicLayout>
        <article class="detail wrap hero-enter">
            <Link href="/gagasan" class="back">
                <ChevronLeft />
                Kembali ke Gagasan
            </Link>

            <div class="meta">
                <span v-if="item.topic" class="badge">{{ item.topic }}</span>
                <span v-if="item.published_at">
                    <CalendarDays />
                    {{ item.published_at }}
                </span>
                <span>
                    <Clock3 />
                    {{ item.reading_time_minutes }} menit baca
                </span>
            </div>

            <h1>{{ item.title }}</h1>
            <p v-if="item.excerpt" class="lead">{{ item.excerpt }}</p>

            <img
                v-if="item.cover_image_url"
                class="main-photo"
                :src="item.cover_image_url"
                :alt="item.title"
            />

            <SafeHtml :html="item.content" />

            <div class="article-feedback">
                <Link class="btn secondary" href="/aspirasi">
                    Beri Tanggapan atau Masukan
                </Link>
            </div>
        </article>

        <section v-if="related.length" class="section mist">
            <div class="wrap">
                <div class="eyebrow">Gagasan Lainnya</div>
                <h2>Bacaan <em>Terkait</em></h2>
                <div class="grid">
                    <Link
                        v-for="rel in related"
                        :key="rel.slug"
                        :href="`/gagasan/${rel.slug}`"
                        class="card work shadow-ambient"
                    >
                        <div class="cover">
                            <img
                                :src="rel.cover_image_url || '/foto/jateng-demak.webp'"
                                :alt="rel.title"
                                loading="lazy"
                            />
                            <span v-if="rel.topic" class="badge">{{ rel.topic }}</span>
                        </div>
                        <div class="work-text">
                            <div class="meta">
                                <span v-if="rel.published_at">
                                    <CalendarDays />
                                    {{ rel.published_at }}
                                </span>
                            </div>
                            <h3>{{ rel.title }}</h3>
                            <p v-if="rel.excerpt">{{ rel.excerpt }}</p>
                        </div>
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
