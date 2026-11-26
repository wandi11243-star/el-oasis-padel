<script setup lang="ts">
import { ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import type { Student, Workspace } from './types';
import { LABELS } from './types';
const props = defineProps<{ student: Student; workspace: Workspace }>();
const emit = defineEmits<{ promote: [assessmentId: number] }>();
const assessments = computed(() =>
    props.workspace.assessments.filter(
        (a) => a.student_id === props.student.id,
    ),
);
const rating = computed(() => props.workspace.ratings[props.student.id]);
const enrollments = computed(() =>
    props.workspace.enrollments.filter(
        (e) => e.student_id === props.student.id,
    ),
);
</script>
<template>
    <div class="grid gap-6">
        <div
            class="flex flex-wrap items-start justify-between gap-4 rounded-xl bg-brand-gradient p-5 text-white"
        >
            <div>
                <p class="text-xs font-semibold tracking-wider uppercase">
                    Player Progress Card · OA-{{
                        String(student.id).padStart(4, '0')
                    }}
                </p>
                <h2 class="mt-2 text-2xl font-extrabold">{{ student.name }}</h2>
                <p class="mt-1 text-sm">
                    {{
                        workspace.programs.find(
                            (p) => p.id === student.program_id,
                        )?.name
                    }}
                    · Sisi {{ LABELS[student.side] }}
                </p>
                <p v-if="student.team_candidate" class="mt-2 text-xs font-bold">
                    Kandidat Tim El Oasis
                </p>
            </div>
            <div class="text-right">
                <p class="text-xs uppercase">Rating</p>
                <b class="text-4xl">{{ rating?.rating ?? '—' }}</b>
            </div>
        </div>
        <div v-if="rating" class="grid grid-cols-4 gap-3 text-center">
            <div class="rounded-lg border p-3">
                <b>{{ rating.played }}</b>
                <p class="text-xs text-muted-foreground">Laga</p>
            </div>
            <div class="rounded-lg border p-3">
                <b>{{ rating.won }}</b>
                <p class="text-xs text-muted-foreground">Menang</p>
            </div>
            <div class="rounded-lg border p-3">
                <b>{{ rating.winners }}</b>
                <p class="text-xs text-muted-foreground">Winner</p>
            </div>
            <div class="rounded-lg border p-3">
                <b>{{ rating.errors }}</b>
                <p class="text-xs text-muted-foreground">Unforced error</p>
            </div>
        </div>
        <section
            v-for="e in enrollments"
            :key="e.id"
            class="grid gap-3 rounded-lg border p-4"
        >
            <div class="flex justify-between gap-3">
                <h3 class="font-bold">
                    {{
                        workspace.packages.find((p) => p.id === e.package_id)
                            ?.name
                    }}
                </h3>
                <span class="text-xs text-muted-foreground">{{
                    LABELS[e.status]
                }}</span>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full bg-brand-gradient"
                    :style="{
                        width: `${Math.min(100, (e.usage.used / Math.max(1, e.usage.total)) * 100)}%`,
                    }"
                />
            </div>
            <p class="text-sm">
                {{ e.usage.used }} / {{ e.usage.total }} sesi ·
                {{ e.usage.left }} tersisa · {{ e.usage.makeup_left }} jatah
                pengganti
            </p>
            <p class="text-xs text-muted-foreground">
                Hadir {{ e.usage.present }} · Izin {{ e.usage.leave }} · Tidak
                hadir {{ e.usage.absent }}
            </p>
            <ul v-if="e.targets.length" class="list-inside list-disc text-sm">
                <li v-for="target in e.targets" :key="target">{{ target }}</li>
            </ul>
        </section>
        <section class="grid gap-3">
            <h3 class="font-bold">Perkembangan latihan</h3>
            <p v-if="!assessments.length" class="text-sm text-muted-foreground">
                Coach belum menyimpan evaluasi.
            </p>
            <article
                v-for="a in assessments"
                :key="a.id"
                class="grid gap-4 rounded-xl border p-4"
            >
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <b>{{ LABELS[a.stage] }}</b>
                        <p class="text-xs text-muted-foreground">
                            {{ formatDate(a.date.slice(0, 10)) }}
                        </p>
                    </div>
                    <span
                        class="rounded-full bg-primary/10 px-3 py-1 text-sm font-bold"
                        >{{ a.promotion.average }} / 5</span
                    >
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div v-for="(label, key) in workspace.aspects" :key="key">
                        <div class="flex justify-between text-xs">
                            <span>{{ label }}</span
                            ><b>{{ a.scores[key] }}</b>
                        </div>
                        <div class="mt-1 h-1.5 rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{
                                    width: `${(a.scores[key] / 5) * 100}%`,
                                }"
                            />
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <p v-for="(label, key) in workspace.tests" :key="key">
                        {{ label }} <b>{{ a.tests[key] }}/10</b>
                    </p>
                </div>
                <p class="rounded-lg bg-muted/40 p-3 text-sm leading-relaxed">
                    {{ a.report }}
                </p>
                <p v-if="a.notes" class="text-sm text-muted-foreground">
                    {{ a.notes }}
                </p>
                <Button
                    v-if="a.video_url && student.video_consent"
                    as-child
                    variant="outline"
                    size="sm"
                    class="w-fit"
                >
                    <a
                        :href="a.video_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        ><ExternalLink /> Lihat video latihan</a
                    >
                </Button>
                <div v-if="a.stage === 'final'" class="grid gap-2">
                    <p
                        class="text-sm"
                        :class="
                            a.promotion.ready
                                ? 'text-success-strong'
                                : 'text-muted-foreground'
                        "
                    >
                        {{
                            a.promotion.ready
                                ? 'Memenuhi kriteria rekomendasi kenaikan program'
                                : `Fokus peningkatan: ${a.promotion.gaps.join(', ') || 'rata-rata nilai'}`
                        }}
                    </p>
                    <Button
                        v-if="
                            workspace.can.manage &&
                            a.promotion.ready &&
                            a.promotion.next
                        "
                        size="sm"
                        variant="outline"
                        @click="emit('promote', a.id)"
                        >Naikkan ke program berikutnya</Button
                    >
                </div>
            </article>
        </section>
        <section v-if="rating?.log.length" class="grid gap-3">
            <h3 class="font-bold">Riwayat tanding dan rating</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-xs text-muted-foreground">
                            <th class="p-2">Tanggal</th>
                            <th class="p-2">Skor</th>
                            <th class="p-2">Perubahan rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="entry in [...rating.log].reverse()"
                            :key="entry.match_id"
                            class="border-b"
                        >
                            <td class="p-2">
                                {{ formatDate(entry.date.slice(0, 10)) }}
                            </td>
                            <td class="p-2">
                                {{ entry.for }} – {{ entry.against }}
                            </td>
                            <td
                                class="p-2 font-bold"
                                :class="
                                    entry.delta >= 0
                                        ? 'text-success-strong'
                                        : 'text-destructive'
                                "
                            >
                                {{ entry.delta >= 0 ? '+' : ''
                                }}{{ entry.delta }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
