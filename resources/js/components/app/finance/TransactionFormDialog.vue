<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CircleCheck } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatRupiah } from '@/lib/format';
import { store, update } from '@/routes/finance';
import type { CategoryOption, FinanceKind, TransactionRow } from './types';

/**
 * Catat atau ubah satu transaksi manual. Tanggal dan kategori terakhir diingat,
 * dan "Simpan & catat lagi" untuk memasukkan beberapa transaksi berurutan.
 */
const props = defineProps<{
    open: boolean;
    kind: FinanceKind;
    /** null = transaksi baru. */
    record: TransactionRow | null;
    categories: CategoryOption[];
    today: string;
}>();
const emit = defineEmits<{ close: [] }>();

const noun = computed(() =>
    props.kind === 'income' ? 'pendapatan' : 'pengeluaran',
);

const form = useForm({
    date: props.today,
    category_id: (props.categories[0]?.id ?? null) as number | null,
    description: '',
    amount: null as number | null,
});

let lastDate: string | null = null;
let lastCategory: number | null = null;
const justSaved = ref('');

watch(
    () => props.open,
    (open) => {
        if (!open) return;

        form.clearErrors();
        justSaved.value = '';
        const record = props.record;
        form.date = record?.date ?? lastDate ?? props.today;
        form.category_id =
            record?.category_id ??
            lastCategory ??
            props.categories[0]?.id ??
            null;
        form.description =
            record && record.description !== '-' ? record.description : '';
        form.amount = record?.amount ?? null;
    },
);

function save(again: boolean): void {
    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            if (!props.record) {
                lastDate = form.date;
                lastCategory = form.category_id;
            }

            if (!again) {
                emit('close');

                return;
            }

            justSaved.value = `${formatRupiah(form.amount)} tanggal ${formatDate(form.date)} tersimpan.`;
            form.description = '';
            form.amount = null;
            void nextTick(() =>
                document.getElementById('transaction-amount')?.focus(),
            );
        },
    };
    const payload = form.transform((data) => ({
        ...data,
        amount: data.amount ?? 0,
    }));

    if (props.record) {
        payload.put(
            update({ kind: props.kind, transaction: props.record.id }).url,
            options,
        );
    } else {
        payload.post(store(props.kind).url, options);
    }
}

const selectClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Dialog :open="open" @update:open="(value) => !value && emit('close')">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    record ? `Ubah ${noun}` : `Catat ${noun}`
                }}</DialogTitle>
                <DialogDescription>
                    Hanya untuk transaksi yang tidak tercatat otomatis dari
                    modul lain.
                </DialogDescription>
            </DialogHeader>
            <p
                v-if="justSaved"
                class="flex items-start gap-2 rounded-lg bg-success-soft p-2.5 text-sm text-success-strong"
                role="status"
            >
                <CircleCheck
                    class="mt-0.5 size-4 shrink-0"
                    aria-hidden="true"
                />
                {{ justSaved }}
            </p>
            <form class="grid gap-4" @submit.prevent="save(false)">
                <div class="grid gap-1.5">
                    <Label for="transaction-amount">Jumlah</Label>
                    <MoneyInput id="transaction-amount" v-model="form.amount" />
                    <InputError :message="form.errors.amount" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="transaction-category">Kategori</Label>
                    <select
                        id="transaction-category"
                        v-model.number="form.category_id"
                        :class="selectClass"
                    >
                        <option
                            v-for="category in categories"
                            :key="category.id"
                            :value="category.id"
                        >
                            {{ category.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.category_id" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="transaction-date">Tanggal</Label>
                    <Input
                        id="transaction-date"
                        v-model="form.date"
                        type="date"
                        class="h-10"
                        required
                    />
                    <InputError :message="form.errors.date" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="transaction-description"
                        >Deskripsi (boleh kosong)</Label
                    >
                    <Input
                        id="transaction-description"
                        v-model="form.description"
                        class="h-10"
                        maxlength="255"
                        :placeholder="
                            kind === 'income'
                                ? 'cth: Penjualan kiosk harian'
                                : 'cth: Tagihan listrik Juli'
                        "
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <div class="flex flex-wrap justify-end gap-2">
                    <Button
                        v-if="!record"
                        type="button"
                        variant="outline"
                        class="min-h-10"
                        :disabled="form.processing"
                        @click="save(true)"
                        >Simpan &amp; catat lagi</Button
                    >
                    <Button
                        type="submit"
                        class="min-h-10 bg-brand-gradient"
                        :disabled="form.processing"
                        >Simpan</Button
                    >
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
