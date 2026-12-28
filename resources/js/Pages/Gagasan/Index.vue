<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, ChevronLeft, ChevronRight, X, SearchX, CalendarDays, Clock3 } from 'lucide-vue-next';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';

const props = defineProps({
    items: { type: Object, required: true },
    topics: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({ search: '', topic: '' }) },
});

const search = ref(props.filters.search ?? '');
const selectedTopic = ref(props.filters.topic ?? '');
let debounceTimer = null;

function applyFilters(topic = selectedTopic.value, term = search.value) {
    selectedTopic.value = topic;
    search.value = term;

    router.get(
        '/gagasan',
        {
            topic: topic || undefined,
            search: term || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function onSearchInput(event) {
    search.value = event.target.value;
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => applyFilters(selectedTopic.value, search.value), 250);
}
</script>

<template>
    <Head title="Gagasan" />
    <PublicLayout>
        <PageHeader
            tag="Catatan & Pemikiran"
            title="Gagasan &"
            accent="Opini"
            subtitle="Pandangan, analisis, dan tawaran solusi atas berbagai isu daerah dan kepentingan masyarakat."
        />

        <section class="wrap listing">
            <div class="filterbar">
                <div class="chips" role="group" aria-label="Topik gagasan">
                    <button
                        type="button"
                        :aria-pressed="selectedTopic === ''"
                        @click="applyFilters('', search)"
                    >
                        Semua
                    </button>
                    <button
                        v-for="t in topics"
                        :key="t"
                        type="button"
                        :aria-pressed="t === selectedTopic"
                        @click="applyFilters(t, search)"
                    >
                        {{ t }}
                    </button>
                </div>

                <label class="search">
                    <Search />
                    <input
                        type="text"
                        placeholder="Cari gagasan..."
                        aria-label="Cari gagasan"
                        :value="search"
                        @input="onSearchInput"
                    />
                    <button
                        v-if="search"
                        type="button"
                        aria-label="Hapus pencarian"
                        @click="applyFilters(selectedTopic, '')"
                    >
                        <X />
                    </button>
                </label>
            </div>

            <div aria-live="polite">
                <div v-if="items.data && items.data.length" class="grid">
                    <Link
                        v-for="item in items.data"
                        :key="item.slug"
                        :href="`/gagasan/${item.slug}`"
                        class="card work shadow-ambient"
                    >
                        <div class="cover">
                            <img
                                :src="item.cover_image_url || '/foto/jateng-demak.webp'"
                                :alt="item.title"
                                loading="lazy"
                                width="678"
                                height="372"
                            />
                            <span v-if="item.topic" class="badge">{{ item.topic }}</span>
                        </div>
                        <div class="work-text">
                            <div class="meta">
                                <span v-if="item.published_at">
                                    <CalendarDays />
                                    {{ item.published_at }}
                                </span>
                                <span v-if="item.published_at" class="divider"></span>
                                <span>
                                    <Clock3 />
                                    {{ item.reading_time_minutes }} menit baca
                                </span>
                            </div>
                            <h3>{{ item.title }}</h3>
                            <p v-if="item.excerpt">{{ item.excerpt }}</p>
                        </div>
                    </Link>
                </div>

                <div v-else class="empty">
                    <SearchX />
                    <h3>Gagasan tidak ditemukan</h3>
                    <p>Coba kata kunci lain atau pilih semua topik.</p>
                    <button type="button" class="btn secondary" @click="applyFilters('', '')">
                        Atur ulang filter
                    </button>
                </div>
            </div>

            <nav v-if="items.last_page > 1" class="pagination" aria-label="Halaman gagasan">
                <Link
                    v-if="items.prev_page_url"
                    :href="items.prev_page_url"
                    class="btn secondary small"
                    aria-label="Halaman sebelumnya"
                >
                    <ChevronLeft />
                </Link>
                <button v-else type="button" disabled aria-label="Halaman sebelumnya">
                    <ChevronLeft />
                </button>

                <template v-for="(link, idx) in items.links.slice(1, -1)" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="['btn small', link.active ? 'btn-pill-navy' : 'secondary']"
                        :aria-current="link.active ? 'page' : undefined"
                    >
                        {{ link.label }}
                    </Link>
                </template>

                <Link
                    v-if="items.next_page_url"
                    :href="items.next_page_url"
                    class="btn secondary small"
                    aria-label="Halaman selanjutnya"
                >
                    <ChevronRight />
                </Link>
                <button v-else type="button" disabled aria-label="Halaman selanjutnya">
                    <ChevronRight />
                </button>
            </nav>
        </section>
    </PublicLayout>
</template>
