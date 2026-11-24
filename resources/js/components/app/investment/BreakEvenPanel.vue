<script setup lang="ts">
import { formatDate, formatNumber, formatRupiah } from '@/lib/format';

defineProps<{ data: App.Data.BreakEvenSummary }>();
const percentageFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 2,
});
const formatPercentage = (value: number | null): string =>
    value === null ? '—' : `${percentageFormatter.format(value)}%`;
</script>

<template>
    <section
        class="rounded-2xl bg-brand-dark-gradient p-5 text-white shadow-sm md:p-6"
        data-test="break-even-panel"
    >
        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2
                    class="text-sm font-bold tracking-wide text-[#9ff0c6] uppercase"
                >
                    BEP & ROI Investasi
                </h2>
                <p class="mt-1 text-xs text-white/70">
                    Akumulasi seluruh transaksi · tidak mengikuti filter bulan
                    laporan di bawah.
                </p>
            </div>
            <span
                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-sm font-semibold"
                >{{ data.estimate_label }}</span
            >
        </div>
        <dl class="grid grid-cols-2 gap-5 md:grid-cols-3 2xl:grid-cols-6">
            <div>
                <dt class="text-xs text-white/70">Investasi awal</dt>
                <dd class="mt-1 text-lg font-extrabold">
                    {{ formatRupiah(data.investment_amount) }}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-white/70">Akumulasi profit</dt>
                <dd
                    class="mt-1 text-lg font-extrabold"
                    :class="
                        data.accumulated_profit < 0
                            ? 'text-[#ffb4a9]'
                            : 'text-[#9ff0c6]'
                    "
                >
                    {{ formatRupiah(data.accumulated_profit) }}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-white/70">Rata-rata profit/bulan</dt>
                <dd class="mt-1 text-lg font-extrabold">
                    {{ formatRupiah(data.average_monthly_profit) }}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-white/70">Sisa menuju BEP</dt>
                <dd class="mt-1 text-lg font-extrabold">
                    {{
                        data.remaining_amount === null
                            ? '—'
                            : formatRupiah(data.remaining_amount)
                    }}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-white/70">ROI tahunan</dt>
                <dd class="mt-1 text-lg font-extrabold">
                    {{ formatPercentage(data.annual_roi_percentage) }}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-white/70">Lama beroperasi</dt>
                <dd class="mt-1 text-lg font-extrabold">
                    {{ formatNumber(data.operating_months) }} bulan
                </dd>
            </div>
        </dl>
        <div v-if="data.progress_bar_percentage !== null" class="mt-6">
            <div class="mb-2 flex items-center justify-between gap-2 text-xs">
                <span>Progres pengembalian investasi</span
                ><b>{{ formatPercentage(data.progress_percentage) }}</b>
            </div>
            <div
                class="h-4 overflow-hidden rounded-full bg-white/15"
                role="progressbar"
                aria-label="Progres pengembalian investasi"
                :aria-valuenow="data.progress_bar_percentage"
                :aria-valuemin="0"
                :aria-valuemax="100"
                :aria-valuetext="formatPercentage(data.progress_percentage)"
            >
                <div
                    class="h-full rounded-full bg-brand-gradient transition-[width] duration-500"
                    :style="{ width: `${data.progress_bar_percentage}%` }"
                />
            </div>
        </div>
        <p class="mt-4 text-xs text-white/65">
            Mulai operasi: {{ formatDate(data.operation_start_date) }}. Estimasi
            berdasarkan rata-rata profit sejak mulai operasi.
        </p>
    </section>
</template>
