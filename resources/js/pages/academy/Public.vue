<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    Check,
    ArrowUpRight,
    GraduationCap,
    CalendarDays,
    ChartNoAxesCombined,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { apply } from '@/routes/academy';
import { login } from '@/routes';
import { formatRupiah } from '@/lib/format';
import type {
    Workspace,
    Package,
    Program,
} from '@/components/app/academy/types';
const props = defineProps<{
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
}>();
const form = useForm({
    name: '',
    phone: '',
    experience: 'Belum pernah bermain',
    package_id: props.packages[0]?.id ?? null,
});
function submit(): void {
    form.post(apply().url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('name', 'phone');
        },
    });
}
</script>
<template>
    <Head title="El Oasis Academy" />
    <div class="min-h-screen bg-background text-foreground">
        <header class="border-b bg-card">
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-4"
            >
                <a href="#" class="flex items-center gap-3"
                    ><AppLogoIcon class="size-10" />
                    <div>
                        <b
                            class="text-[12px] font-semibold tracking-[0.2em] text-[#1b6fd8]"
                            >EL OASIS</b
                        >
                        <p
                            class="text-[21px] leading-tight font-extrabold tracking-[0.14em] text-[#123f70] dark:text-[#a9d4ff]"
                        >
                            ACADEMY
                        </p>
                    </div></a
                ><Button as-child variant="outline"
                    ><a :href="login({ query: { portal: 'academy' } }).url"
                        >Masuk Academy <ArrowUpRight class="size-4" /></a
                ></Button>
            </div>
        </header>
        <main class="mx-auto grid max-w-6xl gap-16 px-5 py-12 sm:py-20">
            <section class="grid items-center gap-8 lg:grid-cols-[1.3fr_1fr]">
                <div>
                    <p
                        class="text-xs font-bold tracking-[0.2em] text-primary uppercase"
                    >
                        Belajar. Bermain. Berkembang.
                    </p>
                    <h1
                        class="mt-5 max-w-2xl text-4xl leading-tight font-extrabold tracking-tight sm:text-5xl"
                    >
                        {{
                            settings?.tagline ??
                            'Latihan terarah, progres terlihat, punya teman bermain.'
                        }}
                    </h1>
                    <p
                        class="mt-5 max-w-xl text-base leading-relaxed text-muted-foreground"
                    >
                        Mulai dari penilaian awal, berlatih dalam kelas yang
                        sesuai, dan lihat perkembanganmu bersama coach El Oasis.
                    </p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <Button as-child class="bg-brand-gradient"
                            ><a href="#daftar">Ajukan penilaian awal</a></Button
                        ><Button as-child variant="outline"
                            ><a href="#program">Temukan programmu</a></Button
                        >
                    </div>
                    <p class="mt-5 text-xs text-muted-foreground">
                        Sudah punya akun El Oasis Team? Gunakan akun yang sama
                        untuk masuk Academy.
                    </p>
                </div>
                <div
                    class="relative overflow-hidden rounded-3xl bg-brand-gradient p-7 text-white sm:p-9"
                >
                    <div
                        class="pointer-events-none absolute -top-16 -right-16 size-56 rounded-full border-40 border-white/10"
                    />
                    <GraduationCap class="relative size-12" />
                    <p
                        class="relative mt-10 text-xs font-bold tracking-widest uppercase"
                    >
                        Jalur perkembanganmu
                    </p>
                    <div class="relative mt-4 grid gap-4">
                        <div
                            v-for="(p, i) in programs.filter(
                                (p) => p.is_active,
                            )"
                            :key="p.id"
                            class="flex items-center gap-4 border-t border-white/25 pt-4"
                        >
                            <span class="text-sm opacity-70">0{{ i + 1 }}</span
                            ><b class="flex-1 text-lg">{{ p.name }}</b
                            ><ArrowUpRight class="size-4" />
                        </div>
                    </div>
                </div>
            </section>
            <section class="grid gap-4 sm:grid-cols-3">
                <article
                    v-for="feature in [
                        {
                            icon: CalendarDays,
                            title: 'Latihan terstruktur',
                            text: 'Materi teknik, drill, dan permainan situasi di setiap sesi.',
                        },
                        {
                            icon: ChartNoAxesCombined,
                            title: 'Progres terlihat',
                            text: 'Enam aspek permainan dan tes 10 bola, dengan catatan coach.',
                        },
                        {
                            icon: GraduationCap,
                            title: 'Kelas yang sesuai',
                            text: 'Mulai dari asesmen agar level latihan tepat untukmu.',
                        },
                    ]"
                    :key="feature.title"
                    class="rounded-xl border bg-card p-5"
                >
                    <component :is="feature.icon" class="size-6 text-primary" />
                    <h2 class="mt-4 font-bold">{{ feature.title }}</h2>
                    <p
                        class="mt-2 text-sm leading-relaxed text-muted-foreground"
                    >
                        {{ feature.text }}
                    </p>
                </article>
            </section>
            <section id="program" class="grid gap-6">
                <div>
                    <p
                        class="text-xs font-bold tracking-widest text-primary uppercase"
                    >
                        Program
                    </p>
                    <h2 class="mt-2 text-2xl font-extrabold">
                        Dari pukulan pertama hingga siap bertanding.
                    </h2>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <article
                        v-for="p in programs"
                        :key="p.id"
                        class="grid gap-3 rounded-xl border bg-card p-6"
                    >
                        <span
                            class="text-xs font-bold text-primary uppercase"
                            >{{
                                p.is_active ? 'Tersedia' : 'Segera hadir'
                            }}</span
                        >
                        <h3 class="text-xl font-bold">{{ p.name }}</h3>
                        <p class="text-sm font-medium">{{ p.audience }}</p>
                        <p
                            class="text-sm leading-relaxed text-muted-foreground"
                        >
                            {{ p.focus }}
                        </p>
                    </article>
                </div>
            </section>
            <section id="paket" class="grid gap-6">
                <h2 class="text-2xl font-extrabold">
                    Pilih langkah pertamamu.
                </h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="p in packages"
                        :key="p.id"
                        class="flex flex-col gap-4 rounded-xl border bg-card p-6"
                    >
                        <span
                            class="text-xs font-bold text-primary uppercase"
                            >{{ p.kind }}</span
                        >
                        <h3 class="text-lg font-bold">{{ p.name }}</h3>
                        <b class="text-brand-gradient text-2xl">{{
                            p.price === null
                                ? 'Tanya admin'
                                : formatRupiah(p.price)
                        }}</b>
                        <p class="flex-1 text-sm text-muted-foreground">
                            {{ p.description }}
                        </p>
                        <p class="flex items-center gap-2 text-sm">
                            <Check class="size-4 text-primary" />{{
                                p.sessions
                            }}
                            sesi Â· {{ p.makeup_quota }} pengganti
                        </p>
                        <Button
                            as-child
                            variant="outline"
                            @click="form.package_id = p.id"
                            ><a href="#daftar">Saya tertarik</a></Button
                        >
                    </article>
                </div>
            </section>
            <section
                id="daftar"
                class="grid gap-8 rounded-2xl border bg-card p-6 sm:p-8 lg:grid-cols-2"
            >
                <div>
                    <p
                        class="text-xs font-bold tracking-widest text-primary uppercase"
                    >
                        Mulai di sini
                    </p>
                    <h2 class="mt-3 text-2xl font-extrabold">
                        Kenalan dulu dengan coach.
                    </h2>
                    <p
                        class="mt-3 text-sm leading-relaxed text-muted-foreground"
                    >
                        Tinggalkan nama dan WhatsApp. Admin akan menghubungimu
                        untuk jadwal penilaian awal dan informasi paket.
                    </p>
                    <p class="mt-5 text-xs text-muted-foreground">
                        {{ settings?.address }}<br />{{ settings?.instagram }}
                    </p>
                </div>
                <form class="grid gap-4" @submit.prevent="submit">
                    <div
                        v-if="form.recentlySuccessful"
                        role="status"
                        class="rounded-lg bg-primary/10 p-4 text-sm text-primary"
                    >
                        Pengajuan diterima. Admin akan menghubungi kamu melalui
                        WhatsApp.
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="prospect-name">Nama lengkap</Label
                        ><Input
                            id="prospect-name"
                            v-model="form.name"
                            autocomplete="name"
                            required
                        /><InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="prospect-phone">WhatsApp</Label
                        ><Input
                            id="prospect-phone"
                            v-model="form.phone"
                            type="tel"
                            autocomplete="tel"
                            placeholder="08â€¦"
                            required
                        /><InputError :message="form.errors.phone" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="prospect-experience"
                            >Pengalaman bermain</Label
                        ><select
                            id="prospect-experience"
                            v-model="form.experience"
                            class="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option>Belum pernah bermain</option>
                            <option>Baru beberapa kali</option>
                            <option>Rutin, ingin lebih konsisten</option>
                            <option>Ingin mulai berkompetisi</option></select
                        ><InputError :message="form.errors.experience" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="prospect-package">Paket diminati</Label
                        ><select
                            id="prospect-package"
                            v-model.number="form.package_id"
                            required
                            class="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option
                                v-for="p in packages"
                                :key="p.id"
                                :value="p.id"
                            >
                                {{ p.name }}
                            </option></select
                        ><InputError :message="form.errors.package_id" />
                    </div>
                    <Button
                        class="bg-brand-gradient"
                        :disabled="form.processing"
                        >Kirim pengajuan</Button
                    >
                </form>
            </section>
            <section v-if="settings?.policies.length" class="grid gap-3">
                <h2 class="text-lg font-bold">Sebelum mulai latihan</h2>
                <p
                    v-for="policy in settings.policies"
                    :key="policy"
                    class="border-b py-3 text-sm leading-relaxed text-muted-foreground"
                >
                    {{ policy }}
                </p>
            </section>
        </main>
        <footer
            class="border-t px-5 py-6 text-center text-xs text-muted-foreground"
        >
            El Oasis Padel Â· Academy Â· {{ settings?.address }}
        </footer>
    </div>
</template>
