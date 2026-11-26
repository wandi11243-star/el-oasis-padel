<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { BadgeCheck, Banknote, Pencil, Plus, Trash2 } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, ref } from 'vue';
import EventOperationsDialog from '@/components/app/EventOperationsDialog.vue';
import type { EventOperationsRow } from '@/components/app/EventOperationsDialog.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import DataTable from '@/components/app/DataTable.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useEnums } from '@/composables/useEnums';
import { formatDate } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/events';

type Row = EventOperationsRow & {
    id: number;
    name: string;
    type: App.Enums.EventType;
    start_date: string;
    end_date: string;
    target_participants: number;
    registration_fee: number | null;
    academy_tournament_id: number | null;
    registered_count: number;
    budget: number;
    actual_cost: number;
    sponsor: string | null;
    description: string | null;
    status: App.Enums.EventStatus;
    projected_income: number;
    cost: number;
    posted: boolean;
};

const props = defineProps<{
    events: Row[];
    courts: { id: number; name: string }[];
    filter: 'all' | 'upcoming' | 'done';
    audience: string;
    can: { manage: boolean; post: boolean; academy: boolean };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Event & Turnamen', href: index() }] },
});

const { options, label } = useEnums();
const page = usePage();
const filter = ref(props.filter);
const audience = ref(props.audience);
const applyFilter = () =>
    router.get(
        index().url,
        { filter: filter.value, audience: audience.value },
        {
            preserveState: true,
            replace: true,
        },
    );

const operations = ref<EventOperationsRow | null>(null);
const open = ref(false);
const editing = ref<Row | null>(null);
const form = useForm({
    court_ids: [] as number[],
    start_hour: null as number | null,
    end_hour: null as number | null,
    audience: 'general',
    name: '',
    type: 'tournament' as App.Enums.EventType,
    start_date: '',
    end_date: '',
    target_participants: 0,
    registration_fee: null as number | null,
    registered_count: 0,
    budget: null as number | null,
    actual_cost: null as number | null,
    sponsor: '',
    description: '',
    status: 'planned' as App.Enums.EventStatus,
});

function openForm(row: Row | null = null): void {
    editing.value = row;
    form.clearErrors();
    Object.assign(form, {
        court_ids: [...(row?.court_ids ?? [])],
        start_hour: row?.start_hour ?? null,
        end_hour: row?.end_hour ?? null,
        audience: row?.audience ?? 'general',
        name: row?.name ?? '',
        type: row?.type ?? 'tournament',
        start_date: row?.start_date ?? '',
        end_date: row?.end_date ?? '',
        target_participants: row?.target_participants ?? 0,
        registration_fee: row?.registration_fee ?? null,
        registered_count: row?.registered_count ?? 0,
        budget: row?.budget ?? null,
        actual_cost: row?.actual_cost ?? null,
        sponsor: row?.sponsor ?? '',
        description: row?.description ?? '',
        status: row?.status ?? 'planned',
    });
    open.value = true;
}

function submit(): void {
    const payload = form.transform((d) => ({
        ...d,
        registration_fee: d.registration_fee,
        budget: d.budget ?? 0,
        actual_cost: d.actual_cost ?? 0,
        end_date: d.end_date || d.start_date,
    }));
    const opts = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (editing.value) {
        payload.put(update(editing.value.id).url, opts);
    } else {
        payload.post(store().url, opts);
    }
}

const confirm = ref<{ type: 'delete'; row: Row } | null>(null);
const error = ref<string | null>(null);

function runConfirm(): void {
    if (!confirm.value) {
        return;
    }

    const { row } = confirm.value;
    const opts = {
        preserveScroll: true,
        onError: (e: Record<string, string>) => (error.value = e.event ?? null),
        onSuccess: () => (error.value = null),
        onFinish: () => (confirm.value = null),
    };

    router.delete(destroy(row.id).url, opts);
}

const columns: ColumnDef<Row, unknown>[] = [
    {
        header: 'Tanggal',
        cell: ({ row }) =>
            h('div', { class: 'whitespace-nowrap' }, [
                formatDate(row.original.start_date),
                row.original.end_date !== row.original.start_date
                    ? h(
                          'div',
                          { class: 'text-xs text-muted-foreground' },
                          `s/d ${formatDate(row.original.end_date)}`,
                      )
                    : null,
            ]),
    },
    {
        header: 'Event',
        cell: ({ row }) =>
            h('div', [
                h('b', row.original.name),
                row.original.description
                    ? h(
                          'div',
                          { class: 'text-xs text-muted-foreground' },
                          row.original.description,
                      )
                    : null,
            ]),
    },
    {
        header: 'Jenis',
        cell: ({ row }) => label('eventType', row.original.type),
    },
    {
        header: 'Pendaftar',
        cell: ({ row }) =>
            row.original.target_participants
                ? `${row.original.registered_count}/${row.original.target_participants}`
                : row.original.registered_count,
        meta: { align: 'right' },
    },
    {
        header: 'Proyeksi (bukan uang masuk)',
        cell: ({ row }) =>
            h(MoneyText, { value: row.original.projected_income }),
        meta: { align: 'right' },
    },
    {
        header: 'Biaya aktual',
        cell: ({ row }) => h(MoneyText, { value: row.original.cost }),
        meta: { align: 'right' },
    },
    {
        header: 'Saldo aktual',
        cell: ({ row }) =>
            h(
                'b',
                h(MoneyText, {
                    value:
                        row.original.received_amount -
                        row.original.spent_amount,
                }),
            ),
        meta: { align: 'right' },
    },
    {
        header: 'Uang diterima',
        cell: ({ row }) =>
            h(MoneyText, { value: row.original.received_amount }),
        meta: { align: 'right' },
    },
    { header: 'Sponsor', cell: ({ row }) => row.original.sponsor ?? '-' },
    {
        header: 'Status',
        cell: ({ row }) =>
            h('span', { class: 'flex items-center gap-1' }, [
                h(StatusBadge, {
                    enumKey: 'eventStatus',
                    value: row.original.status,
                }),
                row.original.posted
                    ? h(BadgeCheck, {
                          class: 'size-4 text-success',
                          'aria-label': 'Sudah diposting ke keuangan',
                      })
                    : null,
            ]),
    },
    {
        id: 'actions',
        header: '',
        cell: ({ row }) =>
            h('div', { class: 'flex justify-end gap-1' }, [
                props.can.academy && row.original.academy_tournament_id
                    ? h(
                          Button,
                          { variant: 'outline', size: 'sm', asChild: true },
                          () =>
                              h(
                                  'a',
                                  {
                                      href:
                                          page.props.portals.academy +
                                          '?section=tournaments' +
                                          (row.original.academy_tournament_id
                                              ? '#tournament-' +
                                                row.original
                                                    .academy_tournament_id
                                              : ''),
                                  },
                                  () =>
                                      row.original.academy_tournament_id
                                          ? 'Kompetisi Academy'
                                          : 'Buka Academy',
                              ),
                      )
                    : null,
                props.can.post || props.can.manage
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': 'Jadwal dan keuangan aktual',
                              title: 'Jadwal dan keuangan aktual',
                              onClick: () => (operations.value = row.original),
                          },
                          () => h(Banknote, { class: 'text-success' }),
                      )
                    : null,
                props.can.manage
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': 'Ubah',
                              onClick: () => openForm(row.original),
                          },
                          () => h(Pencil),
                      )
                    : null,
                props.can.manage
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': 'Hapus',
                              onClick: () =>
                                  (confirm.value = {
                                      type: 'delete',
                                      row: row.original,
                                  }),
                          },
                          () => h(Trash2, { class: 'text-destructive' }),
                      )
                    : null,
            ]),
    },
];

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <EventOperationsDialog
        v-model="operations"
        :courts="courts"
        :can-manage="can.manage"
        :can-post="can.post"
    />
    <Head title="Event & Turnamen" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Event & Turnamen"
            description="Turnamen, kompetisi, fun games, coaching clinic & kegiatan komunitas."
        >
            <Button
                v-if="can.manage"
                class="bg-brand-gradient"
                @click="openForm()"
            >
                <Plus /> Buat event
            </Button>
        </PageHeader>

        <select
            v-model="audience"
            @change="applyFilter"
            class="w-fit rounded border bg-background p-2 text-sm"
            aria-label="Kelompok peserta"
        >
            <option value="all">Semua kegiatan</option>
            <option value="general">Umum / peserta luar</option>
            <option value="academy">Murid Academy</option>
        </select>
        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <select
                    v-model="filter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilter"
                >
                    <option value="all">Semua</option>
                    <option value="upcoming">Mendatang</option>
                    <option value="done">Selesai</option>
                </select>
                <span
                    class="rounded-full bg-info-soft px-3 py-0.5 text-xs font-bold text-info"
                    >{{ events.length }} event</span
                >
            </div>
            <p v-if="error" class="mb-3 text-sm text-destructive">
                {{ error }}
            </p>
            <DataTable
                :columns="columns"
                :data="events"
                empty-text="Belum ada event."
            />
            <p class="mt-3 text-xs text-muted-foreground">
                Tombol 💵 memposting pendapatan pendaftaran (pendaftar × biaya)
                dan biaya event (realisasi, atau budget bila belum ada) ke
                keuangan — bisa diklik ulang untuk memperbarui angka.
            </p>
        </section>

        <Dialog v-model:open="open">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? 'Ubah event' : 'Buat event'
                    }}</DialogTitle>
                </DialogHeader>
                <form
                    id="event-form"
                    class="grid gap-3 sm:grid-cols-3"
                    @submit.prevent="submit"
                >
                    <div
                        v-if="Object.keys(form.errors).length"
                        role="alert"
                        class="rounded-lg border border-destructive/30 p-3 text-sm text-destructive sm:col-span-3"
                    >
                        <p v-for="(message, field) in form.errors" :key="field">
                            {{ message }}
                        </p>
                    </div>
                    <fieldset
                        class="grid gap-3 rounded border p-3 sm:col-span-3"
                    >
                        <legend class="px-2 text-sm font-bold">
                            Peserta & blokir lapangan
                        </legend>
                        <label class="grid gap-1 text-sm"
                            >Peserta<select
                                v-model="form.audience"
                                class="rounded border bg-background p-2"
                            >
                                <option value="general">
                                    Umum / peserta luar
                                </option>
                                <option value="academy">Murid Academy</option>
                            </select></label
                        ><label
                            v-for="c in courts"
                            :key="c.id"
                            class="flex gap-2 text-sm"
                            ><input
                                v-model="form.court_ids"
                                type="checkbox"
                                :value="c.id"
                            />{{ c.name }}</label
                        >
                        <div class="grid grid-cols-2 gap-3">
                            <label class="grid gap-1 text-sm"
                                >Jam mulai (0–23)<Input
                                    :model-value="form.start_hour ?? ''"
                                    @update:model-value="
                                        (v) =>
                                            (form.start_hour =
                                                v === '' ? null : Number(v))
                                    "
                                    type="number"
                                    min="0"
                                    max="23"
                                    :required="
                                        !!form.court_ids.length
                                    " /></label
                            ><label class="grid gap-1 text-sm"
                                >Jam selesai (1–24)<Input
                                    :model-value="form.end_hour ?? ''"
                                    @update:model-value="
                                        (v) =>
                                            (form.end_hour =
                                                v === '' ? null : Number(v))
                                    "
                                    type="number"
                                    min="1"
                                    max="24"
                                    :required="!!form.court_ids.length"
                            /></label>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Lapangan otomatis diblokir pada tanggal dan jam
                            event. Untuk kegiatan di luar klub, kosongkan
                            pilihan lapangan.
                        </p>
                    </fieldset>
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="e_name">Nama event</Label>
                        <Input
                            id="e_name"
                            v-model="form.name"
                            placeholder="cth: El Oasis Open Tournament"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="e_type">Jenis</Label>
                        <select
                            id="e_type"
                            v-model="form.type"
                            :class="selectClass"
                        >
                            <option
                                v-for="o in options('eventType')"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="e_start">Tanggal mulai</Label>
                        <Input
                            id="e_start"
                            v-model="form.start_date"
                            type="date"
                        />
                        <InputError :message="form.errors.start_date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="e_end">Tanggal selesai</Label>
                        <Input id="e_end" v-model="form.end_date" type="date" />
                        <InputError :message="form.errors.end_date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="e_status">Status</Label>
                        <select
                            id="e_status"
                            v-model="form.status"
                            :class="selectClass"
                        >
                            <option
                                v-for="o in options('eventStatus')"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="e_target">Target peserta</Label>
                        <Input
                            id="e_target"
                            v-model.number="form.target_participants"
                            type="number"
                            min="0"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="e_reg">Pendaftar saat ini</Label>
                        <Input
                            id="e_reg"
                            v-model.number="form.registered_count"
                            :disabled="!!editing?.academy_tournament_id"
                            type="number"
                            min="0"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="e_fee">Biaya pendaftaran</Label>
                        <MoneyInput
                            id="e_fee"
                            v-model="form.registration_fee"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="e_budget">Budget biaya</Label>
                        <MoneyInput id="e_budget" v-model="form.budget" />
                    </div>

                    <div class="grid gap-1.5">
                        <Label for="e_sponsor">Sponsor / partner</Label>
                        <Input id="e_sponsor" v-model="form.sponsor" />
                    </div>
                    <div class="grid gap-1.5 sm:col-span-3">
                        <Label for="e_desc">Deskripsi</Label>
                        <Textarea
                            id="e_desc"
                            v-model="form.description"
                            rows="2"
                            placeholder="Format pertandingan, hadiah, rundown…"
                        />
                    </div>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="open = false"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="event-form"
                        :disabled="form.processing"
                        >Simpan event</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="confirm !== null"
            :title="`Hapus ${confirm?.row.name}?`"
            description="Event dengan transaksi aktual atau kompetisi tidak dapat dihapus. Gunakan status Batal untuk menjaga riwayat."
            confirm-text="Hapus"
            destructive
            @update:open="(v) => !v && (confirm = null)"
            @confirm="runConfirm"
        />
    </div>
</template>
