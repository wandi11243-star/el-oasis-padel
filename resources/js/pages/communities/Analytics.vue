<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowUpRight,
    CalendarClock,
    CalendarDays,
    CalendarRange,
    ChevronRight,
    Clock,
    Flame,
    History,
    MapPin,
    Minus,
    PhoneCall,
    Search,
    Trophy,
    UsersRound,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AvatarInitials from '@/components/app/AvatarInitials.vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import AnalyticsCommunityList from '@/components/app/communities/AnalyticsCommunityList.vue';
import CommunityAnalyticsCharts from '@/components/app/communities/CommunityAnalyticsCharts.vue';
import CommunityPlaySummary from '@/components/app/communities/CommunityPlaySummary.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import IconBadge from '@/components/app/IconBadge.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import { usePermission } from '@/composables/usePermission';
import { Button } from '@/components/ui/button';
import { analytics, create } from '@/routes/communities';
import { index as plays } from '@/routes/communities/plays';
import type { CommunityAnalytics } from '@/types/community-analytics';

const props = defineProps<{
    rows: CommunityAnalytics[];
    alerts: { id: number; name: string; priority: number; message: string }[];
    latest: {
        id: number;
        community_id: number;
        played_on: string;
        booker_name: string | null;
        has_promo: boolean | number;
    }[];
    period: string;
    filters: { month: string; from: string; to: string; today: string };
}>();
const form = useForm({
    period: props.period,
    month: props.filters.month,
    from: props.filters.from,
    to: props.filters.to,
});
watch(
    () => [props.period, props.filters] as const,
    ([period, filters]) => {
        Object.assign(form, {
            period,
            month: filters.month,
            from: filters.from,
            to: filters.to,
        });
    },
);
const { can } = usePermission();
const freshCount = computed(
    () => props.rows.filter((row) => row.first_in_period).length,
);
const activeCount = computed(
    () => props.rows.filter((row) => row.count > 0).length,
);
const selected = ref<number | null>(null);
const detail = computed(
    () => props.rows.find((row) => row.id === selected.value) ?? props.rows[0],
);
const alertCount = computed(
    () => new Set(props.alerts.map((alert) => alert.id)).size,
);
const cities = computed(() => {
    const counts = new Map<string, number>();
    for (const row of props.rows) {
        const city = row.city.trim() || 'Belum diisi';
        counts.set(city, (counts.get(city) ?? 0) + 1);
    }
    return [...counts].sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0]));
});
const people = computed(() => {
    const samples = props.rows.reduce(
        (sum, row) => sum + row.player_samples,
        0,
    );
    return samples
        ? (
              props.rows.reduce((sum, row) => sum + row.player_sum, 0) / samples
          ).toLocaleString('id-ID', { maximumFractionDigits: 1 })
        : '—';
});
const hours = computed(() =>
    (
        props.rows.reduce((sum, row) => sum + row.play_minutes, 0) / 60
    ).toLocaleString('id-ID', { maximumFractionDigits: 1 }),
);
const days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const slots = ['Pagi', 'Siang', 'Sore', 'Malam'];
const cells = computed(() =>
    days.map((day) =>
        slots.map((slot) =>
            props.rows.reduce(
                (sum, row) => sum + (row.matrix[day]?.[slot] ?? 0),
                0,
            ),
        ),
    ),
);
const peak = computed(() => Math.max(1, ...cells.value.flat()));
const names = computed(
    () => new Map(props.rows.map((row) => [row.id, row.name])),
);
const total = computed(() =>
    props.rows.reduce((sum, row) => sum + row.count, 0),
);
const previous = computed(() =>
    props.rows.reduce((sum, row) => sum + (row.previous_count ?? 0), 0),
);
const change = computed(() => total.value - previous.value);
const leaders = computed(() =>
    total.value
        ? props.rows.filter((row) => row.count === props.rows[0].count)
        : [],
);
const direction = computed(() =>
    change.value > 0
        ? 'Lebih sering main'
        : change.value < 0
          ? 'Lebih jarang main'
          : 'Jumlah main tetap',
);
const activityCard = computed(() => {
    const play = `${hours.value} jam · rata-rata ${people.value} pemain`;

    if (props.period === 'all') {
        return {
            label: 'Total aktivitas',
            sub: `${play} · sejak pencatatan dimulai`,
            icon: CalendarDays,
            tone: 'default' as const,
        };
    }

    return {
        label: direction.value,
        sub: `${play} · periode sebelumnya ${previous.value} kali`,
        icon:
            change.value > 0
                ? ArrowUpRight
                : change.value < 0
                  ? ArrowDownRight
                  : Minus,
        tone:
            change.value > 0
                ? ('success' as const)
                : change.value < 0
                  ? ('warning' as const)
                  : ('default' as const),
    };
});
const leaderCard = computed(() => {
    const [first] = leaders.value;

    if (!first) {
        return { value: '—', sub: 'Belum ada catatan main pada periode ini' };
    }

    return leaders.value.length === 1
        ? { value: first.name, sub: `${first.count} kali main` }
        : {
              value: `${leaders.value.length} komunitas seri`,
              sub: `${first.count} kali main per komunitas`,
          };
});

type Period = 'month' | 'range' | '30' | '90' | '180' | 'all';
const periodOptions: { value: Period; label: string }[] = [
    { value: '30', label: '30 hari' },
    { value: '90', label: '90 hari' },
    { value: '180', label: '180 hari' },
    { value: 'month', label: 'Bulanan' },
    { value: 'range', label: 'Rentang tanggal' },
    { value: 'all', label: 'Sejak awal' },
];
const needsInput = computed(
    () => form.period === 'month' || form.period === 'range',
);

/** Pilihan siap pakai langsung diterapkan; bulan dan rentang menunggu isian. */
function choosePeriod(value: Period): void {
    form.period = value;

    if (!needsInput.value) applyPeriod();
}

const date = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeZone: 'UTC',
});

function applyPeriod(): void {
    form.transform(({ period, month, from, to }) => ({
        period,
        ...(period === 'month' ? { month } : {}),
        ...(period === 'range' ? { from, to } : {}),
    })).get(analytics().url, { preserveScroll: true, preserveState: true });
}

function dateLabel(value: string | null): string {
    return value ? date.format(new Date(value + 'T00:00:00Z')) : '—';
}

const habitFacts = computed(() => [
    {
        label: 'Hari favorit',
        value: detail.value?.favorite_days.join(', ') || '—',
        icon: CalendarDays,
    },
    {
        label: 'Jam favorit',
        value: detail.value?.favorite_times.join(', ') || '—',
        icon: Clock,
    },
    {
        label: 'Terakhir datang',
        value: dateLabel(detail.value?.last_play ?? null),
        icon: History,
    },
    {
        label: 'Rata-rata pemain',
        value: detail.value?.average_players?.toLocaleString('id-ID') ?? '—',
        icon: UsersRound,
    },
]);
</script>

<template>
    <Head title="Member & Komunitas" />
    <div class="space-y-4 p-4 sm:p-6">
        <PageHeader
            title="Member & Komunitas"
            description="Analisa komunitas: ringkasan aktivitas dan pola main di El Oasis."
        >
            <Button
                v-if="detail && can('community.play') && can('community.view')"
                as-child
                class="h-auto min-h-9 py-1.5 whitespace-normal"
            >
                <Link :href="plays(detail.id).url + '#catat-main'"
                    >Catat main {{ detail.name }}</Link
                >
            </Button>
            <Button
                v-else-if="!rows.length && can('community.manage')"
                as-child
            >
                <Link :href="create().url">Tambah komunitas</Link>
            </Button>
        </PageHeader>
        <CustomerMembershipTabs active="analytics" />
        <div
            class="grid grid-cols-2 gap-3 xl:grid-cols-4"
            data-test="analytics-kpis"
        >
            <KpiCard
                :label="activityCard.label"
                :value="`${total} kali main`"
                :sub="activityCard.sub"
                :icon="activityCard.icon"
                :tone="activityCard.tone"
            />
            <KpiCard
                label="Paling sering datang"
                :value="leaderCard.value"
                :sub="leaderCard.sub"
                :icon="Trophy"
                tone="info"
            />
            <KpiCard
                label="Perlu dihubungi"
                :value="`${alertCount} komunitas`"
                sub="lewat dari biasanya atau absen lebih dari 60 hari"
                :icon="PhoneCall"
                tone="warning"
            />
            <KpiCard
                label="Komunitas yang datang"
                :value="`${activeCount} dari ${rows.length}`"
                :sub="`${freshCount} main pertama kali pada periode ini`"
                :icon="UsersRound"
                tone="success"
            />
        </div>

        <form
            class="space-y-3 rounded-xl border bg-card p-4 shadow-sm"
            @submit.prevent="applyPeriod"
        >
            <SectionHeading title="Periode" :icon="CalendarRange">
                <ViewToggle
                    label="Periode analisa"
                    :options="periodOptions"
                    :model-value="form.period as Period"
                    @update:model-value="choosePeriod"
                />
            </SectionHeading>
            <div v-if="needsInput" class="flex flex-wrap items-end gap-3">
                <label v-if="form.period === 'month'" class="grid gap-1 text-sm"
                    >Bulan
                    <input
                        v-model="form.month"
                        type="month"
                        :max="filters.today.slice(0, 7)"
                        required
                        class="h-9 rounded-md border bg-background px-3"
                    />
                </label>
                <template v-else>
                    <label class="grid gap-1 text-sm"
                        >Mulai
                        <input
                            v-model="form.from"
                            type="date"
                            :max="form.to || filters.today"
                            required
                            class="h-9 rounded-md border bg-background px-3"
                        />
                    </label>
                    <label class="grid gap-1 text-sm"
                        >Sampai
                        <input
                            v-model="form.to"
                            type="date"
                            :min="form.from"
                            :max="filters.today"
                            required
                            class="h-9 rounded-md border bg-background px-3"
                        />
                    </label>
                </template>
                <Button type="submit" :disabled="form.processing"
                    ><Search /> Terapkan</Button
                >
            </div>
            <p
                v-for="(message, key) in form.errors"
                :key="key"
                role="alert"
                class="text-sm text-destructive"
            >
                {{ message }}
            </p>
        </form>

        <div v-if="!rows.length" class="rounded-xl border bg-card">
            <EmptyState
                :icon="UsersRound"
                title="Belum ada komunitas"
                description="Analisa muncul setelah komunitas dan catatan mainnya ada."
            />
        </div>

        <CommunityAnalyticsCharts
            :rows="rows"
            :show-comparison="period !== 'all'"
        />

        <div v-if="rows.length" class="grid gap-4 lg:grid-cols-2">
            <section
                class="min-w-0 space-y-3 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
            >
                <SectionHeading
                    title="Siapa yang perlu dihubungi?"
                    :icon="PhoneCall"
                    tone="warning"
                />
                <EmptyState
                    v-if="!alerts.length"
                    :icon="PhoneCall"
                    title="Tidak ada yang perlu dihubungi"
                />
                <ul v-else class="grid gap-2">
                    <li v-for="(alert, i) in alerts" :key="alert.id + ':' + i">
                        <Link
                            :href="plays(alert.id).url"
                            class="flex items-center gap-3 rounded-xl border p-3 text-sm transition hover:border-primary hover:bg-muted/50"
                        >
                            <AvatarInitials
                                :name="names.get(alert.id) ?? alert.name"
                            />
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <b class="break-words">{{ alert.name }}</b>
                                    <IconBadge
                                        v-if="alert.priority === 1"
                                        :icon="Flame"
                                        tone="danger"
                                        >Prioritas</IconBadge
                                    >
                                </span>
                                <span class="block text-muted-foreground">{{
                                    alert.message
                                }}</span>
                            </span>
                            <ChevronRight
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
            </section>
            <section
                class="min-w-0 space-y-3 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
            >
                <SectionHeading
                    title="Main terbaru"
                    :icon="History"
                    tone="info"
                />
                <EmptyState
                    v-if="!latest.length"
                    :icon="History"
                    title="Belum ada riwayat main"
                />
                <ul v-else class="grid gap-2">
                    <li v-for="play in latest" :key="play.id">
                        <Link
                            :href="plays(play.community_id).url"
                            class="flex items-center gap-3 rounded-xl border p-3 text-sm transition hover:border-primary hover:bg-muted/50"
                        >
                            <AvatarInitials
                                :name="names.get(play.community_id) ?? '?'"
                            />
                            <span class="min-w-0 flex-1">
                                <b class="block break-words">{{
                                    names.get(play.community_id)
                                }}</b>
                                <span class="block text-muted-foreground">{{
                                    [
                                        dateLabel(play.played_on),
                                        play.booker_name,
                                        play.has_promo
                                            ? 'Pakai promo'
                                            : 'Tanpa promo',
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}</span>
                            </span>
                            <ChevronRight
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
            </section>
        </div>

        <div
            v-if="rows.length"
            class="grid items-start gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]"
        >
            <section
                class="min-w-0 space-y-3 overflow-x-auto rounded-xl border bg-card p-4 shadow-sm sm:p-5"
            >
                <SectionHeading
                    title="Kapan komunitas main?"
                    :icon="Clock"
                    description="Makin pekat warnanya, makin sering."
                />
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th scope="col" class="text-left">Hari</th>
                            <th
                                v-for="slot in slots"
                                :key="slot"
                                scope="col"
                                class="px-2 py-1"
                            >
                                {{ slot }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(day, index) in days"
                            :key="day"
                            class="border-t"
                        >
                            <th
                                scope="row"
                                class="py-1.5 text-left font-normal"
                            >
                                {{ day }}
                            </th>
                            <td
                                v-for="(count, column) in cells[index]"
                                :key="column"
                                class="px-2 text-center tabular-nums"
                                :style="{
                                    backgroundColor: count
                                        ? 'rgba(23, 162, 184, ' +
                                          (0.08 + (count / peak) * 0.32) +
                                          ')'
                                        : undefined,
                                }"
                            >
                                {{ count || '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
            <section
                class="min-w-0 space-y-3 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
            >
                <SectionHeading
                    title="Asal kota"
                    :icon="MapPin"
                    tone="success"
                />
                <ul class="grid gap-3">
                    <li v-for="[city, count] in cities" :key="city">
                        <p class="flex justify-between gap-2 text-sm">
                            <span class="min-w-0 break-words">{{ city }}</span>
                            <b class="shrink-0">{{ count }} komunitas</b>
                        </p>
                        <div
                            class="mt-1 h-1.5 overflow-hidden rounded-full bg-muted"
                            aria-hidden="true"
                        >
                            <div
                                class="h-full rounded-full bg-success"
                                :style="{
                                    width: `${(count / rows.length) * 100}%`,
                                }"
                            />
                        </div>
                    </li>
                </ul>
            </section>
        </div>

        <section
            v-if="detail"
            class="space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
            <SectionHeading
                title="Lihat kebiasaan satu komunitas"
                :icon="CalendarClock"
                tone="info"
            >
                <select
                    v-model="selected"
                    aria-label="Pilih komunitas"
                    class="h-9 max-w-full rounded-md border bg-background px-3 text-sm"
                >
                    <option :value="null">
                        {{ rows[0].name }} (urutan pertama)
                    </option>
                    <option
                        v-for="row in rows.slice(1)"
                        :key="row.id"
                        :value="row.id"
                    >
                        {{ row.name }}
                    </option>
                </select>
            </SectionHeading>
            <dl class="grid grid-cols-2 gap-3 text-sm lg:grid-cols-4">
                <div
                    v-for="fact in habitFacts"
                    :key="fact.label"
                    class="rounded-lg bg-muted/50 p-3"
                >
                    <dt
                        class="flex items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <component
                            :is="fact.icon"
                            class="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        {{ fact.label }}
                    </dt>
                    <dd class="mt-1 font-bold break-words">{{ fact.value }}</dd>
                </div>
            </dl>
            <details class="space-y-3">
                <summary class="disclosure-button text-sm font-medium">
                    Lihat detail hari, jam, dan jadwal pengurus
                </summary>
                <CommunityPlaySummary :row="detail" />
                <Button as-child variant="outline" size="sm">
                    <Link :href="plays(detail.id).url"
                        >Buka riwayat main <ChevronRight
                    /></Link>
                </Button>
            </details>
        </section>

        <AnalyticsCommunityList
            v-if="rows.length"
            :rows="rows"
            :show-previous="period !== 'all'"
        />
        <p class="text-xs text-muted-foreground">
            Satu komunitas dihitung sekali per tanggal main (WIB).
        </p>
    </div>
</template>
