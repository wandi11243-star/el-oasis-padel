<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    ChevronRight,
    ClipboardCheck,
    MapPin,
    Ticket,
    User,
} from '@lucide/vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { formatDate } from '@/lib/format';
import { index } from '@/routes/academy';
import type { StudentHomeData } from './types';
import { LABELS } from './types';

/** Beranda murid di HP (plan 27 A2): semua angka dari server (StudentHome). */
defineProps<{ home: StudentHomeData }>();
</script>

<template>
    <div class="grid gap-3" data-test="student-home">
        <section
            class="grid gap-3 rounded-2xl bg-brand-gradient p-5 text-white"
            aria-label="Kelas berikutnya"
        >
            <p
                class="flex items-center gap-2 text-xs font-bold tracking-wider uppercase"
            >
                <CalendarClock class="size-4" /> Kelas berikutnya
            </p>
            <template v-if="home.next_session">
                <div>
                    <h2 class="text-2xl leading-tight font-extrabold">
                        {{
                            home.next_session.is_ongoing
                                ? 'Sedang berlangsung'
                                : home.next_session.is_today
                                  ? 'Hari ini'
                                  : formatDate(home.next_session.date)
                        }}
                    </h2>
                    <p class="mt-1 text-lg font-semibold">
                        {{ home.next_session.start_time }}–{{
                            home.next_session.end_time
                        }}
                        WIB
                    </p>
                </div>
                <p class="text-sm">
                    {{ home.next_session.class_name }} · Sesi
                    {{ home.next_session.number }} ·
                    {{ home.next_session.theme }}
                </p>
                <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    <span v-if="home.next_session.court" class="flex gap-1.5"
                        ><MapPin class="mt-0.5 size-4" />{{
                            home.next_session.court
                        }}</span
                    >
                    <span v-if="home.next_session.coach" class="flex gap-1.5"
                        ><User class="mt-0.5 size-4" />{{
                            home.next_session.coach
                        }}</span
                    >
                </p>
            </template>
            <p v-else class="text-sm">
                Belum ada kelas yang dijadwalkan. Hubungi admin Academy untuk
                jadwal berikutnya.
            </p>
        </section>

        <section
            v-for="p in home.packages"
            :key="p.id"
            class="grid gap-2 rounded-2xl border bg-card p-4"
            :aria-label="`Paket ${p.name}`"
        >
            <div class="flex items-start justify-between gap-3">
                <p class="flex items-center gap-2 font-bold">
                    <Ticket class="size-4 text-primary" />{{ p.name }}
                </p>
                <StatusBadge
                    :label="p.is_paid ? 'Lunas' : 'Belum lunas'"
                    :color="p.is_paid ? 'success' : 'warning'"
                />
            </div>
            <div
                class="h-2 overflow-hidden rounded-full bg-muted"
                role="progressbar"
                :aria-valuenow="p.total - p.left"
                aria-valuemin="0"
                :aria-valuemax="p.total"
            >
                <div
                    class="h-full bg-brand-gradient"
                    :style="{
                        width: `${Math.min(100, ((p.total - p.left) / Math.max(1, p.total)) * 100)}%`,
                    }"
                />
            </div>
            <p class="text-sm">
                <b>{{ p.left }}</b> dari {{ p.total }} sesi tersisa
                <span v-if="p.makeup_left" class="text-muted-foreground"
                    >· {{ p.makeup_left }} jatah pengganti</span
                >
            </p>
        </section>

        <Link
            v-if="home.last_assessment"
            :href="index({ query: { section: 'progress' } })"
            class="flex min-h-14 items-center gap-3 rounded-2xl border bg-card p-4"
        >
            <ClipboardCheck class="size-5 shrink-0 text-primary" />
            <span class="min-w-0 flex-1">
                <b class="block">{{
                    LABELS[home.last_assessment.stage] ??
                    home.last_assessment.stage
                }}</b>
                <span class="text-xs text-muted-foreground"
                    >{{ formatDate(home.last_assessment.date) }} · nilai
                    {{ home.last_assessment.average }} / 5<template
                        v-if="home.last_assessment.ready"
                    >
                        · siap naik level</template
                    ></span
                >
            </span>
            <ChevronRight class="size-4 text-muted-foreground" />
        </Link>
    </div>
</template>
