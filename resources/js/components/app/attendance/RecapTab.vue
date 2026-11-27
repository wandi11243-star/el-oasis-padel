<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import type { RecapData } from './types';

/** HRIS H5: rekap bulanan per karyawan (docs/25 §9). Absen ditolak tidak dihitung. */
const props = defineProps<{ data?: RecapData }>();
const month = ref(props.data?.month ?? '');

function load(): void {
    router.reload({
        only: ['recap'],
        data: { tab: 'recap', month: month.value },
    });
}
</script>

<template>
    <section class="grid gap-4 rounded-xl bg-card p-4 shadow-sm md:p-5">
        <Input
            v-model="month"
            type="month"
            class="h-9 w-44"
            aria-label="Bulan"
            @change="load"
        />
        <Skeleton v-if="!data" class="h-64 w-full" />
        <EmptyState v-else-if="!data.rows.length" title="Belum ada karyawan" />
        <div v-else class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="py-2 pr-3">Karyawan</th>
                        <th class="px-3 text-right">Hadir</th>
                        <th class="px-3 text-right">Terlambat</th>
                        <th class="px-3 text-right">Pulang awal</th>
                        <th class="px-3 text-right">Lupa pulang</th>
                        <th class="pl-3 text-right">Menunggu</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    <tr
                        v-for="r in data.rows"
                        :key="r.employee_id"
                        class="border-t"
                    >
                        <td class="py-2.5 pr-3">
                            <b>{{ r.name }}</b>
                            <span class="block text-xs text-muted-foreground">{{
                                r.is_active ? r.position : 'Nonaktif'
                            }}</span>
                        </td>
                        <td class="px-3 text-right">{{ r.days }} hari</td>
                        <td class="px-3 text-right">
                            {{ r.late_count }}×<span
                                v-if="r.late_minutes"
                                class="block text-xs text-muted-foreground"
                                >{{ r.late_minutes }} menit</span
                            >
                        </td>
                        <td class="px-3 text-right">
                            {{ r.early_count }}×<span
                                v-if="r.early_minutes"
                                class="block text-xs text-muted-foreground"
                                >{{ r.early_minutes }} menit</span
                            >
                        </td>
                        <td
                            class="px-3 text-right"
                            :class="
                                r.forgot_out
                                    ? 'font-semibold text-destructive'
                                    : ''
                            "
                        >
                            {{ r.forgot_out }}×
                        </td>
                        <td
                            class="pl-3 text-right"
                            :class="
                                r.pending
                                    ? 'font-semibold text-warning-strong'
                                    : ''
                            "
                        >
                            {{ r.pending }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="text-xs text-muted-foreground">
            Absen yang ditolak tidak dihitung. "Lupa pulang" = absen masuk tanpa
            absen pulang lebih dari 18 jam. Absen menunggu persetujuan tetap
            dihitung sampai diputuskan.
        </p>
    </section>
</template>
