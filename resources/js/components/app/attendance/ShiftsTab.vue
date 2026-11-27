<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Moon, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDuration } from '@/lib/format';
import { destroy, store, update } from '@/routes/attendance/shifts';
import type { ShiftRow } from './types';

/** HRIS H2: master shift (BR-121). */
defineProps<{ shifts: ShiftRow[]; canManage: boolean }>();

const COLORS = [
    '#17a2b8',
    '#2ecc71',
    '#f39c12',
    '#9b59b6',
    '#e74c3c',
    '#34495e',
];
const open = ref(false);
const editing = ref<ShiftRow | null>(null);
const form = useForm({
    name: '',
    start_time: '07:00',
    end_time: '15:00',
    color: COLORS[0],
    is_active: true,
});

function openForm(row: ShiftRow | null = null): void {
    editing.value = row;
    form.clearErrors();
    form.name = row?.name ?? '';
    form.start_time = row?.start_time ?? '07:00';
    form.end_time = row?.end_time ?? '15:00';
    form.color = row?.color ?? COLORS[0];
    form.is_active = row?.is_active ?? true;
    open.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (editing.value) {
        form.put(update(editing.value.id).url, options);
    } else {
        form.post(store().url, options);
    }
}

const deleting = ref<ShiftRow | null>(null);
const deleteError = ref('');

function confirmDelete(): void {
    if (!deleting.value) {
        return;
    }

    router.delete(destroy(deleting.value.id).url, {
        preserveScroll: true,
        onError: (e) => (deleteError.value = e.shift ?? ''),
        onSuccess: () => (deleteError.value = ''),
        onFinish: () => (deleting.value = null),
    });
}

const overnightLabel = (form_start: string, form_end: string): boolean =>
    form_end <= form_start;
</script>

<template>
    <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <p class="min-w-48 flex-1 text-sm text-muted-foreground">
                Jam shift dipakai untuk menandai terlambat dan pulang awal.
                Shift yang selesai sebelum jam mulai dianggap melewati tengah
                malam.
            </p>
            <Button
                v-if="canManage"
                class="bg-brand-gradient"
                @click="openForm()"
                ><Plus /> Tambah shift</Button
            >
        </div>
        <p
            v-if="deleteError"
            role="alert"
            class="mb-3 text-sm text-destructive"
        >
            {{ deleteError }}
        </p>
        <EmptyState
            v-if="!shifts.length"
            title="Belum ada shift"
            description="Tambahkan shift, misalnya Pagi 07:00–15:00 dan Malam 15:00–23:00."
        />
        <ul v-else class="divide-y">
            <li
                v-for="s in shifts"
                :key="s.id"
                class="flex flex-wrap items-center gap-3 py-3"
            >
                <span
                    class="size-4 shrink-0 rounded-full"
                    :style="{ backgroundColor: s.color }"
                    aria-hidden="true"
                />
                <div class="min-w-40 flex-1">
                    <p class="font-semibold">
                        {{ s.name }}
                        <StatusBadge
                            v-if="!s.is_active"
                            label="Nonaktif"
                            color="muted"
                            class="ml-1"
                        />
                    </p>
                    <p class="text-sm text-muted-foreground tabular-nums">
                        {{ s.start_time }}–{{ s.end_time }} ·
                        {{ formatDuration(s.duration_minutes) }}
                        <span
                            v-if="s.overnight"
                            class="ml-1 inline-flex items-center gap-1"
                            ><Moon class="size-3.5" /> lewat tengah malam</span
                        >
                    </p>
                </div>
                <div v-if="canManage" class="flex gap-1">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`Ubah ${s.name}`"
                        @click="openForm(s)"
                        ><Pencil
                    /></Button>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`Hapus ${s.name}`"
                        :disabled="s.in_use"
                        :title="
                            s.in_use
                                ? 'Sudah dipakai di jadwal; nonaktifkan saja'
                                : undefined
                        "
                        @click="deleting = s"
                        ><Trash2 class="text-destructive"
                    /></Button>
                </div>
            </li>
        </ul>

        <Dialog v-model:open="open">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? `Ubah shift ${editing.name}` : 'Tambah shift'
                    }}</DialogTitle>
                    <DialogDescription>
                        Mengubah jam tidak mengubah absen yang sudah tercatat.
                    </DialogDescription>
                </DialogHeader>
                <form
                    id="shift-form"
                    class="grid gap-3"
                    @submit.prevent="submit"
                >
                    <div class="grid gap-1.5">
                        <Label for="shift_name">Nama shift</Label>
                        <Input
                            id="shift_name"
                            v-model="form.name"
                            placeholder="mis. Pagi"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-1.5">
                            <Label for="shift_start">Jam mulai</Label>
                            <Input
                                id="shift_start"
                                v-model="form.start_time"
                                type="time"
                            />
                            <InputError :message="form.errors.start_time" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="shift_end">Jam selesai</Label>
                            <Input
                                id="shift_end"
                                v-model="form.end_time"
                                type="time"
                            />
                            <InputError :message="form.errors.end_time" />
                        </div>
                    </div>
                    <p
                        v-if="
                            form.start_time &&
                            form.end_time &&
                            form.start_time !== form.end_time &&
                            overnightLabel(form.start_time, form.end_time)
                        "
                        class="flex items-center gap-1 text-sm text-muted-foreground"
                    >
                        <Moon class="size-4" /> Shift ini selesai keesokan
                        harinya.
                    </p>
                    <fieldset class="grid gap-1.5">
                        <legend class="mb-1.5 text-sm font-medium">
                            Warna
                        </legend>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="c in COLORS"
                                :key="c"
                                class="flex size-8 cursor-pointer items-center justify-center rounded-full ring-offset-2 ring-offset-background has-[:checked]:ring-2 has-[:checked]:ring-foreground"
                                :style="{ backgroundColor: c }"
                            >
                                <input
                                    v-model="form.color"
                                    type="radio"
                                    name="shift_color"
                                    :value="c"
                                    class="sr-only"
                                    :aria-label="`Warna ${c}`"
                                />
                            </label>
                        </div>
                        <InputError :message="form.errors.color" />
                    </fieldset>
                    <label class="flex items-center gap-2 text-sm"
                        ><input v-model="form.is_active" type="checkbox" />
                        Aktif (bisa dipilih di jadwal)</label
                    >
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="open = false"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="shift-form"
                        :disabled="form.processing"
                        >Simpan</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleting !== null"
            :title="`Hapus shift ${deleting?.name}?`"
            confirm-text="Hapus"
            destructive
            @update:open="(v) => !v && (deleting = null)"
            @confirm="confirmDelete"
        />
    </section>
</template>
