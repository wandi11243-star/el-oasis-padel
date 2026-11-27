<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    CircleCheck,
    CircleX,
    ImageOff,
    LogIn,
    LogOut,
    MapPin,
    ScanFace,
    TriangleAlert,
} from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { formatDateTime } from '@/lib/format';
import { photo as facePhoto } from '@/routes/attendance/faces';
import { decide, photo as punchPhoto } from '@/routes/attendance/punches';
import type { ApprovalRow } from './types';

/** HRIS H5: antrean persetujuan (docs/25 §7, §9, BR-124). */
defineProps<{ rows?: ApprovalRow[]; canManage: boolean }>();

const notes = ref<Record<number, string>>({});
const errors = ref<Record<number, string>>({});
const busy = ref<number | null>(null);

function send(row: ApprovalRow, decision: 'approve' | 'reject'): void {
    busy.value = row.id;
    router.post(
        decide(row.id).url,
        { decision, note: notes.value[row.id] ?? '' },
        {
            preserveScroll: true,
            only: ['approvals', 'pendingCount', 'today'],
            onError: (e) =>
                (errors.value[row.id] = e.note ?? Object.values(e).join(' ')),
            onSuccess: () => delete errors.value[row.id],
            onFinish: () => (busy.value = null),
        },
    );
}

const fmtDistance = (r: ApprovalRow): string =>
    r.distance_m === null
        ? r.map
            ? 'Jarak tidak dihitung (lokasi klub belum diatur)'
            : 'HP tidak mengirim lokasi'
        : `${r.distance_m} m dari klub${r.accuracy_m !== null ? ` · akurasi ±${r.accuracy_m} m` : ''}`;
</script>

<template>
    <section class="grid gap-4">
        <Skeleton v-if="!rows" class="h-64 w-full" />
        <div v-else-if="!rows.length" class="rounded-xl bg-card shadow-sm">
            <EmptyState
                title="Tidak ada absen yang menunggu"
                description="Absen di luar ketentuan akan muncul di sini."
            />
        </div>
        <article
            v-for="r in rows"
            :key="r.id"
            class="grid gap-4 rounded-xl bg-card p-4 shadow-sm md:grid-cols-[18rem_minmax(0,1fr)] md:p-5"
        >
            <div class="grid grid-cols-2 content-start gap-2">
                <figure class="grid gap-1 text-center">
                    <img
                        v-if="r.has_photo"
                        :src="punchPhoto(r.id).url"
                        :alt="`Foto absen ${r.name}`"
                        class="aspect-square w-full rounded-lg bg-muted object-cover"
                        loading="lazy"
                    />
                    <div
                        v-else
                        class="flex aspect-square items-center justify-center rounded-lg bg-muted text-muted-foreground"
                    >
                        <ImageOff class="size-6" />
                    </div>
                    <figcaption class="text-xs text-muted-foreground">
                        Foto absen
                    </figcaption>
                </figure>
                <figure class="grid gap-1 text-center">
                    <img
                        v-if="r.has_face_photo"
                        :src="facePhoto(r.employee_id).url"
                        :alt="`Foto pendaftaran ${r.name}`"
                        class="aspect-square w-full rounded-lg bg-muted object-cover"
                        loading="lazy"
                    />
                    <div
                        v-else
                        class="flex aspect-square items-center justify-center rounded-lg bg-muted text-muted-foreground"
                    >
                        <ImageOff class="size-6" />
                    </div>
                    <figcaption class="text-xs text-muted-foreground">
                        Foto pendaftaran
                    </figcaption>
                </figure>
            </div>

            <div class="grid content-start gap-2 text-sm">
                <div class="flex flex-wrap items-center gap-2">
                    <component
                        :is="r.direction === 'in' ? LogIn : LogOut"
                        class="size-4"
                    />
                    <b class="text-base">{{ r.name }}</b>
                    <span class="text-muted-foreground"
                        >{{ r.direction === 'in' ? 'Masuk' : 'Pulang' }} ·
                        {{ formatDateTime(r.punched_at) }}</span
                    >
                </div>
                <p
                    class="flex items-center gap-1.5 font-semibold text-warning-strong"
                >
                    <TriangleAlert class="size-4" /> {{ r.reason }}
                </p>
                <p v-if="r.note" class="rounded-lg bg-muted/60 p-2">
                    "{{ r.note }}"
                </p>
                <p class="text-muted-foreground">
                    {{ r.shift ?? 'Tanpa jadwal' }}
                    <template v-if="r.late_minutes">
                        · telat {{ r.late_minutes }} menit</template
                    >
                    <template v-if="r.early_leave_minutes">
                        · pulang {{ r.early_leave_minutes }} menit lebih
                        awal</template
                    >
                </p>
                <p class="flex items-center gap-1.5">
                    <MapPin class="size-4 text-muted-foreground" />
                    {{ fmtDistance(r) }}
                    <a
                        v-if="r.map"
                        :href="r.map"
                        target="_blank"
                        rel="noopener"
                        class="text-primary hover:underline"
                        >Peta</a
                    >
                </p>
                <p class="flex items-center gap-1.5">
                    <ScanFace class="size-4 text-muted-foreground" />
                    Wajah {{ r.face_matched ? 'cocok' : 'tidak cocok' }}
                    <span
                        v-if="r.face_distance !== null"
                        class="text-muted-foreground"
                        >(jarak {{ r.face_distance.toFixed(3) }})</span
                    >
                </p>
                <ul v-if="r.flags.length" class="grid gap-1">
                    <li
                        v-for="f in r.flags"
                        :key="f"
                        class="flex items-center gap-1.5 text-xs font-semibold text-destructive"
                    >
                        <TriangleAlert class="size-3.5" /> {{ f }}
                    </li>
                </ul>

                <template v-if="canManage">
                    <textarea
                        v-model="notes[r.id]"
                        rows="2"
                        maxlength="500"
                        class="mt-1 rounded-md border border-input bg-background p-2 text-sm"
                        :aria-label="`Catatan keputusan untuk ${r.name}`"
                        placeholder="Catatan (wajib bila ditolak)"
                    />
                    <InputError :message="errors[r.id]" />
                    <div class="flex flex-wrap gap-2">
                        <Button
                            class="bg-brand-gradient"
                            :disabled="busy === r.id"
                            @click="send(r, 'approve')"
                            ><CircleCheck /> Setujui</Button
                        >
                        <Button
                            variant="outline"
                            class="text-destructive"
                            :disabled="busy === r.id"
                            @click="send(r, 'reject')"
                            ><CircleX /> Tolak</Button
                        >
                    </div>
                </template>
            </div>
        </article>
    </section>
</template>
