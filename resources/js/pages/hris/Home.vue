<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CircleCheck,
    Hourglass,
    LogIn,
    LogOut,
    ScanFace,
    UserX,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatDateTime } from '@/lib/format';
import { create as faceCreate } from '@/routes/hris/face';
import { create as punchCreate } from '@/routes/hris/punch';

type PunchRow = {
    id: number;
    direction: 'in' | 'out';
    work_date: string;
    time: string;
    status: 'valid' | 'pending' | 'rejected';
    reason: string | null;
    late_minutes: number;
    early_leave_minutes: number;
    shift_name: string | null;
};

/** Beranda HRIS (docs/25 §5.2). */
const props = defineProps<{
    employee: { name: string; position: string; is_active: boolean } | null;
    face: { enrolled_at: string | null } | null;
    now: string;
    today: {
        shift: { name: string; start: string; end: string } | null;
        day_off: boolean;
        in: PunchRow | null;
        out: PunchRow | null;
        next: 'in' | 'out' | 'done';
    } | null;
    history: PunchRow[];
}>();

const offset = new Date(props.now).getTime() - Date.now();
const clock = ref('');
const date = ref('');
let tick = 0;
const update = (): void => {
    const d = new Date(Date.now() + offset);
    clock.value = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Asia/Jakarta',
    }).format(d);
    date.value = new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        timeZone: 'Asia/Jakarta',
    }).format(d);
};
onMounted(() => {
    update();
    tick = window.setInterval(update, 1000);
});
onBeforeUnmount(() => clearInterval(tick));

const STATUS = {
    valid: { label: 'Tercatat', color: 'success' },
    pending: { label: 'Menunggu persetujuan', color: 'warning' },
    rejected: { label: 'Ditolak', color: 'danger' },
} as const;

function detail(p: PunchRow): string {
    const parts: string[] = [];

    if (p.late_minutes > 0) {
        parts.push(`telat ${p.late_minutes} menit`);
    }

    if (p.early_leave_minutes > 0) {
        parts.push(`pulang ${p.early_leave_minutes} menit lebih awal`);
    }

    if (p.reason) {
        parts.push(p.reason.toLowerCase());
    }

    return parts.join(' · ');
}

const shiftText = computed(() => {
    const t = props.today;

    if (!t) {
        return '';
    }

    if (t.shift) {
        return `${t.shift.name} ${t.shift.start}–${t.shift.end}`;
    }

    return t.day_off ? 'Libur' : 'Belum ada jadwal';
});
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
            <div class="flex items-end justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm text-muted-foreground">Halo,</p>
                    <h1 class="truncate text-2xl font-extrabold">
                        {{ employee.name }}
                    </h1>
                </div>
                <div class="text-right">
                    <p
                        class="text-3xl font-extrabold tabular-nums"
                        aria-label="Jam server"
                    >
                        {{ clock }}
                    </p>
                    <p class="text-xs text-muted-foreground">{{ date }}</p>
                </div>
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
                v-else-if="today"
                class="grid gap-4 rounded-2xl bg-card p-5 shadow-sm"
                data-test="today"
            >
                <div>
                    <p
                        class="text-xs font-bold tracking-wide text-muted-foreground uppercase"
                    >
                        Shift hari ini
                    </p>
                    <p class="text-lg font-bold">{{ shiftText }}</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div
                        v-for="d in ['in', 'out'] as const"
                        :key="d"
                        class="rounded-xl bg-muted/50 p-3"
                    >
                        <p
                            class="flex items-center gap-1.5 text-xs text-muted-foreground"
                        >
                            <component
                                :is="d === 'in' ? LogIn : LogOut"
                                class="size-3.5"
                            />
                            {{ d === 'in' ? 'Masuk' : 'Pulang' }}
                        </p>
                        <p class="text-xl font-extrabold tabular-nums">
                            {{ today[d]?.time ?? '—' }}
                        </p>
                        <p
                            v-if="today[d] && today[d]!.status !== 'valid'"
                            class="text-xs text-warning-strong"
                        >
                            {{ STATUS[today[d]!.status].label }}
                        </p>
                        <p
                            v-else-if="today[d] && detail(today[d]!)"
                            class="text-xs text-muted-foreground"
                        >
                            {{ detail(today[d]!) }}
                        </p>
                    </div>
                </div>
                <Button
                    v-if="today.next !== 'done'"
                    as-child
                    class="h-14 w-full bg-brand-gradient text-lg"
                    data-test="punch-button"
                    ><Link :href="punchCreate(today.next).url"
                        ><component
                            :is="today.next === 'in' ? LogIn : LogOut"
                        />
                        {{
                            today.next === 'in' ? 'Absen masuk' : 'Absen pulang'
                        }}</Link
                    ></Button
                >
                <p
                    v-else
                    class="flex items-center justify-center gap-2 text-sm font-semibold"
                    :class="today.in?.status === 'pending' || today.out?.status === 'pending' ? 'text-warning-strong' : 'text-success-strong'"
                >
                    <CircleCheck class="size-5" /> {{ today.in?.status === 'pending' || today.out?.status === 'pending' ? 'Absen menunggu persetujuan' : 'Absen hari ini lengkap' }}
                </p>
                <p class="text-xs text-muted-foreground">
                    Wajah terdaftar {{ formatDateTime(face.enrolled_at) }}.
                    Minta admin mereset bila ingin mendaftar ulang.
                </p>
            </section>

            <section v-if="face" class="rounded-2xl bg-card p-5 shadow-sm">
                <h2
                    class="mb-3 text-sm font-bold tracking-wide text-muted-foreground uppercase"
                >
                    Riwayat bulan ini
                </h2>
                <p
                    v-if="!history.length"
                    class="flex items-center gap-2 text-sm text-muted-foreground"
                >
                    <Hourglass class="size-4" /> Belum ada absen bulan ini.
                </p>
                <ul v-else class="divide-y">
                    <li
                        v-for="p in history"
                        :key="p.id"
                        class="flex items-start gap-3 py-2.5"
                    >
                        <component
                            :is="p.direction === 'in' ? LogIn : LogOut"
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm">
                                <b class="tabular-nums">{{ p.time }}</b> ·
                                {{ p.direction === 'in' ? 'Masuk' : 'Pulang' }}
                                <span class="text-muted-foreground"
                                    >· {{ formatDate(p.work_date) }}</span
                                >
                            </p>
                            <p
                                v-if="detail(p)"
                                class="text-xs text-muted-foreground"
                            >
                                {{ detail(p) }}
                            </p>
                        </div>
                        <StatusBadge
                            :label="STATUS[p.status].label"
                            :color="STATUS[p.status].color"
                        />
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
