import { ref, watch } from 'vue';
import type { WatchSource } from 'vue';
import { quote as quoteRoute } from '@/routes/coach-sessions';

export function useCoachSessionQuote(
    source: WatchSource<{
        coach_id: number | null;
        duration_minutes: number;
        except_id: number | null;
    }>,
) {
    const quote = ref<{ pay: number; fee: number; margin: number } | null>(
        null,
    );
    const error = ref<string | null>(null);
    watch(
        source,
        async (input, _, onCleanup) => {
            const controller = new AbortController();
            onCleanup(() => controller.abort());
            quote.value = null;
            error.value = null;
            if (!input.coach_id) {
                quote.value = null;
                return;
            }
            try {
                const query: Record<string, number> = {
                    coach_id: input.coach_id,
                    duration_minutes: input.duration_minutes,
                };
                if (input.except_id) query.except_id = input.except_id;
                const response = await fetch(quoteRoute({ query }).url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: controller.signal,
                });
                const body = await response.json();
                if (controller.signal.aborted) return;
                if (response.ok) {
                    quote.value = body;
                    error.value = null;
                } else {
                    quote.value = null;
                    error.value = body.message ?? 'Harga sesi belum tersedia.';
                }
            } catch (e) {
                if ((e as Error).name !== 'AbortError') {
                    quote.value = null;
                    error.value = 'Gagal memuat harga sesi.';
                }
            }
        },
        { immediate: true, deep: true },
    );
    return { quote, error };
}
