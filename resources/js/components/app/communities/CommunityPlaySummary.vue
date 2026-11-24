<script setup lang="ts">
import { computed } from 'vue';
import type { CommunityAnalytics } from '@/types/community-analytics';

const props = defineProps<{ row: CommunityAnalytics }>();
const slots = ['Pagi', 'Siang', 'Sore', 'Malam'];
const peak = computed(() =>
    Math.max(1, ...Object.values(props.row.matrix).flatMap(Object.values)),
);
const intensity = [
    'bg-primary/10',
    'bg-primary/20',
    'bg-primary/30',
    'bg-primary/40',
];
function shade(count: number): string {
    if (!count) return 'text-muted-foreground';
    return (
        intensity[Math.ceil((count / peak.value) * intensity.length) - 1] +
        ' font-semibold'
    );
}
</script>

<template>
    <section class="space-y-4 rounded-lg border bg-card p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold">Pola main</h2>
            <span class="rounded-full bg-muted px-3 py-1 text-sm">{{
                row.status
            }}</span>
        </div>
        <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
            <div>
                <dt class="text-muted-foreground">Main dalam periode</dt>
                <dd>{{ row.count }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Pertama main</dt>
                <dd>{{ row.first_play ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Terakhir main</dt>
                <dd>{{ row.last_play ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Sejak terakhir</dt>
                <dd>
                    {{
                        row.days_since === null ? '—' : row.days_since + ' hari'
                    }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Jeda rata-rata</dt>
                <dd>
                    {{
                        row.average_gap === null
                            ? '—'
                            : row.average_gap + ' hari'
                    }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Rata-rata pemain</dt>
                <dd>{{ row.average_players ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Hari favorit</dt>
                <dd>{{ row.favorite_days.join(', ') || '—' }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Waktu favorit</dt>
                <dd>
                    {{ row.favorite_slots.join(', ') || '—'
                    }}<span v-if="row.favorite_times.length">
                        · {{ row.favorite_times.join(', ') }}</span
                    >
                </dd>
            </div>
        </dl>
        <div class="rounded-md bg-muted/60 p-3 text-sm">
            <p class="font-medium">Jadwal yang disebut komunitas</p>
            <p>
                {{
                    [
                        row.routine_days.join(', '),
                        row.routine_time?.slice(0, 5),
                        row.usual_venues.join(', '),
                    ]
                        .filter(Boolean)
                        .join(' · ') || 'Belum diisi di profil'
                }}
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="pb-2 text-left font-medium">
                    Jumlah main aktual menurut hari dan waktu
                </caption>
                <thead>
                    <tr>
                        <th scope="col" class="text-left">Hari</th>
                        <th
                            v-for="slot in slots"
                            :key="slot"
                            scope="col"
                            class="px-2 py-1"
                        >
                            {{ slot }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(counts, day) in row.matrix"
                        :key="day"
                        class="border-t"
                    >
                        <th scope="row" class="py-1 text-left font-normal">
                            {{ day }}
                        </th>
                        <td
                            v-for="slot in slots"
                            :key="slot"
                            class="px-2 text-center tabular-nums"
                            :class="shade(counts[slot])"
                        >
                            {{ counts[slot] || '—' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
