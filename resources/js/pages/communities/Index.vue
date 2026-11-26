<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarCheck,
    ChevronRight,
    Crown,
    MapPin,
    Plus,
    Search,
    UserRoundCog,
    UsersRound,
} from '@lucide/vue';
import { reactive } from 'vue';
import AvatarInitials from '@/components/app/AvatarInitials.vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import IconBadge from '@/components/app/IconBadge.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermission } from '@/composables/usePermission';
import { formatDate, formatPhone } from '@/lib/format';
import { communityLook } from '@/lib/member-status';
import { create, index, show } from '@/routes/communities';
import type { Paginated } from '@/types';

type CommunityRow = {
    id: number;
    name: string;
    city: string;
    area: string | null;
    status: string;
    instagram: string | null;
    tiktok: string | null;
    usual_venues: string[] | null;
    member_estimate: number | null;
    last_play: string | null;
    play_count: number;
    leader_name: string | null;
    leader_phone?: string | null;
    member_count: number;
    plays_30_days: number;
    pic_name: string | null;
};
const props = defineProps<{
    communities: Paginated<CommunityRow>;
    filters: { q?: string; status?: string };
    statuses: string[];
}>();
const filters = reactive({
    q: props.filters.q ?? '',
    status: props.filters.status ?? '',
});
const { can } = usePermission();

function filter(): void {
    router.get(index().url, { ...filters }, { preserveState: true });
}

function reset(): void {
    filters.q = '';
    filters.status = '';
    filter();
}
</script>

<template>
    <Head title="Member & Komunitas" />
    <div class="space-y-4 p-4 sm:p-6">
        <PageHeader
            title="Member & Komunitas"
            description="Komunitas yang bermain di El Oasis: status, pengurus, dan keaktifan."
        >
            <Button v-if="can('community.manage')" as-child>
                <Link :href="create().url"><Plus /> Tambah komunitas</Link>
            </Button>
        </PageHeader>
        <CustomerMembershipTabs active="communities" />
        <h2 class="text-lg font-semibold">Komunitas</h2>
        <form class="flex flex-wrap gap-2" @submit.prevent="filter">
            <Input
                v-model="filters.q"
                class="w-full sm:w-72"
                aria-label="Cari nama, kota, pengurus, atau venue"
                placeholder="Cari nama, kota, pengurus, atau venue"
            />
            <select
                v-model="filters.status"
                aria-label="Status komunitas"
                class="h-9 rounded-md border bg-background px-3 text-sm"
            >
                <option value="">Semua status</option>
                <option
                    v-for="status in statuses"
                    :key="status"
                    :value="status"
                >
                    {{ communityLook(status).label }}
                </option>
            </select>
            <Button type="submit" variant="outline"><Search /> Terapkan</Button>
        </form>
        <ul
            v-if="communities.data.length"
            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
        >
            <li
                v-for="item in communities.data"
                :key="item.id"
                class="group relative flex flex-col gap-3 rounded-xl border bg-card p-4 shadow-sm transition focus-within:ring-2 focus-within:ring-ring hover:border-primary hover:shadow-md"
                data-test="community-card"
            >
                <div class="flex items-start gap-3">
                    <AvatarInitials :name="item.name" />
                    <div class="min-w-0 flex-1">
                        <Link
                            :href="show(item.id).url"
                            class="line-clamp-2 font-bold break-words outline-none after:absolute after:inset-0"
                            :title="item.name"
                            >{{ item.name }}</Link
                        >
                        <p
                            class="flex items-center gap-1.5 text-sm text-muted-foreground"
                        >
                            <MapPin
                                class="size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{
                                [item.city, item.area]
                                    .filter(Boolean)
                                    .join(' · ') || 'Lokasi belum diisi'
                            }}</span>
                        </p>
                    </div>
                </div>
                <div>
                    <IconBadge
                        :icon="communityLook(item.status).icon"
                        :tone="communityLook(item.status).tone"
                        >{{ communityLook(item.status).label }}</IconBadge
                    >
                </div>
                <dl class="grid grid-cols-2 gap-2 text-sm">
                    <div class="rounded-lg bg-muted/50 p-2">
                        <dt
                            class="flex items-center gap-1 text-xs text-muted-foreground"
                        >
                            <UsersRound class="size-3.5" aria-hidden="true" />
                            Anggota
                        </dt>
                        <dd class="text-lg font-extrabold tabular-nums">
                            {{ item.member_count }}
                        </dd>
                        <dd
                            v-if="item.member_estimate"
                            class="text-[11px] text-muted-foreground"
                        >
                            perkiraan {{ item.member_estimate }}
                        </dd>
                    </div>
                    <div class="rounded-lg bg-muted/50 p-2">
                        <dt
                            class="flex items-center gap-1 text-xs text-muted-foreground"
                        >
                            <CalendarCheck
                                class="size-3.5"
                                aria-hidden="true"
                            />
                            Main 30 hari
                        </dt>
                        <dd class="text-lg font-extrabold tabular-nums">
                            {{ item.plays_30_days }}
                        </dd>
                        <dd class="text-[11px] text-muted-foreground">
                            total {{ item.play_count }} kali
                        </dd>
                    </div>
                </dl>
                <ul class="grid gap-1 text-sm">
                    <li v-if="item.leader_name" class="flex items-start gap-2">
                        <Crown
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 break-words"
                            >Ketua: {{ item.leader_name
                            }}<span v-if="item.leader_phone">
                                · {{ formatPhone(item.leader_phone) }}</span
                            ></span
                        >
                    </li>
                    <li v-if="item.pic_name" class="flex items-start gap-2">
                        <UserRoundCog
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 break-words"
                            >PIC: {{ item.pic_name }}</span
                        >
                    </li>
                    <li class="text-muted-foreground">
                        {{
                            item.last_play
                                ? `Terakhir main ${formatDate(item.last_play)}`
                                : 'Belum pernah main'
                        }}
                    </li>
                    <li
                        v-if="item.usual_venues?.length"
                        class="line-clamp-2 text-muted-foreground"
                    >
                        Biasa main di {{ item.usual_venues.join(', ') }}
                    </li>
                </ul>
                <span
                    class="mt-auto inline-flex h-8 items-center justify-center gap-1 rounded-md border bg-background text-sm font-medium group-hover:bg-accent"
                    aria-hidden="true"
                    >Lihat detail <ChevronRight class="size-4"
                /></span>
            </li>
        </ul>
        <div v-else class="rounded-xl border bg-card">
            <EmptyState
                :icon="UsersRound"
                title="Tidak ada komunitas yang ditemukan"
                :description="
                    props.filters.q || props.filters.status
                        ? 'Coba kata lain atau tampilkan semua status.'
                        : 'Tambahkan komunitas pertama.'
                "
            >
                <Button
                    v-if="props.filters.q || props.filters.status"
                    variant="outline"
                    @click="reset"
                    >Tampilkan semua</Button
                >
                <Button v-else-if="can('community.manage')" as-child>
                    <Link :href="create().url"><Plus /> Tambah komunitas</Link>
                </Button>
            </EmptyState>
        </div>
        <PaginationBar :paginator="communities" />
    </div>
</template>
