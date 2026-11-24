<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import CommunityPlaySummary from '@/components/app/communities/CommunityPlaySummary.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { analytics } from '@/routes/communities';
import { index as plays } from '@/routes/communities/plays';
import type { CommunityAnalytics } from '@/types/community-analytics';

const props = defineProps<{ rows: CommunityAnalytics[]; period: string }>();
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

function setPeriod(event: Event): void {
    const period = (event.target as HTMLSelectElement).value;
    router.get(
        analytics().url,
        { period },
        { preserveState: true, preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Analisa komunitas" />
    <div class="space-y-5 p-4 sm:p-6">
        <CustomerMembershipTabs active="analytics" />
        <PageHeader
            title="Analisa komunitas"
            description="Satu main per komunitas per tanggal di El Oasis. Semua tanggal memakai WIB."
        />
        <label class="flex flex-wrap items-center gap-2 text-sm"
            >Periode peringkat
            <select
                :value="period"
                class="h-9 rounded-md border bg-background px-3"
                @change="setPeriod"
            >
                <option value="30">30 hari</option>
                <option value="90">90 hari</option>
                <option value="180">180 hari</option>
                <option value="all">Sepanjang waktu</option>
            </select>
        </label>
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-lg border bg-card p-4">
                <p class="text-sm text-muted-foreground">Total komunitas</p>
                <p class="text-2xl font-semibold">{{ rows.length }}</p>
            </div>
            <div class="rounded-lg border bg-card p-4">
                <p class="text-sm text-muted-foreground">Main dalam periode</p>
                <p class="text-2xl font-semibold">{{ total }}</p>
            </div>
            <div class="rounded-lg border bg-card p-4">
                <p class="text-sm text-muted-foreground">
                    Mulai jarang atau lama tidak main
                </p>
                <p class="text-2xl font-semibold">{{ attention.length }}</p>
            </div>
        </div>
        <section class="space-y-2 rounded-lg border bg-card p-4">
            <h2 class="font-semibold">Perlu ditindaklanjuti</h2>
            <p v-if="!attention.length" class="text-sm text-muted-foreground">
                Belum ada komunitas yang telat dari pola atau lama tidak main.
            </p>
            <ul v-else class="divide-y text-sm">
                <li
                    v-for="row in attention.slice(0, 10)"
                    :key="row.id"
                    class="flex flex-wrap justify-between gap-2 py-2"
                >
                    <button
                        type="button"
                        class="font-medium underline"
                        @click="selected = row.id"
                    >
                        {{ row.name }}
                    </button>
                    <span
                        >{{ row.status }} · {{ row.days_since }} hari sejak
                        terakhir main</span
                    >
                </li>
            </ul>
        </section>
        <section class="space-y-2 rounded-lg border bg-card p-4">
            <h2 class="font-semibold">Peringkat komunitas</h2>
            <p v-if="period !== 'all'" class="text-sm text-muted-foreground">
                Tren dibandingkan periode sebelumnya dengan panjang yang sama.
            </p>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="p-2">Komunitas</th>
                            <th class="p-2">Main</th>
                            <th v-if="period !== 'all'" class="p-2">Tren</th>
                            <th class="p-2">Pola</th>
                            <th class="p-2">Terakhir</th>
                            <th class="p-2">Rerata pemain</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="row in rows"
                            :key="row.id"
                            :class="detail?.id === row.id ? 'bg-muted/60' : ''"
                        >
                            <th scope="row" class="p-2 font-medium">
                                <button
                                    type="button"
                                    :aria-pressed="detail?.id === row.id"
                                    class="text-left underline"
                                    @click="selected = row.id"
                                >
                                    {{ row.name }}
                                </button>
                            </th>
                            <td class="p-2">{{ row.count }}</td>
                            <td
                                v-if="period !== 'all'"
                                class="p-2 whitespace-nowrap"
                            >
                                {{
                                    row.trend === 1
                                        ? 'Naik'
                                        : row.trend === -1
                                          ? 'Turun'
                                          : 'Tetap'
                                }}
                                · {{ row.previous_count }} → {{ row.count }}
                            </td>
                            <td class="p-2">{{ row.status }}</td>
                            <td class="p-2 whitespace-nowrap">
                                {{ row.last_play ?? '—' }}
                            </td>
                            <td class="p-2">
                                {{ row.average_players ?? '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <div v-if="detail" class="space-y-2">
            <h2 class="font-semibold">{{ detail.name }}</h2>
            <CommunityPlaySummary :row="detail" />
            <Link :href="plays(detail.id).url" class="text-sm underline"
                >Buka riwayat main {{ detail.name }}</Link
            >
        </div>
    </div>
</template>
