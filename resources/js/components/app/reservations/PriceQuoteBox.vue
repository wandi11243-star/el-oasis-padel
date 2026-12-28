<script setup lang="ts">
import { LoaderCircle, TriangleAlert } from '@lucide/vue';
import { formatRupiah } from '@/lib/format';
import type { QuoteResult } from '@/composables/usePriceQuote';

/** Kotak preview harga (pola `.pricepreview` prototype) + peringatan bentrok. */
defineProps<{
    quote: QuoteResult | null;
    error: string | null;
    loading: boolean;
}>();
</script>

<template>
    <div class="grid gap-2">
        <div
            class="rounded-lg border-[1.5px] border-dashed border-success bg-success-soft px-4 py-2.5 text-sm text-brand-deep dark:text-success-strong"
            data-test="price-preview"
        >
            <span v-if="loading && !quote" class="flex items-center gap-2">
                <LoaderCircle class="size-4 animate-spin" /> Menghitung harga…
            </span>
            <span v-else-if="error" class="text-destructive">{{ error }}</span>
            <span v-else-if="quote?.trial" data-test="price-trial">
                Trial · slot {{ quote.slot_name }} →
                <b class="text-base">Gratis</b>, tidak masuk Keuangan
            </span>
            <span v-else-if="quote">
                {{ quote.is_weekend ? 'Weekend' : 'Weekday' }} · slot
                {{ quote.slot_name }} → Sewa lapangan
                <b>{{
                    quote.member_package
                        ? 'dari jam paket member'
                        : formatRupiah(quote.court_amount)
                }}</b>
                <template v-if="quote.promo_amount">
                    − {{ quote.promo_label ?? 'promo' }}
                    <b>{{ formatRupiah(quote.promo_amount) }}</b>
                </template>
                <template v-if="quote.racket_amount">
                    + raket <b>{{ formatRupiah(quote.racket_amount) }}</b>
                </template>
                <template v-if="quote.discount_amount">
                    − diskon <b>{{ formatRupiah(quote.discount_amount) }}</b>
                </template>
                =
                <b class="text-base">{{ formatRupiah(quote.total_amount) }}</b>
            </span>
            <span v-else class="text-muted-foreground"
                >— pilih tanggal, lapangan & jam</span
            >
        </div>
        <div
            v-if="quote?.coaching_label"
            class="rounded-lg border bg-card p-3 text-sm"
            data-test="coaching-price-preview"
        >
            <p class="font-semibold">Coaching · {{ quote.coaching_label }}</p>
            <p
                v-if="quote.rate_per_participant_session !== null"
                class="text-muted-foreground"
            >
                {{ quote.participant_count }} peserta ·
                {{ formatRupiah(quote.rate_per_participant_session) }} per
                peserta per sesi
            </p>
            <p>
                Biaya coaching: <b>{{ formatRupiah(quote.coaching_amount) }}</b>
            </p>
            <p class="mt-1 border-t pt-1 font-semibold">
                Total lapangan/raket + coaching:
                {{ formatRupiah(quote.booking_total_amount) }}
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
                Pembayaran lapangan/raket dan coaching terpisah. Lunas/DP di
                bawah hanya untuk lapangan/raket.
            </p>
        </div>
        <div
            v-if="quote?.coach_has_conflict"
            role="alert"
            class="rounded-lg border border-destructive bg-danger-soft p-3 text-sm text-destructive"
        >
            Coach sudah memiliki sesi pada jadwal ini.
        </div>
        <div
            v-if="quote?.has_conflict"
            class="flex items-center gap-2 rounded-lg border-[1.5px] border-destructive bg-danger-soft px-4 py-2 text-sm font-semibold text-destructive"
            role="alert"
        >
            <TriangleAlert class="size-4" /> Jadwal bentrok dengan booking lain.
        </div>
    </div>
</template>
