<script setup lang="ts">
import { useEnums } from '@/composables/useEnums';
import { formatNumber, formatRupiah } from '@/lib/format';
import type { BookingSourceSummary, CategoryAmount } from '@/types/dashboard';

defineProps<{
    bookingSources: BookingSourceSummary[];
    otherIncome: CategoryAmount[];
}>();
const { label } = useEnums();
</script>

<template>
    <div class="grid gap-4 xl:grid-cols-2">
        <section class="rounded-xl bg-card p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-brand-dark">
                Sumber Booking
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs text-muted-foreground">
                        <tr>
                            <th class="py-2">Sumber</th>
                            <th class="text-right">Booking</th>
                            <th class="text-right">Nilai booking</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in bookingSources"
                            :key="row.source"
                            class="border-t"
                        >
                            <td class="py-3">
                                {{ label('bookingSource', row.source) }}
                            </td>
                            <td class="text-right">
                                {{ formatNumber(row.count) }}
                            </td>
                            <td class="text-right font-semibold">
                                {{ formatRupiah(row.amount) }}
                            </td>
                        </tr>
                        <tr v-if="!bookingSources.length">
                            <td
                                colspan="3"
                                class="py-6 text-center text-muted-foreground"
                            >
                                Belum ada booking pada periode ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs text-muted-foreground">
                Nilai booking adalah total tagihan reservasi non-batal pada
                periode ini.
            </p>
        </section>
        <section class="rounded-xl bg-card p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-brand-dark">
                Pendapatan Lain per Kategori
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs text-muted-foreground">
                        <tr>
                            <th class="py-2">Kategori</th>
                            <th class="text-right">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in otherIncome"
                            :key="row.category_id"
                            class="border-t"
                        >
                            <td class="py-3">{{ row.name }}</td>
                            <td class="text-right font-semibold">
                                {{ formatRupiah(row.amount) }}
                            </td>
                        </tr>
                        <tr v-if="!otherIncome.length">
                            <td
                                colspan="2"
                                class="py-6 text-center text-muted-foreground"
                            >
                                Belum ada pendapatan lain pada periode ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
