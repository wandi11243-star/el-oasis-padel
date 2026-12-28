<script setup lang="ts">
import { IdCard } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import type { MembershipQuota } from '@/composables/usePriceQuote';
import { formatDate } from '@/lib/format';

/** Pilihan memakai jam paket member (dibayar di muka) pada satu booking (BR-141). */
const model = defineModel<boolean>({ default: false });
const props = defineProps<{
    membership: MembershipQuota;
    recurring: boolean;
    disabled?: boolean;
    error?: string;
}>();

// Booking yang sudah memakai paket tetap boleh disimpan walau sisanya kini kurang.
const blocked = computed(
    () => props.recurring || (!model.value && props.membership.reason !== null),
);
const note = computed(() => {
    const m = props.membership;

    if (props.recurring) {
        return 'Jam paket dipilih per booking, tidak untuk booking berulang.';
    }
    if (m.reason) return m.reason;

    return `Sisa ${m.remaining} dari ${m.hours} jam (berlaku ${formatDate(m.period_start)} – ${formatDate(m.period_end)}). Sewa lapangan sudah dibayar lewat paket; raket dan coach tetap dibayar.`;
});
</script>

<template>
    <div
        class="grid gap-1.5 rounded-lg border p-3"
        :class="model ? 'border-primary bg-primary/5' : ''"
        data-test="member-package"
    >
        <label
            class="flex items-start gap-2.5 text-sm font-medium"
            :class="
                blocked || disabled
                    ? 'cursor-not-allowed opacity-70'
                    : 'cursor-pointer'
            "
        >
            <input
                v-model="model"
                type="checkbox"
                class="mt-0.5 size-4"
                :disabled="disabled || blocked"
            />
            <IdCard
                class="mt-0.5 size-4 shrink-0 text-primary"
                aria-hidden="true"
            />
            Pakai jam paket member
        </label>
        <p class="pl-6.5 text-xs text-muted-foreground">{{ note }}</p>
        <InputError :message="error" />
    </div>
</template>
