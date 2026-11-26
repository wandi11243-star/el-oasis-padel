<script setup lang="ts">
import { Printer, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { useEnums } from '@/composables/useEnums';
import { usePaymentHistory } from '@/composables/usePaymentHistory';
import { formatRupiah } from '@/lib/format';
import { PAYMENT_LOOK } from '@/lib/payment-state';
import { bill } from '@/routes/reservations';
import PaymentHistoryList from './PaymentHistoryList.vue';
import type { ReservationRow } from './types';

/**
 * The first thing in an existing booking's dialog: what is owed, what has
 * been paid, and the button to take the money. All amounts and the state come
 * from the server; the progress bar width is presentation only.
 */
const props = defineProps<{
    reservation: ReservationRow;
    /** The dialog is open; history is only fetched while it is. */
    active: boolean;
    canPay: boolean;
}>();
const emit = defineEmits<{ pay: [reservation: ReservationRow] }>();

const { label } = useEnums();
const { payments, loading, failed, reload } = usePaymentHistory(() =>
    props.active ? props.reservation.id : null,
);

const state = computed(() => props.reservation.payment_state);
const look = computed(() => PAYMENT_LOOK[state.value]);
const cancelled = computed(() => state.value === 'cancelled');
const owes = computed(
    () => !cancelled.value && props.reservation.remaining_amount > 0,
);
const headline = computed(() => {
    if (cancelled.value) {
        return {
            label: 'Uang hangus',
            amount: props.reservation.forfeited_amount,
        };
    }

    return owes.value
        ? {
              label: 'Sisa tagihan',
              amount: props.reservation.remaining_amount,
          }
        : { label: 'Total dibayar', amount: props.reservation.paid_amount };
});
const progress = computed(() => {
    const { paid_amount: paid, total_amount: total } = props.reservation;

    return total > 0 ? Math.min(100, Math.max(0, (paid / total) * 100)) : 100;
});
</script>

<template>
    <section
        class="grid gap-3 rounded-xl border-2 bg-card p-3 sm:p-4"
        :class="look.border"
        aria-label="Pembayaran booking"
        data-test="payment-summary"
    >
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div class="min-w-0">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-bold"
                    :class="look.soft"
                >
                    <component
                        :is="look.icon"
                        class="size-4"
                        aria-hidden="true"
                    />
                    {{ label('paymentState', state) }}
                </span>
                <p class="mt-2 text-xs font-medium text-muted-foreground">
                    {{ headline.label }}
                </p>
                <p
                    class="text-3xl font-extrabold break-words"
                    data-test="payment-headline"
                >
                    {{ formatRupiah(headline.amount) }}
                </p>
            </div>
            <p class="text-xs text-muted-foreground sm:text-right">
                Lapangan/raket<br />
                <b class="text-sm text-foreground">{{
                    formatRupiah(reservation.total_amount)
                }}</b>
            </p>
        </div>

        <div v-if="!cancelled">
            <div
                class="h-2 overflow-hidden rounded-full bg-muted"
                aria-hidden="true"
            >
                <div
                    class="h-full rounded-full"
                    :class="look.bar"
                    :style="{ width: `${progress}%` }"
                />
            </div>
            <p class="mt-1 text-xs text-muted-foreground">
                Dibayar
                <b class="text-foreground">{{
                    formatRupiah(reservation.paid_amount)
                }}</b>
                dari {{ formatRupiah(reservation.total_amount) }}
            </p>
        </div>
        <p v-else-if="reservation.cancelled_reason" class="text-sm">
            Alasan batal: {{ reservation.cancelled_reason }}
        </p>

        <div class="flex flex-col gap-2 sm:flex-row">
            <Button
                v-if="canPay && owes"
                type="button"
                size="lg"
                class="h-auto min-h-11 flex-1 bg-brand-gradient whitespace-normal"
                data-test="payment-collect"
                @click="emit('pay', reservation)"
            >
                <Wallet />
                <span>
                    Terima pembayaran
                    <span class="whitespace-nowrap">{{
                        formatRupiah(reservation.remaining_amount)
                    }}</span>
                </span>
            </Button>
            <Button as-child variant="outline" size="lg" class="min-h-11">
                <a
                    :href="bill.url(reservation.id)"
                    target="_blank"
                    rel="noopener"
                    ><Printer /> Cetak bil / PDF</a
                >
            </Button>
        </div>

        <div class="grid gap-1.5">
            <h3 class="text-xs font-semibold text-muted-foreground">
                Riwayat pembayaran
            </h3>
            <PaymentHistoryList
                :payments="payments"
                :loading="loading"
                :failed="failed"
                @retry="reload"
            />
        </div>

        <p
            v-if="reservation.coaching"
            class="rounded-lg border border-dashed px-3 py-2 text-sm"
        >
            Biaya coaching
            <b>{{ formatRupiah(reservation.coaching.amount) }}</b> ditagih
            terpisah, tidak termasuk angka di atas.
        </p>
    </section>
</template>
