<script setup lang="ts">
import {
    AtSign,
    CalendarCheck,
    Ellipsis,
    Footprints,
    MessageCircle,
    Smartphone,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import type { Component } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
import { useEnums } from '@/composables/useEnums';
import { formatNumber, formatRupiah } from '@/lib/format';
import type { BookingSourceSummary, CategoryAmount } from '@/types/dashboard';
import { percent, withShares } from './share';

/** Sumber booking dan pendapatan lain: daftar dengan bar proporsi (BR-60). */
const props = defineProps<{
    bookingSources: BookingSourceSummary[];
    otherIncome: CategoryAmount[];
}>();
const { label } = useEnums();

const SOURCE_ICON: Record<App.Enums.BookingSource, Component> = {
    ayo_app: Smartphone,
    whatsapp: MessageCircle,
    walk_in: Footprints,
    instagram: AtSign,
    other: Ellipsis,
};

const sources = computed(() => withShares(props.bookingSources));
const incomes = computed(() => withShares(props.otherIncome));
</script>

<template>
    <div class="grid gap-4 xl:grid-cols-2">
        <section
            class="min-w-0 space-y-3 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
            data-test="booking-sources"
        >
            <SectionHeading
                title="Sumber booking"
                :icon="CalendarCheck"
                description="Total tagihan reservasi non-batal pada periode ini."
            />
            <EmptyState
                v-if="!sources.length"
                :icon="CalendarCheck"
                title="Belum ada booking pada periode ini"
            />
            <ul v-else class="grid gap-3">
                <li
                    v-for="row in sources"
                    :key="row.source"
                    class="flex items-center gap-3 text-sm"
                >
                    <span
                        class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"
                    >
                        <component
                            :is="SOURCE_ICON[row.source]"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap justify-between gap-x-3">
                            <span>
                                <b>{{ label('bookingSource', row.source) }}</b>
                                <span class="text-muted-foreground">
                                    ·
                                    {{ formatNumber(row.count) }} booking</span
                                >
                            </span>
                            <b class="tabular-nums">{{
                                formatRupiah(row.amount)
                            }}</b>
                        </p>
                        <div
                            class="mt-1 h-1.5 overflow-hidden rounded-full bg-muted"
                            :title="percent(row.share)"
                            aria-hidden="true"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{ width: `${row.share}%` }"
                            />
                        </div>
                    </div>
                </li>
            </ul>
        </section>
        <section
            class="min-w-0 space-y-3 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
            <SectionHeading
                title="Pendapatan lain per kategori"
                :icon="Wallet"
                tone="success"
                description="Di luar sewa lapangan dan raket."
            />
            <EmptyState
                v-if="!incomes.length"
                :icon="Wallet"
                title="Belum ada pendapatan lain pada periode ini"
            />
            <ul v-else class="grid gap-3">
                <li
                    v-for="row in incomes"
                    :key="row.category_id"
                    class="text-sm"
                >
                    <p class="flex flex-wrap justify-between gap-x-3">
                        <b class="min-w-0 break-words">{{ row.name }}</b>
                        <b class="tabular-nums">{{
                            formatRupiah(row.amount)
                        }}</b>
                    </p>
                    <div
                        class="mt-1 h-1.5 overflow-hidden rounded-full bg-muted"
                        :title="percent(row.share)"
                        aria-hidden="true"
                    >
                        <div
                            class="h-full rounded-full bg-success"
                            :style="{ width: `${row.share}%` }"
                        />
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
