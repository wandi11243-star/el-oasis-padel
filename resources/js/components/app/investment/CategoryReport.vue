<script setup lang="ts">
import { formatRupiah } from '@/lib/format';
import type { CategoryShare } from '@/types/investment';

/** Laporan pendapatan atau pengeluaran per kategori + porsinya. */
defineProps<{
    title: string;
    rows: CategoryShare[];
    total: number;
    totalLabel: string;
    emptyText: string;
}>();
</script>

<template>
    <section class="rounded-xl bg-card p-5 shadow-sm">
        <h2
            class="mb-3 text-[13px] font-bold tracking-wide text-brand-dark uppercase dark:text-foreground"
        >
            {{ title }}
        </h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="py-2">Kategori</th>
                        <th class="px-3 text-right">Porsi</th>
                        <th class="text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in rows"
                        :key="row.category_id"
                        class="border-t"
                    >
                        <td class="py-2.5">
                            {{ row.name }}
                            <div
                                class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-muted"
                                aria-hidden="true"
                            >
                                <div
                                    class="h-full rounded-full bg-info"
                                    :style="{
                                        width: `${Math.min(100, Math.max(0, row.share))}%`,
                                    }"
                                />
                            </div>
                        </td>
                        <td
                            class="px-3 text-right text-muted-foreground tabular-nums"
                        >
                            {{ row.share.toLocaleString('id-ID') }}%
                        </td>
                        <td
                            class="text-right font-semibold whitespace-nowrap tabular-nums"
                        >
                            {{ formatRupiah(row.amount) }}
                        </td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td
                            colspan="3"
                            class="py-6 text-center text-muted-foreground"
                        >
                            {{ emptyText }}
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 font-bold">
                        <td class="py-2.5" colspan="2">{{ totalLabel }}</td>
                        <td class="text-right whitespace-nowrap tabular-nums">
                            {{ formatRupiah(total) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</template>
