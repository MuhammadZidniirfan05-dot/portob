<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, ChevronLeft, ChevronRight, X, SearchX } from 'lucide-vue-next';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import WorkGrid from '../../Components/WorkGrid.vue';

const props = defineProps({
    items: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({ search: '', category: '' }) },
});

const search = ref(props.filters.search ?? '');
const selectedCategory = ref(props.filters.category ?? '');
let debounceTimer = null;

function applyFilters(cat = selectedCategory.value, term = search.value) {
    selectedCategory.value = cat;
    search.value = term;

    router.get(
        '/kerja-konkrit',
        {
            category: cat || undefined,
            search: term || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function onSearchInput(event) {
    search.value = event.target.value;
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => applyFilters(selectedCategory.value, search.value), 250);
}
</script>

<template>
    <Head title="Kerja Konkrit" />
    <PublicLayout>
        <PageHeader
            tag="Rekam Kegiatan"
            title="Kerja"
            accent="Konkrit"
            subtitle="Telusuri dokumentasi program kerja nyata, hasil kolaborasi bersama warga, dan tindak lanjut di lapangan."
        />

        <section class="wrap listing">
            <div class="filterbar">
                <div class="chips" role="group" aria-label="Kategori program">
                    <button
                        type="button"
                        :aria-pressed="selectedCategory === ''"
                        @click="applyFilters('', search)"
                    >
                        Semua
                    </button>
                    <button
                        v-for="c in categories"
                        :key="c"
                        type="button"
                        :aria-pressed="c === selectedCategory"
                        @click="applyFilters(c, search)"
                    >
                        {{ c }}
                    </button>
                </div>

                <label class="search">
                    <Search />
                    <input
                        type="text"
                        placeholder="Cari program kerja..."
                        aria-label="Cari program kerja"
                        :value="search"
                        @input="onSearchInput"
                    />
                    <button
                        v-if="search"
                        type="button"
                        aria-label="Hapus pencarian"
                        @click="applyFilters(selectedCategory, '')"
                    >
                        <X />
                    </button>
                </label>
            </div>

            <div aria-live="polite">
                <WorkGrid v-if="items.data && items.data.length" :items="items.data" />
                <div v-else class="empty">
                    <SearchX />
                    <h3>Program tidak ditemukan</h3>
                    <p>Coba kata kunci lain atau pilih semua kategori.</p>
                    <button type="button" class="btn secondary" @click="applyFilters('', '')">
                        Atur ulang filter
                    </button>
                </div>
            </div>

            <nav v-if="items.last_page > 1" class="pagination" aria-label="Halaman katalog">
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
