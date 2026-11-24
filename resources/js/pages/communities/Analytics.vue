<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowDownRight, ArrowUpRight, Minus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import CommunityAnalyticsCharts from '@/components/app/communities/CommunityAnalyticsCharts.vue';
import CommunityPlaySummary from '@/components/app/communities/CommunityPlaySummary.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { analytics } from '@/routes/communities';
import { index as plays } from '@/routes/communities/plays';
import type { CommunityAnalytics } from '@/types/community-analytics';

const props = defineProps<{
    rows: CommunityAnalytics[];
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
const activeCount = computed(
    () => props.rows.filter((row) => row.count > 0).length,
);
const selected = ref<number | null>(null);
const detail = computed(
    () => props.rows.find((row) => row.id === selected.value) ?? props.rows[0],
);
const attention = computed(() =>
    props.rows
        .filter((row) =>
            ['Telat dari pola', 'Lama tidak main'].includes(row.status),
        )
        .sort((a, b) => (b.days_since ?? 0) - (a.days_since ?? 0)),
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
</script>

<template>
    <Head title="Analisa komunitas" />
    <div class="space-y-5 p-4 sm:p-6">
        <CustomerMembershipTabs active="analytics" />
        <PageHeader
            title="Analisa komunitas"
            description="Ringkasan aktivitas dan pola main komunitas di El Oasis."
        />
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
                    {{ attention.length }} komunitas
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
                    Main minimal sekali pada periode pilihan.
                </p>
            </section>
        </div>

        <CommunityAnalyticsCharts
            :rows="rows"
            :show-comparison="period !== 'all'"
        />

        <section
            v-if="attention.length"
            class="space-y-2 rounded-xl border bg-card p-4"
        >
            <h2 class="font-semibold">Siapa yang perlu dihubungi?</h2>
            <ul class="divide-y text-sm">
                <li
                    v-for="row in attention.slice(0, 10)"
                    :key="row.id"
                    class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2.5"
                >
                    <div>
                        <Link
                            :href="plays(row.id).url"
                            class="font-medium underline"
                            >{{ row.name }}</Link
                        >
                        <p class="text-muted-foreground">
                            {{ statusLabel(row) }}
                        </p>
                    </div>
                    <span class="rounded-full bg-muted px-2.5 py-1 tabular-nums"
                        >{{ row.days_since }} hari sejak main terakhir</span
                    >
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
                <summary class="cursor-pointer text-sm font-medium">
                    Lihat detail hari, jam, dan jadwal pengurus
                </summary>
                <CommunityPlaySummary :row="detail" />
                <Link :href="plays(detail.id).url" class="text-sm underline"
                    >Buka riwayat main</Link
                >
            </details>
        </section>

        <details v-if="rows.length" class="rounded-xl border bg-card p-4">
            <summary class="cursor-pointer font-semibold">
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
                            <th class="p-2">Terakhir main</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="row in rows" :key="row.id">
                            <th scope="row" class="p-2 font-medium">
                                <Link
                                    :href="plays(row.id).url"
                                    class="underline"
                                    >{{ row.name }}</Link
                                >
                            </th>
                            <td class="p-2">{{ row.count }}</td>
                            <td v-if="period !== 'all'" class="p-2">
                                {{ row.previous_count }}
                            </td>
                            <td class="p-2">{{ statusLabel(row) }}</td>
                            <td class="p-2 whitespace-nowrap">
                                {{ dateLabel(row.last_play) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
        <p class="text-xs text-muted-foreground">
            Satu komunitas dihitung sekali per tanggal main (WIB).
        </p>
    </div>
</template>
