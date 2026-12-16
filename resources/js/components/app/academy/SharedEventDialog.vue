<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { eventTypesFor } from '@/components/app/events/event-look';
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
const props = defineProps<{
    event: SharedEvent | null;
    courts: { id: number; name: string }[];
    today: string;
}>();
const { options } = useEnums();
const form = useForm({
    court_ids: [] as number[],
    start_hour: null as number | null,
    end_hour: null as number | null,
    audience: 'academy',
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
/** Academy hanya mengelola event umum; internal dan private ada di Team. */
const typeOptions = computed(() => {
    const allowed = eventTypesFor('public', form.type);

    return options('eventType').filter((o) => allowed.includes(o.value));
});
watch(open, (value) => {
    if (!value) return;
    form.reset();
    form.clearErrors();
    const e = props.event;
    Object.assign(form, {
        court_ids: [...(e?.court_ids ?? [])],
        start_hour: e?.start_hour ?? null,
        end_hour: e?.end_hour ?? null,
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
        ><DialogContent
            class="max-h-[90dvh] overflow-y-auto max-sm:h-dvh max-sm:max-h-dvh max-sm:w-screen max-sm:max-w-none max-sm:rounded-none sm:max-w-xl"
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
                <fieldset class="grid gap-3 rounded border p-3">
                    <legend class="px-2 text-sm font-semibold">
                        Alokasi lapangan
                    </legend>
                    <p class="text-xs text-muted-foreground">
                        Pilihan lapangan otomatis memblokir jam pada setiap
                        tanggal event. Penerimaan dan biaya aktual dicatat
                        melalui menu Event di Team.
                    </p>
                    <label
                        v-for="court in courts"
                        :key="court.id"
                        class="flex gap-2 text-sm"
                        ><input
                            v-model="form.court_ids"
                            type="checkbox"
                            :value="court.id"
                        />{{ court.name }}</label
                    >
                    <div class="grid grid-cols-2 gap-3">
                        <label class="grid gap-1 text-sm"
                            >Jam mulai (0-23)<Input
                                :model-value="form.start_hour ?? ''"
                                @update:model-value="
                                    (v) =>
                                        (form.start_hour =
                                            v === '' ? null : Number(v))
                                "
                                type="number"
                                min="0"
                                max="23" /></label
                        ><label class="grid gap-1 text-sm"
                            >Jam selesai (1-24)<Input
                                :model-value="form.end_hour ?? ''"
                                @update:model-value="
                                    (v) =>
                                        (form.end_hour =
                                            v === '' ? null : Number(v))
                                "
                                type="number"
                                min="1"
                                max="24"
                        /></label>
                    </div>
                </fieldset>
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
                            v-for="o in typeOptions"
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
