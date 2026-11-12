<script setup lang="ts">
import ScheduleLiveBadge from './ScheduleLiveBadge.vue';
import ScheduleContact from './ScheduleContact.vue';
import { useForm } from '@inertiajs/vue3';
import { Ban, Trash2, Wallet } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CustomerCombobox from '@/components/app/CustomerCombobox.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Textarea } from '@/components/ui/textarea';
import { useEnums } from '@/composables/useEnums';
import { usePriceQuote } from '@/composables/usePriceQuote';
import { formatHour, formatRupiah } from '@/lib/format';
import { store, update } from '@/routes/reservations';
import { store as storeRecurring } from '@/routes/reservations/recurring';
import RecurringReservationResultDialog from './RecurringReservationResultDialog.vue';
import AttendanceControl from './AttendanceControl.vue';
import PriceQuoteBox from './PriceQuoteBox.vue';
import type {
    CourtOption,
    NewBookingPreset,
    ReservationAbilities,
    ReservationRow,
} from './types';

/**
 * Form booking (M2): buat baru atau ubah. Harga dari server (BR-07).
 */
const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    courts: CourtOption[];
    openHour: number;
    closeHour: number;
    reservation?: ReservationRow | null;
    preset?: NewBookingPreset | null;
    can: ReservationAbilities;
}>();

const emit = defineEmits<{
    pay: [reservation: ReservationRow];
    cancel: [reservation: ReservationRow];
    delete: [reservation: ReservationRow];
}>();

const { options } = useEnums();
const isEdit = computed(() => !!props.reservation);
const readOnly = computed(
    () =>
        (isEdit.value && !props.can.update) ||
        props.reservation?.status === 'cancelled',
);

function blank() {
    return {
        date: props.preset?.date ?? new Date().toISOString().slice(0, 10),
        court_id: (props.preset?.court_id ?? props.courts[0]?.id ?? null) as
            | number
            | null,
        start_hour: (props.preset?.start_hour ?? props.openHour) as
            | number
            | null,
        duration_hours: 1,
        weeks: 1,
        customer_id: null as number | null,
        customer_name: '',
        customer_phone: '',
        source: 'whatsapp' as App.Enums.BookingSource,
        racket_qty: 0,
        discount_amount: 0 as number | null,
        notes: '',
        payment_mode: 'full' as 'full' | 'dp',
        payment_amount: null as number | null,
        payment_method: 'cash' as App.Enums.PaymentMethod,
    };
}

const form = useForm(blank());
const recurringResult = ref<App.Data.RecurringReservationResult | null>(null);

// Isi ulang form setiap sheet dibuka.
watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    form.clearErrors();
    const r = props.reservation;
    form.defaults(
        r
            ? {
                  ...blank(),
                  date: r.date,
                  court_id: r.court_id,
                  start_hour: r.start_hour,
                  duration_hours: r.duration_hours,
                  customer_id: r.customer_id,
                  customer_name: r.customer_name,
                  customer_phone: r.customer_phone ?? '',
                  source: r.source,
                  racket_qty: r.racket_qty,
                  discount_amount: r.discount_amount,
                  notes: r.notes ?? '',
              }
            : blank(),
    );
    form.reset();
});

const hours = computed(() =>
    Array.from(
        { length: props.closeHour - props.openHour },
        (_, i) => props.openHour + i,
    ),
);

const { quote, error, loading } = usePriceQuote(() => ({
    date: form.date,
    court_id: form.court_id,
    start_hour: form.start_hour,
    duration_hours: form.duration_hours,
    racket_qty: form.racket_qty,
    discount_amount: form.discount_amount ?? 0,
    except_id: props.reservation?.id ?? null,
}));

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
        onFlash: (flash: Record<string, unknown>) => {
            const result = flash.recurring_reservations as
                | App.Data.RecurringReservationResult
                | undefined;
            if (result) recurringResult.value = result;
        },
    };

    const payload = form.transform((d) => ({
        ...d,
        discount_amount: d.discount_amount ?? 0,
        payment_amount:
            d.payment_mode === 'dp' ? (d.payment_amount ?? 0) : null,
    }));

    if (props.reservation) {
        payload.put(update(props.reservation.id).url, options);
    } else if (form.weeks > 1) {
        payload.post(storeRecurring().url, options);
    } else {
        payload.post(store().url, options);
    }
}

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm disabled:opacity-60';
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent class="w-full overflow-y-auto sm:max-w-xl">
            <SheetHeader>
                <SheetTitle class="flex items-center gap-2">
                    {{
                        isEdit ? `Booking ${reservation?.code}` : 'Booking Baru'
                    }}
                    <StatusBadge
                        v-if="reservation"
                        enum-key="reservationStatus"
                        :value="reservation.status"
                    />
                </SheetTitle>
                <SheetDescription>
                    Harga dihitung otomatis dari tarif di Pengaturan.
                </SheetDescription>
            </SheetHeader>

            <div
                v-if="reservation"
                class="flex flex-wrap items-center gap-2 px-4 pb-3"
            >
                <ScheduleLiveBadge
                    :reservation-id="reservation.id"
                /><ScheduleContact :reservation-id="reservation.id" />
            </div>

            <form class="grid gap-4 px-4 pb-6" @submit.prevent="submit">
                <fieldset
                    :disabled="readOnly"
                    class="grid gap-4 sm:grid-cols-2"
                >
                    <div class="grid gap-1.5">
                        <Label for="date">Tanggal</Label>
                        <Input id="date" v-model="form.date" type="date" />
                        <InputError :message="form.errors.date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="court_id">Lapangan</Label>
                        <select
                            id="court_id"
                            v-model.number="form.court_id"
                            :class="selectClass"
                        >
                            <option
                                v-for="c in courts"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.court_id" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="start_hour">Jam mulai</Label>
                        <select
                            id="start_hour"
                            v-model.number="form.start_hour"
                            :class="selectClass"
                        >
                            <option v-for="h in hours" :key="h" :value="h">
                                {{ formatHour(h) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.start_hour" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="duration_hours">Durasi</Label>
                        <select
                            id="duration_hours"
                            v-model.number="form.duration_hours"
                            :class="selectClass"
                        >
                            <option
                                v-for="d in [1, 2, 3, 4]"
                                :key="d"
                                :value="d"
                            >
                                {{ d }} jam
                            </option>
                        </select>
                        <InputError :message="form.errors.duration_hours" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="customer_name">Nama pelanggan</Label>
                        <CustomerCombobox
                            id="customer_name"
                            v-model:customer-id="form.customer_id"
                            v-model:name="form.customer_name"
                            v-model:phone="form.customer_phone"
                            :disabled="readOnly"
                        />
                        <InputError :message="form.errors.customer_name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="customer_phone">No. HP / WA</Label>
                        <Input
                            id="customer_phone"
                            v-model="form.customer_phone"
                            inputmode="tel"
                            placeholder="08xx (opsional)"
                            :disabled="!!form.customer_id"
                        />
                        <InputError :message="form.errors.customer_phone" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="source">Sumber booking</Label>
                        <select
                            id="source"
                            v-model="form.source"
                            :class="selectClass"
                        >
                            <option
                                v-for="o in options('bookingSource')"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="racket_qty">Raket disewa</Label>
                        <Input
                            id="racket_qty"
                            v-model.number="form.racket_qty"
                            type="number"
                            min="0"
                            max="12"
                        />
                        <InputError :message="form.errors.racket_qty" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="discount_amount">Diskon (opsional)</Label>
                        <MoneyInput
                            id="discount_amount"
                            v-model="form.discount_amount"
                        />
                        <InputError :message="form.errors.discount_amount" />
                    </div>
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="notes">Catatan</Label>
                        <Textarea id="notes" v-model="form.notes" rows="2" />
                    </div>
                </fieldset>

                <PriceQuoteBox
                    v-if="!readOnly"
                    :quote="quote"
                    :error="error"
                    :loading="loading"
                />

                <div v-if="!isEdit" class="grid gap-2 rounded-lg border p-4">
                    <Label for="weeks">Ulangi tiap minggu</Label>
                    <select
                        id="weeks"
                        v-model.number="form.weeks"
                        :class="selectClass"
                    >
                        <option :value="1">Sekali saja</option>
                        <option
                            v-for="weeks in 11"
                            :key="weeks"
                            :value="weeks + 1"
                        >
                            {{ weeks + 1 }} minggu ({{ weeks + 1 }} booking)
                        </option>
                    </select>
                    <InputError :message="form.errors.weeks" />
                    <p
                        v-if="form.weeks > 1"
                        class="text-sm text-muted-foreground"
                    >
                        Termasuk tanggal awal. Tanggal bentrok dilewati dan
                        dilaporkan. Harga dihitung ulang untuk setiap tanggal.
                        Pembayaran awal hanya untuk booking pertama yang
                        berhasil; berikutnya DP Rp 0.
                    </p>
                    <p
                        v-if="form.weeks > 1 && quote?.has_conflict"
                        class="text-sm text-warning-strong"
                    >
                        Tanggal awal bentrok dan akan dilewati. Tanggal minggu
                        berikutnya tetap diperiksa.
                    </p>
                </div>

                <!-- Pembayaran awal (booking baru) -->
                <fieldset
                    v-if="!isEdit"
                    class="grid gap-3 rounded-lg border p-4 sm:grid-cols-2"
                >
                    <legend class="px-1 text-sm font-semibold">
                        Pembayaran
                    </legend>
                    <div class="flex gap-4 sm:col-span-2">
                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="form.payment_mode"
                                type="radio"
                                value="full"
                                class="accent-primary"
                            />
                            Lunas
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="form.payment_mode"
                                type="radio"
                                value="dp"
                                class="accent-primary"
                            />
                            DP / belum lunas
                        </label>
                    </div>
                    <div v-if="form.payment_mode === 'dp'" class="grid gap-1.5">
                        <Label for="payment_amount">Nominal DP</Label>
                        <MoneyInput
                            id="payment_amount"
                            v-model="form.payment_amount"
                            placeholder="0 = belum bayar"
                        />
                        <InputError :message="form.errors.payment_amount" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="payment_method">Metode bayar</Label>
                        <select
                            id="payment_method"
                            v-model="form.payment_method"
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
                </fieldset>

                <!-- Ringkasan bayar (booking lama) -->
                <AttendanceControl
                    v-if="reservation && reservation.status !== 'cancelled'"
                    :key="reservation.id"
                    :reservation-id="reservation.id"
                    :value="reservation.attendance"
                    :can-manage="can.update"
                    :disabled="form.processing"
                />
                <StatusBadge
                    v-else-if="reservation?.attendance"
                    enum-key="attendance"
                    :value="reservation.attendance"
                />
                <div
                    v-if="reservation"
                    class="grid grid-cols-3 gap-2 rounded-lg bg-muted p-3 text-center text-sm"
                >
                    <div>
                        <div class="text-xs text-muted-foreground">Total</div>
                        <b>{{ formatRupiah(reservation.total_amount) }}</b>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Dibayar</div>
                        <b>{{ formatRupiah(reservation.paid_amount) }}</b>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Sisa</div>
                        <b
                            :class="
                                reservation.remaining_amount
                                    ? 'text-warning-strong'
                                    : 'text-success-strong'
                            "
                            >{{ formatRupiah(reservation.remaining_amount) }}</b
                        >
                    </div>
                    <p
                        v-if="reservation.status === 'cancelled'"
                        class="col-span-3 text-left text-destructive"
                    >
                        Dibatalkan: {{ reservation.cancelled_reason }}
                        <template v-if="reservation.forfeited_amount">
                            · hangus
                            {{ formatRupiah(reservation.forfeited_amount) }}
                        </template>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="!readOnly && (isEdit ? can.update : can.create)"
                        type="submit"
                        class="bg-brand-gradient"
                        :disabled="
                            form.processing ||
                            (!!quote?.has_conflict &&
                                (isEdit || form.weeks === 1))
                        "
                    >
                        {{
                            isEdit
                                ? 'Simpan perubahan'
                                : form.weeks > 1
                                  ? 'Simpan booking berulang'
                                  : 'Simpan booking'
                        }}
                    </Button>
                    <template
                        v-if="reservation && reservation.status !== 'cancelled'"
                    >
                        <Button
                            v-if="
                                can.update && reservation.remaining_amount > 0
                            "
                            type="button"
                            variant="outline"
                            @click="emit('pay', reservation)"
                        >
                            <Wallet /> Bayar
                        </Button>
                        <Button
                            v-if="can.cancel"
                            type="button"
                            variant="outline"
                            class="text-destructive"
                            @click="emit('cancel', reservation)"
                        >
                            <Ban /> Batalkan
                        </Button>
                    </template>
                    <Button
                        v-if="reservation && can.delete"
                        type="button"
                        variant="ghost"
                        class="ml-auto text-destructive"
                        @click="emit('delete', reservation)"
                    >
                        <Trash2 /> Hapus
                    </Button>
                </div>
            </form>
        </SheetContent>
    </Sheet>
    <RecurringReservationResultDialog v-model:result="recurringResult" />
</template>
