<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    CalendarCheck,
    Clock,
    LogIn,
    LogOut,
    PencilLine,
    Plus,
    UserX,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import ManualPunchDialog from './ManualPunchDialog.vue';
import type { PunchBrief, TodayData } from './types';

/** HRIS H5: absensi satu tanggal kerja (docs/25 §9). */
const props = defineProps<{
    data?: TodayData;
    employees: { id: number; name: string }[];
    canManage: boolean;
}>();

const date = ref(props.data?.date ?? '');
function load(): void {
    router.reload({
        only: ['today'],
        data: { tab: 'today', date: date.value },
    });
}

const STATE: Record<
    TodayData['rows'][number]['state'],
    {
        label: string;
        color: 'success' | 'warning' | 'danger' | 'muted' | 'info';
    }
> = {
    done: { label: 'Sudah pulang', color: 'muted' },
    present: { label: 'Hadir', color: 'success' },
    late: { label: 'Terlambat', color: 'warning' },
    off: { label: 'Libur', color: 'muted' },
    unscheduled: { label: 'Tidak dijadwalkan', color: 'muted' },
    missing: { label: 'Belum masuk', color: 'danger' },
    upcoming: { label: 'Belum mulai', color: 'info' },
};

const cards = computed(() => {
    const c = props.data?.counts;

    return [
        {
            label: 'Hadir',
            value: c ? c.present + c.late + c.done : 0,
            icon: CalendarCheck,
        },
        { label: 'Terlambat', value: c?.late ?? 0, icon: Clock },
        { label: 'Belum masuk', value: c?.missing ?? 0, icon: UserX },
        { label: 'Menunggu persetujuan', value: c?.pending ?? 0, icon: Clock },
    ];
});

function punchText(p: PunchBrief | null): string {
    if (!p) {
        return '—';
    }

    const extra =
        p.late_minutes > 0
            ? ` · telat ${p.late_minutes} m`
            : p.early_leave_minutes > 0
              ? ` · awal ${p.early_leave_minutes} m`
              : '';

    return `${p.time}${extra}`;
}

const manualOpen = ref(false);
const preset = ref<{
    employee_id: number | null;
    work_date: string;
    direction: 'in' | 'out';
    time: string;
} | null>(null);
function openManual(
    employeeId: number | null,
    direction: 'in' | 'out',
    time?: string,
): void {
    const d = props.data?.date ?? date.value;
    preset.value = {
        employee_id: employeeId,
        work_date: d,
        direction,
        time: `${d}T${time ?? (direction === 'in' ? '07:00' : '15:00')}`,
    };
    manualOpen.value = true;
}
</script>

<template>
    <section class="grid gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <Input
                v-model="date"
                type="date"
                class="h-9 w-44"
                aria-label="Tanggal kerja"
                @change="load"
            />
            <Button
                v-if="canManage"
                variant="outline"
                size="sm"
                class="ml-auto"
                @click="openManual(null, 'in')"
                ><Plus /> Catat manual</Button
            >
        </div>

        <template v-if="data">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div
                    v-for="c in cards"
                    :key="c.label"
                    class="rounded-xl bg-card p-4 shadow-sm"
                >
                    <p
                        class="flex items-center gap-1.5 text-xs font-bold tracking-wide text-muted-foreground uppercase"
                    >
                        <component :is="c.icon" class="size-3.5" />{{ c.label }}
                    </p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums">
                        {{ c.value }}
                    </p>
                </div>
            </div>

            <div class="rounded-xl bg-card p-4 shadow-sm md:p-5">
                <EmptyState
                    v-if="!data.rows.length"
                    title="Belum ada karyawan aktif"
                />
                <ul v-else class="divide-y">
                    <li
                        v-for="r in data.rows"
                        :key="r.employee_id"
                        class="flex flex-wrap items-center gap-3 py-3"
                    >
                        <div class="min-w-40 flex-1">
                            <p class="font-semibold">{{ r.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ r.shift ?? 'Belum ada jadwal' }}
                            </p>
                        </div>
                        <StatusBadge
                            :label="STATE[r.state].label"
                            :color="STATE[r.state].color"
                        />
                        <div
                            class="grid min-w-56 grid-cols-2 gap-3 text-sm tabular-nums"
                        >
                            <p
                                v-for="d in ['in', 'out'] as const"
                                :key="d"
                                class="flex items-center gap-1.5"
                            >
                                <component
                                    :is="d === 'in' ? LogIn : LogOut"
                                    class="size-3.5 shrink-0 text-muted-foreground"
                                />
                                <span
                                    :class="
                                        r[d]?.status === 'pending'
                                            ? 'text-warning-strong'
                                            : r[d]?.status === 'rejected'
                                              ? 'text-destructive line-through'
                                              : ''
                                    "
                                >
                                    {{ punchText(r[d]) }}
                                </span>
                                <span
                                    v-if="r[d]?.source === 'manual'"
                                    class="text-xs text-muted-foreground"
                                    >(manual)</span
                                >
                                <Button
                                    v-if="canManage"
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="`${r[d] ? 'Koreksi' : 'Catat'} ${d === 'in' ? 'masuk' : 'pulang'} ${r.name}`"
                                    @click="
                                        openManual(r.employee_id, d, r[d]?.time)
                                    "
                                    ><PencilLine class="size-3.5"
                                /></Button>
                            </p>
                        </div>
                    </li>
                </ul>
            </div>
        </template>
        <Skeleton v-else class="h-64 w-full" />

        <ManualPunchDialog
            v-model:open="manualOpen"
            :employees="employees"
            :preset="preset"
        />
    </section>
</template>
