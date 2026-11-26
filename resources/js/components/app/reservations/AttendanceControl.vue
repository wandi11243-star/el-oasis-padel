<script setup lang="ts">
import { ref, watch } from 'vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { useEnums } from '@/composables/useEnums';
import { useReservationAttendance } from '@/composables/useReservationAttendance';

const props = defineProps<{
    reservationId: number;
    value: App.Enums.Attendance | null;
    canManage: boolean;
    disabled?: boolean;
}>();
const current = ref<App.Enums.Attendance | null>(props.value);
watch(
    () => [props.reservationId, props.value] as const,
    () => {
        current.value = props.value;
        form.clearErrors();
    },
);
const { form, setAttendance } = useReservationAttendance();
const { label } = useEnums();
const states: App.Enums.Attendance[] = ['checked_in', 'no_show'];

function save(value: App.Enums.Attendance | null): void {
    setAttendance(props.reservationId, value, () => (current.value = value));
}
</script>

<template>
    <div class="grid gap-2 rounded-lg border p-3">
        <div class="flex items-center justify-between gap-2 text-sm">
            <b>Kehadiran</b
            ><StatusBadge
                v-if="current"
                enum-key="attendance"
                :value="current"
            /><span v-else class="text-muted-foreground">Belum dicatat</span>
        </div>
        <div v-if="canManage" class="flex flex-wrap gap-2">
            <Button
                v-for="state in states"
                :key="state"
                type="button"
                variant="outline"
                size="sm"
                :aria-pressed="current === state"
                :disabled="disabled || form.processing || current === state"
                @click="save(state)"
                >{{ label('attendance', state) }}</Button
            >
            <Button
                v-if="current"
                type="button"
                variant="outline"
                size="sm"
                :disabled="disabled || form.processing"
                @click="save(null)"
                >Reset kehadiran</Button
            >
        </div>
        <InputError :message="form.errors.attendance" />
    </div>
</template>
