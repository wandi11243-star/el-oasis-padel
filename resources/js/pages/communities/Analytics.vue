<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDownRight, ArrowUpRight, ChevronRight, Minus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import RecordLink from '@/components/app/RecordLink.vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import CommunityAnalyticsCharts from '@/components/app/communities/CommunityAnalyticsCharts.vue';
import CommunityPlaySummary from '@/components/app/communities/CommunityPlaySummary.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { usePermission } from '@/composables/usePermission';
import { Button } from '@/components/ui/button';
import { isAreaClick } from '@/lib/row-click';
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

function statusLabel(row: CommunityAnalytics): string {
    return row.status === 'Telat dari pola'
        ? 'Sudah lewat dari jadwal biasanya'
        : row.status;
}

function dateLabel(value: string | null): string {
    return value ? date.format(new Date(value + 'T00:00:00Z')) : '—';
}

/** The whole table row opens the community's play history. */
function openPlays(event: MouseEvent, communityId: number): void {
    if (isAreaClick(event)) router.visit(plays(communityId).url);
}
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
        <form
            class="flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4"
            @submit.prevent="applyPeriod"
        >
            <label class="grid gap-1 text-sm"
                >Periode
                <select
                    v-model="form.period"
                    class="h-9 rounded-md border bg-background px-3"
                >
                    <option value="month">Bulanan</option>
                    <option value="range">Rentang tanggal</option>
                    <option value="30">30 hari terakhir</option>
                    <option value="90">90 hari terakhir</option>
                    <option value="180">180 hari terakhir</option>
                    <option value="all">Sejak awal</option>
                </select>
            </label>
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
            <template v-if="form.period === 'range'">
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
            <Button type="submit" :disabled="form.processing">Terapkan</Button>
            <p
                v-for="(message, key) in form.errors"
                :key="key"
                role="alert"
                class="w-full text-sm text-destructive"
            >
                {{ message }}
            </p>
        </form>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <section class="min-w-0 rounded-xl border bg-card p-4 shadow-sm">
                <h2
                    class="flex items-center gap-2 text-sm font-semibold text-muted-foreground"
                >
                    <component
                        v-if="period !== 'all'"
                        :is="
                            change > 0
                                ? ArrowUpRight
                                : change < 0
                                  ? ArrowDownRight
                                  : Minus
                        "
                        class="size-4"
                        aria-hidden="true"
                    />
                    {{ period === 'all' ? 'Total aktivitas' : direction }}
                </h2>
                <p class="mt-2 text-2xl font-semibold">{{ total }} kali main</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ hours }} jam main · rata-rata {{ people }} pemain
                </p>
                <p
                    v-if="period !== 'all'"
                    class="mt-1 text-sm text-muted-foreground"
                >
                    Periode sebelumnya (durasi sama): {{ previous }} kali.
                </p>
                <p v-else class="mt-1 text-sm text-muted-foreground">
                    Sejak pencatatan dimulai.
                </p>
            </section>
            <section class="min-w-0 rounded-xl border bg-card p-4 shadow-sm">
                <h2 class="text-sm font-semibold text-muted-foreground">
                    Paling sering datang
                </h2>
                <p
                    v-if="leaders.length === 1"
                    class="mt-2 text-lg font-semibold break-words"
                >
                    {{ leaders[0].name }}
                </p>
                <p
                    v-else-if="leaders.length"
                    class="mt-2 text-lg font-semibold"
                >
                    {{ leaders.length }} komunitas seri
                </p>
                <p v-else class="mt-2 text-sm">
                    Belum ada catatan main pada periode ini.
                </p>
                <p
                    v-if="leaders.length"
                    class="mt-1 text-sm text-muted-foreground"
                >
                    {{ leaders[0].count }} kali main<span
                        v-if="leaders.length > 1"
                    >
                        per komunitas</span
                    >.
                </p>
            </section>
            <section class="min-w-0 rounded-xl border bg-card p-4 shadow-sm">
                <h2 class="text-sm font-semibold text-muted-foreground">
                    Perlu dihubungi
                </h2>
                <p class="mt-2 text-2xl font-semibold">
                    {{ alertCount }} komunitas
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Sudah lebih lama absen dari biasanya atau lebih dari 60
                    hari.
                </p>
            </section>
            <section class="min-w-0 rounded-xl border bg-card p-4 shadow-sm">
                <h2 class="text-sm font-semibold text-muted-foreground">
                    Komunitas yang datang
                </h2>
                <p class="mt-2 text-2xl font-semibold">
                    {{ activeCount }} dari {{ rows.length }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ freshCount }} komunitas main pertama kali pada periode
                    ini.
                </p>
            </section>
        </div>

        <CommunityAnalyticsCharts
            :rows="rows"
            :show-comparison="period !== 'all'"
        />

        <section
            v-if="rows.length"
            class="overflow-x-auto rounded-xl border bg-card p-4"
        >
            <h2 class="mb-3 font-semibold">Kapan komunitas main?</h2>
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
                        <th scope="row" class="py-1 text-left font-normal">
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
            v-if="alerts.length"
            class="space-y-2 rounded-xl border bg-card p-4"
        >
            <h2 class="font-semibold">Siapa yang perlu dihubungi?</h2>
            <ul class="divide-y text-sm">
                <li
                    v-for="(alert, i) in alerts"
                    :key="alert.id + ':' + i"
                    class="py-1"
                >
                    <Link
                        :href="plays(alert.id).url"
                        class="flex items-center justify-between gap-3 rounded-lg border border-transparent p-2 hover:border-border hover:bg-muted/60"
                    >
                        <span class="min-w-0">
                            <span class="block font-medium">{{
                                alert.name
                            }}</span>
                            <span class="block text-muted-foreground">{{
                                alert.message
                            }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-2">
                            <span
                                v-if="alert.priority === 1"
                                class="rounded-full bg-destructive/10 px-2 py-1 text-xs text-destructive"
                                >Prioritas</span
                            >
                            <ChevronRight
                                class="size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="detail" class="space-y-4 rounded-xl border bg-card p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">Lihat kebiasaan satu komunitas</h2>
                <select
                    v-model="selected"
                    aria-label="Pilih komunitas"
                    class="max-w-full rounded-md border bg-background px-3 py-2 text-sm"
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
            </div>
            <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                <div>
                    <dt class="text-muted-foreground">Hari favorit</dt>
                    <dd class="font-medium">
                        {{ detail.favorite_days.join(', ') || '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Jam favorit</dt>
                    <dd class="font-medium">
                        {{ detail.favorite_times.join(', ') || '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Terakhir datang</dt>
                    <dd class="font-medium">
                        {{ dateLabel(detail.last_play) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Rata-rata pemain</dt>
                    <dd class="font-medium">
                        {{ detail.average_players ?? '—' }}
                    </dd>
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

        <details v-if="rows.length" class="rounded-xl border bg-card p-4">
            <summary class="disclosure-button font-semibold">
                Lihat tabel semua komunitas
            </summary>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="p-2">Komunitas</th>
                            <th class="p-2">Kali main</th>
                            <th v-if="period !== 'all'" class="p-2">
                                Sebelumnya
                            </th>
                            <th class="p-2">Kebiasaan</th>
                            <th class="p-2">Hari dan waktu favorit</th>
                            <th class="p-2">Main pakai promo</th>
                            <th class="p-2">Terakhir main</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="row in rows"
                            :key="row.id"
                            class="cursor-pointer hover:bg-muted/60"
                            @click="openPlays($event, row.id)"
                        >
                            <th scope="row" class="p-2 font-medium">
                                <RecordLink :href="plays(row.id).url">{{
                                    row.name
                                }}</RecordLink>
                            </th>
                            <td class="p-2">{{ row.count }}</td>
                            <td v-if="period !== 'all'" class="p-2">
                                {{ row.previous_count }}
                            </td>
                            <td class="p-2">
                                {{ statusLabel(row) }}
                                <p class="text-xs text-muted-foreground">
                                    {{ row.plays_per_month }} kali/bulan<span
                                        v-if="row.average_gap !== null"
                                    >
                                        · jeda {{ row.average_gap }} hari</span
                                    >
                                </p>
                            </td>
                            <td class="p-2">
                                {{
                                    [
                                        row.favorite_days.join(', '),
                                        row.favorite_slots.join(', '),
                                    ]
                                        .filter(Boolean)
                                        .join(' · ') || '—'
                                }}
                            </td>
                            <td class="p-2">
                                {{
                                    row.count
                                        ? Math.round(row.promo_share * 100) +
                                          '%'
                                        : '—'
                                }}
                            </td>
                            <td class="p-2 whitespace-nowrap">
                                {{ dateLabel(row.last_play) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
        <div v-if="rows.length" class="grid gap-4 lg:grid-cols-2">
            <section class="rounded-xl border bg-card p-4">
                <h2 class="font-semibold">Main terbaru</h2>
                <p
                    v-if="!latest.length"
                    class="py-2 text-sm text-muted-foreground"
                >
                    Belum ada riwayat main.
                </p>
                <ul v-else class="divide-y">
                    <li v-for="play in latest" :key="play.id" class="py-1">
                        <Link
                            :href="plays(play.community_id).url"
                            class="flex items-center justify-between gap-3 rounded-lg border border-transparent p-2 text-sm hover:border-border hover:bg-muted/60"
                        >
                            <span class="min-w-0">
                                <span class="block font-medium">{{
                                    names.get(play.community_id)
                                }}</span>
                                <span class="block text-muted-foreground">{{
                                    [
                                        play.booker_name,
                                        play.has_promo
                                            ? 'Pakai promo'
                                            : 'Tanpa promo',
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2"
                                >{{ dateLabel(play.played_on) }}
                                <ChevronRight
                                    class="size-4 text-muted-foreground"
                                    aria-hidden="true"
                            /></span>
                        </Link>
                    </li>
                </ul>
            </section>
            <section class="rounded-xl border bg-card p-4">
                <h2 class="font-semibold">Asal kota</h2>
                <ul class="divide-y">
                    <li
                        v-for="[city, count] in cities"
                        :key="city"
                        class="flex justify-between gap-2 py-2 text-sm"
                    >
                        <span>{{ city }}</span
                        ><span>{{ count }} komunitas</span>
                    </li>
                </ul>
            </section>
        </div>
        <p class="text-xs text-muted-foreground">
            Satu komunitas dihitung sekali per tanggal main (WIB).
        </p>
    </div>
</template>
