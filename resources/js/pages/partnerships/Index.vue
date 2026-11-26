<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Banknote,
    Handshake,
    Megaphone,
    Pencil,
    Plus,
    Radio,
    Star,
    Tag,
    Trash2,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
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
    contract_value: number | null;
    cost: number | null;
    description: string | null;
    status: App.Enums.PartnershipStatus;
    posted: boolean;
};

const props = defineProps<{
    programs: Row[];
    filters: { status?: string };
    today: string;
    can: { manage: boolean; post: boolean; finance: boolean };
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

const selectedId = ref<number | null>(null);
const selected = computed(() =>
    props.programs.find((program) => program.id === selectedId.value),
);
const icons = {
    discount_promo: Tag,
    brand_collab: Handshake,
    sponsorship: Banknote,
    endorsement: Star,
    media_partner: Radio,
    community: Users,
    other: Megaphone,
};
const summary = computed(() => {
    const active = props.programs.filter(
        (program) => program.status === 'active',
    );
    const income = props.programs.reduce(
        (sum, program) => sum + (program.contract_value ?? 0),
        0,
    );
    const cost = props.programs.reduce(
        (sum, program) => sum + (program.cost ?? 0),
        0,
    );
    return [
        { label: 'Program aktif', value: String(active.length) },
        ...(props.can.finance
            ? [
                  { label: 'Nilai masuk', value: formatRupiah(income) },
                  { label: 'Biaya', value: formatRupiah(cost) },
                  {
                      label: 'Net',
                      value: formatRupiah(income - cost),
                      negative: income < cost,
                  },
              ]
            : []),
    ];
});

function amounts(program: Row) {
    return [
        { label: 'Nilai masuk', value: program.contract_value ?? 0 },
        { label: 'Biaya', value: program.cost ?? 0 },
        {
            label: 'Net',
            value: (program.contract_value ?? 0) - (program.cost ?? 0),
        },
    ];
}

function remaining(program: Row) {
    if (
        program.end_date === null ||
        props.today < program.start_date ||
        program.status !== 'active'
    )
        return null;
    const day = 86400000;
    const days = Math.max(
        0,
        (Date.parse(program.end_date) - Date.parse(props.today)) / day,
    );
    const duration = Math.max(
        1,
        (Date.parse(program.end_date) - Date.parse(program.start_date)) / day,
    );
    return { days, percent: (days / duration) * 100 };
}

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

        <dl class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <div
                v-for="metric in summary"
                :key="metric.label"
                class="min-w-0 rounded-xl border bg-card p-4"
            >
                <dt class="text-sm text-muted-foreground">
                    {{ metric.label }}
                </dt>
                <dd
                    class="mt-1 text-xl font-bold break-words tabular-nums"
                    :class="metric.negative && 'text-destructive'"
                >
                    {{ metric.value }}
                </dd>
            </div>
        </dl>
        <section class="space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                <select
                    v-model="status"
                    aria-label="Filter status program"
                    :class="[selectClass, 'max-w-52']"
                    @change="applyFilter"
                >
                    <option value="">Semua status</option>
                    <option
                        v-for="option in options('partnershipStatus')"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <span class="text-sm text-muted-foreground"
                    >{{ programs.length }} program</span
                >
            </div>
            <p v-if="error" role="alert" class="text-sm text-destructive">
                {{ error }}
            </p>
            <p
                v-if="!programs.length"
                class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                Belum ada program.
            </p>
            <div v-else class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                <article
                    v-for="program in programs"
                    :key="program.id"
                    class="flex min-w-0 flex-col gap-3 rounded-xl border bg-card p-4"
                >
                    <div class="flex items-start gap-3">
                        <span
                            class="grid size-10 shrink-0 place-items-center rounded-lg bg-info-soft text-info"
                            ><component
                                :is="icons[program.type]"
                                class="size-5"
                                aria-hidden="true"
                        /></span>
                        <div class="min-w-0">
                            <h2 class="font-bold break-words">
                                {{ program.name }}
                            </h2>
                            <p
                                class="text-sm break-words text-muted-foreground"
                            >
                                {{ label('partnershipType', program.type)
                                }}<template v-if="program.partner_name">
                                    · {{ program.partner_name }}</template
                                >
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge
                            enum-key="partnershipStatus"
                            :value="program.status"
                        />
                        <span
                            v-if="can.finance && program.posted"
                            class="inline-flex items-center gap-1 text-xs font-medium text-success-strong"
                            ><BadgeCheck class="size-4" /> Tercatat di
                            keuangan</span
                        >
                    </div>
                    <div class="space-y-1 text-sm text-muted-foreground">
                        <p>
                            {{ formatDate(program.start_date) }} –
                            {{
                                program.end_date
                                    ? formatDate(program.end_date)
                                    : 'Tanpa tanggal akhir'
                            }}
                        </p>
                        <template v-if="remaining(program)">
                            <p class="text-xs">
                                {{ remaining(program)?.days }} hari tersisa
                            </p>
                            <progress
                                class="block h-2 w-full accent-info"
                                :value="remaining(program)?.percent"
                                max="100"
                                aria-label="Sisa periode program"
                            />
                        </template>
                    </div>
                    <dl
                        v-if="can.finance"
                        class="grid grid-cols-3 gap-2 rounded-lg bg-muted/60 p-2 text-xs"
                    >
                        <div
                            v-for="amount in amounts(program)"
                            :key="amount.label"
                            class="min-w-0"
                        >
                            <dt class="text-muted-foreground">
                                {{ amount.label }}
                            </dt>
                            <dd
                                class="font-semibold break-words"
                                :class="amount.value < 0 && 'text-destructive'"
                            >
                                {{ formatRupiah(amount.value) }}
                            </dd>
                        </div>
                    </dl>
                    <Button
                        variant="outline"
                        size="sm"
                        class="mt-auto self-start"
                        :aria-label="`Rincian ${program.name}`"
                        @click="selectedId = program.id"
                        >Rincian</Button
                    >
                </article>
            </div>
        </section>
        <Dialog
            :open="!!selected"
            @update:open="!$event && (selectedId = null)"
        >
            <DialogContent
                v-if="selected"
                class="max-h-[90dvh] overflow-y-auto"
            >
                <DialogHeader>
                    <DialogTitle>{{ selected.name }}</DialogTitle>
                    <DialogDescription
                        >{{ label('partnershipType', selected.type)
                        }}<template v-if="selected.partner_name">
                            · {{ selected.partner_name }}</template
                        ></DialogDescription
                    >
                </DialogHeader>
                <div class="space-y-3">
                    <StatusBadge
                        enum-key="partnershipStatus"
                        :value="selected.status"
                    />
                    <p class="text-sm">
                        {{ formatDate(selected.start_date) }} –
                        {{
                            selected.end_date
                                ? formatDate(selected.end_date)
                                : 'Tanpa tanggal akhir'
                        }}
                    </p>
                    <p
                        v-if="selected.description"
                        class="text-sm whitespace-pre-wrap"
                    >
                        {{ selected.description }}
                    </p>
                    <dl
                        v-if="can.finance"
                        class="space-y-2 rounded-lg bg-muted/60 p-3 text-sm"
                    >
                        <div
                            v-for="amount in amounts(selected)"
                            :key="amount.label"
                            class="flex flex-wrap justify-between gap-x-2"
                        >
                            <dt>{{ amount.label }}</dt>
                            <dd
                                class="font-semibold"
                                :class="amount.value < 0 && 'text-destructive'"
                            >
                                {{ formatRupiah(amount.value) }}
                            </dd>
                        </div>
                    </dl>
                </div>
                <DialogFooter v-if="can.manage || can.post" class="flex-wrap">
                    <Button
                        v-if="can.manage"
                        variant="outline"
                        @click="
                            openForm(selected);
                            selectedId = null;
                        "
                        ><Pencil /> Ubah</Button
                    >
                    <Button
                        v-if="can.post"
                        variant="outline"
                        @click="
                            confirm = { type: 'post', row: selected };
                            selectedId = null;
                        "
                        ><Banknote />
                        {{
                            selected.posted
                                ? 'Posting ulang'
                                : 'Posting ke keuangan'
                        }}</Button
                    >
                    <Button
                        v-if="can.manage"
                        variant="outline"
                        class="text-destructive"
                        @click="
                            confirm = { type: 'delete', row: selected };
                            selectedId = null;
                        "
                        ><Trash2 /> Hapus</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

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
