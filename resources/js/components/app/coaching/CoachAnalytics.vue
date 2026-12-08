<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarCheck,
    ChevronDown,
    ChevronRight,
    Clock,
    GraduationCap,
    IdCard,
    PhoneCall,
    Users,
} from '@lucide/vue';
import { reactive } from 'vue';
import KpiCard from '@/components/app/KpiCard.vue';
import { usePermission } from '@/composables/usePermission';
import { formatDate, formatDuration, formatNumber } from '@/lib/format';
import { show } from '@/routes/customers';
import type { CoachAnalytics } from '@/types/coach-analytics';

/** Analitik coach (BR-136): panggilan, jam coaching, customer & member. */
const props = defineProps<{
    data: CoachAnalytics;
    scope: 'month' | 'all';
    periodLabel: string;
}>();
defineEmits<{ 'update:scope': [value: 'month' | 'all'] }>();

const { can } = usePermission();
const open = reactive<Record<number, boolean>>({});
const toggle = (id: number): void => {
    open[id] = !open[id];
};

const topMinutes = (): number =>
    Math.max(1, ...props.data.coaches.map((coach) => coach.minutes));
const heading =
    'text-[13px] font-bold tracking-wide text-brand-dark uppercase dark:text-foreground';
</script>

<template>
    <section
        class="rounded-xl bg-card p-4 shadow-sm md:p-5"
        data-test="coach-analytics"
    >
        <header class="mb-4 flex flex-wrap items-center gap-3">
            <span
                class="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary"
                ><GraduationCap class="size-5"
            /></span>
            <div class="min-w-0 flex-1">
                <h2 :class="heading">Analitik Coach</h2>
                <p class="text-xs text-muted-foreground">
                    {{ periodLabel }} · panggilan dan jam dihitung dari sesi
                    yang tidak batal
                </p>
            </div>
            <div
                class="flex rounded-full bg-muted p-1"
                role="tablist"
                aria-label="Rentang analitik"
            >
                <button
                    v-for="option in [
                        { value: 'month', label: 'Bulan dipilih' },
                        { value: 'all', label: 'Semua waktu' },
                    ] as const"
                    :key="option.value"
                    type="button"
                    role="tab"
                    :aria-selected="scope === option.value"
                    class="rounded-full px-4 py-1.5 text-sm font-semibold transition"
                    :class="
                        scope === option.value
                            ? 'bg-brand-gradient text-white'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="$emit('update:scope', option.value)"
                >
                    {{ option.label }}
                </button>
            </div>
        </header>

        <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <KpiCard
                label="Total panggilan coach"
                :value="`${formatNumber(data.totals.calls)} kali`"
                :sub="`${formatNumber(data.totals.completed)} selesai · ${formatNumber(data.totals.scheduled)} terjadwal · ${formatNumber(data.totals.cancelled)} batal`"
            />
            <KpiCard
                label="Total jam coaching"
                :value="formatDuration(data.totals.minutes)"
                :sub="`Rata-rata ${formatDuration(data.totals.average_minutes)} per sesi`"
            />
            <KpiCard
                label="Customer dicoach"
                :value="formatNumber(data.totals.customers)"
                :sub="`${formatNumber(data.totals.members)} di antaranya member aktif`"
            />
            <KpiCard
                label="Total peserta"
                :value="formatNumber(data.totals.participants)"
                sub="Booking per peserta dihitung per orang"
            />
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="py-2 pr-3">Coach</th>
                        <th class="px-3 text-right">
                            <PhoneCall class="mr-1 inline size-3.5" />Panggilan
                        </th>
                        <th class="px-3">
                            <Clock class="mr-1 inline size-3.5" />Jam coaching
                        </th>
                        <th class="px-3 text-right whitespace-nowrap">
                            <CalendarCheck
                                class="mr-1 inline size-3.5"
                            />Selesai / jadwal / batal
                        </th>
                        <th class="px-3 text-right">
                            <Users class="mr-1 inline size-3.5" />Customer
                        </th>
                        <th class="pl-3">Terakhir</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    <template v-for="coach in data.coaches" :key="coach.id">
                        <tr class="border-t align-middle">
                            <td class="py-3 pr-3">
                                <button
                                    type="button"
                                    class="flex items-center gap-2 text-left font-bold hover:text-primary"
                                    :aria-expanded="!!open[coach.id]"
                                    :aria-controls="`coach-customers-${coach.id}`"
                                    @click="toggle(coach.id)"
                                >
                                    <component
                                        :is="
                                            open[coach.id]
                                                ? ChevronDown
                                                : ChevronRight
                                        "
                                        class="size-4 shrink-0"
                                    />
                                    {{ coach.name }}
                                    <span
                                        v-if="!coach.is_active"
                                        class="rounded-full bg-muted px-2 py-0.5 text-[11px] font-semibold text-muted-foreground"
                                        >Nonaktif</span
                                    >
                                </button>
                            </td>
                            <td class="px-3 text-right font-semibold">
                                {{ formatNumber(coach.calls) }}
                            </td>
                            <td class="min-w-44 px-3">
                                <div class="whitespace-nowrap">
                                    {{ formatDuration(coach.minutes) }}
                                </div>
                                <div
                                    class="mt-1 h-1.5 overflow-hidden rounded-full bg-muted"
                                    aria-hidden="true"
                                >
                                    <div
                                        class="h-full rounded-full bg-primary"
                                        :style="{
                                            width: `${(coach.minutes / topMinutes()) * 100}%`,
                                        }"
                                    />
                                </div>
                            </td>
                            <td
                                class="px-3 text-right whitespace-nowrap text-muted-foreground"
                            >
                                {{ coach.completed }} / {{ coach.scheduled }} /
                                {{ coach.cancelled }}
                            </td>
                            <td class="px-3 text-right whitespace-nowrap">
                                {{ formatNumber(coach.customers_count) }}
                                <span
                                    v-if="coach.members_count"
                                    class="ml-1 inline-flex items-center gap-1 rounded-full bg-success-soft px-2 py-0.5 text-[11px] font-bold text-success-strong"
                                    ><IdCard class="size-3" />
                                    {{ coach.members_count }} member</span
                                >
                            </td>
                            <td class="pl-3 whitespace-nowrap">
                                {{ formatDate(coach.last_session) }}
                            </td>
                        </tr>
                        <tr
                            v-if="open[coach.id]"
                            :id="`coach-customers-${coach.id}`"
                        >
                            <td colspan="6" class="bg-muted/40 px-4 py-3">
                                <p
                                    v-if="!coach.customers.length"
                                    class="text-sm text-muted-foreground"
                                >
                                    Belum ada customer pada rentang ini.
                                </p>
                                <table v-else class="w-full text-sm">
                                    <thead
                                        class="text-left text-xs text-muted-foreground"
                                    >
                                        <tr>
                                            <th class="py-1.5">
                                                Customer dicoach
                                                {{ coach.name }}
                                            </th>
                                            <th class="px-3 text-right">
                                                Sesi
                                            </th>
                                            <th class="px-3 text-right">Jam</th>
                                            <th class="pl-3">Terakhir</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="customer in coach.customers"
                                            :key="
                                                customer.customer_id ??
                                                customer.name
                                            "
                                            class="border-t"
                                        >
                                            <td class="py-1.5">
                                                <Link
                                                    v-if="
                                                        customer.customer_id &&
                                                        can('customer.view')
                                                    "
                                                    :href="
                                                        show(
                                                            customer.customer_id,
                                                        ).url
                                                    "
                                                    class="font-semibold text-primary hover:underline"
                                                    >{{ customer.name }}</Link
                                                >
                                                <span
                                                    v-else
                                                    class="font-semibold"
                                                    >{{ customer.name }}</span
                                                >
                                                <span
                                                    v-if="customer.is_member"
                                                    class="ml-2 inline-flex items-center gap-1 rounded-full bg-success-soft px-2 py-0.5 text-[11px] font-bold text-success-strong"
                                                    ><IdCard class="size-3" />
                                                    Member</span
                                                >
                                            </td>
                                            <td class="px-3 text-right">
                                                {{ customer.calls }}
                                            </td>
                                            <td
                                                class="px-3 text-right whitespace-nowrap"
                                            >
                                                {{
                                                    formatDuration(
                                                        customer.minutes,
                                                    )
                                                }}
                                            </td>
                                            <td class="pl-3 whitespace-nowrap">
                                                {{
                                                    formatDate(
                                                        customer.last_session,
                                                    )
                                                }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </template>
                    <tr v-if="!data.coaches.length">
                        <td
                            colspan="6"
                            class="py-6 text-center text-muted-foreground"
                        >
                            Belum ada coach.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
