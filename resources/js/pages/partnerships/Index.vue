<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { BadgeCheck, Banknote, Pencil, Plus, Trash2 } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, ref } from 'vue';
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
import { formatDate, formatRupiah } from '@/lib/format';
import {
    destroy,
    index,
    postFinance,
    store,
    update,
} from '@/routes/partnerships';

type Row = {
    id: number;
    name: string;
    type: App.Enums.PartnershipType;
    partner_name: string | null;
    start_date: string;
    end_date: string | null;
    contract_value: number;
    cost: number;
    description: string | null;
    status: App.Enums.PartnershipStatus;
    posted: boolean;
};

const props = defineProps<{
    programs: Row[];
    filters: { status?: string };
    can: { manage: boolean; post: boolean };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Promo & Partner', href: index() }] },
});

const { options, label } = useEnums();
const status = ref(props.filters.status ?? '');
const applyFilter = () =>
    router.get(index().url, status.value ? { status: status.value } : {}, {
        preserveState: true,
        replace: true,
    });

const open = ref(false);
const editing = ref<Row | null>(null);
const form = useForm({
    name: '',
    type: 'brand_collab' as App.Enums.PartnershipType,
    partner_name: '',
    start_date: '',
    end_date: '',
    contract_value: null as number | null,
    cost: null as number | null,
    description: '',
    status: 'draft' as App.Enums.PartnershipStatus,
});

function openForm(row: Row | null = null): void {
    editing.value = row;
    form.clearErrors();
    Object.assign(form, {
        name: row?.name ?? '',
        type: row?.type ?? 'brand_collab',
        partner_name: row?.partner_name ?? '',
        start_date: row?.start_date ?? '',
        end_date: row?.end_date ?? '',
        contract_value: row?.contract_value ?? null,
        cost: row?.cost ?? null,
        description: row?.description ?? '',
        status: row?.status ?? 'draft',
    });
    open.value = true;
}

function submit(): void {
    const payload = form.transform((d) => ({
        ...d,
        contract_value: d.contract_value ?? 0,
        cost: d.cost ?? 0,
        end_date: d.end_date || null,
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

const confirm = ref<{ type: 'post' | 'delete'; row: Row } | null>(null);
const error = ref<string | null>(null);

function runConfirm(): void {
    if (!confirm.value) {
        return;
    }

    const { type, row } = confirm.value;
    const opts = {
        preserveScroll: true,
        onError: (e: Record<string, string>) =>
            (error.value = e.partnership ?? null),
        onSuccess: () => (error.value = null),
        onFinish: () => (confirm.value = null),
    };

    if (type === 'post') {
        router.post(postFinance(row.id).url, {}, opts);
    } else {
        router.delete(destroy(row.id).url, opts);
    }
}

const columns: ColumnDef<Row, unknown>[] = [
    {
        header: 'Program',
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
        header: 'Tipe',
        cell: ({ row }) => label('partnershipType', row.original.type),
    },
    { header: 'Partner', cell: ({ row }) => row.original.partner_name ?? '-' },
    {
        header: 'Periode',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-xs whitespace-nowrap' },
                `${formatDate(row.original.start_date)}${row.original.end_date ? ` – ${formatDate(row.original.end_date)}` : ''}`,
            ),
    },
    {
        header: 'Nilai masuk',
        cell: ({ row }) => h(MoneyText, { value: row.original.contract_value }),
        meta: { align: 'right' },
    },
    {
        header: 'Biaya',
        cell: ({ row }) => h(MoneyText, { value: row.original.cost }),
        meta: { align: 'right' },
    },
    {
        header: 'Net',
        cell: ({ row }) =>
            h(
                'b',
                h(MoneyText, {
                    value: row.original.contract_value - row.original.cost,
                }),
            ),
        meta: { align: 'right' },
    },
    {
        header: 'Status',
        cell: ({ row }) =>
            h('span', { class: 'flex items-center gap-1' }, [
                h(StatusBadge, {
                    enumKey: 'partnershipStatus',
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
                props.can.post
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': 'Posting ke keuangan',
                              title: 'Posting ke keuangan',
                              onClick: () =>
                                  (confirm.value = {
                                      type: 'post',
                                      row: row.original,
                                  }),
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
    <Head title="Promo & Partner" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Promo & Partnership"
            description="Promo, kolaborasi brand, sponsorship, endorse pemain/tim."
        >
            <Button
                v-if="can.manage"
                class="bg-brand-gradient"
                @click="openForm()"
            >
                <Plus /> Buat program
            </Button>
        </PageHeader>

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <select
                    v-model="status"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilter"
                >
                    <option value="">Semua status</option>
                    <option
                        v-for="o in options('partnershipStatus')"
                        :key="o.value"
                        :value="o.value"
                    >
                        {{ o.label }}
                    </option>
                </select>
                <span
                    class="rounded-full bg-info-soft px-3 py-0.5 text-xs font-bold text-info"
                    >{{ programs.length }} program</span
                >
            </div>
            <p v-if="error" class="mb-3 text-sm text-destructive">
                {{ error }}
            </p>
            <DataTable
                :columns="columns"
                :data="programs"
                empty-text="Belum ada program."
            />
            <p class="mt-3 text-xs text-muted-foreground">
                Tombol 💵 memposting nilai kontrak ke pendapatan "Sponsorship /
                Partnership" dan biaya program ke pengeluaran "Marketing". Promo
                diskon cukup diisi biayanya.
            </p>
        </section>

        <Dialog v-model:open="open">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? 'Ubah program' : 'Buat program'
                    }}</DialogTitle>
                </DialogHeader>
                <form
                    id="program-form"
                    class="grid gap-3 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="p_name">Nama program</Label>
                        <Input
                            id="p_name"
                            v-model="form.name"
                            placeholder="cth: Kolaborasi Brand X — Court Branding"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="p_type">Tipe</Label>
                        <select
                            id="p_type"
                            v-model="form.type"
                            :class="selectClass"
                        >
                            <option
                                v-for="o in options('partnershipType')"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="p_partner">Partner / brand / pemain</Label>
                        <Input id="p_partner" v-model="form.partner_name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="p_start">Mulai</Label>
                        <Input
                            id="p_start"
                            v-model="form.start_date"
                            type="date"
                        />
                        <InputError :message="form.errors.start_date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="p_end">Berakhir</Label>
                        <Input id="p_end" v-model="form.end_date" type="date" />
                        <InputError :message="form.errors.end_date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="p_value">Nilai masuk / kontrak</Label>
                        <MoneyInput
                            id="p_value"
                            v-model="form.contract_value"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="p_cost">Biaya program</Label>
                        <MoneyInput id="p_cost" v-model="form.cost" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="p_status">Status</Label>
                        <select
                            id="p_status"
                            v-model="form.status"
                            :class="selectClass"
                        >
                            <option
                                v-for="o in options('partnershipStatus')"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="p_desc">Deskripsi / benefit</Label>
                        <Textarea
                            id="p_desc"
                            v-model="form.description"
                            rows="2"
                            placeholder="Deliverables, benefit untuk El Oasis, syarat promo…"
                        />
                    </div>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="open = false"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="program-form"
                        :disabled="form.processing"
                        >Simpan program</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="confirm !== null"
            :title="
                confirm?.type === 'post'
                    ? `Posting ${confirm.row.name} ke keuangan?`
                    : `Hapus ${confirm?.row.name}?`
            "
            :description="
                confirm?.type === 'post'
                    ? `Nilai masuk ${formatRupiah(confirm.row.contract_value)} · biaya program ${formatRupiah(confirm.row.cost)}`
                    : 'Entri keuangan program ini juga dihapus.'
            "
            :confirm-text="confirm?.type === 'post' ? 'Posting' : 'Hapus'"
            :destructive="confirm?.type === 'delete'"
            @update:open="(v) => !v && (confirm = null)"
            @confirm="runConfirm"
        />
    </div>
</template>
