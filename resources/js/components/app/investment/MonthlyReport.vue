<script setup lang="ts">
import { formatRupiah } from '@/lib/format';
import type { FinanceStatement, MonthlyFinance } from '@/types/investment';

/** Laporan keuangan per bulan (BR-109). */
defineProps<{
    rows: MonthlyFinance[];
    statement: FinanceStatement;
    currentMonth: string;
}>();

const tone = (value: number): string => (value < 0 ? 'text-destructive' : '');
</script>

<template>
    <div class="overflow-x-auto">
        <table class="w-full text-sm whitespace-nowrap">
            <thead class="text-left text-xs text-muted-foreground">
                <tr>
                    <th class="py-2 pr-4">Bulan</th>
                    <th class="px-3 text-right">Pendapatan</th>
                    <th class="px-3 text-right">Pengeluaran</th>
                    <th class="px-3 text-right">Profit</th>
                    <th class="pl-3 text-right">Akumulasi profit</th>
                </tr>
            </thead>
            <tbody class="tabular-nums">
                <tr
                    v-for="row in rows"
                    :key="row.month"
                    class="border-t"
                    :class="
                        row.month === currentMonth
                            ? 'bg-info-soft'
                            : !row.income &&
                              !row.expense &&
                              'text-muted-foreground'
                    "
                >
                    <th scope="row" class="py-2.5 pr-4 text-left font-medium">
                        {{ row.label }}
                        <span
                            v-if="row.month === currentMonth"
                            class="ml-1 text-xs font-semibold text-info"
                            >Berjalan</span
                        >
                    </th>
                    <td class="px-3 text-right">
                        {{ formatRupiah(row.income) }}
                    </td>
                    <td class="px-3 text-right">
                        {{ formatRupiah(row.expense) }}
                    </td>
                    <td
                        class="px-3 text-right font-semibold"
                        :class="tone(row.profit)"
                    >
                        {{ formatRupiah(row.profit) }}
                    </td>
                    <td
                        class="pl-3 text-right"
                        :class="tone(row.cumulative_profit)"
                    >
                        {{ formatRupiah(row.cumulative_profit) }}
                    </td>
                </tr>
            </tbody>
            <tfoot class="tabular-nums">
                <tr class="border-t-2 font-bold">
                    <td class="py-2.5 pr-4">Total</td>
                    <td class="px-3 text-right">
                        {{ formatRupiah(statement.revenue) }}
                    </td>
                    <td class="px-3 text-right">
                        {{ formatRupiah(statement.expenses) }}
                    </td>
                    <td class="px-3 text-right" :class="tone(statement.profit)">
                        {{ formatRupiah(statement.profit) }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</template>
