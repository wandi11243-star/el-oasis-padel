<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarDays,
    DoorOpen,
    LayoutGrid,
    List,
    Lock,
    Plus,
    Trophy,
    Users,
} from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, ref } from 'vue';
import type { Component } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import DataTable from '@/components/app/DataTable.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import EventOperationsDialog from '@/components/app/EventOperationsDialog.vue';
import type { EventOperationsRow } from '@/components/app/EventOperationsDialog.vue';
import {
    eventDates,
    eventParticipants,
    showsRegistration,
    STATUS_LOOK,
    TYPE_LOOK,
    VISIBILITY_LOOK,
} from '@/components/app/events/event-look';
import EventCalendar from '@/components/app/events/EventCalendar.vue';
import EventCard from '@/components/app/events/EventCard.vue';
import EventDetailSheet from '@/components/app/events/EventDetailSheet.vue';
import EventFormDialog from '@/components/app/events/EventFormDialog.vue';
import type {
    EventAbilities,
    EventCalendarData,
    EventRow,
} from '@/components/app/events/types';
import IconBadge from '@/components/app/IconBadge.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import { Button } from '@/components/ui/button';
import { useEnums } from '@/composables/useEnums';
import { formatNumber } from '@/lib/format';
import PaginationBar from '@/components/app/PaginationBar.vue';
import { destroy, index } from '@/routes/events';
import type { Paginated } from '@/types';

type Filter = 'all' | 'upcoming' | 'done';
type Audience = 'all' | 'general' | 'academy' | 'internal' | 'private';
type View = 'grid' | 'calendar' | 'list';

const props = defineProps<{
    events: EventRow[];
    /** Kartu & daftar: info halaman (20 per halaman). Kalender: null. */
    pagination: Omit<Paginated<EventRow>, 'data'> | null;
    linkedEvent: EventRow | null;
    summary: {
        upcoming: number;
        registration_open: number;
        this_month: number;
        upcoming_registrants: number;
    };
    calendar: EventCalendarData | null;
    courts: { id: number; name: string }[];
    filter: Filter;
    audience: Audience;
    view: View;
    can: EventAbilities;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Event & Turnamen', href: index() }] },
});

const { label } = useEnums();
const page = usePage();

const filterOptions: { value: Filter; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'upcoming', label: 'Mendatang' },
    { value: 'done', label: 'Selesai' },
];
const audienceOptions: {
    value: Audience;
    label: string;
    icon?: Component;
}[] = [
    { value: 'all', label: 'Semua event' },
    { value: 'general', label: 'Umum' },
    { value: 'academy', label: 'Murid Academy' },
    { value: 'internal', label: 'Internal', icon: Lock },
    { value: 'private', label: 'Private klien', icon: Lock },
];
const viewOptions = [
    { value: 'grid' as const, label: 'Grid', icon: LayoutGrid },
    { value: 'calendar' as const, label: 'Kalender', icon: CalendarDays },
    { value: 'list' as const, label: 'Daftar', icon: List },
];

function visit(changes: {
    filter?: Filter;
    audience?: Audience;
    view?: View;
    month?: string;
}): void {
    const filter = changes.filter ?? props.filter;
    const audience = changes.audience ?? props.audience;
    const view = changes.view ?? props.view;
    const month = changes.month ?? props.calendar?.month;

    router.get(
        index().url,
        {
            filter: filter === 'all' ? undefined : filter,
            audience: audience === 'all' ? undefined : audience,
            view: view === 'grid' ? undefined : view,
            month: view === 'calendar' ? month : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

// Rincian: id disimpan di alamat (?event=) agar bisa dibagikan.
const detailId = ref<number | null>(props.linkedEvent?.id ?? null);
const detail = computed(
    () =>
        props.events.find((row) => row.id === detailId.value) ??
        (props.linkedEvent?.id === detailId.value ? props.linkedEvent : null),
);

function setDetail(id: number | null): void {
    detailId.value = id;
    error.value = null;
    const url = new URL(window.location.href);
    if (id === null) url.searchParams.delete('event');
    else url.searchParams.set('event', String(id));
    router.replace({
        url: url.pathname + url.search,
        preserveState: true,
        preserveScroll: true,
    });
}

const formOpen = ref(false);
const editing = ref<EventRow | null>(null);
const operations = ref<EventOperationsRow | null>(null);
const removing = ref<EventRow | null>(null);
const error = ref<string | null>(null);

/** Event baru mengikuti filter yang sedang dibuka (mis. Internal). */
const preset = ref<{
    date?: string;
    visibility?: App.Enums.EventVisibility;
}>({});

function openForm(row: EventRow | null = null, date?: string): void {
    editing.value = row;
    preset.value = {
        date,
        visibility:
            props.audience === 'internal' || props.audience === 'private'
                ? props.audience
                : 'public',
    };
    formOpen.value = true;
}

/** Finance rows are only sent to people who may open this dialog. */
function openOperations(row: EventRow): void {
    operations.value = row as unknown as EventOperationsRow;
}

function confirmDelete(): void {
    const row = removing.value;
    if (!row) return;

    router.delete(destroy(row.id).url, {
        preserveScroll: true,
        preserveState: true,
        onError: (errors: Record<string, string>) =>
            (error.value = errors.event ?? 'Event tidak bisa dihapus.'),
        onSuccess: () => setDetail(null),
        onFinish: () => (removing.value = null),
    });
}

// The sheet steps aside while another dialog is on top, then comes back.
const sheetOpen = computed(
    () =>
        detail.value !== null &&
        !formOpen.value &&
        !operations.value &&
        !removing.value,
);

const kpiCards = computed(() => [
    {
        label: 'Akan datang',
        value: props.summary.upcoming,
        sub: 'belum selesai atau batal',
        icon: CalendarClock,
        tone: 'default' as const,
    },
    {
        label: 'Buka pendaftaran',
        value: props.summary.registration_open,
        sub: 'bisa didaftari',
        icon: DoorOpen,
        tone: 'warning' as const,
    },
    {
        label: 'Bulan ini',
        value: props.summary.this_month,
        sub: 'di luar yang batal',
        icon: CalendarDays,
        tone: 'info' as const,
    },
    {
        label: 'Pendaftar',
        value: props.summary.upcoming_registrants,
        sub: 'di event yang akan datang',
        icon: Users,
        tone: 'success' as const,
    },
]);

const money = (value: number | undefined) =>
    h(MoneyText, { value: value ?? 0 });
const columns = computed<ColumnDef<EventRow, unknown>[]>(() => [
    {
        header: 'Tanggal',
        cell: ({ row }) =>
            h('span', { class: 'whitespace-nowrap' }, eventDates(row.original)),
    },
    {
        header: 'Event',
        cell: ({ row }) =>
            h(
                Button,
                {
                    variant: 'outline',
                    size: 'sm',
                    class: 'h-auto min-h-8 max-w-72 py-1 text-left font-bold whitespace-normal',
                    onClick: () => setDetail(row.original.id),
                },
                () => [
                    h(TYPE_LOOK[row.original.type].icon, {
                        'aria-hidden': 'true',
                    }),
                    row.original.name,
                ],
            ),
    },
    {
        header: 'Jenis',
        cell: ({ row }) => label('eventType', row.original.type),
    },
    {
        header: 'Peserta',
        cell: ({ row }) =>
            showsRegistration(row.original)
                ? eventParticipants(row.original)
                : '—',
    },
    {
        header: 'Sifat',
        cell: ({ row }) => {
            const look = VISIBILITY_LOOK[row.original.visibility];
            const text = label('eventVisibility', row.original.visibility);

            return h(
                IconBadge,
                { icon: look.icon, tone: look.tone },
                () => text,
            );
        },
    },
    ...(props.can.finance
        ? ([
              {
                  header: 'Proyeksi (bukan uang masuk)',
                  cell: ({ row }) => money(row.original.projected_income),
                  meta: { align: 'right' },
              },
              {
                  header: 'Uang diterima',
                  cell: ({ row }) => money(row.original.received_amount),
                  meta: { align: 'right' },
              },
              {
                  header: 'Biaya aktual',
                  cell: ({ row }) => money(row.original.cost),
                  meta: { align: 'right' },
              },
              {
                  header: 'Saldo aktual',
                  cell: ({ row }) =>
                      h(
                          'b',
                          money(
                              (row.original.received_amount ?? 0) -
                                  (row.original.spent_amount ?? 0),
                          ),
                      ),
                  meta: { align: 'right' },
              },
              {
                  header: 'Sponsor',
                  cell: ({ row }) => row.original.sponsor || '—',
              },
          ] satisfies ColumnDef<EventRow, unknown>[])
        : []),
    {
        header: 'Status',
        cell: ({ row }) => {
            const look = STATUS_LOOK[row.original.status];
            const text = label('eventStatus', row.original.status);

            return h(
                IconBadge,
                { icon: look.icon, tone: look.tone },
                () => text,
            );
        },
    },
]);
</script>

<template>
    <Head title="Event & Turnamen" />

    <div class="space-y-4 p-4 sm:p-6">
        <PageHeader
            title="Event & Turnamen"
            description="Turnamen, coaching clinic, kegiatan komunitas, acara internal tim & acara private klien."
        >
            <Button
                v-if="can.manage"
                class="bg-brand-gradient"
                @click="openForm()"
            >
                <Plus /> Buat event
            </Button>
        </PageHeader>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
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
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex min-w-0 flex-wrap gap-2">
                    <ViewToggle
                        label="Filter status event"
                        :options="filterOptions"
                        :model-value="filter"
                        @update:model-value="visit({ filter: $event })"
                    />
                    <ViewToggle
                        label="Kelompok event"
                        :options="audienceOptions"
                        :model-value="audience"
                        @update:model-value="visit({ audience: $event })"
                    />
                </div>
                <ViewToggle
                    label="Tampilan event"
                    :options="viewOptions"
                    :model-value="view"
                    @update:model-value="visit({ view: $event })"
                />
            </div>

            <EventCalendar
                v-if="view === 'calendar' && calendar"
                :calendar="calendar"
                :events="events"
                :can-create="can.manage"
                @open="setDetail"
                @create="(date) => openForm(null, date)"
                @month="(month) => visit({ month })"
            />

            <template v-else>
                <p class="text-sm text-muted-foreground">
                    {{ pagination?.total ?? events.length }} event
                </p>
                <EmptyState
                    v-if="!events.length"
                    :icon="Trophy"
                    :title="
                        filter === 'all' && audience === 'all'
                            ? 'Belum ada event'
                            : 'Tidak ada event yang sesuai'
                    "
                >
                    <Button
                        v-if="filter !== 'all' || audience !== 'all'"
                        variant="outline"
                        @click="visit({ filter: 'all', audience: 'all' })"
                        >Tampilkan semua</Button
                    >
                    <Button
                        v-else-if="can.manage"
                        variant="outline"
                        @click="openForm()"
                        ><Plus /> Buat event pertama</Button
                    >
                </EmptyState>
                <ul
                    v-else-if="view === 'grid'"
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5"
                >
                    <EventCard
                        v-for="event in events"
                        :key="event.id"
                        :event="event"
                        @open="setDetail"
                    />
                </ul>
                <DataTable
                    v-else
                    :columns="columns"
                    :data="events"
                    :row-action="(row) => setDetail(row.id)"
                />
                <PaginationBar v-if="pagination" :paginator="pagination" />
            </template>
        </section>
    </div>

    <EventDetailSheet
        :event="detail"
        :open="sheetOpen"
        :can="can"
        :academy-url="page.props.portals.academy"
        :error="error"
        @close="setDetail(null)"
        @edit="openForm"
        @operations="openOperations"
        @delete="(row) => (removing = row)"
    />
    <EventFormDialog
        v-model:open="formOpen"
        :editing="editing"
        :preset="preset"
        :courts="courts"
    />
    <EventOperationsDialog
        v-model="operations"
        :courts="courts"
        :can-manage="can.manage"
        :can-post="can.post"
    />
    <ConfirmDialog
        :open="removing !== null"
        :title="`Hapus ${removing?.name}?`"
        description="Event dengan transaksi aktual atau kompetisi tidak dapat dihapus. Gunakan status Batal untuk menjaga riwayat."
        confirm-text="Hapus"
        destructive
        @update:open="(value) => !value && (removing = null)"
        @confirm="confirmDelete"
    />
</template>
