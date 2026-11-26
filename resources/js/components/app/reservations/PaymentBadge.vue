<script setup lang="ts">
import { computed } from 'vue';
import { useEnums } from '@/composables/useEnums';
import { PAYMENT_LOOK, paymentShortText } from '@/lib/payment-state';
import { cn } from '@/lib/utils';

/**
 * Payment pill. With `amount` it says what is still owed ("Sisa Rp …"),
 * otherwise the state name. The icon differs per state, so "not paid" and
 * "down payment" do not rely on colour alone.
 */
const props = defineProps<{
    booking: {
        payment_state: App.Enums.PaymentState;
        remaining_amount: number;
    };
    amount?: boolean;
    class?: string;
}>();

const { label } = useEnums();

const look = computed(() => PAYMENT_LOOK[props.booking.payment_state]);
const stateName = computed(() =>
    label('paymentState', props.booking.payment_state),
);
const text = computed(() =>
    props.amount ? paymentShortText(props.booking) : stateName.value,
);
const description = computed(() => {
    const short = paymentShortText(props.booking);

    return short === stateName.value ? short : `${stateName.value} · ${short}`;
});
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-bold whitespace-nowrap',
                look.soft,
                props.class,
            )
        "
        :title="description"
        :aria-label="description"
        data-test="payment-badge"
    >
        <component :is="look.icon" class="size-3 shrink-0" aria-hidden="true" />
        {{ text }}
    </span>
</template>
