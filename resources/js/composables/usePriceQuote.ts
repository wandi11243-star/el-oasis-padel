import { useDebounceFn } from '@vueuse/core';
import { ref, watch } from 'vue';
import type { WatchSource } from 'vue';
import { quote as quoteRoute } from '@/routes/reservations';

export type QuoteInput = {
    date: string;
    court_id: number | null;
    start_hour: number | null;
    duration_hours: number;
    racket_qty: number;
    discount_amount: number;
    except_id?: number | null;
    coaching_enabled?: boolean;
    coach_id?: number | null;
    participant_count?: number;
    customer_id?: number | null;
    use_member_package?: boolean;
    is_trial?: boolean;
};

/** Paket jam member (BR-141); null bila akun tanpa member.view. */
export type MembershipQuota = {
    member_id: number | null;
    period_id: number | null;
    hours: number;
    used: number;
    remaining: number;
    period_start: string | null;
    period_end: string | null;
    /** Alasan paket tidak bisa dipakai; null = bisa. */
    reason: string | null;
};

export type QuoteResult = App.Data.PriceQuote & {
    has_conflict: boolean;
    coaching_amount: number;
    booking_total_amount: number;
    coach_has_conflict: boolean;
    coaching_label: string | null;
    participant_count: number | null;
    rate_per_participant_session: number | null;
    membership: MembershipQuota | null;
};

/**
 * Preview harga live (BR-07). Harga SELALU dihitung server — frontend tidak
 * menduplikasi rumus (ADR-006). Debounce 300 ms.
 */
export function usePriceQuote(source: WatchSource<QuoteInput>) {
    const quote = ref<QuoteResult | null>(null);
    const error = ref<string | null>(null);
    const loading = ref(false);
    let controller: AbortController | null = null;

    const fetchQuote = useDebounceFn(async (input: QuoteInput) => {
        if (!input.date || !input.court_id || input.start_hour === null) {
            quote.value = null;

            return;
        }

        controller?.abort();
        controller = new AbortController();
        loading.value = true;

        const query: Record<string, string> = {
            date: input.date,
            court_id: String(input.court_id),
            start_hour: String(input.start_hour),
            duration_hours: String(input.duration_hours),
            racket_qty: String(input.racket_qty || 0),
            discount_amount: String(input.discount_amount || 0),
        };

        if (input.except_id) {
            query.except_id = String(input.except_id);
        }
        if (input.customer_id) {
            query.customer_id = String(input.customer_id);
        }
        if (input.use_member_package) {
            query.use_member_package = '1';
        }
        if (input.is_trial) {
            query.is_trial = '1';
        }
        if (input.coaching_enabled !== undefined) {
            query.coaching_enabled = input.coaching_enabled ? '1' : '0';
            if (input.coaching_enabled) {
                if (input.coach_id) query.coach_id = String(input.coach_id);
                query.participant_count = String(input.participant_count ?? 1);
            }
        }

        try {
            const res = await fetch(quoteRoute({ query }).url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            });
            const body = await res.json();

            if (res.ok) {
                quote.value = body as QuoteResult;
                error.value = null;
            } else {
                quote.value = null;
                const errors = (body?.errors ?? {}) as Record<string, string[]>;
                error.value =
                    Object.values(errors)[0]?.[0] ??
                    body?.message ??
                    'Gagal menghitung harga.';
            }
        } catch (e) {
            if ((e as Error).name !== 'AbortError') {
                error.value = 'Gagal menghitung harga.';
            }
        } finally {
            loading.value = false;
        }
    }, 300);

    watch(source, (input) => void fetchQuote(input), {
        immediate: true,
        deep: true,
    });

    return { quote, error, loading };
}
