<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarDays,
    CircleCheck,
    Clock3,
    House,
    ListChecks,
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
const greeting = ref('Selamat datang');
let tick = 0;
const update = (): void => {
    const d = new Date(Date.now() + offset);
    clock.value = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Asia/Jakarta',
    }).format(d);
    const hour = Number(
        new Intl.DateTimeFormat('en-GB', {
            hour: '2-digit',
            hourCycle: 'h23',
            timeZone: 'Asia/Jakarta',
        }).format(d),
    );
    greeting.value =
        hour < 11
            ? 'Selamat pagi'
            : hour < 15
              ? 'Selamat siang'
              : hour < 19
                ? 'Selamat sore'
                : 'Selamat malam';
    date.value = new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    }).format(d);
};
onMounted(() => {
    update();
    tick = window.setInterval(update, 1000);
});
onBeforeUnmount(() => clearInterval(tick));

const sections = [
    { id: 'beranda', label: 'Beranda', icon: House },
    { id: 'absen', label: 'Absen', icon: Clock3 },
    { id: 'riwayat', label: 'Riwayat', icon: ListChecks },
] as const;
const activeSection = ref<(typeof sections)[number]['id']>('beranda');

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

    <div id="beranda" class="grid gap-4 pb-20">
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
            <div class="flex items-center gap-3 py-2">
                <span
                    class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-dark-gradient text-lg font-bold text-white"
                    aria-hidden="true"
                    >{{ employee.name.trim().slice(0, 1).toUpperCase() }}</span
                >
                <div class="min-w-0">
                    <p class="text-sm text-muted-foreground">{{ greeting }},</p>
                    <h1 class="text-xl font-extrabold break-words">
                        {{ employee.name }}
                    </h1>
                </div>
            </div>

            <section
                v-if="!face"
                id="absen"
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
                id="absen"
                class="overflow-hidden rounded-3xl border bg-card shadow-sm"
                data-test="today"
            >
                <header
                    class="flex items-center gap-3 bg-brand-dark-gradient px-4 py-4 text-white"
                >
                    <CalendarDays class="size-6 shrink-0" aria-hidden="true" />
                    <div class="min-w-0 grow">
                        <p class="text-xs font-medium text-white/90">
                            Shift hari ini
                        </p>
                        <p class="text-sm font-bold">{{ date }}</p>
                    </div>
                    <span
                        class="text-sm font-bold tabular-nums"
                        aria-label="Jam server"
                        >{{ clock }}</span
                    >
                </header>
                <div class="grid gap-4 p-4">
                    <div class="text-center">
                        <h2 class="text-lg font-bold">{{ shiftText }}</h2>
                        <p
                            v-if="!today.shift"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            Absen di luar jadwal perlu alasan dan persetujuan
                            admin.
                        </p>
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
                    <div
                        v-if="today.next !== 'done'"
                        class="grid grid-cols-2 gap-1 rounded-xl bg-muted p-1"
                    >
                        <template
                            v-for="direction in ['in', 'out'] as const"
                            :key="direction"
                        >
                            <Button
                                v-if="today.next === direction"
                                as-child
                                class="h-11 w-full bg-brand-gradient text-xs sm:text-sm"
                                data-test="punch-button"
                            >
                                <Link :href="punchCreate(direction).url">
                                    <component
                                        :is="
                                            direction === 'in' ? LogIn : LogOut
                                        "
                                    />
                                    {{
                                        direction === 'in'
                                            ? 'Absen masuk'
                                            : 'Absen pulang'
                                    }}
                                </Link>
                            </Button>
                            <Button
                                v-else
                                disabled
                                variant="ghost"
                                class="h-11 w-full text-xs sm:text-sm"
                            >
                                <component
                                    :is="direction === 'in' ? LogIn : LogOut"
                                />
                                {{
                                    direction === 'in'
                                        ? 'Absen masuk'
                                        : 'Absen pulang'
                                }}
                            </Button>
                        </template>
                    </div>
                    <p
                        v-else
                        class="flex items-center justify-center gap-2 text-sm font-semibold"
                        :class="
                            today.in?.status === 'pending' ||
                            today.out?.status === 'pending'
                                ? 'text-warning-strong'
                                : 'text-success-strong'
                        "
                    >
                        <CircleCheck class="size-5" />
                        {{
                            today.in?.status === 'pending' ||
                            today.out?.status === 'pending'
                                ? 'Absen menunggu persetujuan'
                                : 'Absen hari ini lengkap'
                        }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Wajah terdaftar {{ formatDateTime(face.enrolled_at) }}.
                        Minta admin mereset bila ingin mendaftar ulang.
                    </p>
                </div>
            </section>

            <nav
                aria-label="Pintasan HRIS"
                class="grid grid-cols-2 gap-2 rounded-2xl border bg-card p-3 shadow-sm"
            >
                <a
                    href="#absen"
                    class="flex items-center gap-2 rounded-lg p-2 text-sm font-medium hover:bg-muted"
                    @click="activeSection = 'absen'"
                >
                    <span
                        class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary"
                        ><Clock3 class="size-5"
                    /></span>
                    {{ face ? 'Absensi' : 'Daftar wajah' }}
                </a>
                <a
                    href="#riwayat"
                    class="flex items-center gap-2 rounded-lg p-2 text-sm font-medium hover:bg-muted"
                    @click="activeSection = 'riwayat'"
                >
                    <span
                        class="grid size-9 shrink-0 place-items-center rounded-xl bg-success/10 text-success-strong"
                        ><ListChecks class="size-5"
                    /></span>
                    Riwayat
                </a>
            </nav>

            <section
                id="riwayat"
                class="rounded-2xl border bg-card p-4 shadow-sm"
            >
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
            <nav
                aria-label="Navigasi HRIS"
                class="fixed inset-x-0 bottom-0 z-20 border-t bg-card px-3 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-sm"
            >
                <div class="mx-auto grid max-w-xl grid-cols-3 gap-2">
                    <a
                        v-for="item in sections"
                        :key="item.id"
                        :href="'#' + item.id"
                        :aria-current="
                            activeSection === item.id ? 'location' : undefined
                        "
                        class="flex min-h-12 items-center justify-center gap-1.5 rounded-xl text-xs font-semibold sm:text-sm"
                        :class="
                            activeSection === item.id
                                ? 'bg-primary/10 text-primary'
                                : 'text-muted-foreground'
                        "
                        @click="activeSection = item.id"
                    >
                        <component
                            :is="item.icon"
                            class="size-4"
                            aria-hidden="true"
                        />
                        {{ item.label }}
                    </a>
                </div>
            </nav>
        </template>
    </div>
</template>
