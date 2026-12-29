<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Info, ChevronDown, ClipboardCheck, PenLine, CheckCircle2, Send } from 'lucide-vue-next';
import PublicLayout from '../Layouts/PublicLayout.vue';
import PageHeader from '../Components/PageHeader.vue';
import AnsweredAspirations from '../Components/AnsweredAspirations.vue';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    answeredAspirations: { type: Array, default: () => [] },
});

const page = usePage();
const siteProfile = computed(() => page.props.siteProfile ?? {});
const flashSuccess = computed(() => page.props.flash?.success);

const initialCategory = (() => {
    if (typeof window === 'undefined') return props.categories[0] ?? 'Lainnya';
    const bidang = new URLSearchParams(window.location.search).get('bidang');
    if (bidang && props.categories.includes(bidang)) return bidang;
    return props.categories[0] ?? 'Lainnya';
})();

const DRAFT_KEY = 'portob_public_aspiration_draft';

const form = useForm({
    sender_name: '',
    contact: '',
    category: initialCategory,
    subject: '',
    message: '',
    attachment: null,
});

onMounted(() => {
    try {
        const saved = localStorage.getItem(DRAFT_KEY);
        if (!saved) return;
        const parsed = JSON.parse(saved);
        if (parsed.sender_name) form.sender_name = parsed.sender_name;
        if (parsed.contact) form.contact = parsed.contact;
        if (parsed.category && props.categories.includes(parsed.category)) form.category = parsed.category;
        if (parsed.subject) form.subject = parsed.subject;
        if (parsed.message) form.message = parsed.message;
    } catch {
        localStorage.removeItem(DRAFT_KEY);
    }
});

watch(
    () => [form.sender_name, form.contact, form.category, form.subject, form.message],
    ([sender_name, contact, category, subject, message]) => {
        try {
            if (!sender_name && !contact && !subject && !message) {
                localStorage.removeItem(DRAFT_KEY);
                return;
            }
            localStorage.setItem(DRAFT_KEY, JSON.stringify({ sender_name, contact, category, subject, message }));
        } catch {
            // ignore storage quota errors
        }
    },
);

const step = ref(flashSuccess.value ? 'done' : 'form');
const panel = ref(null);
const fileInput = ref(null);
const clientErrors = ref({});

async function move(to) {
    step.value = to;
    await nextTick();
    panel.value?.focus({ preventScroll: true });
    panel.value?.scrollIntoView({ block: 'start' });
}

function handleFileChange(event) {
    form.attachment = event.target.files?.[0] ?? null;
    delete clientErrors.value.attachment;
}

async function review() {
    const err = {};
    form.sender_name = form.sender_name.trim();
    form.contact = form.contact.trim();
    form.subject = form.subject.trim();
    form.message = form.message.trim();

    if (!form.sender_name) err.sender_name = 'Nama lengkap perlu diisi.';
    if (!form.contact) err.contact = 'Kontak (WhatsApp / email) perlu diisi.';
    if (!form.category) err.category = 'Bidang aspirasi perlu dipilih.';
    if (!form.subject) err.subject = 'Subjek aspirasi perlu diisi.';
    if (!form.message) err.message = 'Isi aspirasi perlu diisi.';
    else if (form.message.length < 10) err.message = 'Tuliskan sedikitnya 10 karakter.';

    clientErrors.value = err;

    if (Object.keys(err).length) {
        await nextTick();
        document.getElementById(Object.keys(err)[0])?.focus();
        return;
    }

    move('review');
}

function submit() {
    form.post('/aspirasi', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            try {
                localStorage.removeItem(DRAFT_KEY);
            } catch {
                // ignore
            }
            form.reset('sender_name', 'contact', 'subject', 'message', 'attachment');
            if (fileInput.value) {
                fileInput.value.value = '';
            }
            move('done');
        },
        onError: () => {
            move('form');
        },
    });
}

function resetAll() {
    try {
        localStorage.removeItem(DRAFT_KEY);
    } catch {
        // ignore
    }
    form.reset('sender_name', 'contact', 'subject', 'message', 'attachment');
    form.clearErrors();
    clientErrors.value = {};
    move('form');
}

function fieldError(key) {
    return form.errors[key] || clientErrors.value[key] || '';
}
</script>

<template>
    <Head title="Aspirasi Warga" />
    <PublicLayout>
        <PageHeader
            tag="Ruang Warga"
            title="Sampaikan"
            accent="Aspirasi"
            subtitle="Bagikan masalah di daerah Anda dan jelaskan perubahan yang Anda harapkan."
        />

        <section class="wrap form-wrap listing">
            <div class="notice">
                <Info />
                <p>
                    <strong>Kanal resmi aspirasi warga.</strong> Pesan Anda tersimpan langsung di sistem kami dan
                    ditinjau oleh tim admin untuk ditindaklanjuti.
                </p>
            </div>

            <details class="handling">
                <summary>Bagaimana aspirasi akan ditindaklanjuti?</summary>
                <p>
                    Tim kami akan memeriksa kelengkapan usulan, mengelompokkan isu menurut kategori dan wilayah,
                    memperbarui status penanganan di sistem, lalu menghubungi Anda bila diperlukan klarifikasi
                    atau tindak lanjut lebih jauh.
                </p>
            </details>

            <div class="card form-panel shadow-ambient" ref="panel" tabindex="-1">
                <form v-if="step === 'form'" novalidate @submit.prevent="review">
                    <div>
                        <label for="sender_name">Nama lengkap</label>
                        <input
                            id="sender_name"
                            v-model="form.sender_name"
                            type="text"
                            required
                            maxlength="120"
                            placeholder="Nama Anda"
                            :aria-invalid="!!fieldError('sender_name')"
                            @input="delete clientErrors.sender_name"
                        />
                        <small v-if="fieldError('sender_name')" class="error" role="alert">
                            {{ fieldError('sender_name') }}
                        </small>
                    </div>

                    <div>
                        <label for="contact">Kontak (No. WhatsApp / Email)</label>
                        <input
                            id="contact"
                            v-model="form.contact"
                            type="text"
                            required
                            maxlength="120"
                            placeholder="0812-xxxx-xxxx atau nama@contoh.id"
                            :aria-invalid="!!fieldError('contact')"
                            @input="delete clientErrors.contact"
                        />
                        <small v-if="fieldError('contact')" class="error" role="alert">
                            {{ fieldError('contact') }}
                        </small>
                    </div>

                    <div>
                        <label for="category">Bidang aspirasi</label>
                        <div class="select">
                            <select
                                id="category"
                                v-model="form.category"
                                required
                                :aria-invalid="!!fieldError('category')"
                                @change="delete clientErrors.category"
                            >
                                <option disabled value="">Pilih bidang</option>
                                <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                            </select>
                            <ChevronDown />
                        </div>
                        <small v-if="fieldError('category')" class="error" role="alert">
                            {{ fieldError('category') }}
                        </small>
                    </div>

                    <div>
                        <label for="attachment">Lampiran (Opsional · JPG/PNG/WebP/PDF, maks 2 MB)</label>
                        <input
                            id="attachment"
                            ref="fileInput"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            @change="handleFileChange"
                        />
                        <small v-if="fieldError('attachment')" class="error" role="alert">
                            {{ fieldError('attachment') }}
                        </small>
                    </div>

                    <div class="wide">
                        <label for="subject">Judul / Subjek aspirasi</label>
                        <input
                            id="subject"
                            v-model="form.subject"
                            type="text"
                            required
                            maxlength="180"
                            placeholder="Ringkas usulan Anda dalam satu kalimat"
                            :aria-invalid="!!fieldError('subject')"
                            @input="delete clientErrors.subject"
                        />
                        <small v-if="fieldError('subject')" class="error" role="alert">
                            {{ fieldError('subject') }}
                        </small>
                    </div>

                    <div class="wide">
                        <label for="message">Isi aspirasi</label>
                        <textarea
                            id="message"
                            v-model="form.message"
                            required
                            rows="6"
                            maxlength="3000"
                            placeholder="Ceritakan kondisi saat ini, lokasi, siapa yang terdampak, dan usulan Anda."
                            :aria-invalid="!!fieldError('message')"
                            @input="delete clientErrors.message"
                        ></textarea>
                        <small class="counter">{{ form.message.length }} / 3.000</small>
                        <small v-if="fieldError('message')" class="error" role="alert">
                            {{ fieldError('message') }}
                        </small>
                    </div>

                    <div class="wide end">
                        <button type="submit" class="btn btn-pill-navy">
                            <ClipboardCheck />
                            Tinjau Aspirasi
                        </button>
                    </div>
                </form>

                <div v-else-if="step === 'review'">
                    <h2>Tinjau <em>Aspirasi</em></h2>
                    <dl>
                        <div>
                            <dt>Nama lengkap</dt>
                            <dd>{{ form.sender_name }}</dd>
                        </div>
                        <div>
                            <dt>Kontak</dt>
                            <dd>{{ form.contact }}</dd>
                        </div>
                        <div>
                            <dt>Bidang aspirasi</dt>
                            <dd>{{ form.category }}</dd>
                        </div>
                        <div>
                            <dt>Subjek</dt>
                            <dd>{{ form.subject }}</dd>
                        </div>
                        <div>
                            <dt>Isi aspirasi</dt>
                            <dd>{{ form.message }}</dd>
                        </div>
                        <div v-if="form.attachment">
                            <dt>Lampiran</dt>
                            <dd>{{ form.attachment.name }}</dd>
                        </div>
                    </dl>
                    <div class="actions">
                        <button type="button" class="btn secondary" :disabled="form.processing" @click="move('form')">
                            <PenLine />
                            Ubah Isian
                        </button>
                        <button type="button" class="btn btn-pill-navy" :disabled="form.processing" @click="submit">
                            <Send />
                            {{ form.processing ? 'Mengirim...' : 'Kirim Aspirasi' }}
                        </button>
                    </div>
                </div>

                <div v-else class="done">
                    <CheckCircle2 />
                    <h2>Aspirasi berhasil dikirim</h2>
                    <p>
                        {{ flashSuccess || 'Terima kasih! Aspirasi Anda telah kami terima dan tercatat di sistem untuk segera ditindaklanjuti.' }}
                    </p>
                    <div class="actions">
                        <button type="button" class="btn btn-pill-navy" @click="resetAll">
                            Buat Aspirasi Baru
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section id="aspirasi-terjawab" class="section mist" v-reveal>
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <div class="eyebrow">Transparansi Tindak Lanjut</div>
                        <h2>Aspirasi <em>Terjawab</em></h2>
                    </div>
                </div>
                <AnsweredAspirations
                    :items="answeredAspirations"
                    :responder-name="siteProfile.full_name || 'Bambang Supradono'"
                />
            </div>
        </section>
    </PublicLayout>
</template>
