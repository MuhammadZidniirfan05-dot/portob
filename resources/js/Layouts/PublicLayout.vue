<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { MessagesSquare, Menu, X, Mail, Phone, MapPin, ArrowUpRight } from 'lucide-vue-next';

const page = usePage();
const open = ref(false);
const scrolled = ref(false);

const siteProfile = computed(() => page.props.siteProfile ?? {});
const currentUrl = computed(() => page.url ?? '/');

const links = [
    ['/', 'Beranda'],
    ['/tentang-saya', 'Tentang Saya'],
    ['/testimoni', 'Testimoni'],
    ['/kerja-konkrit', 'Kerja Konkrit'],
    ['/gagasan', 'Gagasan'],
    ['/jadwal-kegiatan', 'Jadwal Kegiatan'],
];

const forceSolidHeader = computed(() => /^\/(kerja-konkrit|gagasan)\/[^?]+/.test(currentUrl.value));

function handleScroll() {
    scrolled.value = window.scrollY > 24;
}

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});

watch(
    () => page.url,
    () => {
        open.value = false;
    },
);

function isActive(url) {
    if (url === '/') {
        return currentUrl.value === '/';
    }
    return currentUrl.value.startsWith(url);
}
</script>

<template>
    <a href="#utama" class="skip">Langsung ke konten</a>

    <header
        :class="['site-header', { scrolled }]"
        @keydown.esc="open = false"
        @focusout="!$event.currentTarget.contains($event.relatedTarget) && $event.relatedTarget && (open = false)"
    >
        <div class="wrap site-header-inner">
            <Link href="/" class="site-brand" @click="open = false">
                <span class="site-brand-mark">
                    <img src="/logo-bs.webp" alt="Logo BS" />
                </span>
                <span class="site-brand-name">{{ siteProfile.full_name || 'Profil Publik' }}</span>
            </Link>

            <nav id="menu" :class="['site-nav-pill', { open }]" aria-label="Utama">
                <Link
                    v-for="[url, label] in links"
                    :key="url"
                    :href="url"
                    :class="{ active: isActive(url) }"
                    @click="open = false"
                >
                    {{ label }}
                </Link>
            </nav>

            <div class="site-header-actions">
                <Link href="/aspirasi" class="btn site-cta" @click="open = false">
                    <MessagesSquare />
                    <span>Aspirasi</span>
                </Link>

                <button
                    type="button"
                    class="site-toggle"
                    :aria-label="open ? 'Tutup menu' : 'Buka menu'"
                    aria-controls="menu"
                    :aria-expanded="open"
                    @click="open = !open"
                >
                    <X v-if="open" />
                    <Menu v-else />
                </button>
            </div>
        </div>
    </header>

    <div v-if="open" class="scrim" @click="open = false"></div>

    <main id="utama" tabindex="-1">
        <slot />
    </main>

    <footer class="site-footer">
        <div class="wrap">
            <div class="site-footer-grid">
                <div class="site-footer-brand">
                    <Link href="/" class="site-footer-logo">
                        <span class="site-footer-mark">
                            <img src="/logo-bs.webp" alt="Logo BS" />
                        </span>
                        <span>{{ siteProfile.full_name || 'Profil Publik' }}</span>
                    </Link>
                    <p v-if="siteProfile.tagline" class="site-footer-tagline">
                        {{ siteProfile.tagline }}
                    </p>
                    <p class="site-footer-desc">
                        Ruang informasi resmi, dokumentasi kerja konkrit, gagasan, dan kanal aspirasi masyarakat.
                    </p>
                    <Link href="/aspirasi" class="btn btn-pill-navy small" style="margin-top: 18px;">
                        <MessagesSquare />
                        Sampaikan Aspirasi
                    </Link>
                </div>

                <div>
                    <h4 class="site-footer-heading">Navigasi</h4>
                    <nav class="site-footer-links" aria-label="Footer">
                        <Link
                            v-for="[url, label] in [...links, ['/aspirasi', 'Aspirasi']]"
                            :key="url"
                            :href="url"
                        >
                            {{ label }}
                        </Link>
                    </nav>
                </div>

                <div>
                    <h4 class="site-footer-heading">Kontak &amp; Akses</h4>
                    <ul class="site-footer-contact">
                        <li>
                            <MapPin />
                            <span>Jawa Tengah, Indonesia</span>
                        </li>
                        <li v-if="siteProfile.contact_email">
                            <Mail />
                            <a :href="`mailto:${siteProfile.contact_email}`">{{ siteProfile.contact_email }}</a>
                        </li>
                        <li v-if="siteProfile.contact_phone">
                            <Phone />
                            <span>{{ siteProfile.contact_phone }}</span>
                        </li>
                        <li class="site-footer-admin">
                            <a href="/admin">
                                <span>Panel Admin</span>
                                <ArrowUpRight />
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="site-footer-bottom">
                <span>&copy; {{ new Date().getFullYear() }} {{ siteProfile.full_name || 'Profil Publik' }}. Hak cipta dilindungi.</span>
                <span>Website Portofolio &amp; Kanal Aspirasi Publik</span>
            </div>
        </div>
    </footer>
</template>
