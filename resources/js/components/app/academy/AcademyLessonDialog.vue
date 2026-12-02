<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { action } from '@/routes/academy';
import { formatDate } from '@/lib/format';
import type { Lesson, Workspace } from './types';
const selected = defineModel<Lesson | null>('selected', { default: null });
const emit = defineEmits<{ requestLeave: [sessionId: number] }>();
const props = defineProps<{ workspace: Workspace }>();
const classInfo = computed(() =>
    props.workspace.classes.find((c) => c.id === selected.value?.class_id),
);
const canTeach = computed(
    () => classInfo.value?.can_teach && selected.value?.status !== 'cancelled',
);
const form = useForm({
    id: 0,
    summary: '',
    status: 'scheduled',
    blocks: [] as Lesson['blocks'],
    attendance: [] as {
        enrollment_id: number;
        status: string | null;
        notes: string;
    }[],
});
const guest = useForm({ session_id: 0, enrollment_id: null as number | null });
function fill(): void {
    const lesson = selected.value;
    if (!lesson) return;
    form.clearErrors();
    guest.clearErrors();
    form.id = lesson.id;
    form.summary = lesson.summary ?? '';
    form.status = lesson.status;
    form.blocks = lesson.blocks.map((block) => ({ ...block }));
    const existing = props.workspace.attendances.filter(
        (a) => a.session_id === lesson.id,
    );
    const enrollments = props.workspace.enrollments.filter(
        (e) =>
            (e.class_id === lesson.class_id &&
                e.status === 'active' &&
                e.start_date.slice(0, 10) <= lesson.date.slice(0, 10)) ||
            existing.some((a) => a.enrollment_id === e.id),
    );
    form.attendance = enrollments.map((e) => {
        const a = existing.find((a) => a.enrollment_id === e.id);
        return {
            enrollment_id: e.id,
            status: a?.status ?? null,
            notes: a?.notes ?? '',
        };
    });
    guest.session_id = lesson.id;
    guest.enrollment_id = null;
}
watch(selected, fill);
function save(status = form.status): void {
    form.status = status;
    form.post(action('lesson').url, {
        preserveScroll: true,
        onSuccess: () => {
            selected.value = null;
        },
    });
}
function addGuest(): void {
    guest.post(action('makeup').url, {
        preserveScroll: true,
        onSuccess: () => {
            fill();
        },
    });
}
function name(id: number): string {
    const e = props.workspace.enrollments.find((e) => e.id === id);
    return (
        props.workspace.students.find((s) => s.id === e?.student_id)?.name ??
        'Murid'
    );
}
</script>
<template>
    <Dialog
        :open="!!selected"
        @update:open="
            (value) => {
                if (!value) selected = null;
            }
        "
        ><DialogContent
            class="max-h-[90dvh] overflow-y-auto max-sm:h-dvh max-sm:max-h-dvh max-sm:w-screen max-sm:max-w-none max-sm:rounded-none sm:max-w-3xl"
            ><DialogHeader
                ><DialogTitle>{{ selected?.theme }}</DialogTitle
                ><DialogDescription v-if="selected"
                    >{{ classInfo?.name }} ·
                    {{ formatDate(selected.date.slice(0, 10)) }}
                    {{ selected.start_time }} WIB · Sesi {{ selected.number }},
                    minggu {{ selected.week }}</DialogDescription
                ></DialogHeader
            >
            <Button
                v-if="
                    !workspace.staff &&
                    selected?.status === 'scheduled' &&
                    selected.date.slice(0, 10) >= workspace.today &&
                    workspace.enrollments.some(
                        (e) =>
                            e.class_id === selected?.class_id &&
                            e.status === 'active',
                    )
                "
                variant="outline"
                @click="emit('requestLeave', selected!.id)"
                >Izin tidak hadir</Button
            >
            <form class="grid gap-5" @submit.prevent="save()">
                <div
                    v-if="Object.keys(form.errors).length"
                    class="rounded-lg border border-destructive/30 p-3 text-sm text-destructive"
                    role="alert"
                >
                    <p v-for="(message, key) in form.errors" :key="key">
                        {{ message }}
                    </p>
                </div>
                <fieldset :disabled="!canTeach" class="grid gap-5">
                    <section class="grid gap-3">
                        <h3 class="font-bold">Rencana latihan</h3>
                        <div
                            v-for="(block, i) in form.blocks"
                            :key="i"
                            class="grid grid-cols-[4rem_1fr] gap-3 rounded-lg border bg-muted/20 p-3"
                        >
                            <div>
                                <Label :for="`block-min-${i}`" class="text-xs"
                                    >Menit</Label
                                ><Input
                                    :id="`block-min-${i}`"
                                    v-model.number="block.minutes"
                                    type="number"
                                    min="1"
                                    max="240"
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label :for="`block-text-${i}`">{{
                                    block.label
                                }}</Label
                                ><Textarea
                                    :id="`block-text-${i}`"
                                    v-model="block.text"
                                    rows="2"
                                    required
                                />
                            </div>
                        </div>
                    </section>
                    <section class="grid gap-3">
                        <h3 class="font-bold">Absensi dan catatan peserta</h3>
                        <p
                            v-if="!form.attendance.length"
                            class="text-sm text-muted-foreground"
                        >
                            Belum ada peserta terdaftar.
                        </p>
                        <div
                            v-for="entry in form.attendance"
                            :key="entry.enrollment_id"
                            class="grid gap-2 rounded-lg border p-3"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-3"
                            >
                                <span class="font-semibold">{{
                                    name(entry.enrollment_id)
                                }}</span
                                ><select
                                    v-model="entry.status"
                                    :aria-label="`Kehadiran ${name(entry.enrollment_id)}`"
                                    class="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    <option :value="null">Belum dicatat</option>
                                    <option value="present">Hadir</option>
                                    <option
                                        v-if="
                                            !workspace.attendances.some(
                                                (a) =>
                                                    a.session_id ===
                                                        selected?.id &&
                                                    a.enrollment_id ===
                                                        entry.enrollment_id &&
                                                    a.is_makeup,
                                            )
                                        "
                                        value="leave"
                                    >
                                        Izin
                                    </option>
                                    <option value="absent">Tidak hadir</option>
                                </select>
                            </div>
                            <Input
                                v-model="entry.notes"
                                :aria-label="`Catatan ${name(entry.enrollment_id)}`"
                                placeholder="Catatan individu (opsional)"
                            />
                        </div>
                    </section>
                    <div class="grid gap-1.5">
                        <Label for="lesson-summary">Ringkasan coach</Label
                        ><Textarea
                            id="lesson-summary"
                            v-model="form.summary"
                            rows="3"
                        />
                    </div>
                </fieldset>
                <div v-if="canTeach" class="flex flex-wrap gap-2">
                    <Button
                        :disabled="form.processing"
                        class="bg-brand-gradient"
                        >Simpan sesi</Button
                    ><Button
                        v-if="selected?.status !== 'completed'"
                        variant="outline"
                        type="button"
                        :disabled="form.processing"
                        @click="save('completed')"
                        >Selesaikan sesi</Button
                    ><Button
                        v-else
                        variant="outline"
                        type="button"
                        :disabled="form.processing"
                        @click="save('scheduled')"
                        >Buka kembali sesi</Button
                    >
                </div>
            </form>
            <form
                v-if="canTeach && selected?.status === 'scheduled'"
                class="grid gap-3 border-t pt-4"
                @submit.prevent="addGuest"
            >
                <h3 class="font-bold">Tambah peserta pengganti</h3>
                <p class="text-xs text-muted-foreground">
                    Pilih murid yang memiliki jatah pengganti. Server memeriksa
                    level, kapasitas, dan siklus.
                </p>
                <p
                    v-for="(message, key) in guest.errors"
                    :key="key"
                    class="text-sm text-destructive"
                >
                    {{ message }}
                </p>
                <select
                    v-model.number="guest.enrollment_id"
                    required
                    aria-label="Peserta pengganti"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option :value="null">Pilih murid</option>
                    <option
                        v-for="e in workspace.enrollments.filter(
                            (e) =>
                                e.status === 'active' &&
                                e.class_id !== selected?.class_id &&
                                e.usage.makeup_left > 0,
                        )"
                        :key="e.id"
                        :value="e.id"
                    >
                        {{ name(e.id) }} · {{ e.usage.makeup_left }} jatah
                    </option></select
                ><Button
                    variant="outline"
                    :disabled="guest.processing || !guest.enrollment_id"
                    >Tambahkan pengganti</Button
                >
            </form>
        </DialogContent></Dialog
    >
</template>
