<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    ChevronRight,
    LayoutGrid,
    List,
    MapPin,
    UsersRound,
} from '@lucide/vue';
import { ref } from 'vue';
import AvatarInitials from '@/components/app/AvatarInitials.vue';
import IconBadge from '@/components/app/IconBadge.vue';
import RecordLink from '@/components/app/RecordLink.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import { formatDate } from '@/lib/format';
import { habitLook } from '@/lib/member-status';
import { isAreaClick } from '@/lib/row-click';
import { index as plays } from '@/routes/communities/plays';
import type { CommunityAnalytics } from '@/types/community-analytics';

/** Semua komunitas pada periode pilihan, sebagai kartu atau tabel. */
defineProps<{ rows: CommunityAnalytics[]; showPrevious: boolean }>();

const view = ref<'cards' | 'table'>('cards');
const views = [
    { value: 'cards' as const, label: 'Kartu', icon: LayoutGrid },
    { value: 'table' as const, label: 'Tabel', icon: List },
];

const decimal = (value: number): string => value.toLocaleString('id-ID');
const lastPlay = (row: CommunityAnalytics): string =>
    row.last_play ? formatDate(row.last_play) : '—';
const favorite = (row: CommunityAnalytics): string =>
    [row.favorite_days.join(', '), row.favorite_slots.join(', ')]
        .filter(Boolean)
        .join(' · ') || '—';
const promo = (row: CommunityAnalytics): string =>
    row.count ? `${Math.round(row.promo_share * 100)}%` : '—';

/** Klik di mana pun pada baris tabel membuka riwayat main komunitas. */
function openPlays(event: MouseEvent, communityId: number): void {
    if (isAreaClick(event)) router.visit(plays(communityId).url);
}
</script>

<template>
    <section class="space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5">
        <SectionHeading
            title="Semua komunitas"
            :icon="UsersRound"
            description="Urut dari yang paling sering main pada periode pilihan."
        >
            <ViewToggle
                v-model="view"
                label="Tampilan komunitas"
                :options="views"
            />
        </SectionHeading>

        <ul
            v-if="view === 'cards'"
            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
        >
            <li
                v-for="row in rows"
                :key="row.id"
                class="group relative flex flex-col gap-3 rounded-xl border bg-card p-4 shadow-sm transition focus-within:ring-2 focus-within:ring-ring hover:border-primary hover:shadow-md"
                data-test="analytics-card"
            >
                <div class="flex items-start gap-3">
                    <AvatarInitials :name="row.name" />
                    <div class="min-w-0 flex-1">
                        <Link
                            :href="plays(row.id).url"
                            class="line-clamp-2 font-bold break-words outline-none after:absolute after:inset-0"
                            :title="row.name"
                            >{{ row.name }}</Link
                        >
                        <p
                            class="flex items-center gap-1.5 text-sm text-muted-foreground"
                        >
                            <MapPin
                                class="size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{
                                row.city || 'Lokasi belum diisi'
                            }}</span>
                        </p>
                    </div>
                </div>
                <div>
                    <IconBadge
                        :icon="habitLook(row.status).icon"
                        :tone="habitLook(row.status).tone"
                        >{{ habitLook(row.status).label }}</IconBadge
                    >
                </div>
                <dl class="grid grid-cols-2 gap-2 text-sm">
                    <div class="rounded-lg bg-muted/50 p-2">
                        <dt class="text-xs text-muted-foreground">Kali main</dt>
                        <dd class="text-lg font-extrabold tabular-nums">
                            {{ row.count }}
                        </dd>
                        <dd
                            v-if="showPrevious"
                            class="text-[11px] text-muted-foreground"
                        >
                            sebelumnya {{ row.previous_count }}
                        </dd>
                    </div>
                    <div class="rounded-lg bg-muted/50 p-2">
                        <dt class="text-xs text-muted-foreground">Per bulan</dt>
                        <dd class="text-lg font-extrabold tabular-nums">
                            {{ decimal(row.plays_per_month) }}
                        </dd>
                        <dd
                            v-if="row.average_gap !== null"
                            class="text-[11px] text-muted-foreground"
                        >
                            jeda {{ decimal(row.average_gap) }} hari
                        </dd>
                    </div>
                </dl>
                <dl class="grid gap-1 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted-foreground">Favorit</dt>
                        <dd class="text-right font-medium">
                            {{ favorite(row) }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted-foreground">Pakai promo</dt>
                        <dd class="font-medium">{{ promo(row) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted-foreground">Terakhir main</dt>
                        <dd class="font-medium">{{ lastPlay(row) }}</dd>
                    </div>
                </dl>
                <span
                    class="mt-auto inline-flex h-8 items-center justify-center gap-1 rounded-md border bg-background text-sm font-medium group-hover:bg-accent"
                    aria-hidden="true"
                    >Lihat riwayat main <ChevronRight class="size-4"
                /></span>
            </li>
        </ul>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr
                        class="border-b text-[11px] font-bold tracking-wide text-muted-foreground uppercase"
                    >
                        <th class="p-2">Komunitas</th>
                        <th class="p-2">Kali main</th>
                        <th v-if="showPrevious" class="p-2">Sebelumnya</th>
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
                        data-test="analytics-row"
                        @click="openPlays($event, row.id)"
                    >
                        <th scope="row" class="p-2 font-medium">
                            <RecordLink :href="plays(row.id).url">{{
                                row.name
                            }}</RecordLink>
                        </th>
                        <td class="p-2 tabular-nums">{{ row.count }}</td>
                        <td v-if="showPrevious" class="p-2 tabular-nums">
                            {{ row.previous_count }}
                        </td>
                        <td class="p-2">
                            <IconBadge
                                :icon="habitLook(row.status).icon"
                                :tone="habitLook(row.status).tone"
                                >{{ habitLook(row.status).label }}</IconBadge
                            >
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ decimal(row.plays_per_month) }}
                                kali/bulan<span v-if="row.average_gap !== null">
                                    · jeda
                                    {{ decimal(row.average_gap) }} hari</span
                                >
                            </p>
                        </td>
                        <td class="p-2">{{ favorite(row) }}</td>
                        <td class="p-2">{{ promo(row) }}</td>
                        <td class="p-2 whitespace-nowrap">
                            {{ lastPlay(row) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
