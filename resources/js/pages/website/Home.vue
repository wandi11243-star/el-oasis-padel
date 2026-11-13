<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, onBeforeUnmount } from 'vue';
import AcademyPublicContent from '@/components/app/website/AcademyPublicContent.vue';
import type {
    Workspace,
    Package,
    Program,
} from '@/components/app/academy/types';
defineProps<{
    settings: Pick<
        NonNullable<Workspace['settings']>,
        'tagline' | 'address' | 'instagram' | 'policies'
    > | null;
    programs: Pick<
        Program,
        'id' | 'name' | 'audience' | 'focus' | 'is_active'
    >[];
    packages: Pick<
        Package,
        | 'id'
        | 'name'
        | 'kind'
        | 'sessions'
        | 'makeup_quota'
        | 'price'
        | 'description'
    >[];
    websiteUrl: string;
    academyLoginUrl: string;
    bookingUrl: string | null;
    preview: boolean;
}>();
const menuOpen = ref(false);
const scrolled = ref(false);
let observer: IntersectionObserver | undefined;
function onScroll() {
    scrolled.value = window.scrollY > 40;
}
onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    observer?.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12 },
    );
    document
        .querySelectorAll('.public-website .reveal')
        .forEach((el) => observer?.observe(el));
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    observer?.disconnect();
});
</script>
<template>
    <Head title="El Oasis Padel — Find Your Oasis | Pekanbaru"
        ><meta
            name="description"
            content="Tiga lapangan padel premium, Cafe RASA, komunitas dan El Oasis Academy di Jl. Kuantan 7 Pekanbaru."
        /><meta v-if="preview" name="robots" content="noindex,nofollow" /><link
            rel="canonical"
            :href="websiteUrl"
        />
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link
            rel="preconnect"
            href="https://fonts.gstatic.com"
            crossorigin="anonymous"
        />
        <link
            href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,700;12..96,800&amp;family=Outfit:wght@300;400;500;600;700&amp;display=swap"
            rel="stylesheet"
        />
    </Head>
    <div class="public-website">
        <!-- ================= LOGO SVG DEFS ================= -->
        <svg width="0" height="0" style="position: absolute" aria-hidden="true">
            <defs>
                <linearGradient id="eoGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#3ad07a" />
                    <stop offset="50%" stop-color="#16b6a6" />
                    <stop offset="100%" stop-color="#1a86c9" />
                </linearGradient>
            </defs>
        </svg>

        <!-- reusable logo mark as symbol -->
        <svg width="0" height="0" style="position: absolute" aria-hidden="true">
            <symbol id="eoMark" viewBox="0 0 200 250">
                <!-- water ripples -->
                <ellipse
                    cx="100"
                    cy="205"
                    rx="52"
                    ry="9"
                    fill="url(#eoGrad)"
                    opacity=".95"
                />
                <ellipse
                    cx="100"
                    cy="221"
                    rx="42"
                    ry="7"
                    fill="url(#eoGrad)"
                    opacity=".8"
                />
                <ellipse
                    cx="100"
                    cy="234"
                    rx="30"
                    ry="5"
                    fill="url(#eoGrad)"
                    opacity=".6"
                />
                <!-- racket body (rounded) with hollow face -->
                <path
                    d="M100 40 C64 40 44 74 44 118 C44 162 70 196 100 196 C130 196 156 162 156 118 C156 74 136 40 100 40 Z
             M100 66 C124 66 138 92 138 120 C138 150 120 174 100 174 C80 174 62 150 62 120 C62 92 76 66 100 66 Z"
                    fill="url(#eoGrad)"
                />
                <!-- racket string dots -->
                <g fill="url(#eoGrad)">
                    <circle cx="90" cy="98" r="4" />
                    <circle cx="110" cy="98" r="4" />
                    <circle cx="80" cy="114" r="4" />
                    <circle cx="100" cy="114" r="4" />
                    <circle cx="120" cy="114" r="4" />
                    <circle cx="90" cy="130" r="4" />
                    <circle cx="110" cy="130" r="4" />
                    <circle cx="80" cy="146" r="4" />
                    <circle cx="100" cy="146" r="4" />
                    <circle cx="120" cy="146" r="4" />
                    <circle cx="100" cy="82" r="4" />
                </g>
                <!-- palm fronds left -->
                <path
                    d="M70 62 C48 44 30 44 14 54 C34 52 44 58 52 70 C36 60 22 62 12 74 C32 68 44 74 54 84 C40 80 30 86 24 98 C42 88 56 92 66 104 C64 86 66 70 72 60 Z"
                    fill="url(#eoGrad)"
                />
                <!-- palm fronds right -->
                <path
                    d="M130 62 C152 44 170 44 186 54 C166 52 156 58 148 70 C164 60 178 62 188 74 C168 68 156 74 146 84 C160 80 170 86 176 98 C158 88 144 92 134 104 C136 86 134 70 128 60 Z"
                    fill="url(#eoGrad)"
                />
                <!-- center frond -->
                <path
                    d="M100 40 C92 24 96 10 108 2 C102 16 104 26 108 36 C114 22 124 18 136 20 C120 24 112 34 106 46 Z"
                    fill="url(#eoGrad)"
                />
            </symbol>
        </svg>

        <!-- ================= HEADER ================= -->
        <header id="header" :class="{ scrolled }">
            <nav class="nav">
                <a href="#home" class="brand">
                    <img
                        src="/website/assets/logo-icon-white.png"
                        alt="El Oasis"
                    />
                    <b>EL OASIS</b>
                </a>
                <div class="navlinks">
                    <a href="#profil">Profil</a>
                    <a href="#lapangan">Lapangan</a>
                    <a href="#cafe">Cafe RASA</a>
                    <a href="#academy">Academy</a><a href="#event">Event</a>
                    <a href="#merch">Merch</a>
                    <a href="#karir">Karir</a>
                    <a href="#kontak">Kontak</a>
                </div>
                <div class="nav-cta">
                    <a class="btn btn-primary" href="#book" data-book
                        >Book Now <span class="arrow">→</span></a
                    >
                    <button
                        class="burger"
                        id="burger"
                        @click="menuOpen = !menuOpen"
                        :aria-expanded="menuOpen"
                        aria-controls="mobileMenu"
                        aria-label="Menu"
                    >
                        <span></span><span></span><span></span>
                    </button>
                </div>
            </nav>
            <div
                class="mobile-menu"
                id="mobileMenu"
                :class="{ open: menuOpen }"
                @click="menuOpen = false"
            >
                <a href="#profil">Profil</a>
                <a href="#lapangan">Lapangan</a>
                <a href="#cafe">Cafe RASA</a>
                <a href="#academy">Academy</a><a href="#event">Event</a>
                <a href="#merch">Merch</a>
                <a href="#karir">Karir</a>
                <a href="#kontak">Kontak</a>
                <a class="btn btn-primary" href="#book" data-book>Book Now →</a>
            </div>
        </header>

        <!-- ================= HERO ================= -->
        <section class="hero" id="home">
            <div class="hero-bg">
                <img
                    src="/website/assets/court.jpg"
                    alt="Lapangan padel biru El Oasis"
                />
            </div>
            <div class="hero-inner">
                <span class="eyebrow reveal">Padel Club · Pekanbaru</span>
                <h1 class="reveal d1">
                    Find Your <span class="g">Oasis</span>.<br />Serve. Smash.
                    Sunset.
                </h1>
                <p class="lead reveal d2">
                    Tiga lapangan padel premium di jantung Pekanbaru. Tempat
                    kamu lepas dari kesibukan — main seru, ngopi santai di Cafe
                    RASA, dan ngumpul bareng komunitas. Sejuk, nyaman, dan bikin
                    nagih.
                </p>
                <div class="hero-cta reveal d3">
                    <a class="btn btn-primary" href="#book" data-book
                        >Booking Lapangan <span class="arrow">→</span></a
                    >
                    <a class="btn btn-ghost" href="#lapangan"
                        >Lihat Fasilitas</a
                    >
                </div>
                <div class="hero-meta reveal d4">
                    <div><span class="dot"></span> 3 Lapangan Premium</div>
                    <div><span class="dot"></span> Cafe RASA</div>
                    <div><span class="dot"></span> Jl. Kuantan 7</div>
                    <div><span class="dot"></span> Buka Setiap Hari</div>
                </div>
            </div>
            <div class="scroll-hint">Scroll <span></span></div>
        </section>

        <!-- ================= STATS ================= -->
        <section class="stats">
            <div class="wrap">
                <div class="grid">
                    <div class="stat reveal">
                        <b>3</b><span>Lapangan Premium</span>
                    </div>
                    <div class="stat reveal d1">
                        <b>1</b><span>Cafe RASA On-site</span>
                    </div>
                    <div class="stat reveal d2">
                        <b>7</b><span>Hari Buka / Minggu</span>
                    </div>
                    <div class="stat reveal d3">
                        <b>∞</b><span>Good Vibes Only</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= PROFIL ================= -->
        <section class="sec about" id="profil">
            <div class="wrap">
                <div class="about-grid">
                    <div class="about-copy">
                        <span class="eyebrow reveal">Tentang El Oasis</span>
                        <h2
                            class="reveal d1"
                            style="
                                font-size: clamp(2.2rem, 5vw, 3.6rem);
                                font-weight: 800;
                                margin: 18px 0 22px;
                            "
                        >
                            Oase di tengah kota, tempat kamu kembali hidup.
                        </h2>
                        <p class="reveal d2">
                            El Oasis lahir dari satu ide sederhana: kota butuh
                            tempat untuk bergerak, bernapas, dan terhubung.
                            Bukan sekadar lapangan — ini ruang untuk melepas
                            penat, memacu adrenalin, lalu bersantai di bawah
                            nuansa tropis.
                        </p>
                        <p class="reveal d2">
                            Berlokasi di Jl. Kuantan 7 Pekanbaru, kami hadir
                            dengan tiga lapangan padel berstandar premium, Cafe
                            RASA, dan komunitas yang hangat. Dari pemula sampai
                            kompetitif, semua punya tempatnya di sini.
                        </p>
                        <div class="pills reveal d3">
                            <span class="pill">Premium Courts</span>
                            <span class="pill">Sejuk &amp; Nyaman</span>
                            <span class="pill">Community-first</span>
                            <span class="pill">Cafe &amp; Lounge</span>
                            <span class="pill">Escape the Hustle</span>
                        </div>
                    </div>
                    <div class="about-visual reveal d2">
                        <img
                            src="/website/assets/brand-court.jpg"
                            alt="El Oasis — Find Your Oasis"
                        />
                        <div class="about-badge">
                            <b>“Find Your Oasis”</b
                            ><span>Rallies, refreshers, good vibes only.</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= FACILITIES ================= -->
        <section class="sec" id="fasilitas">
            <div class="wrap">
                <div class="sec-head reveal">
                    <span class="eyebrow">Kenapa El Oasis</span>
                    <h2>Fasilitas yang bikin betah</h2>
                    <p>
                        Setiap detail dirancang supaya kamu fokus main dan
                        menikmati waktu — tanpa ribet.
                    </p>
                </div>
                <div class="fac-grid">
                    <div class="card reveal">
                        <div class="ic">
                            <svg viewBox="0 0 24 24">
                                <rect
                                    x="3"
                                    y="4"
                                    width="18"
                                    height="16"
                                    rx="2"
                                />
                                <path d="M12 4v16M3 12h18" />
                            </svg>
                        </div>
                        <h3>3 Lapangan Premium</h3>
                        <p>
                            Panorama court dengan permukaan berkualitas
                            turnamen, pencahayaan merata, dan kaca tempered
                            penuh.
                        </p>
                    </div>
                    <div class="card reveal d1">
                        <div class="ic">
                            <svg viewBox="0 0 24 24">
                                <path
                                    d="M4 14a8 8 0 0 1 16 0M2 14h20M7 14a5 5 0 0 1 10 0"
                                />
                            </svg>
                        </div>
                        <h3>Sejuk &amp; Teduh</h3>
                        <p>
                            Sirkulasi udara baik dan area teduh bernuansa oasis
                            — nyaman main siang maupun malam.
                        </p>
                    </div>
                    <div class="card reveal d2">
                        <div class="ic">
                            <svg viewBox="0 0 24 24">
                                <path
                                    d="M18 8h1a4 4 0 0 1 0 8h-1M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4zM6 1v3M10 1v3M14 1v3"
                                />
                            </svg>
                        </div>
                        <h3>Cafe RASA</h3>
                        <p>
                            Kopi, makanan, dan minuman segar tepat di pinggir
                            lapangan. Recharge tanpa harus pergi.
                        </p>
                    </div>
                    <div class="card reveal">
                        <div class="ic">
                            <svg viewBox="0 0 24 24">
                                <path
                                    d="M4 22h16M6 22V9a6 6 0 0 1 12 0v13M9 9h6M12 2v3"
                                />
                            </svg>
                        </div>
                        <h3>Ruang Ganti &amp; Loker</h3>
                        <p>
                            Shower, ruang ganti bersih, dan loker aman untuk
                            barang bawaanmu.
                        </p>
                    </div>
                    <div class="card reveal d1">
                        <div class="ic">
                            <svg viewBox="0 0 24 24">
                                <path d="M3 13h2l2-8 4 16 3-10 2 4h5" />
                            </svg>
                        </div>
                        <h3>Rental &amp; Pro Shop</h3>
                        <p>
                            Sewa raket dan beli bola El Oasis di tempat. Datang
                            tangan kosong, tetap bisa main.
                        </p>
                    </div>
                    <div class="card reveal d2">
                        <div class="ic">
                            <svg viewBox="0 0 24 24">
                                <rect
                                    x="3"
                                    y="11"
                                    width="18"
                                    height="10"
                                    rx="2"
                                />
                                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                            </svg>
                        </div>
                        <h3>Parkir &amp; Aman</h3>
                        <p>
                            Area parkir luas dan pengawasan, jadi kamu tinggal
                            fokus di lapangan.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= COURTS ================= -->
        <section class="sec courts" id="lapangan">
            <div class="wrap">
                <div class="sec-head reveal">
                    <span class="eyebrow">Lapangan</span>
                    <h2>Tiga court, satu vibe</h2>
                    <p>
                        Blue court berstandar premium — siap untuk mabar santai
                        sampai laga kompetitif.
                    </p>
                </div>
                <div class="court-grid">
                    <div class="court reveal">
                        <div class="cv">
                            <img
                                src="/website/assets/court.jpg"
                                alt="Court 1"
                                style="object-position: 20% center"
                            />
                        </div>
                        <div class="ov">
                            <span class="tag">Court 01</span>
                            <h3>The Palm</h3>
                            <p>Signature court dengan nuansa oasis penuh.</p>
                        </div>
                    </div>
                    <div class="court reveal d1">
                        <div class="cv">
                            <img
                                src="/website/assets/court.jpg"
                                alt="Court 2"
                                style="object-position: center"
                            />
                        </div>
                        <div class="ov">
                            <span class="tag">Court 02</span>
                            <h3>The Sunset</h3>
                            <p>Favorit untuk sesi sore sampai malam.</p>
                        </div>
                    </div>
                    <div class="court reveal d2">
                        <div class="cv">
                            <img
                                src="/website/assets/court.jpg"
                                alt="Court 3"
                                style="object-position: 80% center"
                            />
                        </div>
                        <div class="ov">
                            <span class="tag">Court 03</span>
                            <h3>The Rally</h3>
                            <p>
                                Court kompetitif untuk turnamen &amp; laga seru.
                            </p>
                        </div>
                    </div>
                </div>
                <div
                    style="text-align: center; margin-top: 44px"
                    class="reveal"
                >
                    <a class="btn btn-primary" href="#book" data-book
                        >Cek Jadwal &amp; Booking
                        <span class="arrow">→</span></a
                    >
                </div>
            </div>
        </section>

        <!-- ================= CAFE ================= -->
        <section class="sec cafe" id="cafe">
            <div class="wrap">
                <div class="cafe-grid">
                    <div class="cafe-visual reveal">
                        <img
                            src="/website/assets/venue.jpg"
                            alt="Cafe RASA — El Oasis"
                        />
                    </div>
                    <div class="cafe-copy">
                        <span class="eyebrow reveal">Cafe RASA</span>
                        <h2
                            class="reveal d1"
                            style="
                                font-size: clamp(2.2rem, 5vw, 3.4rem);
                                font-weight: 800;
                                margin: 18px 0 18px;
                            "
                        >
                            Recharge di pinggir court.
                        </h2>
                        <p
                            class="reveal d2"
                            style="
                                color: rgba(244, 241, 233, 0.78);
                                font-weight: 300;
                                font-size: 1.05rem;
                            "
                        >
                            Selesai rally, tinggal duduk. Cafe RASA menyajikan
                            kopi, makanan, dan minuman segar dengan suasana
                            santai — tempat ngobrol, nunggu giliran, atau
                            nongkrong bareng setelah main.
                        </p>
                        <ul class="cafe-list reveal d3">
                            <li>
                                <svg viewBox="0 0 24 24">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Specialty coffee &amp; signature drinks
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Menu makanan &amp; snack untuk pemain
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Lounge nyaman dengan view lapangan
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Spot ideal untuk nongkrong komunitas
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section id="academy" class="academy-section">
            <div class="wrap academy-heading">
                <div>
                    <span class="eyebrow">El Oasis Academy</span>
                    <h2>Belajar. Bermain. Berkembang.</h2>
                </div>
                <a :href="academyLoginUrl" class="academy-portal"
                    >Masuk portal Academy ↗</a
                >
            </div>
            <AcademyPublicContent
                embedded
                :settings="settings"
                :programs="programs"
                :packages="packages"
            />
        </section>
        <!-- ================= COMMUNITY / MEMBERSHIP ================= -->
        <section class="sec" id="komunitas">
            <div class="wrap">
                <div class="sec-head reveal">
                    <span class="eyebrow">Komunitas &amp; Membership</span>
                    <h2>Main lebih sering, bareng lebih banyak orang</h2>
                    <p>
                        Gabung mabar rutin, ikut level-based session, dan
                        nikmati benefit member El Oasis.
                    </p>
                </div>
                <div class="comm-grid">
                    <div class="mcard basic reveal">
                        <span class="plan">Casual</span>
                        <div class="price">Pay as<br />You Play</div>
                        <p
                            style="
                                color: rgba(244, 241, 233, 0.7);
                                font-weight: 300;
                            "
                        >
                            Buat yang main sesekali. Booking per jam, langsung
                            gas.
                        </p>
                        <ul>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#3ad07a"
                                    fill="none"
                                    stroke-width="2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Booking per sesi via Ayo
                            </li>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#3ad07a"
                                    fill="none"
                                    stroke-width="2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Akses open mabar
                            </li>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#3ad07a"
                                    fill="none"
                                    stroke-width="2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Rental raket &amp; bola
                            </li>
                        </ul>
                        <a
                            class="btn btn-ghost"
                            href="#book"
                            data-book
                            style="width: 100%; justify-content: center"
                            >Mulai Main</a
                        >
                    </div>
                    <div class="mcard pro reveal d1">
                        <span class="badge-pop">Popular</span>
                        <span class="plan">Oasis Member</span>
                        <div class="price">Member<br />Benefits</div>
                        <p>
                            Buat yang main rutin dan pengen jadi bagian dari
                            komunitas inti.
                        </p>
                        <ul>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#04222e"
                                    fill="none"
                                    stroke-width="2.2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Harga member spesial
                            </li>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#04222e"
                                    fill="none"
                                    stroke-width="2.2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Prioritas booking &amp; event
                            </li>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#04222e"
                                    fill="none"
                                    stroke-width="2.2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Mabar rutin sesuai level
                            </li>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#04222e"
                                    fill="none"
                                    stroke-width="2.2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Diskon Cafe RASA &amp; merch
                            </li>
                        </ul>
                        <a
                            class="btn btn-primary"
                            href="#kontak"
                            style="
                                width: 100%;
                                justify-content: center;
                                background: #04222e;
                                color: var(--green);
                            "
                            >Jadi Member</a
                        >
                    </div>
                    <div class="mcard basic reveal d2">
                        <span class="plan">Coaching</span>
                        <div class="price">Belajar<br />Padel</div>
                        <p
                            style="
                                color: rgba(244, 241, 233, 0.7);
                                font-weight: 300;
                            "
                        >
                            Baru mulai atau mau naik level? Ikut sesi coaching
                            bareng pelatih.
                        </p>
                        <ul>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#3ad07a"
                                    fill="none"
                                    stroke-width="2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Kelas pemula sampai lanjutan
                            </li>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#3ad07a"
                                    fill="none"
                                    stroke-width="2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Private &amp; group session
                            </li>
                            <li>
                                <svg
                                    viewBox="0 0 24 24"
                                    stroke="#3ad07a"
                                    fill="none"
                                    stroke-width="2"
                                >
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                Fokus teknik &amp; strategi
                            </li>
                        </ul>
                        <a
                            class="btn btn-ghost"
                            href="#kontak"
                            style="width: 100%; justify-content: center"
                            >Tanya Jadwal</a
                        >
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= EVENTS ================= -->
        <section class="sec events" id="event">
            <div class="wrap">
                <div class="sec-head reveal">
                    <span class="eyebrow">Event &amp; Turnamen</span>
                    <h2>Selalu ada yang seru di El Oasis</h2>
                    <p>
                        Turnamen, mabar, americano, sampai social night —
                        kalender kami tidak pernah sepi.
                    </p>
                </div>
                <div class="ev-list">
                    <div class="ev reveal">
                        <div class="ev-date">
                            <b>SOON</b><span>Jadwal</span>
                        </div>
                        <div class="ev-info">
                            <h3>Oasis Open — Padel Tournament</h3>
                            <p>
                                Turnamen kompetitif antar tim, hadiah menarik,
                                dan atmosfer serius tapi seru.
                            </p>
                        </div>
                        <span class="ev-type">Tournament</span>
                    </div>
                    <div class="ev reveal d1">
                        <div class="ev-date"><b>WKLY</b><span>Rutin</span></div>
                        <div class="ev-info">
                            <h3>Mabar Night — Main Bareng</h3>
                            <p>
                                Sesi open play mingguan. Datang sendiri atau
                                berdua, kami carikan lawan yang seimbang.
                            </p>
                        </div>
                        <span class="ev-type">Mabar</span>
                    </div>
                    <div class="ev reveal d2">
                        <div class="ev-date">
                            <b>MTHLY</b><span>Bulanan</span>
                        </div>
                        <div class="ev-info">
                            <h3>Americano &amp; Social Night</h3>
                            <p>
                                Format americano yang seru untuk semua level,
                                ditutup nongkrong di Cafe RASA.
                            </p>
                        </div>
                        <span class="ev-type">Community</span>
                    </div>
                    <div class="ev reveal d3">
                        <div class="ev-date">
                            <b>NEW</b><span>Program</span>
                        </div>
                        <div class="ev-info">
                            <h3>Ladies &amp; Beginner Session</h3>
                            <p>
                                Sesi ramah pemula dan khusus ladies — tempat
                                aman untuk mulai dan berkembang.
                            </p>
                        </div>
                        <span class="ev-type">Clinic</span>
                    </div>
                </div>
                <div style="margin-top: 40px" class="reveal">
                    <a class="btn btn-ghost" href="#kontak"
                        >Info Event Terbaru di Instagram
                        <span class="arrow">→</span></a
                    >
                </div>
            </div>
        </section>

        <!-- ================= MERCH ================= -->
        <section class="sec" id="merch">
            <div class="wrap">
                <div class="sec-head reveal">
                    <span class="eyebrow">Merchandise</span>
                    <h2>Bawa pulang vibe-nya</h2>
                    <p>
                        Koleksi merch resmi El Oasis — dipakai di dalam dan di
                        luar lapangan.
                    </p>
                </div>
                <div class="merch-grid">
                    <div class="prod reveal">
                        <div class="prod-img" style="background: #f4f4f4">
                            <img
                                src="/website/assets/m-jersey.jpg"
                                alt="Jersey Oasis"
                            />
                        </div>
                        <div class="prod-info">
                            <h3>Jersey Oasis</h3>
                            <div class="p">Available</div>
                            <small>Dry-fit · custom nama &amp; nomor</small>
                        </div>
                    </div>
                    <div class="prod reveal d1">
                        <div class="prod-img">
                            <img
                                src="/website/assets/m-tote.jpg"
                                alt="Tote Bag"
                            />
                        </div>
                        <div class="prod-info">
                            <h3>Tote Bag</h3>
                            <div class="p">Available</div>
                            <small>Canvas premium · Find Your Oasis</small>
                        </div>
                    </div>
                    <div class="prod reveal d2">
                        <div class="prod-img">
                            <img
                                src="/website/assets/m-cap.jpg"
                                alt="Dad Cap"
                            />
                        </div>
                        <div class="prod-info">
                            <h3>Dad Cap</h3>
                            <div class="p">Available</div>
                            <small>Bordir logo · adjustable</small>
                        </div>
                    </div>
                    <div class="prod reveal d3">
                        <div class="prod-img">
                            <img
                                src="/website/assets/m-tee.jpg"
                                alt="Oversize Tee"
                            />
                        </div>
                        <div class="prod-info">
                            <h3>Oversize Tee</h3>
                            <div class="p">Available</div>
                            <small>Desert Court Escape series</small>
                        </div>
                    </div>
                    <div class="prod reveal">
                        <div class="prod-img">
                            <img
                                src="/website/assets/m-bottle.jpg"
                                alt="Sport Bottle"
                            />
                        </div>
                        <div class="prod-info">
                            <h3>Sport Bottle</h3>
                            <div class="p">Available</div>
                            <small>Botol minum ringan El Oasis</small>
                        </div>
                    </div>
                    <div class="prod reveal d1">
                        <div class="prod-img">
                            <img
                                src="/website/assets/m-duffle.jpg"
                                alt="Duffle Bag"
                            />
                        </div>
                        <div class="prod-info">
                            <h3>Duffle Bag</h3>
                            <div class="p">Available</div>
                            <small>Tas olahraga tahan lama</small>
                        </div>
                    </div>
                    <div class="prod reveal d2">
                        <div class="prod-img">
                            <img
                                src="/website/assets/m-socks.jpg"
                                alt="Socks"
                            />
                        </div>
                        <div class="prod-info">
                            <h3>Performance Socks</h3>
                            <div class="p">Available</div>
                            <small>Nyaman &amp; grip di lapangan</small>
                        </div>
                    </div>
                    <div class="prod reveal d3">
                        <div class="prod-img">
                            <img
                                src="/website/assets/m-towel.jpg"
                                alt="Towel"
                            />
                        </div>
                        <div class="prod-info">
                            <h3>Sport Towel</h3>
                            <div class="p">Available</div>
                            <small>Handuk lembut menyerap keringat</small>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= CAREER ================= -->
        <section class="sec career" id="karir">
            <div class="wrap">
                <div class="sec-head reveal">
                    <span class="eyebrow">Karir</span>
                    <h2>Tumbuh bareng El Oasis</h2>
                    <p>
                        Kami cari orang yang suka olahraga, ramah, dan pengen
                        bangun sesuatu yang seru. Tertarik? Kirim CV kamu.
                    </p>
                </div>
                <div class="job-grid">
                    <a class="job reveal" href="#kontak"
                        ><div>
                            <h3>Court &amp; Front Desk Staff</h3>
                            <p>Full-time · Pekanbaru · Operasional harian</p>
                        </div>
                        <div class="go">
                            <svg viewBox="0 0 24 24">
                                <path d="M7 17 17 7M7 7h10v10" />
                            </svg></div
                    ></a>
                    <a class="job reveal d1" href="#kontak"
                        ><div>
                            <h3>Barista Cafe RASA</h3>
                            <p>Full/Part-time · Pekanbaru · F&amp;B</p>
                        </div>
                        <div class="go">
                            <svg viewBox="0 0 24 24">
                                <path d="M7 17 17 7M7 7h10v10" />
                            </svg></div
                    ></a>
                    <a class="job reveal d2" href="#kontak"
                        ><div>
                            <h3>Padel Coach</h3>
                            <p>Freelance · Pekanbaru · Coaching</p>
                        </div>
                        <div class="go">
                            <svg viewBox="0 0 24 24">
                                <path d="M7 17 17 7M7 7h10v10" />
                            </svg></div
                    ></a>
                    <a class="job reveal d3" href="#kontak"
                        ><div>
                            <h3>Social Media &amp; Event Crew</h3>
                            <p>Part-time · Pekanbaru · Marketing</p>
                        </div>
                        <div class="go">
                            <svg viewBox="0 0 24 24">
                                <path d="M7 17 17 7M7 7h10v10" />
                            </svg></div
                    ></a>
                </div>
                <p
                    class="reveal"
                    style="
                        margin-top: 26px;
                        color: rgba(244, 241, 233, 0.6);
                        font-weight: 300;
                    "
                >
                    Tidak ada posisi yang cocok? Tetap kirim CV — kami senang
                    kenalan dengan talenta baru.
                    <span class="ph">DM @eloasis.pku</span>
                </p>
            </div>
        </section>

        <!-- ================= CTA / BOOK ================= -->
        <section class="cta-final" id="book">
            <div class="wrap">
                <h2 class="reveal">Siap turun ke lapangan?</h2>
                <p class="reveal d1">
                    Booking lapangan El Oasis lewat aplikasi partner kami, Ayo
                    Indonesia. Pilih jam, ajak tim, dan sampai jumpa di court.
                </p>
                <div
                    class="reveal d2"
                    style="
                        display: flex;
                        gap: 14px;
                        justify-content: center;
                        flex-wrap: wrap;
                    "
                >
                    <a
                        class="btn btn-primary"
                        id="ayoBtn"
                        :href="bookingUrl || '#kontak'"
                        target="_blank"
                        rel="noopener"
                        >{{
                            bookingUrl
                                ? 'Booking via Ayo'
                                : 'Tanya jadwal & booking'
                        }}
                        <span class="arrow">→</span></a
                    >
                    <a class="btn btn-ghost" href="#kontak">Hubungi Kami</a>
                </div>
                <p
                    class="reveal d3"
                    style="
                        margin-top: 18px;
                        font-size: 0.9rem;
                        color: rgba(4, 34, 46, 0.65);
                    "
                >
                    Informasi jadwal dan booking tersedia melalui Instagram
                    @eloasis.pku.
                </p>
            </div>
        </section>

        <!-- ================= FOOTER / CONTACT ================= -->
        <footer id="kontak">
            <div class="wrap">
                <div class="foot-grid">
                    <div class="foot-brand">
                        <img
                            class="logo"
                            src="/website/assets/logo-white.png"
                            alt="El Oasis"
                        />
                        <p>
                            El Oasis — find your oasis. Tiga lapangan padel
                            premium, Cafe RASA, dan komunitas di jantung
                            Pekanbaru.
                        </p>
                        <div class="socials">
                            <a
                                href="https://instagram.com/eloasis.pku"
                                target="_blank"
                                rel="noopener"
                                aria-label="Instagram"
                            >
                                <svg viewBox="0 0 24 24">
                                    <rect
                                        x="3"
                                        y="3"
                                        width="18"
                                        height="18"
                                        rx="5"
                                    />
                                    <circle cx="12" cy="12" r="4" />
                                    <circle
                                        cx="17.5"
                                        cy="6.5"
                                        r="1"
                                        fill="var(--cream)"
                                        stroke="none"
                                    />
                                </svg>
                            </a>
                            <a
                                href="https://tiktok.com/@eloasis.pku"
                                target="_blank"
                                rel="noopener"
                                aria-label="TikTok"
                            >
                                <svg viewBox="0 0 24 24">
                                    <path
                                        d="M9 12a4 4 0 1 0 4 4V4c1 2 2.5 3 5 3"
                                    />
                                </svg>
                            </a>
                            <a href="#book" data-book aria-label="Booking">
                                <svg viewBox="0 0 24 24">
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="18"
                                        rx="2"
                                    />
                                    <path d="M16 2v4M8 2v4M3 10h18" />
                                </svg>
                            </a>
                        </div>
                    </div>
                    <div class="foot">
                        <h4>Navigasi</h4>
                        <ul>
                            <li><a href="#profil">Profil</a></li>
                            <li><a href="#lapangan">Lapangan</a></li>
                            <li><a href="#cafe">Cafe RASA</a></li>
                            <li><a href="#komunitas">Komunitas</a></li>
                            <li>
                                <a href="#academy">Academy</a
                                ><a href="#event">Event</a>
                            </li>
                        </ul>
                    </div>
                    <div class="foot">
                        <h4>Lainnya</h4>
                        <ul>
                            <li><a href="#merch">Merchandise</a></li>
                            <li><a href="#karir">Karir</a></li>
                            <li><a href="#book" data-book>Booking</a></li>
                            <li>
                                <a
                                    href="https://instagram.com/eloasis.pku"
                                    target="_blank"
                                    rel="noopener"
                                    >Instagram</a
                                >
                            </li>
                            <li>
                                <a
                                    href="https://tiktok.com/@eloasis.pku"
                                    target="_blank"
                                    rel="noopener"
                                    >TikTok</a
                                >
                            </li>
                        </ul>
                    </div>
                    <div class="foot">
                        <h4>Kontak</h4>
                        <ul>
                            <li>Jl. Kuantan 7<br />Pekanbaru, Riau</li>
                            <li>
                                IG / TikTok:
                                <span class="ph">@eloasis.pku</span>
                            </li>
                            <li>WhatsApp: <span class="ph">menyusul</span></li>
                            <li>
                                Booking:
                                <span class="ph">via Ayo (menyusul)</span>
                            </li>
                            <li>Buka setiap hari</li>
                        </ul>
                    </div>
                </div>
                <div class="foot-bottom">
                    <span
                        >© {{ new Date().getFullYear() }} El Oasis Padel ·
                        Pekanbaru. All rights reserved.</span
                    >
                    <span
                        >Find Your Oasis · Rallies, refreshers, good vibes
                        only.</span
                    >
                </div>
            </div>
        </footer>
    </div>
</template>
<style scoped src="../../../css/website.css"></style>
