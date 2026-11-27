<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Copy } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import { Button } from '@/components/ui/button';
import { MONTHS_ID } from '@/lib/format';
import { index } from '@/routes/attendance';
import { copy, save } from '@/routes/attendance/schedule';
import type { ScheduleData, ShiftRow } from './types';

/** HRIS H2: grid jadwal mingguan karyawan × tanggal (BR-121). */
const props = defineProps<{
    schedule: ScheduleData;
    shifts: ShiftRow[];
    canManage: boolean;
}>();
defineEmits<{ 'manage-shifts': [] }>();

const DAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const key = (employeeId: number, date: string): string =>
    `${employeeId}|${date}`;

// Salinan lokal; hanya sel yang berubah yang dikirim.
const draft = reactive<Record<string, string>>({});
watch(
    () => props.schedule,
    () => {
        for (const k of Object.keys(draft)) {
            delete draft[k];
        }

        for (const e of props.schedule.employees) {
            for (const date of props.schedule.days) {
                draft[key(e.id, date)] =
                    props.schedule.cells[key(e.id, date)] ?? '';
            }
        }
    },
    { immediate: true },
);
const changed = computed(() => {
    const out: { employee_id: number; date: string; value: string }[] = [];

    for (const e of props.schedule.employees) {
        for (const date of props.schedule.days) {
            const k = key(e.id, date);
            const now = draft[k] ?? '';

            if (now !== (props.schedule.cells[k] ?? '')) {
                out.push({ employee_id: e.id, date, value: now });
            }
        }
    }

    return out;
});

const shiftById = computed(
    () => new Map(props.shifts.map((s) => [String(s.id), s])),
);
const activeShifts = computed(() => props.shifts.filter((s) => s.is_active));

function optionsFor(cell: string): ShiftRow[] {
    const current = shiftById.value.get(cell);

    return current && !current.is_active
        ? [...activeShifts.value, current]
        : activeShifts.value;
}

function dayLabel(
    date: string,
    i: number,
): { top: string; bottom: string; today: boolean } {
    const [, m, d] = date.split('-').map(Number);
    const now = new Date();
    const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;

    return {
        top: DAYS[i] ?? '',
        bottom: `${d} ${MONTHS_ID[(m ?? 1) - 1]}`,
        today: date === today,
    };
}

const weekLabel = computed(() => {
    const first = dayLabel(props.schedule.days[0] ?? '', 0).bottom;
    const last = dayLabel(props.schedule.days[6] ?? '', 6).bottom;

    return `${first} – ${last} ${props.schedule.days[6]?.slice(0, 4) ?? ''}`;
});

function go(week: string): void {
    if (
        changed.value.length &&
        !window.confirm('Perubahan jadwal belum disimpan. Pindah minggu?')
    ) {
        return;
    }

    router.get(
        index().url,
        { tab: 'schedule', week },
        { preserveScroll: true, preserveState: true, only: ['schedule'] },
    );
}

const busy = ref(false);
const errors = ref('');

function saveWeek(): void {
    busy.value = true;
    router.put(
        save().url,
        { week: props.schedule.week, cells: changed.value },
        {
            preserveScroll: true,
            preserveState: true,
            onError: (e) => (errors.value = Object.values(e).join(' ')),
            onSuccess: () => (errors.value = ''),
            onFinish: () => (busy.value = false),
        },
    );
}

function copyPrevious(): void {
    busy.value = true;
    router.post(
        copy().url,
        { week: props.schedule.week },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => (busy.value = false),
        },
    );
}

function cellStyle(value: string): Record<string, string> {
    const s = shiftById.value.get(value);

    return s ? { borderLeftColor: s.color } : {};
}
</script>

<template>
    <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <Button
                variant="outline"
                size="icon-sm"
                aria-label="Minggu sebelumnya"
                @click="go(schedule.prev)"
                ><ChevronLeft
            /></Button>
            <p class="min-w-40 text-center font-semibold tabular-nums">
                {{ weekLabel }}
            </p>
            <Button
                variant="outline"
                size="icon-sm"
                aria-label="Minggu berikutnya"
                @click="go(schedule.next)"
                ><ChevronRight
            /></Button>
            <div v-if="canManage" class="ml-auto flex flex-wrap gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="busy"
                    @click="copyPrevious"
                    ><Copy /> Salin minggu lalu</Button
                >
                <Button
                    size="sm"
                    class="bg-brand-gradient"
                    :disabled="busy || !changed.length"
                    @click="saveWeek"
                    >Simpan jadwal{{
                        changed.length ? ` (${changed.length})` : ''
                    }}</Button
                >
            </div>
        </div>
        <p v-if="errors" role="alert" class="mb-3 text-sm text-destructive">
            {{ errors }}
        </p>

        <EmptyState
            v-if="!shifts.length"
            title="Belum ada shift"
            description="Buat shift dulu di Master shift, lalu isi jadwalnya di sini."
        >
            <Button
                v-if="canManage"
                variant="outline"
                @click="$emit('manage-shifts')"
                >Buka Master shift</Button
            >
        </EmptyState>
        <EmptyState
            v-else-if="!schedule.employees.length"
            title="Belum ada karyawan aktif"
            description="Tambahkan karyawan di menu Karyawan."
        />
        <div v-else class="-mx-4 overflow-x-auto px-4 md:mx-0 md:px-0">
            <table
                class="w-full min-w-[760px] border-separate border-spacing-1 text-sm"
            >
                <thead>
                    <tr>
                        <th
                            class="sticky left-0 z-10 bg-card py-1 pr-2 text-left text-xs text-muted-foreground"
                        >
                            Karyawan
                        </th>
                        <th
                            v-for="(date, i) in schedule.days"
                            :key="date"
                            class="py-1 text-xs font-semibold"
                            :class="
                                dayLabel(date, i).today
                                    ? 'text-primary'
                                    : 'text-muted-foreground'
                            "
                        >
                            <div>{{ dayLabel(date, i).top }}</div>
                            <div class="font-normal">
                                {{ dayLabel(date, i).bottom }}
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="e in schedule.employees" :key="e.id">
                        <th
                            class="sticky left-0 z-10 min-w-32 bg-card py-1 pr-2 text-left align-middle font-semibold"
                        >
                            {{ e.name }}
                            <span
                                class="block text-xs font-normal text-muted-foreground"
                                >{{
                                    e.is_active ? e.position : 'Nonaktif'
                                }}</span
                            >
                        </th>
                        <td v-for="date in schedule.days" :key="date">
                            <select
                                v-model="draft[key(e.id, date)]"
                                :aria-label="`Jadwal ${e.name} ${date}`"
                                :disabled="!canManage"
                                class="h-9 w-full rounded-md border border-l-4 border-input bg-background px-1.5 text-xs"
                                :class="[
                                    draft[key(e.id, date)] === 'off'
                                        ? 'bg-muted text-muted-foreground'
                                        : '',
                                    (draft[key(e.id, date)] ?? '') !==
                                    (schedule.cells[key(e.id, date)] ?? '')
                                        ? 'ring-2 ring-primary/40'
                                        : '',
                                ]"
                                :style="cellStyle(draft[key(e.id, date)] ?? '')"
                            >
                                <option value="">—</option>
                                <option value="off">Libur</option>
                                <option
                                    v-for="s in optionsFor(
                                        draft[key(e.id, date)] ?? '',
                                    )"
                                    :key="s.id"
                                    :value="String(s.id)"
                                >
                                    {{ s.name }} {{ s.start_time
                                    }}{{ s.is_active ? '' : ' (nonaktif)' }}
                                </option>
                            </select>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-muted-foreground">
            "—" berarti belum dijadwalkan: absen hari itu masuk antrean
            persetujuan. "Salin minggu lalu" hanya mengisi sel yang masih
            kosong. Sel bergaris biru belum disimpan.
        </p>
    </section>
</template>
