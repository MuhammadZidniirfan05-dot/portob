<script setup>
import { ref, nextTick } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Plus, X, MessagesSquare, Landmark } from 'lucide-vue-next';

const priorities = [
    {
        title: 'Akses pendidikan',
        category: 'Pendidikan',
        image: '/foto/jateng-demak.webp',
        issue: 'Ketika sekolah jauh dari rumah, ongkos perjalanan dan fasilitas belajar menentukan keberlanjutan pendidikan anak. Bantuan apa yang paling dibutuhkan keluarga?',
        action: 'Menghimpun pengalaman orang tua dan sekolah lintas wilayah, lalu memperjuangkan agar biaya perjalanan dan kebutuhan belajar masuk dalam prioritas kebijakan pendidikan.',
        report: 'Ringkasan kebutuhan per wilayah, usulan yang disampaikan, dan tanggapan yang sudah diterima.',
    },
    {
        title: 'Usaha kecil daerah',
        category: 'Ekonomi & UMKM',
        image: '/foto/jateng-kudus.webp',
        issue: 'Perajin dan pelaku UMKM yang ingin memperluas pasar sering menghadapi biaya distribusi, permodalan, dan akses pemasaran digital.',
        action: 'Mempertemukan kelompok usaha dengan pendamping, pengelola pasar, dan pemangku kepentingan untuk mencatat kendala nyata serta mendorong kebijakan pemberdayaan ekonomi daerah.',
        report: 'Daftar hambatan yang teridentifikasi, rekomendasi kebijakan, dan status tindak lanjutnya.',
    },
    {
        title: 'Infrastruktur & layanan',
        category: 'Infrastruktur',
        image: '/foto/jateng-karimunjawa.webp',
        issue: 'Bagaimana kebutuhan wilayah yang sulit dijangkau diperhitungkan dalam pemerataan infrastruktur, akses jalan, penerangan, dan layanan dasar masyarakat?',
        action: 'Membandingkan kebutuhan layanan antarwilayah dan mengawal agar pemerataan akses lingkungan menjadi pertimbangan utama dalam pembahasan anggaran daerah.',
        report: 'Dasar perbandingan antarwilayah, catatan usulan infrastruktur, dan perkembangan pembahasannya.',
    },
];

const active = ref(null);
const panel = ref(null);

async function show(item) {
    active.value = item;
    await nextTick();
    panel.value?.showModal();
    if (panel.value) {
        panel.value.scrollTop = 0;
    }
}
</script>

<template>
    <section id="prioritas" class="section wrap priorities" v-reveal>
        <div class="section-head">
            <div>
                <div class="eyebrow">Fokus Pengabdian</div>
                <h2>Prioritas <em>Perjuangan</em></h2>
            </div>
            <Link class="btn secondary small" href="/tentang-saya#peran">
                <Landmark />
                Peran &amp; Mandat
            </Link>
        </div>

        <div class="issues">
            <button
                v-for="p in priorities"
                :key="p.title"
                type="button"
                class="issue"
                aria-haspopup="dialog"
                @click="show(p)"
            >
                <img :src="p.image" alt="" width="1248" height="410" />
                <span>
                    {{ p.title }}
                    <i><Plus /></i>
                </span>
            </button>
        </div>

        <dialog
            class="issue-panel"
            ref="panel"
            aria-labelledby="issue-title"
            @click.self="panel.close()"
        >
            <article v-if="active">
                <img :src="active.image" alt="" />
                <button type="button" class="close" aria-label="Tutup" @click="panel.close()">
                    <X />
                </button>
                <div class="issue-body">
                    <div class="eyebrow">Agenda Prioritas</div>
                    <h2 id="issue-title">{{ active.title }}</h2>
                    <p>{{ active.issue }}</p>
                    <h3>Langkah Nyata</h3>
                    <p>{{ active.action }}</p>
                    <h3>Yang dapat warga pantau</h3>
                    <p>{{ active.report }}</p>
                    <Link
                        class="btn btn-pill-navy"
                        :href="`/aspirasi?bidang=${encodeURIComponent(active.category)}`"
                        @click="panel.close()"
                    >
                        <MessagesSquare />
                        Beri Masukan
                    </Link>
                </div>
            </article>
        </dialog>
    </section>
</template>
