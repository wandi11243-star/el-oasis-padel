<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarCheck,
    ChevronRight,
    Clock,
    Crown,
    IdCard,
    Medal,
    Trophy,
} from '@lucide/vue';
import { computed } from 'vue';
import { getInitials } from '@/composables/useInitials';
import { formatDuration } from '@/lib/format';
import { show } from '@/routes/customers';
import type { TopPlayer } from '@/types/customer-activity';

/** Peringkat pelanggan paling sering datang (BR-110). */
const props = defineProps<{ rows: TopPlayer[]; rangeLabel?: string }>();

const leader = computed(() => Math.max(1, props.rows[0]?.visits ?? 1));

// Emas, perak, perunggu; peringkat 4+ netral. Warna disertai ikon dan angka.
const rankStyle = [
    {
        icon: Crown,
        badge: 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
        card: 'border-amber-300 bg-amber-50/60 dark:border-amber-500/40 dark:bg-amber-500/5',
        bar: 'bg-amber-500',
        label: 'Peringkat 1',
    },
    {
        icon: Medal,
        badge: 'bg-slate-200 text-slate-700 dark:bg-slate-500/25 dark:text-slate-200',
        card: '',
        bar: 'bg-slate-400',
        label: 'Peringkat 2',
    },
    {
        icon: Medal,
        badge: 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300',
        card: '',
        bar: 'bg-orange-400',
        label: 'Peringkat 3',
    },
];
const fallback = {
    icon: null,
    badge: 'bg-muted text-muted-foreground',
    card: '',
    bar: 'bg-primary/60',
};

const style = (index: number) => rankStyle[index] ?? fallback;
</script>

<template>
    <section v-if="rows.length" class="rounded-xl bg-card p-4 shadow-sm md:p-5">
        <header class="mb-4 flex items-center gap-3">
            <span
                class="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary"
                ><Trophy class="size-5"
            /></span>
            <div>
                <h2
                    class="text-[13px] font-bold tracking-wide text-brand-dark uppercase dark:text-foreground"
                >
                    Paling sering main
                </h2>
                <p class="text-xs text-muted-foreground">
                    {{ rangeLabel ?? 'Sepanjang waktu' }} · urut jumlah datang
                </p>
            </div>
        </header>

        <ol class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <li
                v-for="(row, i) in rows"
                :key="row.id"
                class="group relative flex flex-col gap-3 rounded-xl border p-4 transition focus-within:ring-2 focus-within:ring-ring hover:border-primary hover:shadow-md"
                :class="style(i).card"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-bold"
                        :class="style(i).badge"
                        aria-hidden="true"
                        >{{ getInitials(row.name) }}</span
                    >
                    <div class="min-w-0 flex-1">
                        <Link
                            :href="show(row.id).url"
                            class="line-clamp-2 font-bold break-words outline-none after:absolute after:inset-0"
                            :title="row.name"
                            >{{ row.name }}</Link
                        >
                        <span
                            v-if="row.is_member"
                            class="mt-0.5 inline-flex items-center gap-1 rounded-full bg-success-soft px-2 py-0.5 text-[11px] font-bold text-success-strong"
                            ><IdCard class="size-3" /> Member</span
                        >
                    </div>
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-extrabold"
                        :class="style(i).badge"
                        :title="`Peringkat ${i + 1}`"
                    >
                        <component
                            :is="style(i).icon"
                            v-if="style(i).icon"
                            class="size-4"
                        />
                        <template v-else>{{ i + 1 }}</template>
                        <span class="sr-only">Peringkat {{ i + 1 }}</span>
                    </span>
                </div>

                <dl class="grid gap-1.5 text-sm">
                    <div class="flex items-center gap-2">
                        <CalendarCheck
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                        <dt class="sr-only">Jumlah datang</dt>
                        <dd>
                            <b class="text-base tabular-nums">{{
                                row.visits
                            }}</b>
                            <span class="text-muted-foreground">
                                kali datang</span
                            >
                        </dd>
                    </div>
                    <div class="flex items-center gap-2">
                        <Clock class="size-4 shrink-0 text-muted-foreground" />
                        <dt class="sr-only">Total lama main</dt>
                        <dd>
                            <b class="tabular-nums">{{
                                formatDuration(row.play_minutes)
                            }}</b>
                            <span class="text-muted-foreground"> main</span>
                        </dd>
                    </div>
                </dl>

                <div
                    class="h-1.5 overflow-hidden rounded-full bg-muted"
                    aria-hidden="true"
                >
                    <div
                        class="h-full rounded-full"
                        :class="style(i).bar"
                        :style="{ width: `${(row.visits / leader) * 100}%` }"
                    />
                </div>

                <span
                    class="mt-auto inline-flex h-8 items-center justify-center gap-1 rounded-md border bg-background text-sm font-medium group-hover:bg-accent"
                    aria-hidden="true"
                    >Lihat profil <ChevronRight class="size-4"
                /></span>
            </li>
        </ol>
    </section>
</template>
