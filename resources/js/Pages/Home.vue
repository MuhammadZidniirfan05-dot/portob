<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    UserRound,
    MessagesSquare,
    LayoutGrid,
    CalendarDays,
    MessageCircle,
    Lightbulb,
    Clock3,
    ArrowRight,
} from 'lucide-vue-next';
import PublicLayout from '../Layouts/PublicLayout.vue';
import WorkGrid from '../Components/WorkGrid.vue';
import Agenda from '../Components/Agenda.vue';
import Voices from '../Components/Voices.vue';
import AnsweredAspirations from '../Components/AnsweredAspirations.vue';

const props = defineProps({
    profile: { type: Object, required: true },
    highlights: { type: Array, default: () => [] },
    latestGagasan: { type: Array, default: () => [] },
    upcomingSchedules: { type: Array, default: () => [] },
    testimonials: { type: Array, default: () => [] },
    answeredAspirations: { type: Array, default: () => [] },
});

const bioSnippet = computed(() => {
    const raw = (props.profile?.biography || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
    if (!raw) {
        return props.profile?.hero_summary || 'Mengenal lebih dekat perjalanan pengabdian dan komitmen bersama masyarakat.';
    }
    return raw.length > 260 ? `${raw.slice(0, 260).trim()}…` : raw;
});
</script>

<template>
    <Head title="Beranda" />
    <PublicLayout>
        <!-- Hero -->
        <section class="hero bg-micro-grid">
            <div class="wrap hero-inner" v-reveal>
                <div class="hero-copy hero-enter">
                    <h1>{{ profile.full_name }}</h1>
                    <div class="tagline font-editorial-italic">
                        {{ profile.tagline || 'Bekerja Nyata untuk Masyarakat' }}
                    </div>
                    <p v-if="profile.hero_summary">{{ profile.hero_summary }}</p>
                    <div class="actions">
                        <Link href="/kerja-konkrit" class="btn btn-pill-navy">
                            <LayoutGrid />
                            Lihat Kerja Konkrit
                        </Link>
                        <Link href="/tentang-saya" class="btn secondary">
                            <UserRound />
                            Tentang Saya
                        </Link>
                    </div>
                </div>

                <div class="hero-sun" aria-hidden="true"></div>
                <div class="portrait">
                    <img
                        :src="profile.hero_image_url || profile.profile_photo_url || '/foto/formal.webp'"
                        :alt="profile.full_name"
                        fetchpriority="high"
                    />
                </div>
            </div>
        </section>

        <!-- 1. Ringkasan Tentang Saya (Executive Two-Tone Spotlight) -->
        <section class="section wrap" v-reveal>
            <div :class="['about-spotlight', 'shadow-ambient', { 'no-tracks': !(profile.track_records && profile.track_records.length) }]">
                <div class="about-spotlight-body">
                    <span class="about-spotlight-pill">Profil Singkat</span>
                    <h2>{{ profile.full_name }}</h2>
                    <p v-if="profile.tagline" class="about-spotlight-tagline">
                        {{ profile.tagline }}
                    </p>
                    <p class="about-spotlight-bio">{{ bioSnippet }}</p>

                    <div class="about-spotlight-actions">
                        <Link href="/tentang-saya" class="btn btn-pill-navy">
                            <UserRound />
                            Profil &amp; Rekam Jejak Lengkap
                        </Link>
                        <Link href="/aspirasi" class="about-spotlight-link">
                            Sampaikan Aspirasi
                            <ArrowRight />
                        </Link>
                    </div>
                </div>

                <div v-if="profile.track_records && profile.track_records.length" class="about-spotlight-side">
                    <div class="about-spotlight-side-head">
                        <span>Rekam Jejak</span>
                        <i aria-hidden="true"></i>
                    </div>
                    <ol class="about-spotlight-timeline">
                        <li
                            v-for="(track, idx) in profile.track_records.slice(0, 3)"
                            :key="idx"
                        >
                            <span class="about-track-period">{{ track.period }}</span>
                            <strong>{{ track.title }}</strong>
                            <p v-if="track.description">{{ track.description }}</p>
                        </li>
                    </ol>
                </div>
            </div>
        </section>

        <!-- 2. Ringkasan Suara Warga -->
        <section class="section mist" v-reveal>
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <div class="eyebrow">Suara Warga</div>
                        <h2>Suara <em>Warga</em></h2>
                    </div>
                    <Link class="btn secondary small" href="/testimoni">
                        <MessageCircle />
                        Semua Suara Warga
                    </Link>
                </div>
                <Voices :testimonials="testimonials" compact />
            </div>
        </section>

        <!-- 3. Ringkasan Kerja Konkrit -->
        <section class="section wrap" v-reveal>
            <div class="section-head">
                <div>
                    <div class="eyebrow">Kerja Konkrit</div>
                    <h2>Program <em>Terbaru</em></h2>
                </div>
                <Link class="btn secondary small" href="/kerja-konkrit">
                    <LayoutGrid />
                    Lihat Semua
                </Link>
            </div>
            <WorkGrid v-if="highlights.length" :items="highlights" />
            <div v-else class="empty">
                <p>Belum ada dokumentasi Kerja Konkrit yang dipublikasikan.</p>
            </div>
        </section>

        <!-- 4. Ringkasan Gagasan (disembunyikan sementara) -->
        <section v-if="false" class="section mist" v-reveal>
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <div class="eyebrow">Gagasan</div>
                        <h2>Catatan &amp; <em>Pemikiran</em></h2>
                    </div>
                    <Link class="btn secondary small" href="/gagasan">
                        <Lightbulb />
                        Semua Gagasan
                    </Link>
                </div>

                <div v-if="latestGagasan.length" class="grid">
                    <Link
                        v-for="item in latestGagasan"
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
                    <p>Belum ada tulisan Gagasan yang dipublikasikan.</p>
                </div>
            </div>
        </section>

        <!-- 5. Ringkasan Jadwal Kegiatan -->
        <section class="section mist" v-reveal>
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <div class="eyebrow">Jadwal Kegiatan</div>
                        <h2>Agenda <em>Terdekat</em></h2>
                    </div>
                    <Link class="btn secondary small" href="/jadwal-kegiatan">
                        <CalendarDays />
                        Semua Jadwal
                    </Link>
                </div>
                <Agenda :schedules="upcomingSchedules" compact />
            </div>
        </section>

        <!-- Video Profil (Opsional dari Filament) -->
        <section v-if="profile.youtube_embed_url" class="section mist" v-reveal>
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <div class="eyebrow">Video Profil</div>
                        <h2>Tayangan <em>Pilihan</em></h2>
                    </div>
                </div>
                <div class="card shadow-ambient" style="aspect-ratio: 16 / 9; overflow: hidden;">
                    <iframe
                        :src="profile.youtube_embed_url"
                        title="Video Profil"
                        style="width: 100%; height: 100%; border: 0;"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                    />
                </div>
            </div>
        </section>

        <!-- 6. Aspirasi Terjawab -->
        <section v-if="answeredAspirations.length" class="section wrap" v-reveal>
            <div class="section-head">
                <div>
                    <div class="eyebrow">Aspirasi Terjawab</div>
                    <h2>Aspirasi &amp; <em>Tanggapan</em></h2>
                </div>
                <Link class="btn secondary small" href="/aspirasi#aspirasi-terjawab">
                    <MessagesSquare />
                    Lihat Semua
                </Link>
            </div>
            <AnsweredAspirations
                :items="answeredAspirations"
                :responder-name="profile.full_name || 'Bambang Supradono'"
            />
        </section>

        <!-- 7. Callout Aspirasi -->
        <section class="wrap callout" style="margin-top: 24px;" v-reveal>
            <div class="callout-copy">
                <h2>
                    Punya Masukan atau Usulan<br />
                    <em>Untuk Masyarakat?</em>
                </h2>
                <p>Sampaikan aspirasi, usulan program, atau keluhan lingkungan secara langsung melalui kanal resmi kami.</p>
            </div>
            <div class="callout-actions">
                <Link class="btn callout-primary" href="/aspirasi">
                    Kirim Aspirasi
                    <ArrowRight />
                </Link>
                <Link class="btn callout-ghost" href="/tentang-saya">
                    Tentang Saya
                </Link>
            </div>
        </section>
    </PublicLayout>
</template>
