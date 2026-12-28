<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';
import PageHeader from '../Components/PageHeader.vue';
import Agenda from '../Components/Agenda.vue';

defineProps({
    schedules: { type: Array, default: () => [] },
});

const filter = ref('Semua');
</script>

<template>
    <Head title="Jadwal Kegiatan" />
    <PublicLayout>
        <PageHeader
            tag="Agenda Warga"
            title="Jadwal"
            accent="Kegiatan"
            subtitle="Temukan waktu dan lokasi pertemuan, kunjungan lapangan, dan kegiatan bersama warga."
        />

        <section class="wrap reading listing">
            <div class="chips" role="group" aria-label="Status kegiatan">
                <button
                    v-for="f in ['Semua', 'Mendatang', 'Selesai']"
                    :key="f"
                    type="button"
                    :aria-pressed="filter === f"
                    @click="filter = f"
                >
                    {{ f }}
                </button>
            </div>

            <div aria-live="polite">
                <Agenda :schedules="schedules" :filter="filter" />
            </div>
        </section>
    </PublicLayout>
</template>
