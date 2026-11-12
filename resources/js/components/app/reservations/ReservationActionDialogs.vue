<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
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
import { useEnums } from '@/composables/useEnums';
import { formatDateTime, formatRupiah } from '@/lib/format';
import {
    cancel as cancelRoute,
    destroy as destroyRoute,
} from '@/routes/reservations';
import {
    index as paymentsIndex,
    store as paymentsStore,
} from '@/routes/reservations/payments';
import type { PaymentRow, ReservationAction } from './types';

/**
 * Dialog aksi reservasi: Bayar (BR-22), Batalkan (BR-23), Hapus (BR-38).
 * Pakai: <ReservationActionDialogs v-model:action="action" />
 */
const action = defineModel<ReservationAction>('action', { default: null });
const emit = defineEmits<{ done: [] }>();

const { options, label } = useEnums();
const r = computed(() => action.value?.reservation);
const close = () => (action.value = null);
const finish = () => {
    close();
    emit('done');
};

// ---------- Bayar ----------
const payments = ref<PaymentRow[]>([]);
const payForm = useForm({
    amount: null as number | null,
    method: 'cash' as App.Enums.PaymentMethod,
    notes: '',
});

// ---------- Batal ----------
const cancelForm = useForm({
    reason: '',
    refund_amount: 0 as number | null,
    refund_method: 'cash' as App.Enums.PaymentMethod,
});
const forfeited = computed(
    () => (r.value?.paid_amount ?? 0) - (cancelForm.refund_amount ?? 0),
);

watch(action, async (a) => {
    if (!a) {
        return;
    }

    if (a.type === 'pay') {
        payForm.reset();
        payForm.clearErrors();
        payForm.amount = a.reservation.remaining_amount;
        payments.value = [];
        const res = await fetch(paymentsIndex(a.reservation.id).url, {
            headers: { Accept: 'application/json' },
        });
        payments.value = res.ok ? ((await res.json()) as PaymentRow[]) : [];
    }

    if (a.type === 'cancel') {
        cancelForm.reset();
        cancelForm.clearErrors();
        // Default ADR-015: dikembalikan penuh.
        cancelForm.refund_amount = a.reservation.paid_amount;
    }
});

function submitPayment(): void {
    if (!r.value) {
        return;
    }

    payForm
        .transform((d) => ({ ...d, amount: d.amount ?? 0 }))
        .post(paymentsStore(r.value.id).url, {
            preserveScroll: true,
            onSuccess: finish,
        });
}

function submitCancel(): void {
    if (!r.value) {
        return;
    }

    cancelForm
        .transform((d) => ({ ...d, refund_amount: d.refund_amount ?? 0 }))
        .post(cancelRoute(r.value.id).url, {
            preserveScroll: true,
            onSuccess: finish,
        });
}

const deleting = ref(false);

function submitDelete(): void {
    if (!r.value) {
        return;
    }

    deleting.value = true;
    router.delete(destroyRoute(r.value.id).url, {
        preserveScroll: true,
        onSuccess: finish,
        onFinish: () => (deleting.value = false),
    });
}

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <!-- Bayar -->
    <Dialog :open="action?.type === 'pay'" @update:open="(v) => !v && close()">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Pembayaran {{ r?.code }}</DialogTitle>
                <DialogDescription>
                    Total {{ formatRupiah(r?.total_amount) }} · sudah dibayar
                    {{ formatRupiah(r?.paid_amount) }} · sisa
                    <b>{{ formatRupiah(r?.remaining_amount) }}</b>
                </DialogDescription>
            </DialogHeader>

            <ul
                v-if="payments.length"
                class="divide-y rounded-lg border text-sm"
                aria-label="Riwayat pembayaran"
            >
                <li
                    v-for="p in payments"
                    :key="p.id"
                    class="flex justify-between gap-2 px-3 py-2"
                >
                    <span>
                        {{ formatDateTime(p.paid_at) }} ·
                        {{ label('paymentMethod', p.method) }}
                        <span class="text-muted-foreground">{{
                            p.received_by ? `· ${p.received_by}` : ''
                        }}</span>
                    </span>
                    <b :class="p.amount < 0 ? 'text-destructive' : ''">{{
                        formatRupiah(p.amount)
                    }}</b>
                </li>
            </ul>

            <form
                id="pay-form"
                class="grid gap-3"
                @submit.prevent="submitPayment"
            >
                <div class="grid gap-1.5">
                    <Label for="pay_amount">Nominal</Label>
                    <MoneyInput id="pay_amount" v-model="payForm.amount" />
                    <InputError :message="payForm.errors.amount" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="pay_method">Metode</Label>
                    <select
                        id="pay_method"
                        v-model="payForm.method"
                        :class="selectClass"
                    >
                        <option
                            v-for="o in options('paymentMethod')"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </select>
                </div>
                <Input
                    v-model="payForm.notes"
                    placeholder="Catatan (opsional)"
                />
            </form>
            <DialogFooter>
                <Button variant="outline" @click="close">Batal</Button>
                <Button
                    type="submit"
                    form="pay-form"
                    :disabled="payForm.processing"
                >
                    Catat pembayaran
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Batalkan -->
    <Dialog
        :open="action?.type === 'cancel'"
        @update:open="(v) => !v && close()"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Batalkan {{ r?.code }}?</DialogTitle>
                <DialogDescription>
                    Jadwal akan dibebaskan dan omset booking ini dihapus.
                </DialogDescription>
            </DialogHeader>
            <form
                id="cancel-form"
                class="grid gap-3"
                @submit.prevent="submitCancel"
            >
                <div class="grid gap-1.5">
                    <Label for="cancel_reason">Alasan</Label>
                    <Input
                        id="cancel_reason"
                        v-model="cancelForm.reason"
                        placeholder="cth: hujan, pelanggan sakit"
                    />
                    <InputError :message="cancelForm.errors.reason" />
                </div>
                <template v-if="(r?.paid_amount ?? 0) > 0">
                    <div class="grid gap-1.5">
                        <Label for="refund_amount"
                            >Uang dikembalikan (dari
                            {{ formatRupiah(r?.paid_amount) }} yang sudah
                            dibayar)</Label
                        >
                        <MoneyInput
                            id="refund_amount"
                            v-model="cancelForm.refund_amount"
                        />
                        <InputError
                            :message="cancelForm.errors.refund_amount"
                        />
                    </div>
                    <div class="flex gap-2 text-xs">
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="
                                cancelForm.refund_amount = r?.paid_amount ?? 0
                            "
                        >
                            Kembalikan semua
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="cancelForm.refund_amount = 0"
                        >
                            Hangus semua
                        </Button>
                    </div>
                    <p class="rounded-md bg-muted px-3 py-2 text-sm">
                        Hangus (jadi pendapatan "DP Hangus"):
                        <b>{{ formatRupiah(Math.max(0, forfeited)) }}</b>
                    </p>
                </template>
            </form>
            <DialogFooter>
                <Button variant="outline" @click="close">Kembali</Button>
                <Button
                    type="submit"
                    form="cancel-form"
                    variant="destructive"
                    :disabled="cancelForm.processing"
                >
                    Batalkan booking
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Hapus -->
    <ConfirmDialog
        :open="action?.type === 'delete'"
        :title="`Hapus ${r?.code}?`"
        description="Data booking & entri keuangannya dihapus. Untuk pembatalan biasa, gunakan Batalkan."
        confirm-text="Hapus permanen"
        destructive
        :processing="deleting"
        @update:open="(v) => !v && close()"
        @confirm="submitDelete"
    />
</template>
