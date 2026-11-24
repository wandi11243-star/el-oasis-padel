<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, watchEffect } from 'vue';
import VisitChart from '@/components/app/customers/VisitChart.vue';
import DataTable from '@/components/app/DataTable.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import '@/lib/charts';
import {
    formatDate,
    formatDuration,
    formatHour,
    formatNumber,
    formatRupiah,
} from '@/lib/format';
import { index } from '@/routes/customers';
import type { Paginated } from '@/types';
import type { CoachUsage, CustomerActivity } from '@/types/customer-activity';

type Habit = { label: string; count: number } | null;
type ReservationRow = {
    id: number;
    code: string | null;
    date: string;
    start_hour: number;
    duration_hours: number;
    court: string;
    status: string;
    attendance: string | null;
    total_amount: number;
};

const props = defineProps<{
    customer: {
        id: number;
        name: string;
        phone: string | null;
        email: string | null;
        notes: string | null;
        member: {
            start_date: string;
            end_date: string;
            is_active: boolean;
        } | null;
    };
    summary: CustomerActivity & {
        visits_per_month: number;
        reservations_count: number;
        no_show_count: number;
        total_spent: number;
    };
    habits: { court: Habit; day: Habit; hour: Habit };
    coaches: CoachUsage[];
    monthly: {
        month: string;
        label: string;
        visits: number;
        minutes: number;
    }[];
    reservations: Paginated<ReservationRow>;
    backUrl: string | null;
}>();

const backLabel = computed(() =>
    props.backUrl ? 'Daftar member' : 'Pelanggan',
);
const backHref = computed(() => props.backUrl ?? index().url);
watchEffect(() =>
    setLayoutProps({
        breadcrumbs: [
            { title: backLabel.value, href: backHref.value },
            { title: 'Profil', href: '#' },
        ],
    }),
);

const contact = computed(
    () =>
        [props.customer.phone, props.customer.email]
            .filter(Boolean)
            .join(' · ') || 'Kontak belum diisi',
);

const habitRows = computed(() => [
    { label: 'Hari tersering', value: props.habits.day },
    { label: 'Jam mulai tersering', value: props.habits.hour },
    { label: 'Lapangan tersering', value: props.habits.court },
]);

const columns: ColumnDef<ReservationRow, unknown>[] = [
    {
        header: 'Tanggal',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap' },
                formatDate(row.original.date),
            ),
    },
    {
        header: 'Kode',
        cell: ({ row }) =>
            h('span', { class: 'font-mono text-xs' }, row.original.code ?? '-'),
    },
    { header: 'Lapangan', cell: ({ row }) => row.original.court },
    {
        header: 'Jam',
        cell: ({ row }) =>
            `${formatHour(row.original.start_hour)} · ${row.original.duration_hours} jam`,
    },
    {
        header: 'Status',
        cell: ({ row }) =>
            h(StatusBadge, {
                enumKey: 'reservationStatus',
                value: row.original.status,
            }),
    },
    {
        header: 'Kehadiran',
        cell: ({ row }) =>
            row.original.attendance
                ? h(StatusBadge, {
                      enumKey: 'attendance',
                      value: row.original.attendance,
                  })
                : '—',
    },
    {
        header: 'Total',
        cell: ({ row }) => h(MoneyText, { value: row.original.total_amount }),
        meta: { align: 'right' },
    },
];

const heading =
    'mb-3 text-[13px] font-bold tracking-wide text-brand-dark uppercase dark:text-foreground';
</script>

<template>
    <Head :title="customer.name" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader :title="customer.name" :description="contact">
            <StatusBadge
                v-if="customer.member"
                :label="
                    customer.member.is_active
                        ? `Member s/d ${formatDate(customer.member.end_date)}`
                        : 'Member expired'
                "
                :color="customer.member.is_active ? 'success' : 'muted'"
            />
            <Button as-child variant="outline"
                ><Link :href="backHref"
                    ><ArrowLeft /> Kembali ke {{ backLabel }}</Link
                ></Button
            >
        </PageHeader>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <KpiCard
                label="Jumlah datang"
                :value="`${formatNumber(summary.visits)} kali`"
                :sub="`Rata-rata ${summary.visits_per_month.toLocaleString('id-ID')} kali/bulan`"
            />
            <KpiCard
                label="Total lama main"
                :value="formatDuration(summary.play_minutes)"
                :sub="`Rata-rata ${formatDuration(summary.average_minutes)} per kunjungan`"
            />
            <KpiCard
                label="Terakhir datang"
                :value="formatDate(summary.last_visit)"
                :sub="`Pertama datang ${formatDate(summary.first_visit)}`"
            />
            <KpiCard
                label="Total belanja"
                :value="formatRupiah(summary.total_spent)"
                :sub="`${formatNumber(summary.reservations_count)} booking · ${formatNumber(summary.no_show_count)} tidak hadir`"
            />
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="rounded-xl bg-card p-5 shadow-sm xl:col-span-2">
                <h2 :class="heading">Jumlah datang per bulan</h2>
                <VisitChart :rows="monthly" />
            </section>
            <div class="flex flex-col gap-4">
                <section class="rounded-xl bg-card p-5 shadow-sm">
                    <h2 :class="heading">Kebiasaan main</h2>
                    <dl class="grid gap-3 text-sm">
                        <div
                            v-for="habit in habitRows"
                            :key="habit.label"
                            class="flex items-baseline justify-between gap-3"
                        >
                            <dt class="text-muted-foreground">
                                {{ habit.label }}
                            </dt>
                            <dd class="text-right font-semibold">
                                <template v-if="habit.value"
                                    >{{ habit.value.label }}
                                    <span
                                        class="font-normal text-muted-foreground"
                                        >({{ habit.value.count }}x)</span
                                    ></template
                                ><template v-else>—</template>
                            </dd>
                        </div>
                    </dl>
                </section>
                <section class="rounded-xl bg-card p-5 shadow-sm">
                    <h2 :class="heading">Coach tersering</h2>
                    <ol v-if="coaches.length" class="grid gap-2 text-sm">
                        <li
                            v-for="coach in coaches"
                            :key="coach.name"
                            class="flex items-baseline justify-between gap-3"
                        >
                            <span class="font-semibold">{{ coach.name }}</span>
                            <span class="text-right text-muted-foreground"
                                >{{ coach.count }} sesi ·
                                {{ formatDuration(coach.minutes) }}</span
                            >
                        </li>
                    </ol>
                    <p v-else class="text-sm text-muted-foreground">
                        Belum ada sesi coach yang selesai.
                    </p>
                </section>
            </div>
        </div>

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <h2 :class="heading">Riwayat booking</h2>
            <DataTable
                :columns="columns"
                :data="reservations.data"
                empty-text="Belum ada booking."
            />
            <PaginationBar :paginator="reservations" />
            <p class="mt-3 text-xs text-muted-foreground">
                Jumlah datang dihitung per tanggal: beberapa booking di hari
                yang sama tetap satu kali datang. Booking batal, belum mulai,
                atau ditandai tidak hadir tidak dihitung. Lama main adalah
                durasi booking atas nama pelanggan ini, ditambah sesi coach
                selesai yang tanpa booking lapangan.
            </p>
        </section>

        <p v-if="customer.notes" class="text-sm text-muted-foreground">
            Catatan: {{ customer.notes }}
        </p>
    </div>
</template>
