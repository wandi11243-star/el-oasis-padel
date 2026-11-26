<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { priceSlots } from '@/routes/club-settings';
import SettingsCard from './SettingsCard.vue';
import { HOURS } from './types';
import type { PriceSlotRow } from './types';

const props = defineProps<{
    slots: PriceSlotRow[];
    openHour: number;
    closeHour: number;
}>();

type EditableSlot = Omit<PriceSlotRow, 'weekday_price' | 'weekend_price'> & {
    weekday_price: number | null;
    weekend_price: number | null;
};

const form = useForm<{ slots: EditableSlot[] }>({
    slots: props.slots.map((s) => ({ ...s })),
});

function addSlot(): void {
    const last = form.slots[form.slots.length - 1];
    const start = last ? last.end_hour : props.openHour;
    form.slots.push({
        name: 'Slot baru',
        start_hour: start,
        end_hour: Math.min(start + 1, 24),
        weekday_price: null,
        weekend_price: null,
    });
}

function removeSlot(index: number): void {
    form.slots.splice(index, 1);
}

function submit(): void {
    form.transform((data) => ({
        slots: data.slots.map((s) => ({
            name: s.name,
            start_hour: s.start_hour,
            end_hour: s.end_hour,
            weekday_price: s.weekday_price ?? 0,
            weekend_price: s.weekend_price ?? 0,
        })),
    })).put(priceSlots().url, { preserveScroll: true });
}

// Error validasi cakupan jam dikirim server sebagai `slots` (bisa banyak pesan).
const slotErrors = computed(() =>
    Object.entries(form.errors)
        .filter(([key]) => key === 'slots' || key.startsWith('slots.'))
        .map(([, msg]) => msg),
);

const selectClass =
    'h-9 rounded-md border border-input bg-background px-2 text-sm';
</script>

<template>
    <SettingsCard
        title="Tarif Sewa Lapangan (Rp / jam / lapangan)"
        :description="`Slot harus berurutan dan menutup seluruh jam operasional ${String(openHour).padStart(2, '0')}:00–${String(closeHour).padStart(2, '0')}:00. Harga weekend juga berlaku di hari libur. Reservasi lama tidak berubah.`"
    >
        <form @submit.prevent="submit">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr
                            class="border-b text-left text-[11px] font-bold tracking-wide text-muted-foreground uppercase"
                        >
                            <th class="py-2 pr-2">Slot</th>
                            <th class="py-2 pr-2">Jam mulai</th>
                            <th class="py-2 pr-2">Jam selesai</th>
                            <th class="py-2 pr-2">Weekday</th>
                            <th class="py-2 pr-2">Weekend / libur</th>
                            <th />
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(slot, i) in form.slots"
                            :key="i"
                            class="border-b last:border-0"
                        >
                            <td class="py-2 pr-2">
                                <Input v-model="slot.name" class="h-9 w-28" />
                            </td>
                            <td class="py-2 pr-2">
                                <select
                                    v-model.number="slot.start_hour"
                                    :class="selectClass"
                                >
                                    <option
                                        v-for="h in HOURS.slice(0, 24)"
                                        :key="h.value"
                                        :value="h.value"
                                    >
                                        {{ h.label }}
                                    </option>
                                </select>
                            </td>
                            <td class="py-2 pr-2">
                                <select
                                    v-model.number="slot.end_hour"
                                    :class="selectClass"
                                >
                                    <option
                                        v-for="h in HOURS.slice(1)"
                                        :key="h.value"
                                        :value="h.value"
                                    >
                                        {{ h.label }}
                                    </option>
                                </select>
                            </td>
                            <td class="py-2 pr-2">
                                <MoneyInput
                                    v-model="slot.weekday_price"
                                    class="w-36"
                                />
                            </td>
                            <td class="py-2 pr-2">
                                <MoneyInput
                                    v-model="slot.weekend_price"
                                    class="w-36"
                                />
                            </td>
                            <td class="py-2 text-right">
                                <Button
                                    type="button"
                                    size="icon-sm"
                                    variant="outline"
                                    aria-label="Hapus slot"
                                    :disabled="form.slots.length <= 1"
                                    @click="removeSlot(i)"
                                >
                                    <Trash2 class="text-destructive" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <ul
                v-if="slotErrors.length"
                class="mt-3 list-disc space-y-1 rounded-lg border border-destructive/40 bg-danger-soft py-2 pr-3 pl-7 text-sm text-destructive"
            >
                <li v-for="msg in slotErrors" :key="msg">{{ msg }}</li>
            </ul>

            <div
                class="mt-4 flex flex-wrap justify-between gap-2 rounded-lg bg-card p-3"
                :class="form.isDirty && 'sticky bottom-2 z-10 border shadow-md'"
            >
                <Button type="button" variant="outline" @click="addSlot">
                    <Plus /> Tambah slot
                </Button>
                <Button
                    type="submit"
                    :disabled="form.processing || !form.isDirty"
                >
                    Simpan tarif
                </Button>
            </div>
        </form>
    </SettingsCard>
</template>
