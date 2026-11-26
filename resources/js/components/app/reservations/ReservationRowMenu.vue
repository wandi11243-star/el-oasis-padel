<script setup lang="ts">
import { Ban, MoreHorizontal, Pencil, Trash2, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useEnums } from '@/composables/useEnums';
import type { ReservationAbilities, ReservationRow } from './types';

/** Menu aksi satu booking, sama di tabel dan kartu. Mengikuti izin. */
const props = defineProps<{
    reservation: ReservationRow;
    can: ReservationAbilities;
    /** Kehadiran sedang disimpan. */
    busy: boolean;
}>();
const emit = defineEmits<{
    open: [reservation: ReservationRow];
    pay: [reservation: ReservationRow];
    cancel: [reservation: ReservationRow];
    delete: [reservation: ReservationRow];
    attendance: [id: number, value: App.Enums.Attendance | null];
}>();

const { label } = useEnums();
const active = computed(() => props.reservation.status !== 'cancelled');
const marks: App.Enums.Attendance[] = ['checked_in', 'no_show'];
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                type="button"
                variant="outline"
                size="icon-sm"
                :aria-label="`Aksi ${reservation.code}`"
                ><MoreHorizontal
            /></Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
            <DropdownMenuItem @click="emit('open', reservation)">
                <Pencil /> {{ can.update && active ? 'Ubah' : 'Lihat' }}
            </DropdownMenuItem>
            <template v-if="can.update && active">
                <DropdownMenuItem
                    v-for="value in marks"
                    :key="value"
                    :disabled="busy || reservation.attendance === value"
                    @click="emit('attendance', reservation.id, value)"
                >
                    {{ label('attendance', value) }}
                </DropdownMenuItem>
                <DropdownMenuItem
                    v-if="reservation.attendance"
                    :disabled="busy"
                    @click="emit('attendance', reservation.id, null)"
                >
                    Reset kehadiran
                </DropdownMenuItem>
                <DropdownMenuItem
                    v-if="reservation.remaining_amount > 0"
                    @click="emit('pay', reservation)"
                >
                    <Wallet /> Bayar
                </DropdownMenuItem>
            </template>
            <DropdownMenuItem
                v-if="can.cancel && active"
                @click="emit('cancel', reservation)"
            >
                <Ban /> Batalkan
            </DropdownMenuItem>
            <DropdownMenuItem
                v-if="can.delete"
                class="text-destructive"
                @click="emit('delete', reservation)"
            >
                <Trash2 /> Hapus
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
