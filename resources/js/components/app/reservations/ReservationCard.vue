<script setup lang="ts">
import {
    CalendarDays,
    ChevronRight,
    GraduationCap,
    MapPin,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useEnums } from '@/composables/useEnums';
import { formatDate, formatRupiah } from '@/lib/format';
import { PAYMENT_LOOK } from '@/lib/payment-state';
import { isAreaClick } from '@/lib/row-click';
import { hourRange } from './floor-state';
import PaymentBadge from './PaymentBadge.vue';
import ReservationRowMenu from './ReservationRowMenu.vue';
import type { ReservationAbilities, ReservationRow } from './types';
import TrialBadge from './TrialBadge.vue';

/** Satu booking sebagai kartu (layar sempit); klik areanya membuka detail. */
const props = defineProps<{
    reservation: ReservationRow;
    can: ReservationAbilities;
    busy: boolean;
}>();
const emit = defineEmits<{
    open: [reservation: ReservationRow];
    pay: [reservation: ReservationRow];
    cancel: [reservation: ReservationRow];
    delete: [reservation: ReservationRow];
    attendance: [id: number, value: App.Enums.Attendance | null];
}>();

const { label } = useEnums();
const canCollect = computed(
    () =>
        props.can.update &&
        props.reservation.status !== 'cancelled' &&
        props.reservation.remaining_amount > 0,
);

function openFromCard(event: MouseEvent): void {
    if (isAreaClick(event)) emit('open', props.reservation);
}
</script>

<template>
    <article
        class="flex h-full cursor-pointer flex-col gap-3 rounded-xl border border-l-4 bg-card p-3 shadow-sm transition hover:shadow-md"
        :class="PAYMENT_LOOK[reservation.payment_state].border"
        data-test="reservation-card"
        @click="openFromCard"
    >
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <h3 class="font-bold break-words">
                    {{ reservation.customer_name }}
                    <TrialBadge
                        v-if="reservation.is_trial"
                        class="ml-1 align-middle"
                    />
                </h3>
                <p class="font-mono text-xs text-muted-foreground">
                    {{ reservation.code }}
                </p>
                <p
                    v-if="reservation.customer_phone"
                    class="text-xs text-muted-foreground"
                >
                    {{ reservation.customer_phone }}
                </p>
            </div>
            <ReservationRowMenu
                :reservation="reservation"
                :can="can"
                :busy="busy"
                @open="emit('open', $event)"
                @pay="emit('pay', $event)"
                @cancel="emit('cancel', $event)"
                @delete="emit('delete', $event)"
                @attendance="(id, value) => emit('attendance', id, value)"
            />
        </div>

        <ul class="grid gap-1 text-sm">
            <li class="flex items-start gap-2">
                <CalendarDays
                    class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                {{ formatDate(reservation.date) }} ·
                {{
                    hourRange(
                        reservation.start_hour,
                        reservation.start_hour + reservation.duration_hours,
                    )
                }}
            </li>
            <li class="flex items-start gap-2">
                <MapPin
                    class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                {{ reservation.court_name }} ·
                {{ label('bookingSource', reservation.source)
                }}<template v-if="reservation.racket_qty">
                    · {{ reservation.racket_qty }} raket</template
                >
            </li>
            <li v-if="reservation.coaching" class="flex items-start gap-2">
                <GraduationCap
                    class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                {{ reservation.coaching.coach_name
                }}<template v-if="reservation.coaching.booking_managed">
                    ·
                    {{ reservation.coaching.participant_count }}
                    peserta</template
                >
            </li>
        </ul>

        <div class="flex flex-wrap items-end justify-between gap-2">
            <div class="flex flex-wrap gap-1.5">
                <PaymentBadge :booking="reservation" amount />
                <StatusBadge
                    v-if="reservation.attendance"
                    enum-key="attendance"
                    :value="reservation.attendance"
                />
            </div>
            <p class="text-sm">
                <span class="text-muted-foreground">Total </span>
                <b class="tabular-nums">{{
                    formatRupiah(reservation.total_amount)
                }}</b>
            </p>
        </div>

        <div class="mt-auto flex flex-wrap gap-2 border-t pt-3">
            <Button
                v-if="canCollect"
                type="button"
                size="sm"
                class="min-h-10 flex-1 bg-brand-gradient"
                @click="emit('pay', reservation)"
                ><Wallet /> Terima pembayaran</Button
            >
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="min-h-10 flex-1"
                :aria-label="`Lihat booking ${reservation.code}`"
                @click="emit('open', reservation)"
                >Lihat detail <ChevronRight
            /></Button>
        </div>
    </article>
</template>
