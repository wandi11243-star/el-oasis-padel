<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CircleCheck, Clock, ScanFace, UserX } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { create as faceCreate } from '@/routes/hris/face';

/** Beranda HRIS (docs/25 §5). Absen masuk/pulang ditambahkan di H4. */
defineProps<{
    employee: { name: string; position: string; is_active: boolean } | null;
    face: { enrolled_at: string | null } | null;
}>();
</script>

<template>
    <Head title="Absensi" />

    <div class="grid gap-4">
        <section
            v-if="!employee || !employee.is_active"
            class="rounded-2xl bg-card p-5 text-center shadow-sm"
            role="alert"
        >
            <UserX class="mx-auto size-10 text-muted-foreground" />
            <h1 class="mt-3 text-lg font-bold">
                {{
                    employee
                        ? 'Data karyawan Anda nonaktif'
                        : 'Akun belum tertaut ke karyawan'
                }}
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Hubungi admin El Oasis untuk menautkan akun ini ke data karyawan
                Anda.
            </p>
        </section>

        <template v-else>
            <div>
                <p class="text-sm text-muted-foreground">Halo,</p>
                <h1 class="text-2xl font-extrabold">{{ employee.name }}</h1>
                <p class="text-sm text-muted-foreground">
                    {{ employee.position }}
                </p>
            </div>

            <section
                v-if="!face"
                class="rounded-2xl bg-card p-5 shadow-sm"
                data-test="face-missing"
            >
                <ScanFace class="size-10 text-primary" />
                <h2 class="mt-3 text-lg font-bold">Daftarkan wajah dulu</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Sekali saja, sekitar 1 menit. Siapkan tempat terang. Wajah
                    dipakai untuk memastikan absen dilakukan oleh Anda sendiri.
                </p>
                <Button
                    as-child
                    class="mt-4 h-12 w-full bg-brand-gradient text-base"
                    ><Link :href="faceCreate().url">Daftar wajah</Link></Button
                >
            </section>

            <section
                v-else
                class="flex items-start gap-3 rounded-2xl bg-card p-5 shadow-sm"
                data-test="face-ready"
            >
                <CircleCheck class="mt-0.5 size-6 shrink-0 text-success" />
                <div>
                    <h2 class="font-bold">Wajah terdaftar</h2>
                    <p class="text-sm text-muted-foreground">
                        {{ formatDateTime(face.enrolled_at) }}. Minta admin
                        mereset bila ingin mendaftar ulang.
                    </p>
                </div>
            </section>

            <section
                class="flex items-start gap-3 rounded-2xl border border-dashed p-5 text-muted-foreground"
            >
                <Clock class="mt-0.5 size-6 shrink-0" />
                <p class="text-sm">
                    Tombol absen masuk dan pulang akan muncul di sini setelah
                    fitur absen diaktifkan.
                </p>
            </section>
        </template>
    </div>
</template>
