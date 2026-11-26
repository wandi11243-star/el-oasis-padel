import { ref, watch } from 'vue';
import type { PaymentRow } from '@/components/app/reservations/types';
import { index as paymentsIndex } from '@/routes/reservations/payments';

/**
 * Payment history of one booking. `source` returns the booking id, or null
 * while nothing is shown. A slower answer for an earlier booking is dropped,
 * so one customer's payments never appear under another's name.
 */
export function usePaymentHistory(source: () => number | null) {
    const payments = ref<PaymentRow[]>([]);
    const loading = ref(false);
    const failed = ref(false);
    let latest = 0;

    async function load(): Promise<void> {
        const id = source();
        const request = ++latest;
        payments.value = [];
        failed.value = false;
        loading.value = id !== null;

        if (id === null) {
            return;
        }

        try {
            const response = await fetch(paymentsIndex(id).url, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const rows = (await response.json()) as PaymentRow[];

            if (request === latest) payments.value = rows;
        } catch {
            if (request === latest) failed.value = true;
        } finally {
            if (request === latest) loading.value = false;
        }
    }

    watch(source, load, { immediate: true });

    return { payments, loading, failed, reload: load };
}
