<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarClock,
    Flag,
    IdCard,
    LayoutGrid,
    List,
    Search,
    UserRound,
    Users,
    UsersRound,
} from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, ref, watch } from 'vue';
import AddMemberDialog from '@/components/app/customers/AddMemberDialog.vue';
import DirectoryCard from '@/components/app/customers/DirectoryCard.vue';
import type {
    DirectoryEntry,
    DirectoryKpis,
} from '@/components/app/customers/directory';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import DataTable from '@/components/app/DataTable.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import IconBadge from '@/components/app/IconBadge.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import RecordLink from '@/components/app/RecordLink.vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermission } from '@/composables/usePermission';
import { formatDate, formatNumber, formatPhone } from '@/lib/format';
import { communityLook, DUES_LOOK, duesText } from '@/lib/member-status';
import { index as communities } from '@/routes/communities';
import { index as customers } from '@/routes/customers';
import { community, index, personal } from '@/routes/customer-directory';
import type { Paginated } from '@/types';
import type { MemberPackage } from '@/components/app/club-settings/types';

type Kind = 'all' | DirectoryEntry['kind'];
type View = 'cards' | 'table';

const props = defineProps<{
    entries: Paginated<DirectoryEntry>;
    kpis: DirectoryKpis;
    filters: { q: string; kind: Kind; view: View };
    available: DirectoryEntry['kind'][];
    memberPackages: MemberPackage[] | null;
}>();
const { can } = usePermission();
const q = ref(props.filters.q);
watch(
    () => props.filters.q,
    (value) => {
        q.value = value;
    },
);
const addKinds = computed(() =>
    props.available.filter((kind) =>
        can(kind === 'personal' ? 'member.manage' : 'community.manage'),
    ),
);

const kindLook = {
    all: { label: 'Semua', icon: Users },
    personal: { label: 'Personal', icon: UserRound },
    community: { label: 'Komunitas', icon: UsersRound },
};
const kindOptions = computed(() =>
    (['all', ...props.available] as Kind[]).map((value) => ({
        value,
        ...kindLook[value],
    })),
);
const viewOptions = [
    { value: 'cards' as const, label: 'Kartu', icon: LayoutGrid },
    { value: 'table' as const, label: 'Tabel', icon: List },
];

const kpiCards = computed(() =>
    [
        {
            label: 'Member personal',
            value: props.kpis.personal_members,
            sub: 'pernah terdaftar membership',
            icon: Users,
            tone: 'default' as const,
        },
        {
            label: 'Komunitas aktif',
            value: props.kpis.active_communities,
            sub: 'berstatus aktif',
            icon: Flag,
            tone: 'info' as const,
        },
        {
            label: 'Membership aktif',
            value: props.kpis.active_dues,
            sub: 'orang dengan membership berlaku',
            icon: IdCard,
            tone: 'success' as const,
        },
        {
            label: 'Jatuh tempo ≤ 7 hari',
            value: props.kpis.due_soon,
            sub: 'perlu diingatkan',
            icon: CalendarClock,
            tone: 'warning' as const,
        },
    ].filter((card) => card.value !== null),
);

function detailUrl(entry: DirectoryEntry): string {
    const query = {
        kind: props.filters.kind,
        q: props.filters.q || undefined,
        view: props.filters.view === 'table' ? 'table' : undefined,
        list_page: props.entries.current_page,
    };

    return entry.kind === 'personal'
        ? personal(entry.id, { query }).url
        : community(entry.id, { query }).url;
}

function visit(changes: { kind?: Kind; view?: View }): void {
    const view = changes.view ?? props.filters.view;

    router.get(
        index().url,
        {
            kind: changes.kind ?? props.filters.kind,
            q: q.value || undefined,
            view: view === 'table' ? view : undefined,
            // Changing only the layout keeps the page being read.
            page:
                changes.view && props.entries.current_page > 1
                    ? props.entries.current_page
                    : undefined,
        },
        { preserveScroll: true, preserveState: true },
    );
}

function clearSearch(): void {
    q.value = '';
    visit({});
}

const columns: ColumnDef<DirectoryEntry, unknown>[] = [
    {
        header: 'Nama',
        cell: ({ row }) =>
            h(
                RecordLink,
                { href: detailUrl(row.original) },
                () => row.original.name,
            ),
    },
    {
        header: 'Jenis',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap' },
                kindLook[row.original.kind].label,
            ),
    },
    {
        header: 'No. WA / Kota',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap' },
                (row.original.kind === 'personal'
                    ? formatPhone(row.original.phone)
                    : row.original.city) || '—',
            ),
    },
    {
        header: 'Komunitas / Anggota',
        cell: ({ row }) =>
            row.original.kind === 'personal'
                ? row.original.communities.join(', ') || '—'
                : `${row.original.member_count} anggota`,
    },
    {
        header: 'Status',
        cell: ({ row }) => {
            const entry = row.original;

            if (entry.kind === 'community') {
                const look = communityLook(entry.status ?? '');

                return h(
                    IconBadge,
                    { icon: look.icon, tone: look.tone },
                    () => look.label,
                );
            }

            if (!entry.dues) return '—';

            const look = DUES_LOOK[entry.dues.state];
            const text = duesText(entry.dues);

            return h(
                IconBadge,
                { icon: look.icon, tone: look.tone },
                () => text,
            );
        },
    },
    {
        header: 'Aktivitas',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap' },
                row.original.kind === 'community'
                    ? `${row.original.plays_30_days} main / 30 hari`
                    : row.original.last_visit
                      ? `Datang ${formatDate(row.original.last_visit)}`
                      : 'Belum pernah datang',
            ),
    },
];
</script>

<template>
    <Head title="Member & Komunitas" />
    <div class="space-y-4 p-4 sm:p-6">
        <PageHeader
            title="Member & Komunitas"
            description="Pemain, member, dan komunitas dalam satu daftar."
        >
            <AddMemberDialog
                :kinds="addKinds"
                :preferred="filters.kind"
                :member-packages="memberPackages"
            />
        </PageHeader>
        <CustomerMembershipTabs active="directory" />
        <div
            v-if="kpiCards.length"
            class="grid grid-cols-2 gap-3 xl:grid-cols-4"
            data-test="directory-kpis"
        >
            <KpiCard
                v-for="card in kpiCards"
                :key="card.label"
                :label="card.label"
                :value="formatNumber(card.value)"
                :sub="card.sub"
                :icon="card.icon"
                :tone="card.tone"
            />
        </div>
        <section
            class="space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
            <form class="flex gap-2" @submit.prevent="visit({})">
                <Input
                    v-model="q"
                    aria-label="Cari nama atau kota komunitas"
                    placeholder="Cari nama atau kota komunitas"
                    class="min-w-0 sm:max-w-sm"
                />
                <Button type="submit" variant="outline"><Search /> Cari</Button>
            </form>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <ViewToggle
                    v-if="available.length > 1"
                    label="Filter kategori"
                    :options="kindOptions"
                    :model-value="filters.kind"
                    @update:model-value="visit({ kind: $event })"
                />
                <ViewToggle
                    label="Tampilan daftar"
                    :options="viewOptions"
                    :model-value="filters.view"
                    @update:model-value="visit({ view: $event })"
                />
            </div>

            <EmptyState
                v-if="!entries.data.length"
                :icon="filters.q ? Search : Users"
                :title="
                    filters.q
                        ? 'Tidak ada hasil untuk pencarian ini'
                        : 'Belum ada data'
                "
                :description="
                    filters.q
                        ? `Tidak ditemukan “${filters.q}”.`
                        : 'Tambahkan member atau komunitas pertama lewat tombol di atas.'
                "
            >
                <Button v-if="filters.q" variant="outline" @click="clearSearch"
                    >Hapus pencarian</Button
                >
            </EmptyState>
            <ul
                v-else-if="filters.view === 'cards'"
                class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
            >
                <DirectoryCard
                    v-for="entry in entries.data"
                    :key="entry.kind + ':' + entry.id"
                    :entry="entry"
                    :href="detailUrl(entry)"
                />
            </ul>
            <DataTable
                v-else
                :columns="columns"
                :data="entries.data"
                :row-action="(entry) => router.visit(detailUrl(entry))"
            />
            <PaginationBar :paginator="entries" />

            <details class="text-sm">
                <summary class="disclosure-button">
                    Pengelolaan lanjutan
                </summary>
                <div class="mt-2 flex flex-wrap gap-2">
                    <Button
                        v-if="can('customer.view')"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="customers().url"
                            >Data pelanggan personal</Link
                        >
                    </Button>
                    <Button
                        v-if="can('community.view')"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="communities().url"
                            >Pengaturan komunitas</Link
                        >
                    </Button>
                </div>
            </details>
        </section>
    </div>
</template>
