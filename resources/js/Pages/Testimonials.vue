<script setup>
import { Head } from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';
import PageHeader from '../Components/PageHeader.vue';
import Voices from '../Components/Voices.vue';

defineProps({
    testimonials: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Testimoni" />
    <PublicLayout>
        <PageHeader
            tag="Suara Masyarakat"
            title="Testimoni"
            accent="Warga"
            subtitle="Kutipan dukungan dan ulasan langsung dari masyarakat serta mitra program kerja."
        />
        <section class="wrap listing">
            <Voices :testimonials="testimonials" />
        </section>
    </PublicLayout>
</template>
