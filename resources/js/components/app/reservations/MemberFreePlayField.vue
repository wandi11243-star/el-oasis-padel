<script setup lang="ts">
import { IdCard } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import type { MembershipQuota } from '@/composables/usePriceQuote';
import { formatDate } from '@/lib/format';

/** Pilihan memakai jatah main gratis membership pada satu booking (BR-125). */
const model = defineModel<boolean>({ default: false });
const props = defineProps<{
    membership: MembershipQuota;
    recurring: boolean;
    disabled?: boolean;
    error?: string;
}>();

// Booking yang sudah memakai jatah tetap boleh disimpan walau jatahnya kini penuh.
const blocked = computed(
    () => props.recurring || (!model.value && props.membership.reason !== null),
);
const note = computed(() => {
    const m = props.membership;

    if (props.recurring) {
        return 'Main gratis dipilih per booking, tidak untuk booking berulang.';
    }
    if (m.reason) return m.reason;

    return `Sisa ${m.remaining} dari ${m.quota} kali bulan ini (${formatDate(m.cycle_start)} – ${formatDate(m.cycle_end)}). Sewa lapangan gratis; raket dan coach tetap dibayar.`;
});
</script>

<template>
    <div
        class="grid gap-1.5 rounded-lg border p-3"
        :class="model ? 'border-primary bg-primary/5' : ''"
        data-test="member-free-play"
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
            Pakai jatah main gratis membership
        </label>
        <p class="pl-6.5 text-xs text-muted-foreground">{{ note }}</p>
        <InputError :message="error" />
    </div>
</template>
