<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Wallet } from '@lucide/vue';
import EmptyState from '@/components/app/EmptyState.vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatRupiah } from '@/lib/format';
import { DUES_LOOK, duesText } from '@/lib/member-status';
import { index as members } from '@/routes/members';
import type { ProfileDuesData } from './directory';

/** Riwayat iuran satu orang; mengubahnya tetap di halaman Iuran personal. */
defineProps<{ dues: ProfileDuesData }>();
</script>

<template>
    <section class="grid gap-3 rounded-xl bg-card p-4 shadow-sm md:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <IconBadge
                :icon="DUES_LOOK[dues.state].icon"
                :tone="DUES_LOOK[dues.state].tone"
                >{{ duesText(dues) }}</IconBadge
            >
            <Button as-child variant="outline" size="sm">
                <Link :href="members().url"
                    ><Wallet /> Buka iuran personal</Link
                >
            </Button>
        </div>
        <EmptyState
            v-if="!dues.periods.length"
            :icon="Wallet"
            title="Belum ada riwayat iuran"
        />
        <ul v-else class="divide-y rounded-lg border">
            <li
                v-for="period in dues.periods"
                :key="period.id"
                class="flex flex-wrap items-center justify-between gap-2 p-3 text-sm"
            >
                <div>
                    <p class="font-semibold">
                        {{ formatDate(period.period_start) }} –
                        {{ formatDate(period.period_end) }}
                    </p>
                    <p class="text-muted-foreground">
                        {{
                            period.kind === 'registration'
                                ? 'Pendaftaran'
                                : 'Perpanjangan'
                        }}
                    </p>
                </div>
                <div class="text-right">
                    <p class="font-bold tabular-nums">
                        {{ formatRupiah(period.amount) }}
                    </p>
                    <p
                        :class="
                            period.is_paid
                                ? 'text-success-strong'
                                : 'text-warning-strong'
                        "
                    >
                        {{ period.is_paid ? 'Dibayar' : 'Belum dibayar' }}
                    </p>
                </div>
            </li>
        </ul>
    </section>
</template>
