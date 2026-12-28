<script setup lang="ts">
import ScheduleLiveBadge from './ScheduleLiveBadge.vue';
import ScheduleContact from './ScheduleContact.vue';
import { useForm } from '@inertiajs/vue3';
import { Ban, Sparkles, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CustomerCombobox from '@/components/app/CustomerCombobox.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { useEnums } from '@/composables/useEnums';
import { usePriceQuote } from '@/composables/usePriceQuote';
import type { MembershipQuota } from '@/composables/usePriceQuote';
import { formatHour, formatRupiah } from '@/lib/format';
import { store, update } from '@/routes/reservations';
import { store as storeRecurring } from '@/routes/reservations/recurring';
import RecurringReservationResultDialog from './RecurringReservationResultDialog.vue';
import AttendanceControl from './AttendanceControl.vue';
import MemberPackageField from './MemberPackageField.vue';
import PaymentSummaryPanel from './PaymentSummaryPanel.vue';
import PriceQuoteBox from './PriceQuoteBox.vue';
import type {
    CourtOption,
    CoachingCoachOption,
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
    coachingOptions?: CoachingCoachOption[];
    communityOptions?: { id: number; name: string }[];
}>();

const emit = defineEmits<{
    pay: [reservation: ReservationRow];
    cancel: [reservation: ReservationRow];
    delete: [reservation: ReservationRow];
}>();

const { options } = useEnums();
const isEdit = computed(() => !!props.reservation);
const canConfigureCoaching = computed(
    () =>
        !!props.can.coaching &&
        (props.reservation?.coaching?.booking_managed ?? true),
);
const coachingLocked = computed(
    () => !!props.reservation?.coaching && !canConfigureCoaching.value,
);
const coachChoices = computed(() => {
    const choices = [...(props.coachingOptions ?? [])];
    const current = props.reservation?.coaching;
    if (current?.booking_managed) {
        const i = choices.findIndex((item) => item.id === current.coach_id);
        const item = {
            id: current.coach_id,
            name: current.coach_name,
            rate_per_participant_session: current.participant_rate_snapshot,
        };
        if (i >= 0) choices[i] = item;
        else choices.push(item);
    }
    return choices;
});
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
        community_id: null as number | null,
        customer_id: null as number | null,
        customer_name: '',
        customer_phone: '',
        source: 'whatsapp' as App.Enums.BookingSource,
        racket_qty: 0,
        discount_amount: 0 as number | null,
        notes: '',
        use_member_package: false,
        is_trial: false,
        coaching_enabled: props.preset?.coaching_enabled ?? false,
        coach_id: null as number | null,
        participant_count: 1,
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
                  community_id: r.community_id ?? null,
                  customer_id: r.customer_id,
                  customer_name: r.customer_name,
                  customer_phone: r.customer_phone ?? '',
                  source: r.source,
                  racket_qty: r.racket_qty,
                  discount_amount: r.discount_amount,
                  notes: r.notes ?? '',
                  use_member_package: !!r.use_member_package,
                  is_trial: !!r.is_trial,
                  coaching_enabled: !!r.coaching,
                  coach_id: r.coaching?.coach_id ?? null,
                  participant_count: r.coaching?.participant_count ?? 1,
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

const endHour = computed({
    get: () =>
        (form.start_hour ?? props.openHour) + Number(form.duration_hours),
    set: (value: number) => {
        form.duration_hours = value - (form.start_hour ?? props.openHour);
    },
});
const endHours = computed(() =>
    Array.from(
        {
            length: Math.max(
                0,
                props.closeHour - (form.start_hour ?? props.openHour),
            ),
        },
        (_, i) => (form.start_hour ?? props.openHour) + i + 1,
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
    customer_id: form.customer_id,
    use_member_package:
        form.use_member_package && form.weeks <= 1 && !form.is_trial,
    is_trial: form.is_trial,
    coaching_enabled: canConfigureCoaching.value
        ? form.coaching_enabled
        : undefined,
    coach_id: form.coach_id,
    participant_count: form.participant_count,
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
        coaching_enabled: canConfigureCoaching.value
            ? d.coaching_enabled
            : null,
        coach_id:
            canConfigureCoaching.value && d.coaching_enabled
                ? d.coach_id
                : null,
        participant_count:
            canConfigureCoaching.value && d.coaching_enabled
                ? d.participant_count
                : null,
        discount_amount: d.discount_amount ?? 0,
        use_member_package: d.weeks > 1 ? false : d.use_member_package,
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

// Tetap tampil saat harga dihitung ulang, agar kotaknya tidak berkedip.
const membership = ref<MembershipQuota | null>(null);
watch(quote, (value) => {
    if (value) membership.value = value.membership;
});
watch(open, () => (membership.value = null));
// BR-140: booking trial gratis, tanpa jam paket, diskon, atau DP.
watch(
    () => form.is_trial,
    (trial) => {
        if (!trial) return;
        form.use_member_package = false;
        form.discount_amount = 0;
        form.payment_mode = 'full';
    },
);

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm disabled:opacity-60';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    {{
                        isEdit ? `Booking ${reservation?.code}` : 'Booking Baru'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Harga dihitung otomatis dari tarif di Pengaturan.
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="reservation"
                class="flex flex-wrap items-center gap-2 px-4 pb-3"
            >
                <ScheduleLiveBadge
                    :reservation-id="reservation.id"
                /><ScheduleContact :reservation-id="reservation.id" />
            </div>

            <div v-if="reservation" class="px-4 pb-4">
                <PaymentSummaryPanel
                    :key="reservation.id"
                    :reservation="reservation"
                    :active="open"
                    :can-pay="can.update"
                    @pay="(r) => emit('pay', r)"
                />
            </div>

            <form class="grid gap-4 px-4 pb-6" @submit.prevent="submit">
                <fieldset
                    :disabled="readOnly"
                    class="grid gap-4 sm:grid-cols-2"
                >
                    <div class="grid gap-1.5">
                        <Label for="date">Tanggal</Label>
                        <Input
                            id="date"
                            v-model="form.date"
                            type="date"
                            :disabled="coachingLocked"
                        />
                        <InputError :message="form.errors.date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="court_id">Lapangan</Label>
                        <select
                            id="court_id"
                            :disabled="coachingLocked"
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
                            :disabled="coachingLocked"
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
                        <Label for="end_hour">Jam selesai</Label>
                        <select
                            id="end_hour"
                            v-model.number="endHour"
                            :disabled="coachingLocked"
                            :class="selectClass"
                        >
                            <option v-for="h in endHours" :key="h" :value="h">
                                {{ formatHour(h) }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="duration_hours">Durasi (jam)</Label>
                        <Input
                            id="duration_hours"
                            v-model.number="form.duration_hours"
                            :disabled="coachingLocked"
                            type="number"
                            min="1"
                            :max="closeHour - (form.start_hour ?? openHour)"
                            step="1"
                            required
                        />
                        <p class="text-xs text-muted-foreground">
                            Isi durasi atau pilih jam selesai. Bisa lebih dari 4
                            jam, selama masih dalam jam operasional.
                        </p>
                        <InputError :message="form.errors.duration_hours" />
                    </div>
                    <label class="grid gap-1.5 text-sm">
                        Booking untuk
                        <select
                            v-model="form.community_id"
                            :disabled="readOnly"
                            class="h-9 rounded-md border bg-background px-3"
                        >
                            <option :value="null">Personal</option>
                            <option
                                v-if="
                                    form.community_id &&
                                    !communityOptions?.some(
                                        (item) => item.id === form.community_id,
                                    )
                                "
                                :value="form.community_id"
                            >
                                Komunitas diarsipkan
                            </option>
                            <option
                                v-for="item in communityOptions"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ item.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.community_id" />
                    </label>
                    <div class="grid gap-1.5">
                        <Label for="customer_name">Nama pelanggan</Label>
                        <CustomerCombobox
                            id="customer_name"
                            v-model:customer-id="form.customer_id"
                            v-model:name="form.customer_name"
                            v-model:phone="form.customer_phone"
                            :disabled="readOnly || coachingLocked"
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
                            :disabled="
                                readOnly || coachingLocked || !!form.customer_id
                            "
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
                        <Label for="discount_amount"
                            >Diskon lapangan/raket (opsional)</Label
                        >
                        <MoneyInput
                            id="discount_amount"
                            v-model="form.discount_amount"
                        />
                        <InputError :message="form.errors.discount_amount" />
                    </div>
                    <MemberPackageField
                        v-if="
                            !form.is_trial &&
                            membership &&
                            (membership.member_id || form.use_member_package)
                        "
                        v-model="form.use_member_package"
                        class="sm:col-span-2"
                        :membership="membership"
                        :recurring="form.weeks > 1"
                        :disabled="readOnly"
                        :error="form.errors.use_member_package"
                    />
                    <label
                        class="flex cursor-pointer items-start gap-2.5 rounded-lg border p-3 text-sm sm:col-span-2"
                        :class="
                            form.is_trial ? 'border-primary bg-primary/5' : ''
                        "
                        data-test="booking-trial"
                    >
                        <input
                            v-model="form.is_trial"
                            type="checkbox"
                            class="mt-0.5 size-4"
                            :disabled="readOnly"
                        />
                        <Sparkles
                            class="mt-0.5 size-4 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <span class="grid gap-0.5">
                            <span class="font-medium"
                                >Trial — pemain baru mencoba main</span
                            >
                            <span class="text-xs text-muted-foreground"
                                >Gratis: lapangan, raket, dan coaching Rp 0 dan
                                tidak masuk Keuangan. Setelah selesai main,
                                pelanggan muncul di Follow-up Trial untuk
                                dikirimi pesan WhatsApp.<template
                                    v-if="form.is_trial && !form.customer_phone"
                                >
                                    Isi No. HP / WA agar pesannya bisa
                                    dikirim.</template
                                ></span
                            >
                        </span>
                    </label>
                    <InputError
                        class="sm:col-span-2"
                        :message="form.errors.is_trial"
                    />
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="notes">Catatan</Label>
                        <Textarea id="notes" v-model="form.notes" rows="2" />
                    </div>
                </fieldset>

                <fieldset
                    v-if="canConfigureCoaching"
                    :disabled="readOnly"
                    class="grid gap-3 rounded-lg border p-4 sm:grid-cols-2"
                    data-test="booking-coaching"
                >
                    <legend class="px-1 text-sm font-semibold">Coaching</legend>
                    <div class="flex flex-wrap gap-4 sm:col-span-2">
                        <label class="flex items-center gap-2 text-sm"
                            ><input
                                v-model="form.coaching_enabled"
                                type="radio"
                                :value="false"
                                class="accent-primary"
                            />
                            Tanpa coaching</label
                        >
                        <label class="flex items-center gap-2 text-sm"
                            ><input
                                v-model="form.coaching_enabled"
                                type="radio"
                                :value="true"
                                class="accent-primary"
                            />
                            Dengan coaching</label
                        >
                    </div>
                    <template v-if="form.coaching_enabled">
                        <div class="grid gap-1.5">
                            <Label for="booking_coach">Coach</Label
                            ><select
                                id="booking_coach"
                                v-model="form.coach_id"
                                :class="selectClass"
                            >
                                <option :value="null">Pilih coach</option>
                                <option
                                    v-for="coach in coachChoices"
                                    :key="coach.id"
                                    :value="coach.id"
                                    :disabled="
                                        coach.rate_per_participant_session ===
                                        null
                                    "
                                >
                                    {{ coach.name
                                    }}{{
                                        coach.rate_per_participant_session ===
                                        null
                                            ? ' · tarif belum diatur'
                                            : ` · ${formatRupiah(coach.rate_per_participant_session)} / peserta / sesi`
                                    }}
                                </option></select
                            ><InputError :message="form.errors.coach_id" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="participant_count">Jumlah peserta</Label
                            ><Input
                                id="participant_count"
                                v-model.number="form.participant_count"
                                type="number"
                                min="1"
                                max="65535"
                            /><InputError
                                :message="form.errors.participant_count"
                            />
                        </div>
                        <p class="text-xs text-muted-foreground sm:col-span-2">
                            Tarif per peserta untuk seluruh sesi mengikuti
                            coach. Sewa lapangan/raket dan pembayaran coaching
                            terpisah.
                        </p>
                    </template>
                    <InputError
                        :message="form.errors.coaching_enabled"
                        class="sm:col-span-2"
                    />
                </fieldset>
                <section
                    v-if="reservation?.coaching"
                    class="rounded-lg border bg-muted/20 p-3 text-sm"
                >
                    <p class="mb-1 text-xs font-medium text-muted-foreground">
                        Coaching tersimpan saat ini
                    </p>
                    <b>{{ reservation.coaching.coach_name }}</b> ·
                    {{
                        reservation.coaching.booking_managed
                            ? `${reservation.coaching.participant_count} peserta`
                            : 'Sesi dengan tarif per jam'
                    }}
                    <p>
                        Biaya coaching:
                        {{ formatRupiah(reservation.coaching.amount) }} ·
                        terpisah dari lapangan/raket.
                    </p>
                    <p
                        v-if="coachingLocked"
                        class="mt-1 text-xs text-muted-foreground"
                    >
                        {{
                            reservation.coaching.booking_managed
                                ? 'Perubahan coach, peserta dan jadwal membutuhkan izin kelola Sesi Coach.'
                                : 'Jadwal dan coach sesi ini diubah melalui menu Sesi Coach.'
                        }}
                    </p>
                </section>
                <InputError
                    v-if="!canConfigureCoaching || !form.coaching_enabled"
                    :message="form.errors.coach_id"
                />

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
                        <span v-if="form.coaching_enabled">
                            Coaching dibuat pada setiap tanggal yang berhasil,
                            dengan tagihan terpisah.</span
                        >
                    </p>
                    <p
                        v-if="
                            form.weeks > 1 &&
                            (quote?.has_conflict || quote?.coach_has_conflict)
                        "
                        class="text-sm text-warning-strong"
                    >
                        Tanggal awal bentrok dan akan dilewati. Tanggal minggu
                        berikutnya tetap diperiksa.
                    </p>
                </div>

                <!-- Pembayaran awal (booking baru) -->
                <fieldset
                    v-if="!isEdit && !form.is_trial"
                    class="grid gap-3 rounded-lg border p-4 sm:grid-cols-2"
                >
                    <legend class="px-1 text-sm font-semibold">
                        Pembayaran lapangan/raket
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
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="!readOnly && (isEdit ? can.update : can.create)"
                        type="submit"
                        class="bg-brand-gradient"
                        :disabled="
                            form.processing ||
                            ((!!quote?.has_conflict ||
                                !!quote?.coach_has_conflict) &&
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
                        variant="outline"
                        class="ml-auto text-destructive"
                        @click="emit('delete', reservation)"
                    >
                        <Trash2 /> Hapus
                    </Button>
                </div>
            </form>
        </DialogContent>
    </Dialog>
    <RecurringReservationResultDialog v-model:result="recurringResult" />
</template>
