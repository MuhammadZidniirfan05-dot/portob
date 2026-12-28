<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Mail, Phone, Eye, ListChecks } from 'lucide-vue-next';
import PublicLayout from '../Layouts/PublicLayout.vue';
import PageHeader from '../Components/PageHeader.vue';
import SafeHtml from '../Components/SafeHtml.vue';
import Mandate from '../Components/Mandate.vue';

defineProps({
    profile: { type: Object, required: true },
});
</script>

<template>
    <Head title="Tentang Saya" />
    <PublicLayout>
        <PageHeader
            tag="Profil Lengkap"
            title="Tentang"
            accent="Saya"
            :subtitle="profile.tagline || 'Mengenal perjalanan pengabdian, visi, misi, dan rekam jejak.'"
        />

        <div class="wrap reading">
            <section class="bio section" v-reveal>
                <aside class="card shadow-ambient">
                    <div class="profile-photo">
                        <img
                            :src="profile.profile_photo_url || profile.hero_image_url || '/foto/formal.webp'"
                            :alt="profile.full_name"
                        />
                    </div>
                    <h3>{{ profile.full_name }}</h3>
                    <p v-if="profile.tagline" class="role-note">{{ profile.tagline }}</p>
                    <p v-if="profile.contact_phone">
                        <Phone />
                        {{ profile.contact_phone }}
                    </p>
                    <p v-if="profile.contact_email">
                        <Mail />
                        {{ profile.contact_email }}
                    </p>
                    <Link href="/aspirasi" class="btn btn-pill-navy">Sampaikan Aspirasi</Link>
                </aside>

                <div>
                    <div class="eyebrow">Biografi</div>
                    <h2>Profil <em>Singkat</em></h2>
                    <SafeHtml v-if="profile.biography" :html="profile.biography" />
                    <p v-else>Biografi belum tersedia.</p>
                </div>
            </section>

            <section v-if="profile.vision || (profile.missions && profile.missions.length)" class="vision" v-reveal>
                <article class="card">
                    <Eye />
                    <h2>Visi</h2>
                    <p>{{ profile.vision || 'Visi belum ditentukan.' }}</p>
                </article>
                <article class="card">
                    <ListChecks />
                    <h2>Misi</h2>
                    <ul v-if="profile.missions && profile.missions.length">
                        <li v-for="(m, idx) in profile.missions" :key="idx">
                            {{ typeof m === 'string' ? m : m.item }}
                        </li>
                    </ul>
                    <p v-else>Daftar misi belum tersedia.</p>
                </article>
            </section>

            <section v-if="profile.track_records && profile.track_records.length" class="section" id="rekam-jejak" v-reveal>
                <div class="eyebrow">Pengalaman</div>
                <h2>Rekam <em>Jejak</em></h2>
                <ol class="timeline">
                    <li v-for="(record, idx) in profile.track_records" :key="idx">
                        <strong>{{ record.period }}</strong>
                        <div>
                            <h3>{{ record.title }}</h3>
                            <p v-if="record.description">{{ record.description }}</p>
                        </div>
                    </li>
                </ol>
            </section>

            <section v-if="profile.maps_embed_url" class="section" style="padding-top: 0;" v-reveal>
                <div class="eyebrow">Lokasi</div>
                <h2>Peta <em>Sekretariat</em></h2>
                <div class="card shadow-ambient" style="margin-top: 24px; aspect-ratio: 16 / 9; overflow: hidden;">
                    <iframe
                        :src="profile.maps_embed_url"
                        style="width: 100%; height: 100%; border: 0;"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    />
                </div>
            </section>
        </div>

        <Mandate />
    </PublicLayout>
</template>
