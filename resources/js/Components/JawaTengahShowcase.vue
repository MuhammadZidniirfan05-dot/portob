<script setup>
const landmarks = [
    {
        name: 'Lawang Sewu',
        region: 'Semarang',
        image: '/foto/jateng-lawang-sewu.webp',
        caption: 'Ikon sejarah, ketangguhan, dan pusat penggerak kolaborasi Jawa Tengah.',
    },
    {
        name: 'Masjid Agung Demak',
        region: 'Demak',
        image: '/foto/jateng-demak.webp',
        caption: 'Warisan kearifan lokal, nilai kebersamaan, dan jati diri pesisir utara.',
    },
    {
        name: 'Menara Kudus',
        region: 'Kudus',
        image: '/foto/jateng-kudus.webp',
        caption: 'Simbol harmoni budaya, toleransi, dan kemandirian ekonomi warga.',
    },
    {
        name: 'Karimunjawa',
        region: 'Jepara',
        image: '/foto/jateng-karimunjawa.webp',
        caption: 'Potensi maritim, pariwisata berkelanjutan, dan kesejahteraan masyarakat pesisir.',
    },
];
</script>

<template>
    <section class="section wrap" v-reveal>
        <div class="section-head">
            <div>
                <div class="eyebrow">Nuansa &amp; Akar Daerah</div>
                <h2>Jejak <em>Jawa Tengah</em></h2>
            </div>
        </div>

        <div class="jateng-grid">
            <article v-for="place in landmarks" :key="place.name" class="jateng-card">
                <img :src="place.image" :alt="`${place.name}, ${place.region}`" loading="lazy" />
                <span class="jateng-region">{{ place.region }}</span>
                <h3>{{ place.name }}</h3>
                <p>{{ place.caption }}</p>
            </article>
        </div>
    </section>
</template>
