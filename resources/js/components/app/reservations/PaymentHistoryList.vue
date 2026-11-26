<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { useEnums } from '@/composables/useEnums';
import { formatDateTime, formatRupiah } from '@/lib/format';
import type { PaymentRow } from './types';

defineProps<{
    payments: PaymentRow[];
    loading: boolean;
    failed: boolean;
}>();
const emit = defineEmits<{ retry: [] }>();

const { label } = useEnums();
</script>

<template>
    <p v-if="loading" class="text-sm text-muted-foreground" role="status">
        Memuat riwayat pembayaran…
    </p>
    <div
        v-else-if="failed"
        class="flex flex-wrap items-center gap-2 text-sm text-destructive"
        role="alert"
    >
        Riwayat pembayaran gagal dimuat.
        <Button
            type="button"
            variant="outline"
            size="sm"
            @click="emit('retry')"
        >
            Coba lagi
        </Button>
    </div>
    <p v-else-if="!payments.length" class="text-sm text-muted-foreground">
        Belum ada pembayaran tercatat.
    </p>
    <ul
        v-else
        class="max-h-40 divide-y overflow-y-auto rounded-lg border bg-card text-sm"
        aria-label="Riwayat pembayaran"
    >
        <li
            v-for="payment in payments"
            :key="payment.id"
            class="flex items-start justify-between gap-3 px-3 py-2"
        >
            <span class="min-w-0">
                <span class="block">
                    {{ label('paymentKind', payment.kind) }} ·
                    {{ label('paymentMethod', payment.method) }}
                </span>
                <span class="block text-xs text-muted-foreground">
                    {{ formatDateTime(payment.paid_at) }}
                    <template v-if="payment.received_by">
                        · {{ payment.received_by }}
                    </template>
                </span>
            </span>
            <b
                class="shrink-0 whitespace-nowrap"
                :class="payment.amount < 0 ? 'text-destructive' : ''"
                >{{ formatRupiah(payment.amount) }}</b
            >
        </li>
    </ul>
</template>
