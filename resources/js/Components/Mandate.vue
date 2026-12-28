<script setup>
import { Plus } from 'lucide-vue-next';

const mandate = [
    [
        'Bagaimana aspirasi masyarakat diperjuangkan?',
        'Setiap masukan warga dicatat secara sistematis menurut kategori dan wilayah, lalu dikawal melalui koordinasi dengan instansi berwenang serta forum pembahasan kebijakan.',
    ],
    [
        'Bagaimana transparansi tindak lanjut program?',
        'Seluruh dokumentasi Kerja Konkrit dipublikasikan secara terbuka di website dan kanal media sosial resmi agar warga dapat memantau progres dan hasilnya secara langsung.',
    ],
    [
        'Bagaimana cara warga menyampaikan usulan atau keluhan?',
        'Warga dapat mengirim aspirasi kapan saja melalui halaman Aspirasi lengkap dengan bukti foto/dokumen. Tim admin akan meninjau, memperbarui status penanganan, dan menghubungi pengirim bila diperlukan.',
    ],
];
</script>

<template>
    <section class="accountability" id="peran" v-reveal>
        <div class="wrap mandate">
            <div>
                <div class="eyebrow">Komitmen Transparansi</div>
                <h2>Akuntabilitas <em>Publik</em></h2>
                <p>
                    Kepercayaan masyarakat dibangun melalui kerja yang dapat dipantau, komunikasi terbuka,
                    dan tindak lanjut aspirasi yang jelas.
                </p>
            </div>
            <div class="questions">
                <details v-for="([q, a], i) in mandate" :key="q" :open="i === 0">
                    <summary>{{ q }}<Plus /></summary>
                    <p>{{ a }}</p>
                </details>
            </div>
        </div>
    </section>
</template>
