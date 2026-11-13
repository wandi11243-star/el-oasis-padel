<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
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
import { useEnums } from '@/composables/useEnums';
import { store, update } from '@/routes/events';
import type { SharedEvent } from './calendar';
const open = defineModel<boolean>('open', { default: false });
const props = defineProps<{ event: SharedEvent | null; today: string }>();
const { options } = useEnums();
const form = useForm({
    name: '',
    type: 'other' as App.Enums.EventType,
    start_date: '',
    end_date: '',
    registration_fee: null as number | null,
    registered_count: 0,
    target_participants: 0,
    budget: null as number | null,
    actual_cost: null as number | null,
    sponsor: '',
    description: '',
    status: 'planned' as App.Enums.EventStatus,
});
watch(open, (value) => {
    if (!value) return;
    form.reset();
    form.clearErrors();
    const e = props.event;
    Object.assign(form, {
        name: e?.name ?? '',
        type: e?.type ?? 'other',
        start_date: e?.start_date ?? props.today,
        end_date: e?.end_date ?? props.today,
        registration_fee: e?.registration_fee ?? null,
        registered_count: e?.registered_count ?? 0,
        target_participants: e?.target_participants ?? 0,
        budget: e?.budget ?? 0,
        actual_cost: e?.actual_cost ?? 0,
        sponsor: e?.sponsor ?? '',
        description: e?.description ?? '',
        status: e?.status ?? 'planned',
    });
});
function save(): void {
    form.transform((d) => ({
        ...d,
        budget: d.budget ?? 0,
        actual_cost: d.actual_cost ?? 0,
        end_date: d.end_date || d.start_date,
    }));
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };
    if (props.event) form.put(update(props.event.id).url, opts);
    else form.post(store().url, opts);
}
const selectClass = 'h-9 w-full rounded-md border bg-background px-3 text-sm';
</script>
<template>
    <Dialog v-model:open="open"
        ><DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-xl"
            ><DialogHeader
                ><DialogTitle>{{
                    event ? 'Ubah event' : 'Buat event'
                }}</DialogTitle
                ><DialogDescription
                    >Data yang sama tampil di Academy dan
                    Team.</DialogDescription
                ></DialogHeader
            >
            <form class="grid gap-4" @submit.prevent="save">
                <div
                    v-if="Object.keys(form.errors).length"
                    role="alert"
                    class="rounded-lg border border-destructive/30 p-3 text-sm text-destructive"
                >
                    <p v-for="(message, key) in form.errors" :key="key">
                        {{ message }}
                    </p>
                </div>
                <div class="grid gap-1.5">
                    <Label for="shared-event-name">Nama event</Label
                    ><Input
                        id="shared-event-name"
                        v-model="form.name"
                        required
                        maxlength="150"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="shared-event-type">Jenis kegiatan</Label
                    ><select
                        id="shared-event-type"
                        v-model="form.type"
                        :class="selectClass"
                    >
                        <option
                            v-for="o in options('eventType')"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="shared-event-start">Tanggal mulai</Label
                        ><Input
                            id="shared-event-start"
                            v-model="form.start_date"
                            type="date"
                            required
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="shared-event-end">Tanggal selesai</Label
                        ><Input
                            id="shared-event-end"
                            v-model="form.end_date"
                            type="date"
                            :min="form.start_date"
                            required
                        />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="shared-event-fee">Biaya daftar (Rp)</Label
                        ><MoneyInput
                            id="shared-event-fee"
                            v-model="form.registration_fee"
                            placeholder="Kosong = belum ditetapkan"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="shared-event-target">Target peserta</Label
                        ><Input
                            id="shared-event-target"
                            v-model.number="form.target_participants"
                            type="number"
                            min="0"
                            max="1000000"
                            required
                        />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="shared-event-count">Jumlah pendaftar</Label
                    ><Input
                        id="shared-event-count"
                        v-model.number="form.registered_count"
                        type="number"
                        min="0"
                        max="1000000"
                        :disabled="!!event?.academy_tournament_id"
                        required
                    />
                    <p
                        v-if="event?.academy_tournament_id"
                        class="text-xs text-muted-foreground"
                    >
                        Mengikuti peserta kompetisi yang terdaftar di Academy.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="shared-event-budget">Anggaran (Rp)</Label
                        ><MoneyInput
                            id="shared-event-budget"
                            v-model="form.budget"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="shared-event-cost"
                            >Realisasi biaya (Rp)</Label
                        ><MoneyInput
                            id="shared-event-cost"
                            v-model="form.actual_cost"
                        />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="shared-event-sponsor">Sponsor</Label
                    ><Input id="shared-event-sponsor" v-model="form.sponsor" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="shared-event-description">Deskripsi</Label
                    ><Textarea
                        id="shared-event-description"
                        v-model="form.description"
                        maxlength="2000"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="shared-event-status">Status</Label
                    ><select
                        id="shared-event-status"
                        v-model="form.status"
                        :class="selectClass"
                    >
                        <option
                            v-for="o in options('eventStatus')"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </select>
                    <p
                        v-if="event?.academy_tournament_id"
                        class="text-xs text-muted-foreground"
                    >
                        Mulai kompetisi dan lengkapi skor melalui Academy.
                        Tanggal terkunci setelah jadwal pertandingan dibuat.
                    </p>
                </div>
                <Button class="bg-brand-gradient" :disabled="form.processing"
                    >Simpan event</Button
                >
            </form>
        </DialogContent></Dialog
    >
</template>
