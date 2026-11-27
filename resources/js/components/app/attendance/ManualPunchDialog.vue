<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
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
import { manual } from '@/routes/attendance/punches';

/** HRIS H5: catat manual / koreksi jam absen (BR-124). Wajib alasan. */
const props = defineProps<{
    open: boolean;
    employees: { id: number; name: string }[];
    preset: {
        employee_id: number | null;
        work_date: string;
        direction: 'in' | 'out';
        time: string;
    } | null;
}>();
const emit = defineEmits<{ 'update:open': [value: boolean] }>();

const form = useForm({
    employee_id: null as number | null,
    work_date: '',
    direction: 'in' as 'in' | 'out',
    time: '',
    reason: '',
});

watch(
    () => props.open,
    (open) => {
        if (!open || !props.preset) {
            return;
        }

        form.clearErrors();
        form.employee_id = props.preset.employee_id;
        form.work_date = props.preset.work_date;
        form.direction = props.preset.direction;
        form.time = props.preset.time;
        form.reason = '';
    },
);

function submit(): void {
    form.post(manual().url, {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
}

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Dialog :open="open" @update:open="(v) => emit('update:open', v)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Catat manual / koreksi absen</DialogTitle>
                <DialogDescription>
                    Bila absen sudah ada, jamnya diganti dan dinyatakan sah.
                    Nilai lama tersimpan di Log Aktivitas.
                </DialogDescription>
            </DialogHeader>
            <form id="manual-punch" class="grid gap-3" @submit.prevent="submit">
                <div class="grid gap-1.5">
                    <Label for="mp_employee">Karyawan</Label>
                    <select
                        id="mp_employee"
                        v-model.number="form.employee_id"
                        :class="selectClass"
                    >
                        <option :value="null" disabled>Pilih karyawan</option>
                        <option
                            v-for="e in employees"
                            :key="e.id"
                            :value="e.id"
                        >
                            {{ e.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.employee_id" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="mp_date">Tanggal kerja</Label>
                        <Input
                            id="mp_date"
                            v-model="form.work_date"
                            type="date"
                        />
                        <InputError :message="form.errors.work_date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="mp_dir">Jenis</Label>
                        <select
                            id="mp_dir"
                            v-model="form.direction"
                            :class="selectClass"
                        >
                            <option value="in">Masuk</option>
                            <option value="out">Pulang</option>
                        </select>
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="mp_time">Tanggal dan jam absen</Label>
                    <Input
                        id="mp_time"
                        v-model="form.time"
                        type="datetime-local"
                    />
                    <p class="text-xs text-muted-foreground">
                        Untuk shift malam, jam pulang bisa di hari berikutnya.
                    </p>
                    <InputError :message="form.errors.time" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="mp_reason">Alasan</Label>
                    <textarea
                        id="mp_reason"
                        v-model="form.reason"
                        rows="2"
                        maxlength="500"
                        class="rounded-md border border-input bg-background p-2 text-sm"
                        placeholder="mis. HP rusak, absen dicatat dari buku tamu"
                    />
                    <InputError :message="form.errors.reason" />
                </div>
            </form>
            <DialogFooter>
                <Button variant="outline" @click="emit('update:open', false)"
                    >Batal</Button
                >
                <Button
                    type="submit"
                    form="manual-punch"
                    :disabled="form.processing || !form.reason.trim()"
                    >Simpan</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
